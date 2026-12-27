"""Exercise the production policy with Apache TLS, including a static rollback."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import nullcontext
from pathlib import Path
from tempfile import TemporaryDirectory
from urllib.parse import urlsplit
import importlib.util
import json
import shutil
import subprocess
import sys

from production_routing import NAMESPACES, OBJECTS, PAGES, PARTS, validate_routes
from upload_payload import upload
from verify import apache, request

HOST = "creaid-media.de"
HEADERS = ("X-Robots-Tag", "Cache-Control", "Content-Type", "X-Content-Type-Options", "Referrer-Policy")
ALIASES = ("/index.html?qa=1", "/webdesign.html?qa=1", "/webdesign/?qa=1", "/en/index.html?qa=1",
           "/tr?qa=1", "/cookie-richtlinie?qa=1", "/leistungen/webdesign?qa=1")
RUNTIME_PATHS = ("/angebot/", "/angebote/qa.html", "/intern/pricing/", "/api/contact.html")
RUNTIME_PAGE = b'<html><!--#echo var="DOCUMENT_ROOT" --></html>'


class LocalSftp:
    """Apply the SFTP uploader's exact file operations to an isolated directory."""
    def __init__(self, path):
        self.path = path
        self.writes = 0

    def lstat(self, name):
        return (self.path / name).lstat()

    def mkdir(self, name):
        (self.path / name).mkdir()

    def listdir(self, name):
        return [entry.name for entry in (self.path / name).iterdir()]

    def open(self, name, mode):
        if "w" in mode:
            self.writes += 1
            return (self.path / name).open("xb")
        stream = (self.path / name).open(mode)
        stream.prefetch = lambda *_args, **_kwargs: None
        return stream

    def chmod(self, name, mode):
        (self.path / name).chmod(mode)

    def rename(self, source, target):
        (self.path / source).rename(self.path / target)

    def remove(self, name):
        (self.path / name).unlink()


