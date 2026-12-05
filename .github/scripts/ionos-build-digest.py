"""Print a content digest of the tested IONOS build, including hidden files."""

from hashlib import sha256
from pathlib import Path


def iter_files():
    for root in (Path("dist"), Path("preview-cache-package")):
        if root.is_symlink() or not root.is_dir():
            raise ValueError(f"Missing or unsafe build directory: {root}")
        for path in root.rglob("*"):
            if path.is_symlink() or not (path.is_file() or path.is_dir()):
                raise ValueError(f"Unsupported build entry: {path}")
            if path.is_file():
                yield path
    manifest = Path("ionos-deploy-manifest.json")
    if manifest.is_symlink() or not manifest.is_file():
        raise ValueError("Missing or unsafe IONOS manifest")
    yield manifest


def build_digest():
    entries = sha256()
    for path in sorted(iter_files(), key=Path.as_posix):
        with path.open("rb") as file:
            file_hash = sha256()
            for block in iter(lambda: file.read(65536), b""):
                file_hash.update(block)
        entries.update(path.as_posix().encode("utf-8") + b"\0" + file_hash.digest())
    return entries.hexdigest()


if __name__ == "__main__":
    print(build_digest())
