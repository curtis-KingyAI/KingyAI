# Cogentic factoring landing: draft for review (29 November 2026)

Draft only. Nothing here has been deployed, and the landing is not ready to go live: `public_ready` and every review flag are `false`, and there is no image yet. As written, the gate keeps the record noindex and out of the records sitemap.

## What changed (compared with `../math-science-tracker-seo-2026-10-26/candidate/`)

| File | Change |
|---|---|
| `candidate/cogentic-landing-entry.json` | New. The draft landing on its own, for easy review. |
| `candidate/breakthrough-landings-v1.json` | The same entry merged in under `math-cogentic-randomized-integer-factoring-2026`. Version set to `2026-11-29.1-draft`. |
| `candidate/breakthrough-landings.php` | That record ID added to `kingy_breakthrough_landing_ids()`. Nothing else changed. |

Every other file is an unchanged copy from 26 October.

## One landing for two records

The landing sits on the randomized L[1/3] record and covers the deterministic manuscript in its own section, with a link to that record. Splitting them would give two thin pages on the same release.

## Before release

1. **Deploy only the two changed files.** The `breakthrough-records-v1.json` copied here is the 26 October dataset and has no Cogentic records. Production is at `2026-11-29.2`. Don't deploy it.
2. **Diff against production first.** The live `breakthrough-landings.php` and landings JSON may have changed since 26 October. Apply only the added ID and the added entry.
3. **Fact-check these sentences.** They come from background knowledge, not from the tracker record:
   - The general number field sieve runs at about L_N[1/3, 1.92], heuristically (the constant is (64/9)^(1/3)).
   - The best proven randomized bounds were at the L_N[1/2] scale (Lenstra–Pomerance class-group method).
   - Proven deterministic bounds were around N^(1/5) (Harvey 2021; Harvey–Hittmeir). The record warns that earlier unreviewed claims rule out an unqualified "first ever", so the draft says only "proven bounds have so far been".
4. **Image.** Crop the title and abstract from page 1 of the first manuscript (the PDF linked in `credit_url`), as the ETH and local-smoothing landings do. The paper is CC BY 4.0, which permits the crop. Import it, then fill `attachment_id`, `url` and `source_sha256`.
5. **Run the usual release steps from the 26 October DEPLOYMENT.md:** private preview, rendered QA, then set `public_ready`, `editorial_pass`, `image_pass`, `rendered_pass`, `receipt` and `reviewed_on`. Compute `content_sha256` with `kingy_breakthrough_landing_hash()` last, because editing any text or image field changes the hash.
6. **`validate_candidate.py` will fail on purpose.** It expects exactly three selected pages. Update its expected list to four, or drop the check.
7. **Check after release:** the record page returns index/follow, the records sitemap lists four URLs, and the deterministic record still returns noindex/follow.

## Second landing: OpenAI's linear programming claims

| File | Change |
|---|---|
| `candidate/lp-landing-entry.json` | New. The draft landing on its own. |
| `candidate/breakthrough-landings-v1.json` | Entry merged in under `cs-strongly-polynomial-linear-programming-openai-2026`. |
| `candidate/breakthrough-landings.php` | ID added to `kingy_breakthrough_landing_ids()`, which now lists five records. |

One landing covers both manuscripts in OpenAI's family 380: strongly polynomial linear programming (Smale's ninth problem) and the companion disproof of the polynomial Hirsch conjecture. The tracker already treats them as one record. All OpenAI links are pinned to commit `3344da59991ed94f9ba711217b29c1d760badfa6`. The tracker record links to `main`, which can change.

Fact-check these background sentences, which aren't in the tracker record:

- The ellipsoid method (Khachiyan, 1979) and interior-point methods (Karmarkar, 1984) are polynomial but not strongly polynomial.
- Smale's ninth problem comes from his 1998 list of problems for the century.
- Tardos (1986) gave a strongly polynomial method when the matrix entries are small.
- Santos disproved the original Hirsch conjecture in 2010, and the best proven diameter upper bounds are quasi-polynomial (Kalai–Kleitman).
- The consequence for the simplex method. The draft scopes it to edge-following methods on these instances from every starting vertex, based on the scope document's claim about the minimizing and maximizing vertices. A specialist should confirm the wording.

Image: Figure 2 of the first manuscript, prepared as `image-qa/lp-source-figure.png` (see "Landing images" below). The repository is Apache 2.0, the same as the ETH landing.

