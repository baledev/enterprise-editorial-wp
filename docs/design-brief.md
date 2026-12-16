# Design brief: PulseTech Magazine

> The production design is in [design/](design/). This brief lists the tokens implemented today.

A technology magazine that puts the readability of long articles first. The values live in `themes/pulsetech-theme/theme.json`; code follows the tokens, not the other way round.

## Colour

Dark values are stored in `settings.custom.dark` and mapped onto the presets by `assets/css/color-scheme.css`, for a system set to dark or for the header toggle (the visitor's choice wins and is kept in `localStorage`). The editor canvas stays light. `ink`, `paper`, `primary` and `accent` keep the same value in both modes.

| Token | Light | Dark | Role |
| --- | --- | --- | --- |
| `background` | `#FFFFFF` | `#0B1020` | Page background |
| `foreground` | `#0B1020` | `#E8EBF2` | Main text |
| `hyperlink` | `#1F5BFF` | `#7A9CFF` | Links in content |
| `line` | `#DFE3EC` | `#27304A` | Dividers, search field border |
| `surface` | `#F3F5F9` | `#151B2E` | Highlight blocks |
| `muted` | `#5B6475` | `#A3ACC0` | Secondary text (excerpt) |
| `frame` | `#0B1020` | `#060914` | Header, footer, mobile menu |
| `ink` | `#0B1020` | same | Dark blocks |
| `paper` | `#FFFFFF` | same | Text on `ink` |
| `primary` | `#1F5BFF` | same | Buttons, kickers |
| `accent` | `#00C2A8` | same | Decoration only (quote rule, logo mark, focus outline) |

Topic colours, used by the header menu and the article kicker:

| Token | Light | Dark |
| --- | --- | --- |
| `topic-ai` | `#6D3FD9` | `#B79CFF` |
| `topic-cloud` | `#0B7285` | `#4FC3D9` |
| `topic-devops` | `#1E7B45` | `#5FD08F` |
| `topic-security` | `#C0262D` | `#FF8A8F` |
| `topic-data` | `#8A5A00` | `#E0B04A` |
| `topic-startup` | `#B0306F` | `#F08CC0` |

## Style variations

**Appearance → Editor → Styles → Browse styles** changes the colours without code. `themes/pulsetech-theme/styles/` holds `violet.json` and `ember.json`; each one carries a full light palette and its own `settings.custom.dark`. Topic colours are the same in all of them. Text pairs (foreground, muted, hyperlink and topic colours on background and surface; paper on primary, ink and frame) reach 4.5:1 in both modes.

A variation chosen in the Site Editor is stored in the database, so a later change to its file does not reach that site until it is chosen again.

## Fonts

Self-hosted variable `woff2`, latin subset, SIL Open Font License 1.1.

| Token | Family | Use |
| --- | --- | --- |
| `heading` | Inter | Headings |
| `body` | Inter | Body text |
| `mono` | JetBrains Mono | Code and metadata (article dates and reading time) |

## Type scale

| Token | Size (min to max) |
| --- | --- |
| `xs` | 0.75rem |
| `small` | 0.875rem |
| `base` | 1rem to 1.125rem |
| `large` | 1.25rem to 1.5rem |
| `xl` | 1.75rem to 2.25rem |
| `xxl` | 2.25rem to 3.5rem |

## Spacing scale

| Token | Name | Value |
| --- | --- | --- |
| `20` | XS | `0.5rem` |
| `30` | S | `clamp(0.75rem, 1vw, 1rem)` |
| `40` | M | `clamp(1rem, 2vw, 1.5rem)` |
| `50` | L | `clamp(1.5rem, 4vw, 3rem)` |
| `60` | XL | `clamp(2.5rem, 7vw, 5rem)` |

## Layout

Content width 720px, `wide` width 1200px. Corner radius 6px (`settings.custom.radius`).

The header menu becomes a drawer at 1024px and below.

The Headline Ticker block is one line of the latest titles, 45 seconds per loop (`settings.custom.ticker`). It pauses with its button or on hover, turns into a still, scrollable list while a link has keyboard focus, and does not move under `prefers-reduced-motion` or without JavaScript. The front page places it under the header.

The Ad Slot block reserves a fixed box (`settings.custom.ad`), filled or empty: billboard 970×250 (320×100 in a column under 970px), in article 728×90 (300×250 under 720px; it overhangs the 720px column by 4px on each side), sidebar 300×250 (hidden at 640px and below) and tall sidebar 300×600 (hidden at 1024px and below). Ad code larger than the box is clipped. The front page places the billboard and both sidebar slots; the in article slot is added by an editor.

The front page (`templates/front-page.html` and the `pulsetech/home` pattern) has, in order: ticker; lead, Latest and Opinion (`272px | 1fr | 272px`; the lead comes first below 1025px); billboard; AI and Cloud; Editor's picks; a dark tutorials band; and the paginated feed beside a 300px sidebar with the newsletter area (`parts/newsletter.html`) and the eight most used tags. The sizes are in `settings.custom.home`. The lead shows the newest `featured` articles (the newest of all without any), Opinion and Tutorials their flags, and no article is listed twice: a section skips what the sections before it in the document show, so a new opinion piece or tutorial can appear in Latest only. A section without articles is hidden. Topic labels on images are white on the light topic colour in both modes (`settings.custom.label`, a copy of the palette values).

Archive, search, author and 404 pages (`templates/{archive,author,search,404}.html`) use the feed and the sidebar of the front page. The first three list their own articles with the Topic Collection `inherit` setting, paginated by `posts_per_page`; the 404 page lists the five newest. The author page is headed by the Author Bio box, and a search without results suggests the topics.

An article has a 720px text column and a 300px sticky sidebar with a 3rem gap (`settings.custom.article`, which also holds the title and body text sizes). The sidebar is empty until the table of contents and the ads exist, and is hidden at 1024px and below. Below the tags it shows the author box (only for authors with biographical info) and up to three related stories of the same topic.

```text
Article                    Archive                      Landing
+----------------------+   +------------------------+   +----------------------+
| header               |   | header                 |   | header               |
| breadcrumb, topic    |   | archive title          |   |######## hero ########|
| title, byline        |   | [card] [card] [card]   |   |#  kicker, title,    #|
| [ image ]     side   |   | [card] [card] [card]   |   |#  button            #|
| body, tags, comments |   | pagination             |   | next section         |
| footer               |   | footer                 |   | footer               |
+----------------------+   +------------------------+   +----------------------+
```
