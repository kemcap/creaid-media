"""One-time, guarded migration of Social Media package prices in draft and live catalog."""
import copy
import importlib.util
import json
import os
import stat
import sys
import uuid
from datetime import datetime, timezone
from pathlib import Path
from urllib.request import Request, urlopen

ENVELOPE = b"<?php http_response_code(404); exit; __halt_compiler(); ?>\n"
PRIVATE = "intern/pricing/private"
STATE = PRIVATE + "/state.php"
ACTIVE = PRIVATE + "/published-catalog.php"
BASE = "https://creaid-media.de/intern/pricing/"
TARGETS = [
    {"id": "social:package:0", "name": "Kompakt", "old": 199, "new": 200},
    {"id": "social:package:1", "name": "Plus", "old": 349, "new": 352},
    {"id": "social:package:2", "name": "Premium", "old": 549, "new": 456},
]


class SkipMigration(Exception):
    pass


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_protected(sftp, path):
    require(stat.S_ISREG(sftp.lstat(path).st_mode), "Protected file missing or unsafe: " + path)
    with sftp.open(path, "rb") as handle:
        raw = handle.read(5_000_001)
    require(len(raw) <= 5_000_000 and raw.startswith(ENVELOPE), "Invalid protected envelope: " + path)
    value = json.loads(raw[len(ENVELOPE):].decode("utf-8"))
    require(isinstance(value, dict), "Invalid protected document: " + path)
    return raw, value


def encode_protected(value):
    return ENVELOPE + json.dumps(value, ensure_ascii=False, separators=(",", ":"), allow_nan=False).encode("utf-8")


def write_atomic(sftp, path, raw):
    temp = path.rsplit("/", 1)[0] + "/.social-price-update-" + uuid.uuid4().hex + ".php"
    try:
        with sftp.open(temp, "wb") as handle:
            handle.write(raw)
        sftp.chmod(temp, 0o600)
        with sftp.open(temp, "rb") as handle:
            require(handle.read(len(raw) + 1) == raw, "Staged protected bytes mismatch: " + path)
        sftp.posix_rename(temp, path)
        with sftp.open(path, "rb") as handle:
            require(handle.read(len(raw) + 1) == raw, "Installed protected bytes mismatch: " + path)
    finally:
        try:
            sftp.remove(temp)
        except OSError:
            pass


def find_social_service(services, where):
    require(isinstance(services, list), where + ": services missing.")
    matches = [service for service in services if isinstance(service, dict) and service.get("id") == "social"]
    require(len(matches) == 1, where + ": expected exactly one Social Media service.")
    service = matches[0]
    require(service.get("name") == "Social Media", where + ": unexpected Social Media service name.")
    return service


def update_packages(service, price_field, multiplier, where):
    packages = service.get("packages")
    require(isinstance(packages, list), where + ": package list missing.")
    by_id = {p.get("id"): p for p in packages if isinstance(p, dict)}
    changes = []
    for target in TARGETS:
        package = by_id.get(target["id"])
        require(isinstance(package, dict), where + ": missing package " + target["id"])
        require(package.get("name") == target["name"], where + ": package identity mismatch for " + target["id"])
        old = target["old"] * multiplier
        new = target["new"] * multiplier
        current = package.get(price_field)
        require(current in (old, new), where + ": unexpected price for " + target["name"] + ": " + str(current))
        if current != new:
            package[price_field] = new
            changes.append({
                "service": "Social Media",
                "serviceId": "social",
                "package": target["name"],
                "packageId": target["id"],
                "from": target["old"],
                "to": target["new"],
            })
    return changes


