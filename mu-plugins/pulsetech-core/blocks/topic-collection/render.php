<?php
/**
 * Topic Collection markup.
 *
 * @package PulseTech_Core
 *
 * Core validates attributes against block.json and fills the defaults, but it does
 * not cast them: a number can arrive as a numeric string.
 *
 * @var array{topicId: int|float|string, perPage: int|float|string, layout: string} $attributes Block attributes.
 */

$topic_id = (int) $attributes['topicId'];
$per_page = max( 1, min( 12, (int) $attributes['perPage'] ) );
$layout   = in_array( $attributes['layout'], [ 'card', 'list' ], true ) ? $attributes['layout'] : 'card';

$permalinks = get_option( 'permalink_structure' );

$query_args = [
	'post_type'              => 'post',
	'post_status'            => 'publish',
	'has_password'           => false,
	'no_found_rows'          => true,
	'ignore_sticky_posts'    => true,
	'posts_per_page'         => $per_page,
	// The markup shows no terms; only a %category% permalink needs them.
	'update_post_term_cache' => is_string( $permalinks ) && str_contains( $permalinks, '%category%' ),
];

if ( $topic_id > 0 ) {
	// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Term tables are indexed and core caches the query result.
	$query_args['tax_query'] = [
		[
			'taxonomy' => 'topic',
			'terms'    => $topic_id,
		],
	];
}

$collection = new WP_Query( $query_args );

if ( ! $collection->have_posts() ) {
	return;
}

// Loads all featured images at once instead of one by one inside the loop.
update_post_thumbnail_cache( $collection );

$classes = 'pt-topics pt-topics--' . $layout;

if ( 'card' === $layout ) {
	$classes .= ' pulsetech-card-grid';
}
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<ul class="<?php echo esc_attr( $classes ); ?>">
		<?php
		while ( $collection->have_posts() ) :
			$collection->the_post();
			$excerpt = get_the_excerpt();
			?>
			<li class="pt-topics__item">
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="pt-topics__media">
						<?php the_post_thumbnail( 'medium_large' ); ?>
					</div>
				<?php endif; ?>
				<div class="pt-topics__body">
					<h2 class="pt-topics__title">
						<a href="<?php echo esc_url( (string) get_permalink() ); ?>">
							<?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?>
						</a>
					</h2>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="pt-topics__excerpt"><?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?></p>
					<?php endif; ?>
				</div>
			</li>
		<?php endwhile; ?>
	</ul>
</div>
<?php
wp_reset_postdata();
