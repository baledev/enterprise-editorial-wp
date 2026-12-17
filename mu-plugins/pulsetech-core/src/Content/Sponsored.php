<?php
/**
 * Sponsored articles.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Content;

use PulseTech\Core\Taxonomies\Flag;

/**
 * Reads the "sponsored" flag, so that the label, the block and the JSON-LD agree.
 */
final class Sponsored {
	/**
	 * Slug of the flag term.
	 */
	public const SLUG = 'sponsored';

	/**
	 * Whether an article carries the sponsored flag.
	 *
	 * @param int $post_id Article ID.
	 * @return bool
	 */
	public static function is_sponsored( int $post_id ): bool {
		return $post_id > 0 && has_term( self::SLUG, Flag::NAME, $post_id );
	}

	/**
	 * Markup of the visible label.
	 *
	 * @param string $class_name CSS class of the label.
	 * @return string
	 */
	public static function label( string $class_name = 'pt-sponsored' ): string {
		return sprintf(
			'<span class="%1$s">%2$s</span>',
			esc_attr( $class_name ),
			esc_html__( 'Sponsored', 'pulsetech-core' )
		);
	}
}
