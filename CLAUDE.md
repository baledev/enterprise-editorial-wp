# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

WordPress editorial stack: the plugin `plugins/pulsetech-core` and the block theme `themes/pulsetech-theme`, run locally with `@wordpress/env` (Docker). Project docs are written in Indonesian; everything posted on GitHub is written in English (see Language).

## Language

Write everything posted on GitHub in English: issue and PR titles and descriptions, comments, review replies and commit messages. This applies even when the conversation or the source issue is in Indonesian. Files under `docs/` and `CONTRIBUTING.md` stay in Indonesian. Older issues and PRs are not rewritten.

## Commands

npm commands run from the repo root, composer commands from `plugins/pulsetech-core`.

```bash
# Setup
npm ci
(cd plugins/pulsetech-core && composer install)   # without vendor/ the plugin fatals
npm run build
npm run env:start     # http://localhost:8888, admin / password
npm run wp -- theme activate pulsetech-theme
npm run wp -- option update posts_per_page 12     # archive queries inherit this setting

# Daily
npm start             # watch build for blocks
npm run build
npm run lint:js
npm run test:unit     # Vitest
npm run test:unit -- path/to/file.test.js -t "test name"   # single test
npm run wp -- <command>                           # WP-CLI inside the container

# PHP
(cd plugins/pulsetech-core && composer lint)      # PHPCS: 10up-Default + PHPCompatibilityWP, PHP 8.2
(cd plugins/pulsetech-core && composer lint:fix)
(cd plugins/pulsetech-core && vendor/bin/phpcs src/Plugin.php)
```

Unit tests live in a `test/` folder inside the block and cover pure helpers only; `npm run test` is an alias for `test:unit`. There is no PHP test runner. Verify runtime behaviour in wp-env.

CI (`.github/workflows/ci.yml`) has two required checks: `PHP lint` (`composer lint`) and `JS lint` (`npm run lint:js` followed by `npm run build`). A third job, `JS test` (`npm run test:unit`), runs on every PR but is not a required check.

## Architecture

**Plugin vs. theme.** The plugin owns whatever must survive a theme switch: post types, taxonomies, editorial rules (block allowlist) and custom blocks. The theme owns presentation only. The theme never calls plugin classes; the two integrate through WordPress hooks, registered types, REST and meta. Custom blocks are the one place where markup and styling live in the plugin (ADR-008), because post content depends on them.

**Plugin bootstrap.** `pulsetech-core.php` loads Composer autoload and calls `Plugin::register()` on `plugins_loaded`. Every component is wired there by hand, so a new class does nothing until `src/Plugin.php` references it. Namespace `PulseTech\Core`: `src/` is PSR-4, while `PostTypes/` and `Taxonomies/` are classmap (run `composer dump-autoload` after adding a class to either).

**PHPCS coverage is partial.** `phpcs.xml.dist` checks `src/`, `blocks/src` and `pulsetech-core.php`, but not `PostTypes/` or `Taxonomies/`. A passing `composer lint` says nothing about those two folders.

**Custom blocks.** One folder per block in `blocks/src/<name>/`. `wp-scripts` builds into `blocks/build/` (git-ignored, PHP files copied along), and `Blocks\Registrar` registers every `blocks/build/*/block.json`. No per-block PHP wiring is needed, but:

- `block.json` uses `"category": "pulsetech"`.
- Add any imported `@wordpress/*` package to root `devDependencies`, or ESLint fails with `import/no-unresolved`.
- `Editor\AllowedBlocks` restricts the `post` editor to a fixed list, so a block meant for posts must be added there.
- Do not set `"type": "commonjs"` in the root `package.json`: webpack then rejects `import` in block sources.

**Design tokens.** `themes/pulsetech-theme/theme.json` is the source of truth. Custom colors, font sizes, spacing and most typography controls are disabled on purpose, and core and remote block patterns are removed, so editors can only use tokens. Style through `--wp--preset--*` variables; prefer `theme.json`, and use `assets/css/theme.css` only for what it cannot express (grid, hover). Read `docs/design-system.md` before changing colors: several palette pairs fail WCAG contrast (`accent` on `paper`, `primary` and `muted` on `ink`).

**Decisions** are recorded as short ADRs in `docs/architecture.md`. Add one when changing an architectural rule, and keep its directory tree and class table current.

## Workflow

One Issue, one branch, one PR. `CONTRIBUTING.md` has the full rules.

- Branch from `main`: `feature/<issue>-<slug>`, `chore/<issue>-<slug>` or `fix/<issue>-<slug>`.
- Conventional Commits, one explainable change per commit.
- PR: fill in `.github/pull_request_template.md` completely, with `Closes #<issue>` on the first line.
- Self-review by leaving at least one comment on the riskiest line of the diff.
- `main` is protected: merge commit only, branch up to date, required checks green, all conversations resolved.
