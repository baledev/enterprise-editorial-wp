# Architecture

The shape of this repository: what the plugin owns, what the theme owns, how classes are loaded, and the decisions taken so far.

## 1. Plugin and theme

| Layer | Location | Owns | Must not contain |
| --- | --- | --- | --- |
| **Must-use plugin** (`pulsetech-core`) | `mu-plugins/pulsetech-core/` | Data model (post types, taxonomies), custom blocks, REST API, cache headers and other HTTP headers, editor rules | Templates and page layout |
| **Block theme** (`pulsetech-theme`) | `themes/pulsetech-theme/` | Presentation: design tokens, templates, parts, patterns, styles | Post type or taxonomy registration, business rules, data access |

No security response headers are sent today; `Http\CacheHeaders` sends `Cache-Control` only. New HTTP headers belong in the plugin.

The theme never calls plugin classes. The two integrate through WordPress hooks, registered post types and taxonomies, REST and meta. Custom blocks are the one place where markup and styling live in the plugin ([ADR 0003](adr/0003-blocks-live-in-the-mu-plugin.md)).

## 2. Directory map

```text
.
├── .github/                        # CI, issue and PR templates
├── .wp-env.json                    # Local environment
├── CLAUDE.md                       # Guidance for Claude Code
├── CONTRIBUTING.md                 # Issue → branch → PR workflow
├── composer.json                   # PHPCS tooling
├── package.json                    # npm workspaces and root scripts
├── phpcs.xml                       # PHP lint ruleset
├── .eslintrc                       # JavaScript lint rules (10up)
├── stylelint.config.js             # Style lint rules (10up)
├── loadtest.js                     # k6 load test
├── docs/
│   ├── adr/                        # Architecture decision records, from 0001
│   ├── design/                     # Design specification, tasks and HTML mockups
│   ├── reconciliation/             # Audit and mapping of the wp-scaffold migration
│   ├── architecture.md             # This document
│   ├── block-deprecations.md       # Changing block markup or attributes
│   ├── design-brief.md             # Design token values
│   ├── design-system.md            # Design decisions
│   ├── performance-report.md       # Measurements and how to repeat them
│   ├── qa-report.md                # Contrast, keyboard and Core Web Vitals of the design
│   ├── roadmap.md                  # Plan by week
│   └── security-review.md          # REST and block attack tests
├── scripts/i18n.sh                 # `npm run i18n`: translation files of theme and plugin
├── demo/                           # Demo articles, photos, credits and the WP-CLI import script
├── mu-plugins/
│   ├── pulsetech-core-loader.php   # Loader with the plugin header
│   └── pulsetech-core/
│       ├── plugin.php              # Plugin entry point
│       ├── composer.json           # Autoload, framework, PHPStan
│       ├── package.json            # npm workspace, 10up Toolkit build
│       ├── phpstan.neon            # PHPStan paths
│       ├── phpstan/                # PHPStan level, constants and stubs
│       ├── scripts/                # WP-CLI eval-file scripts
│       ├── blocks/                 # Block sources, one folder per block
│       │   ├── ad-slot/            # pulsetech/ad-slot (dynamic)
│       │   ├── article-spotlight/  # pulsetech/article-spotlight (dynamic)
│       │   ├── author-bio/         # pulsetech/author-bio (dynamic)
│       │   ├── callout/            # pulsetech/callout (static, InnerBlocks)
│       │   ├── headline-ticker/    # pulsetech/headline-ticker (dynamic, view script)
│       │   ├── hero-editorial/     # pulsetech/hero-editorial (static)
│       │   ├── related-posts/      # pulsetech/related-posts (dynamic)
│       │   ├── sponsored-label/    # pulsetech/sponsored-label (dynamic)
│       │   ├── table-of-contents/  # pulsetech/table-of-contents (dynamic, view script)
│       │   ├── tldr/               # pulsetech/tldr (static, InnerBlocks)
│       │   └── topic-collection/   # pulsetech/topic-collection (dynamic)
│       ├── dist/blocks/            # `npm run build` output, not committed
│       ├── languages/              # .pot, id_ID .po/.mo, and .json for the editor scripts
│       └── src/                    # PSR-4 classes (section 3)
└── themes/
    └── pulsetech-theme/
        ├── style.css               # Theme header
        ├── theme.json              # Design tokens and global styles
        ├── styles/                 # Colour variations for the Site Editor
        ├── languages/              # .pot and id_ID .po/.mo
        ├── functions.php           # Presentation hooks
        ├── package.json            # npm workspace, 10up Toolkit build
        ├── templates/              # front-page, index, single, archive, author, search, 404, page, page-campaign
        ├── parts/                  # header, footer, newsletter
        ├── patterns/               # Editorial Hero, dark mode toggle, copy link, header, footer, home, sidebar, listing texts
        ├── assets/css/             # frontend.css imports base/ and components/ (article page: single.css); color-scheme.css is front end only
        ├── assets/js/              # Dark mode script (inline in <head>), header drawer and search, reading progress, copy buttons
        ├── assets/fonts/           # Self-hosted fonts, referenced by theme.json
        └── dist/                   # `npm run build` output, not committed
```

