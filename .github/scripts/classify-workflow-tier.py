#!/usr/bin/env python3
"""Conservative A/B/C change classifier for the CreAid-Media pipeline."""
from pathlib import Path
import json
import os
import re
import subprocess
import sys
import unittest
import xml.etree.ElementTree as ET
from unittest.mock import patch

IMAGE_SUFFIXES = {".png", ".jpg", ".jpeg", ".webp", ".avif", ".gif", ".svg", ".ico", ".pdf", ".mp4", ".webm"}
SAFE_DATA = {
    "src/_data/pages.json",
    "src/_data/postsIndex.json",
    "src/_data/pricing.json",
    "src/_data/pricingBindings.json",
    "src/_data/editorialLinks.json",
    "src/_data/wordpressPreviewDrafts.json",
    "src/_data/wordpressPreviewArticles.json",
    "src/_data/portfolio.json",
}
FULL_CHECK_MARKER = "[full-check]"
CRITICAL_DATA = {
    "src/_data/routes.json",
    "src/_data/aliases.json",
    "src/_data/headingPlan.json",
    "src/_data/legacySitemapCoverage.json",
    "src/_data/site.json",
}
HIGH_RISK_ASSET_MARKERS = (
    "home-motion", "adaptive-scroll", "agency-pages", "specialty-pages", "global-shell",
    "journal", "scrollstory", "motion-v4", "pricing-live", "header", "footer", "nav",
    "contact", "pricing", "tracking", "consent", "menu", "hero",
    "portfolio", "service", "vendor", "global", "cookie", ".min.", "bundle",
    "responsive", "breakpoint", "grid", "layout", "form", "accordion", "carousel",
    "modal", "tabs", "slider", "search", "interactive",
)
TIERS = {"A": 1, "B": 2, "C": 3}
QUICK_ASSET_PATTERN = re.compile(r"(?:public/assets/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:png|jpe?g|webp|gif|pdf)|public/assets/quick-tweaks\.(?:css|js))\Z")
QUICK_CODE_ASSETS = {"public/assets/quick-tweaks.css", "public/assets/quick-tweaks.js"}
# Shared, SSI-packaged components only. All other edits keep the existing route.
QUICK_COMPONENTS = frozenset("src/_includes/partials/" + name + ".njk" for name in (
    "footer-global", "header-global", "contactbar-global", "cta-global-footer",
    "cta-global-header", "language-picker-global",
))

def quick_component_change(paths, changed_lines, force_full=False):
    return (0 < len(paths) <= 4 and 0 < changed_lines <= 80 and not force_full
            and set(paths) <= QUICK_COMPONENTS)



def _flags_for(paths):
    flags = set()
    for path in paths:
        low = path.lower()
        suffix = Path(low).suffix
        if low.startswith("scripts/modular-v3/"):
            flags.add("modular_v3")
        if low.startswith(("src/", "public/", "backend/")) or low in {"eleventy.config.js", ".htaccess", "public/robots.txt", "docs/sitemap-kandidat-nach-freigabe.xml"}:
            flags.add("site")
        if "pricing" in low:
            flags.add("pricing")
        if (
            low.startswith(("backend/pricing-manager/", "backend/customer-offers/"))
            or (low.startswith(".github/scripts/") and ("pricing" in low or "configurator" in low or "customer-offers" in low))
        ):
            flags.add("pricing_backend")
        if suffix in IMAGE_SUFFIXES or "portfolio" in low:
            flags.add("media")
        if low.startswith("src/posts/") or "postsindex" in low or "wordpresspreview" in low or "journal" in low:
            flags.add("journal")
        if "seo" in low or path in SAFE_DATA and low not in {"src/_data/pricing.json", "src/_data/pricingbindings.json"}:
            flags.add("seo")
        if any(word in low for word in ("tracking", "consent", "analytics", "gtm")):
            flags.add("tracking")
        if any(word in low for word in ("header", "footer", "navigation", "nav-", "/nav", "menu", "layout")):
            flags.add("shell")
        if (
            low.startswith(("backend/contact/", "backend/contact-public/"))
            or (low.startswith(".github/scripts/") and any(word in low for word in ("contact", "turnstile", "hubspot")))
            or (low.startswith("src/") and any(word in low for word in ("contact", "kontakt", "agency-pages")))
            or (low.startswith("public/assets/") and "agency-pages" in low)
            or (low.startswith("scripts/") and "contact" in low)
            or low == "src/_data/site.json"
        ):
            flags.add("contact")
        if low == "src/pages/index.njk" or "home-motion" in low or "assets/approach/" in low:
            flags.add("homepage")
        if any(word in low for word in ("performance", "preview-cache", "cache_activation")):
            flags.add("cache")
        if suffix in {".js", ".mjs", ".css"} and any(word in low for word in ("motion", "scroll", "approach", "hero", "adaptive")):
            flags.add("motion")
        if low == "src/pages/index.njk":
            flags.add("motion")
    return flags


