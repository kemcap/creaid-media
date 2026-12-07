# Phase 6 – IONOS release integration review, 2026-12-07

Previous commit fd64c8eb883056fbee5b5d0de3226e646b2de6a7: multilingual preview QA 47851201776, general gate 47851201701, journal inventory 47851201685 all passed. Calculator exclusion and isolated hosted contact QA are covered by that multilingual workflow.

This increment creates an offline-only review artifact for 244 nested TR/EN HTML files with strict exact path allowlist, canonical/language/noindex checks, SHA-256 file manifest and 122 German comparison entries. The future 354-URL sitemap remains a review file; no executable server rules, assets, credentials or production writes. The existing verified IONOS deployment and German output are untouched. The review is intentionally not deployable.

## Integration requirements for a real release
- Production preparation currently enumerates flat German routeFiles; prepare-ionos writes preview rules and manifest, prepare-production-indexing rewrites robots/canonical host policy in both normal and cache trees. Extend only via an explicit release policy, with exact published locale route map and approved per-route indexability. Preserve default builds and all existing German routes and redirects.
- upload-ionos release_files can enumerate nested entries but currently sorts on basename index.html, losing nested pages in the final list. Correct by matching full relative root index.html, not basename. incremental-ionos safe_path explicitly denies all nested HTML; authorize only exact paths in validated locale inventory, never a generic prefix. Extend public_path mapping to canonical trailing slash, verify real HTTP bytes and host protection, keep existing rollback, ownership, no-deletion and API integrity rules.
- Integrate locale HTML into both normal and cache builds before hashing and verifying assets; preserve fingerprint references. Update German production sitemap/SEO checks and live verification to include reciprocal locale groups only when truly indexable. Retain legacy and German byte/policy checks, and require complete tested build digest.
- Existing TR/EN legal pages are drafts and consent simulation is not production-ready. Resolve these before public release; noindex is not an access restriction. Review actual visual artifacts and copy. Price calculator and PDF remain parked; no changes to central calculator.
- No main merge, production deployment, or search console submission in this increment.

## Nested uploader scope implementation
- Fixed the file enumeration bug: only the root index.html is moved to the end; nested language index files are retained.
- Exact 244-path manifest validator and canonical URL map added to incremental uploader, with tests for disabled default, missing/extra routes, mismatched URLs and unsafe paths. Nested pages remain refused unless both the production environment and explicit CREAID_MULTILINGUAL_RELEASE opt-in are present and the manifest matches the authoritative inventory exactly. No existing workflow sets that opt-in. No live release or new credentials.
- Still required: generation of actual approved production manifest, cache/SEO preparation, stale nested tree and rollback tests, legal/consent/visual approval. Do not enable the opt-in before those gates pass.

## Production transformation rehearsal
The new disposable-directory rehearsal exercises the existing normal IONOS preparation, exact nested route manifest, canonical redirects, cache fingerprinting and existing German production policy. It simulates TR/EN index activation and checks canonical/hreflang and proposed sitemap membership across both output variants. All generated indexable HTML is destroyed in finally; only an aggregate JSON report is exported. The standard dist and actual production pipeline stay untouched. No real HTTP/Apache execution or remote upload is claimed by this rehearsal. Existing uploader scope tests now run in the multilingual workflow. CI results pending.
