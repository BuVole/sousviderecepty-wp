<?php
/**
 * Filtrování výpisů receptů přes parametry v adrese:
 *   ?surovina=hovezi-maso  ?cas=do-1h|1-4h|4-12h|nad-12h  ?teplota=60  ?strava=bez-lepku
 * Funguje bez JavaScriptu (obyčejné odkazy) a dobře se sdílí.
 */

defined( 'ABSPATH' ) || exit;

function sousvide_time_buckets(): array {
	return [
		'do-1h'   => [ 'Do 1 h', 0, 60 ],
		'1-4h'    => [ '1–4 h', 61, 240 ],
		'4-12h'   => [ '4–12 h', 241, 720 ],
		'nad-12h' => [ 'Přes 12 h', 721, 100000 ],
	];
}

function sousvide_filter_values(): array {
	$t = isset( $_GET['teplota'] ) ? (float) $_GET['teplota'] : 0;
	return [
		'surovina' => sanitize_title( wp_unslash( $_GET['surovina'] ?? '' ) ),
		'cas'      => sanitize_key( wp_unslash( $_GET['cas'] ?? '' ) ),
		'teplota'  => ( $t >= 40 && $t < 85 ) ? $t : 0,
		'strava'   => sanitize_title( wp_unslash( $_GET['strava'] ?? '' ) ),
	];
}

function sousvide_is_recipe_listing( WP_Query $q ): bool {
	return $q->is_post_type_archive( 'osetin_recipe' ) || $q->is_category() || $q->is_tax( [ 'recipe_cuisine', 'recipe_feature' ] );
}

/** Aplikuje filtry na libovolný dotaz (hlavní dotaz archivu i Query Loop bloku). */
function sousvide_apply_filters( array $args ): array {
	$f = sousvide_filter_values();

	$tax = $args['tax_query'] ?? [];
	foreach ( [ 'surovina', 'strava' ] as $k ) {
		if ( $f[ $k ] ) {
			$tax[] = [ 'taxonomy' => 'category', 'field' => 'slug', 'terms' => $f[ $k ] ];
		}
	}
	if ( $tax ) {
		$args['tax_query'] = array_merge( [ 'relation' => 'AND' ], $tax );
	}

	$meta = $args['meta_query'] ?? [];
	$b    = sousvide_time_buckets()[ $f['cas'] ] ?? null;
	if ( $b ) {
		$meta[] = [ 'key' => '_sv_minutes', 'value' => [ $b[1], $b[2] ], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ];
	}
	if ( $f['teplota'] ) {
		$meta[] = [ 'key' => '_sv_temp_c', 'value' => $f['teplota'], 'type' => 'DECIMAL(5,1)', 'compare' => '<=' ];
	}
	if ( $meta ) {
		$args['meta_query'] = array_merge( [ 'relation' => 'AND' ], $meta );
	}

	$sort = sanitize_key( $_GET['razeni'] ?? '' );
	if ( 'cas' === $sort ) {
		$args['meta_key'] = '_sv_minutes';
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'ASC';
	} elseif ( 'oblibene' === $sort ) {
		// _sv_likes má každý recept (dopočítává se) – jednoduchý a rychlý dotaz bez OR/NOT EXISTS.
		$args['meta_key'] = '_sv_likes';
		$args['orderby']  = [ 'meta_value_num' => 'DESC', 'date' => 'DESC' ];
	} elseif ( 'teplota' === $sort ) {
		$args['meta_key'] = '_sv_temp_c';
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'ASC';
	}
	return $args;
}

add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! sousvide_is_recipe_listing( $q ) ) {
		return;
	}
	foreach ( sousvide_apply_filters( [] ) as $k => $v ) {
		if ( 'tax_query' === $k ) {
			$existing = $q->get( 'tax_query' ) ?: [];
			$v        = array_merge( $v, $existing );
		}
		$q->set( $k, $v );
	}
} );

/* Query Loop s „zdědit dotaz ze šablony“ používá hlavní dotaz; ostatní Query Loopy na archivech filtrujeme taky. */
add_filter( 'query_loop_block_query_vars', function ( $vars, $block ) {
	if ( ! empty( $block->context['query']['inherit'] ) ) {
		return $vars;
	}
	$cls = $block->parsed_block['attrs']['className'] ?? '';
	if ( str_contains( (string) $cls, 'sv-filterable' ) ) {
		$vars = sousvide_apply_filters( $vars );
	}
	return $vars;
}, 10, 2 );

/* Prázdný výsledek filtrů: nabídnout jednoznačné „Zrušit všechny filtry“ (audit – např. drůbež + veganské). */
add_filter( 'render_block_core/query-no-results', function ( $html ) {
	$keys = [ 'surovina', 'cas', 'teplota', 'strava' ];
	if ( ! array_filter( array_map( fn( $k ) => $_GET[ $k ] ?? '', $keys ) ) ) {
		return $html;
	}
	$url = remove_query_arg( array_merge( $keys, [ 'paged' ] ) );
	$url = preg_replace( '#/page/\d+/?#', '/', $url );
	return $html . '<p><a class="wp-element-button sv-btn" href="' . esc_url( $url ) . '">× Zrušit všechny filtry</a></p>';
} );
