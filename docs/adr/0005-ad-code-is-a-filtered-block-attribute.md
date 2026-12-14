# 0005: Ad code is a block attribute, filtered by core on save

- **Status:** Accepted (2026-12-15).

## Context

The Ad Slot block prints HTML supplied by an editor, which may include a script. Only users with `unfiltered_html` may save one. The alternative, a `core/html` inner block, would mean allowing Custom HTML everywhere in the post editor.

## Decision

`pulsetech/ad-slot` keeps the code in its `code` attribute. For a user without `unfiltered_html`, WordPress runs KSES over every block attribute when content is saved, which removes scripts and event handlers. `render.php` prints the stored value without escaping it: the one exception to the rule that dynamic blocks escape all output.

## Consequences

- No capability check of our own, and `core/html` stays unavailable in posts.
- The protection is at save time only. Content written without KSES (WP-CLI without a user, an import run by an administrator, direct database writes) is printed as it is.
- When a user without `unfiltered_html` saves a post again, KSES also removes scripts that someone else had put in its slots.
- The editor cannot preview the ad.
