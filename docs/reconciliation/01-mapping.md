# Reconciliation mapping: this repository to 10up wp-scaffold

- **Date:** 2026-12-13. Issue #58.
- **Scaffold:** `10up/wp-scaffold` at `d36e1843e44ed427db4678597294f6f494b66d9c` (2026-10-14). Scaffold paths below are relative to that commit. `toolkit:` paths are relative to `node_modules/10up-toolkit/` 6.5.1, installed from the scaffold's `package.json`.
- **Method:** read the scaffold, generated a project in a scratch directory, then built and linted copies of our blocks and PHP there. Nothing in this repository changed except this file.
- **Labels:** *tested* means it was run in the scratch directory; *read* means it comes from a file only.

## 1. Summary

1. The mapping is feasible. 10up Toolkit builds all five blocks from the must-use plugin and copies `render.php` unchanged (*tested*).
2. It does **not** build them as they are. `block.json` must point at the style sources and the JS `import './style.scss'` lines must go (*tested*, R1).
3. The scaffold needs a newer PHP than we run: `>=8.3` at the root, `>=8.4` in the block theme (R2).
4. Our Vitest 5 cannot be installed beside 10up Toolkit without overriding a peer conflict (R3).
5. The owner's decisions are in section 6, including full adoption of `10up/wp-framework` in the must-use plugin (D4).

## 2. Generating the project

Documented method (`README.md`, "Quick Start"; flags in `bin/scaffold.mjs`):

```bash
npm install
npm run scaffold -- --project-name "PulseTech" --theme block --hosting standard --skip-ignite --yes
```

We ran `npm install` with `--ignore-scripts`, then `npm rebuild sharp`, without which the build fails. `--skip-ignite` keeps the script away from `npx @10up/ignite-cli`.

Result (*tested*): `mu-plugins/pulse-tech-plugin/`, `mu-plugins/pulse-tech-plugin-loader.php`, `themes/pulse-tech-theme/`, namespaces `PulseTechPlugin` and `PulseTechTheme`, constants `PULSE_TECH_*`.

The name is split at the capital `T`, because `toKebab()` in `bin/scaffold-helpers.mjs` hyphenates lower-to-upper transitions. None of these defaults match our names. The script also deletes `package-lock.json` and all three `composer.lock` files (`bin/scaffold.mjs`, step 8).

**Consequence:** use the generated project as a reference and move our files into the scaffold's layout. Do not run the scaffold inside this repository, where it would rewrite strings in every file it walks (`bin/scaffold.mjs`, step 4).

## 3. Mapping

"Target" paths are proposals that assume the recommendations in section 6.

### 3.1 Plugin to must-use plugin

