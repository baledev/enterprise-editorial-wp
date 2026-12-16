# QA report (T14, Issue #100)

Measured on 2026-12-17 on the design of epic #85. These are lab results from one machine, not field data.

## Result

| Criterion | Result |
| --- | --- |
| Text contrast at least 4.5:1 in both modes | Pass, after one fix |
| Keyboard | Pass, after one fix. See [known limits](#known-limits) |
| LCP ≤2.5 s, CLS ≤0.1, INP ≤200 ms on Home and single | Pass in the lab. Home LCP on mobile is close to the limit |
| Security review of the new blocks | No script execution and no permission bypass found. See [security review](security-review.md#new-blocks-of-the-design-issue-100) |
| 390px and 1280px, light and dark | No horizontal scroll on any tested page |

## Environment

The wp-env `tests` instance with the demo content, `pulsetech-theme`, PHP 8.4.28, `WP_DEBUG` and `SCRIPT_DEBUG` on, Redis on. Headless Chromium from Playwright (build 1259), axe-core, Lighthouse 13.8.0. The tools were installed outside the repository and are not project dependencies.

## Fixed

| Finding | Before | After |
| --- | --- | --- |
| Placeholder of the search fields in dark mode (`assets/css/components/listing.css`) | 3.94 to 4.11:1 | 8.31:1 with the default colours (`muted`); 5.96:1 in light mode |
| A code block with long lines could not be focused, so it could not be scrolled by keyboard in browsers that do not focus scroll containers themselves (`functions.php`, `code.css`) | axe `scrollable-region-focusable` | `tabindex="0"` and a focus ring; arrow keys scroll it |

The `tabindex` is added when the block is rendered. Stored content does not change.

## Contrast

- **axe-core** (`color-contrast` and the other WCAG 2.1 A and AA rules): Home, article, topic, tag, author, search, empty search, 404, page, Campaign Landing, an article with a comment and a post with every block, at 390px and 1280px, light and dark. No contrast violation after the fixes.
- **States axe does not test:** hover, focus and placeholder, on the same kinds of pages, with the default palette and the Violet and Ember variations. 2,436 checks, no failure. The variations were applied by overriding their CSS variables, not by saving them in the Site Editor, and were checked at 1280px only.
- axe could not judge the ticker links that are partly outside the visible strip. They use the same colours as the visible ones.
- Not measured: text on an image uploaded by an editor (Hero background), which depends on the image.

## Keyboard

Home, two articles, a topic archive, an empty search, 404 and the post with every block were tabbed through at both widths. There was no focus trap, every stop was visible and had a focus indicator, and the first stop is "Skip to content".

| Control | Checked |
| --- | --- |
| Topics drawer and search | Open with Enter, focus moves inside, Escape closes and returns focus, `aria-expanded` follows |
| Dark mode | Space toggles, `aria-pressed` follows |
| Ticker | Enter pauses and resumes; the label changes |
| Table of contents (`<details>`) | Enter opens; choosing a link closes it |
| Copy link, Copy code | Enter copies and reports "Copied" |

## Core Web Vitals

Lighthouse, median of 5 runs (range in brackets), Query Monitor off. The mobile preset simulates slow 4G and a 4x slower CPU.

| Page | Preset | LCP | CLS | TBT | Performance | Accessibility |
| --- | --- | --- | --- | --- | --- | --- |
| Home | mobile | 2,477 ms (2,402-2,627) | 0.004 | 0 ms | 97 | 100 |
| Home | desktop | 662 ms (661-663) | 0.056 (0.017-0.056) | 0 ms | 99 | 100 |
| Article | mobile | 2,177 ms (2,102-2,177) | 0.052 | 0 ms | 98 | 100 |
| Article | desktop | 542 ms | 0.018 | 0 ms | 100 | 100 |

The LCP element is the lead image on Home and the featured image on the article.

- **INP:** measured separately with the Event Timing API, CPU 4x slower, on both pages at 390px and 1280px, 3 runs each, while using the header buttons, search, ticker, table of contents and Copy link. The slowest interaction was 56 ms.
- **CLS while scrolling:** the sum of all layout shifts up to the end of the page was at most 0.041.
- The Home LCP on mobile has about 20 ms of headroom and one run exceeded 2.5 s. A heavier lead image would fail it.

## Editor

A post with 31 blocks, including every PulseTech block allowed in articles and all six Topic Collection layouts, was inserted, published and reloaded: no invalid block and no console error. The Headline Ticker is not allowed in posts, as intended.

## Known limits

Found, not changed in this issue:

1. **Focus ring in light mode.** The 3px `accent` outline that [DESIGN.md](design/DESIGN.md) specifies is 2.26:1 on white, below the 3:1 of WCAG 1.4.11 for non-text contrast. It passes on the dark header, footer and in dark mode. Changing it means changing the specification.
2. **Duplicate landmark names** (axe `landmark-unique`, best practice). The header menu and the footer menu are both named "Topics", and two ad slots of one size are both named "Advertisement".
3. **Campaign Landing has no `h1`** unless the editor adds one, because the template prints no title.
4. **Not tested:** screen readers, Firefox and Safari, real devices, and the data of real visitors.