`validate_candidate.py` now needs five expected pages instead of three. After release, the records sitemap should list five URLs once both new landings pass review.

## Third landing: Axiom's Extended Riemann Hypothesis claim

| File | Change |
|---|---|
| `candidate/erh-landing-entry.json` | New. The draft landing on its own (741 words, six sections). |
| `candidate/breakthrough-landings-v1.json` | Entry merged in under `math-axiom-extended-riemann-hypothesis-totally-real-cm-2026`. |
| `candidate/breakthrough-landings.php` | ID added to `kingy_breakthrough_landing_ids()`, which now lists six records. |

Written from tracker revision 2 (dataset `2026-11-29.2`), which adds Axiom's Hexagon preprint. GitHub links are pinned to commit `c578e9b1b80b7d649bde82eb8f0ff02d176ae301`, the commit the preprint's Appendix A cites. All 11 links returned 200 on 29 November.

Fact-check these sentences, which come from background knowledge rather than the record or Axiom's files:

- A CM field is a totally imaginary quadratic extension of a totally real field, and the rational numbers count as totally real, so the claim contains the classical Riemann hypothesis case.
- Lean and Mathlib certified Alpöge's proof "in November". The tracker record gives 21 November.

Re-check before release. The claim is new and changing fast:

- Repository issue #1 (the documentation file that calls the Colmez input non-global) was open at the time of drafting. If Axiom fixes it, change the sentence in "The three results it assumes" to past tense, or drop it.
- If a new commit or a v2 preprint appears, decide whether to keep the pins to `c578e9b` or move them.
- The Dasgupta–Kakde–Silliman–Wang result is described as "cited as an arXiv preprint" because that is how external.lean cites it. Don't upgrade this to "published" unless the citation changes.

Image: crop the title and abstract from page 1 of the Hexagon PDF (`credit_url`). Hexagon lists the preprint as CC BY 4.0.

**Revised 1 December** to follow tracker record v3 (dataset `2026-12-01.2`). I read both new items directly:

- **Issue #2 (30 November):** GitHub user MJIFmc, unaffiliated, reports rebuilding at `c578e9b` and confirming that all seven theorems depend only on the three literature axioms plus Lean's standard three. Public logs are at `MJIFmc/erh-totally-real-verification`. They say explicitly that this does not check the three cited theorems or the faithfulness of their transcription.
- **PR #3 (30 November, unmerged):** fixes the issue #1 documentation contradiction and adds a small proved lemma that the discriminant term is nonnegative. The tracker calls it a "discriminant-term correction proposal"; it corrects documentation, not mathematics, and does not change the axioms.

The landing now replaces "build reported by Axiom itself / no independent verification" with the outside build report and its limits. It notes the unmerged fix, and drops "an independent build" from the list of future evidence ("a further independent build" remains). It is now 808 words. All three new links return 200.



`validate_candidate.py` now needs six expected pages. After release, the records sitemap should list six URLs once all three new landings pass review.

## Fourth landing: OpenAI's prime gap claims (added after PR #24 was opened)

| File | Change |
|---|---|
| `candidate/primegaps-landing-entry.json` | New. The draft landing on its own (710 words, six sections). |
| `candidate/breakthrough-landings-v1.json` | Entry merged in under `math-prime-gap-186-bound-2026`. |
| `candidate/breakthrough-landings.php` | ID added; the list now names seven records. |

One landing covers both GPT-6 Astra prime-gap records. The 186 short-gap record is the main subject. The long-gap result gets its own section, with a link to its record (`math-long-prime-gaps-iterated-log-bound-2026`).

**The tracker records are stale.** Both were last checked on 7 September. On 29 November I checked:

- **Repositories:** `openai/PrimeGaps186` and `openai/LongGapsBetweenPrimes` are unchanged since 2 and 3 September, and neither has any issues. Links are pinned to `61340d0b74163003b32756bb16e91d9209a5e330` and `03a1190d0bc5502d9f54eeb60ad3e45e22b0df0b`.
- **Independent review:** a web search found no independent assessment. One wiki page claims nine external mathematicians validated the result, but no other source supports that, and the landing does not repeat it.
- **Rival results:** MathWorld's Bounded Gaps Between Primes entry (last updated 29 November) lists five claimed improvements on 246, made between 30 August and 3 September. They are 240 (Stadlmann), 240 (H. Zhang / GPT-5.6 Sol), 236 (Kintali), 212 (Charton et al. / AxiomProver) and 186 (OpenAI). The tracker has no records for the first four. The landing cites MathWorld's table for them.

