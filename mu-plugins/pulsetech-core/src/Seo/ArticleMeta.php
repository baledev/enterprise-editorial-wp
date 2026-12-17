<?php
/**
 * NewsArticle structured data and social meta tags.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Seo;

use PulseTech\Core\Content\GuestAuthors;
use PulseTech\Core\Content\Sponsored;
use TenupFramework\Module;
use TenupFramework\ModuleInterface;
use WP_Post;
use WP_Term;

/**
 * Prints Open Graph tags, Twitter Card tags and NewsArticle JSON-LD in the head.
 */
final class ArticleMeta implements ModuleInterface {
	use Module;

	/**
	 * Constants defined by SEO plugins that print the same tags.
	 */
	private const SEO_PLUGIN_CONSTANTS = [
		'WPSEO_VERSION',
		'RANK_MATH_VERSION',
		'AIOSEO_VERSION',
		'SEOPRESS_VERSION',
		'THE_SEO_FRAMEWORK_VERSION',
	];

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Hooks the head output.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_head', [ $this, 'render' ], 5 );
	}

	/**
	 * Prints the tags for the current view.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( is_404() || is_search() || is_feed() || is_preview() || $this->seo_plugin_active() ) {
			return;
		}

		$post = is_singular( 'post' ) ? get_queried_object() : null;
		$post = $post instanceof WP_Post ? $post : null;

		if ( null !== $post ) {
			$tags = $this->article_tags( $post );
		} elseif ( is_singular() || is_front_page() || is_home() || is_archive() ) {
			$tags = $this->website_tags();
		} else {
			return;
		}

		foreach ( $tags as $property => $content ) {
			if ( '' === $content ) {
				continue;
			}

			$attribute = str_starts_with( $property, 'twitter:' ) ? 'name' : 'property';

			printf(
				'<meta %1$s="%2$s" content="%3$s" />' . "\n",
				esc_attr( $attribute ),
				esc_attr( $property ),
				esc_attr( $content )
			);
		}

		if ( null !== $post && '' === $post->post_password ) {
			$this->print_json_ld( $post );
		}
	}

	/**
	 * Whether a known SEO plugin is active, or a filter says to stand down.
	 *
	 * Checked at render time: a must-use plugin loads before regular plugins.
	 *
	 * @return bool
	 */
	private function seo_plugin_active(): bool {
		$active = false;

		foreach ( self::SEO_PLUGIN_CONSTANTS as $constant ) {
			if ( defined( $constant ) ) {
				$active = true;
				break;
			}
		}

		/**
		 * Filters whether another plugin already prints social meta tags.
		 *
		 * @param bool $active Whether to skip the output.
		 */
		return (bool) apply_filters( 'pulsetech_core_seo_plugin_active', $active );
	}

	/**
	 * Credited authors: the guest authors when there are any, else the post author.
	 *
	 * @param WP_Post $post The article.
	 * @return array<string, string>|array<int, array<string, string>>
	 */
	private function authors( WP_Post $post ): array {
		$guests = GuestAuthors::for_post( $post->ID );

		if ( [] === $guests ) {
			return [
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', (int) $post->post_author ),
			];
		}

		return array_map(
			static fn( WP_Post $guest ): array => [
				'@type' => 'Person',
				'name'  => wp_strip_all_tags( get_the_title( $guest ) ),
				'url'   => (string) get_permalink( $guest ),
			],
			$guests
		);
	}

	/**
	 * Tags for a single article.
	 *
	 * A protected post gets no description and no image, because both could
	 * reveal its content.
	 *
	 * @param WP_Post $post The article.
	 * @return array<string, string>
	 */
	private function article_tags( WP_Post $post ): array {
		$protected = '' !== $post->post_password;
		$image     = $protected ? '' : $this->image_url( $post );
		$topic     = $this->first_topic( $post );

		$tags = [
			'og:type'      => 'article',
			'og:title'     => get_the_title( $post ),
			'og:url'       => (string) get_permalink( $post ),
			'og:site_name' => get_bloginfo( 'name' ),
			'og:locale'    => str_replace( '-', '_', get_bloginfo( 'language' ) ),
		];

		if ( ! $protected ) {
			$tags['og:description']         = $this->plain_text( get_the_excerpt( $post ) );
			$tags['og:image']               = $image;
			$tags['article:published_time'] = (string) get_post_time( 'c', true, $post );
			$tags['article:modified_time']  = (string) get_post_modified_time( 'c', true, $post );
			$tags['article:section']        = $topic instanceof WP_Term ? $topic->name : '';
		}

		return $tags + $this->twitter_tags( $tags );
	}

	/**
	 * Tags for the front page, the posts page, archives and pages.
	 *
	 * @return array<string, string>
	 */
	private function website_tags(): array {
		$object      = get_queried_object();
		$title       = get_bloginfo( 'name' );
		$description = get_bloginfo( 'description' );
		$url         = home_url( '/' );
		$image       = $this->logo_url();

		if ( $object instanceof WP_Term ) {
			$title       = $object->name . ' – ' . $title;
			$description = '' !== $object->description ? $this->plain_text( $object->description ) : $description;
			$link        = get_term_link( $object );
			$url         = is_string( $link ) ? $link : $url;
		} elseif ( $object instanceof WP_Post && '' === $object->post_password ) {
			$title       = get_the_title( $object );
			$description = '' !== $object->post_excerpt ? $this->plain_text( $object->post_excerpt ) : $description;
			$url         = (string) get_permalink( $object );
			$image       = $this->image_url( $object );
		} elseif ( $object instanceof WP_Post ) {
			$title = get_the_title( $object );
			$url   = (string) get_permalink( $object );
		}

		$tags = [
			'og:type'        => 'website',
			'og:title'       => $title,
			'og:description' => $description,
			'og:url'         => $url,
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:image'       => $image,
		];

		return $tags + $this->twitter_tags( $tags );
	}

	/**
	 * Twitter Card tags derived from the Open Graph values.
	 *
	 * @param array<string, string> $tags Open Graph tags.
	 * @return array<string, string>
	 */
	private function twitter_tags( array $tags ): array {
		$image = $tags['og:image'] ?? '';

		return [
			'twitter:card'        => '' === $image ? 'summary' : 'summary_large_image',
			'twitter:title'       => $tags['og:title'] ?? '',
			'twitter:description' => $tags['og:description'] ?? '',
			'twitter:image'       => $image,
		];
	}

	/**
	 * Prints the NewsArticle JSON-LD block.
	 *
	 * @param WP_Post $post The article.
	 * @return void
	 */
	private function print_json_ld( WP_Post $post ): void {
		$permalink = (string) get_permalink( $post );
		$image     = $this->image_url( $post );
		$topic     = $this->first_topic( $post );
		$logo      = $this->logo_url();

		$publisher = [
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		];

		if ( '' !== $logo ) {
			$publisher['logo'] = [
				'@type' => 'ImageObject',
				'url'   => $logo,
			];
		}

		$data = [
			'@context'         => 'https://schema.org',
			'@type'            => 'NewsArticle',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'mainEntityOfPage' => [
				'@type' => 'WebPage',
				'@id'   => $permalink,
			],
			'datePublished'    => (string) get_post_time( 'c', true, $post ),
			'dateModified'     => (string) get_post_modified_time( 'c', true, $post ),
			'author'           => $this->authors( $post ),
			'publisher'        => $publisher,
		];

		if ( '' !== $image ) {
			$data['image'] = [ $image ];
		}

		if ( $topic instanceof WP_Term ) {
			$data['articleSection'] = $topic->name;
		}

		// Paid content is marked for crawlers too (schema.org genre is free text).
		if ( Sponsored::is_sponsored( $post->ID ) ) {
			$data['genre'] = Sponsored::SLUG;
		}

		/**
		 * Filters the NewsArticle structured data before it is printed.
		 *
		 * @param array<string, mixed> $data The structured data.
		 * @param WP_Post              $post The article.
		 */
		$data = apply_filters( 'pulsetech_core_news_article_data', $data, $post );

		$json = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );

		if ( false === $json ) {
			return;
		}

		// The JSON is encoded with JSON_HEX_TAG and JSON_HEX_AMP, so it cannot close the script element.
		printf( '<script type="application/ld+json">%s</script>' . "\n", $json ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * The first topic of an article.
	 *
	 * @param WP_Post $post The article.
	 * @return WP_Term|null
	 */
	private function first_topic( WP_Post $post ): ?WP_Term {
		$terms = get_the_terms( $post, 'topic' );

		if ( ! is_array( $terms ) || [] === $terms ) {
			return null;
		}

		return reset( $terms );
	}

	/**
	 * Featured image URL, falling back to the site logo.
	 *
	 * @param WP_Post $post The post.
	 * @return string
	 */
	private function image_url( WP_Post $post ): string {
		if ( '' !== $post->post_password ) {
			return '';
		}

		$url = get_the_post_thumbnail_url( $post, 'large' );

		return is_string( $url ) && '' !== $url ? $url : $this->logo_url();
	}

	/**
	 * Custom logo URL, falling back to the site icon.
	 *
	 * @return string
	 */
	private function logo_url(): string {
		$theme_mod = get_theme_mod( 'custom_logo' );
		$logo_id   = is_numeric( $theme_mod ) ? (int) $theme_mod : 0;
		$url       = $logo_id > 0 ? wp_get_attachment_image_url( $logo_id, 'full' ) : false;

		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}

		return get_site_icon_url( 512 );
	}

	/**
	 * Strips markup and collapses whitespace.
	 *
	 * @param string $text Text that may contain markup.
	 * @return string
	 */
	private function plain_text( string $text ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );
	}
}