STRUCTURE_TOKEN = re.compile(r"<[^>]+>|\{\{.*?\}\}|\{%.*?%\}|\{#.*?#\}", re.DOTALL)


def _template_change_is_text_only(diff_text):
    """Allow A only when changed page-template lines preserve their markup/template structure."""
    removed = []
    added = []
    hunks = []
    current = None
    for line in diff_text.splitlines():
        if line.startswith("@@"):
            if current is not None:
                hunks.append(current)
            current = {"removed": [], "added": []}
        elif current is not None and line.startswith("--- "):
            continue
        elif current is not None and line.startswith("+++ "):
            continue
        elif current is not None and line.startswith("-") and not line.startswith("---"):
            current["removed"].append(line[1:])
        elif current is not None and line.startswith("+") and not line.startswith("+++"):
            current["added"].append(line[1:])
    if current is not None:
        hunks.append(current)
    if not hunks:
        return False

    for hunk in hunks:
        old_lines, new_lines = hunk["removed"], hunk["added"]
        # Pure additions/deletions can introduce or remove page structure/content blocks.
        if len(old_lines) != len(new_lines):
            return False
        old_structure = [STRUCTURE_TOKEN.findall(line) for line in old_lines]
        new_structure = [STRUCTURE_TOKEN.findall(line) for line in new_lines]
        if old_structure != new_structure:
            return False
    return True


def classify_paths(paths, line_changes=None, source_diffs=None):
    """Return (tier, flags, reason); unknown changes fail safely to full audit."""
    line_changes = line_changes or {}
    source_diffs = source_diffs or {}
    paths = sorted(set(p.replace("\\\\", "/") for p in paths))
    flags = _flags_for(paths)
    if not paths:
        return "C", flags, "No reliable changed-file list; fail safe."
    total_lines = sum(max(0, int(line_changes.get(p, 0))) for p in paths)
    if len(paths) > 30 or total_lines > 1200:
        return "C", flags, f"Large change set ({len(paths)} files, {total_lines} changed lines)."

    assigned = []
    for path in paths:
        low = path.lower()
        suffix = Path(low).suffix

        if (
            low.startswith(".github/")
            or low.startswith("scripts/")
            or low.startswith("docs/seo/")
            or low in {"package.json", "package-lock.json", "eleventy.config.js",
                       "docs/sitemap-kandidat-nach-freigabe.xml", "public/robots.txt",
                       ".htaccess"}
            or path in CRITICAL_DATA
        ):
            assigned.append("C")
            continue

        if low == "src/pages/index.njk":
            assigned.append("B")
            continue

        if low.startswith("src/pages/"):
            if _template_change_is_text_only(source_diffs.get(path, "")):
                assigned.append("A")
            else:
                assigned.append("B")
            continue

        if (
            low.startswith("src/_includes/")
            or low.startswith("src/layouts/")
            or low.startswith("src/components/")
            or low.startswith("public/assets/fonts/")
        ):
            assigned.append("B")
            continue

        if low.startswith("src/assets/"):
            if suffix in {".css", ".js", ".mjs"}:
                risky = any(marker in low for marker in HIGH_RISK_ASSET_MARKERS)
                if risky or int(line_changes.get(path, 0)) > 80:
                    assigned.append("B")
                else:
                    assigned.append("A")
            else:
                assigned.append("B")
            continue

        if low.startswith("public/assets/"):
            name = Path(low).name
            if suffix in {".css", ".js", ".mjs"}:
                risky = any(marker in name or marker in low for marker in HIGH_RISK_ASSET_MARKERS)
                if risky or int(line_changes.get(path, 0)) > 80:
                    assigned.append("B")
                else:
                    assigned.append("A")
                continue
            if suffix in IMAGE_SUFFIXES:
                assigned.append("A")
                continue
            assigned.append("C")
            continue

        if low.startswith("src/posts/") or path in SAFE_DATA or low == "docs/creaid-media-style-guide.html":
            assigned.append("A")
            continue

        if low.startswith(("src/", "public/", "docs/")):
            assigned.append("C")
            continue

        assigned.append("C")

    tier = max(assigned, key=lambda value: TIERS[value])
    if tier == "A":
        reason = "Content, price, metadata, media or small non-critical asset change."
    elif tier == "B":
        reason = "Template, component, responsive, navigation or interactive change."
    else:
        reason = "Build, dependency, route, SEO architecture, workflow or unclassified change."
    return tier, flags, reason


