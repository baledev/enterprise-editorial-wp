<?php
/**
 * Title: Author avatar
 * Slug: pulsetech/author-avatar
 * Inserter: no
 *
 * The initials sit under the picture. The picture asks for a 404 when the author
 * has no avatar, so that it stays empty and the initials show through.
 *
 * @package PulseTech_Theme
 */

use function PulseTech\Theme\get_initials;

$pulsetech_author_id = (int) get_post_field( 'post_author', get_the_ID() );
$pulsetech_name      = (string) get_the_author_meta( 'display_name', $pulsetech_author_id );
$pulsetech_avatar    = get_avatar_url(
	$pulsetech_author_id,
	[
		'size'    => 88,
		'default' => '404',
	]
);

?>
<!-- wp:html -->
<span class="pulsetech-avatar" aria-hidden="true">
	<span class="pulsetech-avatar__initials"><?php echo esc_html( get_initials( $pulsetech_name ) ); ?></span>
	<?php if ( $pulsetech_avatar ) : ?>
		<img class="pulsetech-avatar__image" src="<?php echo esc_url( $pulsetech_avatar ); ?>" alt="" width="44" height="44" loading="lazy" decoding="async">
	<?php endif; ?>
</span>
<!-- /wp:html -->
