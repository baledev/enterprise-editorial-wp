# Reconciliation audit: state of Weeks 1-5

- **Date:** 2026-12-11. Issue #57.
- **Audited commit:** `0eebcea` (`main`), tagged `baseline-weeks-1-5`.
- **Scope:** read-only. No code or configuration was changed.

## 1. Summary

- `composer lint`, `npm run build`, `npm run lint:js` and `npm run test:unit` pass.
- Every Definition-of-Done row in section 3 passes. Some rows rest on code review only; they say so.
- The repository matches "Expected state" in `CLAUDE.md`. The differences found are in section 5.
- Hardcoded design values exist outside `theme.json`, all in block and theme CSS (section 4). There are no hex or `rgb()`/`hsl()` colours.
- **Not verified:** inserting, editing, saving and reloading the five blocks in the editor (parity check 2). No browser was available to this session.

## 2. Commands and output

### 2.1 Host toolchain

| Command | Output |
| --- | --- |
| `node -v` | `v26.15.0` (CI uses 24) |
| `npm -v` | `11.21.3` |
| `php -v` | `PHP 8.5.13 (cli)`, with Xdebug 3.5.3. This is the lerd shim; CI and wp-env use PHP 8.2 |
| `composer -V` | `Composer version 2.11.3`, on PHP 8.5.13 |
| `docker --version` | `podman version 5.7.0` |

`tree` and `k6` are not installed on the host. `tree` is replaced by the listing in 2.3; k6 ran from the local `grafana/k6` image.

### 2.2 `git log --oneline --graph | head -60`

```text
*   0eebcea Merge pull request #56 from baledev/docs/reconciliation-setup
|\  
| * e2d9ab9 docs: add CLAUDE.md and reconciliation workflow
|/  
*   95a3081 Merge pull request #55 from baledev/feature/54-measure-whether-querycache-adds-value-over-the-core-query-cache
|\  
| * 761398f docs: record the QueryCache measurement and removal
| * 6de95c1 perf(cache): remove QueryCache in favour of the core query cache
| * 30654ee test(perf): add a REST route target to the k6 load test
|/  
*   0367d5f Merge pull request #53 from baledev/feature/45-publish-the-final-before-after-performance-report
|\  
| * 5f7043b docs: publish the before/after performance report
|/  
*   a7913d2 Merge pull request #52 from baledev/feature/44-enforce-the-vip-ruleset-and-document-a-security-review
|\  
| * 9d2e5c3 docs: record the security review
| * 6ab2388 fix(rest): read the resource ID from the route URL
| * eb29e5f chore(lint): enforce the WordPress VIP ruleset
|/  
*   c2a3e88 Merge pull request #51 from baledev/feature/43-add-a-validated-rest-controller-for-topic-articles-and-pinning
|\  
| * 7ff7949 docs(architecture): record the REST API rules
| * d8e51fe feat(rest): add topic articles and article pinning endpoints
|/  
*   1f17a2b Merge pull request #50 from baledev/feature/42-send-cache-headers-for-anonymous-page-views
|\  
| * 8eb19f4 docs: describe cache headers and the purge strategy
| * b5ea0f0 feat(cache): send cache headers for anonymous page views
|/  
*   275c995 Merge pull request #49 from baledev/feature/41-enable-a-persistent-redis-object-cache-locally
|\  
| * 4d3bb20 docs(architecture): record the Redis object cache decision
| * 533981c docs(performance): report measurements with Redis
| * 2537271 chore(env): add an optional Redis object cache to wp-env
|/  
*   9c3970a Merge pull request #48 from baledev/feature/40-cache-topic-collection-query-results-with-version-based-invalidation
|\  
| * 6d2e905 docs(architecture): record the query cache decision
| * fc44fb4 perf(blocks): cache the Topic Collection post IDs
| * cfe2283 feat(cache): add versioned query cache for post IDs
|/  
*   e1ebb99 Merge pull request #47 from baledev/feature/39-audit-queries-and-compare-meta-versus-taxonomy-flags-with-explain
|\  
| * b3d41ed docs(perf): record the query audit and the flag comparison
| * 5088154 test(perf): add a script comparing meta and taxonomy featured flags
| * 9bfb9c0 chore(perf): read post IDs in batches in the seed script
| * 7d310e1 perf(blocks): prime the term cache only when permalinks need it
|/  
*   e44fe48 Merge pull request #46 from baledev/feature/38-seed-realistic-data-and-record-a-performance-baseline
|\  
| * b8f619e docs(perf): record the performance baseline
| * 3a34633 test(perf): add k6 load test for the topic archive and Topic Collection page
| * 6087ab8 feat(perf): add seed script for performance test data
|/  
*   54594d1 Merge pull request #37 from baledev/chore/26-mark-js-test-as-required-check
|\  
| * caa08e9 docs: mark JS test as a required check
|/  
*   9b75133 Merge pull request #36 from baledev/feature/26-add-automated-tests-for-blocks-and-run-them-in-ci
```