def cap_tier(tier, flags, event, message=""):
    """The full audit (C) runs weekly or on request, never by default on PRs and pushes."""
    if tier != "C" or event not in {"pull_request", "push"} or FULL_CHECK_MARKER in message:
        return tier, flags
    return "B", set(flags) | {"broad_change"}


def _git(*args):
    return subprocess.check_output(["git", *args], text=False)


def _resolve_bases(head):
    event = os.environ.get("EVENT_NAME", "")
    base = os.environ.get("BASE_SHA", "").strip()
    valid = lambda value: bool(re.fullmatch(r"[0-9a-f]{40}", value)) and value != "0" * 40
    if event == "pull_request":
        base_ref = os.environ.get("BASE_REF", "main").strip() or "main"
        current_base = ""
        try:
            current_base = _git("rev-parse", f"origin/{base_ref}").decode().strip()
        except subprocess.CalledProcessError:
            current_base = base
        if valid(current_base) and valid(head):
            try:
                merge_base = _git("merge-base", current_base, head).decode().strip()
                return merge_base, current_base
            except subprocess.CalledProcessError:
                return "", current_base
        return "", current_base or base
    if valid(base):
        return base, base
    if event == "workflow_dispatch":
        try:
            parent = _git("rev-parse", "HEAD^").decode().strip()
            return parent, parent
        except subprocess.CalledProcessError:
            return "", ""
    return "", ""


def _parse_name_status(raw):
    fields = raw.decode("utf-8", errors="strict").split("\0")
    if fields[-1] != "":
        raise RuntimeError("Unexpected NUL-delimited git diff.")
    fields = fields[:-1]
    if len(fields) % 2:
        raise RuntimeError("Unexpected name-status field count.")
    rows = list(zip(fields[0::2], fields[1::2]))
    if any(status not in {"A", "M"} for status, _ in rows):
        return [path for _, path in rows], True
    return [path for _, path in rows], False


def _parse_numstat(raw):
    changes = {}
    for item in raw.decode("utf-8", errors="replace").split("\0"):
        if not item:
            continue
        fields = item.split("\t", 2)
        if len(fields) != 3:
            continue
        added, deleted, path = fields
        if added.isdigit() and deleted.isdigit():
            changes[path] = int(added) + int(deleted)
        else:
            changes[path] = 0
    return changes


BUILD_AFFECTING_SCRIPTS = {
    "scripts/canonical-page-links.mjs",
    "scripts/heading-dot.mjs",
    "scripts/heading-semantics.mjs",
    "scripts/journal-editorial.mjs",
    "scripts/optimize-preview-images.py",
    "scripts/prepare-pages.mjs",
    "scripts/routes.mjs",
    "scripts/performance/prepare-candidate.mjs",
}
DEPLOY_PREP_SCRIPTS = {
    ".github/scripts/prepare-ionos.mjs",
    ".github/scripts/prepare-preview-cache.mjs",
    ".github/scripts/prepare-production-indexing.mjs",
    # Production SSI packaging changes must redeploy even without a content diff.
    "scripts/modular-v3/package.mjs",
    "scripts/modular-v3/production_routing.py",
    "scripts/modular-v3/upload_payload.py",
    "scripts/modular-v3/pinned_release.py",
}


def _package_requires_static_deploy(base_sha, head_sha):
    try:
        before = json.loads(_git("show", f"{base_sha}:package.json"))
        after = json.loads(_git("show", f"{head_sha}:package.json"))
        for key in ("dependencies", "devDependencies", "optionalDependencies", "peerDependencies", "engines", "type"):
            if before.get(key) != after.get(key):
                return True
        before_scripts = before.get("scripts", {})
        after_scripts = after.get("scripts", {})
        return any(before_scripts.get(key) != after_scripts.get(key) for key in ("build", "prebuild", "postbuild"))
    except Exception:
        return True