## 3. Namespace and autoload

The plugin namespace is `PulseTech\Core`, mapped to `src/` by PSR-4 in `mu-plugins/pulsetech-core/composer.json`.

| Class | File under `src/` | Role |
| --- | --- | --- |
| `Plugin` | `Plugin.php` | Starts `ModuleInitialization` on `init` |
| `Blocks\Registrar` | `Blocks/Registrar.php` | Registers every `dist/blocks/*/block.json` and the `pulsetech` block category |
| `Content\CodeSample` | `Content/CodeSample.php` | First code block of an article, previewed by Topic Collection (not a module) |
| `Content\GuestAuthors` | `Content/GuestAuthors.php` | Post meta, editor box and byline for guest authors (ADR 0007) |
| `Content\Headings` | `Content/Headings.php` | Gives the H2 headings of article content the IDs that the table of contents links to |
| `Content\Sponsored` | `Content/Sponsored.php` | Reads the `sponsored` flag and builds the label (not a module) |
| `Content\ShownPosts` | `Content/ShownPosts.php` | Remembers the articles that collection blocks printed in this request (not a module) |
| `Content\TopicColor` | `Content/TopicColor.php` | Colour preset of a topic, stored as term meta |
| `Editor\AllowedBlocks` | `Editor/AllowedBlocks.php` | Restricts the blocks available when editing a `post` |
| `Http\CacheHeaders` | `Http/CacheHeaders.php` | Sends `Cache-Control` for pages a shared cache may store (ADR-015) |
| `Seo\ArticleMeta` | `Seo/ArticleMeta.php` | Prints `NewsArticle` JSON-LD, Open Graph and Twitter Card tags in `wp_head` (ADR 0006) |
| `Rest\ArticlesController` | `Rest/ArticlesController.php` | `pulsetech/v1` routes: articles by topic, pin an article (ADR-016) |
| `PostTypes\GuestAuthor` | `PostTypes/GuestAuthor.php` | Registers the `guest_author` post type, linked to articles by `Content\GuestAuthors` |
| `Taxonomies\Flag` | `Taxonomies/Flag.php` | Registers the `pt_flag` taxonomy (`featured`, `opinion`, `tutorial`, `sponsored`) for `post` |
| `Taxonomies\Topic` | `Taxonomies/Topic.php` | Registers the `topic` taxonomy for `post` |

A component is a module: a class under `src/` that implements `TenupFramework\ModuleInterface`. It is discovered and registered without any wiring (ADR-019). The entry point `plugin.php` only guards `ABSPATH`, loads the Composer autoloader and hands over to `Plugin`.

`vendor/` is not committed. Without it `plugin.php` skips the bootstrap and shows an admin notice (ADR-018).

## 4. Decisions

New decisions are recorded in [`docs/adr/`](adr/), one file each:

| ADR | Title |
| --- | --- |
| [0001](adr/0001-adopt-10up-wp-scaffold.md) | Adopt the 10up wp-scaffold conventions |
| [0002](adr/0002-theme-json-over-tailwind.md) | theme.json and plain CSS, no Tailwind |
| [0003](adr/0003-blocks-live-in-the-mu-plugin.md) | Custom blocks live in the must-use plugin |
| [0004](adr/0004-design-source-html-mockups.md) | The design source is the specification and HTML mockups, not Figma |
| [0007](adr/0007-guest-authors-are-linked-by-post-meta.md) | Guest authors are linked to articles by post meta |
| [0008](adr/0008-no-campaign-post-type.md) | No campaign post type: the landing stays a page template |