### 2.3 Tracked files to depth 3 (instead of `tree -L 3`)

```text
.github/ISSUE_TEMPLATE/feature.yml
.github/pull_request_template.md
.github/workflows/ci.yml
.gitignore
.wp-env.json
CLAUDE.md
CONTRIBUTING.md
README.md
docs/architecture.md
docs/block-deprecations.md
docs/design-brief.md
docs/design-system.md
docs/performance-report.md
docs/reconciliation/README.md
docs/security-review.md
loadtest.js
package-lock.json
package.json
plugins/pulsetech-core/PostTypes/
plugins/pulsetech-core/Taxonomies/
plugins/pulsetech-core/blocks/
plugins/pulsetech-core/composer.json
plugins/pulsetech-core/composer.lock
plugins/pulsetech-core/phpcs.xml.dist
plugins/pulsetech-core/pulsetech-core.php
plugins/pulsetech-core/scripts/
plugins/pulsetech-core/src/
themes/pulsetech-theme/assets/
themes/pulsetech-theme/functions.php
themes/pulsetech-theme/parts/
themes/pulsetech-theme/patterns/
themes/pulsetech-theme/style.css
themes/pulsetech-theme/templates/
themes/pulsetech-theme/theme.json
```

### 2.4 Checks

| Command | Exit | Result |
| --- | --- | --- |
| `npm ci` | 0 | Installed. npm warns that 4 packages have install scripts not covered by `allowScripts` |
| `composer install` (plugin) | 0 | `Nothing to install, update or remove` |
| `npm run build` | 0 | `webpack 5.113.0 compiled successfully`, five blocks |
| `composer lint` (plugin) | 0 | No output, no findings. Run on PHP 8.5.13 |
| `npm run lint:js` | 0 | No findings |
| `npm run test:unit` | 0 | Vitest 5.1.2: 1 file, 7 tests passed |

On GitHub, `PHP lint`, `JS lint` and `JS test` passed on PR #56. Branch protection on `main` requires those three checks, an up-to-date branch and resolved conversations, and applies to admins.

### 2.5 Runtime (wp-env)

WordPress 7.2, PHP 8.2.36, Redis object cache on, 5,057 published posts, `posts_per_page` 12. Active: `pulsetech-core`, `query-monitor` 4.2.0, `redis-cache` 3.1.1, theme `pulsetech-theme`.

The local permalink structure was `/%year%/%monthnum%/%day%/%postname%/` and the container has no `.htaccess`, so `/topic/ai/`, `/topic-collection-baseline/` and `/wp-json/` answered 404. For the checks below it was set to `/index.php/%postname%/` (as in `docs/performance-report.md`) and restored afterwards.

**Pages** (anonymous)

| URL | Status | PHP messages in HTML |
| --- | --- | --- |
| `/` | 200 | 0 |
| `/index.php/topic/ai/` | 200 | 0 |
| `/index.php/topic-collection-baseline/` | 200 | 0 |
| `/index.php/landing-uji/` | 200 | 0 |
| `/index.php/post-5037/` | 200 | 0 |
| `/index.php/tidak-ada/` | 404 | 0 |

**`Cache-Control`**

| Request | Header |
| --- | --- |
| Anonymous: front page, topic archive, article | `public, max-age=60, s-maxage=300, stale-while-revalidate=600` |
| Anonymous: search | none |
| Anonymous: password-protected post, 404 | `no-cache, must-revalidate, max-age=0, no-store, private` |
| Administrator: front page, topic archive, article | `no-cache, must-revalidate, max-age=0, no-store, private` |

**REST** (`/index.php/wp-json/pulsetech/v1`)

| Request | Result |
| --- | --- |
| Anonymous pin | 401 `pulsetech_cannot_pin` |
| Contributor pins another user's post | 403 `pulsetech_cannot_pin`; meta not stored |
| Same, with `id=<own draft>` in the body | 403 |
| Contributor pins own draft | 200 `{"pinned":true}` |
| `per_page=9999` | 400 `rest_invalid_param` |
| `/topics/abc/articles` (non-numeric ID in the path) | **404** `rest_no_route` |
| `/topics/2/articles?id=abc` | 400 `rest_invalid_param` |
| Topic that does not exist | 404 `pulsetech_topic_not_found` |
| `pinned=zzz` | 400 `rest_invalid_param` |

