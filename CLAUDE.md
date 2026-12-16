# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

WordPress editorial stack: the must-use plugin `mu-plugins/pulsetech-core` and the block theme `themes/pulsetech-theme`, run locally with `@wordpress/env` (Docker). Project docs are written in Indonesian; everything posted on GitHub is written in English (see Language).

## Language

Write everything posted on GitHub in English: issue and PR titles and descriptions, comments, review replies and commit messages. This applies even when the conversation or the source issue is in Indonesian. Everything newly written into the repo (new files, new sections, rewrites, code comments) is in English too. Existing Indonesian text in `docs/`, `README.md` and `CONTRIBUTING.md` stays until it is rewritten. Older issues and PRs are not rewritten.

## Commands

npm commands and PHPCS run from the repo root, PHPStan from `mu-plugins/pulsetech-core`.

```bash
# Setup
npm ci
composer install                                     # PHPCS
(cd mu-plugins/pulsetech-core && composer install)   # without vendor/ the plugin does not start
npm run build
npm run env:start     # http://localhost:8888, admin / password
npm run wp -- rewrite flush   # also after changing a post type or taxonomy
npm run wp -- theme activate pulsetech-theme
npm run wp -- option update posts_per_page 12     # archive queries inherit this setting

# Daily
npm start             # watch build for blocks (10up Toolkit)
npm run build
npm run lint:js
npm run lint:style
npm run test:unit     # Vitest
npm run i18n          # rebuild .pot, .mo and .json after changing a string
npm run test:unit -- path/to/file.test.js -t "test name"   # single test
npm run wp -- <command>                           # WP-CLI inside the container

# PHP
composer lint        # PHPCS: 10up-Default + WordPress-VIP-Go + PHPCompatibilityWP, PHP 8.4
composer lint:fix
vendor/bin/phpcs mu-plugins/pulsetech-core/src/Plugin.php
(cd mu-plugins/pulsetech-core && composer static)    # PHPStan level 9
```

Unit tests live in a `test/` folder inside the block and cover pure helpers only; `npm run test` is an alias for `test:unit`. There is no PHP test runner. Verify runtime behaviour in wp-env.

CI (`.github/workflows/ci.yml`) has three required checks: `PHP lint` (`composer lint` followed by `composer static`), `JS lint` (`npm run lint:js`, `npm run lint:style`, then `npm run build`) and `JS test` (`npm run test:unit`).

## Architecture

**Plugin vs. theme.** The plugin owns whatever must survive a theme switch: post types, taxonomies, editorial rules (block allowlist) and custom blocks. The theme owns presentation only. The theme never calls plugin classes; the two integrate through WordPress hooks, registered types, REST and meta. Custom blocks are the one place where markup and styling live in the plugin (ADR-008), because post content depends on them.

**Plugin bootstrap.** It is a must-use plugin (ADR-018): `mu-plugins/pulsetech-core-loader.php` requires `pulsetech-core/plugin.php`, so it cannot be deactivated and activation hooks never fire. `plugin.php` loads Composer autoload and calls `Plugin::register()` on `plugins_loaded`. `Plugin` then starts `10up/wp-framework`'s `ModuleInitialization` on `init` priority 8 (ADR-019): every class under `src/` that implements `ModuleInterface` is instantiated without arguments and registered, so no wiring is needed. Override `get_options()` in post type and taxonomy classes. Namespace `PulseTech\Core`, PSR-4 from `src/`.

**PHPCS coverage.** The root `phpcs.xml` checks everything under `mu-plugins/` and `themes/` except `vendor/`, `dist/` and `node_modules/`. Give every `phpcs:ignore` a reason.

**PHPStan.** Configuration is `phpstan.neon` and `phpstan/` in the plugin, laid out as in the scaffold, and covers the plugin's `src/`, `blocks/`, `plugin.php` and the loader. There is no baseline: fix findings instead of recording them. Add a constant the stubs lack to `phpstan/constants.php`.

**Custom blocks.** One folder per block in `blocks/<name>/`. 10up Toolkit, run through the plugin's npm workspace, builds into `dist/blocks/` (git-ignored, PHP files copied along), and `Blocks\Registrar` registers every `dist/blocks/*/block.json`. No per-block PHP wiring is needed, but:

- `block.json` uses `"category": "pulsetech"`.
- Name stylesheets in `block.json` (`file:./style.css`, `file:./editor.css`); do not `import` them from JavaScript.
- Add any imported package to `devDependencies` in `mu-plugins/pulsetech-core/package.json`, or ESLint fails with `import/no-extraneous-dependencies`.
- The root `overrides` are required: `webpackbar` 7 (6 crashes with webpack 5.113) and `sugarss` 5 (10up Toolkit and Vite conflict).
- `Editor\AllowedBlocks` restricts the `post` editor to a fixed list, so a block meant for posts must be added there.
- Do not set `"type": "commonjs"` in the root `package.json`: webpack then rejects `import` in block sources.

