<?php
/**
 * Title: Share links
 * Slug: pulsetech/share-links
 * Inserter: no
 *
 * One button opens a dialog with the channels. The declarative `command`
 * attributes make it work without JavaScript; the script only adds a fallback
 * for older browsers. Web Share and Copy stay hidden until the script can
 * operate them.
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
<div class="pulsetech-share">
	<button type="button" class="pulsetech-share__trigger" commandfor="pulsetech-share-dialog" command="show-modal">
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
		<?php esc_html_e( 'Share', 'pulsetech-theme' ); ?>
	</button>
	<dialog id="pulsetech-share-dialog" class="pulsetech-share__dialog" aria-labelledby="pulsetech-share-title">
		<div class="pulsetech-share__head">
			<h2 id="pulsetech-share-title" class="pulsetech-share__title"><?php esc_html_e( 'Share this article', 'pulsetech-theme' ); ?></h2>
			<button type="button" class="pulsetech-share__close" commandfor="pulsetech-share-dialog" command="close" aria-label="<?php esc_attr_e( 'Close', 'pulsetech-theme' ); ?>">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
			</button>
		</div>
		<ul class="pulsetech-share__list">
			<?php foreach ( get_share_links( $pulsetech_permalink, $pulsetech_title ) as $pulsetech_link ) : ?>
				<li><a class="pulsetech-share__link pulsetech-share__link--<?php echo esc_attr( $pulsetech_link['id'] ); ?>" href="<?php echo esc_url( $pulsetech_link['url'] ); ?>"<?php echo $pulsetech_link['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> aria-label="<?php echo esc_attr( $pulsetech_link['label'] ); ?>">
					<svg width="22" height="22" viewBox="0 0 24 24" <?php echo $pulsetech_link['stroke'] ? 'fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"' : 'fill="currentColor"'; ?> aria-hidden="true" focusable="false"><path d="<?php echo esc_attr( $pulsetech_link['icon'] ); ?>"/></svg>
				</a></li>
			<?php endforeach; ?>
		</ul>
		<div class="pulsetech-share__actions">
			<button type="button" class="pulsetech-share__button pulsetech-share__native" data-title="<?php echo esc_attr( $pulsetech_title ); ?>" data-url="<?php echo esc_url( $pulsetech_permalink ); ?>" hidden><?php esc_html_e( 'More options', 'pulsetech-theme' ); ?></button>
			<button type="button" class="pulsetech-share__button pulsetech-copy-link" data-url="<?php echo esc_url( $pulsetech_shortlink ? $pulsetech_shortlink : $pulsetech_permalink ); ?>" data-copied="<?php esc_attr_e( 'Copied', 'pulsetech-theme' ); ?>" data-failed="<?php esc_attr_e( 'Copy blocked', 'pulsetech-theme' ); ?>" aria-live="polite" hidden><?php esc_html_e( 'Copy link', 'pulsetech-theme' ); ?></button>
		</div>
	</dialog>
</div>
<!-- /wp:html -->
