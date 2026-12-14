<?php
/**
 * Topic Collection markup.
 *
 * @package PulseTech_Core
 *
 * Core validates attributes against block.json and fills the defaults, but it does
 * not cast them: a number can arrive as a numeric string.
 *
 * @var array{topicId: int|float|string, perPage: int|float|string, layout: string, flag: string, excludeShown: bool} $attributes Block attributes.
 */

use PulseTech\Core\Content\ShownPosts;
use PulseTech\Core\Content\TopicColor;
use PulseTech\Core\Taxonomies\Flag;

$topic_id = (int) $attributes['topicId'];
$per_page = max( 1, min( 12, (int) $attributes['perPage'] ) );
$layout   = in_array( $attributes['layout'], [ 'card', 'list', 'text', 'lead', 'numbered', 'feed' ], true ) ? $attributes['layout'] : 'card';
$flag     = in_array( $attributes['flag'], [ 'featured', 'opinion' ], true ) ? $attributes['flag'] : '';

// The first two layouts predate the topic label and keep their markup.
$has_labels = ! in_array( $layout, [ 'card', 'list' ], true );
$shown      = $attributes['excludeShown'] ? ShownPosts::ids() : [];

$permalinks = get_option( 'permalink_structure' );

$query_args = [
	'post_type'              => 'post',
	'post_status'            => 'publish',
	'has_password'           => false,
	'no_found_rows'          => true,
	'ignore_sticky_posts'    => true,
	// Extra posts replace the skipped ones; filtering here avoids post__not_in.
	'posts_per_page'         => $per_page + count( $shown ),
	// Terms are needed for the topic labels and for a %category% permalink.
	'update_post_term_cache' => $has_labels || ( is_string( $permalinks ) && str_contains( $permalinks, '%category%' ) ),
];

$tax_query = [];

if ( $topic_id > 0 ) {
	$tax_query[] = [
		'taxonomy' => 'topic',
		'terms'    => $topic_id,
	];
}

if ( '' !== $flag ) {
	$tax_query[] = [
		'taxonomy' => Flag::NAME,
		'field'    => 'slug',
		'terms'    => $flag,
	];
}

if ( $tax_query ) {
	// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Term tables are indexed and core caches the query result.
	$query_args['tax_query'] = $tax_query;
}

$collection = new WP_Query( $query_args );

if ( $shown ) {
	$unseen = array_filter(
		$collection->posts,
		static fn ( $item ): bool => $item instanceof WP_Post && ! in_array( $item->ID, $shown, true )
	);

	$collection->posts      = array_slice( array_values( $unseen ), 0, $per_page );
	$collection->post_count = count( $collection->posts );
}

if ( ! $collection->have_posts() ) {
	return;
}

// Loads all featured images at once instead of one by one inside the loop.
update_post_thumbnail_cache( $collection );

$classes = 'pt-topics pt-topics--' . $layout;

if ( 'card' === $layout ) {
	$classes .= ' pulsetech-card-grid';
}

$list_tag = 'numbered' === $layout ? 'ol' : 'ul';
$position = 0;
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
	<<?php echo tag_escape( $list_tag ); ?> class="<?php echo esc_attr( $classes ); ?>">
		<?php
		while ( $collection->have_posts() ) :
			$collection->the_post();
			ShownPosts::add( (int) get_the_ID() );

			// The lead layout is one card followed by small rows.
			$is_lead      = 'lead' === $layout && 0 === $position++;
			$is_row       = 'lead' === $layout && ! $is_lead;
			$has_media    = 'text' !== $layout && has_post_thumbnail();
			$show_excerpt = in_array( $layout, [ 'card', 'list', 'feed' ], true ) || $is_lead;
			$excerpt      = $show_excerpt ? get_the_excerpt() : '';
			$item_class   = 'pt-topics__item';
			$topic        = null;

			if ( $is_lead ) {
				$item_class .= ' pt-topics__item--lead';
			} elseif ( $is_row ) {
				$item_class .= ' pt-topics__item--row';
			}

			if ( $has_labels && ! $is_row ) {
				$topics = get_the_terms( (int) get_the_ID(), 'topic' );

				if ( is_array( $topics ) && $topics ) {
					// The filtered topic, when the article has several.
					$matches = array_filter( $topics, static fn ( WP_Term $term ): bool => $term->term_id === $topic_id );
					$topic   = $matches ? reset( $matches ) : reset( $topics );
				}
			}
			?>
			<li class="<?php echo esc_attr( $item_class ); ?>">
				<?php if ( $has_media ) : ?>
					<div class="pt-topics__media">
						<?php the_post_thumbnail( $is_row ? 'medium' : 'medium_large' ); ?>
					</div>
				<?php endif; ?>
				<div class="pt-topics__body">
					<?php
					if ( $topic instanceof WP_Term ) :
						$color = TopicColor::preset( $topic );
						?>
						<span class="pt-topics__topic"<?php echo '' !== $color ? ' style="' . esc_attr( '--pt-topic:var(--wp--preset--color--' . $color . ')' ) . '"' : ''; ?>>
							<?php echo esc_html( $topic->name ); ?>
						</span>
					<?php endif; ?>
					<h2 class="pt-topics__title">
						<a href="<?php echo esc_url( (string) get_permalink() ); ?>">
							<?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?>
						</a>
					</h2>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="pt-topics__excerpt"><?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?></p>
					<?php endif; ?>
					<?php if ( $has_labels && ! $is_row ) : ?>
						<p class="pt-topics__meta">
							<?php
							$author = $is_lead || 'feed' === $layout ? (string) get_the_author() : '';
							if ( '' !== $author ) :
								?>
								<span><?php echo esc_html( $author ); ?></span>
							<?php endif; ?>
							<time datetime="<?php echo esc_attr( (string) get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( (string) get_the_date() ); ?></time>
						</p>
					<?php endif; ?>
				</div>
			</li>
		<?php endwhile; ?>
	</<?php echo tag_escape( $list_tag ); ?>>
</div>
<?php
wp_reset_postdata();
