<?php
/**
 * Title: Share links
 * Slug: pulsetech/share-links
 * Inserter: no
 *
 * Plain links work without JavaScript. The Web Share and Copy buttons stay
 * hidden until the article script can operate them.
 *
 * @package PulseTech_Theme
 */

use function PulseTech\Theme\get_share_links;

$pulsetech_post_id   = get_the_ID();
$pulsetech_permalink = (string) get_permalink( $pulsetech_post_id );
$pulsetech_shortlink = wp_get_shortlink( $pulsetech_post_id );
$pulsetech_title     = wp_strip_all_tags( html_entity_decode( get_the_title( $pulsetech_post_id ), ENT_QUOTES, 'UTF-8' ) );

?>
<!-- wp:html -->
<div class="pulsetech-share" role="group" aria-label="<?php esc_attr_e( 'Share this article', 'pulsetech-theme' ); ?>">
	<?php foreach ( get_share_links( $pulsetech_permalink, $pulsetech_title ) as $pulsetech_link ) : ?>
		<a class="pulsetech-share__link" href="<?php echo esc_url( $pulsetech_link['url'] ); ?>"<?php echo $pulsetech_link['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> aria-label="<?php echo esc_attr( $pulsetech_link['label'] ); ?>"><?php echo esc_html( $pulsetech_link['name'] ); ?></a>
	<?php endforeach; ?>
	<button type="button" class="pulsetech-share__button pulsetech-share__native" data-title="<?php echo esc_attr( $pulsetech_title ); ?>" data-url="<?php echo esc_url( $pulsetech_permalink ); ?>" hidden><?php esc_html_e( 'Share', 'pulsetech-theme' ); ?></button>
	<button type="button" class="pulsetech-share__button pulsetech-copy-link" data-url="<?php echo esc_url( $pulsetech_shortlink ? $pulsetech_shortlink : $pulsetech_permalink ); ?>" data-copied="<?php esc_attr_e( 'Copied', 'pulsetech-theme' ); ?>" data-failed="<?php esc_attr_e( 'Copy blocked', 'pulsetech-theme' ); ?>" aria-live="polite" hidden><?php esc_html_e( 'Copy link', 'pulsetech-theme' ); ?></button>
</div>
<!-- /wp:html -->
