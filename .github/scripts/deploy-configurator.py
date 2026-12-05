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
logo_source=Path("public/assets/signatur/logo-wordmark.png")
logo_data=logo_source.read_bytes()
require(data.startswith(b"<!doctype html>") and len(data)<250000 and b"noindex,follow" in data,"Invalid configurator")
require(logo_data.startswith(b"\x89PNG\r\n\x1a\n") and len(logo_data)<250000,"Invalid CreAid wordmark")
require(os.environ["SFTP_USERNAME"]==u.EXPECTED_USER and os.environ["SFTP_PORT"]=="22" and os.environ["SFTP_HOST"].strip().endswith(".webspace-data.io") and bool(os.environ["SFTP_PASSWORD"]),"Unexpected SFTP connection")
target="angebot/index.html";temp="angebot/.configurator-"+uuid.uuid4().hex+".html"
logo_dir="assets/signatur";logo_target=logo_dir+"/logo-wordmark.png";logo_temp=logo_dir+"/.logo-wordmark-"+uuid.uuid4().hex+".png"
def probe():
    with urlopen(Request("https://creaid-media.de/angebot/?verify="+uuid.uuid4().hex,headers={"Cache-Control":"no-cache"}),timeout=25) as r:
        require(r.status==200 and r.geturl().startswith(("https://creaid-media.de/angebot/","https://www.creaid-media.de/angebot/")),"Wrong configurator route")
        require(r.read(len(data)+1)==data,"Live HTML differs")
    with urlopen(Request("https://creaid-media.de/intern/pricing/catalog.php",headers={"Cache-Control":"no-cache"}),timeout=20) as r:
        require(r.status==200 and r.headers.get("Content-Type","").startswith("application/json"),"Catalog unavailable")
    with urlopen(Request("https://creaid-media.de/assets/signatur/logo-wordmark.png?verify="+uuid.uuid4().hex,headers={"Cache-Control":"no-cache"}),timeout=20) as r:
        require(r.status==200 and r.headers.get("Content-Type","").startswith("image/png") and r.read(len(logo_data)+1)==logo_data,"Live CreAid wordmark differs")
    print("Public configurator, official CreAid wordmark and JSON endpoint verified.",flush=True)
client=paramiko.SSHClient();client.set_missing_host_key_policy(u.PinnedIONOSKey())
try:
    client.connect(os.environ["SFTP_HOST"].strip(),port=22,username=os.environ["SFTP_USERNAME"],password=os.environ["SFTP_PASSWORD"],look_for_keys=False,allow_agent=False,timeout=20,banner_timeout=20,auth_timeout=20)
    with client.open_sftp() as s:
        u.enter_preview(s)
        root=set(s.listdir("."))
        require("angebot.html" not in root,"Existing offer route; refusing overwrite")
        require("assets" in root and stat.S_ISDIR(s.lstat("assets").st_mode),"Assets directory missing or unsafe")
        logo_dir_created=False
        if "signatur" not in s.listdir("assets"):
            s.mkdir(logo_dir);logo_dir_created=True
        require(stat.S_ISDIR(s.lstat(logo_dir).st_mode),"Unsafe logo directory")
        old_logo=None
        if logo_target in [logo_dir+"/"+name for name in s.listdir(logo_dir)]:
            require(stat.S_ISREG(s.lstat(logo_target).st_mode),"Unsafe logo target")
            with s.open(logo_target,"rb") as f:old_logo=f.read(len(logo_data)+1)
            require(old_logo==logo_data,"Existing CreAid wordmark differs from the reviewed repository asset; refusing overwrite")
        def install_logo():
            with s.open(logo_temp,"wb") as f:f.write(logo_data)
            s.chmod(logo_temp,0o644)
            with s.open(logo_temp,"rb") as f:require(f.read(len(logo_data)+1)==logo_data,"Logo staging mismatch")
            s.posix_rename(logo_temp,logo_target)
        if old_logo is None:install_logo()
        with s.open(logo_target,"rb") as f:require(f.read(len(logo_data)+1)==logo_data,"Remote wordmark bytes mismatch")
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
            try:s.remove(logo_temp)
            except OSError:pass
            if created and not s.listdir("angebot"):s.rmdir("angebot")
            if logo_dir_created and not s.listdir(logo_dir):s.rmdir(logo_dir)
finally:client.close()
