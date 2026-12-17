# 0006: Article metadata is printed by the mu-plugin and yields to SEO plugins

- **Status:** Accepted (2026-12-17).

## Context

Articles need `NewsArticle` JSON-LD and Open Graph and Twitter Card tags to be eligible for Google News and to render link previews. The metadata describes content, so it must survive a theme switch. A site may also run a full SEO plugin that prints the same tags.

## Decision

`Seo\ArticleMeta` prints the tags in `wp_head`. It prints nothing when a known SEO plugin constant is defined (Yoast, Rank Math, All in One SEO, SEOPress, The SEO Framework) or when the `pulsetech_core_seo_plugin_active` filter returns true. The check runs at render time, because a must-use plugin loads before regular plugins. A password-protected post gets title, URL and site name only: no description, no image, no JSON-LD. The `pulsetech_core_news_article_data` filter lets a site adjust the JSON-LD.

## Consequences

- The theme stays free of metadata and the output survives a theme switch.
- The list of SEO plugins is hand-maintained; an unlisted plugin produces duplicate tags until it is added or the filter is used.
- The author is the post author. Guest authors are not linked to posts yet, so they do not appear in the JSON-LD.
- Canonical and robots output, sitemaps and a settings UI are not covered.
