<?php
/**
 * Anchors of the H2 headings of an article.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Content;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;

/**
 * Gives every H2 an ID, the same one the table of contents links to.
 *
 * Both are derived from the stored blocks, in document order, so they cannot
 * disagree. The stored content is not changed.
 */
final class Headings implements ModuleInterface {
	use Module;

	/**
	 * IDs that the page templates already use.
	 */
	private const RESERVED_IDS = [ 'comments', 'respond', 'reply-title', 'pulsetech-drawer', 'pulsetech-search' ];

	/**
	 * IDs not yet given out in the current content, grouped by heading text.
	 *
	 * @var array<string, string[]>
	 */
	private array $pending = [];

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Registers the filters.
	 *
	 * @return void
	 */
	public function register(): void {
		// Before do_blocks(), which runs at priority 9.
		add_filter( 'the_content', [ $this, 'prepare' ], 8 );
		add_filter( 'render_block_core/heading', [ $this, 'add_id' ], 10, 2 );
	}

	/**
	 * Lists the H2 headings of block content.
	 *
	 * An anchor set by the author is kept. A generated one gets a number when
	 * another heading already has it.
	 *
	 * @param string $content Stored post content.
	 * @return array<int, array{id: string, text: string, custom: bool}>
	 */
	public static function collect( string $content ): array {
		$headings = [];
		self::walk( parse_blocks( $content ), $headings );

		$used = array_fill_keys( [ ...self::RESERVED_IDS, ...array_column( $headings, 'id' ) ], true );

		foreach ( $headings as $index => $heading ) {
			if ( '' !== $heading['id'] ) {
				continue;
			}

			$slug = sanitize_title( $heading['text'] );

			// Percent-encoded slugs of non-Latin text do not work as fragments.
			if ( '' === $slug || str_contains( $slug, '%' ) ) {
				$slug = 'section';
			}

			$id = $slug;

			for ( $number = 2; isset( $used[ $id ] ); $number++ ) {
				$id = $slug . '-' . $number;
			}

			$used[ $id ]              = true;
			$headings[ $index ]['id'] = $id;
		}

		return $headings;
	}

	/**
	 * Queues the IDs of the content that is about to be rendered.
	 *
	 * @param string $content Post content, blocks not yet rendered.
	 * @return string The content, unchanged.
	 */
	public function prepare( string $content ): string {
		$this->pending = [];

		foreach ( self::collect( $content ) as $heading ) {
			if ( ! $heading['custom'] ) {
				$this->pending[ $heading['text'] ][] = $heading['id'];
			}
		}

		return $content;
	}

	/**
	 * Adds the queued ID to a rendered H2 that has none.
	 *
	 * @param string               $content Rendered block.
	 * @param array<string, mixed> $block   Parsed block.
	 * @return string
	 */
	public function add_id( string $content, array $block ): string {
		if ( ! self::is_h2( $block ) ) {
			return $content;
		}

		$tags = new \WP_HTML_Tag_Processor( $content );
		$text = self::text( $block );

		if ( ! $tags->next_tag( [ 'tag_name' => 'h2' ] ) || is_string( $tags->get_attribute( 'id' ) ) || empty( $this->pending[ $text ] ) ) {
			return $content;
		}

		$tags->set_attribute( 'id', (string) array_shift( $this->pending[ $text ] ) );

		return $tags->get_updated_html();
	}

	/**
	 * Appends the H2 headings of a block tree, in document order.
	 *
	 * @param array<int|string, mixed>                                  $blocks   Parsed blocks.
	 * @param array<int, array{id: string, text: string, custom: bool}> $headings Headings found so far.
	 * @return void
	 */
	private static function walk( array $blocks, array &$headings ): void {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			if ( self::is_h2( $block ) ) {
				$text = self::text( $block );
				$tags = new \WP_HTML_Tag_Processor( self::html( $block ) );
				$id   = $tags->next_tag( [ 'tag_name' => 'h2' ] ) ? $tags->get_attribute( 'id' ) : null;
				$id   = is_string( $id ) ? $id : '';

				if ( '' !== $text ) {
					$headings[] = [
						'id'     => $id,
						'text'   => $text,
						'custom' => '' !== $id,
					];
				}
			}

			$inner = $block['innerBlocks'] ?? [];

			if ( is_array( $inner ) ) {
				self::walk( $inner, $headings );
			}
		}
	}

	/**
	 * Whether a parsed block is a level 2 heading. Level 2 is the default.
	 *
	 * @param array<int|string, mixed> $block Parsed block.
	 * @return bool
	 */
	private static function is_h2( array $block ): bool {
		$attributes = $block['attrs'] ?? [];

		return 'core/heading' === ( $block['blockName'] ?? '' )
			&& is_array( $attributes )
			&& 2 === ( $attributes['level'] ?? 2 );
	}

	/**
	 * Saved markup of a parsed block.
	 *
	 * @param array<int|string, mixed> $block Parsed block.
	 * @return string
	 */
	private static function html( array $block ): string {
		return is_string( $block['innerHTML'] ?? null ) ? $block['innerHTML'] : '';
	}

	/**
	 * Plain text of a heading.
	 *
	 * @param array<int|string, mixed> $block Parsed block.
	 * @return string
	 */
	private static function text( array $block ): string {
		$text = wp_strip_all_tags( self::html( $block ) );

		return trim( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}
