# Tracker SEO candidate — 26 October 2026 Pacific

This worker made local candidate files only. The coordinator owns the shared writer lock, exact production hashes, private previews, release and anonymous verification.

## Files and destinations

| Candidate file | Destination |
|---|---|
| post-content.html | Saved content for existing hub 925350; title `Math & Science Breakthroughs 2026: Proofs, AI Claims & Updates`; retain slug/canonical/featured media925349 |
| page-kingy-tracker.php | Active child theme root |
| breakthrough-records.php | Active child theme `inc/` |
| breakthrough-landings.php | Active child theme `inc/`, alongside preceding include |
| template-breakthrough-record.php | Active child theme root |
| breakthrough-records-v1.json | Active child theme `data/` |
| breakthrough-landings-v1.json | Active child theme `data/` |
| kingy-breakthrough-watch.php | `/home/r8hacna/public_html/wp-content/plugins/kingy-breakthrough-watch/kingy-breakthrough-watch.php` |

Dataset version2026-10-26.2 contains211 rows/174 stable IDs. All prior210 row objects are equal to the captured baseline. The only scientific append is Kakeya v2. Stored publication fields remain per-revision snapshots; the separate live landing-status JSON reports actual current indexability. Fixed archive chart, table, DOI, licensing and dates are unchanged. Latest-record selection dedupes highest revision without rewriting old rows.

## Private previews before production changes

Build the private mirror locally with:

```
python3 candidate/prepare-private-preview.py /tmp/tracker-seo-private-preview --plugin-source /home/r8hacna/public_html/wp-content/plugins/kingy-breakthrough-watch/kingy-breakthrough-watch.php
```

Upload that generated directory to `/home/r8hacna/kingy-editorial-maintenance/tracker-seo-preview-2026-10-26` (outside public_html). Install `preview-loader.php` as a temporary MU loader. No candidate theme/plugin module loads without the preview flag, logged-in editor capability and valid nonce. The mirror uses a PHP namespace, removes only matching live tracker callbacks for the one private request and loads candidate data through a request-local directory override. Chart URLs retain the original plugin source path. Do not install candidate modules into their live destinations before preview QA.

Save the exact candidate hub content and SEO title to existing draft preview925354 using its existing safe preview path; retain selected hero925349. Do not publish that clone. Generate nonces as the authenticated editor, not as WP-CLI anonymous user0:

* Hub action: `kingy-tracker-seo-preview`; URL existing draft preview plus `kingy_seo_preview=1&_wpnonce=NONCE`.
* Record action: `kingy-breakthrough-preview-STABLE_ID`; URL canonical virtual route plus `kingy_seo_preview=1&_wpnonce=NONCE`. Loader supplies the secondary record-preview flag after authorization.

Preview responses must remain private/no-cache/noindex. Confirm an anonymous copy fails404. Review desktop and exact390px, filters/reset, oneH1, one hero, source-image identity/credits/license, no duplicate imagery, scoped horizontal table scroll, all174 cards, and no document overflow. The record manifest already includes actual imported images935526/935527/935528 and source/image editorial review; `rendered_pass` and `public_ready` remain false until that exact preview passes.

## After exact rendered review

For each passing selected landing, set `public_ready=true`, `review.rendered_pass=true`, record the actual review receipt, then calculate `review.content_sha256` with `kingy_breakthrough_landing_hash($entry)` (PHP JSON serialization, unescaped slash/unicode). The hash covers title, description, sections and complete image metadata; changing these invalidates readiness. Rebuild the private mirror if content/media changed. Keep any blocked landing false; independent passing pages can proceed.

Use one serialized shared-lock release with exact baseline guards and backups, install the candidate files and saved hub title/content/SEO metadata through the approved existing paths, retain post ID and hero, and purge only affected hub/record/export/sitemap paths. Never alter the fixed Zenodo release or automation. Reconcile served scientific dataset version/hash and owner state rather than overwriting a concurrent update.

Anonymous post-release checks: hub canonical/SEO title/H1/meta,174 cards and filters; selected pages200, self-canonical once, index/follow, one source hero, correct credit and scope; an unselected record still noindex/follow; `/?kingy_breakthrough_export=landing-status` accurately reports selected readiness; `/?kingy_breakthrough_export=records-sitemap` contains exactly the passing selected pages and is included once in Yoast sitemap_index.xml. JSON/CSV scientific exports retain all211 rows and schema shape. Remove the temporary MU loader and private mirror after successful release or rollback.

## Local verification

`python3 candidate/validate_candidate.py` checks append-only values, all scientific hashes,174 stable IDs/cards, unchanged filters/reset/script, preserved ItemList and fixed-archive panel, all PHP syntax,15 route/readiness/robots/canonical boundaries, and exact three-page sitemap selection with synthetic review fixtures. It is not a live WordPress/rendering/proof-reproduction receipt.

Baseline production backup: `/home/r8hacna/backups/math-science-tracker-snapshots/20261027T060000Z-seo-initial`; baseline hashes in `baseline/snapshot-state.json`. Coordinator must capture final write-time backups and resulting receipts. Historical Search Console observation September28–October25:7,140 impressions,30 clicks,0.4%CTR; this implementation supplies no measured SEO uplift.
