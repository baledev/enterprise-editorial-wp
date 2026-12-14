# Design brief: PulseTech Magazine

> The production design is in [design/](design/). This brief lists the tokens implemented today.

A technology magazine that puts the readability of long articles first. The values live in `themes/pulsetech-theme/theme.json`; code follows the tokens, not the other way round.

## Colour

Only light values are implemented; dark mode is task T02. `ink`, `paper`, `primary` and `accent` keep the same value in both modes.

| Token | Hex | Role |
| --- | --- | --- |
| `background` | `#FFFFFF` | Page background |
| `text` | `#0B1020` | Main text |
| `link` | `#1F5BFF` | Links in content |
| `line` | `#DFE3EC` | Dividers (not used yet) |
| `surface` | `#F3F5F9` | Highlight blocks |
| `muted` | `#5B6475` | Secondary text (excerpt) |
| `ink` | `#0B1020` | Header, footer, dark blocks |
| `paper` | `#FFFFFF` | Text on `ink` |
| `primary` | `#1F5BFF` | Buttons, kickers |
| `accent` | `#00C2A8` | Decoration only (quote rule) |

Topic colours, not used yet:

| Token | Hex |
| --- | --- |
| `topic-ai` | `#6D3FD9` |
| `topic-cloud` | `#0B7285` |
| `topic-devops` | `#1E7B45` |
| `topic-security` | `#C0262D` |
| `topic-data` | `#8A5A00` |
| `topic-startup` | `#B0306F` |

## Fonts

Self-hosted variable `woff2`, latin subset, SIL Open Font License 1.1.

| Token | Family | Use |
| --- | --- | --- |
| `heading` | Inter | Headings |
| `body` | Inter | Body text |
| `mono` | JetBrains Mono | Code and metadata (not used yet) |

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

Content width 720px, `wide` width 1200px.

```text
Article                    Archive                      Landing
+----------------------+   +------------------------+   +----------------------+
| header               |   | header                 |   | header               |
|     topic            |   | archive title          |   |######## hero ########|
|     title            |   | [card] [card] [card]   |   |#  kicker, title,    #|
|  [ image (wide) ]    |   | [card] [card] [card]   |   |#  button            #|
|     article body     |   | pagination             |   | next section         |
| footer               |   | footer                 |   | footer               |
+----------------------+   +------------------------+   +----------------------+
```
