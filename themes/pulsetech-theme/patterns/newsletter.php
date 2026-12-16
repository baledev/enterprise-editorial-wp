<?php
/**
 * Title: Newsletter
 * Slug: pulsetech/newsletter
 * Inserter: no
 *
 * A pattern, so that the text can be translated.
 *
 * @package PulseTech_Theme
 */

?>
<!-- wp:group {"className":"pulsetech-newsletter","backgroundColor":"surface"} -->
<div class="wp-block-group pulsetech-newsletter has-surface-background-color has-background"><!-- wp:heading {"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'Weekly briefing', 'pulsetech-theme' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} -->
<p class="has-muted-color has-text-color has-small-font-size"><?php esc_html_e( 'The AI and cloud stories that change how you build.', 'pulsetech-theme' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><a href="<?php echo esc_url( get_feed_link() ); ?>"><?php esc_html_e( 'Follow the RSS feed', 'pulsetech-theme' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
