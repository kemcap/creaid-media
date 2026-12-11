"""Run the SSI probe and compare every canonical response to the static artifact."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import contextmanager
from pathlib import Path
from tempfile import TemporaryDirectory
import http.client
import json
import os
import shutil
import socket
import ssl
import subprocess
import sys
import time
from releases import stage, switch

APACHE = os.environ.get("CREAID_APACHE_BINARY", "/usr/sbin/apache2")
MODULES = Path(os.environ.get("CREAID_APACHE_MODULES", "/usr/lib/apache2/modules"))
PROBE = Path(__file__).resolve().parent
NAMESPACE = "creaid-ssi-parts"


def request(port, path, *, tls=False, **headers):
    if tls:
        conn = http.client.HTTPSConnection("127.0.0.1", port, timeout=10, context=ssl._create_unverified_context())
    else:
        conn = http.client.HTTPConnection("127.0.0.1", port, timeout=10)
    try:
        conn.request("GET", path, headers=headers)
        response = conn.getresponse()
        return response.status, response.headers, response.read()
    finally:
        conn.close()


@contextmanager
def apache(site, *, tls=False):
    with TemporaryDirectory(prefix="creaid-modular-v3-") as directory:
        root = Path(directory)
        root.chmod(0o755)
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        lines = [
            f'ServerRoot "{root}"', f'Listen 127.0.0.1:{port}', 'ServerName localhost',
            f'PidFile "{root}/httpd.pid"', f'ErrorLog "{root}/error.log"',
        ]
        for name in ("mpm_event", "authz_core", "mime", "dir", "rewrite", "headers", "include", "filter", "deflate", "env", "expires"):
            lines.append(f'LoadModule {name}_module "{MODULES}/mod_{name}.so"')
        lines.extend([
            "User www-data", "Group www-data", "TypesConfig /etc/mime.types",
            f'DocumentRoot "{site}"', f'<Directory "{site}">',
            "Options FollowSymLinks", "AllowOverride All", "Require all granted",
            "DirectoryIndex index.html", "</Directory>",
        ])
        if tls:
            cert = root / "local.crt"
            key = root / "local.key"
            subprocess.run(["openssl", "req", "-x509", "-newkey", "rsa:2048", "-nodes", "-days", "1",
                            "-subj", "/CN=localhost", "-keyout", str(key), "-out", str(cert)],
                           check=True, capture_output=True)
            lines.extend([f'LoadModule ssl_module "{MODULES}/mod_ssl.so"',
                          "SSLEngine on", f'SSLCertificateFile "{cert}"', f'SSLCertificateKeyFile "{key}"'])
        conf = root / "apache.conf"
        conf.write_text("\n".join(lines) + "\n")
        proc = subprocess.Popen([APACHE, "-f", str(conf), "-DFOREGROUND"])
        try:
            for _ in range(100):
                if proc.poll() is not None:
                    raise RuntimeError("Apache exited")
                try:
                    request(port, "/", tls=tls)
                    break
                except OSError:
                    time.sleep(0.05)
            else:
                raise RuntimeError("Apache did not start")
            yield port
        except Exception:
            if (root / "error.log").exists():
                print((root / "error.log").read_text()[-6000:])
            raise
        finally:
            proc.terminate()
            proc.wait(timeout=10)


def probe():
    with TemporaryDirectory(prefix="creaid-v3-probe-") as directory:
        site = Path(directory)
        site.chmod(0o755)
        shutil.copyfile(PROBE / "probe.htaccess", site / ".htaccess")
        shutil.copyfile(PROBE / "probe.shtml", site / "probe.shtml")
        component = site / "fragment.html"
        component.write_text("<p>SSI probe first version</p>")
        with apache(site) as port:
            status, headers, first = request(port, "/probe.shtml")
            assert status == 200 and component.read_bytes() in first, first
            assert "noindex" in headers["X-Robots-Tag"]
            assert request(port, "/fragment.html")[0] == 403
            component.write_text("<p>SSI probe second version</p>")
            status, headers, second = request(port, "/probe.shtml")
            assert status == 200 and component.read_bytes() in second and first != second
            assert headers["Cache-Control"] == "no-store" and headers["Last-Modified"] is None
    print("SSI probe: include, direct access denial and revalidation passed")


def verify(reference, site):
    routes = json.loads((site.parent / "routes.json").read_text())
    with apache(site) as port:
        def check(row):
            name, url = row
            status, headers, body = request(port, url)
            assert status == 200, (url, status, body[:150])
            assert body == (reference / name).read_bytes(), url
            assert "noindex" in headers["X-Robots-Tag"], url
            assert headers["Cache-Control"] == "no-store", (url, headers["Cache-Control"])
            assert headers["ETag"] is None and headers["Last-Modified"] is None, url

        with ThreadPoolExecutor(max_workers=8) as pool:
            list(pool.map(check, routes.items()))
        for name in ("robots.txt", "sitemap.xml"):
            status, _, body = request(port, "/" + name)
            assert status == 200 and body == (reference / name).read_bytes(), name
        _, _, home = request(port, "/")
        status, _, repeat = request(port, "/", **{"If-None-Match": '"old"', "If-Modified-Since": "Wed, 01 Jan 2099 00:00:00 GMT"})
        assert status == 200 and repeat == home
        assert request(port, f"/{NAMESPACE}/footer-de.html")[0] == 403
        assert request(port, f"/{NAMESPACE}/footer-de%2ehtml")[0] == 403
        assert request(port, "/en/index.html?qa=1")[0] == 301
        assert request(port, "/tr?qa=1")[0] == 301
        fingerprinted = next((site / "assets").glob("*.sha256-*.css"), None)
        if fingerprinted:
            url = "/assets/" + fingerprinted.name
            status, headers, body = request(port, url)
            assert status == 200 and body == fingerprinted.read_bytes()
            assert "no-store" in headers["Cache-Control"], headers["Cache-Control"]
            assert "noindex" in headers["X-Robots-Tag"]
    print(f"{site.parent.name}: {len(routes)} byte-identical HTTP pages, sitemap, robots, redirects and cache checked")


def rollback(site, store):
    before, manifest, _, _ = stage(site, store)
    copied = store / "edit"
    shutil.copytree(site, copied)
    fragment = copied / NAMESPACE / "footer-de.html"
    marker = b"<!-- modular rollback rehearsal -->"
    fragment.write_bytes(fragment.read_bytes() + marker)
    after, updated, files, transferred = stage(copied, store)
    assert [name for name in manifest if manifest[name] != updated[name]] == [f"{NAMESPACE}/footer-de.html"]
    assert files == 1 and transferred == fragment.stat().st_size
    assert stage(copied, store)[2:] == (0, 0)
    switch(store, before, lambda: None)
    with apache(store / "active") as port:
        status, _, original = request(port, "/")
        assert status == 200

        def check():
            status, _, body = request(port, "/")
            assert status == 200 and body == original.replace(b"</footer>", b"</footer>" + marker, 1)

        switch(store, after, check)
        def check_original():
            status, _, body = request(port, "/")
            assert status == 200 and body == original

        switch(store, before, check_original)
        try:
            def fail():
                check()
                raise RuntimeError("Simulated acceptance failure")
            switch(store, after, fail)
        except RuntimeError as error:
            assert str(error) == "Simulated acceptance failure"
        else:
            raise AssertionError("Expected rollback")
        assert (store / "active").resolve() == before
        check_original()
    print(f"Release rehearsal: {files} changed object ({transferred} bytes), zero on retry, HTTP rollback passed")


if __name__ == "__main__":
    probe()
    if len(sys.argv) > 1:
        reference, site = map(lambda value: Path(value).resolve(), sys.argv[1:])
        verify(reference, site)
        with TemporaryDirectory(prefix="creaid-release-", dir=site.parent) as directory:
            store = Path(directory)
            store.chmod(0o755)
            rollback(site, store)