| Current (`plugins/pulsetech-core/`) | Target | Change needed | Scaffold source |
| --- | --- | --- | --- |
| `pulsetech-core.php` | `mu-plugins/pulsetech-core/plugin.php` plus `mu-plugins/pulsetech-core-loader.php` | Add a loader that requires `pulsetech-core/plugin.php`. Keep `plugins_loaded` bootstrap | `mu-plugins/10up-plugin-loader.php`, `mu-plugins/10up-plugin/plugin.php` |
| `src/` (PSR-4 `PulseTech\Core\`) | `mu-plugins/pulsetech-core/src/` | Move only. Namespace stays (D3) | `mu-plugins/10up-plugin/composer.json` |
| `src/Plugin.php` | Bootstrap that calls `ModuleInitialization`, like the scaffold's `PluginCore` | Classes are auto-discovered; each implements `ModuleInterface` (D4) | `mu-plugins/10up-plugin/src/PluginCore.php`, `docs/development-guides/registering-classes.md` |
| `PostTypes/`, `Taxonomies/` (classmap) | `src/PostTypes/`, `src/Taxonomies/` | Required for discovery (D4). `Campaign.php` stays empty | `mu-plugins/10up-plugin/src/PostTypes/`, `src/Taxonomies/` |
| `composer.json`, `composer.lock` | `mu-plugins/pulsetech-core/` | Require `10up/wp-framework ~1.3.1` and commit the lock (D4); dev tools move to the root (3.6) | `mu-plugins/10up-plugin/composer.json`, `composer.json` |
| `phpcs.xml.dist` | Root `phpcs.xml` | See 3.6 | `phpcs.xml` |
| `scripts/` | `mu-plugins/pulsetech-core/scripts/` | Update the `eval-file` path in both file headers and the docs | None: the scaffold has no such directory |
| `vendor/` (ignored) | Same, ignored | None | `.gitignore` |

Not imported from the scaffold, because each changes behaviour: `src/Core/Emoji.php`, `src/Core/HeadOverrides.php`, `src/PostTypes/Demo.php`, `Page.php`, `Post.php`, `src/Taxonomies/Demo.php`, `src/Assets.php` and `assets/{css,js}/admin/`.

### 3.2 Blocks and build

| Current | Target | Change needed | Source |
| --- | --- | --- | --- |
| `blocks/src/<name>/` | `mu-plugins/pulsetech-core/blocks/<name>/` | Set `paths.blocksDir: "./blocks/"`; the default is `./includes/blocks/` | toolkit: `config/paths.config.js`; theme example `themes/10up-block-theme/package.json` |
| `blocks/build/` | `mu-plugins/pulsetech-core/dist/blocks/<name>/` | `Plugin.php` passes `dist/blocks` to `Registrar`; ignore `dist/` | toolkit: `config/webpack/output.js`, `plugins.js` |
| `block.json` `style: file:./style-index.css` | `file:./style.scss` in source, rewritten to `style.css` in `dist` | Required (R1) | toolkit: `config/webpack/entry.js`, `utils/blocks.js` |
| `block.json` `editorStyle: file:./index.css` (Hero) | `file:./editor.scss`, built to `editor.css` | Required (R1) | same |
| `import './style.scss'`, `import './editor.scss'` in JS | Removed | Required (R1) | same |
| `render.php` (3 blocks) | Copied to `dist/blocks/<name>/` | None; output is byte-identical (*tested*) | toolkit: `config/webpack/plugins.js` (`**/*.php`) |
| `save.js`, `deprecated.js` | Moved with the block | None. The scaffold's "no `save.js`, no `deprecated.js`" rule is for new blocks; applying it would invalidate posts | `docs/development-guides/creating-custom-blocks.md` |
| `utils.js`, `test/utils.test.js` | Stay with the block | Runner: see 3.4 | `docs/testing-quality/unit-testing.md` |
| `.scss` files | Keep SCSS for the move; convert to CSS in a later PR (D6) | Toolkit compiles SCSS (*tested*); the scaffold is plain CSS | toolkit: `config/webpack/modules.js` |
| `wp-scripts build/start --webpack-copy-php` | `10up-toolkit build` / `watch` in the mu-plugin workspace | New `package.json` per workspace | `mu-plugins/10up-plugin/package.json`, `package.json` |

The scaffold puts blocks in the theme (`README.md`, "Scaffold Rules" 3). ADR-008 and `CLAUDE.md` keep them in the must-use plugin, which the toolkit supports.

Build differences seen (*tested*):

| | `@wordpress/scripts` (now) | 10up Toolkit |
| --- | --- | --- |
| Style file | `style-index.css` | `style.css`, plus `style.asset.php` |
| Editor style | `index.css` | `editor.css` |
| RTL files | `*-rtl.css` | None |
| Logical properties | Kept (`inset`, `margin-inline`) | Rewritten to physical ones (`top`, `margin-left`) |
| `block.json` | Copied | Rewritten; a content-hash `version` is added when a block has a file style |
| JSX in `index.asset.php` | Depends on `react-jsx-runtime` | Depends on `wp-element` |

Block names in the built scripts are unchanged. Style handles come from the block name and field, not the file name, so they should not change (not verified at runtime).

### 3.3 Theme

| Current (`themes/pulsetech-theme/`) | Target | Change needed | Scaffold source |
| --- | --- | --- | --- |
| Directory `pulsetech-theme` | Same name | None (R7) | `bin/scaffold.mjs` (`--theme-slug`) |
| `style.css` | Same | Header only, as now | `themes/10up-block-theme/style.css` |
| `theme.json` | Same file | Keep our values. Do not merge the scaffold's spacing or layout tokens | `themes/10up-block-theme/theme.json` |
| `templates/` (5) | Same | None. The scaffold's `404`, `singular` are new features (Week 7) | `themes/10up-block-theme/templates/` |
| `parts/` (2) | Same | None | `themes/10up-block-theme/parts/` |
| `patterns/hero-editorial.php` | Same | None | `themes/10up-block-theme/patterns/` |
| `functions.php` | `functions.php` plus optional `src/` | Point enqueue and editor style at `dist/css/frontend.css`. Keep our hooks; whether the theme adopts the framework is left to #62 (D4) | `themes/10up-block-theme/functions.php`, `src/ThemeCore.php`, `src/Assets.php` |
| `assets/css/theme.css` | `assets/css/frontend.css` importing `base/`, `templates/`, `components/`, `utilities/` | Split by concern; breakpoints go in `globals/` | `themes/10up-block-theme/assets/css/` |
| `assets/fonts/` | Same path | None: `theme.json` references the source files | `themes/10up-block-theme/assets/fonts/.gitkeep` |
| (none) | `package.json` with `10up-toolkit` entry `frontend` | New; the theme gains a build step (R8) | `themes/10up-block-theme/package.json` |

Not imported: `styles/surface-*.json`, `assets/js/`, `template-tags.php`, `tsconfig.json`, `types/`, `@10up/block-components`, and the inline scripts and `dir="ltr"` filter in `src/ThemeCore.php` (see R9).

### 3.4 Tests

| Current | Scaffold | Proposal |
| --- | --- | --- |
| Vitest through `wp-scripts test-unit-js`; `test/` folder per block | `10up-toolkit test-unit-jest` (`package.json` of both workspaces); `docs/testing-quality/unit-testing.md` says no setup is included and suggests PHPUnit | Keep Vitest at the root: `vitest run` (D5) |

*Tested:* Jest fails on our test with `Cannot find module 'vitest'`. `npx vitest run` passed 7 of 7 against the moved test. Installing `vitest@5.1.2` into the scratch workspace failed (R3).

### 3.5 Local environment

The scaffold has no environment tool of its own; it documents Local WP (`docs/installation.md`) and ships a blank template (`docs/local-setup.md`). Keep wp-env:

| `.wp-env.json` | Change |
| --- | --- |
| `plugins: ./plugins/pulsetech-core` | Remove that entry; keep Query Monitor and Redis Object Cache |
| (none) | Add `"mappings": { "wp-content/mu-plugins": "./mu-plugins" }` (`node_modules/@wordpress/env/README.md`, `mappings`; not tried) |
| `themes` | Unchanged |
| `config.WP_REDIS_HOST` | Unchanged; Redis does not depend on where the plugin lives |
| `phpVersion: 8.2` | `8.4` (D2), together with CI, `Requires PHP` headers and `testVersion` |

### 3.6 Lint, CI and repository files

| Ours | Scaffold | Merged proposal |
| --- | --- | --- |
| `phpcs.xml.dist`: 10up-Default, WordPress-VIP-Go, PHPCompatibilityWP, `testVersion 8.2-` | `phpcs.xml`: 10up-Default over `themes`, `mu-plugins`; theme has its own `phpcs.xml` | One root `phpcs.xml` with our three rulesets over `mu-plugins` and `themes`, excluding `vendor/`, `dist/`, `node_modules/`. Include `scripts/`: it passes 10up-Default and VIP today (*tested*) |
| Composer dev tools in the plugin | Root `composer.json`; `10up/phpcs-composer ^3.0` | Root `composer.json` and committed lock with our four dev packages (R4) |
| No static analysis | `phpstan.neon`, `phpstan/` at level 9 | Separate issue (D7) |
| `wp-scripts lint-js` | `.eslintrc` (`@10up/eslint-config/wordpress`), `10up-toolkit lint-js` | D8 |
| No style lint | `stylelint.config.js`, `lint-style` | Add after the SCSS conversion (D6, R6) |
| `ci.yml`: `PHP lint`, `JS lint`, `JS test` | `node.yml`, `php.yml` (lint-js, lint-style, lint-svg, test, build, PHPCS, PHPStan) | Keep our workflow and the three job names, which branch protection requires. Change paths and commands only |

*Read:* the scaffold's `php.yml` triggers only on `trunk` while `node.yml` triggers on `main`, so copying it unchanged would run no PHP checks here.

| File or directory | Action |
| --- | --- |
| `package.json`, `package-lock.json` | Add `workspaces` (`themes/*`, `mu-plugins/pulsetech-core`), `10up-toolkit`; keep `env:*`, `wp`, `lint:js`, `test:unit`; commit the new lock |
| `.gitignore` | Add `dist/`, and `class-loader-cache/` (D4). Do not copy the scaffold's `plugins` line |
| `.editorconfig`, `.nvmrc` | Add (`.nvmrc` is `24`, matching CI) |
| `.npmrc`, `.husky/`, `.lintstagedrc.json`, `.vscode/`, `LICENSE.md`, `bin/` | Do not add (D9) |
| `.github/pull_request_template.md` | Update the `composer lint` path |
| `.github/ISSUE_TEMPLATE/feature.yml` | Unchanged |
| `.github/workflows/ci.yml` | Paths and commands, as above |
| `.wp-env.json` | 3.5 |
| `loadtest.js` | Unchanged |
| `CLAUDE.md`, `README.md`, `CONTRIBUTING.md`, `docs/architecture.md` | Update paths and commands in the PR that moves them; amend ADR-008 |
| `docs/block-deprecations.md`, `performance-report.md` | Update paths |
| `docs/security-review.md`, `design-brief.md`, `design-system.md`, `docs/reconciliation/` | Unchanged, apart from any path mentions |

## 4. Risks

| # | Risk | Evidence | Mitigation |
| --- | --- | --- | --- |
| R1 | Toolkit build fails on our current `block.json`: it looks for a source named `style-index` | *Tested*: 5 "no entry file" warnings, then `ENOENT ... style-index.css` | Edit `block.json` and remove the JS style imports in the same PR; compare computed styles before and after |
| R2 | PHP floor: root `>=8.3`, theme `>=8.4`, plugin `>=8.2`; we run 8.2 | `composer.json`, `themes/10up-block-theme/composer.json`, `mu-plugins/10up-plugin/composer.json`, `php.yml` (8.3) | Raise to PHP 8.4 in its own issue, before the framework or theme constraints are adopted (D2) |
| R3 | `vitest@5.1.2` conflicts with 10up Toolkit: `sugarss ^4` (through `postcss-mixins`) against `^5` (optional peer of `vite@8`) | *Tested*: `npm install` ends with `ERESOLVE` | In the toolchain PR, try an npm `overrides` entry for `sugarss`, then an earlier Vite; avoid `--legacy-peer-deps`. Neither is tested |
| R4 | Unlocked Composer resolution breaks PHPCS at the scaffold root | *Tested*: without the lock, `10up/phpcs-composer` 3.0.0-RC2 with PHPCS 4.0.4 ends in a fatal `Class ... not found`. With the scaffold's lock it runs | Keep our locked versions; pin PHPCS 3.x and commit `composer.lock` |
| R5 | **No activation hooks in a must-use plugin** | We have no `register_activation_hook` or deactivation hook (searched). The scaffold registers both in `mu-plugins/10up-plugin/plugin.php`; on a must-use plugin they never fire | Do not copy them. After moving or changing post types or taxonomies run `npm run wp -- rewrite flush`, and document it as a deploy step |
| R6 | Lint noise: toolkit rules reject current code | *Tested*: `lint-js` 191 problems on `blocks/` (175 `prettier/prettier`, 10 `react/function-component-definition`, 6 other); `lint-style` 17 errors on the SCSS; 1 on `theme.css` (line length) | Keep current linters during the move; adopt 10up configs in a formatting-only PR (D8, D6) |
| R7 | Renaming the theme would orphan database template and style customisations and change pattern slugs | Theme slug is stored with site editor data; our pattern slug is prefixed `pulsetech-theme/` | Keep the directory name and text domain |
| R8 | The theme gains a build step; an unbuilt checkout renders without theme CSS | `themes/10up-block-theme/src/Assets.php` enqueues from `dist/` | Root `npm run build` builds all workspaces; CI builds both; say so in `README.md` |
| R9 | Toolkit rewrites logical properties and emits no RTL file, so right-to-left layout can regress | *Tested* (3.2). `src/ThemeCore.php` notes that `postcss-logical` also scopes some rules to `html[dir]` | Compare built CSS; if RTL or asymmetric rules matter, override the toolkit PostCSS config to keep logical properties (not tested) |
| R10 | A missing `vendor/` takes down the whole site, and a must-use plugin cannot be deactivated | `pulsetech-core.php` requires the autoloader unguarded; the scaffold throws an exception | Deploy runs `composer install`. A guard with an admin notice would be a behaviour change (D10) |
| R11 | The plugin loads twice or stays listed as active during the move | Both copies declare the same classes | `npm run wp -- plugin deactivate pulsetech-core` before switching; move with `git mv`, never copy |
| R12 | Code tied to the plugin's location | `Plugin.php` builds `dirname( __DIR__ ) . '/blocks/build'`; `AllowedBlocks` and the category filter hold only names. Core 7.2 `get_block_asset_url()` falls back to `plugins_url()`, which handles must-use paths | Point `Registrar` at `dist/blocks`, inside the class once D4 lands (the framework instantiates without arguments); verify asset URLs load in wp-env |
| R13 | Blocks in the must-use plugin differ from the scaffold: theme `Blocks.php` registers only theme blocks and appends them to the allow list | `themes/10up-block-theme/src/Blocks.php` | Keep `Registrar` and `AllowedBlocks`; do not copy `Blocks.php`; record in ADR-008 |
| R14 | Class discovery writes `src/class-loader-cache` in production and staging, which fails on a read-only filesystem | `10up/wp-framework` 1.3.1, `src/ModuleInitialization.php` | Generate at deploy or define `TENUP_FRAMEWORK_DISABLE_CLASS_CACHE`; ignore the directory in git |
| R15 | The framework's abstract post type and taxonomy defaults differ from our registrations (supports, hierarchy, rewrite slug, label text domain) | `10up/wp-framework` 1.3.1, `src/PostTypes/AbstractPostType.php`, `src/Taxonomies/AbstractTaxonomy.php` | Override `get_options()` with today's arguments; `Topic::get_post_types()` returns `post`. Compare `get_post_type_object()` and `get_taxonomy()` output before and after |
| R16 | Registration moves from `plugins_loaded` and `init` priority 10 to `init` priority 8 | `mu-plugins/10up-plugin/src/PluginCore.php` | Run the REST, cache header and block parity checks in the framework PR |

## 5. Suggested order

One PR each, in this order: (1) move the plugin to `mu-plugins/`, still built with `wp-scripts`; then adopt `10up/wp-framework` (D4); (2) workspaces and 10up Toolkit for blocks (R1, R3); (3) theme build and CSS layout; (4) root PHPCS and CI; (5) optional lint and SCSS changes. The owner's issue list takes precedence over this order.

## 6. Owner decisions

Answered on 2026-12-13.

| # | Question | Decision |
| --- | --- | --- |
| D1 | Names | Keep `pulsetech-core` and `pulsetech-theme` |
| D2 | PHP version | Raise now, to 8.4: the highest constraint in the scaffold (block theme). PHPCompatibilityWP with `testVersion 8.4-` reports nothing on our PHP (*tested*); runtime on 8.4 is not verified |
| D3 | Namespace | Keep `PulseTech\Core` |
| D4 | `10up/wp-framework` | Adopt fully in the must-use plugin, including `AbstractPostType` and `AbstractTaxonomy`, overriding `get_options()` so registrations stay the same. Own PR, after the structure move (#59). Whether the theme follows is left to #62 |
| D5 | Test runner | Vitest, subject to solving R3 |
| D6 | Block SCSS to plain CSS | Yes, in a PR after the toolkit move |
| D7 | PHPStan | Yes, as a separate issue |
| D8 | 10up ESLint and Stylelint rules | Yes, as a formatting-only PR |
| D9 | Husky and lint-staged | No |
| D10 | Missing-`vendor/` guard | Yes, as a separate issue |

## 7. Not verified

- Blocks built by the toolkit were not loaded in WordPress: registration, editor behaviour and "invalid content" checks remain for the toolkit PR.
- The `wp-content/mu-plugins` mapping in wp-env was not tried.
- Theme CSS was not built with the toolkit.
- `composer static` (PHPStan) was not run.

## 8. Findings from #60 (Toolkit move)

- Root `package.json` needs two `overrides`: `sugarss ^5` (R3) and `webpackbar ^7`. With `webpackbar` 6.0.1 and `webpack` 5.113.0, `10up-toolkit build` fails with a `ProgressPlugin` schema error.
- A leftover `blocks/build/` from the old build sits inside `blocksDir` and makes the build fail (`Prevent writing to file that only differs in casing or query string`). `README.md` says to delete it.
- R9 confirmed: no `*-rtl.css` is emitted and logical properties become physical ones. Computed styles in LTR are identical on the pages compared. RTL was not tested.
- Unit tests run with `vitest run` (D5). `lint:js` still uses `wp-scripts` until the 10up lint configs are adopted (D8), so `@wordpress/scripts` stays installed.
- Only the must-use plugin is an npm workspace. The theme workspace belongs to #62.

## 9. Findings from #61 (lint and CI)

- `phpcs.xml` and the PHPCS packages are at the root, with the versions the plugin had locked. PHPStan stays in the plugin.
- `10up-toolkit` must also be a root dev dependency for `lint:js` and `lint:style`. Installing it while `@wordpress/scripts` was still installed ended in `ERESOLVE` (`eslint-plugin-jest`), so wp-scripts was removed first.
- `10up-toolkit` 6.5.1 requires `terser-webpack-plugin` without declaring it. Without wp-scripts the build fails until it is declared.
- D8 and the Stylelint part of D6 are done. The SCSS to CSS conversion (D6) has no issue yet.
- `npm ci` prints an `ERESOLVE overriding peer dependency` warning: `@10up/stylelint-config` 4.0.0 asks for Stylelint 15 and `stylelint-declaration-strict-value` for 16 to 18.

## 10. Findings from #62 (theme port)

- The theme is an npm workspace. 10up Toolkit builds `assets/css/frontend.css` to `dist/css/frontend.css`; an unbuilt checkout has no theme CSS (R8).
- The theme does not adopt `10up/wp-framework` (D4): no `src/` and no Composer. Only `base/` and `components/` exist; no empty `templates/` or `utilities/` folders.
- Block styles are CSS (D6). The build of the conversion commit is byte-identical to the SCSS build.
- Design values are `settings.custom` tokens in `theme.json`. The literal `var()` fallbacks are gone, so block styling now depends on this theme.
- Seeded posts share `post_date` values, so Topic Collection and Related Posts can list different posts between runs. Compare rendered pages with the query cache held (no flush, no save in between).
- `chrome-launcher` treats WSL as Windows and fails. Start Chromium with `--remote-debugging-port` and pass the port to Lighthouse.
