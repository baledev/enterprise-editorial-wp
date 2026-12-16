<?php
/**
 * Title: No search results
 * Slug: pulsetech/no-results
 * Inserter: no
 *
 * Suggests the topics when a search finds nothing.
 *
 * @package PulseTech_Theme
 */

$pulsetech_topics = \PulseTech\Theme\get_menu_topics();
?>
<!-- wp:query {"query":{"inherit":true}} -->
<div class="wp-block-query"><!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'No articles match your search. Try other words, or browse a topic.', 'pulsetech-theme' ); ?></p>
<!-- /wp:paragraph -->

<?php if ( $pulsetech_topics ) : ?>
<!-- wp:html -->
<ul class="pulsetech-chips">
	<?php foreach ( $pulsetech_topics as $pulsetech_topic ) : ?>
		<li><a href="<?php echo esc_url( $pulsetech_topic['url'] ); ?>"><?php echo esc_html( $pulsetech_topic['name'] ); ?></a></li>
	<?php endforeach; ?>
</ul>
<!-- /wp:html -->
<?php endif; ?>
<!-- /wp:query-no-results --></div>
<!-- /wp:query -->
