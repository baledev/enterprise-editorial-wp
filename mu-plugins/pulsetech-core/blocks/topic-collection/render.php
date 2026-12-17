<?php
/**
 * Topic Collection markup.
 *
 * @package PulseTech_Core
 *
 * Core validates attributes against block.json and fills the defaults, but it does
 * not cast them: a number can arrive as a numeric string.
 *
 * @var array{topicId: int|float|string, perPage: int|float|string, layout: string, flag: string, excludeShown: bool, headingLevel: int|float|string, paginate: bool, showReadingTime: bool, showCode: bool, inherit: bool} $attributes Block attributes.
 */

use PulseTech\Core\Content\CodeSample;
use PulseTech\Core\Content\ShownPosts;
use PulseTech\Core\Content\Sponsored;
use PulseTech\Core\Content\TopicColor;
use PulseTech\Core\Taxonomies\Flag;

$topic_id = (int) $attributes['topicId'];
$per_page = max( 1, min( 12, (int) $attributes['perPage'] ) );
$layout   = in_array( $attributes['layout'], [ 'card', 'list', 'text', 'lead', 'numbered', 'feed' ], true ) ? $attributes['layout'] : 'card';
$flag     = in_array( $attributes['flag'], [ 'featured', 'opinion', 'tutorial' ], true ) ? $attributes['flag'] : '';

// An archive or search template lists what the request asked for. The editor
// preview has no such query, so it shows the newest articles.
$inherit = $attributes['inherit'] && ! wp_is_serving_rest_request();

if ( $inherit ) {
	$topic_id = 0;
	$flag     = '';
}

// The first two layouts predate the topic label and keep their markup.
$has_labels = ! in_array( $layout, [ 'card', 'list' ], true );
$shown      = $attributes['excludeShown'] && ! $inherit ? ShownPosts::ids() : [];
$title_tag  = 'h' . max( 1, min( 4, (int) $attributes['headingLevel'] ) );
$paginate   = $attributes['paginate'] && ! $inherit;

// An own query variable: /page/N/ belongs to the main query and would give a 404.
$feed_page = $paginate ? max( 1, (int) filter_input( INPUT_GET, 'feed-page', FILTER_SANITIZE_NUMBER_INT ) ) : 1;