def prepare_update(state_record, published_record):
    require(published_record.get("active") is True, "There is no active public catalog.")
    state = state_record.get("state")
    require(isinstance(state, dict), "Saved Pricing Manager state is unavailable.")
    draft = state.get("draft")
    require(isinstance(draft, dict) and isinstance(draft.get("services"), list), "Saved pricing draft is unavailable.")
    draft_service = find_social_service(draft["services"], "Draft")
    require(draft_service.get("status") == "confirmed", "Social Media is not confirmed in the saved draft.")
    updated_state = copy.deepcopy(state_record)
    updated_draft_service = find_social_service(updated_state["state"]["draft"]["services"], "Updated draft")
    draft_changes = update_packages(updated_draft_service, "price", 1, "Draft")

    live_catalog = published_record.get("catalog")
    require(isinstance(live_catalog, dict) and live_catalog.get("schemaVersion") == 3, "Unexpected published catalog schema.")
    live_service = find_social_service(live_catalog.get("services"), "Published catalog")
    updated_live = copy.deepcopy(published_record)
    updated_live_service = find_social_service(updated_live["catalog"]["services"], "Updated published catalog")
    live_changes = update_packages(updated_live_service, "priceCents", 100, "Published catalog")

    if not draft_changes and not live_changes:
        raise SkipMigration("Social Media catalog already uses the 25/22/19 EUR price ladder; no changes made.")

    state_revision = state_record.get("revision")
    require(isinstance(state_revision, int) and state_revision >= 0, "Invalid Pricing Manager revision.")
    if draft_changes:
        history = updated_state["state"].get("history", [])
        require(isinstance(history, list), "Pricing Manager history is malformed.")
        updated_state["state"]["history"] = [{
            "date": datetime.now(timezone.utc).isoformat(timespec="seconds").replace("+00:00", "Z"),
            "data": copy.deepcopy(updated_state["state"]["draft"]),
            "changes": draft_changes,
            "kind": "price",
        }] + history
        state_revision += 1
        updated_state["revision"] = state_revision

    now = datetime.now(timezone.utc)
    version = now.strftime("%Y%m%d-%H%M%S") + "-" + uuid.uuid4().hex[:16]
    updated_live["revision"] = state_revision
    updated_live["catalog"]["version"] = version
    updated_live["catalog"]["publishedAt"] = now.isoformat(timespec="seconds").replace("+00:00", "Z")
    return updated_state, updated_live, {
        "version": version,
        "revision": state_revision,
        "draft_changed": bool(draft_changes),
        "live_changed": bool(live_changes),
        "prices": [target["new"] for target in TARGETS],
    }


def verify_public(version):
    request = Request(BASE + "catalog.php?verify=" + uuid.uuid4().hex, headers={"Cache-Control": "no-cache"})
    with urlopen(request, timeout=25) as response:
        require(response.status == 200 and response.headers.get("Content-Type", "").startswith("application/json"),
                "Public catalog verification failed.")
        payload = json.loads(response.read(3_000_000).decode("utf-8"))
    require(payload.get("available") is True, "Public catalog is not active after price update.")
    catalog = payload.get("catalog", {})
    require(catalog.get("version") == version, "Public catalog version mismatch.")
    service = find_social_service(catalog.get("services"), "Verified public catalog")
    by_id = {p.get("id"): p for p in service.get("packages", []) if isinstance(p, dict)}
    for target in TARGETS:
        package = by_id.get(target["id"])
        require(isinstance(package, dict) and package.get("name") == target["name"] and
                package.get("priceCents") == target["new"] * 100,
                "Public price verification failed for " + target["name"])
    return True


def self_test():
    draft_service = {
        "id": "social", "name": "Social Media", "status": "confirmed",
        "packages": [{"id": t["id"], "name": t["name"], "price": t["old"], "features": []} for t in TARGETS],
    }
    other_service = {
        "id": "seo", "name": "SEO", "status": "confirmed",
        "packages": [{"id": "seo:package:0", "name": "Kompakt", "price": 156}],
    }
    live_service = {
        "id": "social", "name": "Social Media",
        "packages": [{"id": t["id"], "name": t["name"], "priceCents": t["old"] * 100} for t in TARGETS],
    }
    state = {"revision": 12, "state": {"draft": {"services": [draft_service, other_service]}, "history": []}}
    live = {"revision": 12, "active": True, "catalog": {"schemaVersion": 3, "version": "old", "publishedAt": "old", "services": [live_service]}}
    next_state, next_live, summary = prepare_update(state, live)
    assert summary["prices"] == [200, 352, 456]
    assert next_state["revision"] == 13 and next_live["revision"] == 13
    assert [p["price"] for p in next_state["state"]["draft"]["services"][0]["packages"]] == [200, 352, 456]
    assert [p["priceCents"] for p in next_live["catalog"]["services"][0]["packages"]] == [20000, 35200, 45600]
    assert next_state["state"]["draft"]["services"][1]["packages"][0]["price"] == 156
    assert len(next_state["state"]["history"]) == 1
    try:
        prepare_update(next_state, next_live)
    except SkipMigration:
        pass
    else:
        raise AssertionError("Migration must be idempotent.")
    bad = copy.deepcopy(live)
    bad["catalog"]["services"][0]["packages"][0]["priceCents"] = 12345
    try:
        prepare_update(state, bad)
    except RuntimeError:
        pass
    else:
        raise AssertionError("Unexpected old price must be rejected.")
    print("Social price migration self-tests passed: draft/live prices, history, revision, isolation and idempotence.", flush=True)