The records below (ADR-001 to 021) were written before that folder existed. They are kept as history, translated from Indonesian.

### ADR-001: Business logic in the plugin, presentation in the theme
- **Status:** Accepted.
- **Context:** Editorial content (guest authors, campaigns, topics) must survive a theme change.
- **Decision:** All post type and taxonomy registration and domain logic is in `pulsetech-core`; `pulsetech-theme` is presentation only.
- **Consequences:** Two units are deployed; they integrate through WordPress contracts (hooks, REST, data), not direct coupling.

### ADR-002: Explicit plugin bootstrap through `Plugin::register()`
- **Status:** Superseded by ADR-019.
- **Context:** One traceable entry point was needed for all hooks.
- **Decision:** `plugin.php` loads the autoloader and calls `(new Plugin())->register()` on `plugins_loaded`; `Plugin` hooks each component to `init`.
- **Consequences:** Registration is visible in one place, but every new component means editing `Plugin`.

### ADR-003: Composer autoload: PSR-4 for `src/`, classmap for the domain
- **Status:** Superseded by ADR-019.
- **Context:** Reliable autoloading without a `require` per file.
- **Decision:** PSR-4 for the core (`src/`), classmap for `PostTypes/` and `Taxonomies/`.
- **Consequences:** A new class in a classmap folder needs `composer dump-autoload`. `vendor/` is not committed.

### ADR-004: PHP standard: 10up-Default, WordPress-VIP-Go, PHPCompatibilityWP (PHP 8.4)
- **Status:** Accepted.
- **Context:** Plugin code must be consistent and compatible with the target PHP.
- **Decision:** PHPCS with those three rulesets, `testVersion 8.4-`, over `mu-plugins/` and `themes/`. Commands: `composer lint` and `composer lint:fix`. Every `phpcs:ignore` has a reason. The security review is in [security-review.md](security-review.md).
- **Consequences:** Style and compatibility are enforced automatically; some WordPress patterns have to follow the ruleset from the start.

### ADR-005: Local environment with `@wordpress/env`
- **Status:** Accepted.
- **Context:** The site must be reproducible from scratch on any machine.
- **Decision:** `.wp-env.json` sets WordPress core (null: the default version), PHP 8.4, maps `mu-plugins/`, and loads Query Monitor, Redis Object Cache and the local theme.
- **Consequences:** Depends on Docker.

### ADR-006: CI on GitHub Actions, matching the local commands
- **Status:** Accepted.
- **Context:** Basic quality must hold before a merge into `main`.
- **Decision:** `.github/workflows/ci.yml` runs on pull requests: `composer lint` and `composer static` (PHP 8.4, ADR-020), and `npm run lint:js`, `npm run lint:style` and `npm run build` (Node 24). The build is in the `JS lint` job so that it is part of a required check. Unit tests run in the `JS test` job, also required.
- **Consequences:** A PR gets the same signal as the local commands.

### ADR-007: The model is exposed to the block editor (`show_in_rest`)
- **Status:** Accepted.
- **Context:** The block editor depends on REST.
- **Decision:** `guest_author` and `topic` are registered with `show_in_rest => true`.
- **Consequences:** Both are available in the editor and the REST API; later schema changes must consider REST compatibility.

### ADR-008: Custom blocks live in the plugin
- **Status:** Accepted. An exception to ADR-001. See also [ADR 0003](adr/0003-blocks-live-in-the-mu-plugin.md).
- **Context:** A block has markup and styles, which ADR-001 gives to the theme, but it is stored inside post content.
- **Decision:** Sources live in `mu-plugins/pulsetech-core/blocks/<name>/`. 10up Toolkit, run in the plugin's npm workspace (`blocksDir`, `useBlockAssets`), builds them to `dist/blocks/`, and `Blocks\Registrar` registers each built `block.json`. Stylesheets are named in `block.json` (`file:./style.css`), not imported from JavaScript.
- **Reason:** Content stays intact across a theme change. If the theme registered the blocks, another theme would leave old posts with unknown blocks, and dynamic blocks would not render.
- **Consequences:** The plugin may hold markup and styles, limited to the block's own. `dist/` is not committed, so every checkout and deploy needs `npm run build` (without it the plugin runs but no block is registered). A block for posts must also be added to `AllowedBlocks`.