if ( $inherit ) {
	// A copy, so that the loop of the main query stays where it is.
	$collection = clone $GLOBALS['wp_query'];
	$collection->rewind_posts();
} else {
	$query_args = [
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		// Extra posts replace the skipped ones; filtering here avoids post__not_in.
		'posts_per_page'         => $per_page + count( $shown ),
		// Terms are needed for the sponsored label, the topic labels and a %category% permalink.
		'update_post_term_cache' => true,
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

	// Pages have to be cut after the exclusion, so the database does it here.
	if ( $paginate ) {
		$query_args['no_found_rows']  = false;
		$query_args['posts_per_page'] = $per_page;
		$query_args['paged']          = $feed_page;

		if ( $shown ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Only the articles printed above on this page, a few dozen at most.
			$query_args['post__not_in'] = $shown;
		}
	}

	$collection = new WP_Query( $query_args );

	if ( $shown && ! $paginate ) {
		$unseen = array_filter(
			$collection->posts,
			static fn ( $item ): bool => $item instanceof WP_Post && ! in_array( $item->ID, $shown, true )
		);

		$collection->posts      = array_slice( array_values( $unseen ), 0, $per_page );
		$collection->post_count = count( $collection->posts );
	}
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

$pagination = '';

if ( $inherit && $collection->max_num_pages > 1 ) {
	// The pages of the main query have their own URLs, which core builds.
	$pagination = (string) paginate_links(
		[
			'current' => max( 1, (int) filter_var( get_query_var( 'paged' ), FILTER_SANITIZE_NUMBER_INT ) ),
			'total'   => $collection->max_num_pages,
		]
	);
} elseif ( $paginate && $collection->max_num_pages > 1 ) {
	$base = is_singular() && ! is_front_page() ? (string) get_permalink( get_queried_object_id() ) : home_url( '/' );

	$pagination = (string) paginate_links(
		[
			'base'         => add_query_arg( 'feed-page', '%#%', $base ),
			'format'       => '',
			'current'      => $feed_page,
			'total'        => $collection->max_num_pages,
			'add_fragment' => '#pt-feed',
		]
	);
}
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes( $paginate ? [ 'id' => 'pt-feed' ] : [] ) ); ?>>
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
			$code         = $is_lead && $attributes['showCode'] ? CodeSample::first( get_post()->post_content ?? '' ) : '';
			$has_media    = $has_media && '' === $code;
			$item_class   = 'pt-topics__item';
			$topic        = null;

			if ( $is_lead ) {
				$item_class .= ' pt-topics__item--lead';
			} elseif ( $is_row ) {
				$item_class .= ' pt-topics__item--row';
			}

			if ( $has_labels ) {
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
						<?php
						// The main headline of a page is in the first view, so its image is not lazy.
						if ( 'h1' === $title_tag ) {
							the_post_thumbnail(
								$is_row ? 'medium' : 'large',
								$is_row ? [] : [
									'loading'       => false,
									'fetchpriority' => 'high',
								]
							);
						} else {
							the_post_thumbnail( $is_row ? 'medium' : 'medium_large' );
						}
						?>
					</div>
				<?php endif; ?>
				<?php if ( '' !== $code ) : ?>
					<pre class="pt-topics__code" tabindex="0"><code><?php echo esc_html( $code ); ?></code></pre>
				<?php endif; ?>
				<div class="pt-topics__body">
					<?php if ( Sponsored::is_sponsored( (int) get_the_ID() ) ) : ?>
						<?php echo wp_kses_post( Sponsored::label( 'pt-topics__sponsored' ) ); ?>
					<?php endif; ?>
					<?php
					if ( $topic instanceof WP_Term ) :
						$color = TopicColor::preset( $topic );
						?>
						<span class="pt-topics__topic"<?php echo '' !== $color ? ' style="' . esc_attr( '--pt-topic:var(--wp--preset--color--' . $color . ')' ) . '"' : ''; ?>>
							<?php echo esc_html( $topic->name ); ?>
						</span>
					<?php endif; ?>
					<?php $item_tag = 'h1' === $title_tag && ! $is_lead ? 'h2' : $title_tag; ?>
					<<?php echo tag_escape( $item_tag ); ?> class="pt-topics__title">
						<a href="<?php echo esc_url( (string) get_permalink() ); ?>">
							<?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?>
						</a>
					</<?php echo tag_escape( $item_tag ); ?>>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="pt-topics__excerpt"><?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?></p>
					<?php endif; ?>
					<?php if ( $has_labels ) : ?>
						<p class="pt-topics__meta">
							<?php
							// An opinion is signed: its list names the author in place of the date.
							$by_name = 'text' === $layout && 'opinion' === $flag;
							$author  = $is_lead || 'feed' === $layout || $by_name ? (string) get_the_author() : '';

							if ( '' !== $author ) :
								?>
								<span><?php echo esc_html( $author ); ?></span>
							<?php endif; ?>
							<?php if ( ! $by_name ) : ?>
								<time datetime="<?php echo esc_attr( (string) get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( (string) get_the_date() ); ?></time>
							<?php endif; ?>
							<?php
							// Core counts the words; its block is rendered for this article.
							$reading_time = '';

							if ( $attributes['showReadingTime'] ) {
								$reading_block = new WP_Block(
									[
										'blockName' => 'core/post-time-to-read',
										'attrs'     => [ 'displayAsRange' => false ],
									],
									[ 'postId' => (int) get_the_ID() ]
								);
								$reading_time  = trim( wp_strip_all_tags( $reading_block->render() ) );
							}

							if ( '' !== $reading_time ) :
								?>
								<span class="pt-topics__time"><?php echo esc_html( $reading_time ); ?></span>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</div>
			</li>
		<?php endwhile; ?>
	</<?php echo tag_escape( $list_tag ); ?>>
	<?php if ( '' !== $pagination ) : ?>
		<nav class="pt-topics__pagination" aria-label="<?php esc_attr_e( 'Story pages', 'pulsetech-core' ); ?>">
			<?php echo wp_kses_post( $pagination ); ?>
		</nav>
	<?php endif; ?>
</div>
<?php
wp_reset_postdata();
