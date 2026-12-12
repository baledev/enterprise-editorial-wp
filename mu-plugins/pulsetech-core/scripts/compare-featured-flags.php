<?php
/**
 * Compares a "featured" flag stored as post meta with one stored as a term.
 *
 * Prints the SQL that WP_Query builds for both, with EXPLAIN, ANALYZE and the
 * median run time. Needs the data from seed-topics.php. The taxonomy, its term
 * and the extra meta rows exist only while the script runs.
 *
 * Usage:
 * npm run wp -- eval-file wp-content/mu-plugins/pulsetech-core/scripts/compare-featured-flags.php
 *
 * @package PulseTech_Core
 */

// A one-off CLI script: it runs SQL built by WP_Query itself, against the database directly.
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, WordPress.DB.SlowDBQuery

defined( 'WP_CLI' ) || exit;

( static function (): void {
	global $wpdb;

	$taxonomy = 'pt_flag_compare';

	$featured_ids = array_map(
		'intval',
		$wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_pt_featured' AND meta_value = '1'" )
	);

	if ( ! $featured_ids ) {
		WP_CLI::error( 'No featured posts. Run seed-topics.php first.' );
	}

	register_taxonomy( $taxonomy, 'post', [ 'public' => false ] );

	$term = wp_insert_term( 'featured', $taxonomy );

	if ( is_wp_error( $term ) ) {
		WP_CLI::error( $term );
	}

	wp_defer_term_counting( true );

	foreach ( $featured_ids as $post_id ) {
		wp_set_object_terms( $post_id, $term['term_id'], $taxonomy );
	}

	wp_defer_term_counting( false );

	$flags = [
		'meta'     => [
			'meta_query' => [
				[
					'key'   => '_pt_featured',
					'value' => '1',
				],
			],
		],
		'taxonomy' => [
			'tax_query' => [
				[
					'taxonomy' => $taxonomy,
					'terms'    => $term['term_id'],
				],
			],
		],
	];

	// The first page of a block, and a paginated archive that also needs a total.
	$lists = [
		'latest 12'               => [ 'no_found_rows' => true ],
		'latest 12 + total count' => [ 'no_found_rows' => false ],
	];

	$compare = static function ( string $scenario ) use ( $wpdb, $flags, $lists ): void {
		$wpdb->query( "ANALYZE TABLE {$wpdb->posts}, {$wpdb->postmeta}, {$wpdb->term_relationships}" );

		foreach ( $lists as $list => $list_args ) {
			foreach ( $flags as $flag => $flag_args ) {
				$query = new WP_Query(
					[
						'post_type'           => 'post',
						'post_status'         => 'publish',
						'posts_per_page'      => 12,
						'ignore_sticky_posts' => true,
						'fields'              => 'ids',
						'cache_results'       => false,
					] + $list_args + $flag_args
				);

				$sql   = trim( preg_replace( '/\s+/', ' ', $query->request ) );
				$times = [];

				for ( $run = 0; $run < 30; $run++ ) {
					$start = microtime( true );
					$wpdb->get_col( $sql );
					$times[] = ( microtime( true ) - $start ) * 1000;
				}

				sort( $times );

				WP_CLI::log( sprintf( "\n=== %s | %s | %s: median %.2f ms ===\n%s", $scenario, $list, $flag, $times[15], $sql ) );

				foreach ( [ 'EXPLAIN', 'ANALYZE' ] as $statement ) {
					$rows = $wpdb->get_results( "$statement $sql", ARRAY_A );

					WP_CLI::log( "\n$statement" );
					WP_CLI\Utils\format_items( 'table', $rows, array_keys( $rows[0] ) );
				}
			}
		}
	};

	$compare( 'meta row on featured posts only' );

	// A checkbox that is saved on every post also stores a row for "no".
	$wpdb->query(
		"INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value)
		SELECT ID, '_pt_featured', '0' FROM {$wpdb->posts}
		WHERE post_type = 'post' AND post_status = 'publish'
		AND ID NOT IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_pt_featured')"
	);
	$added = $wpdb->rows_affected;

	$compare( 'meta row on every post' );

	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_pt_featured' AND meta_value = '0'" );
	wp_delete_term( $term['term_id'], $taxonomy );

	WP_CLI::log( sprintf( "\nFeatured posts: %d. Temporary \"0\" rows added and removed: %d.", count( $featured_ids ), $added ) );
} )();
