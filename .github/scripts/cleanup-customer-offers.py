"""Delete only expired, hash-named customer-offer records from protected IONOS storage."""
import importlib.util
import json
import os
from datetime import datetime, timezone
from pathlib import Path
import re
import stat
import paramiko

spec = importlib.util.spec_from_file_location("uploader", Path(__file__).with_name("upload-ionos.py"))
u = importlib.util.module_from_spec(spec)
spec.loader.exec_module(u)
require = u.require

DIRECTORY = "intern/pricing/private/customer-offers"
NAME = re.compile(r"^[a-f0-9]{64}\.json$")

def main():
    require(os.environ.get("SFTP_USERNAME") == u.EXPECTED_USER, "Unexpected SFTP username.")
    require(os.environ.get("SFTP_PORT") == "22", "Unexpected SFTP port.")
    require(os.environ.get("SFTP_HOST", "").strip().endswith(".webspace-data.io"), "Unexpected SFTP host.")
    require(bool(os.environ.get("SFTP_PASSWORD")), "Missing SFTP password.")
    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(u.PinnedIONOSKey())
    removed = 0
    retained = 0
    invalid = 0
    try:
        client.connect(
            os.environ["SFTP_HOST"].strip(), port=22,
            username=os.environ["SFTP_USERNAME"], password=os.environ["SFTP_PASSWORD"],
            look_for_keys=False, allow_agent=False, timeout=20, banner_timeout=20, auth_timeout=20
        )
        with client.open_sftp() as sftp:
            u.enter_preview(sftp)
            for path in ("intern", "intern/pricing", "intern/pricing/private"):
                require(stat.S_ISDIR(sftp.lstat(path).st_mode), "Protected pricing directory missing.")
            with sftp.open("intern/pricing/private/.htaccess", "rb") as f:
                require(f.read(1024).strip() == b"Require all denied", "Private storage access rules changed.")
            require(stat.S_ISDIR(sftp.lstat(DIRECTORY).st_mode), "Customer-offer directory missing.")
            now = datetime.now(timezone.utc)
            for entry in sftp.listdir_attr(DIRECTORY):
                if not NAME.fullmatch(entry.filename):
                    continue
                if not stat.S_ISREG(entry.st_mode):
                    invalid += 1
                    continue
                path = DIRECTORY + "/" + entry.filename
                try:
                    with sftp.open(path, "rb") as f:
                        raw = f.read(100001)
                    if len(raw) > 100000:
                        invalid += 1
                        continue
                    record = json.loads(raw.decode("utf-8"))
                    if not isinstance(record, dict) or not isinstance(record.get("expiresAt"), str):
                        invalid += 1
                        continue
                    expiry = datetime.fromisoformat(record["expiresAt"].replace("Z", "+00:00"))
                    if expiry.tzinfo is None:
                        invalid += 1
                        continue
                    if expiry.astimezone(timezone.utc) <= now:
                        sftp.remove(path)
                        removed += 1
                    else:
                        retained += 1
                except (KeyError, TypeError, AttributeError, ValueError, UnicodeDecodeError, json.JSONDecodeError, OSError):
                    invalid += 1
        print(f"Customer offers cleanup complete: {removed} expired record(s) removed; {retained} active record(s) retained; {invalid} invalid record(s) left untouched.")
    finally:
        client.close()

if __name__ == "__main__":
    main()
