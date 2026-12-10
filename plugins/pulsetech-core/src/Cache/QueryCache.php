<?php
/**
 * Query result caching.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Cache;

/**
 * Caches the post IDs a query returns, and drops them all when content changes.
 *
 * Every key carries the group's version, so bumping that version orphans all
 * entries at once; they then expire through their TTL. Without a persistent
 * object cache nothing outlives the request.
 */
final class QueryCache {
	/**
	 * Object cache group of the entries and their version.
	 */
	private const GROUP = 'pulsetech_queries';

	/**
	 * Actions after which a cached list of IDs may be wrong.
	 */
	private const INVALIDATING_ACTIONS = [
		'save_post_post',
		'deleted_post',
		'transition_post_status',
		'set_object_terms',
		// wp_remove_object_terms() does not fire set_object_terms.
		'deleted_term_relationships',
		// A new parent changes which posts a hierarchical term query matches.
		'edited_term',
	];

	/**
	 * Registers the invalidation hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		foreach ( self::INVALIDATING_ACTIONS as $action ) {
			add_action( $action, [ $this, 'bump_version' ] );
		}
	}

	/**
	 * Invalidates every cached entry.
	 *
	 * @return void
	 */
	public function bump_version(): void {
		wp_cache_set_last_changed( self::GROUP );
	}

	/**
	 * Returns the cached post IDs, running the callback on a miss.
	 *
	 * The entry is shared by all visitors, so the callback's result must not
	 * depend on the current user.
	 *
	 * @param array<int|string, mixed> $key_parts Every argument that changes the result.
	 * @param callable                 $callback  Runs the query and returns post IDs.
	 * @param int                      $ttl       Lifetime in seconds.
	 * @return array<int>
	 */
	public function remember( array $key_parts, callable $callback, int $ttl = 300 ): array {
		// Read before the callback runs: a change during the query then leaves
		// the result under the old version.
		$version = wp_cache_get_last_changed( self::GROUP );
		$key     = md5( wp_json_encode( $key_parts ) ) . ':' . $version;
		$ids     = wp_cache_get( $key, self::GROUP, false, $found );

		if ( $found && is_array( $ids ) ) {
			return $ids;
		}

		$ids = array_map( 'intval', $callback() );

		wp_cache_set( $key, $ids, self::GROUP, $ttl );

		return $ids;
	}
}