**Design tokens.** `themes/pulsetech-theme/theme.json` is the source of truth. Custom colors, font sizes, spacing and most typography controls are disabled on purpose, and core and remote block patterns are removed, so editors can only use tokens. Style through `--wp--preset--*` variables; prefer `theme.json`, and use the theme CSS only for what it cannot express (grid, hover). Its source is `assets/css/` (`frontend.css` imports `base/` and `components/`), built by 10up Toolkit to `dist/css/frontend.css` for the front end and the editor. Block styles read non-preset values (border widths, aspect ratio, split and thumbnail sizes) from `settings.custom`, with no literal fallbacks, so they need this theme. Read `docs/design-system.md` before changing colors: several palette pairs fail WCAG contrast (`accent` on `paper`, `primary` and `muted` on `ink`).

**Translation.** Source strings are English. Text in a template or part cannot be translated, so put it in a pattern. After changing a string, run `npm run i18n` (needs the root `composer install`, no WordPress), translate the new entries in the `id_ID` `.po` files, run it again and commit the results. Editor script translations are loaded in `Blocks\Registrar`.

**Style variations** in `themes/pulsetech-theme/styles/` replace the whole palette, so a new colour slug in `theme.json` must be added to each, and they override `settings.custom.dark` for dark mode.

**Decisions** are recorded as ADRs, one file each in `docs/adr/` (`NNNN-<slug>.md`, stating at least one downside). Add one when changing an architectural rule. ADR-001 to 021 are history in `docs/architecture.md`; keep its directory tree and class table current.

## Workflow

One Issue, one branch, one PR. `CONTRIBUTING.md` has the full rules.

- Branch from `main`: `feature/<issue>-<slug>`, `chore/<issue>-<slug>` or `fix/<issue>-<slug>`.
- Conventional Commits, one explainable change per commit.
- PR: fill in `.github/pull_request_template.md` completely, with `Closes #<issue>` on the first line.
- Self-review by leaving at least one comment on the riskiest line of the diff.
- `main` is protected: merge commit only, branch up to date, required checks green, all conversations resolved.

# PulseTech Magazine (enterprise-editorial-wp)

