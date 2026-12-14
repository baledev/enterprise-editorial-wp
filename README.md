# enterprise-editorial-wp

A WordPress editorial stack for a tech news magazine, "PulseTech", following the [10up `wp-scaffold`](https://github.com/10up/wp-scaffold) conventions:

- [`pulsetech-core`](mu-plugins/pulsetech-core), a must-use plugin: post types, taxonomies, custom blocks, REST API, cache headers and editor rules;
- [`pulsetech-theme`](themes/pulsetech-theme), a block theme: design tokens, templates and patterns.

The local environment runs on [`@wordpress/env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/). See [architecture](docs/architecture.md) and the [roadmap](docs/roadmap.md).

## Requirements

| Tool | Version | Notes |
| --- | --- | --- |
| Node.js | 24 | The version in `.nvmrc`, also used by CI |
| npm | 10 or newer | |
| PHP | 8.4.1 or newer | Needed on the host to run Composer and the PHP checks; CI and wp-env use 8.4 |
| Composer | 2 | |
| Docker | | `wp-env` runs WordPress in containers. Podman with a `docker` command also works |

Ports 8888 and 8889 must be free.

## Quick start

```bash
git clone https://github.com/baledev/enterprise-editorial-wp.git
cd enterprise-editorial-wp

# Install
npm ci
composer install                                     # PHPCS
(cd mu-plugins/pulsetech-core && composer install)   # without it the plugin does not start

# Build blocks and theme CSS
npm run build

# Start and configure WordPress
npm run env:start
npm run wp -- theme activate pulsetech-theme
npm run wp -- option update posts_per_page 12        # archive queries inherit this setting

# Demo content: 42 fictional articles with images, authors, topics and footer pages
npm run wp -- eval-file wp-content/pulsetech-demo/import.php

# Set permalinks and flush the rewrite rules
npm run wp -- rewrite structure '/index.php/%postname%/'
npm run wp -- rewrite flush
```

Then open:

- Site: <http://localhost:8888>
- Topic archive: <http://localhost:8888/index.php/topic/ai/>
- Admin: <http://localhost:8888/wp-admin> (`admin` / `password`)

**Permalinks.** The wp-env container has no `.htaccess`, so URLs without the `/index.php/` prefix answer 404, including `/wp-json/`. `npm run env:start` can reset the permalink structure when it reconfigures WordPress; if the URLs above answer 404, run the `rewrite structure` command again.

`composer install` in the plugin is required: `vendor/` is not committed. Without it the site and wp-admin still load, but `pulsetech-core` does not start and administrators see a notice. Without `npm run build` the custom blocks are not registered and the theme has no stylesheet of its own.

### Demo content

[`demo/import.php`](demo/import.php) imports the articles in `demo/articles/` with the photos in `demo/images/` ([credits](demo/CREDITS.md)). Running it again adds nothing. All people, companies and figures in it are fictional. `.wp-env.json` maps `demo/` into the container; on another site, copy the folder there and run `wp eval-file <path>/import.php` with the plugin and theme installed. Do not import it into a production site.

With the Redis drop-in enabled, the development and tests instances share one object cache. Run `wp cache flush` before importing into one after the other, or the import reads the other instance's users and terms.

For performance measurements, seed bulk data instead (see [performance-report.md](docs/performance-report.md)). Do not run the seed script over the demo content: it gives the articles extra flags.

Stop the environment with `npm run env:stop`.

## Daily commands

| Command | What it does |
| --- | --- |
| `npm run env:start` / `env:stop` | Start or stop the environment |
| `npm run wp -- <command>` | Run WP-CLI in the container |
| `npm run build` | Build blocks and theme CSS |
| `npm start` | Watch and rebuild the blocks |
| `npm start -w themes/pulsetech-theme` | Watch and rebuild the theme CSS (second terminal) |

## Tests and checks

```bash
composer lint                                        # PHPCS: 10up-Default, WordPress-VIP-Go, PHPCompatibilityWP
(cd mu-plugins/pulsetech-core && composer static)    # PHPStan level 9
npm run lint:js                                      # ESLint (@10up/eslint-config)
npm run lint:style                                   # Stylelint (@10up/stylelint-config)
npm run test:unit                                    # Vitest; `npm test` is the same
```

`composer lint:fix` fixes what PHPCS can. CI ([`ci.yml`](.github/workflows/ci.yml)) runs these checks and `npm run build` on every pull request. There is no PHP or end-to-end test runner.

## Must-use plugin and rewrite rules

`mu-plugins/pulsetech-core-loader.php` loads the plugin on every request. It cannot be deactivated and no activation hook runs for it. Flush the rewrite rules after the first setup, after changing a post type or taxonomy, and as a deploy step:

```bash
npm run wp -- rewrite flush
```

## Redis (optional)

Without it the site works, but the object cache lives for one request only. With Redis, cached data (including `WP_Query` results, ADR-017 in [architecture](docs/architecture.md)) survives between requests. The environment must be running; the [Redis Object Cache](https://wordpress.org/plugins/redis-cache/) plugin and `WP_REDIS_HOST` (`pt-redis`) are already set in `.wp-env.json`.

```bash
# 1. Start Redis on the wp-env network.
docker rm -f pt-redis 2>/dev/null
docker run -d --name pt-redis --network "$(docker network ls --filter name=wp-env-enterprise-editorial-wp --format '{{.Name}}')" docker.io/library/redis:7

# 2. Install the object cache drop-in.
npx wp-env run wordpress sudo chmod o+w wp-content
npm run wp -- redis enable
npx wp-env run wordpress sudo chmod o-w wp-content

npm run wp -- redis status   # Status: Connected
```

- The network name follows the repository folder name. If your folder is not `enterprise-editorial-wp`, or you have several clones, find the name with `docker network ls` and use it in step 1.
- `chmod` is needed when `wp-content` belongs to `root`, so WP-CLI cannot write `object-cache.php`.
- Redis is not published to the host. Inspect it with `docker exec pt-redis redis-cli`.

**If Redis stops while the drop-in is installed, the whole site answers 500** (`Error establishing a Redis connection`), WP-CLI included. `pt-redis` does not come back after a reboot or `env:start`; repeat step 1. To go back to no Redis, remove the drop-in:

```bash
npx wp-env run wordpress sudo rm wp-content/object-cache.php
```

## Cache headers and purging

For anonymous visitors, `pulsetech-core` sends this header on singular pages, archives, the posts page and the front page:

```text
Cache-Control: public, max-age=60, s-maxage=300, stale-while-revalidate=600
```

Browsers keep a page for 60 seconds, shared caches (CDN) for 300 seconds, and a CDN may then serve a stale copy for up to 600 seconds while it fetches a new one. The header is not sent to logged-in users, previews, search results, 404 pages or feeds. Password-protected posts, and requests with a `wp-postpass_*` or `comment_author_*` cookie, get no-cache headers.

```bash
curl -I http://localhost:8888/
```

**Required CDN configuration.** The header controls what may be stored, not who receives the stored copy. The CDN must bypass the cache when a request carries a `wordpress_logged_in_*`, `wp-postpass_*` or `comment_author_*` cookie. Some CDNs do not cache HTML by default and need it enabled.

### Purge strategy (not implemented)

wp-env has no CDN. In production, content changes would appear only after the cache expires. The design:

1. Every cacheable response gets a `Surrogate-Key` (Fastly, Pantheon) or `Cache-Tag` (Cloudflare) header with:
   - `post-<ID>` for each post shown, including posts rendered by blocks;
   - `term-<ID>` for term archives and for the topics of the posts shown;
   - `front` for the front page and `listing` for every page with a list of posts.
2. When content changes, purge the affected keys:

| Change | Keys to purge |
| --- | --- |
| Published post edited | `post-<ID>` |
| Post published, unpublished, deleted or password-protected | `post-<ID>`, `term-<ID>` for each of its terms, `listing`, `front` |
| Post terms changed | `post-<ID>`, old and new `term-<ID>`, `listing` |
| Term edited | `term-<ID>` |
| Menu, template or site setting | the whole cache |

Relevant hooks: `save_post_post`, `deleted_post`, `transition_post_status`, `set_object_terms`, `deleted_term_relationships` and `edited_term`. CDNs limit header length, so a page with many posts should use the `listing` key only. WordPress VIP has its own purge API; use it there instead of these headers.

## Layout

```text
.github/                              CI, issue and PR templates
mu-plugins/pulsetech-core-loader.php  Loads the must-use plugin
mu-plugins/pulsetech-core/
  blocks/                             Block sources
  scripts/                            WP-CLI scripts (seed data)
  src/                                PHP modules (PSR-4)
themes/pulsetech-theme/               Block theme
docs/                                 Architecture, ADRs, design system, reports
loadtest.js                           k6 load test
.wp-env.json                          Local environment
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md): one issue, one branch, one pull request. `main` accepts merges only through a pull request with three green checks.
