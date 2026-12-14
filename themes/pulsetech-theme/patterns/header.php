<?php
/**
 * Title: Site header
 * Slug: pulsetech/header
 * Inserter: no
 *
 * The drawer and the search form are closed by CSS only when scripting is
 * enabled, so both stay reachable without JavaScript.
 *
 * @package PulseTech_Theme
 */

$pulsetech_topics = \PulseTech\Theme\get_menu_topics();
?>
<!-- wp:html -->
<div class="pulsetech-header">
	<div class="pulsetech-header__bar pulsetech-container">
		<?php if ( $pulsetech_topics ) : ?>
			<button type="button" class="pulsetech-header__button pulsetech-header__burger" aria-label="<?php esc_attr_e( 'Topics menu', 'pulsetech-theme' ); ?>" aria-expanded="false" aria-controls="pulsetech-drawer">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
			</button>
		<?php endif; ?>

		<a class="pulsetech-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<svg width="28" height="20" viewBox="0 0 28 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1 11h6l3-8 6 15 3-7h8"/></svg>
			<?php bloginfo( 'name' ); ?>
		</a>

		<?php if ( $pulsetech_topics ) : ?>
			<nav class="pulsetech-header__menu" aria-label="<?php esc_attr_e( 'Topics', 'pulsetech-theme' ); ?>">
				<?php foreach ( $pulsetech_topics as $pulsetech_topic ) : ?>
					<a class="pulsetech-topic pulsetech-topic--<?php echo esc_attr( $pulsetech_topic['slug'] ); ?>" href="<?php echo esc_url( $pulsetech_topic['url'] ); ?>"><?php echo esc_html( $pulsetech_topic['name'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<div class="pulsetech-header__actions">
			<button type="button" class="pulsetech-header__button pulsetech-header__search-toggle" aria-label="<?php esc_attr_e( 'Search', 'pulsetech-theme' ); ?>" aria-expanded="false" aria-controls="pulsetech-search">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
			</button>
			<!-- /wp:html -->
			<!-- wp:pattern {"slug":"pulsetech/color-scheme-toggle"} /-->
			<!-- wp:html -->
			<a class="wp-element-button pulsetech-header__subscribe" href="<?php echo esc_url( get_feed_link() ); ?>"><?php esc_html_e( 'Subscribe', 'pulsetech-theme' ); ?></a>
		</div>
	</div>

	<?php if ( $pulsetech_topics ) : ?>
		<nav id="pulsetech-drawer" class="pulsetech-header__drawer" aria-label="<?php esc_attr_e( 'Topics', 'pulsetech-theme' ); ?>">
			<div class="pulsetech-container">
				<?php foreach ( $pulsetech_topics as $pulsetech_topic ) : ?>
					<a class="pulsetech-topic pulsetech-topic--<?php echo esc_attr( $pulsetech_topic['slug'] ); ?>" href="<?php echo esc_url( $pulsetech_topic['url'] ); ?>"><?php echo esc_html( $pulsetech_topic['name'] ); ?></a>
				<?php endforeach; ?>
			</div>
		</nav>
	<?php endif; ?>

	<div id="pulsetech-search" class="pulsetech-header__search">
		<form class="pulsetech-container" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'Search articles', 'pulsetech-theme' ); ?>" aria-label="<?php esc_attr_e( 'Search articles', 'pulsetech-theme' ); ?>" required>
			<button type="submit" class="wp-element-button"><?php esc_html_e( 'Search', 'pulsetech-theme' ); ?></button>
		</form>
	</div>
</div>
<!-- /wp:html -->
