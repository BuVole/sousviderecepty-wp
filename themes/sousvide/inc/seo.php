<?php
/**
 * Indexace a přesměrování (audit 12/2026, T5 + T6).
 * - stránky příloh → 301 na recept/článek, kde je obrázek použit (jinak na samotný soubor)
 * - pozůstatky „Reviews“ z Neptune → 301 na katalog
 * - štítky diet /feature/… duplicitní s kategoriemi → 301 na kategorii
 * - /category/recepty/ (stejný výpis jako /recipe/) → 301 na /recipe/
 * - výpisy s filtry v adrese → noindex, follow
 * - štítky a ingredience s méně než 3 příspěvky → noindex a mimo sitemapu
 */

defined( 'ABSPATH' ) || exit;

const SOUSVIDE_THIN_TERM = 3;

function sousvide_feature_to_category(): array {
	return [
		'gluten-free' => 'bez-lepku',
		'gril'        => 'na-gril',
		'low-carb'    => 'low-carb',
		'vegan'       => 'veganske',
		'vegetarian'  => 'vegetarianske',
	];
}

function sousvide_has_filter_params(): bool {
	foreach ( [ 'surovina', 'cas', 'teplota', 'strava', 'razeni' ] as $k ) {
		if ( isset( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) {
			return true;
		}
	}
	return false;
}

add_action( 'template_redirect', function () {
	$to = '';
	if ( is_attachment() ) {
		$att    = get_queried_object();
		$parent = $att && $att->post_parent ? get_post( $att->post_parent ) : null;
		$to     = ( $parent && 'publish' === $parent->post_status ) ? get_permalink( $parent ) : wp_get_attachment_url( $att->ID );
	} elseif ( is_singular( 'osetin_review' ) || is_post_type_archive( 'osetin_review' ) ) {
		$to = home_url( '/recipe/' );
	} elseif ( is_tax( 'recipe_feature' ) ) {
		$map = sousvide_feature_to_category();
		$t   = get_queried_object();
		if ( $t && isset( $map[ $t->slug ] ) ) {
			$to = home_url( '/category/recepty/' . $map[ $t->slug ] . '/' );
		}
	} elseif ( is_category( 'recepty' ) ) {
		$to = home_url( '/recipe/' );
	}
	if ( ! $to ) {
		return;
	}
	$paged = (int) get_query_var( 'paged' );
	if ( $paged > 1 && ! is_attachment() && ! is_singular() ) {
		$to = trailingslashit( $to ) . 'page/' . $paged . '/';
	}
	$query = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY );
	if ( $query && ! is_attachment() ) {
		$to .= '?' . $query;
	}
	wp_safe_redirect( $to, 301, 'sousvide' );
	exit;
}, 1 );

/** ID tenkých štítků a ingrediencí (méně než 3 příspěvky). */
function sousvide_thin_term_ids(): array {
	$ids = get_transient( 'sv_thin_terms' );
	if ( false === $ids ) {
		$ids = get_terms( [
			'taxonomy'   => [ 'post_tag', 'recipe_ingredient' ],
			'hide_empty' => false,
			'fields'     => 'ids',
			'number'     => 0,
			'count'      => false,
			'meta_query' => [],
		] );
		$ids = array_values( array_filter( (array) $ids, static function ( $id ) {
			$t = get_term( $id );
			return $t && ! is_wp_error( $t ) && $t->count < SOUSVIDE_THIN_TERM;
		} ) );
		set_transient( 'sv_thin_terms', $ids, DAY_IN_SECONDS );
	}
	return array_map( 'intval', (array) $ids );
}
add_action( 'set_object_terms', static function () {
	delete_transient( 'sv_thin_terms' );
} );

add_filter( 'wpseo_sitemap_exclude_post_type', function ( $excluded, $post_type ) {
	return in_array( $post_type, [ 'attachment', 'osetin_review' ], true ) ? true : $excluded;
}, 10, 2 );

