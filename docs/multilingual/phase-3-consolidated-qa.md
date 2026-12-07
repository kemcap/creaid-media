# Phase 3 consolidated QA – 2026-12-07

Source checkpoint: 90ca7256c462ed3abb1fda139b9b9347c411d5b2.

## Static inventory (verified)
- 122 German route keys, 244 localized route entries (122 TR, 122 EN).
- No missing localized source templates, duplicate paths or invalid localized URL patterns.
- 101 body-translated and 21 shell-translated routes per language; no pending entries.
- All 61 existing German article source blobs in the immutable baseline tree are unchanged.

## Consolidated build gate
The existing multilingual preview workflow remains unchanged and mandatory. The test script now also asserts complete coverage and existence of source templates. This commit deliberately does not skip CI. Actual build results are not yet verified.

Translation coverage is not a release approval. Review shared shell text and listing content, semantic language quality, forms/pricing/PDF, mobile and desktop visuals and Phase 4 SEO before any merge or deployment. No origin changes, production indexation or deployment in this checkpoint.

## Build result and correction
Run 47842530135: default build (123 files) and multilingual preview (367 files) succeeded; inventory assertions passed (122 DE, 244 TR/EN). The strict German comparison failed on google-ads-social-media.html because PR checkout tested merge 9bda689dad979927c8f7ef8e2fd2c78f18328816 against the original frozen baseline instead of its actual main parent 73146f5722ff0f8ca377877a282bf798694b2469. The pricing data was changed on main and is byte-identical between that parent and the tested merge. The German source page itself is unchanged between the frozen baseline and feature branch.
Correction: build the exact first parent of the synthetic PR merge for integrated QA, verify the second parent is the intended PR head, and retain the original immutable baseline for manual feature-branch testing. German HTML equality and the restriction to language-switch-only preview differences remain strict. No pricing data or production files modified. Improve failure diagnostics without weakening assertions. Retest required.