Registered routes: `GET topics/<id>/articles` has `__return_true`, `POST articles/<id>/pin` has a callback. The only other entry, the `/pulsetech/v1` namespace index, is added by core.

**Cache invalidation** (Redis on). A temporary post was followed in the Topic Collection page and the `ai` article list. Both showed it after it was assigned to `ai` and after republishing, and both dropped it after draft, password and permanent deletion.

**Server-side attribute validation** (`do_blocks()`)

| Input | Result |
| --- | --- |
| Topic Collection `perPage: 999`, `layout: "evil"` | 12 items, `card` |
| Topic Collection `perPage: -5` | 1 item |
| Spotlight `postId` that does not exist, `"1 OR 1=1"`, or a draft page | empty output |
| Spotlight valid `postId`, `layout: "evil"` | `pt-spotlight--card` |

**Seed script:** `eval-file .../scripts/seed-topics.php` succeeded: 5,057 published posts, 0 given a topic, 1,011 featured.

Temporary data (one contributor with an application password, three posts) was deleted by explicit ID.

### 2.6 Query Monitor and k6

These numbers are a record of this session only. A later PR must measure its own baseline in its own session.

Query Monitor, one request each, "cold" after `redis-cli flushall`:

| URL | Cold: queries / DB ms / page ms | Warm: queries / page ms | PHP errors, slow queries |
| --- | --- | --- | --- |
| Front page | 25 / 9.0 / 73 | 0 / 51 | 0, 0 |
| Topic archive | 29 / 8.3 / 69 | 0 / 52 | 0, 0 |
| Topic Collection page | 29 / 8.2 / 64 | 0 / 44 | 0, 0 |
| Article | 25 / 7.0 / 56 | 0 / 45 | 0, 0 |

k6 (`loadtest.js`, 20 VUs, 30 s, Query Monitor off, Redis on). Median of 3 runs, range in brackets; all checks passed.

| `TARGET` | p95 latency (ms) | req/s |
| --- | --- | --- |
| `archive` | 171 (164-178) | 161 (157-163) |
| `page` | 186 (158-247) | 167 (137-180) |
| `rest` | 90 (90-94) | 323 (311-323) |

The second `page` run was an outlier (p95 247 ms, 137 req/s), so that range is wide.

## 3. Definition of Done, Weeks 1-5

| Week | Requirement | Result | Evidence |
| --- | --- | --- | --- |
| 1 | Lint | Pass | 2.4 |
| 1 | CI | Pass | `.github/workflows/ci.yml`; three required checks, green on PR #56 |
| 1 | PR template | Pass | `.github/pull_request_template.md`; issue form in `.github/ISSUE_TEMPLATE/feature.yml` |
| 1 | Architecture document | Pass | `docs/architecture.md`, ADR-001 to 017. Its tree is slightly behind (section 5) |
| 2 | `theme.json` tokens | Pass | `themes/pulsetech-theme/theme.json`: 6 colours, 5 font sizes, 5 spacing steps, 2 font families |
| 2 | Locked editor | Pass (code review) | `theme.json` disables custom and default values; `functions.php` removes core and remote patterns; `Editor\AllowedBlocks` limits `post`. Editor UI not exercised |
| 2 | Templates | Pass | `index`, `single`, `archive`, `page`, `page-campaign`; parts `header`, `footer`; pages rendered (2.5) |
| 3-4 | Blocks build | Pass | `npm run build`; all five `pulsetech/*` blocks registered at runtime |
| 3-4 | Callout deprecation | Pass (code review) | `blocks/src/callout/deprecated.js` (v1), passed to `registerBlockType` in `index.js`; `docs/block-deprecations.md`. Opening a v1 post in the editor not repeated |
| 3-4 | Escaped `render.php` | Pass (code review) | The three `render.php` files use `esc_html`, `esc_url`, `esc_attr` or core functions that escape. `composer lint` passes. The XSS test in `docs/security-review.md` was not repeated |
| 3-4 | Server-side attribute validation | Pass | 2.5 |
| 5 | Performance report with Before/After | Pass | `docs/performance-report.md`, first section |
| 5 | Security review | Pass | `docs/security-review.md` |
| 5 | Cache invalidation (core `WP_Query` cache, ADR-017) | Pass | 2.5; no custom cache class in `src/` |
| 5 | `permission_callback` on every route | Pass | `src/Rest/ArticlesController.php:43` and `:65`; 2.5 |
| 5 | No `posts_per_page => -1` | Pass | Search of plugin and theme: values are 3, 12, 100 or clamped to 1-12. The only `meta_query` is in `scripts/compare-featured-flags.php`, the subject of that comparison |

