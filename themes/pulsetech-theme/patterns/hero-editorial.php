<?php
/**
 * Title: Editorial Hero
 * Slug: pulsetech/hero-editorial
 * Categories: pulsetech
 * Description: Full-width hero with kicker, headline, and CTA.
 *
 * @package PulseTech_Theme
 */

?>
<!-- wp:group {"align":"full","backgroundColor":"surface","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:paragraph {"textColor":"hyperlink","fontSize":"small"} -->
<p class="has-hyperlink-color has-text-color has-small-font-size"><?php esc_html_e( 'TECHNOLOGY', 'pulsetech-theme' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"fontSize":"xxl"} -->
<h1 class="wp-block-heading has-xxl-font-size"><?php esc_html_e( 'Headline goes here', 'pulsetech-theme' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Read more', 'pulsetech-theme' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
