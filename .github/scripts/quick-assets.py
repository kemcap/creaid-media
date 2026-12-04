"""Allowlisted, non-destructive upload of independent static assets only."""
import argparse
import importlib.util
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import time
import unittest

PREFIX = "public/assets/"
PATH = re.compile(r"public/assets/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:png|jpe?g|webp|gif|pdf)\Z")
SETUP = {".github/workflows/ionos-deploy.yml", ".github/scripts/quick-assets.py", "AGENTS.md"}
MAX_BYTES = 20 * 1024 * 1024
MIME = {".png":"image/png",".jpg":"image/jpeg",".jpeg":"image/jpeg",".webp":"image/webp",".gif":"image/gif",".pdf":"application/pdf"}

def require(ok, message):
    if not ok:
        raise RuntimeError(message)

def git(*args):
    return subprocess.check_output(["git", *args])

def parse_diff(raw):
    fields = raw.decode("utf-8", errors="strict").split("\0")
    require(fields[-1] == "" and (len(fields)-1) % 2 == 0, "Unexpected Git diff")
    return list(zip(fields[:-1:2], fields[1:-1:2]))

def choose(rows, message):
    paths = [p for _, p in rows]
    if "[ionos-workflow-setup]" in message and set(paths) == SETUP and all(s in ("A","M") for s,_ in rows):
        return "setup", []
    if (0 < len(rows) <= 20 and all(s in ("A","M") and PATH.fullmatch(p) for s,p in rows)):
        return "quick", paths
    return "full", []

def route():
    mode, paths = "full", []
    before, head = os.environ.get("BEFORE",""), os.environ.get("GITHUB_SHA","")
    if os.environ.get("GITHUB_EVENT_NAME") == "push" and re.fullmatch(r"[a-f0-9]{40}", before) and before != "0"*40:
        try:
            rows = parse_diff(git("diff","--name-status","--no-renames","-z",before,head,"--"))
            mode, paths = choose(rows, os.environ.get("HEAD_MESSAGE",""))
        except (subprocess.CalledProcessError, UnicodeError, RuntimeError):
            print("Diff unavailable or ambiguous; using full deployment.")
    with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as out:
        print("mode="+mode, file=out)
        print("paths="+json.dumps(paths,separators=(",",":")), file=out)
    print("IONOS deployment mode: "+mode)

def signature_ok(data, ext):
    if ext == ".png": return data.startswith(b"\x89PNG\r\n\x1a\n")
    if ext in (".jpg",".jpeg"): return data.startswith(b"\xff\xd8\xff")
    if ext == ".webp": return data[:4] == b"RIFF" and data[8:12] == b"WEBP"
    if ext == ".gif": return data[:6] in (b"GIF87a",b"GIF89a")
    if ext == ".pdf": return data.startswith(b"%PDF-")
    return False

def local_asset(name):
    require(isinstance(name,str) and PATH.fullmatch(name), "Path outside quick scope")
    p = Path(name)
    require(all(not q.is_symlink() for q in (p,*p.parents)), "Local symlink refused")
    require(p.is_file() and 0 < p.stat().st_size <= MAX_BYTES, "Invalid asset size/type")
    data = p.read_bytes()
    require(signature_ok(data,p.suffix), "File signature does not match extension: "+name)
    return name.removeprefix("public/"), data, MIME[p.suffix]

def validate():
    from PIL import Image
    import io
    before=os.environ.get("BEFORE","")
    head=os.environ.get("HEAD_SHA") or os.environ.get("GITHUB_SHA","")
    require(before and head,"Both base and candidate commits are required.")
    rows=parse_diff(git("diff","--name-status","--no-renames","-z",before,head,"--"))
    mode,paths=choose(rows,"")
    require(mode=="quick","Change set is not eligible for an image-only fast path.")
    assets=[local_asset(path) for path in paths]
    for rel,data,mime in assets:
        if mime.startswith("image/"):
            with Image.open(io.BytesIO(data)) as image:
                require(image.format in {"PNG","JPEG","WEBP","GIF"},"Unsupported image: "+rel)
                image.verify()
    print(json.dumps({"validatedAssets":len(assets),"bytes":sum(len(data) for _,data,_ in assets),
                      "paths":[path for _,path in rows]},ensure_ascii=False))

def load(name, filename):
    spec = importlib.util.spec_from_file_location(name,Path(__file__).with_name(filename))
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod

