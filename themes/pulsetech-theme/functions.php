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
 * Share links of an article: plain intent URLs, with no script or SDK.
 *
 * The URL and the title are percent-encoded, so that `mailto:` and the
 * query strings stay valid. No tracking parameters are added.
 *
 * @param string $url   Permalink of the article.
 * @param string $title Plain-text title of the article.
 * @return array<int, array{id: string, name: string, label: string, url: string, external: bool}>
 */
function get_share_links( string $url, string $title ): array {
	$u = rawurlencode( $url );
	$t = rawurlencode( $title );

	$channels = [
		'x'        => [ 'X', "https://x.com/intent/post?text={$t}&url={$u}" ],
		'facebook' => [ 'Facebook', "https://www.facebook.com/sharer/sharer.php?u={$u}" ],
		'linkedin' => [ 'LinkedIn', "https://www.linkedin.com/sharing/share-offsite/?url={$u}" ],
		'whatsapp' => [ 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( "{$title} {$url}" ) ],
		'telegram' => [ 'Telegram', "https://t.me/share/url?url={$u}&text={$t}" ],
		'email'    => [ __( 'Email', 'pulsetech-theme' ), "mailto:?subject={$t}&body={$u}" ],
	];

	$links = [];

	foreach ( $channels as $id => [ $name, $href ] ) {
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
