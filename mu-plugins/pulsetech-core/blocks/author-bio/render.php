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

use PulseTech\Core\Content\GuestAuthors;

// An author page introduces its author; elsewhere the block follows an article.
$is_archive = is_author() || is_singular( 'guest_author' );

// Each entry: name, bio, avatar markup and the page that lists the author.
$people = [];

if ( is_author() ) {
	$author_id = get_queried_object_id();
	$people[]  = [
		'name'   => (string) get_the_author_meta( 'display_name', $author_id ),
		'bio'    => trim( (string) get_the_author_meta( 'description', $author_id ) ),
		// Decorative: the name follows. False when avatars are turned off.
		'avatar' => get_avatar( $author_id, 44, '', '', [ 'class' => 'pt-author-bio__avatar' ] ),
		'url'    => '',
		'label'  => '',
	];
} elseif ( is_singular( 'guest_author' ) ) {
	$guest = get_queried_object();

	if ( $guest instanceof WP_Post ) {
		$people[] = [
			'name'   => get_the_title( $guest ),
			'bio'    => GuestAuthors::bio( $guest ),
			'avatar' => get_the_post_thumbnail( $guest, [ 44, 44 ], [ 'class' => 'pt-author-bio__avatar' ] ),
			'url'    => '',
			'label'  => '',
		];
	}
} else {
	$current_post = get_post( absint( $block->context['postId'] ?? 0 ) );

	if ( ! $current_post instanceof WP_Post ) {
		return;
	}

	// Guest authors come first; the post author is the fallback.
	foreach ( GuestAuthors::for_post( $current_post->ID ) as $guest ) {
		$people[] = [
			'name'   => get_the_title( $guest ),
			'bio'    => GuestAuthors::bio( $guest ),
			'avatar' => get_the_post_thumbnail( $guest, [ 44, 44 ], [ 'class' => 'pt-author-bio__avatar' ] ),
			'url'    => (string) get_permalink( $guest ),
			/* translators: %s: guest author name. */
			'label'  => __( 'About %s', 'pulsetech-core' ),
		];
	}

	if ( [] === $people ) {
		$author_id = (int) $current_post->post_author;
		$people[]  = [
			'name'   => (string) get_the_author_meta( 'display_name', $author_id ),
			'bio'    => trim( (string) get_the_author_meta( 'description', $author_id ) ),
			'avatar' => get_avatar( $author_id, 44, '', '', [ 'class' => 'pt-author-bio__avatar' ] ),
			'url'    => get_author_posts_url( $author_id ),
			/* translators: %s: author name. */
			'label'  => __( 'All articles by %s', 'pulsetech-core' ),
		];
	}
}

$name_tag = $is_archive ? 'h1' : 'h2';

foreach ( $people as $person ) :
	// An author without a description gets no box under an article. The archive
	// keeps it, because the name is the title of that page.
	if ( '' === $person['bio'] && ! $is_archive ) {
		continue;
	}
	?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<?php echo wp_kses_post( (string) $person['avatar'] ); ?>
	<div class="pt-author-bio__text">
		<<?php echo tag_escape( $name_tag ); ?> class="pt-author-bio__name"><?php echo esc_html( $person['name'] ); ?></<?php echo tag_escape( $name_tag ); ?>>
		<?php if ( '' !== $person['bio'] ) : ?>
			<div class="pt-author-bio__description"><?php echo wp_kses_post( wpautop( $person['bio'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $person['url'] ) : ?>
			<a class="pt-author-bio__link" href="<?php echo esc_url( $person['url'] ); ?>">
				<?php
				echo esc_html( sprintf( $person['label'], $person['name'] ) );
				?>
			</a>
		<?php endif; ?>
	</div>
</div>
<?php endforeach; ?>
