"""Install the customer-offer page and authenticated link manager without touching customer records."""
import hashlib
import json
from datetime import datetime, timedelta, timezone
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

SOURCES = {
    "angebote/index.php": Path("backend/customer-offers/public.php"),
    "angebote/.htaccess": Path("backend/customer-offers/public.htaccess"),
    "intern/pricing/customer-offers.php": Path("backend/customer-offers/admin.php"),
}
PRIVATE_RULES = b"Require all denied\n"
MAX_SIZE = 200000

def known_versions(source: Path, payload: bytes) -> set[bytes]:
    versions = {payload}
    before = os.environ.get("BEFORE", "")
    if len(before) == 40 and all(c in "0123456789abcdef" for c in before):
        history = subprocess.run(["git", "rev-list", "--max-count=20", before], capture_output=True, text=True)
        if history.returncode == 0:
            for revision in history.stdout.splitlines():
                previous = subprocess.run(["git", "show", revision + ":" + str(source)], capture_output=True)
                if previous.returncode == 0 and len(previous.stdout) <= MAX_SIZE:
                    versions.add(previous.stdout)
    return versions

def read_remote(sftp, path: str, limit: int = MAX_SIZE) -> bytes:
    with sftp.open(path, "rb") as stream:
        data = stream.read(limit + 1)
    require(len(data) <= limit, "Remote file exceeds the safe size limit: " + path)
    return data

def request(url: str):
    try:
        with urlopen(Request(url, headers={"Cache-Control": "no-cache", "User-Agent": "CreAid customer-offer deployment verification"}), timeout=20) as response:
            return response.status, response.headers, response.read(5000), response.geturl()
    except HTTPError as exc:
        return exc.code, exc.headers, exc.read(5000), exc.geturl()

def probe():
    status, headers, body, final_url = request("https://creaid-media.de/angebote/?t=invalid")
    require(status == 404, "Invalid customer token was not rejected.")
    require("noindex" in headers.get("X-Robots-Tag", "").lower(), "Public offer route is missing its noindex response header.")
    require(b"Angebot nicht gefunden" in body, "Public offer error page did not render.")
    status, headers, body, final_url = request("https://creaid-media.de/intern/pricing/customer-offers.php")
    require(status == 200 and final_url.startswith("https://creaid-media.de/intern/pricing/"), "Unauthenticated customer-offer manager did not reach the login page.")
    require(b"action=login" in body, "Expected protected Pricing Manager login form.")
    status, headers, body, final_url = request("https://creaid-media.de/intern/pricing/private/customer-offers/probe.json")
    require(status in (403, 404), "Private customer-offer storage appears publicly accessible.")
    print("Customer-offer route, noindex headers, admin login gate and private storage verified.", flush=True)

# Publish the approved V16 without changing its content or existing customer records.
SNAPSHOT = Path("backend/customer-offers/snapshots/pflegedienst-mitte-v16.html")
TOKEN = "73a2873371697f479e7f2f7a8f44796fd188eaf13e3d784b67ef5427a4ce6108"
DIGEST = "fddb61f8d9a29fc70c8793dd1e46c5625524e7fbd4cd70c5c7406bb469fc5af1"
DEADLINE = datetime(2026, 12, 8, 23, 59, 59, tzinfo=timezone.utc)

def publish_snapshot(sftp):
    html = SNAPSHOT.read_bytes()
    require(hashlib.sha256(html).hexdigest() == DIGEST, "Approved V16 snapshot changed.")
    directory = "intern/pricing/private/customer-offers"
    target = directory + "/" + hashlib.sha256(TOKEN.encode("ascii")).hexdigest() + ".json"
    now = datetime.now(timezone.utc)
    try:
        mode = sftp.lstat(target).st_mode
    except FileNotFoundError:
        mode = None
    if mode is not None:
        require(stat.S_ISREG(mode), "Unsafe existing record.")
        record = json.loads(read_remote(sftp, target, 250000).decode("utf-8"))
        require(record.get("schemaVersion") == 2 and record.get("htmlSha256") == DIGEST and record.get("html", "").encode("utf-8") == html, "Existing record mismatch.")
        expiry = datetime.fromisoformat(record["expiresAt"])
        if expiry <= now:
            return
    elif now > DEADLINE:
        return
    else:
        expiry = now + timedelta(days=30)
        record = {"schemaVersion": 2, "customer": {"displayName": "Pflegedienst MITTE"}, "packages": {}, "createdAt": now.isoformat(), "expiresAt": expiry.isoformat(), "htmlSha256": DIGEST, "html": html.decode("utf-8")}
    temp = directory + "/.tmp-" + uuid.uuid4().hex
    created = False
    try:
        if mode is None:
            payload = json.dumps(record, ensure_ascii=False, separators=(",", ":")).encode("utf-8")
            require(len(payload) <= 250000, "Record too large.")
            with sftp.open(temp, "wb") as stream:
                stream.write(payload)
            sftp.chmod(temp, 0o600)
            require(read_remote(sftp, temp, 250000) == payload, "Snapshot staging mismatch.")
            sftp.rename(temp, target)
            created = True
        url = "https://creaid-media.de/angebote/?t=" + TOKEN
        with urlopen(Request(url, headers={"Cache-Control": "no-cache", "User-Agent": "CreAid V16 verification"}), timeout=25) as response:
            require(response.status == 200 and response.geturl() == url, "Snapshot route failed.")
            require("noindex" in response.headers.get("X-Robots-Tag", "").lower(), "Missing noindex.")
            require("no-store" in response.headers.get("Cache-Control", "").lower(), "Missing no-store.")
            require(response.read(200001) == html, "Live snapshot differs from approved V16.")
        print("Approved V16 snapshot live; expires UTC " + expiry.isoformat(), flush=True)
    except Exception:
        if created:
            sftp.remove(target)
        raise
    finally:
        try:
            sftp.remove(temp)
        except OSError:
            pass

