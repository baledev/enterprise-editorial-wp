<?php
/**
 * Presentation hooks only; business logic lives in pulsetech-core.
 *
 * @package PulseTech_Theme
 */

namespace PulseTech\Theme;

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'pulsetech', [ 'label' => __( 'PulseTech', 'pulsetech-theme' ) ] );
	}
);

add_action(
	'after_setup_theme',
	static function () {
		remove_theme_support( 'core-block-patterns' );
		add_editor_style( 'dist/css/frontend.css' );
	}
);

// Patterns from wordpress.org would bypass the brand tokens too.
add_filter( 'should_load_remote_block_patterns', '__return_false' );

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'pulsetech-theme',
			get_theme_file_uri( 'dist/css/frontend.css' ),
			[],
			wp_get_theme()->get( 'Version' )
		);

		// Not an editor style: the editor canvas stays light.
		wp_enqueue_style(
			'pulsetech-theme-color-scheme',
			get_theme_file_uri( 'dist/css/color-scheme.css' ),
			[ 'pulsetech-theme' ],
			wp_get_theme()->get( 'Version' )
		);
	}
);

// Inline and early in <head>, so a stored choice applies before the first paint.
add_action(
	'wp_head',
	static function () {
		$path = get_theme_file_path( 'dist/js/color-scheme-toggle.js' );

		if ( is_readable( $path ) ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local build file.
			wp_print_inline_script_tag( file_get_contents( $path ) );
		}
	},
	1
);
