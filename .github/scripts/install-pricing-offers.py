"""Install the authenticated offers endpoint only; never modify saved state."""
import importlib.util
import os
from pathlib import Path
import stat
import subprocess
import uuid
import json
from urllib.request import Request, urlopen
from urllib.error import HTTPError
import paramiko
spec=importlib.util.spec_from_file_location("uploader",Path(__file__).with_name("upload-ionos.py"))
u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
require=u.require
source=Path("backend/pricing-manager/quotes.php")
data=source.read_bytes()
require(data.startswith(b"<?php") and len(data)<150000,"Invalid endpoint")
require(os.environ["SFTP_USERNAME"]==u.EXPECTED_USER and os.environ["SFTP_PORT"]=="22" and os.environ["SFTP_HOST"].strip().endswith(".webspace-data.io") and bool(os.environ["SFTP_PASSWORD"]),"Unexpected SFTP connection")
base="https://creaid-media.de/intern/pricing/"
target="intern/pricing/quotes.php"
temp="intern/pricing/.quotes-upload-"+uuid.uuid4().hex+".php"
def request(path,method="GET",body=None):
    try:
        with urlopen(Request(base+path,data=body,method=method,headers={"Cache-Control":"no-cache","Content-Type":"application/json"}),timeout=20) as r:
            return r.status,json.loads(r.read(3000000))
    except HTTPError as e:
        try:return e.code,json.loads(e.read(3000000))
        except ValueError:return e.code,None
def probe():
    for path in ("quotes.php","quotes.php?action=data"):
        code,obj=request(path)
        require(code==401 and isinstance(obj,dict),"Offers endpoint is not protected")
    code,obj=request("quotes.php?action=change","POST",b'{}')
    require(code==401,"Unauthenticated mutation not rejected")
    require(request("private/offers-v1.php")[0] in (403,404),"Private offer storage exposed")
    print("Offers endpoint protected; no customer records read or written.",flush=True)
client=paramiko.SSHClient();client.set_missing_host_key_policy(u.PinnedIONOSKey())
try:
    client.connect(os.environ["SFTP_HOST"].strip(),port=22,username=os.environ["SFTP_USERNAME"],password=os.environ["SFTP_PASSWORD"],look_for_keys=False,allow_agent=False,timeout=20,banner_timeout=20,auth_timeout=20)
    with client.open_sftp() as s:
        u.enter_preview(s)
        for directory in ("intern","intern/pricing","intern/pricing/private"):
            require(stat.S_ISDIR(s.lstat(directory).st_mode),"Unsafe directory")
        for path in ("intern/pricing/index.php","intern/pricing/.htaccess","intern/pricing/private/.htaccess"):
            require(stat.S_ISREG(s.lstat(path).st_mode),"Unsafe protected path")
        with s.open("intern/pricing/private/.htaccess","rb") as f:require(f.read(1024).strip()==b"Require all denied","Private protection missing")
        with s.open("intern/pricing/.htaccess","rb") as f:require(b"RewriteRule ^private(?:/|$) - [F,L]" in f.read(2048),"Rewrite protection missing")
        old=None
        if "quotes.php" in s.listdir("intern/pricing"):
            require(stat.S_ISREG(s.lstat(target).st_mode),"Unexpected endpoint type")
            with s.open(target,"rb") as f:old=f.read(150001)
            before=os.environ.get("BEFORE","")
            known=[data]
            if len(before)==40 and all(c in "0123456789abcdef" for c in before):
                history=subprocess.run(["git","rev-list","--first-parent","--max-count=12",before],capture_output=True,text=True)
                if history.returncode==0:
                    for revision in history.stdout.splitlines():
                        previous=subprocess.run(["git","show",revision+":"+str(source)],capture_output=True)
                        if previous.returncode==0 and previous.stdout.startswith(b"<?php"):
                            known.append(previous.stdout)
            require(old in known,"Existing endpoint differs from the last 12 committed versions; refusing overwrite")
        def install(blob):
            with s.open(temp,"wb") as f:f.write(blob)
            s.chmod(temp,0o644)
            with s.open(temp,"rb") as f:require(f.read(len(blob)+1)==blob,"Staged bytes mismatch")
            s.posix_rename(temp,target)
        # The public shape is derived from the canonical template. Keep both
        # dependencies in the already protected directory.
        dependencies = {
            "intern/pricing/private/offers-modular.php": Path("backend/pricing-manager/offers-modular.php").read_bytes(),
            "intern/pricing/private/offer-master.html": Path("templates/angebote/master-template.html").read_bytes(),
        }
        require(dependencies["intern/pricing/private/offers-modular.php"].startswith(b"<?php"), "Invalid modular helper")
        require(dependencies["intern/pricing/private/offer-master.html"].count(b'id="offer-config">null</script>') == 1, "Invalid offer master")
        snapshots = {}
        def stage_asset(path, blob):
            temporary = path + "." + uuid.uuid4().hex + ".tmp"
            try:
                with s.open(temporary, "wb") as file:
                    file.write(blob)
                s.chmod(temporary, 0o600)
                with s.open(temporary, "rb") as file:
                    require(file.read(len(blob)+1) == blob, "Staged asset mismatch")
                s.posix_rename(temporary, path)
            finally:
                try:
                    s.remove(temporary)
                except OSError:
                    pass

        try:
            existing_assets = set(s.listdir("intern/pricing/private"))
            for path, blob in dependencies.items():
                original = None
                if Path(path).name in existing_assets:
                    require(stat.S_ISREG(s.lstat(path).st_mode), "Unsafe offer asset")
                    with s.open(path, "rb") as file:
                        original = file.read(250001)
                    require(len(original) <= 250000, "Unexpected offer asset size")
                if original != blob:
                    snapshots[path] = original
                    stage_asset(path, blob)
            if old!=data:install(data)
            with s.open(target,"rb") as f:require(f.read(len(data)+1)==data,"Remote bytes mismatch")
            probe()
        except Exception:
            if old!=data:
                try:
                    with s.open(target,"rb") as f:current=f.read(len(data)+1)
                    if current==data:
                        if old is None:s.remove(target)
                        else:install(old)
                except OSError:pass
            for path, original in reversed(list(snapshots.items())):
                try:
                    if original is None:
                        s.remove(path)
                    else:
                        stage_asset(path, original)
                except OSError:
                    pass
            raise
        finally:
            try:s.remove(temp)
            except OSError:pass
finally:client.close()