### ADR-009: A markup change in a static block needs a deprecation
- **Status:** Accepted.
- **Context:** Static block markup is stored in post content. If `save()` output changes, the editor marks existing blocks invalid.
- **Decision:** Every change to `save()` or attributes adds a `deprecated` entry, with a manual test in the PR. Rules in [block-deprecations.md](block-deprecations.md).
- **Consequences:** `deprecated.js` only grows. Old content gets the new markup only when edited and saved, so the CSS must keep supporting the old markup.

### ADR-010: Static or dynamic block
- **Status:** Accepted.
- **Context:** Titles, thumbnails and permalinks can change after a block is saved. Static markup would keep a stale copy.
- **Decision:** Choose by the table below. A dynamic block returns `null` from `save` and renders with `render.php`; the editor preview uses `ServerSideRender`.

| Question | Static | Dynamic |
| --- | --- | --- |
| Content written only by the editor, no outside data? | Hero, Callout | |
| Depends on data that changes (posts, terms, users)? | | Spotlight, Topic Collection, Related Posts, Author Bio, Headline Ticker, Ad Slot |
| Needs a controlled query or cache on the server? | | Yes |
| Markup structure changes often? | Deprecation risk | Safer |

- **Consequences:** Dynamic blocks add server work on every request (query results survive between requests only with a persistent object cache, ADR-017) and render only while the plugin is active and built. `render.php` must check that the data may be shown and escape all output. Markup changes need no deprecation, but attribute changes must still respect stored values.

### ADR-011: JavaScript unit tests with Vitest on pure helpers
- **Status:** Accepted.
- **Context:** CI needs automated tests. They are written for Vitest, while 10up Toolkit's test command runs Jest, so `npm run test:unit` runs `vitest run`.
- **Decision:** Use Vitest. Logic worth testing is split into pure helpers in the block's `utils.js`, with tests in `test/` next to it.
- **Consequences:** Fast tests that need no WordPress, but editor components and `render.php` are not covered. Limits also written in PHP (such as the Topic Collection item count) have to be kept equal by hand.

### ADR-012: Article flags are taxonomy terms, not post meta
- **Status:** Accepted. Used by the `pt_flag` taxonomy and the flag filter of Topic Collection.
- **Context:** Flags such as "featured" select articles. `wp_postmeta.meta_value` is not indexed, so a `meta_query` reads every row with that key.
- **Decision:** A flag used to filter queries is a taxonomy term. Post meta is for data read per post.
- **Consequences:** Each flag is a term of `pt_flag`, assigned in the editor. The older `_pt_featured` and `_pt_pinned` meta are not read by it. Measurements are in [performance-report.md](performance-report.md).

### ADR-013: Query cache stores IDs and is invalidated by version
- **Status:** Superseded by ADR-017. `Cache\QueryCache` has been removed.
- **Context:** Topic Collection ran the same query on every request, while its result changes only when content changes.
- **Decision:** `Cache\QueryCache` stored post IDs, not objects, in the `pulsetech_queries` object cache group. Each key held every argument that changes the result plus the group version (`wp_cache_get_last_changed`), raised on `save_post_post`, `deleted_post`, `transition_post_status`, `set_object_terms`, `deleted_term_relationships` and `edited_term`. The caller fetched the posts with a second `post__in` query that still filtered status and password, and stopped early on an empty list.
- **Reason:** Raising the version drops all entries at once without tracking keys. Stored objects could go stale; IDs could not. Transients were rejected because without a persistent object cache they are written to `wp_options`.
- **Consequences:** Without a persistent object cache it lived for one request and added a query to the first render. Invalidation was coarse. With Redis (ADR-014), a change made with direct SQL, **including status and password**, stayed invisible until an invalidation, because core also caches both queries and the post objects. Change content through the WordPress API or run `wp cache flush`. Cached results are shared by all visitors, so a cached query must not depend on the user.

