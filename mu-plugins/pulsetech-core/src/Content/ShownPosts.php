<?php
/**
 * Articles already listed on the page.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Content;

/**
 * Remembers, for one request, which articles the collection blocks printed.
 *
 * Blocks render in document order, so a block only knows about those above it.
 */
final class ShownPosts {
	/**
	 * Post IDs as keys.
	 *
	 * @var array<int, true>
	 */
	private static array $ids = [];

	/**
	 * Records a printed article.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function add( int $post_id ): void {
		self::$ids[ $post_id ] = true;
	}

	/**
	 * Articles printed so far.
	 *
	 * @return int[]
	 */
	public static function ids(): array {
		return array_keys( self::$ids );
	}
}