def requires_static_deploy(paths, base_sha="", head_sha=""):
    """Whether a change affects the generated public site, not a workflow or separate backend."""
    for path in paths:
        low = path.lower()
        if low.startswith(("src/", "public/")):
            return True
        if low in {
            "eleventy.config.js", ".htaccess",
            "docs/creaid-media-style-guide.html",
            "docs/sitemap-kandidat-nach-freigabe.xml",
        }:
            return True
        if low == "package-lock.json":
            return True
        if low == "package.json" and _package_requires_static_deploy(base_sha, head_sha):
            return True
        if path in BUILD_AFFECTING_SCRIPTS or path in DEPLOY_PREP_SCRIPTS:
            return True
    return False


def quick_asset_change(paths, changed_lines, force_full=False):
    """Only tiny allowlisted changes may bypass the full build and browser matrix."""
    return (
        bool(paths)
        and len(paths) <= 20
        and not force_full
        and all(QUICK_ASSET_PATTERN.fullmatch(path) for path in paths)
        and (not (set(paths) & QUICK_CODE_ASSETS) or changed_lines <= 400)
    )


def is_relevant_path(path):
    low = path.lower()
    return (
        low.startswith(("src/", "public/", "backend/", "scripts/", ".github/scripts/", ".github/workflows/", ".github/requirements-"))
        or low.startswith("docs/seo/")
        or low in {
            "package.json", "package-lock.json", "eleventy.config.js",
            ".gitignore", ".npmrc", ".nvmrc", ".htaccess",
            "docs/sitemap-kandidat-nach-freigabe.xml",
            "docs/creaid-media-style-guide.html",
        }
    )



# Narrow publishing lane for new, indexable static pages. All other C changes
# keep the complete audit. A change to deployment code itself is never eligible.
CONTENT_ROUTE_DATA = {
    "src/_data/routes.json", "src/_data/pages.json", "src/_data/headingPlan.json",
    "src/_data/pillars.json", "src/_data/serviceDepth.json", "src/_data/editorialLinks.json",
    "src/_data/site.json", "docs/sitemap-kandidat-nach-freigabe.xml",
    "docs/seo/phase-3/page-ownership.json",
}

def content_route_additions(paths, base_sha, head_sha, force_full=False):
    if force_full or len(paths) > 30 or "src/_data/routes.json" not in paths:
        return []
    if any(path not in CONTENT_ROUTE_DATA and
           not re.fullmatch(r"src/pages/[a-z0-9-]+\.njk", path) for path in paths):
        return []
    try:
        def read_json(ref, path):
            return json.loads(_git("show", f"{ref}:{path}"))
        before = read_json(base_sha, "src/_data/routes.json")
        after = read_json(head_sha, "src/_data/routes.json")
        if not before or any(after.get(key) != value for key, value in before.items()):
            return []
        new_keys = set(after) - set(before)
        if not new_keys or len(new_keys) > 5 or len(set(after.values())) != len(after):
            return []
        for key in new_keys:
            if f"src/pages/{key}.njk" not in paths:
                return []
            if not re.fullmatch(r"/[a-z0-9-]+(?:/[a-z0-9-]+)*", after[key]):
                return []
        if "src/_data/site.json" in paths:
            old_site = read_json(base_sha, "src/_data/site.json")
            new_site = read_json(head_sha, "src/_data/site.json")
            old_services = old_site.pop("branchServices", [])
            new_services = new_site.pop("branchServices", [])
            existing_services = [item for item in new_services if item.get("pageKey") not in new_keys]
            added_services = [item for item in new_services if item.get("pageKey") in new_keys]
            if old_site != new_site or existing_services != old_services:
                return []
            if any(item.get("href") != after[item["pageKey"]] for item in added_services):
                return []
        sitemap = "docs/sitemap-kandidat-nach-freigabe.xml"
        def urls(ref):
            root = ET.fromstring(_git("show", f"{ref}:{sitemap}"))
            values = [node.text for node in root.findall(".//{*}loc")]
            if len(values) != len(set(values)) or not values:
                raise ValueError("Invalid sitemap URL set")
            return set(values)
        expected = {"https://creaid-media.de" + after[key] for key in new_keys}
        if urls(head_sha) != urls(base_sha) | expected:
            return []
        # Include every directly edited existing page in browser coverage.
        page_keys = {Path(path).stem for path in paths if path.startswith("src/pages/")}
        if not page_keys <= set(after):
            return []
        parents = {after[key].rsplit("/", 1)[0] or "/" for key in new_keys}
        return sorted({after[key] for key in page_keys} | (parents & set(after.values())))
    except (subprocess.CalledProcessError, ValueError, TypeError, KeyError, AttributeError, ET.ParseError):
        return []


