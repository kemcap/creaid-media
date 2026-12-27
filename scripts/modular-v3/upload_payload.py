"""Stage the immutable SSI files before the regular uploader changes routing."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import ExitStack
from pathlib import Path
from tempfile import TemporaryDirectory
import json
import posixpath
import re
import stat
import subprocess
from time import perf_counter

from production_routing import NAMESPACES, OBJECTS, PARTS, SAFE_FILE, sha256

POINTER = b"[E=CREAID_SSI_RELEASE:"
ROOT_GUARDS = frozenset(f"{namespace}/.htaccess" for namespace in NAMESPACES)
VERSION_ID = "[a-f0-9]{64}"


def prepare(reference, manifest, folder):
    """Reuse the verified site build, including the selected host cache profile."""
    with TemporaryDirectory(prefix="creaid-ssi-build-") as work:
        workspace = Path(work)
        isolated = workspace / "isolated" / "site"
        pinned = workspace / "pinned" / "site"
        for site in (isolated, pinned):
            site.parent.mkdir()
        scripts = Path(__file__).resolve().parent
        subprocess.run(["node", str(scripts / "package.mjs"), str(reference), str(isolated), str(manifest),
                        "--routing-only"], check=True)
        subprocess.run(["python3", str(scripts / "pinned_release.py"), str(isolated), str(pinned)], check=True)
        destination = folder / "payload"
        subprocess.run(["python3", str(scripts / "production_routing.py"), str(reference), str(pinned),
                        str(destination), str(manifest)], check=True)
        return destination


def upload(remote, payload, driver, open_worker=None, *, trusted=None):
    """Create or match verified files. An existing immutable file is never overwritten."""
    manifest = json.loads((payload / "sha256.json").read_text(encoding="utf-8"))
    names = set(manifest) - {"activate.htaccess", "rollback.htaccess", "routes.json"}
    if not ROOT_GUARDS <= names or not all(valid_path(name) for name in names):
        raise ValueError("Unexpected SSI upload inventory")
    expected = {}
    for name in sorted(names):
        local = payload / name
        if local.resolve() != local or not local.is_file():
            raise ValueError("Unsafe SSI payload entry: " + name)
        body = local.read_bytes()
        if sha256(body).hexdigest() != manifest[name]:
            raise ValueError("SSI payload digest mismatch: " + name)
        expected[name] = body

    dirs = {"."}
    trust = trusted or {}

    def ensure_file(client, name):
        body = expected[name]
        try:
            info = client.lstat(name)
        except FileNotFoundError:
            write_start = perf_counter()
            driver.put(client, name, body, False, 0o644, verify=True)
            write_seconds = perf_counter() - write_start
            info = client.lstat(name)
            if not stat.S_ISREG(info.st_mode) or info.st_size != len(body):
                raise RuntimeError("New immutable SSI metadata mismatch: " + name)
            return name, len(body), {"sha256": manifest[name], **driver.fingerprint(info)}, False, 0, 0.0, write_seconds
        if not stat.S_ISREG(info.st_mode) or info.st_size != len(body):
            raise RuntimeError("Existing immutable SSI metadata differs: " + name)
        reused = name not in ROOT_GUARDS and driver.state_matches(trust.get(name), info, manifest[name])
        read_seconds = 0.0
        read_bytes = 0
        if not reused:
            read_start = perf_counter()
            current = driver.read(client, name, len(body))
            read_seconds = perf_counter() - read_start
            read_bytes = len(current)
            if current != body:
                raise RuntimeError("Existing immutable SSI file differs: " + name)
        return name, 0, {"sha256": manifest[name], **driver.fingerprint(info)}, reused, read_bytes, read_seconds, 0.0

    guards = []
    for namespace in NAMESPACES:
        driver.ensure_dirs(remote, namespace, dirs)
        guard = namespace + "/.htaccess"
        listings = set(remote.listdir(namespace))
        if guard[len(namespace) + 1:] not in listings and listings:
            raise RuntimeError("Refusing to use a nonempty SSI namespace without its guard: " + namespace)
        guards.append(ensure_file(remote, guard))

    remaining = sorted(names - ROOT_GUARDS)
    for folder in sorted({posixpath.dirname(name) for name in remaining}):
        driver.ensure_dirs(remote, folder, dirs)
    # Independent SFTP channels are used only for unreferenced immutable data.
    def batch(worker, files):
        return [ensure_file(worker, name) for name in files]

    if open_worker:
        with ExitStack() as stack:
            try:
                workers = [stack.enter_context(open_worker()) for _ in range(3)]
            except Exception as error:
                stack.close()
                print(f"SSI parallel channel setup unavailable ({type(error).__name__}); using the primary channel",
                      flush=True)
                uploaded = batch(remote, remaining)
            else:
                with ThreadPoolExecutor(max_workers=3) as pool:
                    uploaded = [size for rows in pool.map(batch, workers, [remaining[i::3] for i in range(3)])
                                for size in rows]
    else:
        uploaded = batch(remote, remaining)
    results = guards + uploaded
    print(f"SSI_OBJECTS_STAGED {sum(bool(row[1]) for row in results)} new files / {sum(row[1] for row in results)} bytes", flush=True)
    print("SSI_INVENTORY " + json.dumps({"files": len(results), "metadataFastPath": sum(row[3] for row in results),
          "existingByteVerified": sum(not row[1] and not row[3] for row in results),
          "existingReadBytes": sum(row[4] for row in results),
          "existingReadWorkerSeconds": round(sum(row[5] for row in results),2),
          "newWriteWorkerSeconds": round(sum(row[6] for row in results),2)}), flush=True)
    return {row[0]: row[2] for row in results}


def valid_path(name):
    if name in ROOT_GUARDS:
        return True
    parts = name.split("/")
    if len(parts) < 2 or parts[0] not in NAMESPACES:
        return False
    if parts[0] == OBJECTS:
        return len(parts) == 2 and re.fullmatch(VERSION_ID + r"\.html", parts[1]) is not None
    if not re.fullmatch(VERSION_ID, parts[1]):
        return False
    if parts[0] == PARTS:
        return parts[2:] == [".htaccess"]
    return SAFE_FILE.fullmatch("/".join(parts[2:])) is not None
