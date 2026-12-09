<?php
/**
 * Presentation hooks only; business logic lives in pulsetech-core.
 *
 * @package PulseTech_Theme
 */

namespace PulseTech\Theme;

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_editor_style( 'assets/css/theme.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'pulsetech-theme',
			get_theme_file_uri( 'assets/css/theme.css' ),
			[],
			wp_get_theme()->get( 'Version' )
		);
	}
);
