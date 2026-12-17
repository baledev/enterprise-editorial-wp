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
 * @return array<int, array{id: int, slug: string, name: string, url: string}>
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
				'id'   => $by_slug[ $slug ]->term_id,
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

/**
 * Initials of a name for the avatar placeholder: the first letter of the first
 * and of the last word.
 *
 * @param string $name Display name.
 * @return string Up to two upper-case letters, or an empty string.
 */
function get_initials( string $name ): string {
	$words = preg_split( '/\s+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY );

	if ( ! is_array( $words ) || [] === $words ) {
		return '';
	}

	$letters = mb_substr( $words[0], 0, 1 );

	if ( count( $words ) > 1 ) {
		$letters .= mb_substr( $words[ count( $words ) - 1 ], 0, 1 );
	}

	return mb_strtoupper( $letters );
}

/**
 * Share channels of an article: plain intent URLs, with no script or SDK.
 *
 * The URL and the title are percent-encoded, so that `mailto:` and the
 * query strings stay valid. No tracking parameters are added. `icon` is the
 * path of a 24 x 24 SVG; `stroke` tells whether it is drawn as an outline.
 *
 * @param string $url   Permalink of the article.
 * @param string $title Plain-text title of the article.
 * @return array<int, array{id: string, name: string, label: string, url: string, external: bool, icon: string, stroke: bool}>
 */
function get_share_links( string $url, string $title ): array {
	$u = rawurlencode( $url );
	$t = rawurlencode( $title );

	$channels = [
		'x'        => [
			'X',
			"https://x.com/intent/post?text={$t}&url={$u}",
			'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
		],
		'facebook' => [
			'Facebook',
			"https://www.facebook.com/sharer/sharer.php?u={$u}",
			'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z',
		],
		'linkedin' => [
			'LinkedIn',
			"https://www.linkedin.com/sharing/share-offsite/?url={$u}",
			'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 0 1-2.063-2.065 2.064 2.064 0 1 1 2.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z',
		],
		'whatsapp' => [
			'WhatsApp',
			'https://wa.me/?text=' . rawurlencode( "{$title} {$url}" ),
			'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z',
		],
		'telegram' => [
			'Telegram',
			"https://t.me/share/url?url={$u}&text={$t}",
			'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z',
		],
		'email'    => [
			__( 'Email', 'pulsetech-theme' ),
			"mailto:?subject={$t}&body={$u}",
			'M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM3 7l9 6 9-6',
		],
	];

	$links = [];

	foreach ( $channels as $id => [ $name, $href, $icon ] ) {
		if ( 'email' === $id ) {
			$label = __( 'Share by email', 'pulsetech-theme' );
		} else {
			/* translators: %s: name of a sharing channel, for example Facebook. */
			$label = sprintf( __( 'Share on %s (opens in a new tab)', 'pulsetech-theme' ), $name );
		}

		$links[] = [
			'id'       => $id,
			'name'     => $name,
			'label'    => $label,
			'url'      => $href,
			'external' => 'email' !== $id,
			'icon'     => $icon,
			'stroke'   => 'email' === $id,
		];
	}

	return $links;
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
		load_theme_textdomain( 'pulsetech-theme', get_theme_file_path( 'languages' ) );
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

		if ( is_singular( 'post' ) ) {
			wp_enqueue_script(
				'pulsetech-theme-article',
				get_theme_file_uri( 'dist/js/article.js' ),
				[],
				wp_get_theme()->get( 'Version' ),
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
		}
	}
);

// Only pages with a code block load the Copy button script. It reads its labels
// from the block, so that it needs no translation library in the browser. A long
// line scrolls the block, so the keyboard has to reach it.
add_filter(
	'render_block_core/code',
	static function ( string $content ): string {
		wp_enqueue_script(
			'pulsetech-theme-code-copy',
			get_theme_file_uri( 'dist/js/code-copy.js' ),
			[],
			wp_get_theme()->get( 'Version' ),
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);

		$tags = new \WP_HTML_Tag_Processor( $content );

		if ( $tags->next_tag( 'pre' ) ) {
			$tags->set_attribute( 'tabindex', '0' );
			$tags->set_attribute( 'data-copy', __( 'Copy', 'pulsetech-theme' ) );
			$tags->set_attribute( 'data-copied', __( 'Copied', 'pulsetech-theme' ) );
			$tags->set_attribute( 'data-failed', __( 'Copy blocked', 'pulsetech-theme' ) );
		}

		return $tags->get_updated_html();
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

// The breadcrumb of an article goes through its topic, not through a category.
add_filter(
	'block_core_breadcrumbs_post_type_settings',
	static function ( array $settings, string $post_type ): array {
		if ( 'post' === $post_type ) {
			$settings['taxonomy'] = 'topic';
		}

		return $settings;
	},
	10,
	2
);

// The kicker takes the colour of the first topic of the article.
add_filter(
	'render_block_core/post-terms',
	static function ( string $content, array $block, \WP_Block $instance ): string {
		if ( ! str_contains( $block['attrs']['className'] ?? '', 'pulsetech-kicker' ) ) {
			return $content;
		}

		$terms = get_the_terms( (int) ( $instance->context['postId'] ?? 0 ), 'topic' );
		$tags  = new \WP_HTML_Tag_Processor( $content );

		if ( is_array( $terms ) && $tags->next_tag() ) {
			$tags->add_class( 'pulsetech-kicker--' . $terms[0]->slug );
		}

		return $tags->get_updated_html();
	},
	10,
	3
);

// Core shows both dates alike, so the second one gets a label.
add_filter(
	'render_block_core/post-date',
	static function ( string $content, array $block ): string {
		if ( ! str_contains( $block['attrs']['className'] ?? '', 'pulsetech-article__updated' ) ) {
			return $content;
		}

		return (string) preg_replace(
			'/<time\b/',
			'<span>' . esc_html__( 'Updated', 'pulsetech-theme' ) . '</span> <time',
			$content,
			1
		);
	},
	10,
	2
);

// The featured image block of core has no caption.
add_filter(
	'render_block_core/post-featured-image',
	static function ( string $content, array $block, \WP_Block $instance ): string {
		if ( ! str_contains( $block['attrs']['className'] ?? '', 'pulsetech-article__media' ) ) {
			return $content;
		}

		$caption  = get_the_post_thumbnail_caption( (int) ( $instance->context['postId'] ?? 0 ) );
		$position = strrpos( $content, '</figure>' );

		if ( ! $caption || false === $position ) {
			return $content;
		}

		$figcaption = '<figcaption class="wp-element-caption">' . wp_kses_post( $caption ) . '</figcaption>';

		return substr_replace( $content, $figcaption, $position, 0 );
	},
	10,
	3
);

// An article that places Related Posts in its content does not get it twice.
add_filter(
	'pre_render_block',
	static function ( ?string $pre_render, array $block ): ?string {
		if ( 'pulsetech/related-posts' !== $block['blockName'] || ! str_contains( $block['attrs']['className'] ?? '', 'pulsetech-article__related' ) ) {
			return $pre_render;
		}

		return has_block( 'pulsetech/related-posts', get_queried_object_id() ) ? '' : $pre_render;
	},
	10,
	2
);