**Suggested tracker-record update (not made here):**

- Both records should get a new revision with a 29 November check date.
- The 186 record says it improves "a concurrent 240 result". It should mention the 236 and 212 claims as well.
- The long-gap record's "resisted improvement for more than 80 years" repeats OpenAI's framing. Ford, Green, Konyagin, Maynard and Tao had already improved Rankin's bound, and so had GPT-5.6 Sol. The landing states the smaller gain over the best earlier bound.

**Fact-check these background sentences:**

- Zhang 2013 at 70 million, Maynard and Tao, and Polymath at 246 "for over a decade". The figures come from the paper; the years are background.
- Rankin's bound dates from 1938, and Robert Rankin is the author's full name.
- Maynard and, independently, Ford–Green–Konyagin–Tao improved Rankin in 2014.
- "The gain over the best earlier bound still grows without limit". This follows from comparing the paper's bound with the GPT-5.6 Sol bound the paper cites. A specialist should confirm the wording.

**Image (needs a decision):**

- **What I used:** `image-qa/primegaps-source-certificate.png` (1290×455, SHA-256 `9f326f1f58293517eb6026bf6f82ef5cf62a0e14ba12502a1bfe0c966b5a73a6`). It is the title and abstract of OpenAI's *Numerical certificate for prime gaps at most 186*, from the Apache-licensed `PrimeGaps186` repository.
- **Why not the main paper:** both main papers are hosted on cdn.openai.com with no license stated, so I did not crop them.
- **No figures exist:** neither paper nor the certificate contains a figure, only text and number tables.
- **Duplicate check:** the nearest match is dHash 14, against the live ETH image. That passes the 12 threshold, but it is the closest of any new image, because both use the same typeset style. This would be a fifth text crop out of seven landings.
- **Decision (29 November 2026): Curtis approved the certificate crop** as this landing's image. Asking OpenAI for permission to use a crop of the main paper, or holding the landing, were considered and set aside. The standard image QA still applies at release: contact sheet, rendered-preview check, and a fresh duplicate check against the current feed.
- **Tracker records updated (cleared 1 December):** the 1 December scheduled refresh (dataset `2026-12-01.2`) added `math-prime-gap-186-bound-2026.v2` and `math-long-prime-gaps-iterated-log-bound-2026.v2`. Checked against this landing on 1 December: v2 lists the 240/240/236/212 rivals via MathWorld and keeps the conditional-Lean limits, and v2 of the long-gap record corrects the comparison to "log log X over Rankin, smaller over later bounds". Both now match the landing text. No landing change was needed. This landing can go to review as its own PR, separate from PR #24.

`validate_candidate.py` would need seven expected pages if this landing ships with the other three.

## Landing images (prepared 29 November, not uploaded)

Everything is in `image-qa/`. The contact sheet is `image-qa/landing-images-contact-sheet.png`. Each crop is the title and abstract from page 1 of the PDF named in that entry's `credit_url`, rendered at 220 dpi with `pdftoppm`. No text was retyped, recoloured or rearranged.

| Landing | File | Size | SHA-256 (use as `source_sha256`) |
|---|---|---|---|
| Cogentic factoring | `cogentic-source-manuscript.png` | 1349×642 | `74d223e9daafccb2016a748ca5bedfe3eeae6a897447f8b9d0544235478dfcea` |
| Linear programming | `lp-source-figure.png` (Figure 2, page 7) | 1275×478 | `04954f6548520f2effcbc2ed1a8c7b703c173e4b8f6e6acb44e1e00fc07d16ca` |
| Axiom ERH | `erh-source-manuscript.png` | 1391×860 | `179f58a5ec904039df6feafb826563df9700766b0d404551906ac17844a7d18c` |

Source PDFs (in `image-qa/source/`), SHA-256: Cogentic `9ac07593…4d537d`, OpenAI LP `96ac1c55…000f68`, Hexagon `1131b33a…6797`.

Notes for the image reviewer:

