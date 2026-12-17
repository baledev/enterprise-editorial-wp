<?php
/**
 * Sponsored Label markup.
 *
 * @package PulseTech_Core
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

use PulseTech\Core\Content\Sponsored;

if ( ! Sponsored::is_sponsored( absint( $block->context['postId'] ?? 0 ) ) ) {
	return;
}
?>
<p <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>><?php echo wp_kses_post( Sponsored::label() ); ?></p>