add_filter( 'wpseo_sitemap_exclude_taxonomy', function ( $excluded, $taxonomy ) {
	return 'post_format' === $taxonomy ? true : $excluded;
}, 10, 2 );

add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', function ( $ids ) {
	$dup = [];
	foreach ( array_keys( sousvide_feature_to_category() ) as $slug ) {
		$t = get_term_by( 'slug', $slug, 'recipe_feature' );
		if ( $t ) {
			$dup[] = (int) $t->term_id;
		}
	}
	// Kořenová kategorie Recepty přesměrovává na /recipe/ – v sitemapě mají být jen cílové adresy.
	$root = get_term_by( 'slug', 'recepty', 'category' );
	if ( $root ) {
		$dup[] = (int) $root->term_id;
	}
	return array_merge( (array) $ids, sousvide_thin_term_ids(), $dup );
} );

add_filter( 'wpseo_robots_array', function ( $robots ) {
	$noindex = false;
	if ( ( is_home() || is_archive() || is_search() ) && sousvide_has_filter_params() ) {
		$noindex = true;
	} elseif ( is_tag() || is_tax( 'recipe_ingredient' ) ) {
		$t       = get_queried_object();
		$noindex = $t && $t->count < SOUSVIDE_THIN_TERM;
	}
	if ( $noindex ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
}, 20 );

/**
 * Affiliate a partnerské odkazy v obsahu dostanou rel="sponsored nofollow" (pokyny Googlu pro placené odkazy).
 * Seznam domén: affiliate sítě CJ (anrdoezrs, dpbolvw, jdoqocy, tkqlhce, kqzyfj), Hamty a partner Lauben.
 */
add_filter( 'the_content', function ( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<a ' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$re = '~^https?://([a-z0-9-]+\.)*(anrdoezrs\.net|dpbolvw\.net|jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|hamty\.cz|lauben\.com)(/|$)~i';
	$p  = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'a' ) ) {
		$href = (string) $p->get_attribute( 'href' );
		if ( preg_match( $re, $href ) ) {
			$rel = preg_split( '/\s+/', strtolower( (string) $p->get_attribute( 'rel' ) ), -1, PREG_SPLIT_NO_EMPTY );
			$p->set_attribute( 'rel', implode( ' ', array_unique( array_merge( $rel, [ 'sponsored', 'nofollow' ] ) ) ) );
		}
	}
	return $p->get_updated_html();
}, 20 );

/**
 * Robots.txt: kombinace filtrů (?surovina=…&cas=…) a RSS kanály štítků, kategorií a příloh
 * jsou pro Google jen tisíce prázdných adres. Mají noindex, ale Google je i tak prochází
 * a ubírá tím kapacitu skutečným receptům. Hlavní kanál /feed/ zůstává povolený.
 */
function sousvide_robots_extra(): string {
	$lines = [];
	foreach ( [ 'surovina', 'cas', 'teplota', 'strava', 'razeni' ] as $param ) {
		$lines[] = "Disallow: /*?$param=";
		$lines[] = "Disallow: /*&$param=";
	}
	$lines[] = 'Disallow: /*/feed/';
	return implode( "\n", $lines ) . "\n";
}

/* Odkazy na RSS kanály jednotlivých štítků, kategorií a komentářů z hlavičky pryč. */
remove_action( 'wp_head', 'feed_links_extra', 3 );

/**
 * Starý odkaz na článek se špatným datem (/2016/06/29/slug/ místo /2016/06/24/slug/) vede na 404.
 * Když na 404 existuje publikovaný článek se stejným slugem, přesměrujeme na něj 301.
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$name = (string) get_query_var( 'name' );
	if ( '' === $name ) {
		return;
	}
	$found = get_posts( [ 'name' => $name, 'post_type' => [ 'post', 'osetin_recipe' ], 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( $found ) {
		wp_safe_redirect( get_permalink( $found[0] ), 301, 'sousvide' );
		exit;
	}
}, 0 );