- **Cogentic:** the first abstract paragraph only. The second paragraph is cut so the image isn't too tall. On the page there is a large empty band between the title and "Abstract", and 146 rows of blank white space were removed from it. No text moved. The footnote marker (*) after the title is kept; the footnote itself, which carries the AI disclosure, is not in the crop.
- **Linear programming:** Figure 2 (page 7), the paper's flow diagram of how the algorithm answers a price query. The diagram only; the caption is not included. It replaced a title-and-abstract crop to add variety (see below). The entry's `alt`, `credit` and `caption` are updated to match, in both the entry file and the merged landings JSON. The rejected options are in `image-qa/candidates/`:
  - the original title crop.
  - Figure 1, a two-panel plot that looks too much like the live local-smoothing image: two panels, the same teal and rust palette.
- **Axiom ERH:** the full abstract, including the paragraph naming the three assumed results. The Hexagon identifier printed down the left margin is excluded.
- **Duplicate check:** a 64-bit dHash against the 58 images in the 26 October pool (`../math-science-tracker-seo-2026-10-26/image-qa/recent/` plus the three live landing images). The nearest distances were 19, 21 and 19, all above the 12 review threshold. Between the three new crops they were 20 to 26. This was superseded by the live-site check below.
- **Thumbnail readability:** at 390 px the linear programming title reads clearly. The Cogentic and ERH titles are small but legible, and the abstract text is not readable at card size. That matches the live ETH image.
- **Variety (rule 3):** the six landings now have three text crops (ETH, Cogentic, ERH) and three source figures (local smoothing, Kakeya, linear programming). Checked on 29 November:
  - The Axiom preprint has no figures at all, so a text crop is the only source image available for it.
  - Of the linear programming paper's five figures, Figures 3 to 5 are internal details of later sections.
  - The Cogentic crop stays because it shows the 105 constant the landing discusses.
  - The rerun duplicate check gave nearest distances of 19, 19 and 19, and 20 to 22 between the three new images.

### Duplicate check against the live site (29 November)

Raw data and results are in `image-qa/feed-2026-11-29/`; see `duplicate-check-results.json` and `pool.json`.

- **Pool:** 146 unique images, all downloaded and compared. They came from:
  - the featured images and body images of the 50 most recently published items across every public content type, plus the 50 newest posts. Together that is 56 items, dated 20 to 29 November.
  - the card images on the homepage, `/news/`, the tracker page and the RSS feed.
- **Method, per rule 9:**
  - SHA-256 of the file bytes and of the decoded pixels, for exact duplicates.
  - A 64-bit dHash and a 64-bit pHash, for near-duplicates.
- **Result:** no exact matches, and nothing at distance 12 or under on either hash for any of the three images.
  - Cogentic: the closest is dHash 16, against `2026/11/polynomial-time-factoring-chart.png`. That is a chart in the factoring blog post, a different image on a related topic.
  - Linear programming: the closest is dHash 18, against a SpaceX article chart.
  - Axiom ERH: the closest is dHash 14, against a hardware comparison chart.
- **Not covered:**
  - *Scheduled* posts. The public REST API only lists published items. Someone with WordPress access must check any scheduled items before upload.
  - The rendered-page check after upload, which rule 9 requires separately at desktop and mobile sizes.

After import, fill `attachment_id`, `url` and `source_sha256` in each entry. Compute `content_sha256` last.

## Sources used

- Google Research release index, both READMEs and both manuscripts, all at commit `3f540f420bfae7e6ce48365a68d0ae003feb2f87`. The READMEs were read on 29 November and match the tracker records.
- Kingy tracker records `math-cogentic-randomized-integer-factoring-2026` and `math-cogentic-deterministic-subexponential-factoring-2026` (dataset `2026-11-29.2`).
- OpenAI `history.md`, `lean/docs/380.md` and the two family 380 manuscripts, at commit `3344da59991ed94f9ba711217b29c1d760badfa6` (read 29 November). Tracker record `cs-strongly-polynomial-linear-programming-openai-2026`.
- Axiom's `README.md`, `main.lean` and `external.lean` at commit `c578e9b1b80b7d649bde82eb8f0ff02d176ae301`, issue #1, and the Hexagon preprint 2611.01389v1 (abstract, provenance statement and Appendix A, pages 69–71), all read on 29 November. Tracker record `math-axiom-extended-riemann-hypothesis-totally-real-cm-2026` revision 2.
- Kingy did not read the full PDFs, audit the proofs or run any algorithm. The draft says so on the page.