def main():
    payloads = {target: source.read_bytes() for target, source in SOURCES.items()}
    for target, data in payloads.items():
        require(len(data) <= MAX_SIZE, "Source file too large: " + target)
    require(payloads["angebote/index.php"].startswith(b"<?php"), "Public offer endpoint is not PHP.")
    require(payloads["intern/pricing/customer-offers.php"].startswith(b"<?php"), "Admin endpoint is not PHP.")
    require(b"DirectoryIndex index.php" in payloads["angebote/.htaccess"], "Offer route directory index policy missing.")
    versions = {target: known_versions(SOURCES[target], payloads[target]) for target in SOURCES}
    require(os.environ.get("SFTP_USERNAME") == u.EXPECTED_USER and os.environ.get("SFTP_PORT") == "22" and os.environ.get("SFTP_HOST", "").strip().endswith(".webspace-data.io") and bool(os.environ.get("SFTP_PASSWORD")), "Unexpected SFTP connection.")

    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(u.PinnedIONOSKey())
    created_dirs = []
    previous = {}
    changed = []
    try:
        client.connect(os.environ["SFTP_HOST"].strip(), port=22, username=os.environ["SFTP_USERNAME"], password=os.environ["SFTP_PASSWORD"], look_for_keys=False, allow_agent=False, timeout=20, banner_timeout=20, auth_timeout=20)
        with client.open_sftp() as sftp:
            u.enter_preview(sftp)
            for path in ("intern", "intern/pricing", "intern/pricing/private"):
                require(stat.S_ISDIR(sftp.lstat(path).st_mode), "Existing protected pricing path missing or unsafe: " + path)
            require(read_remote(sftp, "intern/pricing/private/.htaccess", 2048).strip() == PRIVATE_RULES.strip(), "Existing private storage protection differs from expected rules.")
            for directory in ("angebote", "intern/pricing/private/customer-offers"):
                try:
                    mode = sftp.lstat(directory).st_mode
                    require(stat.S_ISDIR(mode), "Offer directory exists but is not a real directory: " + directory)
                except OSError:
                    sftp.mkdir(directory, 0o755 if directory == "angebote" else 0o700)
                    created_dirs.append(directory)
            require(set(sftp.listdir("angebote")) <= {"index.php", ".htaccess"}, "Unexpected files already exist in /angebote; refusing to overwrite or mix routes.")
            try:
                mode = sftp.lstat("intern/pricing/private/customer-offers/.htaccess").st_mode
                require(stat.S_ISREG(mode), "Private offer access file is not a regular file.")
                old_rules = read_remote(sftp, "intern/pricing/private/customer-offers/.htaccess", 2048)
                require(old_rules.strip() == PRIVATE_RULES.strip(), "Private offer access rules differ from expected rules.")
                previous["intern/pricing/private/customer-offers/.htaccess"] = old_rules
            except OSError:
                previous["intern/pricing/private/customer-offers/.htaccess"] = None
            try:
                sftp.chmod("intern/pricing/private/customer-offers", 0o700)
            except OSError:
                pass

            for target, data in payloads.items():
                try:
                    mode = sftp.lstat(target).st_mode
                    require(stat.S_ISREG(mode), "Existing target is not a regular file: " + target)
                    old = read_remote(sftp, target)
                    require(old in versions[target], "Existing target differs from the reviewed deployment history; refusing overwrite: " + target)
                    previous[target] = old
                except OSError:
                    previous[target] = None

            previous["intern/pricing/private/customer-offers/.htaccess"] = previous.get("intern/pricing/private/customer-offers/.htaccess")
            install_payloads = dict(payloads)
            install_payloads["intern/pricing/private/customer-offers/.htaccess"] = PRIVATE_RULES
            for target, data in install_payloads.items():
                if previous.get(target) == data:
                    continue
                parent = str(Path(target).parent).replace("\\", "/")
                temp = parent + "/.offer-install-" + uuid.uuid4().hex
                try:
                    with sftp.open(temp, "wb") as stream:
                        stream.write(data)
                    sftp.chmod(temp, 0o644)
                    require(read_remote(sftp, temp) == data, "Staged file verification failed: " + target)
                    sftp.posix_rename(temp, target)
                    require(read_remote(sftp, target) == data, "Installed file verification failed: " + target)
                    changed.append(target)
                finally:
                    try:
                        sftp.remove(temp)
                    except OSError:
                        pass
            probe()
            publish_snapshot(sftp)
            print("Customer-offer page and protected manager installed; existing customer records were preserved.", flush=True)
    except Exception:
        try:
            with client.open_sftp() as sftp:
                u.enter_preview(sftp)
                for target in reversed(changed):
                    old = previous.get(target)
                    try:
                        if old is None:
                            sftp.remove(target)
                        else:
                            parent = str(Path(target).parent).replace("\\", "/")
                            temp = parent + "/.offer-rollback-" + uuid.uuid4().hex
                            with sftp.open(temp, "wb") as stream:
                                stream.write(old)
                            sftp.chmod(temp, 0o644)
                            sftp.posix_rename(temp, target)
                    except OSError:
                        pass
                for directory in reversed(created_dirs):
                    try:
                        if not sftp.listdir(directory):
                            sftp.rmdir(directory)
                    except OSError:
                        pass
        except Exception:
            pass
        raise
    finally:
        client.close()

if __name__ == "__main__":
    main()
