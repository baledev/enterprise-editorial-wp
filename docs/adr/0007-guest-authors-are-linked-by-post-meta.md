# 0007: Guest authors are linked to articles by post meta

- **Status:** Accepted (2026-12-17).

## Context

The `guest_author` post type was public, with an archive at `/guest-author/`, but nothing used it: no link to posts, no byline, no bio. The public URL exposed an empty section. A magazine needs guest and co-authors, and credit must survive a theme switch.

## Decision

Connect it instead of removing it. `Content\GuestAuthors` registers the post meta `pulsetech_guest_authors` on `post`: one `guest_author` ID per row, `show_in_rest` with an integer array schema, a sanitize callback that keeps only IDs of real guest authors, and an `auth_callback` that requires `edit_post`. The editor sets it in a "Guest authors" meta box.

- `post_author` stays the account that owns the post. Guest authors are credit only.
- The `core/post-author-name` byline, the `pulsetech/author-bio` block and the `NewsArticle` JSON-LD list the published guest authors first. An article without any renders as before.
- A guest author page (`single-guest_author.html`) shows the author-bio block and the entry's content.

## Consequences

- Meta rows hold bare IDs, so deleting a guest author leaves rows that are ignored when read, not cleaned up.
- The picker is a classic meta box, not a block editor panel: it needs no JavaScript build, but it is the only legacy box in the editor.
- The byline replaces the author name by rewriting the block's rendered HTML, which depends on the wrapper element core prints.
- The guest author page lists no articles by that author yet, and the picker shows the first 100 guest authors.
- The `/guest-author/` archive still uses the generic theme template.
