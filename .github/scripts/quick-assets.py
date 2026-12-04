"""Allowlisted, non-destructive upload of independent static assets only."""
import argparse
import importlib.util
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import time
import unittest
from types import SimpleNamespace
from unittest.mock import patch

PREFIX = "public/assets/"
PATH = re.compile(r"public/assets/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:png|jpe?g|webp|gif|pdf)\Z")
QUICK_CODE_PATHS = {"public/assets/quick-tweaks.css", "public/assets/quick-tweaks.js"}
SETUP = {".github/workflows/ionos-deploy.yml", ".github/scripts/quick-assets.py", "AGENTS.md"}
MAX_BYTES = 20 * 1024 * 1024
CODE_MAX_BYTES = 128 * 1024
MIME = {".png":"image/png",".jpg":"image/jpeg",".jpeg":"image/jpeg",".webp":"image/webp",".gif":"image/gif",".pdf":"application/pdf",".css":"text/css",".js":"application/javascript"}


def quick_path(name):
    return bool(PATH.fullmatch(name) or name in QUICK_CODE_PATHS)

def require(ok, message):
    if not ok:
        raise RuntimeError(message)

def git(*args):
    return subprocess.check_output(["git", *args])

def parse_diff(raw):
    fields = raw.decode("utf-8", errors="strict").split("\0")
    require(fields[-1] == "" and (len(fields)-1) % 2 == 0, "Unexpected Git diff")
    return list(zip(fields[:-1:2], fields[1:-1:2]))

def choose(rows, message):
    paths = [p for _, p in rows]
    if "[ionos-workflow-setup]" in message and set(paths) == SETUP and all(s in ("A","M") for s,_ in rows):
        return "setup", []
    if (0 < len(rows) <= 20 and all(s in ("A","M") and quick_path(p) for s,p in rows)):
        return "quick", paths
    return "full", []

def route():
    mode, paths = "full", []
    before, head = os.environ.get("BEFORE",""), os.environ.get("GITHUB_SHA","")
    if os.environ.get("GITHUB_EVENT_NAME") == "push" and re.fullmatch(r"[a-f0-9]{40}", before) and before != "0"*40:
        try:
            rows = parse_diff(git("diff","--name-status","--no-renames","-z",before,head,"--"))
            mode, paths = choose(rows, os.environ.get("HEAD_MESSAGE",""))
        except (subprocess.CalledProcessError, UnicodeError, RuntimeError):
            print("Diff unavailable or ambiguous; using full deployment.")
    with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as out:
        print("mode="+mode, file=out)
        print("paths="+json.dumps(paths,separators=(",",":")), file=out)
    print("IONOS deployment mode: "+mode)

def signature_ok(data, ext):
    if ext == ".png": return data.startswith(b"\x89PNG\r\n\x1a\n")
    if ext in (".jpg",".jpeg"): return data.startswith(b"\xff\xd8\xff")
    if ext == ".webp": return data[:4] == b"RIFF" and data[8:12] == b"WEBP"
    if ext == ".gif": return data[:6] in (b"GIF87a",b"GIF89a")
    if ext == ".pdf": return data.startswith(b"%PDF-")
    if ext in {".css", ".js"}:
        try:
            data.decode("utf-8")
        except UnicodeDecodeError:
            return False
        return b"\x00" not in data and bool(data.strip())
    return False

def local_asset(name):
    require(isinstance(name,str) and quick_path(name), "Path outside quick scope")
    p = Path(name)
    require(all(not q.is_symlink() for q in (p,*p.parents)), "Local symlink refused")
    max_bytes = CODE_MAX_BYTES if name in QUICK_CODE_PATHS else MAX_BYTES
    require(p.is_file() and 0 < p.stat().st_size <= max_bytes, "Invalid asset size/type")
    data = p.read_bytes()
    require(signature_ok(data,p.suffix), "File signature does not match extension: "+name)
    return name.removeprefix("public/"), data, MIME[p.suffix]

