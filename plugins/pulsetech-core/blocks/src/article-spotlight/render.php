<?php
/**
 * Article Spotlight markup.
 *
 * @package PulseTech_Core
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

$spotlight = get_post( absint( $attributes['postId'] ) );

// get_post( 0 ) falls back to the current post, so the ID is compared as well.
if (
	! $spotlight
	|| absint( $attributes['postId'] ) !== $spotlight->ID
	|| 'post' !== $spotlight->post_type
	|| 'publish' !== $spotlight->post_status
	|| '' !== $spotlight->post_password
) {
	return;
}

$layout  = in_array( $attributes['layout'], [ 'card', 'wide' ], true ) ? $attributes['layout'] : 'card';
$excerpt = $attributes['showExcerpt'] ? get_the_excerpt( $spotlight ) : '';
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<article class="<?php echo esc_attr( 'pt-spotlight pt-spotlight--' . $layout ); ?>">
		<?php if ( has_post_thumbnail( $spotlight ) ) : ?>
			<div class="pt-spotlight__media">
				<?php echo wp_get_attachment_image( get_post_thumbnail_id( $spotlight ), 'large' ); ?>
			</div>
		<?php endif; ?>
		<div class="pt-spotlight__body">
			<h2 class="pt-spotlight__title">
				<a href="<?php echo esc_url( get_permalink( $spotlight ) ); ?>">
					<?php echo esc_html( wp_strip_all_tags( get_the_title( $spotlight ) ) ); ?>
				</a>
			</h2>
			<?php if ( '' !== $excerpt ) : ?>
				<p class="pt-spotlight__excerpt"><?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?></p>
			<?php endif; ?>
		</div>
	</article>
</div>
