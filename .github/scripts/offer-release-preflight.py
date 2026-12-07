"""Private IONOS offer rollback checkpoint; no live restore, no data in artifacts."""
import hashlib
import importlib.util
import os
from pathlib import Path
import re
import stat
import sys
import uuid
from urllib.error import HTTPError
from urllib.request import HTTPRedirectHandler, Request, build_opener

PRIVATE = "intern/pricing/private"
LINKS = PRIVATE + "/customer-offers"
ROOT = PRIVATE + "/offer-release-backups"
NAME = re.compile(r"[a-f0-9]{64}\.json\Z")
MAX_TOTAL = 100_000_000

def require(ok, message):
    if not ok:
        raise RuntimeError(message)

def directory(s, path):
    require(stat.S_ISDIR(s.lstat(path).st_mode), "Unsafe directory.")

def read(s, path, limit):
    require(stat.S_ISREG(s.lstat(path).st_mode), "Unsafe file.")
    with s.open(path, "rb") as f:
        data = f.read(limit + 1)
    require(len(data) <= limit, "File exceeds backup limit.")
    return data

def write(s, path, data):
    with s.open(path, "wx") as f:
        f.write(data)
    s.chmod(path, 0o600)
    require(read(s, path, len(data)) == data, "Copy verification failed.")

def inventory(s):
    directory(s, LINKS)
    result = {}
    if "offers-v1.php" in s.listdir(PRIVATE):
        result["offers-v1.php"] = 25_000_000
    for entry in s.listdir_attr(LINKS):
        if NAME.fullmatch(entry.filename):
            require(stat.S_ISREG(entry.st_mode), "Unsafe offer snapshot.")
            result["customer-offers/" + entry.filename] = 250_000
    require(len(result) <= 1000, "Too many records for preflight.")
    return result

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

def denied(path):
    try:
        with build_opener(NoRedirect()).open(Request("https://creaid-media.de/" + path, method="GET", headers={"Cache-Control": "no-cache"}), timeout=20) as response:
            return False
    except HTTPError as exc:
        return exc.code in (403, 404)

def erase_stage(s, path):
    # Only remove files inside a fresh, exclusively created staging directory.
    for entry in s.listdir_attr(path):
        child = path + "/" + entry.filename
        if stat.S_ISDIR(entry.st_mode):
            erase_stage(s, child)
        else:
            s.remove(child)
    s.rmdir(path)

def checkpoint(s):
    for p in ("intern", "intern/pricing", PRIVATE):
        directory(s, p)
    require(read(s, PRIVATE + "/.htaccess", 1024).strip() == b"Require all denied", "Private access rule missing.")
    require(b"RewriteRule ^private(?:/|$) - [F,L]" in read(s, "intern/pricing/.htaccess", 2048), "Parent rewrite protection missing.")
    require(denied(PRIVATE + "/offers-v1.php"), "Private route is not blocked.")
    files = inventory(s)
    if "offer-release-backups" not in s.listdir(PRIVATE):
        s.mkdir(ROOT, 0o700)
    directory(s, ROOT)
    s.chmod(ROOT, 0o700)
    stage = ROOT + "/release-" + uuid.uuid4().hex
    s.mkdir(stage, 0o700)
    completed = False
    try:
        write(s, stage + "/.htaccess", b"Require all denied\n")
        write(s, stage + "/probe.txt", b"non-sensitive protection check\n")
        require(denied(stage + "/probe.txt"), "Backup path is not blocked.")
        s.remove(stage + "/probe.txt")
        s.mkdir(stage + "/customer-offers", 0o700)
        digests = {}
        total = 0
        for name, limit in sorted(files.items()):
            data = read(s, PRIVATE + "/" + name, limit)
            total += len(data)
            require(total <= MAX_TOTAL, "Aggregate backup limit exceeded.")
            write(s, stage + "/" + name, data)
            digests[name] = hashlib.sha256(data).digest()
        # Detect concurrent changes; do not treat a changing dataset as a valid checkpoint.
        require(inventory(s) == files, "Source inventory changed.")
        for name, limit in sorted(files.items()):
            require(hashlib.sha256(read(s, PRIVATE + "/" + name, limit)).digest() == digests[name], "Source changed during backup.")
        restore = stage + "/restore-rehearsal"
        s.mkdir(restore, 0o700)
        s.mkdir(restore + "/customer-offers", 0o700)
        for name, limit in sorted(files.items()):
            data = read(s, stage + "/" + name, limit)
            require(hashlib.sha256(data).digest() == digests[name], "Backup digest mismatch.")
            write(s, restore + "/" + name, data)
        for name, limit in sorted(files.items()):
            require(hashlib.sha256(read(s, restore + "/" + name, limit)).digest() == digests[name], "Isolated restore digest mismatch.")
        erase_stage(s, restore)
        completed = True
        print("Protected same-host rollback checkpoint and isolated byte-for-byte restore verified.")
    finally:
        if not completed:
            erase_stage(s, stage)

def main():
    import paramiko
    spec = importlib.util.spec_from_file_location("uploader", Path(__file__).with_name("upload-ionos.py"))
    u = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(u)
    host = os.environ["SFTP_HOST"].strip()
    require(os.environ["SFTP_USERNAME"] == u.EXPECTED_USER, "Unexpected account.")
    require(os.environ["SFTP_PORT"] == "22" and host.endswith(".webspace-data.io") and bool(os.environ["SFTP_PASSWORD"]), "Unexpected SFTP configuration.")
    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(u.PinnedIONOSKey())
    try:
        client.connect(host, port=22, username=os.environ["SFTP_USERNAME"], password=os.environ["SFTP_PASSWORD"], look_for_keys=False, allow_agent=False, timeout=20, banner_timeout=20, auth_timeout=20)
        with client.open_sftp() as s:
            s.get_channel().settimeout(60)
            u.enter_preview(s)
            checkpoint(s)
    finally:
        client.close()

if __name__ == "__main__":
    try:
        main()
    except Exception:
        print("Offer checkpoint failed; production offer files were not modified. Inspect safely without exposing customer data.", file=sys.stderr)
        sys.exit(1)
