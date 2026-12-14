# From mockups to theme

Epic: #85. One task per session, one issue, one branch, one PR ([CONTRIBUTING.md](../../CONTRIBUTING.md)). Give each session the rules below and [DESIGN.md](DESIGN.md).

## Rules for every task

1. Read [architecture.md](../architecture.md) and `DESIGN.md` first. When the code differs from a document, report it before changing anything.
2. Presentation goes in `pulsetech-theme`; data and custom blocks go in `pulsetech-core` (ADR-001, ADR-008).
3. Data that can change is rendered by a dynamic block (ADR-010). A change to the `save()` of a static block needs a `deprecated` entry (ADR-009).
4. A flag used to filter articles is a taxonomy term (ADR-012).
5. A block used in article content is added to `AllowedBlocks`.
6. Escape all output in `render.php`.
7. A page is the same for every anonymous visitor (ADR-015): per-visitor preferences are handled in the browser, not in PHP.
8. Design values live in `theme.json` only; CSS, PHP and JavaScript read `--wp--preset--*` and `--wp--custom--*` ([ADR 0002](../adr/0002-theme-json-over-tailwind.md)).
9. Done when `npm run build`, `npm run lint:js`, `npm run lint:style`, `npm run test:unit`, `composer lint` and `composer static` pass, and the pages are checked at 390px and 1280px, in light and dark mode once T02 is merged. Run the parity checks in [CLAUDE.md](../../CLAUDE.md) that the change can affect.

## Decisions

| ID | Question | Decision (2026-12-14) | Used by |
| --- | --- | --- | --- |
| K1 | How are opinion pieces and editor's picks marked? | One flag taxonomy in the plugin, terms `opinion` and `featured` | T07 |
| K2 | Is an author a WordPress user or a `guest_author`? | WordPress user in v1; `guest_author` later | T04, T06 |
| K3 | Is the TL;DR a block or the excerpt? | A new `pulsetech/tldr` block, because it is a list | T05 |

## Phase 0: foundation

**T01 Tokens and fonts** (#87)

- Add the `background`, `foreground`, `hyperlink`, `line` and six topic colour tokens to `theme.json`; point the global styles at the new tokens.
- Replace Space Grotesk with Inter, add JetBrains Mono with its OFL licence. Add font size `xs` 0.75rem.
- Keep the existing colour slugs and the font size slugs `small` to `xxl`: saved content and templates use them.
- Done when: no external font request, existing posts render normally, `docs/design-brief.md` is updated.

**T02 Dark mode** (#88, after T01)

- Override the preset variables under `[data-theme="dark"]` and `prefers-color-scheme`. The dark values are stored in `theme.json` (`settings.custom`); CSS only maps them onto the presets.
- The dark header and footer background (#060914) has no token in `DESIGN.md`; add one.
- A small script in `<head>` reads `localStorage` before the first paint; a toggle button in the header.
- Done when: no flash on reload, the choice persists, no error when storage is blocked.

## Phase 1: frame

**T03 Header and footer** (#89, after T02)

- `parts/header`, `parts/footer`: explicit topic menu, search, dark mode button, Subscribe, drawer at ≤1024px.
- Done when: fully usable with the keyboard; `aria-expanded` matches the state.

## Phase 2: single article

**T04 Single template** (#90, after T03)

- Breadcrumb, topic kicker, title, author, published and updated dates, reading time (computed on the server), featured image and caption, sticky sidebar, tags, comments.
- Style `core/quote`, `core/table` and Callout as in the mockup.
- Done when: no horizontal scroll at 390px.

**T05 TL;DR, table of contents, code copy** (#91, after T04, K3)

- TL;DR block; dynamic table of contents block built from H2; Copy button script for `core/code`; reading progress; the "Copy link" button from the mockup byline.
- Register the blocks in `AllowedBlocks`, together with `core/code` and `core/table`, which are not in the list today.
- Scripts load only on pages that need them.
- Done when: contents anchors are correct for duplicate headings; an article without H2 shows no table of contents.

**T06 Author bio and related stories** (#92, after T04, K2)

- Bio box; styling for the existing `pulsetech/related-posts` (3 at most).
- Done when: an article without a topic or without a bio leaves no empty box.

## Phase 3: Home

**T07 Topic Collection variants** (#93, after T01, K1)

- Layouts: text list, lead card with small rows, numbered, horizontal feed.
- Flag taxonomy (`opinion`, `featured`), filtering by flag, and an option to not show an article twice on one page.
- Topic colour comes from the term, picked from the presets.
- The new flags do not read the `_pt_featured` meta (written by `seed-topics.php`) or `_pt_pinned` (written by the REST pin route).
- `seed-topics.php` creates no Startup topic yet.
- Done when: new helpers have unit tests; blocks already in content stay valid.

**T08 Ticker** (#94, after T01)

- New dynamic block: latest titles, pause button, honours `prefers-reduced-motion`.

**T09 Ad slots** (#95, after T01)

- A block with the sizes from `DESIGN.md`, height reserved in CSS.
- Decide who may fill in ad code; only users with `unfiltered_html` may save scripts.
- Done when: CLS does not increase when a slot is filled.

**T10 Front page template** (#96, after T07, T08, T09)

- Follow the home mockup: three columns, ad, AI and Cloud blocks, Editor's picks, dark tutorials band, feed and sidebar.
- The newsletter is an area for a third-party form.
- The mockup has a "Load more stories" button that `DESIGN.md` does not mention; v1 uses pagination.
- Done when: the order at 1280px and 390px matches the mockup.

## Phase 4: other pages

**T11 Archive, search, author, 404** (#97, after T07)

- Reuse the feed and sidebar. A search without results suggests topics.

## Phase 5: ready to ship

- **T12 Demo and patterns** (#98): English demo content, redistributable assets, imports into an empty WordPress.
- **T13 Style variations and translation** (#99): change colours without code; `.pot` file and `id_ID`.
- **T14 QA** (#100): contrast, keyboard, Core Web Vitals on Home and single, repeat the security review for the new blocks.
