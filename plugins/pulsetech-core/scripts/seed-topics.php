<?php
/**
 * Seeds the data used by the performance baseline.
 *
 * Creates the topic terms, spreads them across published posts, marks every
 * fifth post as featured and publishes a page with the Topic Collection block.
 * Safe to run more than once: posts that already have a topic keep it.
 *
 * Usage:
 * npm run wp -- eval-file wp-content/plugins/pulsetech-core/scripts/seed-topics.php
 *
 * @package PulseTech_Core
 */

defined( 'WP_CLI' ) || exit;

( static function (): void {
	$topics = [
		'ai'       => 'AI',
		'cloud'    => 'Cloud',
		'security' => 'Security',
		'data'     => 'Data',
		'devops'   => 'DevOps',
	];

	if ( ! taxonomy_exists( 'topic' ) ) {
		WP_CLI::error( 'The "topic" taxonomy is not registered. Activate pulsetech-core first.' );
	}

	$term_ids = [];

	foreach ( $topics as $slug => $name ) {
		$term = get_term_by( 'slug', $slug, 'topic' );

		if ( ! $term ) {
			$created = wp_insert_term( $name, 'topic', [ 'slug' => $slug ] );

			if ( is_wp_error( $created ) ) {
				WP_CLI::error( $created );
			}

			$term_ids[] = (int) $created['term_id'];
			continue;
		}

		$term_ids[] = $term->term_id;
	}

	$post_ids = get_posts(
		[
			'post_type'      => 'post',
			'post_status'    => 'publish',
			// phpcs:ignore WordPress.WP.PostsPerPageNoUnlimited.posts_per_page_posts_per_page -- A one-off CLI script that needs every ID.
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
		]
	);

	// Count each term once at the end instead of after every assignment.
	wp_defer_term_counting( true );

	$assigned = 0;
	$featured = 0;

	foreach ( $post_ids as $index => $post_id ) {
		if ( ! has_term( '', 'topic', $post_id ) ) {
			$result = wp_set_object_terms( $post_id, $term_ids[ $index % count( $term_ids ) ], 'topic' );

			if ( is_wp_error( $result ) ) {
				WP_CLI::error( $result );
			}

			++$assigned;
		}

		if ( 4 === $index % 5 ) {
			update_post_meta( $post_id, '_pt_featured', 1 );
			++$featured;
		}
	}

	wp_defer_term_counting( false );

	$slug = 'topic-collection-baseline';
	$page = get_page_by_path( $slug );

	if ( ! $page ) {
		$block = get_comment_delimited_block_content(
			'pulsetech/topic-collection',
			[
				'topicId' => $term_ids[0],
				'perPage' => 12,
			],
			''
		);

		$page_id = wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => 'Topic Collection baseline',
				'post_content' => $block,
			],
			true
		);

		if ( is_wp_error( $page_id ) ) {
			WP_CLI::error( $page_id );
		}

		$page = get_post( $page_id );
	}

	WP_CLI::log( sprintf( 'Published posts: %d', count( $post_ids ) ) );
	WP_CLI::log( sprintf( 'Posts given a topic: %d', $assigned ) );
	WP_CLI::log( sprintf( 'Featured posts: %d', $featured ) );
	WP_CLI::log( sprintf( 'Topic archive: %s', get_term_link( $term_ids[0], 'topic' ) ) );
	WP_CLI::log( sprintf( 'Topic Collection page: %s', get_permalink( $page ) ) );
	WP_CLI::success( 'Seed complete.' );
} )();