### ADR-014: Redis persistent object cache for the local environment
- **Status:** Accepted. Local only; production is not decided.
- **Context:** Without a persistent object cache, query results (ADR-017) are lost at the end of each request.
- **Decision:** `.wp-env.json` loads the Redis Object Cache plugin and sets `WP_REDIS_HOST` to `pt-redis`. Redis is started by hand on the wp-env network, and the drop-in is installed with `wp redis enable`. Without the drop-in the environment behaves as usual.
- **Reason:** Redis is optional, so the basic setup gains no steps. `host.docker.internal` was rejected because on Linux it needs the password-less Redis port open beyond loopback.
- **Consequences:** Once the drop-in is installed, the site answers 500 while Redis is down; `WP_REDIS_GRACEFUL` has had no effect since plugin 3.1.0. The container is restarted by hand (see the README). Measurements are in [performance-report.md](performance-report.md).

### ADR-015: Edge caching through HTTP headers, only for responses that are the same for everyone
- **Status:** Accepted. Purging is not implemented.
- **Context:** Edge caches (Cloudflare, Fastly, WP VIP, Pantheon) depend on origin headers.
- **Decision:** `Http\CacheHeaders` filters `wp_headers` and sends `public, max-age=60, s-maxage=300, stale-while-revalidate=600` for singular pages, archives, the posts page and the front page, to anonymous visitors. Password-protected posts and requests with a `wp-postpass_` or `comment_author_` cookie get no-cache headers. A `Cache-Control` set by someone else is not overwritten.
- **Reason:** The rule must hold after a theme change, so it is in the plugin. Personal responses get an explicit no-cache because some shared caches store responses without `Cache-Control`. Protected posts are detected by `post_password`, not `post_password_required()`, which is false once the post is unlocked.
- **Consequences:** Without purging, changes appear only after the cache expires. The CDN must bypass login, password and comment cookies. A page that shows per-visitor data from another source must set its own `Cache-Control`. The purge design is in the [README](../README.md#cache-headers-and-purging).

### ADR-016: REST API: explicit permissions, schema-validated input, bounded output
- **Status:** Accepted.
- **Context:** Anyone can call an endpoint without the UI.
- **Decision:** Routes are in `pulsetech/v1`. Each has a `permission_callback`; public ones state `__return_true`. Arguments are declared with a schema (`type`, `minimum`, `maximum`, `required`) and no custom `sanitize_callback`. The resource ID is read from the URL (`get_url_params()`), not `$request['id']`, which a query string or body can override. Item counts are bounded.
  - `GET /topics/<id>/articles`: public. `per_page` 1-12 (default 6). Returns `id`, `title`, `link`, `excerpt`, `date` of published, unprotected posts in the topic and its children. An unknown topic answers 404.
  - `POST /articles/<id>/pin`: needs `edit_post` on that post. `pinned` (boolean, required) stores or deletes the `_pt_pinned` meta.
- **Reason:** A custom `sanitize_callback` (such as `absint`) replaces the built-in one, so the schema limits are no longer checked.
- **Consequences:** Arguments are validated before `permission_callback`, so an anonymous request with bad input answers 400, not 401. No query reads `_pt_pinned` yet; if one will filter on it, move it to a taxonomy (ADR-012).

### ADR-017: Core caches query results; no cache layer of our own
- **Status:** Accepted. Supersedes ADR-013.
- **Context:** `WP_Query` already stores results in the object cache and invalidates them when posts, terms or meta change. The value of `Cache\QueryCache` on top was measured for Topic Collection and the topic articles route (Issue #54).
- **Decision:** `Cache\QueryCache` was removed. Both callers run one `WP_Query` with a `tax_query`.
- **Reason:** It added a query on every miss (and on every request without Redis) for a gain of about 1 ms in one case. The tables are in [performance-report.md](performance-report.md#querycache-di-atas-cache-core-issue-54).
- **Consequences:**
  - Without a persistent object cache, results are not kept between requests.
  - Invalidation follows core, including on post meta changes (such as `_edit_lock` while a post is edited), so taxonomy queries rerun more often than with `QueryCache`.
  - With Redis (ADR-014), direct SQL changes are invisible until an invalidation or `wp cache flush`, including status and password.
  - Revisit if the taxonomy query becomes expensive. The measurements used about 1,000 posts per topic.

### ADR-018: The plugin is a must-use plugin
- **Status:** Accepted.
- **Context:** Post types, taxonomies and custom blocks that post content depends on must not be switched off by accident. 10up `wp-scaffold` keeps this code in `mu-plugins/`.
- **Decision:** The plugin lives in `mu-plugins/pulsetech-core/`. `mu-plugins/pulsetech-core-loader.php` carries the plugin header and requires `pulsetech-core/plugin.php`, because WordPress loads only the PHP files at the top of `mu-plugins`. The bootstrap still runs on `plugins_loaded`. wp-env maps `mu-plugins/` to `wp-content/mu-plugins`.
- **Consequences:** The plugin cannot be deactivated, so `plugin.php` must not fatal when `vendor/` is missing: it skips the bootstrap and shows an admin notice to users who can `activate_plugins`. The site stays up, but nothing the plugin registers is available until `composer install` runs. Activation and deactivation hooks never fire; rewrite rules are flushed with `wp rewrite flush` after a post type or taxonomy changes and on deploy.

### ADR-019: Modules are auto-discovered with 10up/wp-framework
- **Status:** Accepted. Supersedes ADR-002 and ADR-003.
- **Context:** `wp-scaffold` loads classes through `10up/wp-framework`. Wiring each component by hand in `Plugin` differs from that.
- **Decision:** `Plugin` calls `ModuleInitialization::init_classes()` on `init` priority 8, as the scaffold does. It instantiates, without arguments, every class under `src/` that implements `ModuleInterface`. `GuestAuthor` and `Topic` extend the framework's abstract classes and override `get_options()`, so the registration arguments do not depend on framework defaults. `TENUP_FRAMEWORK_DISABLE_CLASS_CACHE` is `true` unless `wp-config.php` sets it.
- **Reason:** The framework writes its cache to `src/class-loader-cache` on production and staging. There is no deploy step that could build or clear it, the directory is not writable on every host, and a stale cache would hide new classes.
- **Consequences:**
  - A new class in `src/` runs as soon as it implements `ModuleInterface`. Return `false` from `can_register()` to keep it off.
  - Every request scans `src/`: about 1.7 ms for 7 files on the development machine, against 0.02 ms from a cache. In web requests the measured cost is 2.1 to 2.6 ms, accepted in [#81](performance-report.md#archive-latency-investigation-issue-81). Revisit when a deploy pipeline exists: it can build the cache and set the constant to `false`.
  - `Topic` registers before `guest_author`, because the framework loads taxonomies first. Only the order of the rewrite rules changes.
  - The plugin now has runtime Composer dependencies, so deploys run `composer install --no-dev`.

### ADR-020: Static analysis with PHPStan
- **Status:** Accepted.
- **Context:** PHPCS checks coding standards, not types. `10up/wp-scaffold` also runs PHPStan.
- **Decision:** PHPStan at level 9 with the WordPress and deprecation rule extensions, laid out as in the scaffold (`phpstan.neon`, `phpstan/`). The files live in the plugin because the repository had no root `composer.json` at the time. It runs with `composer static`, inside the `PHP lint` CI job so the required check names stay the same. The findings that existed at adoption are recorded in `phpstan-baseline.neon` instead of being fixed, because fixing them changes PHP logic.
- **Consequences:** New code must pass level 9. The baseline only shrinks. The theme is not analysed; add its paths when it gains PHP worth checking.

### ADR-021: One lint configuration at the repository root
- **Status:** Accepted.
- **Context:** PHPCS lived in the plugin and skipped `scripts/` and the theme. JavaScript was linted by `wp-scripts`, and styles were not linted.
- **Decision:** `phpcs.xml`, `.eslintrc` and `stylelint.config.js` sit at the root. PHPCS and Stylelint cover `mu-plugins/` and `themes/`, ESLint the whole repository. ESLint and Stylelint use the 10up configs through 10up Toolkit. PHPCS keeps `WordPress-VIP-Go` and `PHPCompatibilityWP` on top of `10up-Default`, and its packages move to the root `composer.json`. PHPStan stays in the plugin (ADR-020). Every ignore comment carries a reason.
- **Consequences:** A checkout needs two `composer install` runs. Prettier now follows the 10up style, not the WordPress spacing style. The toolkit does not declare `terser-webpack-plugin`, so the plugin workspace does.
