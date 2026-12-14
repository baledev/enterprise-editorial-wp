<?php
/**
 * Title: Site footer
 * Slug: pulsetech/footer
 * Inserter: no
 *
 * @package PulseTech_Theme
 */

$pulsetech_topics = \PulseTech\Theme\get_menu_topics();
$pulsetech_pages  = \PulseTech\Theme\get_publication_pages();
?>
<!-- wp:html -->
<div class="pulsetech-footer">
	<div class="pulsetech-footer__columns pulsetech-container">
		<div>
			<a class="pulsetech-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<svg width="28" height="20" viewBox="0 0 28 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1 11h6l3-8 6 15 3-7h8"/></svg>
				<?php bloginfo( 'name' ); ?>
			</a>
			<p><?php bloginfo( 'description' ); ?></p>
		</div>

		<?php if ( $pulsetech_topics ) : ?>
			<nav aria-labelledby="pulsetech-footer-topics">
				<h2 id="pulsetech-footer-topics"><?php esc_html_e( 'Topics', 'pulsetech-theme' ); ?></h2>
				<ul>
					<?php foreach ( $pulsetech_topics as $pulsetech_topic ) : ?>
						<li><a href="<?php echo esc_url( $pulsetech_topic['url'] ); ?>"><?php echo esc_html( $pulsetech_topic['name'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<?php if ( $pulsetech_pages ) : ?>
			<nav aria-labelledby="pulsetech-footer-publication">
				<h2 id="pulsetech-footer-publication"><?php esc_html_e( 'Publication', 'pulsetech-theme' ); ?></h2>
				<ul>
					<?php foreach ( $pulsetech_pages as $pulsetech_page ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $pulsetech_page ) ); ?>"><?php echo esc_html( get_the_title( $pulsetech_page ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<nav aria-labelledby="pulsetech-footer-follow">
			<h2 id="pulsetech-footer-follow"><?php esc_html_e( 'Follow', 'pulsetech-theme' ); ?></h2>
			<ul>
				<li><a href="<?php echo esc_url( get_feed_link() ); ?>"><?php esc_html_e( 'RSS feed', 'pulsetech-theme' ); ?></a></li>
			</ul>
		</nav>
	</div>

	<p class="pulsetech-container">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
</div>
<!-- /wp:html -->