def classify_command():
    head = os.environ.get("HEAD_SHA", "").strip() or _git("rev-parse", "HEAD").decode().strip()
    diff_base, baseline_base = _resolve_bases(head)
    flags = set()
    paths = []
    relevant_paths = []
    changed_lines = 0
    force_full = False
    quick_assets = False
    quick_components = False
    deploy_required = False
    skip = False
    content_routes = []
    if not re.fullmatch(r"[0-9a-f]{40}", diff_base):
        tier, flags, reason = "C", {"unknown"}, "Diff base unavailable; fail safe."
    else:
        try:
            raw = _git("diff", "--name-status", "--no-renames", "-z", diff_base, head, "--")
            paths, force_full = _parse_name_status(raw)
            changes = _parse_numstat(_git("diff", "--numstat", "--no-renames", "-z", diff_base, head, "--"))
            relevant_paths = [path for path in paths if is_relevant_path(path)]
            if not relevant_paths:
                skip = True
                tier, flags = "A", set()
                reason = "No website, backend or workflow inputs changed; skip expensive QA."
            else:
                relevant_changes = {path: changes.get(path, 0) for path in relevant_paths}
                changed_lines = sum(relevant_changes.values())
                source_diffs = {}
                for path in relevant_paths:
                    if path.startswith("src/pages/") and path.endswith(".njk"):
                        source_diffs[path] = _git(
                            "diff", "--no-ext-diff", "--unified=0", diff_base, head, "--", path
                        ).decode("utf-8", errors="strict")
                tier, flags, reason = classify_paths(relevant_paths, relevant_changes, source_diffs)
                if force_full:
                    tier, reason = "C", "Deletion, rename or type change detected; full audit required."
                if tier == "C" and changed_lines <= 1200 and diff_base == baseline_base:
                    content_routes = content_route_additions(paths, diff_base, head, force_full)
                    if content_routes:
                        tier, reason = "B", "Additive static routes; targeted browser and SEO checks."
                        flags.add("content_routes")
                quick_assets = quick_asset_change(paths, changed_lines, force_full)
                # A newly added or mixed template must not enter the component lane.
                only_modified = all(status == "M" for status in raw.decode("utf-8").split("\0")[:-1:2])
                quick_components = quick_component_change(paths, changed_lines, force_full or not only_modified)
                deploy_required = requires_static_deploy(relevant_paths, diff_base, head)
        except (subprocess.CalledProcessError, UnicodeError, RuntimeError) as exc:
            tier, flags, reason = "C", {"unknown"}, f"Git diff unavailable ({exc}); fail safe."

    try:
        message = _git("log", "-1", "--format=%B", head).decode("utf-8", errors="replace")
    except subprocess.CalledProcessError:
        message = ""
    uncapped = tier
    tier, flags = cap_tier(tier, flags, os.environ.get("EVENT_NAME", ""), message)
    if tier != uncapped:
        reason += " Full audit runs weekly; standard checks here."

    output = os.environ.get("GITHUB_OUTPUT")
    if output:
        with open(output, "a", encoding="utf-8") as handle:
            print(f"tier={tier}", file=handle)
            print(f"content_routes={json.dumps(content_routes)}", file=handle)
            print(f"flags={','.join(sorted(flags)) or 'none'}", file=handle)
            print(f"base_sha={diff_base}", file=handle)
            print(f"baseline_sha={baseline_base}", file=handle)
            print(f"changed_files={len(paths)}", file=handle)
            print(f"relevant_files={len(relevant_paths)}", file=handle)
            print(f"changed_lines={changed_lines}", file=handle)
            print(f"quick_assets={'true' if quick_assets else 'false'}", file=handle)
            print(f"quick_components={'true' if quick_components else 'false'}", file=handle)
            print(f"deploy_required={'true' if deploy_required else 'false'}", file=handle)
            print(f"skip={'true' if skip else 'false'}", file=handle)
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        with open(summary, "a", encoding="utf-8") as handle:
            handle.write("### CreAid-Media QA routing\n\n")
            handle.write(f"- **Tier:** {tier}\n- **Reason:** {reason}\n")
            handle.write(f"- **Diff base:** {diff_base}\n- **Baseline commit:** {baseline_base}\n")
            handle.write(f"- **Changed files:** {len(paths)}\n- **Relevant files:** {len(relevant_paths)}\n")
            handle.write(f"- **Flags:** {', '.join(sorted(flags)) or 'none'}\n")
            handle.write(f"- **SSI component fast-lane candidate:** {quick_components}\n")
            handle.write(f"- **Static production deploy:** {'required' if deploy_required else 'not required'}\n")
            handle.write(f"- **Expensive QA skipped:** {'yes' if skip else 'no'}\n")
            if paths:
                handle.write("\nChanged paths:\n")
                for path in paths[:80]:
                    handle.write(f"- '{path}'\n")
    print(json.dumps({"tier": tier, "flags": sorted(flags), "base": diff_base, "baselineBase": baseline_base,
                      "changedFiles": len(paths), "relevantFiles": len(relevant_paths),
                      "changedLines": changed_lines, "quickAssets": quick_assets, "quickComponents": quick_components,
                      "deployRequired": deploy_required, "skip": skip,
                      "reason": reason, "paths": paths}, ensure_ascii=False, indent=2))