def apply():
    import paramiko
    from PIL import Image
    import io
    paths = json.loads(os.environ["QUICK_PATHS"])
    require(isinstance(paths,list) and 0 < len(paths) <= 20 and len(set(paths)) == len(paths), "Invalid asset selection")
    assets = [local_asset(p) for p in paths]
    for rel,data,mime in assets:
        if mime.startswith("image/"):
            with Image.open(io.BytesIO(data)) as image:
                require(image.format in {"PNG","JPEG","WEBP","GIF"}, "Unsupported image")
                image.verify()
    git("fetch","--no-tags","origin","main")
    require(not git("diff","--name-only",os.environ["GITHUB_SHA"],"FETCH_HEAD","--",*paths), "A newer main changed these assets; refuse stale upload.")
    uploader = load("ionos_upload","upload-ionos.py")
    inc = load("ionos_incremental","incremental-ionos.py")
    require(inc.PRODUCTION,"Quick upload requires explicit production mode.")
    host = os.environ["SFTP_HOST"].strip()
    user = os.environ["SFTP_USERNAME"]
    password = os.environ["SFTP_PASSWORD"]
    require(user == uploader.EXPECTED_USER and host.endswith(".webspace-data.io") and os.environ["SFTP_PORT"] == "22" and bool(password), "Unexpected SFTP account")
    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(uploader.PinnedIONOSKey())
    try:
        client.connect(host, port=22, username=user, password=password, look_for_keys=False, allow_agent=False, timeout=20, banner_timeout=20, auth_timeout=20)
        with client.open_sftp() as sftp:
            sftp.get_channel().settimeout(120)
            uploader.enter_preview(sftp)
            rules = inc.read(sftp,".htaccess",1024*1024)
            require(b"CREAID PRODUCTION INDEXING" in rules and b"AuthType" not in rules and b"AuthUserFile" not in rules, "Unexpected production policy")
            inc.cache_enabled(rules)
            code,_,body = inc.get(inc.ORIGIN+"/")
            require(code==200 and inc.sha(body)==inc.sha(inc.read(sftp,"index.html")), "Domain does not match the dedicated installation")
            dirs = {"."}
            for rel,data,mime in assets:
                inc.safe_path(rel)
                inc.ensure_dirs(sftp,str(Path(rel).parent),dirs)
                try:
                    attrs=sftp.lstat(rel)
                except FileNotFoundError:
                    attrs=None
                require(attrs is None or stat.S_ISREG(attrs.st_mode), "Unsafe target: "+rel)
                if attrs is None or inc.sha(inc.read(sftp,rel,MAX_BYTES))!=inc.sha(data):
                    inc.put(sftp,rel,data,attrs is not None,0o644,verify=False)
                # Do not edit the full-release state; it rechecks changed size/mtime/digests.
                url=inc.ORIGIN+inc.public_path(rel,{})
                for attempt in range(3):
                    code,headers,body=inc.get(url+"?v="+inc.sha(data)[:16])
                    if code==200 and headers.get_content_type()==mime and inc.sha(body)==inc.sha(data):
                        break
                    time.sleep(2)
                else:
                    raise RuntimeError("Public byte/MIME verification failed: "+url)
                print("Verified: "+url)
    finally:
        client.close()

class Tests(unittest.TestCase):
    def test_route(self):
        p="public/assets/signatur/logo.png"
        marker="[ionos-quick-assets]"
        self.assertEqual(choose([("A",p)],marker),("quick",[p]))
        self.assertEqual(choose([("A",p)],""),("quick",[p]))
        self.assertEqual(choose([("A","public/assets/approach/hero.webp")],""),("quick",["public/assets/approach/hero.webp"]))
        self.assertEqual(choose([("M",p)],marker),("quick",[p]))
        for rows in [[("D",p)],[("A",p),("M","src/index.njk")],[("A","public/assets/signatur/../x.png")],[("A","public/assets/signatur/x.svg")],[("A","public/assets/home.css")],[],[("A",p)]*21]:
            self.assertEqual(choose(rows,marker),("full",[]))
        self.assertEqual(choose([("A","public/assets/fonts/ubuntu.woff2")],""),("full",[]))
        self.assertEqual(choose([("A","public/assets/approach/hero.svg")],""),("full",[]))
        self.assertEqual(choose([("M",x) for x in SETUP],"[ionos-workflow-setup]"),("setup",[]))
        self.assertEqual(choose([("M",x) for x in SETUP]+[("A",p)],"[ionos-workflow-setup]"),("full",[]))
        self.assertEqual(parse_diff(b"A\0public/assets/signatur/logo.png\0"),[("A",p)])
    def test_magic(self):
        self.assertTrue(signature_ok(b"\x89PNG\r\n\x1a\n",".png"))
        self.assertFalse(signature_ok(b"RIFF1234WEBP",".png"))
        self.assertTrue(signature_ok(b"RIFF1234WEBP",".webp"))
        self.assertFalse(signature_ok(b"<html>",".pdf"))

if __name__ == "__main__":
    parser=argparse.ArgumentParser()
    parser.add_argument("mode",choices=["route","apply","test","validate"])
    mode=parser.parse_args().mode
    if mode=="test": unittest.main(argv=[__file__])
    elif mode=="route": route()
    elif mode=="validate": validate()
    else: apply()
