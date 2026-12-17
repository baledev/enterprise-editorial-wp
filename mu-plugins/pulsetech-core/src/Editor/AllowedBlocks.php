<?php
/**
 * Editor block allowlist.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Editor;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;

/**
 * Restricts which blocks can be used in articles.
 */
final class AllowedBlocks implements ModuleInterface {
	use Module;

	/**
	 * Blocks available when editing a post.
	 */
	private const POST_BLOCKS = [
		'core/paragraph',
		'core/heading',
		'core/image',
		'core/list',
		'core/list-item',
		'core/quote',
		'core/embed',
		'core/columns',
		'core/column',
		'core/group',
		'core/code',
		'core/table',
		'pulsetech/hero-editorial',
		'pulsetech/callout',
		'pulsetech/article-spotlight',
		'pulsetech/topic-collection',
		'pulsetech/related-posts',
		'pulsetech/tldr',
		'pulsetech/table-of-contents',
		'pulsetech/ad-slot',
		'pulsetech/sponsored-label',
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
	 * Registers the filter.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'allowed_block_types_all', [ $this, 'filter' ], 10, 2 );
	}

	/**
	 * Applies the allowlist to posts and leaves other editors untouched.
	 *
	 * @param bool|string[]            $allowed Allowed block types so far.
	 * @param \WP_Block_Editor_Context $context Current editor context.
	 * @return bool|string[]
	 */
	public function filter( $allowed, $context ) {
		if ( ! empty( $context->post ) && 'post' === $context->post->post_type ) {
			return self::POST_BLOCKS;
		}

		return $allowed;
	}
}
