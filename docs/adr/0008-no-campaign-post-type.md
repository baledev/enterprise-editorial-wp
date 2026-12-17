# 0008: No campaign post type: the landing stays a page template

- **Status:** Accepted (2026-12-17).

## Context

`PostTypes/Campaign.php` was an empty file kept as a placeholder, and the docs listed it as a plugin class. The campaign landing page is the `page-campaign` template on a regular `page`. The issue (#120) asked to either implement a `campaign` post type (dates, sponsor name) or remove the placeholder.

## Decision

Remove the placeholder and keep the page template. No `campaign` post type is registered. An empty file next to a documented class misleads readers, and a post type nobody uses would add a public URL space, REST routes and a rewrite rule with no content behind them. Sponsored-content labelling is tracked in its own issue and can introduce structured sponsor data when it is designed.

## Consequences

- A campaign has no start date, end date or sponsor field, and cannot be queried or listed as a type. Editors build each landing as a page.
- Adding a `campaign` post type later means a new class, a rewrite flush and a content migration of existing landing pages.
- Campaign pages share the `page` capabilities and archive behaviour, so they cannot be restricted to a role separately.
