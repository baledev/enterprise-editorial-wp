<?php
/**
 * Title: Copy link button
 * Slug: pulsetech/copy-link
 * Inserter: no
 *
 * The button stays hidden until the article script can operate it.
 *
 * @package PulseTech_Theme
 */

?>
<!-- wp:html -->
<button type="button" class="pulsetech-copy-link" data-copied="<?php esc_attr_e( 'Copied', 'pulsetech-theme' ); ?>" data-failed="<?php esc_attr_e( 'Copy blocked', 'pulsetech-theme' ); ?>" aria-live="polite" hidden><?php esc_html_e( 'Copy link', 'pulsetech-theme' ); ?></button>
<!-- /wp:html -->
