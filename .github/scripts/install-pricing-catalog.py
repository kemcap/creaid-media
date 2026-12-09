"""Install the public catalog endpoint only; never modify saved state."""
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
source=Path("backend/pricing-manager/catalog.php")
data=source.read_bytes()
require(data.startswith(b"<?php") and len(data)<100000,"Invalid endpoint")
require(os.environ["SFTP_USERNAME"]==u.EXPECTED_USER and os.environ["SFTP_PORT"]=="22" and os.environ["SFTP_HOST"].strip().endswith(".webspace-data.io") and bool(os.environ["SFTP_PASSWORD"]),"Unexpected SFTP connection")
base="https://creaid-media.de/intern/pricing/"
target="intern/pricing/catalog.php"
temp="intern/pricing/.catalog-upload-"+uuid.uuid4().hex+".php"
def request(path,method="GET",body=None):
    try:
        with urlopen(Request(base+path,data=body,method=method,headers={"Cache-Control":"no-cache","Content-Type":"application/json"}),timeout=20) as r:
            return r.status,json.loads(r.read(3000000))
    except HTTPError as e:
        try:return e.code,json.loads(e.read(3000000))
        except ValueError:return e.code,None
def probe():
    code,obj=request("catalog.php")
    require(code==200 and isinstance(obj,dict) and isinstance(obj.get("available"),bool),"Catalog unavailable")
    require(obj["catalog"]["schemaVersion"]==3,"Invalid catalog schema")
    require(request("catalog.php?action=status")[0]==401,"Admin status exposed")
    require(request("catalog.php?action=publish","POST",b'{}')[0]==401,"Publication not protected")
    require(request("catalog.php?action=unpublish","POST",b'{}')[0]==401,"Withdrawal not protected")
    require(request("private/published-catalog.php")[0] in (403,404),"Private publication file exposed")
    print("Public read and unauthenticated write rejection verified.",flush=True)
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
        if "catalog.php" in s.listdir("intern/pricing"):
            require(stat.S_ISREG(s.lstat(target).st_mode),"Unexpected endpoint type")
            with s.open(target,"rb") as f:old=f.read(100001)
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
        try:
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
            raise
        finally:
            try:s.remove(temp)
            except OSError:pass
finally:client.close()
