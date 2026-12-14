<?php
/**
 * Table of Contents markup.
 *
 * @package PulseTech_Core
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

$current_post = get_post( absint( $block->context['postId'] ?? 0 ) );

// The headings of a protected article are part of what the password hides.
if ( ! $current_post instanceof WP_Post || post_password_required( $current_post ) ) {
	return;
}

$headings = \PulseTech\Core\Content\Headings::collect( $current_post->post_content );

if ( ! $headings ) {
	return;
}

$collapsible = ! empty( $attributes['collapsible'] );
$title       = __( 'In this article', 'pulsetech-core' );
$wrapper     = get_block_wrapper_attributes(
	[ 'class' => $collapsible ? 'pt-toc pt-toc--collapsible' : 'pt-toc' ]
);
?>
<div <?php echo wp_kses_data( $wrapper ); ?>>
	<?php if ( $collapsible ) : ?>
		<details class="pt-toc__details">
			<summary class="pt-toc__title"><?php echo esc_html( $title ); ?></summary>
	<?php endif; ?>
	<nav aria-label="<?php echo esc_attr( $title ); ?>">
		<?php if ( ! $collapsible ) : ?>
			<h2 class="pt-toc__title"><?php echo esc_html( $title ); ?></h2>
		<?php endif; ?>
		<ol class="pt-toc__list">
			<?php foreach ( $headings as $heading ) : ?>
				<li><a href="#<?php echo esc_attr( $heading['id'] ); ?>"><?php echo esc_html( $heading['text'] ); ?></a></li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php if ( $collapsible ) : ?>
		</details>
	<?php endif; ?>
</div>
