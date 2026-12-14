<?php
/**
 * Related Posts markup.
 *
 * @package PulseTech_Core
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

$current_id = absint( $block->context['postId'] ?? 0 );

if ( ! $current_id ) {
	return;
}

$topic_ids = wp_get_post_terms( $current_id, 'topic', [ 'fields' => 'ids' ] );

// An empty tax_query would be ignored and list unrelated articles.
if ( is_wp_error( $topic_ids ) || ! $topic_ids ) {
	return;
}

$permalinks = get_option( 'permalink_structure' );

$related = new WP_Query(
	[
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'posts_per_page'         => 3,
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Excludes one ID, not a list that grows.
		'post__not_in'           => [ $current_id ],
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		// The markup shows no terms; only a %category% permalink needs them.
		'update_post_term_cache' => is_string( $permalinks ) && str_contains( $permalinks, '%category%' ),
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Term tables are indexed, and the query is limited to 3 posts without a total count.
		'tax_query'              => [
			[
				'taxonomy'         => 'topic',
				'terms'            => $topic_ids,
				'include_children' => false,
			],
		],
	]
);

if ( ! $related->have_posts() ) {
	return;
}

// Loads all featured images at once instead of one by one inside the loop.
update_post_thumbnail_cache( $related );
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<h2 class="pt-related__heading"><?php esc_html_e( 'Related stories', 'pulsetech-core' ); ?></h2>
	<ul class="pt-related">
		<?php
		while ( $related->have_posts() ) :
			$related->the_post();
			?>
			<li class="pt-related__item">
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="pt-related__media">
						<?php the_post_thumbnail( 'medium_large' ); ?>
					</div>
				<?php endif; ?>
				<h3 class="pt-related__title">
					<a href="<?php echo esc_url( (string) get_permalink() ); ?>">
						<?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?>
					</a>
				</h3>
				<time class="pt-related__date" datetime="<?php echo esc_attr( (string) get_the_date( DATE_W3C ) ); ?>">
					<?php echo esc_html( (string) get_the_date() ); ?>
				</time>
			</li>
		<?php endwhile; ?>
	</ul>
</div>
<?php
wp_reset_postdata();
