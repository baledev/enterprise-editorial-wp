# 0003: Custom blocks live in the must-use plugin

- **Status:** Accepted (2026-12-13). Restates ADR-008 against the scaffold default.

## Context

`10up/wp-scaffold` keeps custom blocks in the theme. Here, blocks are saved inside post content. If the theme registered them, switching themes would leave existing posts with blocks the editor does not know, and the dynamic blocks would render nothing.

## Decision

Block sources stay in `mu-plugins/pulsetech-core/blocks/<name>/`. 10up Toolkit builds them to `dist/blocks/` and `Blocks\Registrar` registers each one. The scaffold's theme `Blocks.php` is not used.

## Consequences

- Content stays intact across a theme change.
- The plugin holds markup and styles, against the usual split between plugin and theme (ADR-001).
- The repository differs from the scaffold, so its block documentation and generator paths do not apply as written.
- The blocks depend on the theme's tokens for their design (see [0002](0002-theme-json-over-tailwind.md)). A new theme keeps the content but must define the same presets and `settings.custom` values to keep the look.
- A block meant for posts must also be added to `Editor\AllowedBlocks`.

## Mitigation

- A block's styles cover only its own markup; templates and page layout stay in the theme.
- Block styles read tokens only, never literal design values, so a replacement theme has one list to satisfy: [design-system.md](../design-system.md#memakai-token).
