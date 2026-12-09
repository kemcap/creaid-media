"""Update exactly one private pricing-manager application file; never touch customer data."""
import hashlib
import importlib.util
import os
from pathlib import Path
import stat
import subprocess
import uuid
from urllib.request import Request, urlopen
from urllib.error import HTTPError
import paramiko

spec = importlib.util.spec_from_file_location("uploader", Path(__file__).with_name("upload-ionos.py"))
u = importlib.util.module_from_spec(spec)
spec.loader.exec_module(u)
require = u.require
source = Path("backend/pricing-manager/app.php")
payload = source.read_bytes()
prefix = b"<?php http_response_code(404); exit; __halt_compiler(); ?>\n"
require(payload.startswith(prefix) and len(payload) < 2000000, "Invalid app envelope.")
digest = lambda b: hashlib.sha256(b).hexdigest()
allowed = {
    "1221c44a47eccc94d34830b3b431e85f10c00a15eac5762c09c6eae09d23d865",
    "b5b0a02e9eb8db22b8978689bab8426cbb98b72470efe65e79970133166d5758",
    digest(payload),
}
before = os.getenv("BEFORE", "")
if before and len(before) == 40 and all(c in "0123456789abcdef" for c in before):
    history = subprocess.run(["git", "rev-list", "--first-parent", "--max-count=12", before], capture_output=True, text=True)
    if history.returncode == 0:
        for revision in history.stdout.splitlines():
            previous = subprocess.run(["git", "show", revision + ":" + str(source)], capture_output=True)
            if previous.returncode == 0 and previous.stdout.startswith(prefix):
                allowed.add(digest(previous.stdout))
require(os.environ["SFTP_USERNAME"] == u.EXPECTED_USER and os.environ["SFTP_PORT"] == "22" and os.environ["SFTP_HOST"].strip().endswith(".webspace-data.io") and bool(os.environ["SFTP_PASSWORD"]), "Unexpected SFTP connection.")
base = "https://creaid-media.de/intern/pricing/"
target = "intern/pricing/private/app.php"
temp = "intern/pricing/private/.app-upload-" + uuid.uuid4().hex + ".php"

def probe():
    req = Request(base + "?verify=" + uuid.uuid4().hex, headers={"Cache-Control": "no-cache", "User-Agent": "CreAid pricing access verification"})
    with urlopen(req, timeout=20) as response:
        require(response.status == 200 and response.geturl().startswith(("https://creaid-media.de/intern/pricing/", "https://www.creaid-media.de/intern/pricing/")), "Unexpected login route")
        body = response.read(100000)
        require(b"action=login" in body and b"CREAID_SERVER" not in body, "Expected protected login form")
    for name in ("app.php", "state.php", "config.php"):
        try:
            with urlopen(Request(base + "private/" + name, headers={"Cache-Control": "no-cache"}), timeout=20) as response:
                require(response.status in (403,404), "Private path unexpectedly accessible")
        except HTTPError as exc:
            require(exc.code in (403,404), "Unexpected private path response")
    print("Unauthenticated login and private path protection verified.", flush=True)

client = paramiko.SSHClient()
client.set_missing_host_key_policy(u.PinnedIONOSKey())
try:
    client.connect(os.environ["SFTP_HOST"].strip(), port=22, username=os.environ["SFTP_USERNAME"], password=os.environ["SFTP_PASSWORD"], look_for_keys=False, allow_agent=False, timeout=20, banner_timeout=20, auth_timeout=20)
    with client.open_sftp() as s:
        u.enter_preview(s)
        for directory in ("intern", "intern/pricing", "intern/pricing/private"):
            require(stat.S_ISDIR(s.lstat(directory).st_mode), "Unsafe directory path")
        for path in ("intern/pricing/index.php", "intern/pricing/.htaccess", "intern/pricing/private/.htaccess", target):
            require(stat.S_ISREG(s.lstat(path).st_mode), "Missing or unsafe protected app path")
        with s.open("intern/pricing/private/.htaccess", "rb") as f:
            require(f.read(1024).strip() == b"Require all denied", "Unexpected private access rules")
        with s.open("intern/pricing/.htaccess", "rb") as f:
            require(b"RewriteRule ^private(?:/|$) - [F,L]" in f.read(2048), "Missing private rewrite protection")
        with s.open(target, "rb") as f:
            old = f.read(2000001)
        require(digest(old) in allowed, "Unexpected current app version; refusing overwrite.")
        probe()
        if old == payload:
            print("Already up to date; no upload.", flush=True)
        else:
            mode = stat.S_IMODE(s.lstat(target).st_mode)
            def install(data):
                with s.open(temp, "wb") as f:
                    f.write(data)
                s.chmod(temp, mode)
                with s.open(temp, "rb") as f:
                    require(f.read(len(data)+1) == data, "Staged bytes mismatch")
                s.posix_rename(temp, target)
            try:
                install(payload)
                with s.open(target, "rb") as f:
                    require(f.read(len(payload)+1) == payload, "Remote bytes mismatch")
                probe()
            except Exception:
                with s.open(target, "rb") as f:
                    current = f.read(2000001)
                if current == payload:
                    install(old)
                raise
            finally:
                try:
                    s.remove(temp)
                except OSError:
                    pass
            print("PRICING_APP_UPDATED: verified bytes; no state, configuration or history files changed.", flush=True)
finally:
    client.close()
