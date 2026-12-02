# Update candidate: "OpenAI Releases a Navier–Stokes Proof Claim: The Evidence and the Dispute" (29 November 2026)

**Prepare-only. Nothing has been written to WordPress.** Existing Blog posts change only through `operations/update-blog-material.php` → `kingy_material_update_post`. That runs under the writer lock and needs the raw-field hash, the retained diff, a backup, rollback and the anonymous after-check (see the publishing policy).

## Target

| Field | Value |
|---|---|
| Post ID | 930744 |
| URL | https://kingy.ai/blog/navier-stokes-ai-proof-claims-dispute/ (unchanged) |
| Published / modified (public API, 29 Nov) | 2026-09-08T01:30:28 / 2026-09-22T19:26:24 |
| Featured media | 930746 (unchanged) |
| Rendered body SHA-256, current | `3cc87557a444af648c7fd5a311c90c8a02a86f80dfaa229c63c99c124b8c6d23` |
| Rendered body SHA-256, candidate | `448bcfa12d82b25b262140d70f21983bdb932d38f96be464eb6d9d721d044800` |
| Diff SHA-256 (`body.diff`) | `9825efbb2a50ce842a9942578fc8d41a35a5276c3055a473e84f17f93b0aa837` |

These hashes are of the public rendered HTML. Under the lock:

1. Fetch the raw fields and confirm the post is still unmodified since 22 September.
2. Apply the six edits in `edit-instructions.json`. Each `find_exactly` string must match the raw body exactly once; if the raw body differs, adjust the anchors to it.
3. Pass the raw hash and the raw diff to the adapter.

## Why this update

The article's evidence stops at 22 September. The tracker record (`math-navier-stokes-forced-blowup-openai-2026`) has had three revisions since then: v3 on 19 Oct, v4 on 4 Nov and v5 on 24 Nov. The status changed on 19 October from "external review pending" to "theorem-to-argument correspondence disputed". The article's "Current status" line still predates that.

## The six changes (material, visible body only)

1. **Dateline:** adds a November 29 update sentence.
2. **Current-status paragraph:** rewritten for 29 November. The claim is public and unrefereed; there is a critique of the Lean correspondence, which doesn't claim the written proof is wrong; there are specialist exposition and commentary, but no completed independent check; Clay lists the problem as active.
3. **New section "What changed from October to November"**, before "How the status changed on September 8". Five short paragraphs:
   - **The Bastounis–Circelli–Hansen critique (arXiv 2610.08144, 6 Oct).** Lemma 8.6 uses one more input derivative in Lean than in the paper, and the pressure-flux bound (10.19) is stated and proved differently. They explicitly disclaim any claim about the written proof's correctness.
   - **Lei and Ren's exposition.** Part I (2609.35406, revised 18 Nov, 245 → 182 pages) and Part II (2611.06869, 4 Nov). They call OpenAI's work "a major advance" and claim no original contribution.
   - **Thomas Hou, SIAM News, 2 Nov.** Not a verification; if correct, it settles C and D, not A and B; the mechanism is extremely unlikely to be observed physically; it cites Constantin–Ignatova–Vicol on the unforced obstruction; it lists what assessment must check.
   - **Cao, Chi and Nie (2609.10262).** A density result that depends on OpenAI's theorem rather than checking it.
   - **What has not changed.** The paper is unchanged since 8 Sep. The repository has one later revision (`f9e8bc5`, 10 Sep, 188 files), which is the one the critique examined, and its review status is still "self-assessed". The Clay page says "Active". Kingy found no OpenAI response to the critique.
4. **Lean-release paragraph:** one added sentence noting the 10 September revision. The existing 8 September pins stay, because that paragraph describes what Kingy inspected then.
5. **Closing summary paragraph:** updated for the dispute and Clay's status.
6. **Update log:** a November 29 entry.

The title, excerpt, slug, featured image, categories and tags are unchanged. The body goes from 4,681 to 5,314 words.

## Policy checks done here

- **Duplicate guard:** I searched all published posts for "Navier-Stokes", "Navier–Stokes", "fluid blowup" and "singularity fluid". Post 930744 is the only one about this event. Other hits mention Navier–Stokes in passing, in roundups or different topics, and are left unchanged. No new post is proposed.
- **Lastmod guard:** this is a material visible body change, shown in `body.diff`.
- **Links:** all 10 new links were tested. Nine return 200. SIAM News blocks automated requests (Cloudflare 403) but loads in a browser, and the commentary was read in full there on 29 November.
- **Honest dates:** the original publication date stays, and the dateline and update log record 29 November.

## Sources read for this update (29 November)

- **Critique:** the abstract, disclaimer and Section 3 (Examples 3.1 and 3.3) of Bastounis–Circelli–Hansen.
- **Other arXiv papers:** abstracts and metadata for Lei–Ren Parts I and II, Cao–Chi–Nie, and Petrillo–Glimm (the last is not used in the update).
- **Hou:** his SIAM News article in full.
- **Clay:** the Navier–Stokes page shows the "Active" label.
- **OpenAI:** the research page (no post-September update found); the paper (166 pages, last-modified 8 Sep); the repository commits and the 10 September `formalization.yaml`.
- **Web search:** found no OpenAI response to the critique.
- **Not read:** Nature's article is paywalled; only its headline and standfirst were visible, and the update doesn't cite it.

## Before release (coordinator)

- [ ] Run the steps above under the writer lock: raw hash, apply edits, raw diff, backup.
- [ ] Editorial and factual review of the new section. Background to confirm: Hou's Caltech affiliation, and the paraphrase of the Constantin–Ignatova–Vicol result, which comes via Hou rather than from the paper itself.
- [ ] Final SEO review (28 November policy). The article is long (5,300 words). Check that the new status is easy to find from the opening, and consider whether the title should signal the dispute. The title is left unchanged here.
- [ ] Preview on desktop and mobile, then run the anonymous after-check.
- [ ] Suggested tracker follow-up (not done here): add a record revision noting the 29 November check, with no new findings since v5.
