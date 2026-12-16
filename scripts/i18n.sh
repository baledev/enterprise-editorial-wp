#!/bin/sh
# Rebuilds the translation files of the theme and the plugin.
#
# Run it from the repo root with `npm run i18n`, after `composer install`. It
# needs no WordPress. It updates the .pot files, merges them into the .po files and writes
# the .mo and .json files that WordPress loads.
set -eu

theme=themes/pulsetech-theme
plugin=mu-plugins/pulsetech-core

wp() {
	# --allow-root: a containerised PHP (CI, lerd) runs as root.
	vendor/bin/wp --allow-root "$@"
}

# The strings come from the block sources, but the browser loads the built
# index.js, and the name of a .json file is a hash of that path.
map=
for source in "$plugin"/blocks/*/*.js; do
	block=$(basename "$(dirname "$source")")
	map="$map${map:+,}\"blocks/$block/$(basename "$source")\":\"dist/blocks/$block/index.js\""
done

wp i18n make-pot "$theme" "$theme/languages/pulsetech-theme.pot" --domain=pulsetech-theme --exclude=dist
wp i18n make-pot "$plugin" "$plugin/languages/pulsetech-core.pot" --domain=pulsetech-core --exclude=dist

# A theme names its files by locale, a plugin by text domain and locale.
for po in "$theme"/languages/*.po; do
	[ -e "$po" ] || continue
	wp i18n update-po "$theme/languages/pulsetech-theme.pot" "$po"
done
for po in "$plugin"/languages/*.po; do
	[ -e "$po" ] || continue
	wp i18n update-po "$plugin/languages/pulsetech-core.pot" "$po"
done

wp i18n make-mo "$theme/languages"
wp i18n make-mo "$plugin/languages"

rm -f "$plugin"/languages/*.json
wp i18n make-json "$plugin/languages" "--use-map={$map}"
