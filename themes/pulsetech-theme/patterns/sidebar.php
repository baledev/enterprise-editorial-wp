<?php
/**
 * Title: Sidebar
 * Slug: pulsetech/sidebar
 * Inserter: no
 *
 * Beside the feed of the front page and of the listing templates.
 *
 * @package PulseTech_Theme
 */

$pulsetech_tags = get_tags(
	[
		'orderby' => 'count',
		'order'   => 'DESC',
		'number'  => 8,
	]
);
?>
<!-- wp:group {"tagName":"aside","className":"pulsetech-sidebar"} -->
<aside class="wp-block-group pulsetech-sidebar"><!-- wp:pulsetech/ad-slot {"slot":"sidebar"} /-->

<!-- wp:template-part {"slug":"newsletter"} /-->

<?php if ( is_array( $pulsetech_tags ) && $pulsetech_tags ) : ?>
<!-- wp:html -->
<div class="pulsetech-section">
	<h2 class="pulsetech-section__title"><?php esc_html_e( 'Popular tags', 'pulsetech-theme' ); ?></h2>
	<ul class="pulsetech-chips">
		<?php foreach ( $pulsetech_tags as $pulsetech_tag ) : ?>
			<?php
			$pulsetech_url = get_term_link( $pulsetech_tag );

			if ( is_string( $pulsetech_url ) ) :
				?>
				<li><a href="<?php echo esc_url( $pulsetech_url ); ?>"><?php echo esc_html( $pulsetech_tag->name ); ?></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</div>
<!-- /wp:html -->
<?php endif; ?>

<!-- wp:pulsetech/ad-slot {"slot":"sidebar-tall"} /--></aside>
<!-- /wp:group -->