def main():
    spec = importlib.util.spec_from_file_location("uploader", Path(__file__).with_name("upload-ionos.py"))
    uploader = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(uploader)
    require(os.environ.get("SFTP_USERNAME") == uploader.EXPECTED_USER and
            os.environ.get("SFTP_PORT") == "22" and
            os.environ.get("SFTP_HOST", "").strip().endswith(".webspace-data.io") and
            bool(os.environ.get("SFTP_PASSWORD")), "Unexpected SFTP connection.")

    client = uploader.paramiko.SSHClient()
    client.set_missing_host_key_policy(uploader.PinnedIONOSKey())
    try:
        client.connect(os.environ["SFTP_HOST"].strip(), port=22, username=os.environ["SFTP_USERNAME"],
                       password=os.environ["SFTP_PASSWORD"], look_for_keys=False, allow_agent=False,
                       timeout=20, banner_timeout=20, auth_timeout=20)
        with client.open_sftp() as sftp:
            uploader.enter_preview(sftp)
            require(stat.S_ISDIR(sftp.lstat(PRIVATE).st_mode), "Private pricing directory missing.")
            with sftp.open(PRIVATE + "/.htaccess", "rb") as handle:
                require(handle.read(1024).strip() == b"Require all denied", "Private pricing directory is not protected.")

            state_raw, state_record = read_protected(sftp, STATE)
            live_raw, live_record = read_protected(sftp, ACTIVE)
            updated_state, updated_live, summary = prepare_update(state_record, live_record)

            # Do not overwrite an administrator's concurrent edit or publication.
            state_now, _ = read_protected(sftp, STATE)
            live_now, _ = read_protected(sftp, ACTIVE)
            require(state_now == state_raw and live_now == live_raw,
                    "Pricing draft or live catalog changed during migration; retry safely.")

            stamp = datetime.now(timezone.utc).strftime("%Y%m%d-%H%M%S")
            state_backup = PRIVATE + "/state-before-social-prices-" + stamp + ".php"
            live_version = live_record.get("catalog", {}).get("version", "unknown")
            live_backup = PRIVATE + "/catalog-before-social-prices-" + str(live_version) + ".php"
            for backup_path, raw in ((state_backup, state_raw), (live_backup, live_raw)):
                try:
                    sftp.lstat(backup_path)
                    with sftp.open(backup_path, "rb") as handle:
                        require(handle.read(len(raw) + 1) == raw, "Existing backup differs: " + backup_path)
                except FileNotFoundError:
                    write_atomic(sftp, backup_path, raw)

            new_state_raw = encode_protected(updated_state)
            new_live_raw = encode_protected(updated_live)
            try:
                write_atomic(sftp, STATE, new_state_raw)
                write_atomic(sftp, ACTIVE, new_live_raw)
                verify_public(summary["version"])
            except Exception:
                # Restore both exact pre-migration snapshots if any verification step fails.
                try:
                    write_atomic(sftp, STATE, state_raw)
                    write_atomic(sftp, ACTIVE, live_raw)
                except Exception as rollback_error:
                    raise RuntimeError("Price update failed and rollback needs attention: " + str(rollback_error))
                raise

            print("SOCIAL_PRICES_UPDATED: Kompakt 200 EUR, Plus 352 EUR, Premium 456 EUR; unit prices 25/22/19 EUR per post/story. Draft and public catalog verified. Revision " + str(summary["revision"]) + ".", flush=True)
    finally:
        client.close()


if __name__ == "__main__":
    if "--self-test" in sys.argv:
        self_test()
    else:
        main()
