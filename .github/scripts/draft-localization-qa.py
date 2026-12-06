"""Only allow incremental draft-localization QA for this isolated, non-release PR."""
import json
import os
import re
import subprocess
import sys
import unittest

BRANCH = "feature/multilingual-de-tr-20261206"
DATA = {"src/_data/languageRoutes.json", "src/_data/languageStrings.json", "src/_data/languageHeadingPlans.json", "docs/multilingual/phase-3-coverage.json"}
def allowed(path):
    return (path in DATA or re.fullmatch(r"src/(tr|en)/[a-z0-9/_-]+\.njk", path) is not None
            or re.fullmatch(r"docs/multilingual/phase-3-batch-[0-9]+\.md", path) is not None)
def eligible(event, repo, changes):
    pr = event.get("pull_request", {})
    return bool(event.get("action") == "synchronize" and pr.get("draft") is True
                and pr.get("number") == 56 and pr.get("base", {}).get("ref") == "main"
                and pr.get("head", {}).get("ref") == BRANCH
                and pr.get("head", {}).get("repo", {}).get("full_name") == repo
                and pr.get("base", {}).get("repo", {}).get("full_name") == repo
                and changes and all(status in {"A","M"} and allowed(path) for status,path in changes))
def git(*args):
    return subprocess.check_output(["git", *args])
def decide():
    try:
        if os.environ.get("GITHUB_EVENT_NAME") != "pull_request":
            return False
        with open(os.environ["GITHUB_EVENT_PATH"], encoding="utf-8") as f:
            event = json.load(f)
        before = event.get("before", "")
        head = event.get("pull_request", {}).get("head", {}).get("sha", "")
        if not all(re.fullmatch("[0-9a-f]{40}", v) for v in (before, head)):
            return False
        if git("rev-parse", "HEAD").decode().strip() != head:
            return False
        git("merge-base", "--is-ancestor", before, head)
        items = git("diff", "--name-status", "--no-renames", "-z", before, head).decode("utf-8").rstrip("\0").split("\0")
        if len(items) % 2:
            return False
        return eligible(event, os.environ["GITHUB_REPOSITORY"], list(zip(items[::2],items[1::2])))
    except (OSError, ValueError, KeyError, subprocess.CalledProcessError, UnicodeError, TypeError):
        return False

class Tests(unittest.TestCase):
    def test_guard(self):
        repo = "kemcap/creaid-media"
        event = {"action":"synchronize","pull_request":{"draft":True,"number":56,"head":{"ref":BRANCH,"repo":{"full_name":repo}},"base":{"ref":"main","repo":{"full_name":repo}}}}
        self.assertTrue(eligible(event,repo,[("A","src/en/new-page.njk"),("M","src/_data/languageRoutes.json")]))
        for path in ["public/assets/a.js","src/pages/index.njk","src/_includes/layouts/base.njk","backend/contact/core.php",".github/workflows/creaid-quality.yml","src/_data/pricing.json","scripts/test-multilingual.mjs"]:
            self.assertFalse(eligible(event,repo,[("M",path)]),path)
        self.assertFalse(eligible(event,repo,[("D","src/en/new-page.njk")]))
        self.assertFalse(eligible(event,repo,[]))
        event["pull_request"]["draft"]=False
        self.assertFalse(eligible(event,repo,[("M","src/en/new-page.njk")]))
        event["pull_request"]["draft"]=True
        event["action"]="ready_for_review"
        self.assertFalse(eligible(event,repo,[("M","src/en/new-page.njk")]))

if __name__ == "__main__":
    if len(sys.argv)>1 and sys.argv[1]=="test":
        unittest.main(argv=[sys.argv[0]])
    else:
        fast=decide()
        with open(os.environ["GITHUB_OUTPUT"],"a",encoding="utf-8") as f:
            print("fast="+str(fast).lower(),file=f)
        print("Draft localization fast path:",fast)
