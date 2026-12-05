#!/usr/bin/env python3
"""Exercise the parser and safety policy for the two direct-upload design assets."""
import importlib.util
from pathlib import Path

path = Path(".github/scripts/quick-assets.py")
spec = importlib.util.spec_from_file_location("quick_assets", path)
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)

for name in sorted(module.QUICK_CODE_PATHS):
    module.validate_code_asset(name, Path(name).read_bytes())

unsafe_js = [
    b"fetch('https://example.test/');",
    b"Function('return 1')();",
    b"document.body.innerHTML = '<script></script>';",
]
for source in unsafe_js:
    try:
        module.validate_code_asset("public/assets/quick-tweaks.js", source)
    except RuntimeError:
        continue
    raise AssertionError("Unsafe JavaScript unexpectedly passed validation")

unsafe_css = [
    b"@import url('https://example.test/style.css');",
    b".broken { color: red; } }",
]
for source in unsafe_css:
    try:
        module.validate_code_asset("public/assets/quick-tweaks.css", source)
    except RuntimeError:
        continue
    raise AssertionError("Unsafe or invalid CSS unexpectedly passed validation")

print("PASS: quick-design CSS parser, JavaScript syntax and safety restrictions.")
