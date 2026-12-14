<?php
/**
 * Title: Home page
 * Slug: pulsetech/home
 * Inserter: no
 *
 * A pattern, because the topic blocks need term IDs, which differ per site.
 * The order of the collections matters: a later one skips what an earlier one
 * lists.
 *
 * @package PulseTech_Theme
 */

$pulsetech_topics = array_column( \PulseTech\Theme\get_menu_topics(), null, 'slug' );
$pulsetech_flags  = get_terms(
	[
		'taxonomy' => 'pt_flag',
		'fields'   => 'id=>slug',
	]
);
$pulsetech_tags   = get_tags(
	[
		'orderby' => 'count',
		'order'   => 'DESC',
		'number'  => 8,
	]
);

// Without a featured article the newest one leads, so the page keeps its headline.
$pulsetech_lead_flag = is_array( $pulsetech_flags ) && in_array( 'featured', $pulsetech_flags, true ) ? 'featured' : '';

$pulsetech_collection = static function ( array $attributes ): void {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core builds the block comment and encodes the attributes.
	echo get_comment_delimited_block_content( 'pulsetech/topic-collection', $attributes, '' );
};
?>
<!-- wp:group {"className":"pulsetech-home__top pulsetech-container"} -->
<div class="wp-block-group pulsetech-home__top pulsetech-container"><!-- wp:group {"tagName":"section","className":"pulsetech-home__lead"} -->
<section class="wp-block-group pulsetech-home__lead">
<?php
$pulsetech_collection(
	[
		'layout'          => 'lead',
		'flag'            => $pulsetech_lead_flag,
		'perPage'         => 3,
		'headingLevel'    => 1,
		'showReadingTime' => true,
	]
);
?>
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"pulsetech-home__latest pulsetech-section"} -->
<section class="wp-block-group pulsetech-home__latest pulsetech-section"><!-- wp:heading {"className":"pulsetech-section__title"} -->
<h2 class="wp-block-heading pulsetech-section__title"><?php esc_html_e( 'Latest', 'pulsetech-theme' ); ?></h2>
<!-- /wp:heading -->

<?php
$pulsetech_collection(
	[
		'layout'       => 'text',
		'perPage'      => 6,
		'headingLevel' => 3,
		'excludeShown' => true,
	]
);
?>
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"pulsetech-home__opinion pulsetech-section"} -->
<section class="wp-block-group pulsetech-home__opinion pulsetech-section"><!-- wp:heading {"className":"pulsetech-section__title"} -->
<h2 class="wp-block-heading pulsetech-section__title"><?php esc_html_e( 'Opinion', 'pulsetech-theme' ); ?></h2>
<!-- /wp:heading -->

<?php
$pulsetech_collection(
	[
		'layout'       => 'text',
		'flag'         => 'opinion',
		'perPage'      => 5,
		'headingLevel' => 3,
		'excludeShown' => true,
	]
);
?>
</section>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:pulsetech/ad-slot {"slot":"billboard","className":"pulsetech-home__billboard pulsetech-container"} /-->

<!-- wp:group {"className":"pulsetech-home__topics pulsetech-container"} -->
<div class="wp-block-group pulsetech-home__topics pulsetech-container">
<?php
foreach ( [ 'ai', 'cloud' ] as $pulsetech_slug ) :
	if ( ! isset( $pulsetech_topics[ $pulsetech_slug ] ) ) {
		continue;
	}

	$pulsetech_topic = $pulsetech_topics[ $pulsetech_slug ];
	?>
<!-- wp:group {"tagName":"section","className":"pulsetech-section pulsetech-section--<?php echo esc_attr( $pulsetech_slug ); ?>"} -->
<section class="wp-block-group pulsetech-section pulsetech-section--<?php echo esc_attr( $pulsetech_slug ); ?>"><!-- wp:html -->
<div class="pulsetech-section__header">
	<h2 class="pulsetech-section__title"><?php echo esc_html( $pulsetech_topic['name'] ); ?></h2>
	<?php /* translators: %s: topic name. */ ?>
	<a href="<?php echo esc_url( $pulsetech_topic['url'] ); ?>"><?php echo esc_html( sprintf( __( 'All %s', 'pulsetech-theme' ), $pulsetech_topic['name'] ) ); ?></a>
</div>
<!-- /wp:html -->

	<?php
	$pulsetech_collection(
		[
			'topicId'      => $pulsetech_topic['id'],
			'layout'       => 'lead',
			'perPage'      => 4,
			'headingLevel' => 3,
			'excludeShown' => true,
		]
	);
	?>
</section>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"pulsetech-home__picks pulsetech-section pulsetech-container"} -->
<section class="wp-block-group pulsetech-home__picks pulsetech-section pulsetech-container"><!-- wp:heading {"className":"pulsetech-section__title"} -->
<h2 class="wp-block-heading pulsetech-section__title"><?php esc_html_e( "Editor's picks", 'pulsetech-theme' ); ?></h2>
<!-- /wp:heading -->

<?php
$pulsetech_collection(
	[
		'layout'       => 'numbered',
		'flag'         => 'featured',
		'perPage'      => 4,
		'headingLevel' => 3,
		'excludeShown' => true,
	]
);
?>
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"pulsetech-home__tutorials pulsetech-section"} -->
<section class="wp-block-group pulsetech-home__tutorials pulsetech-section"><!-- wp:group {"className":"pulsetech-container"} -->
<div class="wp-block-group pulsetech-container"><!-- wp:heading {"className":"pulsetech-section__title"} -->
<h2 class="wp-block-heading pulsetech-section__title"><?php esc_html_e( 'Tutorials', 'pulsetech-theme' ); ?></h2>
<!-- /wp:heading -->

<?php
$pulsetech_collection(
	[
		'layout'          => 'lead',
		'flag'            => 'tutorial',
		'perPage'         => 6,
		'headingLevel'    => 3,
		'excludeShown'    => true,
		'showReadingTime' => true,
		'showCode'        => true,
	]
);
?>
</div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"className":"pulsetech-home__main pulsetech-container"} -->
<div class="wp-block-group pulsetech-home__main pulsetech-container"><!-- wp:group {"tagName":"section","className":"pulsetech-home__feed pulsetech-section"} -->
<section class="wp-block-group pulsetech-home__feed pulsetech-section"><!-- wp:heading {"className":"pulsetech-section__title"} -->
<h2 class="wp-block-heading pulsetech-section__title"><?php esc_html_e( 'More stories', 'pulsetech-theme' ); ?></h2>
<!-- /wp:heading -->

<?php
$pulsetech_collection(
	[
		'layout'       => 'feed',
		'perPage'      => 5,
		'headingLevel' => 3,
		'excludeShown' => true,
		'paginate'     => true,
	]
);
?>
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"aside","className":"pulsetech-home__sidebar"} -->
<aside class="wp-block-group pulsetech-home__sidebar"><!-- wp:pulsetech/ad-slot {"slot":"sidebar"} /-->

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
<!-- /wp:group --></div>
<!-- /wp:group -->
