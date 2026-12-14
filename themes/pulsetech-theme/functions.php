<?php
/**
 * Presentation hooks only; business logic lives in pulsetech-core.
 *
 * @package PulseTech_Theme
 */

namespace PulseTech\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Topics of the header and footer menus, in menu order.
 *
 * A topic without a term is left out, so that the menu has no dead link.
 *
 * @return array<int, array{slug: string, name: string, url: string}>
 */
function get_menu_topics(): array {
	$slugs = [ 'ai', 'cloud', 'devops', 'security', 'data', 'startup' ];
	$terms = get_terms(
		[
			'taxonomy'   => 'topic',
			'slug'       => $slugs,
			'hide_empty' => false,
		]
	);

	if ( is_wp_error( $terms ) ) {
		return [];
	}

	$by_slug = array_column( $terms, null, 'slug' );

	$topics = [];

	foreach ( $slugs as $slug ) {
		$url = isset( $by_slug[ $slug ] ) ? get_term_link( $by_slug[ $slug ] ) : null;

		if ( is_string( $url ) ) {
			$topics[] = [
				'slug' => $slug,
				'name' => $by_slug[ $slug ]->name,
				'url'  => $url,
			];
		}
	}

	return $topics;
}

/**
 * Publication pages of the footer menu that are published.
 *
 * @return \WP_Post[]
 */
function get_publication_pages(): array {
	$query = new \WP_Query(
		[
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_name__in'  => [ 'about', 'write-for-us', 'advertise' ],
			'orderby'        => 'post_name__in',
			'posts_per_page' => 3,
			'no_found_rows'  => true,
		]
	);

	return $query->posts;
}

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

		wp_enqueue_script(
			'pulsetech-theme-header',
			get_theme_file_uri( 'dist/js/header.js' ),
			[],
			wp_get_theme()->get( 'Version' ),
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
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