def validate_code_asset(name, data):
    if name not in QUICK_CODE_PATHS:
        return
    try:
        source = data.decode("utf-8")
    except UnicodeDecodeError as error:
        raise RuntimeError("Quick code asset must be UTF-8: " + name) from error
    if name.endswith(".js"):
        forbidden = re.compile(
            r"\b(?:fetch|XMLHttpRequest|WebSocket|EventSource|sendBeacon|localStorage|sessionStorage|indexedDB|eval)\b"
            r"|document\s*\.\s*cookie|(?:innerHTML|outerHTML|insertAdjacentHTML|document\s*\.\s*write|window\s*\.\s*open)|\blocation\b|createElement\s*\(\s*['\"]script"
            r"|\bimport\s*\(|<script\b|https?://",
            re.IGNORECASE,
        )
        require(not forbidden.search(source) and not re.search(r"\bFunction\s*\(", source),
                "Quick JavaScript uses a forbidden network, dynamic-code or HTML-injection API.")
        result = subprocess.run(["node", "--check"], input=source, capture_output=True, text=True)
        require(result.returncode == 0, "Invalid quick JavaScript: " + result.stderr[-1200:])
    elif name.endswith(".css"):
        unsafe = re.compile(r"@import\b|url\(\s*['\"]?\s*(?:https?:)?//|expression\s*\(|-moz-binding\b|behavior\s*:", re.IGNORECASE)
        require(not unsafe.search(source), "Quick CSS cannot import or load remote resources or use unsafe legacy constructs.")
        import tinycss2

        def check_declarations(tokens):
            for token in tokens:
                require(token.type != "error", "CSS parse error in " + name + ": " + getattr(token, "message", "invalid declaration"))

        def check_rules(tokens):
            for token in tokens:
                require(token.type != "error", "CSS parse error in " + name + ": " + getattr(token, "message", "invalid rule"))
                if token.type == "qualified-rule":
                    declarations = tinycss2.parse_declaration_list(token.content, skip_comments=True, skip_whitespace=True)
                    check_declarations(declarations)
                elif token.type == "at-rule" and token.content is not None:
                    if token.lower_at_keyword in {"media", "supports", "layer", "container", "document", "scope", "starting-style"} or token.lower_at_keyword.endswith("keyframes"):
                        check_rules(tinycss2.parse_rule_list(token.content, skip_comments=True, skip_whitespace=True))
                    else:
                        declarations = tinycss2.parse_declaration_list(token.content, skip_comments=True, skip_whitespace=True)
                        check_declarations(declarations)

        check_rules(tinycss2.parse_stylesheet(source, skip_comments=True, skip_whitespace=True))

def validate():
    from PIL import Image
    import io
    before=os.environ.get("BEFORE","")
    head=os.environ.get("HEAD_SHA") or os.environ.get("GITHUB_SHA","")
    require(before and head,"Both base and candidate commits are required.")
    rows=parse_diff(git("diff","--name-status","--no-renames","-z",before,head,"--"))
    mode,paths=choose(rows,"")
    require(mode=="quick","Change set is not eligible for the allowlisted quick-asset path.")
    assets=[local_asset(path) for path in paths]
    for name, (rel,data,mime) in zip(paths, assets):
        validate_code_asset(name, data)
        if mime.startswith("image/"):
            with Image.open(io.BytesIO(data)) as image:
                require(image.format in {"PNG","JPEG","WEBP","GIF"},"Unsupported image: "+rel)
                image.verify()
    print(json.dumps({"validatedAssets":len(assets),"bytes":sum(len(data) for _,data,_ in assets),
                      "paths":[path for _,path in rows]},ensure_ascii=False))

def load(name, filename):
    spec = importlib.util.spec_from_file_location(name,Path(__file__).with_name(filename))
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod

def publish_assets(sftp, inc, assets):
    """Atomically publish a media/design batch; roll back if HTTPS verification fails."""
    backups = {}
    applied = []
    dirs = {"."}
    try:
        for rel, data, mime in assets:
            inc.safe_path(rel)
            inc.ensure_dirs(sftp, str(Path(rel).parent), dirs)
            try:
                attrs = sftp.lstat(rel)
            except FileNotFoundError:
                attrs = None
            require(attrs is None or stat.S_ISREG(attrs.st_mode), "Unsafe target: " + rel)
            read_limit = CODE_MAX_BYTES if rel in {"assets/quick-tweaks.css", "assets/quick-tweaks.js"} else MAX_BYTES
            old_data = inc.read(sftp, rel, read_limit) if attrs is not None else None
            old_mode = stat.S_IMODE(attrs.st_mode) if attrs is not None else 0o644
            changed = old_data is None or inc.sha(old_data) != inc.sha(data)
            if changed:
                backups[rel] = (old_data, old_mode)
                applied.append(rel)
                inc.put(sftp, rel, data, attrs is not None, old_mode, verify=False)
            # Do not edit the full-release state; it rechecks changed size/mtime/digests.
            url = inc.ORIGIN + inc.public_path(rel, {})
            for attempt in range(3):
                code, headers, body = inc.get(url + "?v=" + inc.sha(data)[:16])
                accepted_mime = {mime}
                if mime == "application/javascript":
                    accepted_mime.add("text/javascript")
                cache_control = headers.get("Cache-Control", "").lower() if rel in {"assets/quick-tweaks.css", "assets/quick-tweaks.js"} else ""
                cache_ok = rel not in {"assets/quick-tweaks.css", "assets/quick-tweaks.js"} or any(
                    marker in cache_control for marker in ("no-cache", "no-store", "must-revalidate")
                )
                if code == 200 and headers.get_content_type() in accepted_mime and inc.sha(body) == inc.sha(data) and cache_ok:
                    break
                if attempt < 2:
                    time.sleep(2)
            else:
                raise RuntimeError("Public byte/MIME verification failed: " + url)
            print("Verified: " + url)
    except Exception as error:
        rollback_errors = []
        for rel in reversed(applied):
            old_data, old_mode = backups[rel]
            try:
                if old_data is None:
                    try:
                        sftp.remove(rel)
                    except FileNotFoundError:
                        pass
                else:
                    # Rollback deliberately keeps the default SFTP readback verification.
                    inc.put(sftp, rel, old_data, True, old_mode)
            except Exception as rollback_error:
                rollback_errors.append(rel + ": " + str(rollback_error))
        if applied and not rollback_errors:
            print("QUICK_ASSET_ROLLBACK_COMPLETE")
        if rollback_errors:
            raise RuntimeError(
                "Quick asset deployment failed (" + str(error) +
                "); rollback also failed: " + "; ".join(rollback_errors)
            ) from error
        raise


