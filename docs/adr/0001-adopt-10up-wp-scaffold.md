# 0001: Adopt the 10up wp-scaffold conventions

- **Status:** Accepted (2026-12-13).

## Context

Weeks 1-5 used a regular plugin, `@wordpress/scripts`, SCSS and hand-wired bootstrapping. The project simulates work at an agency such as 10up, and [`10up/wp-scaffold`](https://github.com/10up/wp-scaffold) is that agency's published baseline. The repository was compared with scaffold commit `d36e184` in [the mapping](../reconciliation/01-mapping.md).

## Decision

Follow the scaffold layout and tooling: a must-use plugin and a block theme as npm workspaces, 10up Toolkit for builds and lint configs, `10up/wp-framework` in the plugin, plain CSS, root PHPCS, PHPStan level 9 and PHP 8.4.

Files were moved into that layout. The scaffold generator was not run in this repository, and these parts were not adopted:

- blocks in the theme ([0003](0003-blocks-live-in-the-mu-plugin.md));
- the scaffold's local environment advice: wp-env stays;
- Jest: the tests stay on Vitest;
- Husky and lint-staged;
- the framework in the theme;
- the demo post types and head cleanup classes, which would change behaviour.

## Consequences

**Must-use plugin**

- It cannot be deactivated from wp-admin, so post types and blocks cannot be switched off by accident. To disable it, a developer has to remove the loader file.
- Activation and deactivation hooks never fire. Rewrite rules are flushed by hand (`wp rewrite flush`) after a post type or taxonomy changes, and on deploy.
- A fatal error takes the whole site down. `plugin.php` therefore skips the bootstrap, with an admin notice, when `vendor/` is missing.

**10up Toolkit instead of `@wordpress/scripts`**

- Blocks and theme CSS share one build tool and one lint configuration.
- No RTL stylesheets are emitted, and CSS logical properties are rewritten to physical ones. Right-to-left layout was not tested and may regress.
- The root `package.json` needs `overrides` for `sugarss` and `webpackbar`, and the plugin declares `terser-webpack-plugin` because the toolkit does not. These need rechecking on every toolkit upgrade.
- Its test command runs Jest, so `test:unit` calls Vitest directly.
- WordPress documentation and examples assume `@wordpress/scripts`; contributors have to translate.

**Other**

- Both workspaces need a build. An unbuilt checkout has no custom blocks and no theme stylesheet.
- Deploys need `composer install --no-dev` in the plugin.
