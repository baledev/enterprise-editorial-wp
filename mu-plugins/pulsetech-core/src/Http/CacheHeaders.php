<?php
/**
 * HTTP cache headers for edge caches.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Http;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;

/**
 * Marks anonymous page views as cacheable by browsers and shared caches.
 */
final class CacheHeaders implements ModuleInterface {
	use Module;

	private const PUBLIC_CACHE_CONTROL = 'public, max-age=60, s-maxage=300, stale-while-revalidate=600';

	/**
	 * Prefixes of the cookies that make a response specific to one visitor.
	 */
	private const VISITOR_COOKIES = [
		'wp-postpass_',
		'comment_author_',
		'comment_author_email_',
		'comment_author_url_',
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
	 * Registers the header filter.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wp_headers', [ $this, 'filter_headers' ] );
	}

	/**
	 * Adds Cache-Control to anonymous singular, archive and front page views.
	 *
	 * Runs after the main query, so conditional tags are available.
	 *
	 * @param array<string, string|false> $headers Headers WordPress is about to send.
	 * @return array<string, string|false>
	 */
	public function filter_headers( array $headers ): array {
		if ( is_user_logged_in() || ! $this->is_page_view() ) {
			return $headers;
		}

		if ( $this->is_protected_post() || $this->has_visitor_cookie() ) {
			return array_merge( $headers, wp_get_nocache_headers() );
		}

		// Whoever set Cache-Control earlier had a reason to, so keep it.
		if ( ! isset( $headers['Cache-Control'] ) ) {
			$headers['Cache-Control'] = self::PUBLIC_CACHE_CONTROL;
		}

		return $headers;
	}

	/**
	 * Whether the request is a singular, archive, posts page or front page view.
	 *
	 * @return bool
	 */
	private function is_page_view(): bool {
		// A 404 has its no-cache headers sent already; ours would replace them.
		if ( is_404() || is_search() || is_preview() || is_customize_preview() || is_feed() ) {
			return false;
		}

		return is_singular() || is_archive() || is_front_page() || is_home();
	}

	/**
	 * Whether the viewed post has a password, whether or not it has been entered.
	 *
	 * Post_password_required() is false once a visitor unlocks the post, which is
	 * exactly the response that must not be shared.
	 *
	 * @return bool
	 */
	private function is_protected_post(): bool {
		$post = is_singular() ? get_queried_object() : null;

		return $post instanceof \WP_Post && '' !== $post->post_password;
	}

	/**
	 * Whether the visitor sent a cookie that can change the rendered page.
	 *
	 * An unlocked post shows its content in archives too, and the comment form is
	 * prefilled with the commenter's name and email address.
	 *
	 * @return bool
	 */
	private function has_visitor_cookie(): bool {
		foreach ( self::VISITOR_COOKIES as $prefix ) {
			if ( isset( $_COOKIE[ $prefix . COOKIEHASH ] ) ) {
				return true;
			}
		}

		return false;
	}
}