## 4. Hardcoded values outside `theme.json`

Searched: tracked CSS, SCSS, PHP, JS, HTML and JSON under `themes/` and `plugins/` (without `theme.json` and Composer files). Paths below are relative to `plugins/pulsetech-core/blocks/src/` unless they start with `themes/`.

**Colours:** none.

**Fallbacks inside `var()`** (a second copy of a token value, used when the theme is not active):

| File and line | Value |
| --- | --- |
| `related-posts/style.scss:7` | spacing `1.5rem` |
| `related-posts/style.scss:8` | card width `18rem` |
| `related-posts/style.scss:32` | spacing `1.5rem` |
| `related-posts/style.scss:33` | font size `1.5rem` |
| `topic-collection/style.scss:12` | spacing `1.5rem` |
| `topic-collection/style.scss:13` | card width `18rem` |
| `topic-collection/style.scss:30` | font size `1.5rem` |
| `topic-collection/style.scss:44` | spacing `0.75rem` |
| `topic-collection/style.scss:46` | font size `0.875rem` |
| `topic-collection/style.scss:57`, `:67`, `:68` | spacing `1.5rem` |

**Literal sizes:**

| File and line | Value |
| --- | --- |
| `callout/style.scss:5` | `border-left: 4px` |
| `callout/style.scss:36` | `border-block: 4px` |
| `article-spotlight/style.scss:49`, `:53` | `flex: 1 1 16rem` |
| `topic-collection/style.scss:69` | `border-block-end: 1px` |
| `topic-collection/style.scss:73` | `flex: 0 0 30%` |
| `topic-collection/style.scss:74` | `max-width: 12rem` |

**Unitless design values:**

| File and line | Value |
| --- | --- |
| `hero-editorial/style.scss:22` | `opacity: 0.85` |
| `article-spotlight/style.scss:14` | `aspect-ratio: 16 / 9` |
| `related-posts/style.scss:26` | `aspect-ratio: 16 / 9` |
| `topic-collection/style.scss:24` | `aspect-ratio: 16 / 9` |
| `themes/pulsetech-theme/assets/css/theme.css:22` | `aspect-ratio: 16 / 9` |

**Not counted:** zero margins and padding; templates, parts and the pattern, which only reference presets (`var:preset|...`) apart from `margin-top:0`; `gap={ 4 }` on `Flex` in `article-spotlight/edit.js:108` and `topic-collection/edit.js:85` (editor UI scale of `@wordpress/components`). `docs/design-brief.md` repeats the token values as documentation.

## 5. Deviations and findings

### Against "Expected state" in `CLAUDE.md`

No missing or extra component was found: environment, plugin classes, five blocks, theme files, docs, scripts, `loadtest.js`, CI and templates match.

### Other differences

1. **Parity check 3 wording.** `CLAUDE.md` expects 400 for a non-numeric topic ID. A non-numeric ID in the path answers 404, because the route regex is `\d+`; `docs/security-review.md` records 404 too. 400 applies to `?id=abc`. Treat the current behaviour as the baseline.
2. **Pretty permalinks 404 locally** without the `/index.php/` prefix (2.5). `README.md` setup does not set a permalink structure. Whether a fresh install behaves the same was not tested.
3. **Redis drop-in outlives the container.** `object-cache.php` stayed installed while `pt-redis` was stopped, so `env:start` alone gave HTTP 500 until `docker start pt-redis`. `README.md` and ADR-014 document this.
4. **Hardcoded values** (section 4) conflict with the rule that design values live only in `theme.json`.
5. **Architecture tree** (`docs/architecture.md`, section 2) omits `CLAUDE.md` and `docs/reconciliation/`.
6. **Lint coverage:** `phpcs.xml.dist` does not include `scripts/` or the theme.
7. **Target not yet current:** `pulsetech-core` is a regular plugin; the decision in `CLAUDE.md` is a must-use plugin.
8. **wp-env warns** that starting the tests environment by default is deprecated (`testsEnvironment`, `testsPort`, `env`).
9. **Local state outside the repo:** the database also has the `hello` plugin and `ipsum` theme (both inactive) and a `landing-uji` page.
