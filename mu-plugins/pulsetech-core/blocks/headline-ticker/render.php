<?php
/**
 * Headline Ticker markup.
 *
 * @package PulseTech_Core
 *
 * @var array{count: int|float|string, label: string} $attributes Block attributes.
 * @var string                                        $content    Block content.
 * @var WP_Block                                      $block      Block instance.
 */

$count      = max( 1, min( 10, (int) $attributes['count'] ) );
$label      = '' !== trim( $attributes['label'] ) ? $attributes['label'] : __( 'Just in', 'pulsetech-core' );
$permalinks = get_option( 'permalink_structure' );

$headlines = new WP_Query(
	[
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'posts_per_page'         => $count,
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		// Only titles and links are printed; only a %category% permalink needs terms.
		'update_post_meta_cache' => false,
		'update_post_term_cache' => is_string( $permalinks ) && str_contains( $permalinks, '%category%' ),
	]
);

$items = [];

foreach ( $headlines->posts as $headline ) {
	if ( $headline instanceof WP_Post ) {
		$items[] = [
			'url'   => (string) get_permalink( $headline ),
			'title' => wp_strip_all_tags( get_the_title( $headline ) ),
		];
	}
}

if ( ! $items ) {
	return;
}
?>
<section <?php echo wp_kses_data( get_block_wrapper_attributes( [ 'aria-label' => __( 'Latest headlines', 'pulsetech-core' ) ] ) ); ?>>
	<div class="pt-ticker">
		<p class="pt-ticker__label"><?php echo esc_html( $label ); ?></p>
		<div class="pt-ticker__view">
			<div class="pt-ticker__track">
				<?php foreach ( [ false, true ] as $is_copy ) : ?>
					<ul class="pt-ticker__list<?php echo $is_copy ? ' pt-ticker__list--copy' : ''; ?>"<?php echo $is_copy ? ' aria-hidden="true"' : ''; ?>>
						<?php foreach ( $items as $item ) : ?>
							<li class="pt-ticker__item">
								<a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $is_copy ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $item['title'] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</div>
		</div>
		<button type="button" class="pt-ticker__toggle" hidden aria-label="<?php esc_attr_e( 'Pause headlines', 'pulsetech-core' ); ?>" data-play-label="<?php esc_attr_e( 'Play headlines', 'pulsetech-core' ); ?>">
			<svg class="pt-ticker__icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M8 5v14M16 5v14"/></svg>
			<svg class="pt-ticker__icon-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M7 5l12 7-12 7z"/></svg>
		</button>
	</div>
</section>
