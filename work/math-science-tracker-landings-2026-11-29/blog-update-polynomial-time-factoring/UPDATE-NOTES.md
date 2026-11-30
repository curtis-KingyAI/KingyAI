# Update candidate: "The polynomial-time factoring rumor is unverified" (29 November 2026)

**Prepare-only. Nothing has been written to WordPress.** Under the publishing policy (`kingy Wiki/.../publishing-policy.md`), an existing Blog post may change only through `operations/update-blog-material.php` → `kingy_material_update_post`. That call needs the existing writer lock, the raw-field hash, the retained diff, a backup, rollback, and the anonymous after-check. This folder holds the candidate that path needs. It is not a replacement for that path.

## Target

| Field | Value |
|---|---|
| Post ID | 938617 |
| URL | https://kingy.ai/blog/polynomial-time-factoring/ (unchanged, no slug change) |
| Published / modified (public API, 29 Nov) | 2026-11-22T00:14:41 / 2026-11-22T00:14:41 |
| Featured media | 938615 (unchanged; this update needs no thumbnail change) |
| Rendered body SHA-256, current | `c0a8c8b723a637380fa3ec616e52015428c87c645fed0936a63054df2a1b0960` |
| Rendered body SHA-256, candidate | `a1aa3e5d7c9bc7da64d7d3d7eef5db84efca98db0ce247741c52ee2fe1535ce9` |
| Diff SHA-256 (`body.diff`) | `cc9b640ae59100cf74913e8f0bf101b5014f36b0dee4ea50094e3067690acae3` |

**These hashes are of the public rendered HTML, not the raw stored fields.** The adapter needs SHA-256 of raw `title + "\n" + body + "\n" + excerpt`, which the public API does not expose. Under the lock:

1. Fetch the raw fields.
2. Confirm the post is still unmodified since 22 November.
3. Apply the four edits in `edit-instructions.json` to the raw body. Each `find_exactly` string must match exactly once. The body appears to be plain HTML with heading IDs; if the raw body differs (block comments, other escaping), adjust the anchors to it, not the other way round.
4. Compute the raw hash and diff from the result, and pass them to `kingy_material_update_post`.

## The four changes (material, visible body only)

1. **Opening paragraph:** "As of November 22" becomes "As of November 29". It also adds one sentence: the Cogentic manuscripts claim faster proven bounds but not polynomial time, linking to the new section.
2. **New section "Update: Google's Cogentic factoring manuscripts"**, before "What would a breakthrough mean for RSA?". Two paragraphs:
   - the two claims, L_N[1/3, 105] randomized and exp(3 (ln N)^{3/4}) deterministic, with Google's AI attribution;
   - why neither is polynomial time, the 105 vs ~1.92 constant, no implementation, Lean not released, and no independent assessment.

   It links to the tracker record and to the 29 November RSA-2048 article.
3. **New "Update log"** before "Sources and further reading", dated 29 November.
4. **Sources paragraph:** adds the two Google Research READMEs, pinned to commit `3f540f42…`.

The title, excerpt, slug, featured image, categories and tags are unchanged. The body goes from 1,017 to 1,296 words. `candidate-body-rendered.html` is the full rendered candidate for preview.

## Policy checks done here

- **Duplicate guard:** I searched all published posts for "Cogentic", "integer factorization", "factoring" and "RSA-2048". Two posts touch the entity set:
  - **This post (938617):** same reader intent ("is polynomial-time factoring real, and what has AI done?"). It is the update target.
  - **939544, the RSA-2048 rumor article (29 November):** a distinct intent. It mentions Cogentic in one table row and already links to this post. Left unchanged.

  No new post is proposed.
- **Lastmod guard:** this is a material visible body change, which `body.diff` shows, so a post save is justified once applied through the adapter.
- **Links:** all 4 new links return 200. The two GitHub links needed a retry after temporary 503s.
- **Honest dates:** the original publication date stays. The update log and the as-of sentence record the 29 November change.

## Before release (coordinator)

- [ ] Run the steps above under the writer lock: raw hash, apply edits, raw diff, backup.
- [ ] Editorial and factual review of the new section. Its claims match the Cogentic READMEs and tracker records (dataset 2026-11-29.2). The "roughly 1.92" sieve constant is background knowledge, the same sentence flagged in the landing review notes.
- [ ] Final SEO review (policy, 28 November): the title and meta description still fit, the heading order is right, the update is easy to find from the opening, and the internal links are useful.
- [ ] Preview on desktop and mobile, then run the anonymous after-check: HTTP 200, canonical, robots, sitemap `lastmod` reflecting the real change.
- [ ] Timing: the tracker link points at the Cogentic record page, which is noindex until its landing is released in PR #24. The link works either way. Releasing the landing first gives the link more value.