def apply():
    import paramiko
    from PIL import Image
    import io
    paths = json.loads(os.environ["QUICK_PATHS"])
    require(isinstance(paths, list) and 0 < len(paths) <= 20 and len(set(paths)) == len(paths), "Invalid asset selection")
    assets = [local_asset(p) for p in paths]
    for name, (rel, data, mime) in zip(paths, assets):
        validate_code_asset(name, data)
        if mime.startswith("image/"):
            with Image.open(io.BytesIO(data)) as image:
                require(image.format in {"PNG", "JPEG", "WEBP", "GIF"}, "Unsupported image")
                image.verify()
    git("fetch", "--no-tags", "origin", "main")
    require(not git("diff", "--name-only", os.environ["GITHUB_SHA"], "FETCH_HEAD", "--", *paths), "A newer main changed these assets; refuse stale upload.")
    uploader = load("ionos_upload", "upload-ionos.py")
    inc = load("ionos_incremental", "incremental-ionos.py")
    require(inc.PRODUCTION, "Quick upload requires explicit production mode.")
    host = os.environ["SFTP_HOST"].strip()
    user = os.environ["SFTP_USERNAME"]
    password = os.environ["SFTP_PASSWORD"]
    require(user == uploader.EXPECTED_USER and host.endswith(".webspace-data.io") and os.environ["SFTP_PORT"] == "22" and bool(password), "Unexpected SFTP account")
    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(uploader.PinnedIONOSKey())
    try:
        client.connect(host, port=22, username=user, password=password, look_for_keys=False, allow_agent=False, timeout=20, banner_timeout=20, auth_timeout=20)
        with client.open_sftp() as sftp:
            sftp.get_channel().settimeout(120)
            uploader.enter_preview(sftp)
            rules = inc.read(sftp, ".htaccess", 1024 * 1024)
            require(b"CREAID PRODUCTION INDEXING" in rules and b"AuthType" not in rules and b"AuthUserFile" not in rules, "Unexpected production policy")
            inc.cache_enabled(rules)
            code, _, body = inc.get(inc.ORIGIN + "/")
            require(code == 200 and inc.sha(body) == inc.sha(inc.read(sftp, "index.html")), "Domain does not match the dedicated installation")
            publish_assets(sftp, inc, assets)
    finally:
        client.close()