class ClassifierTests(unittest.TestCase):
    def test_content_and_prices_are_fast(self):
        tier, flags, _ = classify_paths(
            ["src/posts/seo-handwerk.njk", "src/_data/pricing.json", "src/_data/pages.json"],
            {"src/posts/seo-handwerk.njk": 120, "src/_data/pricing.json": 12, "src/_data/pages.json": 8},
        )
        self.assertEqual(tier, "A")
        self.assertIn("pricing", flags)
        self.assertIn("journal", flags)
        self.assertIn("seo", flags)

    def test_camel_case_article_data_is_fast(self):
        for path in ("src/_data/wordpressPreviewDrafts.json", "src/_data/wordpressPreviewArticles.json",
                     "src/_data/editorialLinks.json"):
            tier, flags, _ = classify_paths([path, "src/posts/seo-handwerk.njk"], {path: 4})
            self.assertEqual(tier, "A")
            self.assertIn("seo", flags)
        self.assertEqual(classify_paths(["src/_data/headingPlan.json"])[0], "C")

    def test_full_audit_is_weekly_or_on_request(self):
        for event in ("pull_request", "push"):
            self.assertEqual(cap_tier("C", {"contact"}, event), ("B", {"contact", "broad_change"}))
            self.assertEqual(cap_tier("C", set(), event, "Release [full-check]")[0], "C")
            self.assertEqual(cap_tier("A", {"seo"}, event), ("A", {"seo"}))
        self.assertEqual(cap_tier("C", set(), "workflow_dispatch")[0], "C")

    def test_quick_component_scope(self):
        footer = "src/_includes/partials/footer-global.njk"
        self.assertTrue(quick_component_change([footer], 3))
        self.assertFalse(quick_component_change([footer], 81))
        self.assertFalse(quick_component_change([footer], 3, True))
        self.assertFalse(quick_component_change([footer, "src/_data/site.json"], 3))
        self.assertFalse(quick_component_change(["src/_includes/partials/pricing-modules.njk"], 3))
        self.assertFalse(quick_component_change([], 0))

    def test_quick_design_assets_use_the_allowlisted_fast_route(self):
        for path in ("public/assets/quick-tweaks.css", "public/assets/quick-tweaks.js"):
            self.assertEqual(classify_paths([path], {path: 10})[0], "A")
            self.assertTrue(requires_static_deploy([path]))
            self.assertTrue(QUICK_ASSET_PATTERN.fullmatch(path))
            self.assertTrue(quick_asset_change([path], 10))
            self.assertFalse(quick_asset_change([path], 401))
            self.assertFalse(quick_asset_change([path], 10, True))
            self.assertFalse(quick_asset_change([path, "README.md"], 10))
        self.assertFalse(QUICK_ASSET_PATTERN.fullmatch("public/assets/other.css"))
        self.assertFalse(QUICK_ASSET_PATTERN.fullmatch("public/assets/other.js"))
    def test_media_and_small_noncritical_css_js_are_fast(self):
        self.assertEqual(classify_paths(["public/assets/blog/hero.webp"])[0], "A")
        self.assertEqual(classify_paths(["public/assets/cards-small.css"], {"public/assets/cards-small.css": 18})[0], "A")
        self.assertEqual(classify_paths(["public/assets/hover-tweak.js"], {"public/assets/hover-tweak.js": 20})[0], "A")

    def test_existing_page_text_edits_are_fast_when_markup_is_unchanged(self):
        diff = """@@ -10 +10 @@
-<h1>Alte Überschrift</h1>
+<h1>Neue Überschrift</h1>
@@ -14 +14 @@
-<p>Alter Absatz mit Text.</p>
+<p>Neuer Absatz mit Text.</p>
"""
        self.assertEqual(
            classify_paths(["src/pages/website-design.njk"], {"src/pages/website-design.njk": 4},
                           {"src/pages/website-design.njk": diff})[0],
            "A",
        )

    def test_page_template_structure_or_template_logic_remains_extended(self):
        cases = [
            """@@ -10 +10,2 @@
-<p>Alter Text</p>
+<p>Neuer Text</p>
+<p>Zusätzlicher Absatz</p>
""",
            """@@ -10 +10 @@
-<a href="/alt/">Link</a>
+<a href="/neu/" class="button">Link</a>
""",
            """@@ -10 +10 @@
-{% if oldFlag %}
+{% if newFlag %}
""",
        ]
        for diff in cases:
            self.assertEqual(
                classify_paths(["src/pages/website-design.njk"], {"src/pages/website-design.njk": 5},
                               {"src/pages/website-design.njk": diff})[0],
                "B",
            )

    def test_homepage_and_shared_templates_never_use_text_only_fast_path(self):
        text_diff = """@@ -10 +10 @@
-<h1>Alt</h1>
+<h1>Neu</h1>
"""
        self.assertEqual(
            classify_paths(["src/pages/index.njk"], {"src/pages/index.njk": 2},
                           {"src/pages/index.njk": text_diff})[0],
            "B",
        )
        self.assertEqual(classify_paths(["src/_includes/header.njk"])[0], "B")

    def test_large_css_js_and_interactive_assets_are_extended(self):
        self.assertEqual(classify_paths(["public/assets/cards.css"], {"public/assets/cards.css": 140})[0], "B")
        self.assertEqual(classify_paths(["public/assets/home-motion-v5.js"], {"public/assets/home-motion-v5.js": 12})[0], "B")
        self.assertEqual(classify_paths(["src/pages/index.njk"])[0], "B")
        self.assertEqual(classify_paths(["src/_includes/header.njk"])[0], "B")

    def test_build_and_architecture_changes_are_full(self):
        for path in ("package-lock.json", "eleventy.config.js", ".github/workflows/creaid-quality.yml",
                     "scripts/routes.mjs", "src/_data/routes.json", "docs/seo/phase-4/reference.json"):
            self.assertEqual(classify_paths([path])[0], "C", path)


    def test_content_route_lane_only_allows_additive_routes(self):
        old = {"index": "/", "webdesign": "/webdesign"}
        new = {**old, "photo": "/webdesign/photo"}
        old_xml = '<urlset><url><loc>https://creaid-media.de/</loc></url></urlset>'
        new_xml = '<urlset><url><loc>https://creaid-media.de/</loc></url><url><loc>https://creaid-media.de/webdesign/photo</loc></url></urlset>'
        paths = ["src/pages/photo.njk", "src/_data/routes.json",
                 "docs/sitemap-kandidat-nach-freigabe.xml"]
        def fake_git(*args):
            ref, path = args[1].split(":", 1)
            if path.endswith("routes.json"):
                return json.dumps(old if ref == "base" else new).encode()
            return (old_xml if ref == "base" else new_xml).encode()
        with patch.object(sys.modules[__name__], "_git", side_effect=fake_git):
            self.assertEqual(content_route_additions(paths, "base", "head"),
                             ["/webdesign", "/webdesign/photo"])
            self.assertEqual(content_route_additions(paths + ["public/.htaccess"], "base", "head"), [])
            self.assertEqual(content_route_additions(paths, "base", "head", True), [])
            new["webdesign"] = "/changed"
            self.assertEqual(content_route_additions(paths, "base", "head"), [])

    def test_mixed_changes_use_highest_tier(self):
        self.assertEqual(classify_paths(["src/posts/a.njk", "src/pages/index.njk"])[0], "B")
        self.assertEqual(classify_paths(["src/posts/a.njk", "package.json"])[0], "C")

    def test_large_change_set_is_full(self):
        self.assertEqual(classify_paths([f"src/posts/{i}.njk" for i in range(31)])[0], "C")
        self.assertEqual(classify_paths(["src/posts/a.njk"], {"src/posts/a.njk": 1300})[0], "C")

    def test_unknown_and_deletions_are_not_fast(self):
        self.assertEqual(classify_paths(["unknown-file.txt"])[0], "C")
        paths, force_full = _parse_name_status(b"D\0src/posts/old.njk\0")
        self.assertEqual(paths, ["src/posts/old.njk"])
        self.assertTrue(force_full)
    def test_static_deploy_routing_separates_site_from_workflow_and_backend(self):
        self.assertTrue(requires_static_deploy(["src/posts/article.njk"]))
        self.assertTrue(requires_static_deploy(["public/assets/blog/hero.webp"]))
        self.assertTrue(requires_static_deploy(["scripts/routes.mjs"]))
        self.assertFalse(requires_static_deploy([".github/workflows/creaid-quality.yml"]))
        self.assertFalse(requires_static_deploy(["scripts/check-browser.mjs"]))
        for path in ("scripts/modular-v3/package.mjs", "scripts/modular-v3/production_routing.py",
                     "scripts/modular-v3/upload_payload.py", "scripts/modular-v3/pinned_release.py"):
            self.assertTrue(requires_static_deploy([path]))
            self.assertEqual(classify_paths([path])[0], "C")
        self.assertFalse(requires_static_deploy(["scripts/modular-v3/verify_production_routing.py"]))
        self.assertFalse(requires_static_deploy(["backend/pricing-manager/app.php"]))
        self.assertFalse(requires_static_deploy(["backend/contact/core.php"]))
    def test_pull_request_uses_current_remote_base_and_merge_base(self):
        event_base = "b" * 40
        current_base = "d" * 40
        head = "c" * 40
        merge_base = "a" * 40
        def fake_git(*args):
            if args[0] == "rev-parse" and args[1] == "origin/main":
                return current_base.encode()
            if args[0] == "merge-base":
                return merge_base.encode()
            raise AssertionError(args)
        with patch.dict(os.environ, {"EVENT_NAME": "pull_request", "BASE_SHA": event_base, "BASE_REF": "main"}):
            with patch.object(sys.modules[__name__], "_git", side_effect=fake_git):
                diff_base, baseline_base = _resolve_bases(head)
        self.assertEqual(diff_base, merge_base)
        self.assertEqual(baseline_base, current_base)

    def test_push_uses_before_commit_for_diff_and_baseline(self):
        base = "b" * 40
        with patch.dict(os.environ, {"EVENT_NAME": "push", "BASE_SHA": base}):
            diff_base, baseline_base = _resolve_bases("c" * 40)
        self.assertEqual(diff_base, base)
        self.assertEqual(baseline_base, base)

    def test_irrelevant_paths_can_skip_expensive_quality_jobs(self):
        self.assertFalse(is_relevant_path("README.md"))
        self.assertFalse(is_relevant_path("docs/meeting-notes.md"))
        self.assertTrue(is_relevant_path(".github/workflows/creaid-quality.yml"))
        self.assertTrue(is_relevant_path("src/posts/article.njk"))
        self.assertTrue(is_relevant_path("backend/pricing-manager/app.php"))

    def test_homepage_navigation_and_minified_assets_are_flagged(self):
        self.assertIn("homepage", classify_paths(["src/pages/index.njk"])[1])
        self.assertIn("shell", classify_paths(["src/_includes/nav.njk"])[1])
        self.assertEqual(classify_paths(["public/assets/gsap.min.js"], {"public/assets/gsap.min.js": 1})[0], "B")
    def test_small_source_css_and_noncritical_js_are_fast_but_responsive_and_forms_are_extended(self):
        self.assertEqual(classify_paths(["src/assets/card-tweak.css"], {"src/assets/card-tweak.css": 16})[0], "A")
        self.assertEqual(classify_paths(["src/assets/pricing-live.js"], {"src/assets/pricing-live.js": 10})[0], "B")
        self.assertEqual(classify_paths(["public/assets/responsive.css"], {"public/assets/responsive.css": 12})[0], "B")
        self.assertEqual(classify_paths(["public/assets/form.js"], {"public/assets/form.js": 12})[0], "B")


    def test_workflow_only_paths_do_not_trigger_backend_integration_tests(self):
        workflow_flags = _flags_for([
            ".github/workflows/contact-production-qa.yml",
            ".github/workflows/pricing-manager-deploy.yml",
        ])
        self.assertNotIn("contact", workflow_flags)
        self.assertNotIn("pricing_backend", workflow_flags)
        self.assertIn("contact", _flags_for(["backend/contact/core.php"]))
        self.assertIn("pricing_backend", _flags_for(["backend/pricing-manager/app.php"]))
        self.assertIn("pricing_backend", _flags_for(["backend/customer-offers/public.php"]))
        self.assertIn("pricing_backend", _flags_for([".github/scripts/install-customer-offers.py"]))


if __name__ == "__main__":
    if len(sys.argv) > 1 and sys.argv[1] == "test":
        unittest.main(argv=[sys.argv[0]])
    else:
        classify_command()
