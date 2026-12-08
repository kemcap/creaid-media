"""Stage a component release without changing the version used by in-flight SSI requests."""
from concurrent.futures import ThreadPoolExecutor
from hashlib import sha256
from pathlib import Path
from tempfile import NamedTemporaryFile, TemporaryDirectory
import fcntl
import json
import os
import re
import shutil
import sys

PARTS = "creaid-ssi-parts"
OBJECTS = "creaid-ssi-objects"
FRAGMENT = re.compile(r"[a-z0-9-]+\.html")
RELEASE = re.compile(r"[a-f0-9]{64}")
RELEASE_VAR = b"CREAID_SSI_RELEASE"
PIN = (
    b'<!--#if expr="v(\'REDIRECT_CREAID_SSI_RELEASE\') =~ /^[a-f0-9]{64}$/" -->'
    b'<!--#set var="CREAID_SSI_PIN" value="$REDIRECT_CREAID_SSI_RELEASE" -->'
    b'<!--#else --><!--#set var="CREAID_SSI_PIN" value="$CREAID_SSI_RELEASE" --><!--#endif -->'
)
INCLUDE = f'<!--#include virtual="/{PARTS}/'.encode()
PINNED_INCLUDE = INCLUDE + b"$CREAID_SSI_PIN/"
GUARD = f"RewriteRule ^{PARTS}(?:/|$) - [F,END]\n".encode()
MAP_MARKER = b"# CreAid component release: "


def stage(site, fragments):
    """Store new fragment bytes once and prepare an immutable rewrite map."""
    objects = site / OBJECTS
    releases = site / PARTS
    objects.mkdir(exist_ok=True)
    releases.mkdir(exist_ok=True)
    candidates = sorted(fragments.iterdir())
    if not candidates or any(entry.is_symlink() or not entry.is_file() or not FRAGMENT.fullmatch(entry.name)
                             for entry in candidates):
        raise ValueError("Unexpected fragment inventory")

    def store(entry):
        content = entry.read_bytes()
        fingerprint = sha256(content).hexdigest()
        path = objects / (fingerprint + ".html")
        if path.exists():
            if path.is_symlink() or path.read_bytes() != content:
                raise ValueError("SSI object integrity mismatch")
            return entry.name, fingerprint, False
        with NamedTemporaryFile(dir=objects) as temporary:
            temporary.write(content)
            temporary.flush()
            os.chmod(temporary.name, 0o444)
            try:
                os.link(temporary.name, path)
                return entry.name, fingerprint, True
            except FileExistsError:
                if path.is_symlink() or path.read_bytes() != content:
                    raise ValueError("SSI object integrity mismatch")
                return entry.name, fingerprint, False

    with ThreadPoolExecutor(max_workers=4) as pool:
        rows = list(pool.map(store, candidates))
    # An SSI subrequest uses this immutable map. The active pointer is never consulted here.
    rules = (
        "RewriteEngine On\n"
        "RewriteCond %{IS_SUBREQ} =false\n"
        "RewriteRule ^ - [F,END]\n"
    ) + "".join(
        f"RewriteRule ^{re.escape(name)}$ /{OBJECTS}/{fingerprint}.html [END]\n"
        for name, fingerprint, _ in rows
    )
    encoded = rules.encode()
    release = sha256(encoded).hexdigest()
    directory = releases / release
    with TemporaryDirectory(dir=releases) as temporary:
        staged = Path(temporary) / "map"
        staged.mkdir()
        (staged / ".htaccess").write_bytes(encoded)
        try:
            staged.rename(directory)
        except OSError:
            if not directory.is_dir() or (directory / ".htaccess").read_bytes() != encoded:
                raise
    return release, sum(created for _, _, created in rows)


def activate(site, release, verify):
    """Swap the test routing file and restore its previous bytes if verification fails."""
    if not RELEASE.fullmatch(release):
        raise ValueError("Invalid component release ID")
    mapping = site / PARTS / release / ".htaccess"
    if sha256(mapping.read_bytes()).hexdigest() != release:
        raise ValueError("Component release map integrity mismatch")
    rules = site / ".htaccess"

    def replace(body):
        with NamedTemporaryFile(dir=site, prefix=".creaid-next-", delete=False) as handle:
            temporary = Path(handle.name)
        try:
            temporary.write_bytes(body)
            temporary.chmod(0o644)
            temporary.replace(rules)
        finally:
            temporary.unlink(missing_ok=True)

    lock = site.parent / ".component-release.lock"
    with lock.open("a") as handle:
        fcntl.flock(handle, fcntl.LOCK_EX)
        prior = rules.read_bytes()
        pattern = re.compile(rb"# CreAid component release: [a-f0-9]{64}\nRewriteRule \^ - \[E=CREAID_SSI_RELEASE:[a-f0-9]{64}\]\n")
        pointer = MAP_MARKER + release.encode() + b"\nRewriteRule ^ - [E=" + RELEASE_VAR + b":" + release.encode() + b"]\n"
        new, replaced = pattern.subn(pointer, prior)
        if replaced != 1:
            raise ValueError("Missing isolated component release pointer")
        replace(new)
        try:
            verify()
        except BaseException:
            replace(prior)
            raise


def prepare(source, site):
    """Convert an already isolated SSI package into a pinned test package."""
    rules = (source / ".htaccess").read_bytes()
    if rules.count(GUARD) != 1 or not rules.startswith(b"# CreAid Modular V3: isolated Apache document root"):
        raise ValueError("Expected isolated SSI input")
    shutil.copytree(source, site, ignore=shutil.ignore_patterns(PARTS))
    release, _ = stage(site, source / PARTS)
    guarded = f"RewriteRule ^(?:{PARTS}|{OBJECTS})(?:/|$) - [F,END]\n".encode()
    pointer = MAP_MARKER + b"0" * 64 + b"\nRewriteRule ^ - [E=" + RELEASE_VAR + b":" + b"0" * 64 + b"]\n"
    (site / ".htaccess").write_bytes(rules.replace(GUARD, guarded + pointer))
    shutil.copyfile(source.parent / "routes.json", site.parent / "routes.json")
    for relative in json.loads((site.parent / "routes.json").read_text()):
        page = site / relative
        data = page.read_bytes()
        if INCLUDE not in data:
            raise ValueError("Expected SSI includes: " + relative)
        page.write_bytes(PIN + data.replace(INCLUDE, PINNED_INCLUDE))
    activate(site, release, lambda: None)
    return release


if __name__ == "__main__":
    original, output = (Path(arg).resolve() for arg in sys.argv[1:])
    print(prepare(original, output))
