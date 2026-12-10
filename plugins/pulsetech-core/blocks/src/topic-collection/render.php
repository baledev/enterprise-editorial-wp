<?php
/**
 * Topic Collection markup.
 *
 * @package PulseTech_Core
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

$topic_id = (int) $attributes['topicId'];
$per_page = max( 1, min( 12, (int) $attributes['perPage'] ) );
$layout   = in_array( $attributes['layout'], [ 'card', 'list' ], true ) ? $attributes['layout'] : 'card';

// Both queries use these, so a cached ID that is no longer public stays hidden.
$public_args = [
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'has_password'        => false,
	'no_found_rows'       => true,
	'ignore_sticky_posts' => true,
];

$post_ids = ( new \PulseTech\Core\Cache\QueryCache() )->remember(
	[ 'topic-collection', $topic_id, $per_page ],
	static function () use ( $public_args, $topic_id, $per_page ): array {
		$id_args = $public_args + [
			'posts_per_page' => $per_page,
			'fields'         => 'ids',
		];

		if ( $topic_id > 0 ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Term tables are indexed and the matching IDs are cached by QueryCache.
			$id_args['tax_query'] = [
				[
					'taxonomy' => 'topic',
					'terms'    => $topic_id,
				],
			];
		}

		return ( new WP_Query( $id_args ) )->posts;
	}
);

// WP_Query ignores an empty post__in and would return every post.
if ( [] === $post_ids ) {
	return;
}

$collection = new WP_Query(
	$public_args + [
		'post__in'               => $post_ids,
		'orderby'                => 'post__in',
		'posts_per_page'         => count( $post_ids ),
		// The markup shows no terms; only a %category% permalink needs them.
		'update_post_term_cache' => str_contains( (string) get_option( 'permalink_structure' ), '%category%' ),
	]
);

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
						<a href="<?php echo esc_url( get_permalink() ); ?>">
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
