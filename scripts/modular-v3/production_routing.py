"""Build a routing-only SSI payload from a verified static and pinned artifact."""
from hashlib import sha256
from pathlib import Path
import json
import re
import shutil
import sys

from pinned_release import OBJECTS, PARTS, PINNED_INCLUDE

PAGES = "creaid-ssi-pages"
NAMESPACES = (PAGES, PARTS, OBJECTS)
SHELL_VAR = "CREAID_SSI_SHELL"
SUBREQUEST_ONLY = """Options -Indexes
Require expr "%{IS_SUBREQ} == 'true'"
"""
SHELL_RULES = f"""Options -Indexes +IncludesNOEXEC
AddOutputFilter INCLUDES .html
SSIETag off
SSILastModified off
Require expr "reqenv('REDIRECT_{SHELL_VAR}') == '1'"
"""
ROUTING_START = "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase /\n"
SAFE_FILE = re.compile(r"(?:[a-z0-9-]+/)*[a-z0-9-]+\.html")
SAFE_URL = re.compile(r"/(?:[a-z0-9-]+/)*(?:[a-z0-9-]+)?")
INTERNAL_ROUTE = re.compile(r"^(RewriteRule [^\n]+?) /([a-z0-9/-]+\.html) (\[END\])$", re.M)


def validate_routes(routes, manifest):
    """Match the exact independently defined DE and translated routes, not a page count."""
    data = Path(__file__).resolve().parents[2] / "src" / "_data"
    german = json.loads((data / "routes.json").read_text(encoding="utf-8"))
    pairs = json.loads((data / "languageRoutes.json").read_text(encoding="utf-8"))
    if {key: pair["de"] for key, pair in pairs.items()} != german:
        raise ValueError("German SSI route inventory differs from language inventory")
    locales = {f"{lang}{pair[lang]}index.html": f"/{lang}{pair[lang]}"
               for pair in pairs.values() for lang in ("tr", "en") if pair[lang] is not None}
    expected = {key + ".html": url for key, url in german.items()} | locales
    if (manifest.get("localeRoutes") != locales
            or sorted(manifest["pages"]) != sorted(expected)
            or routes != expected or routes.get("index.html") != "/"
            or len(set(routes.values())) != len(routes)
            or not all(SAFE_FILE.fullmatch(name) and SAFE_URL.fullmatch(path) for name, path in routes.items())):
        raise ValueError("Unexpected SSI route manifest")


def assemble(reference, pinned, output, manifest_path):
    original = (reference / ".htaccess").read_text(encoding="utf-8")
    markers = ("# BEGIN CREAID CANONICAL HOST", "# CREAID PRODUCTION INDEXING")
    if original.count(ROUTING_START) != 1 or not all(marker in original for marker in markers):
        raise ValueError("Expected the verified static production routing policy")
    if any(namespace in original for namespace in NAMESPACES):
        raise ValueError("The static fallback policy already references SSI storage")

    routes = json.loads((pinned.parent / "routes.json").read_text(encoding="utf-8"))
    validate_routes(routes, json.loads(manifest_path.read_text(encoding="utf-8")))
    pointer = re.findall(r"^RewriteRule \^ - \[E=CREAID_SSI_RELEASE:([a-f0-9]{64})\]$",
                         (pinned / ".htaccess").read_text(encoding="utf-8"), re.M)
    if len(pointer) != 1 or sha256((pinned / PARTS / pointer[0] / ".htaccess").read_bytes()).hexdigest() != pointer[0]:
        raise ValueError("Missing or invalid pinned fragment map")

    shells = {name: (pinned / name).read_bytes() for name in sorted(routes)}
    if not all(PINNED_INCLUDE in shell for shell in shells.values()):
        raise ValueError("Expected SSI page shells with pinned includes")
    inventory = {name: sha256(body).hexdigest() for name, body in shells.items()}
    shell_version = sha256(json.dumps(inventory, sort_keys=True).encode()).hexdigest()
    shell_root = f"{PAGES}/{shell_version}"
    guard = (
        f"RewriteCond %{{ENV:REDIRECT_{SHELL_VAR}}} !=1\n"
        f"RewriteCond %{{ENV:{SHELL_VAR}}} !=1\n"
        f"RewriteRule ^{PAGES}(?:/|$) - [F,END]\n"
        "RewriteCond %{IS_SUBREQ} =false\n"
        f"RewriteRule ^(?:{PARTS}|{OBJECTS})(?:/|$) - [F,END]\n"
        f"RewriteRule ^ - [E=CREAID_SSI_RELEASE:{pointer[0]}]\n"
    )
    # An exact route grants access to an internal SSI shell. Existing canonical
    # redirects retain their order and do not pass through the SSI filter.
    paths = sorted(set(routes) | {path[1:] for path in routes.values()})
    guard += "".join(f"RewriteRule ^{re.escape(path)}$ - [E={SHELL_VAR}:1]\n" for path in paths)
    active = original.replace(ROUTING_START, ROUTING_START + guard, 1)
    active = INTERNAL_ROUTE.sub(
        lambda match: f"{match[1]} /{shell_root}/{match[2]} {match[3]}" if match[2] in routes else match[0],
        active,
    )
    end = active.index("</IfModule>", active.index(ROUTING_START))
    direct = [f"RewriteRule ^$ /{shell_root}/index.html [END]\n"]
    direct += [f"RewriteRule ^{re.escape(name)}$ /{shell_root}/{name} [END]\n" for name in shells]
    active = active[:end] + "".join(direct) + active[end:]

    output.mkdir()
    (output / "activate.htaccess").write_text(active, encoding="utf-8")
    shutil.copyfile(reference / ".htaccess", output / "rollback.htaccess")
    for namespace in (PARTS, OBJECTS):
        shutil.copytree(pinned / namespace, output / namespace)
        (output / namespace / ".htaccess").write_text(SUBREQUEST_ONLY, encoding="utf-8")
    (output / shell_root).mkdir(parents=True)
    (output / PAGES / ".htaccess").write_text(SHELL_RULES, encoding="utf-8")
    for name, data in shells.items():
        file = output / shell_root / name
        file.parent.mkdir(parents=True, exist_ok=True)
        file.write_bytes(data)
    (output / "routes.json").write_text(json.dumps(routes, sort_keys=True), encoding="utf-8")
    hashes = {file.relative_to(output).as_posix(): sha256(file.read_bytes()).hexdigest()
              for file in sorted(output.rglob("*")) if file.is_file()}
    (output / "sha256.json").write_text(json.dumps(hashes, sort_keys=True), encoding="utf-8")
    print(f"Prepared {len(routes)} SSI shells and {len(hashes)} files for local verification")


if __name__ == "__main__":
    assemble(*(Path(arg).resolve() for arg in sys.argv[1:]))
