<?php
/**
 * Code sample of an article.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Content;

/**
 * Reads the first code block of stored content, for listings that preview it.
 */
final class CodeSample {
	/**
	 * Lines kept, so that a long listing does not stretch the page.
	 */
	private const MAX_LINES = 8;

	/**
	 * Plain text of the first code block.
	 *
	 * @param string $content Stored post content.
	 * @return string The first lines, or an empty string without a code block.
	 */
	public static function first( string $content ): string {
		if ( ! has_block( 'core/code', $content ) ) {
			return '';
		}

		return self::find( parse_blocks( $content ) );
	}

	/**
	 * Searches a block tree in document order.
	 *
	 * @param array<int|string, mixed> $blocks Parsed blocks.
	 * @return string
	 */
	private static function find( array $blocks ): string {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			if ( 'core/code' === ( $block['blockName'] ?? '' ) && is_string( $block['innerHTML'] ?? null ) ) {
				$html  = (string) preg_replace( '/<br\s*\/?>/i', "\n", $block['innerHTML'] );
				$text  = trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), "\r\n" );
				$lines = array_slice( explode( "\n", $text ), 0, self::MAX_LINES );

				return rtrim( implode( "\n", $lines ) );
			}

			$inner = $block['innerBlocks'] ?? [];
			$found = is_array( $inner ) ? self::find( $inner ) : '';

			if ( '' !== $found ) {
				return $found;
			}
		}

		return '';
	}
}
