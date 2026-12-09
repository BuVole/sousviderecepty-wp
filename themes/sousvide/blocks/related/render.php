<?php
/**
 * Související recepty. Sady se počítají na serveru a ukládají do cache (transient) na 12 hodin.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $post_id ) {
	return;
}
$per = max( 2, min( 8, (int) $attributes['perTab'] ) );
$key = 'sv_related_' . $post_id . '_' . $per;
$sets = get_transient( $key );

if ( false === $sets ) {
	$r    = sousvide_recipe( $post_id );
	$main = sousvide_main_category( $post_id );
	$cuis = get_the_terms( $post_id, 'recipe_cuisine' );
	$base = [ 'post_type' => 'osetin_recipe', 'post_status' => 'publish', 'posts_per_page' => $per, 'post__not_in' => [ $post_id ], 'fields' => 'ids', 'no_found_rows' => true, 'meta_query' => [ [ 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ] ] ];
	$sets = [];

	if ( $main ) {
		$sets[ 'Další: ' . mb_strtolower( $main->name ) ] = get_posts( $base + [ 'cat' => $main->term_id, 'orderby' => 'rand' ] );
	}
	if ( null !== $r['temp'] ) {
		$q = $base;
		$q['meta_query'][] = [ 'key' => '_sv_temp_c', 'value' => [ $r['temp'] - 3, $r['temp'] + 3 ], 'type' => 'DECIMAL(5,1)', 'compare' => 'BETWEEN' ];
		$q['orderby'] = 'rand';
		$sets[ 'Při podobné teplotě (' . sousvide_format_temp( $r['temp'] ) . ' ± 3)' ] = get_posts( $q );
	}
	if ( $cuis && ! is_wp_error( $cuis ) ) {
		$sets[ $cuis[0]->name . ' kuchyně' ] = get_posts( $base + [ 'tax_query' => [ [ 'taxonomy' => 'recipe_cuisine', 'terms' => $cuis[0]->term_id ] ], 'orderby' => 'rand' ] );
	}
	$q = $base;
	$q['meta_query'][] = [ 'key' => '_sv_minutes', 'value' => [ 1, 60 ], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ];
	$q['orderby'] = 'rand';
	$sets['Rychlovky do 1 hodiny'] = get_posts( $q );

	$sets = array_filter( $sets, fn( $ids ) => count( $ids ) >= 2 );
	set_transient( $key, $sets, 12 * HOUR_IN_SECONDS );
}

if ( ! $sets ) {
	return;
}
$labels = array_keys( $sets );
?>
<section <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-related' ] ); ?>
	data-wp-interactive="sousvide/related"
	<?php echo wp_interactivity_data_wp_context( [ 'tab' => 0 ] ); ?>>
	<h2 style="margin:0 0 18px">Mohlo by vám chutnat</h2>
	<div class="sv-rtabs" role="tablist">
		<?php foreach ( $labels as $i => $label ) : ?>
			<button type="button" class="sv-chip" role="tab" id="sv-rt-<?php echo $i; ?>" aria-controls="sv-rp-<?php echo $i; ?>"
				<?php echo wp_interactivity_data_wp_context( [ 'i' => $i ] ); ?>
				aria-pressed="<?php echo $i ? 'false' : 'true'; ?>" aria-selected="<?php echo $i ? 'false' : 'true'; ?>"
				data-wp-bind--aria-pressed="state.isActive" data-wp-bind--aria-selected="state.isActive"
				data-wp-on--click="actions.select"><?php echo esc_html( $label ); ?></button>
		<?php endforeach; ?>
	</div>
	<?php foreach ( array_values( $sets ) as $i => $ids ) : ?>
		<div class="sv-rpanel sv-rgrid" role="tabpanel" id="sv-rp-<?php echo $i; ?>" aria-labelledby="sv-rt-<?php echo $i; ?>"
			<?php echo wp_interactivity_data_wp_context( [ 'i' => $i ] ); ?>
			data-wp-bind--hidden="!state.isActive" <?php echo $i ? 'hidden' : ''; ?>>
			<?php foreach ( $ids as $id ) { echo sousvide_card_html( (int) $id ); } // phpcs:ignore ?>
		</div>
	<?php endforeach; ?>
</section>
