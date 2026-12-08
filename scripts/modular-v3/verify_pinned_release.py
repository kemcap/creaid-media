"""Exercise concurrent requests, component-only updates and rollback on isolated Apache."""
from collections import Counter
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from tempfile import TemporaryDirectory
import shutil
import sys
import threading

from pinned_release import MAP_MARKER, OBJECTS, PARTS, activate, prepare, stage
from verify import apache, request, verify


def accept(site, fragments, before):
    marker_header = b"<!-- acceptance header -->"
    marker_footer = b"<!-- acceptance footer -->"
    footer = fragments / "footer-de.html"
    footer.write_bytes(footer.read_bytes() + marker_footer)
    footer_release, writes = stage(site, fragments)
    assert writes == 1 and before != footer_release
    assert stage(site, fragments) == (footer_release, 0)

    german_headers = list(fragments.glob("header-de-*.html"))
    assert german_headers
    for header in german_headers:
        header.write_bytes(header.read_bytes() + marker_header)
    after, writes = stage(site, fragments)
    assert writes == len(german_headers) and footer_release != after
    assert stage(site, fragments) == (after, 0)

    with apache(site) as port:
        paths = ("/", "/webdesign")
        bodies = {}
        for key in (before, after):
            activate(site, key, lambda: None)
            for path in paths:
                status, headers, body = request(port, path)
                assert status == 200 and headers["Cache-Control"] == "no-store"
                assert "noindex" in headers["X-Robots-Tag"]
                assert (marker_header in body) == (marker_footer in body) == (key == after)
                bodies[key, path] = body

        object_name = next((site / OBJECTS).glob("*.html")).name
        assert request(port, f"/{OBJECTS}/{object_name}")[0] == 403
        assert request(port, f"/{PARTS}/{before}/footer-de.html")[0] == 403
        assert request(port, f"/{PARTS}/{before}/footer-de%2ehtml")[0] == 403
        assert request(port, f"/{PARTS}/{before}/.htaccess")[0] == 403

        def check_version(key, path):
            status, _, body = request(port, path)
            if status != 200 or body != bodies[key, path]:
                raise AssertionError((path, key, status))

        activate(site, before, lambda: check_version(before, "/"))
        barrier = threading.Barrier(9)

        def request_during_switches(offset):
            barrier.wait(timeout=10)
            observed = Counter()
            for index in range(120):
                path = paths[(index + offset) % len(paths)]
                status, _, body = request(port, path)
                assert status == 200 and body in (bodies[before, path], bodies[after, path]), (path, status)
                observed["before" if body == bodies[before, path] else "after"] += 1
            return observed

        with ThreadPoolExecutor(max_workers=8) as pool:
            readers = [pool.submit(request_during_switches, index) for index in range(8)]
            barrier.wait(timeout=10)
            for key in [after, before] * 16:
                activate(site, key, lambda: check_version(key, "/"))
            counts = sum((reader.result() for reader in readers), Counter())
        assert counts["before"] and counts["after"], counts

        def fail_acceptance():
            check_version(after, "/")
            raise RuntimeError("Simulated acceptance failure")

        try:
            activate(site, after, fail_acceptance)
        except RuntimeError as error:
            assert str(error) == "Simulated acceptance failure"
        else:
            raise AssertionError("Failed acceptance did not roll back")
        check_version(before, "/")
        (status, _, body) = request(port, "/webdesign")
        assert status == 200 and body == bodies[before, "/webdesign"]
        assert MAP_MARKER + before.encode() in (site / ".htaccess").read_bytes()
    print(f"Pinned release: {sum(counts.values())} requests across 32 switches, one new footer object, zero on retry, HTTP rollback passed")


if __name__ == "__main__":
    reference, source, site = (Path(arg).resolve() for arg in sys.argv[1:])
    before = prepare(source, site)
    verify(reference, site)
    with TemporaryDirectory() as temp:
        fragments = Path(temp) / "fragments"
        shutil.copytree(source / PARTS, fragments)
        accept(site, fragments, before)
