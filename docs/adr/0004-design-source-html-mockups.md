# 0004: The design source is the specification and HTML mockups, not Figma

- **Status:** Accepted (2026-12-14).

## Context

[ADR 0002](0002-theme-json-over-tailwind.md) expected a production design in Figma whose variables would be imported into `theme.json`. The design that arrived is a written specification, a task list and two HTML mockups.

## Decision

[`docs/design/`](../design/) is the design source. `DESIGN.md` wins over the mockups. No Figma file is planned. The rest of ADR 0002 holds: implemented design values live in `themes/pulsetech-theme/theme.json` only, moved there by hand task by task.

## Consequences

- The design is versioned with the code and reviewed in pull requests.
- Nothing detects a difference between `DESIGN.md`, the mockups and `theme.json`. It has to be checked in review.
- The mockups are large files, mostly embedded fonts, and each changed copy stays in the git history.
- The mockups are references only. Their markup and CSS do not follow WordPress blocks or the repository lint rules.
