# PulseTech design specification

Visual reference for `pulsetech-theme` and `pulsetech-core`: [mockup-home.html](mockup-home.html) and [mockup-single.html](mockup-single.html) (fictional content). When a number here differs from a mockup, this document wins.

## Direction

An AI and cloud news portal: dense on Home and archives, roomy on article pages. Signature elements: a colour per topic, a headline ticker and a dark tutorials band.

## Colour

The existing slugs `ink`, `paper`, `primary` and `accent` keep the **same** value in both modes, because saved content may use them. Colours that change between modes are new tokens. No slug may be `text` or `link`: WordPress would generate `.has-text-color` and `.has-link-color`, the classes core uses to mark any block with a custom colour.

| Token | Light | Dark | Role |
| --- | --- | --- | --- |
| `background` (new) | #FFFFFF | #0B1020 | Page background |
| `foreground` (new) | #0B1020 | #E8EBF2 | Main text |
| `hyperlink` (new) | #1F5BFF | #7A9CFF | Links in content |
| `line` (new) | #DFE3EC | #27304A | Dividers |
| `surface` | #F3F5F9 | #151B2E | Highlight boxes, ads, newsletter |
| `muted` | #5B6475 | #A3ACC0 | Secondary text |
| `ink` | #0B1020 | #0B1020 | Header, footer, dark blocks, code blocks |
| `paper` | #FFFFFF | #FFFFFF | Text on `ink` |
| `primary` | #1F5BFF | #1F5BFF | Button background (`paper` text) |
| `accent` | #00C2A8 | #00C2A8 | Decoration; not for text on light backgrounds |

In dark mode the mockup header and footer use #060914 to stand apart from the page.

| Topic | Light | Dark |
| --- | --- | --- |
| AI | #6D3FD9 | #B79CFF |
| Cloud | #0B7285 | #4FC3D9 |
| DevOps | #1E7B45 | #5FD08F |
| Security | #C0262D | #FF8A8F |
| Data | #8A5A00 | #E0B04A |
| Startup | #B0306F | #F08CC0 |

Labels on top of images: white text on the **light** colour, in both modes. Kickers and section rules follow the mode.

## Typography

Inter for headings and body, JetBrains Mono for code and metadata. Self-hosted variable `woff2`, latin subset. Space Grotesk is removed.

| Element | Size | Weight |
| --- | --- | --- |
| Article title | 1.875 to 2.625rem | 700, letter-spacing -0.025em |
| Home lead headline | 1.75 to 2.375rem | 700, -0.02em |
| H2 in article content | 1.5rem | 700 |
| Section title | 1.25rem | 700 |
| Card title / feed title | 1.25 / 1.1875rem | 700 |
| List title | 0.875 to 0.9375rem | 600 |
| Article body | 1.0625rem, line-height 1.75 | 400 |
| Metadata (mono) | 0.75rem | 400 |
| Kicker, label | 0.75rem | 600 |

## Layout

- Container: 1200px at most, 1rem gutter.
- Home top: `272px | 1fr | 272px`, 1.5rem gap (Latest, lead headline, Opinion).
- Home bottom: `1fr | 300px`, 2rem gap.
- Article: `720px | 300px`, 3rem gap, sticky sidebar.
- Radius 6px (small images 4px). No shadows. A section opens with a 3px top rule.
- Image ratios: 16:9 cards, 4:3 small rows, 16:10 feed.

| Width | Change |
| --- | --- |
| ≤1024px | The menu becomes a drawer. The lead headline moves to the top. The article sidebar goes away and the table of contents becomes `<details>`. The 300×600 ad goes away. |
| ≤640px | One column. Sidebar ads go away, the newsletter stays. The feed uses square thumbnails without excerpts. |

## Components

| Component | Behaviour |
| --- | --- |
| Header | Logo, topics, search, dark mode, Subscribe |
| Ticker | 45 seconds per loop, has a pause button, stands still under `prefers-reduced-motion` |
| Topic card | Image, topic label, title, excerpt, author, date |
| Editor's picks | 4 numbered columns (2 at ≤1024, 1 at ≤640) |
| TL;DR | `surface` box, `primary` left rule, a list |
| Table of contents | From H2; the current section is marked with a left rule |
| Code block | `ink` background, file name, Copy button, scrolls horizontally inside the block |
| Reading progress | 3px `accent` line at the top of article pages |
| Author bio | Avatar, name, description, link to the author archive |

## Ads

Heights are reserved in CSS so that there is no layout shift.

| Slot | Desktop | Mobile |
| --- | --- | --- |
| Below the headline area | 970×250 | 320×100 |
| Sidebar | 300×250, 300×600 | hidden |
| In article | 728×90 | 300×250 |

## Accessibility and performance

- Text meets WCAG AA 4.5:1 in both modes.
- Keyboard focus: 3px `accent` outline. Icon buttons have an `aria-label`.
- LCP ≤2.5 s, INP ≤200 ms, CLS ≤0.1.
- The featured image of an article and of the lead headline is not lazy-loaded.
