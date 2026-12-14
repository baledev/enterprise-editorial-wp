<?php
/**
 * REST routes for articles.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Rest;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;
use WP_Error;
use WP_Post;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Lists the articles of a topic and pins articles.
 *
 * Arguments are validated from their schema. Do not give one a custom
 * sanitize_callback: WordPress would then skip the schema checks.
 */
final class ArticlesController implements ModuleInterface {
	use Module;

	private const REST_NAMESPACE = 'pulsetech/v1';

	private const PINNED_META_KEY = '_pt_pinned';

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Registers the route hook.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	/**
	 * Registers the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/topics/(?P<id>\d+)/articles',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_topic_articles' ],
				// Public: the callback only returns what any visitor can read.
				'permission_callback' => '__return_true',
				'args'                => [
					'id'       => [
						'type' => 'integer',
					],
					'per_page' => [
						'type'    => 'integer',
						'default' => 6,
						'minimum' => 1,
						'maximum' => 12,
					],
				],
			]
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/articles/(?P<id>\d+)/pin',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'set_pinned' ],
				'permission_callback' => [ $this, 'can_pin' ],
				'args'                => [
					'id'     => [
						'type' => 'integer',
					],
					'pinned' => [
						'type'     => 'boolean',
						'required' => true,
					],
				],
			]
		);
	}

	/**
	 * Returns the newest public articles of a topic and its subtopics.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_topic_articles( WP_REST_Request $request ) {
		$topic_id = $this->url_id( $request );
		$per_page = is_numeric( $request['per_page'] ) ? (int) $request['per_page'] : 0;

		if ( ! get_term( $topic_id, 'topic' ) instanceof \WP_Term ) {
			return new WP_Error(
				'pulsetech_topic_not_found',
				__( 'Topic not found.', 'pulsetech-core' ),
				[ 'status' => 404 ]
			);
		}

		$query = new WP_Query(
			[
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'has_password'        => false,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'posts_per_page'      => $per_page,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Term tables are indexed and core caches the query result.
				'tax_query'           => [
					[
						'taxonomy' => 'topic',
						'terms'    => $topic_id,
					],
				],
			]
		);

		return new WP_REST_Response( array_map( [ $this, 'prepare_article' ], $query->posts ) );
	}

	/**
	 * Allows users who can edit the article.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function can_pin( WP_REST_Request $request ) {
		$post = get_post( $this->url_id( $request ) );

		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
			return new WP_Error(
				'pulsetech_article_not_found',
				__( 'Article not found.', 'pulsetech-core' ),
				[ 'status' => 404 ]
			);
		}

		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error(
				'pulsetech_cannot_pin',
				__( 'Sorry, you are not allowed to pin this article.', 'pulsetech-core' ),
				// 401 for anonymous requests, 403 for logged-in users.
				[ 'status' => rest_authorization_required_code() ]
			);
		}

		return true;
	}

	/**
	 * Pins or unpins an article.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function set_pinned( WP_REST_Request $request ): WP_REST_Response {
		$post_id = $this->url_id( $request );

		if ( $request['pinned'] ) {
			update_post_meta( $post_id, self::PINNED_META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, self::PINNED_META_KEY );
		}

		// Read back: the update functions also return false when nothing changed.
		return new WP_REST_Response(
			[
				'id'     => $post_id,
				'pinned' => (bool) get_post_meta( $post_id, self::PINNED_META_KEY, true ),
			]
		);
	}

	/**
	 * Returns the ID in the route.
	 *
	 * $request['id'] would let an "id" in the query string or body override it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return int
	 */
	private function url_id( WP_REST_Request $request ): int {
		return (int) $request->get_url_params()['id'];
	}

	/**
	 * Shapes one article for the list.
	 *
	 * Title and excerpt are display text with HTML entities, as in core's
	 * "rendered" fields.
	 *
	 * @param WP_Post $post Article.
	 * @return array{id: int, title: string, link: string, excerpt: string, date: string}
	 */
	private function prepare_article( WP_Post $post ): array {
		return [
			'id'      => $post->ID,
			'title'   => wp_strip_all_tags( get_the_title( $post ) ),
			'link'    => (string) get_permalink( $post ),
			'excerpt' => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'date'    => (string) mysql_to_rfc3339( $post->post_date_gmt ) . 'Z',
		];
	}
}
