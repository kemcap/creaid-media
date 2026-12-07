"""Local release rehearsal with content-addressed reuse and an atomic pointer."""
from concurrent.futures import ThreadPoolExecutor
from hashlib import file_digest, sha256
from pathlib import Path
from tempfile import TemporaryDirectory
import fcntl
import json
import os
import shutil


def digest(path):
    with path.open("rb") as handle:
        return file_digest(handle, "sha256").hexdigest()


def stage(site, store):
    sources = sorted(path for path in site.rglob("*") if path.is_file() or path.is_symlink())
    if any(path.is_symlink() for path in sources):
        raise ValueError("Unexpected symlink in candidate")
    source_by_name = {path.relative_to(site).as_posix(): path for path in sources}
    objects = store / "objects"
    objects.mkdir(parents=True, exist_ok=True)

    def cache(entry):
        name, source = entry
        checksum = digest(source)
        target = objects / checksum
        created = False
        if not target.exists():
            with TemporaryDirectory(dir=objects) as temporary:
                copy = Path(temporary) / "object"
                shutil.copyfile(source, copy)
                if digest(copy) != checksum:
                    raise ValueError("Candidate changed during copy: " + name)
                copy.chmod(0o444)
                try:
                    os.link(copy, target)
                    created = True
                except FileExistsError:
                    pass
        if not created and digest(target) != checksum:
            raise ValueError("Cached object mismatch: " + name)
        return name, checksum, source.stat().st_size if created else 0, created

    with ThreadPoolExecutor(max_workers=4) as pool:
        rows = list(pool.map(cache, source_by_name.items()))
    manifest = {name: checksum for name, checksum, _, _ in rows}
    release_id = sha256(json.dumps(manifest, sort_keys=True).encode()).hexdigest()
    releases = store / "releases"
    releases.mkdir(exist_ok=True)
    release = releases / release_id
    if not release.exists():
        with TemporaryDirectory(dir=releases) as temporary:
            staged = Path(temporary) / "site"
            for name, checksum in manifest.items():
                dest = staged / name
                dest.parent.mkdir(parents=True, exist_ok=True)
                os.link(objects / checksum, dest)
            try:
                staged.rename(release)
            except FileExistsError:
                pass
            except OSError:
                if not release.is_dir():
                    raise
    return release, manifest, sum(count for _, _, _, count in rows), sum(size for _, _, size, _ in rows)


def switch(store, release, verify):
    """Rehearse a pointer switch with rollback on a failed HTTP verification."""
    active = store / "active"
    def point(target):
        with TemporaryDirectory(dir=store) as directory:
            candidate = Path(directory) / "active"
            candidate.symlink_to(target)
            candidate.replace(active)

    with (store / ".switch-lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        previous = active.readlink() if active.is_symlink() else None
        point(release.resolve())
        try:
            verify()
        except Exception:
            if previous is None:
                active.unlink()
            else:
                point(previous)
            raise
