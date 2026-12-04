"""Deploy only the standalone public configurator; keep all pricing state private."""
import importlib.util
import os
from pathlib import Path
import stat
import subprocess
import uuid
from urllib.request import Request,urlopen
import paramiko
spec=importlib.util.spec_from_file_location("uploader",Path(__file__).with_name("upload-ionos.py"))
u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
require=u.require
source=Path("backend/pricing-manager/configurator.html")
data=source.read_bytes()
require(data.startswith(b"<!doctype html>") and len(data)<250000 and b"noindex,follow" in data,"Invalid configurator")
require(os.environ["SFTP_USERNAME"]==u.EXPECTED_USER and os.environ["SFTP_PORT"]=="22" and os.environ["SFTP_HOST"].strip().endswith(".webspace-data.io") and bool(os.environ["SFTP_PASSWORD"]),"Unexpected SFTP connection")
target="angebot/index.html";temp="angebot/.configurator-"+uuid.uuid4().hex+".html"
def probe():
    with urlopen(Request("https://creaid-media.de/angebot/?verify="+uuid.uuid4().hex,headers={"Cache-Control":"no-cache"}),timeout=25) as r:
        require(r.status==200 and r.geturl().startswith(("https://creaid-media.de/angebot/","https://www.creaid-media.de/angebot/")),"Wrong configurator route")
        require(r.read(len(data)+1)==data,"Live HTML differs")
    with urlopen(Request("https://creaid-media.de/intern/pricing/catalog.php",headers={"Cache-Control":"no-cache"}),timeout=20) as r:
        require(r.status==200 and r.headers.get("Content-Type","").startswith("application/json"),"Catalog unavailable")
    print("Public configurator and JSON endpoint reachable; no pricing data changed.",flush=True)
client=paramiko.SSHClient();client.set_missing_host_key_policy(u.PinnedIONOSKey())
try:
    client.connect(os.environ["SFTP_HOST"].strip(),port=22,username=os.environ["SFTP_USERNAME"],password=os.environ["SFTP_PASSWORD"],look_for_keys=False,allow_agent=False,timeout=20,banner_timeout=20,auth_timeout=20)
    with client.open_sftp() as s:
        u.enter_preview(s)
        root=set(s.listdir("."))
        require("angebot.html" not in root,"Existing offer route; refusing overwrite")
        created=False;old=None
        if "angebot" not in root:s.mkdir("angebot");created=True
        require(stat.S_ISDIR(s.lstat("angebot").st_mode),"Unsafe target directory")
        require(set(s.listdir("angebot"))<= {"index.html"},"Unknown existing offer directory contents")
        if "index.html" in s.listdir("angebot"):
            require(stat.S_ISREG(s.lstat(target).st_mode),"Unsafe target file")
            with s.open(target,"rb") as f:old=f.read(250001)
            before=os.environ.get("BEFORE","")
            known=[]
            if len(before)==40 and all(c in "0123456789abcdef" for c in before):
                history=subprocess.run(["git","rev-list","--max-count=12",before],capture_output=True,text=True)
                if history.returncode==0:
                    for revision in history.stdout.splitlines():
                        previous=subprocess.run(["git","show",revision+":"+str(source)],capture_output=True)
                        if previous.returncode==0 and previous.stdout.startswith(b"<!doctype html>"):
                            known.append(previous.stdout)
            require(old==data or old in known,"Existing offer page differs from the last 12 committed configurator versions; refusing overwrite")
        def install(blob):
            with s.open(temp,"wb") as f:f.write(blob)
            s.chmod(temp,0o644)
            with s.open(temp,"rb") as f:require(f.read(len(blob)+1)==blob,"Staging mismatch")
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
            if created and not s.listdir("angebot"):s.rmdir("angebot")
finally:client.close()