def check(reference, payload, manifest_path, browser_report=None):
    routes = json.loads((payload / "routes.json").read_text(encoding="utf-8"))
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    validate_routes(routes, manifest)
    # Reject same-size substitutions, missing/extra routes, changed canonicals and duplicate manifest entries.
    first = next(name for name in routes if name != "index.html")
    for invalid_routes, invalid_manifest in (
        ({name: url for name, url in routes.items() if name != first}, manifest),
        ({**routes, "unexpected.html": "/unexpected"}, manifest),
        ({**{name: url for name, url in routes.items() if name != first}, "unexpected.html": routes[first]}, manifest),
        ({**routes, first: "/unexpected"}, manifest),
        ({**routes, first: routes["index.html"]}, manifest),
        (routes, {**manifest, "pages": [*manifest["pages"], first]}),
        (routes, {**manifest, "localeRoutes": {}}),
    ):
        try:
            validate_routes(invalid_routes, invalid_manifest)
        except ValueError:
            pass
        else:
            raise AssertionError("Invalid SSI inventory accepted")
    shell = next((payload / PAGES).glob("*/index.html")).relative_to(payload).as_posix()
    obj = next((payload / OBJECTS).glob("*.html")).relative_to(payload).as_posix()
    mapping = next((payload / PARTS).glob("*/.htaccess")).relative_to(payload).as_posix()
    denied = tuple(f"/{namespace}/" for namespace in NAMESPACES) + (
        "/" + shell, "/" + shell.replace("-", "%2d", 1), "/" + shell.replace(".html", "%2ehtml"),
        "/" + obj, "/" + mapping,
    )
    original = (payload / "rollback.htaccess").read_bytes()
    assert original == (reference / ".htaccess").read_bytes(), "Unexpected static fallback"
    active = (payload / "activate.htaccess").read_bytes()
    assert active != original

    with TemporaryDirectory(prefix="creaid-production-routing-") as temp:
        folder = Path(temp)
        folder.chmod(0o755)
        baseline, candidate = folder / "baseline", folder / "candidate"
        for site in (baseline, candidate):
            shutil.copytree(reference, site)
            for path in RUNTIME_PATHS:
                file = site / (path.lstrip("/") + ("index.html" if path.endswith("/") else ""))
                file.parent.mkdir(parents=True, exist_ok=True)
                file.write_bytes(RUNTIME_PAGE)
        driver_path = Path(__file__).resolve().parents[2] / ".github" / "scripts" / "incremental-ionos.py"
        spec = importlib.util.spec_from_file_location("incremental", driver_path)
        driver = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(driver)
        remote = LocalSftp(candidate)
        inventory = upload(remote, payload, driver, lambda: nullcontext(remote))
        writes = remote.writes
        upload(remote, payload, driver)
        assert writes > 0 and remote.writes == writes, "Identical retry must upload zero files"

        # A protected inventory can avoid duplicate byte reads, but never root guards.
        from unittest.mock import patch
        from os import utime
        with patch.object(driver, "read", wraps=driver.read) as reads:
            reused = upload(remote, payload, driver, trusted=inventory)
            assert {call.args[1] for call in reads.call_args_list} == {
                namespace + "/.htaccess" for namespace in NAMESPACES
            }, "Warm fast path must read root guards and avoid repeated object reads"
        assert reused == inventory and remote.writes == writes
        # A changed mtime invalidates trust, even with the same size and expected digest.
        object_file = candidate / obj
        original_object = object_file.read_bytes()
        original_stat = object_file.stat()
        utime(object_file, (original_stat.st_atime, original_stat.st_mtime + 10))
        with patch.object(driver, "read", wraps=driver.read) as reads:
            upload(remote, payload, driver, trusted=inventory)
            assert obj in {call.args[1] for call in reads.call_args_list}
        object_file.chmod(0o644)
        object_file.write_bytes(bytes([original_object[0] ^ 1]) + original_object[1:])
        utime(object_file, (original_stat.st_atime, original_stat.st_mtime + 20))
        try:
            upload(remote, payload, driver, trusted=inventory)
        except RuntimeError as error:
            assert "immutable SSI file differs" in str(error), str(error)
        else:
            raise AssertionError("Tampered immutable SSI file accepted")
        finally:
            object_file.write_bytes(original_object)
            object_file.chmod(original_stat.st_mode & 0o777)
            utime(object_file, (original_stat.st_atime, original_stat.st_mtime))
        assert remote.writes == writes, "Cache check must never overwrite immutable objects"

        with apache(baseline, tls=True) as before_port, apache(candidate, tls=True) as after_port:
            def swap(body):
                next_file = candidate / ".creaid-acceptance-next"
                next_file.write_bytes(body)
                next_file.replace(candidate / ".htaccess")

            def fetch(port, path, host=HOST):
                status, headers, body = request(port, path, tls=True, Host=host)
                location = headers.get("Location")
                if location:
                    target = urlsplit(location)
                    if target.hostname in ("127.0.0.1", HOST) and target.port == port:
                        location = (target.path, target.query, target.fragment)
                return status, [headers.get(key) for key in HEADERS], location, body

            def protected():
                for path in denied:
                    assert fetch(after_port, path)[0] == 403, path

            protected()
            swap(active)
            protected()

            def compare_route(row):
                name, path = row
                before = fetch(before_port, path)
                after = fetch(after_port, path)
                expected = (reference / name).read_bytes()
                assert before[0] == after[0] == 200 and before[-1] == after[-1] == expected, (path, after[0])
                assert not before[2] and not after[2] and before[1] == after[1], (path, before[1], after[1])
                _, headers, _ = request(after_port, path, tls=True, Host=HOST,
                                        **{"If-Modified-Since": "Wed, 01 Jan 2099 00:00:00 GMT"})
                assert headers.get("ETag") is None and headers.get("Last-Modified") is None, path

            with ThreadPoolExecutor(max_workers=8) as pool:
                list(pool.map(compare_route, routes.items()))
            for path in (*ALIASES, "/robots.txt", "/sitemap.xml"):
                assert fetch(before_port, path) == fetch(after_port, path), path
            for path in RUNTIME_PATHS:
                assert fetch(before_port, path) == fetch(after_port, path), path
                assert fetch(after_port, path)[-1] == RUNTIME_PAGE, path
            assert "noindex" in fetch(after_port, "/", host="vorschau." + HOST)[1][0]
            assert "noindex" not in (fetch(after_port, "/")[1][0] or "")
            if browser_report:
                browser_fixture = Path(__file__).with_name("check_browser_parity.mjs")
                subprocess.run(["node", str(browser_fixture), f"https://127.0.0.1:{before_port}",
                                f"https://127.0.0.1:{after_port}", str(payload / "routes.json"),
                                str(browser_report)], check=True)
            swap(original)
            protected()
            for path in (*routes.values(), *ALIASES, *RUNTIME_PATHS, "/robots.txt", "/sitemap.xml"):
                assert fetch(before_port, path) == fetch(after_port, path), path
            assert (candidate / ".htaccess").read_bytes() == original
    print(f"{len(routes)} production-policy SSI and rollback responses verified, including namespace protection in both states.")


if __name__ == "__main__":
    check(*(Path(arg).resolve() for arg in sys.argv[1:]))