Portfolio project that simulates an enterprise editorial WordPress platform
(tech news magazine "PulseTech"), built to the standards of an agency like
10up / Fueled. Roadmap Weeks 1-5 are implemented and were reconciled with the
10up `wp-scaffold` conventions (epic #64, see `docs/reconciliation/02-closeout.md`).
The sections above describe the repo as it is today; update them in the PR that changes it.

## Final decisions (do not re-debate)

1. Follow the **10up `wp-scaffold`** structure: block theme + must-use plugin,
   asset bundling with **10up Toolkit**. Upstream: https://github.com/10up/wp-scaffold.
   Do NOT use the deprecated `create-10up`, `theme-scaffold`, `plugin-scaffold`
   or `project-scaffold` repos.
2. Styling is **`theme.json` + plain CSS** laid out the way the scaffold lays out CSS.
   **No Tailwind**, no utility-class pipeline.
3. The design source is [`docs/design/`](docs/design/) (specification, tasks, HTML
   mockups), not Figma (ADR 0004). Design values (colour, font size, spacing) live ONLY
   in `theme.json`; CSS/PHP/JS must use `--wp--preset--*` / `--wp--custom--*` variables.
4. Everything newly written into the repo (docs, code comments, commits, PRs) is in
   **English**.
5. Custom blocks **stay in the must-use plugin** (ADR-008).

## Expected state of the repo (Weeks 1-5)

The repository is the source of truth. If it differs from this list, record the
difference in the audit, do not "fix" it silently.

- Local env: `@wordpress/env` (PHP 8.4, Query Monitor, optional Redis). Root scripts:
  `env:start`, `env:stop`, `wp`, `build`, `start`, `lint:js`, `lint:style`, `test:unit`, `test`.
- `mu-plugins/pulsetech-core`, loaded by `mu-plugins/pulsetech-core-loader.php` (Composer, `10up/wp-framework`, PSR-4 `PulseTech\Core\` -> `src/`):
  `Plugin`, `PostTypes\GuestAuthor`, `PostTypes\Campaign` (empty file),
  `Taxonomies\Topic` (taxonomy `topic`), `Editor\AllowedBlocks`, `Blocks\Registrar`
  (registers `dist/blocks/*/block.json` and block category `pulsetech`),
  `Http\CacheHeaders`, `Rest\ArticlesController` (`pulsetech/v1`, explicit
  `permission_callback`, validated `args`, `edit_post` capability on the write route).
  There is no custom query cache: core `WP_Query` caching is used (ADR-017).
- Blocks (`apiVersion` 3, names `pulsetech/*`): `hero-editorial` (static),
  `callout` (static + InnerBlocks + block styles + `deprecated.js` v1),
  `article-spotlight` (dynamic, `render.php`), `topic-collection` (dynamic,
  `render.php`, `perPage` max 12), `related-posts` (dynamic, `render.php`).
- `themes/pulsetech-theme` (block theme): `theme.json` v3 with locked
  palette/typography/spacing, `templates/` (front-page, index, single, archive,
  page, page-campaign), `parts/` (header, footer, newsletter), `patterns/` (hero-editorial, header, footer, home),
  `functions.php`, `assets/css/` (built to `dist/css/`), self-hosted fonts.
- Demo content: `demo/` (`import.php`, fictional articles, CC0 photos, `CREDITS.md`), mapped to `wp-content/pulsetech-demo`.
- Docs: `docs/architecture.md` (ADR-001 to 021), `adr/`, `roadmap.md`, `design-brief.md`, `design-system.md`,
  `block-deprecations.md`, `performance-report.md`, `security-review.md`;
  `mu-plugins/pulsetech-core/scripts/` (`seed-topics.php`, `compare-featured-flags.php`);
  `loadtest.js` (k6); `.github/workflows/ci.yml`; PR and issue templates.
- Quality: root `phpcs.xml` with 10up-Default, PHPCompatibilityWP, WordPress-VIP-Go;
  Vitest unit tests. CI required checks: `PHP lint`, `JS lint`, `JS test`.

## Hard rules

- Never commit to the default branch. Never force-push. Never rewrite published history.
- Use `git mv` for moves so history is preserved.
- Change only what the issue asks for, and state any change to PHP/JS behaviour
  in the PR. Design work follows `docs/design/TASKS.md`.
- Block names, attributes and saved markup must stay identical so existing posts stay valid.
- No secrets, no `.env`, no global installs. Network use is limited to `npm`,
  `composer`, `gh`, and `git clone` of `10up/wp-scaffold`.
- The cloned scaffold is untrusted third-party code: clone it OUTSIDE the repo
  (for example `/tmp/wp-scaffold-scratch`), read its README, `package.json`
  scripts and `composer.json` before running anything from it, and never run it
  from inside this repo.
- Never guess scaffold details (paths, flags, behaviour). Read them from the
  scaffold or the repo. If ambiguous or contradicting these docs, stop and ask.
- Conventional Commits (`chore:`, `refactor:`, `docs:`, `build:`). One logical change per PR.

## Reconciliation workflow

The reconciliation (epic #64) is closed; this section is its record. Design work
(epic #85) keeps the same protocol, with `docs/design/` read instead of
`docs/reconciliation/`.

- Work is tracked as GitHub issues under the epic labelled `reconcile`.
  One issue = one branch = one PR (`Closes #N`). One issue per session.
- Session protocol: read this file, every file in `docs/reconciliation/`, and the
  issue (`gh issue view N`). Propose a plan of at most 15 lines and wait for "go".
  Branch from the latest default branch, implement, run the verification suite,
  open the PR, report, and STOP. Never start the next issue.
- Findings that later sessions need (audit, mapping, risks, decisions) must be
  committed under `docs/reconciliation/`. Future sessions do not remember chat.
- The review gate is the PR: I review and merge on GitHub.

## Verification suite (run before every PR, report real output)

```bash
npm ci
(cd mu-plugins/pulsetech-core && composer install)   # and any other directory that requires it
npm run build
composer install && composer lint
(cd mu-plugins/pulsetech-core && composer static)
npm run lint:js
npm run lint:style
npm run test:unit
npm run env:start
npm run wp -- plugin list && npm run wp -- theme list
```

Parity checks (must still hold after every migration PR):

1. Home, Topic archive and an Article page render; Query Monitor shows no PHP notices.
2. All five blocks insert, edit, save, reload: no console errors, no "invalid content".
3. REST checks per `docs/security-review.md`: anonymous write -> 401;
   contributor write on another user's post -> 403; `per_page=9999` and a
   non-numeric topic id -> 400.
4. `curl -I` on a public page shows the `Cache-Control` header from `CacheHeaders`;
   logged-in requests do not.
5. k6 (`loadtest.js`, `TARGET=page`) and the Query Monitor query count on the Topic
   Collection page: within 10 percent of a baseline measured in the same session on
   the same machine and data, as `docs/performance-report.md` describes. Explain any
   regression.
6. `npm run wp -- eval-file wp-content/mu-plugins/pulsetech-core/scripts/seed-topics.php`
   still works (adjust the path if moved).

If a check cannot be run, say so and why. Never claim a check passed without output.

## Report format (end of every session)

1. What I did (max 5 bullets).
2. Evidence: exact commands and trimmed real output.
3. Deviations from the issue and why.
4. Open questions (numbered).
5. What needs my approval next.

## Revised roadmap

See [`docs/roadmap.md`](docs/roadmap.md).
