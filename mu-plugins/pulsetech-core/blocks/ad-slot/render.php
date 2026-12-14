<?php
/**
 * Ad Slot markup.
 *
 * @package PulseTech_Core
 *
 * @var array{slot: string, code: string} $attributes Block attributes.
 * @var string                            $content    Block content.
 * @var WP_Block                          $block      Block instance.
 */

// A feed reader has no slot to fill.
if ( is_feed() ) {
	return;
}

$code = trim( $attributes['code'] );

$wrapper = get_block_wrapper_attributes(
	[
		'class'      => 'pt-ad-slot--' . $attributes['slot'],
		'aria-label' => __( 'Advertisement', 'pulsetech-core' ),
	]
);
?>
<aside <?php echo wp_kses_data( $wrapper ); ?>>
	<?php if ( '' === $code ) : ?>
		<div class="pt-ad-slot__box pt-ad-slot__box--empty"><?php esc_html_e( 'Advertisement', 'pulsetech-core' ); ?></div>
	<?php else : ?>
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ad code is markup by design; KSES filtered it on save for users without unfiltered_html (docs/adr/0005). ?>
		<div class="pt-ad-slot__box"><?php echo $code; ?></div>
	<?php endif; ?>
</aside>
