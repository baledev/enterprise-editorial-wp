# 0002: theme.json and plain CSS, no Tailwind

- **Status:** Accepted (2026-12-13).

## Context

The design values must reach the front end, the block editor and the custom blocks. A production design in Figma will come later, and its variables must be importable in one place. A utility-class framework would add a second token source next to `theme.json`.

## Decision

`themes/pulsetech-theme/theme.json` is the only place design values live: colours, font sizes, spacing and the custom values under `settings.custom`. CSS, PHP and JavaScript read them through `--wp--preset--*` and `--wp--custom--*` variables. Styling is `theme.json` first, plain CSS for what it cannot express. There is no Tailwind or other utility-class pipeline. Importing the Figma variables will mean editing `theme.json`.

## Consequences

- Editors can only pick tokens, because custom values are disabled in the same file.
- Changing a token changes the front end and the editor together.
- There are no utility classes: layout and hover styles are written by hand in CSS, and the variable names are long.
- `theme.json` cannot express media queries, so responsive rules that need them live in CSS, where breakpoint values are not tokens.
- The Figma import is not automatic. Variables have to be mapped to preset slugs, and renaming a slug breaks the styles and saved content that use it.
- Block styles have no literal fallbacks, so under another theme they lose spacing, borders and card grids.
