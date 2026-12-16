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

// An author archive introduces its author; elsewhere the block follows an article.
$is_archive = is_author();

if ( $is_archive ) {
	$author_id = get_queried_object_id();
} else {
	$current_post = get_post( absint( $block->context['postId'] ?? 0 ) );

	if ( ! $current_post instanceof WP_Post ) {
		return;
	}

	$author_id = (int) $current_post->post_author;
}

$bio = trim( (string) get_the_author_meta( 'description', $author_id ) );

// An author without a description gets no box under an article. The archive
// keeps it, because the name is the title of that page.
if ( '' === $bio && ! $is_archive ) {
	return;
}

$name = (string) get_the_author_meta( 'display_name', $author_id );
// Decorative: the name follows. False when avatars are turned off.
$avatar   = get_avatar( $author_id, 44, '', '', [ 'class' => 'pt-author-bio__avatar' ] );
$name_tag = $is_archive ? 'h1' : 'h2';
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<?php echo wp_kses_post( (string) $avatar ); ?>
	<div class="pt-author-bio__text">
		<<?php echo tag_escape( $name_tag ); ?> class="pt-author-bio__name"><?php echo esc_html( $name ); ?></<?php echo tag_escape( $name_tag ); ?>>
		<?php if ( '' !== $bio ) : ?>
			<div class="pt-author-bio__description"><?php echo wp_kses_post( wpautop( $bio ) ); ?></div>
		<?php endif; ?>
		<?php if ( ! $is_archive ) : ?>
			<a class="pt-author-bio__link" href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>">
				<?php
				/* translators: %s: author name. */
				echo esc_html( sprintf( __( 'All articles by %s', 'pulsetech-core' ), $name ) );
				?>
			</a>
		<?php endif; ?>
	</div>
</div>
