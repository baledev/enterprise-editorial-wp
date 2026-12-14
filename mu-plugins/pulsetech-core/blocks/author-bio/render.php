<?php
/**
 * Author Bio markup.
 *
 * @package PulseTech_Core
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

$current_post = get_post( absint( $block->context['postId'] ?? 0 ) );

if ( ! $current_post instanceof WP_Post ) {
	return;
}

$author_id = (int) $current_post->post_author;
$bio       = trim( (string) get_the_author_meta( 'description', $author_id ) );

// An author without a description gets no box.
if ( '' === $bio ) {
	return;
}

$name = (string) get_the_author_meta( 'display_name', $author_id );
// Decorative: the name follows. False when avatars are turned off.
$avatar = get_avatar( $author_id, 44, '', '', [ 'class' => 'pt-author-bio__avatar' ] );
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<?php echo wp_kses_post( (string) $avatar ); ?>
	<div class="pt-author-bio__text">
		<h2 class="pt-author-bio__name"><?php echo esc_html( $name ); ?></h2>
		<div class="pt-author-bio__description"><?php echo wp_kses_post( wpautop( $bio ) ); ?></div>
		<a class="pt-author-bio__link" href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>">
			<?php
			/* translators: %s: author name. */
			echo esc_html( sprintf( __( 'All articles by %s', 'pulsetech-core' ), $name ) );
			?>
		</a>
	</div>
</div>