class Tests(unittest.TestCase):
    def test_route(self):
        p="public/assets/signatur/logo.png"
        marker="[ionos-quick-assets]"
        self.assertEqual(choose([("A",p)],marker),("quick",[p]))
        self.assertEqual(choose([("A",p)],""),("quick",[p]))
        self.assertEqual(choose([("A","public/assets/approach/hero.webp")],""),("quick",["public/assets/approach/hero.webp"]))
        self.assertEqual(choose([("M",p)],marker),("quick",[p]))
        for code_path in sorted(QUICK_CODE_PATHS):
            self.assertEqual(choose([("M",code_path)],""),("quick",[code_path]))
        for rows in [[("D",p)],[("A",p),("M","src/index.njk")],[("A","public/assets/signatur/../x.png")],[("A","public/assets/signatur/x.svg")],[("A","public/assets/home.css")],[("A","public/assets/other.css")],[("M","public/assets/other.js")],[],[("A",p)]*21]:
            self.assertEqual(choose(rows,marker),("full",[]))
        self.assertEqual(choose([("A","public/assets/fonts/ubuntu.woff2")],""),("full",[]))
        self.assertEqual(choose([("A","public/assets/approach/hero.svg")],""),("full",[]))
        self.assertEqual(choose([("M",x) for x in SETUP],"[ionos-workflow-setup]"),("setup",[]))
        self.assertEqual(choose([("M",x) for x in SETUP]+[("A",p)],"[ionos-workflow-setup]"),("full",[]))
        self.assertEqual(parse_diff(b"A\0public/assets/signatur/logo.png\0"),[("A",p)])

    def test_batch_rolls_back_existing_asset_after_https_mismatch(self):
        class FakeSFTP:
            def __init__(self):
                self.files = {"assets/test.webp": b"old-bytes"}
            def lstat(self, path):
                if path not in self.files:
                    raise FileNotFoundError(path)
                return SimpleNamespace(st_mode=stat.S_IFREG | 0o640)
            def remove(self, path):
                self.files.pop(path, None)

        class FakeHeaders:
            def get_content_type(self):
                return "image/webp"

        class FakeIncremental:
            ORIGIN = "https://creaid-media.de"
            def __init__(self):
                self.puts = []
            def safe_path(self, path):
                return path
            def ensure_dirs(self, sftp, path, dirs):
                return None
            def read(self, sftp, path, limit=None):
                return sftp.files[path]
            def sha(self, data):
                import hashlib
                return hashlib.sha256(data).hexdigest()
            def put(self, sftp, path, data, exists, mode=None, verify=True):
                self.puts.append((path, verify, data, mode))
                sftp.files[path] = data
            def public_path(self, path, routes):
                return "/" + path
            def get(self, url):
                return 200, FakeHeaders(), b"wrong-public-bytes"

        sftp = FakeSFTP()
        inc = FakeIncremental()
        with patch.object(time, "sleep", return_value=None):
            with self.assertRaisesRegex(RuntimeError, "Public byte/MIME verification failed"):
                publish_assets(sftp, inc, [("assets/test.webp", b"new-bytes", "image/webp")])
        self.assertEqual(sftp.files["assets/test.webp"], b"old-bytes")
        self.assertEqual([row[1] for row in inc.puts], [False, True])

    def test_batch_removes_new_asset_after_https_mismatch(self):
        class FakeSFTP:
            def __init__(self):
                self.files = {}
            def lstat(self, path):
                if path not in self.files:
                    raise FileNotFoundError(path)
                return SimpleNamespace(st_mode=stat.S_IFREG | 0o644)
            def remove(self, path):
                self.files.pop(path, None)

        class FakeHeaders:
            def get_content_type(self):
                return "application/pdf"

        class FakeIncremental:
            ORIGIN = "https://creaid-media.de"
            def safe_path(self, path):
                return path
            def ensure_dirs(self, sftp, path, dirs):
                return None
            def read(self, sftp, path, limit=None):
                return sftp.files[path]
            def sha(self, data):
                import hashlib
                return hashlib.sha256(data).hexdigest()
            def put(self, sftp, path, data, exists, mode=None, verify=True):
                sftp.files[path] = data
            def public_path(self, path, routes):
                return "/" + path
            def get(self, url):
                return 200, FakeHeaders(), b"wrong-public-bytes"

        sftp = FakeSFTP()
        inc = FakeIncremental()
        with patch.object(time, "sleep", return_value=None):
            with self.assertRaisesRegex(RuntimeError, "Public byte/MIME verification failed"):
                publish_assets(sftp, inc, [("assets/new.pdf", b"new-pdf", "application/pdf")])
        self.assertNotIn("assets/new.pdf", sftp.files)
    def test_magic(self):
        self.assertTrue(signature_ok(b"\x89PNG\r\n\x1a\n",".png"))
        self.assertFalse(signature_ok(b"RIFF1234WEBP",".png"))
        self.assertTrue(signature_ok(b"RIFF1234WEBP",".webp"))
        self.assertFalse(signature_ok(b"<html>",".pdf"))
        self.assertTrue(signature_ok(b":root{--example:1}",".css"))
        self.assertTrue(signature_ok(b"void 0;",".js"))
        self.assertFalse(signature_ok(b"\\x00", ".js"))

if __name__ == "__main__":
    parser=argparse.ArgumentParser()
    parser.add_argument("mode",choices=["route","apply","test","validate"])
    mode=parser.parse_args().mode
    if mode=="test": unittest.main(argv=[__file__])
    elif mode=="route": route()
    elif mode=="validate": validate()
    else: apply()
