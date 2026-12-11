<?php
/**
 * Čtení dat receptu z ACF polí pluginu osetin-helper.
 */

defined( 'ABSPATH' ) || exit;

/** ACF get_field s pojistkou, kdyby ACF nebylo aktivní. */
function sousvide_field( string $name, $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	if ( function_exists( 'get_field' ) ) {
		return get_field( $name, $post_id );
	}
	return get_post_meta( $post_id, $name, true );
}

/** "58,5 °C", "60", "66.7ºC", "54-57°C" → 58.5 / 60 / 66.7 / 54 */
function sousvide_parse_temp( $text ): ?float {
	if ( ! is_string( $text ) || ! preg_match( '/(\d+(?:[.,]\d+)?)/', $text, $m ) ) {
		return null;
	}
	$t = (float) str_replace( ',', '.', $m[1] );
	return ( $t >= 30 && $t <= 100 ) ? $t : null;
}

/** "24 hodin 45 minut", "2-5 hodin", "45 min", "3 h", "90 minut" → minuty */
function sousvide_parse_minutes( $text ): int {
	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		return 0;
	}
	$s   = mb_strtolower( $text );
	// Zlomky: „1 1/2 hodiny“, „1½ h“ → 1.5; „1/2 hodiny“, „½ h“ → 0.5
	$s   = preg_replace( [ '/(\d+)\s*(?:1\/2|½)/u', '/(?<![\d.])(?:1\/2|½)/u', '/(\d+)\s*(?:1\/4|¼)/u', '/(\d+)\s*(?:3\/4|¾)/u' ], [ '$1.5', '0.5', '$1.25', '$1.75' ], $s );
	$min = 0;
	$hit = false;
	// „48:30“ → 48 h 30 min
	if ( preg_match( '/^\D*(\d{1,3}):(\d{2})\b/u', $s, $hm ) ) {
		return (int) $hm[1] * 60 + (int) $hm[2];
	}
	// „2 dny“, „1 den“, „7 - 10 dnů“, „9 dní“
	if ( preg_match( '/(\d+(?:[.,]\d+)?)\s*(?:[-–]\s*\d+(?:[.,]\d+)?\s*)?(?:dn|den|dní|dny)/u', $s, $d ) ) {
		$min += (int) round( (float) str_replace( ',', '.', $d[1] ) * 1440 );
		$hit  = true;
	}
	if ( preg_match( '/(\d+(?:[.,]\d+)?)\s*(?:[-–]\s*\d+(?:[.,]\d+)?\s*)?(?:hod|h\b|hr)/u', $s, $h ) ) {
		$min += (int) round( (float) str_replace( ',', '.', $h[1] ) * 60 );
		$hit  = true;
	}
	if ( preg_match( '/(\d+)\s*(?:[-–]\s*\d+\s*)?min/u', $s, $m ) ) {
		$min += (int) $m[1];
		$hit  = true;
	}
	if ( ! $hit && preg_match( '/(\d+)/', $s, $n ) ) {
		// Holé číslo bez jednotky (starší recepty: „5“, „170“) jsou vždy minuty.
		$min = (int) $n[1];
	}
	return $min;
}

function sousvide_format_temp( ?float $t ): string {
	if ( null === $t ) {
		return '';
	}
	return str_replace( '.', ',', (string) ( floor( $t ) == $t ? (int) $t : round( $t, 1 ) ) ) . ' °C';
}

function sousvide_format_minutes( int $m ): string {
	if ( $m <= 0 ) {
		return '';
	}
	if ( $m < 60 ) {
		return $m . ' min';
	}
	if ( $m > 4320 ) { // nad 3 dny (nakládání, zrání) ve dnech
		$d = (int) round( $m / 1440 );
		return $d . ' ' . ( $d < 5 ? 'dny' : 'dní' );
	}
	$h = intdiv( $m, 60 );
	$r = $m % 60;
	return $r ? "$h h $r min" : "$h h";
}

/** Čísla pro filtrování – uložená jako skrytá meta pole, dopočítávají se při uložení receptu. */
function sousvide_sync_numeric_meta( int $post_id ): void {
	$temp = sousvide_parse_temp( (string) get_post_meta( $post_id, 'recipe_cooking_temperature', true ) );
	$mins = sousvide_parse_minutes( (string) get_post_meta( $post_id, 'recipe_just_cooking_time', true ) );
	if ( null === $temp ) {
		delete_post_meta( $post_id, '_sv_temp_c' );
	} else {
		update_post_meta( $post_id, '_sv_temp_c', $temp );
	}
	update_post_meta( $post_id, '_sv_minutes', $mins );
	$votes = array_map( 'intval', (array) get_post_meta( $post_id, '_osetin_vote' ) );
	update_post_meta( $post_id, '_sv_likes', $votes ? max( $votes ) : 0 );
}

add_action( 'acf/save_post', function ( $post_id ) {
	if ( is_numeric( $post_id ) && 'osetin_recipe' === get_post_type( $post_id ) ) {
		sousvide_sync_numeric_meta( (int) $post_id );
	}
}, 20 );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Dopočítá _sv_temp_c a _sv_minutes u všech receptů.
	 *
	 * wp sousvide sync-meta
	 */
	WP_CLI::add_command( 'sousvide sync-meta', function () {
		$ids = get_posts( [ 'post_type' => 'osetin_recipe', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
		$bad = [];
		foreach ( $ids as $id ) {
			sousvide_sync_numeric_meta( $id );
			if ( '' === get_post_meta( $id, '_sv_temp_c', true ) ) {
				$bad[] = $id . ' (' . get_post_meta( $id, 'recipe_cooking_temperature', true ) . ')';
			}
		}
		WP_CLI::success( count( $ids ) . ' receptů. Bez čitelné teploty: ' . count( $bad ) );
		foreach ( $bad as $b ) {
			WP_CLI::log( '  ' . $b );
		}
	} );
}

/** Hlavní surovina receptu podle kategorie (pro „Stejné maso“ a štítky na kartách). */
function sousvide_main_category( int $post_id ): ?WP_Term {
	$main = [ 'hovezi-maso', 'veprove-maso', 'drubez', 'ryby', 'zelenina', 'zverina-skopove-a-jehneci', 'vejce', 'dezerty', 'polevky' ];
	$cats = get_the_terms( $post_id, 'category' ) ?: [];
	foreach ( $main as $slug ) {
		foreach ( $cats as $c ) {
			if ( $c->slug === $slug ) {
				return $c;
			}
		}
	}
	foreach ( $cats as $c ) {
		if ( ! in_array( $c->slug, [ 'recepty', 'nezarazene', 'sous-vide' ], true ) ) {
			return $c;
		}
	}
	return null;
}

/**
 * „1,2 kg“ → [1.2, null, " kg"], „1–2 lžíce“ → [1, 2, " lžíce"], „dle chuti“ → null
 * Používá se pro přepočet porcí.
 */
function sousvide_parse_amount( string $amount ): ?array {
	if ( ! preg_match( '/^\s*(\d+(?:[.,]\d+)?)(?:\s*[–-]\s*(\d+(?:[.,]\d+)?))?(.*)$/u', $amount, $m ) ) {
		return null;
	}
	return [
		'a'    => (float) str_replace( ',', '.', $m[1] ),
		'b'    => isset( $m[2] ) && '' !== $m[2] ? (float) str_replace( ',', '.', $m[2] ) : null,
		'rest' => $m[3],
	];
}

/** Holé číslo bez jednotky („5“, „170“) zobrazit jako minuty, ostatní text beze změny. */
function sousvide_time_text( $text ): string {
	$t = trim( (string) $text );
	if ( preg_match( '/^\d+$/', $t ) ) {
		return '0' === $t ? '' : sousvide_format_minutes( (int) $t );
	}
	// „220 min“ → „3 h 40 min“
	if ( preg_match( '/^(\d+)\s*min[a-zá]*\.?$/u', $t, $m ) && (int) $m[1] >= 60 ) {
		return sousvide_format_minutes( (int) $m[1] );
	}
	return $t;
}

/** Horní mez rozsahu v minutách („2-5 hodin“ → 300), 0 když text rozsah nemá. */
function sousvide_parse_minutes_hi( string $text ): int {
	$s = mb_strtolower( $text );
	if ( preg_match( '/\d+(?:[.,]\d+)?\s*[-–]\s*(\d+(?:[.,]\d+)?)\s*(?:hod|h\b|hr)/u', $s, $m ) ) {
		return (int) round( (float) str_replace( ',', '.', $m[1] ) * 60 ) + ( preg_match( '/(\d+)\s*min/u', $s, $x ) ? (int) $x[1] : 0 );
	}
	if ( preg_match( '/\d+\s*[-–]\s*(\d+)\s*min/u', $s, $m ) ) {
		return (int) $m[1];
	}
	return 0;
}

/**
 * Celkový čas nesmí být kratší než příprava + čas v lázni (audit: karta, detail i Recipe musí sedět).
 * Když redakce zadala celkem méně, dopočítá se; u rozsahu („2-5 hodin“) vznikne rozsah („2 h 25 min – 5 h 25 min“).
 */
function sousvide_total_text( string $prep, string $sv, string $total ): string {
	$p  = sousvide_parse_minutes( $prep );
	$lo = sousvide_parse_minutes( $sv );
	if ( ! $lo || sousvide_parse_minutes( $total ) >= $p + $lo ) {
		return $total;
	}
	$hi = sousvide_parse_minutes_hi( $sv );
	return sousvide_format_minutes( $p + $lo ) . ( $hi > $lo ? ' – ' . sousvide_format_minutes( $p + $hi ) : '' );
}

/** Počet porcí z textu „6 porcí“ → 6. */
function sousvide_servings( $text ): int {
	return ( is_string( $text ) && preg_match( '/(\d+)/', $text, $m ) ) ? max( 1, (int) $m[1] ) : 0;
}

/** Celá data receptu na jednom místě. */
function sousvide_recipe( int $post_id ): array {
	static $cache = [];
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$temp_text = (string) sousvide_field( 'recipe_cooking_temperature', $post_id );
	$sv_text   = (string) sousvide_field( 'recipe_just_cooking_time', $post_id );
	$diff      = (string) sousvide_field( 'recipe_difficulty', $post_id );

	$prep_text  = sousvide_time_text( sousvide_field( 'recipe_preparation_time', $post_id ) );
	$total_text = sousvide_time_text( sousvide_field( 'recipe_cooking_time', $post_id ) );

	return $cache[ $post_id ] = [
		'temp_text'   => trim( $temp_text ),
		'temp'        => sousvide_parse_temp( $temp_text ),
		'sv_text'     => sousvide_time_text( $sv_text ),
		'sv_minutes'  => sousvide_parse_minutes( $sv_text ),
		'prep'        => $prep_text,
		'total'       => sousvide_total_text( $prep_text, $sv_text, $total_text ),
		'serves_text' => trim( (string) sousvide_field( 'recipe_serves', $post_id ) ),
		'serves'      => sousvide_servings( sousvide_field( 'recipe_serves', $post_id ) ),
		'difficulty'  => [ '1' => 'Snadná', '2' => 'Střední', '3' => 'Náročná' ][ $diff ] ?? '',
		'sub_title'   => (string) sousvide_field( 'sub_title', $post_id ),
		'quick'       => (string) sousvide_field( 'quick_description', $post_id ),
		'ingredients' => sousvide_ingredients( $post_id ),
		'steps'       => is_array( $s = sousvide_field( 'steps', $post_id ) ) ? $s : [],
		'nutritions'  => is_array( $n = sousvide_field( 'nutritions', $post_id ) ) ? $n : [],
	];
}

/** HTML karty receptu (výpisy, související recepty). */
function sousvide_card_html( int $post_id, string $heading = 'h3', bool $eager = false, string $sizes = '' ): string {
	$r    = sousvide_recipe( $post_id );
	$main = sousvide_main_category( $post_id );
	$img  = get_the_post_thumbnail( $post_id, 'sv-card', [
		'loading'       => $eager ? 'eager' : 'lazy',
		'fetchpriority' => $eager ? 'high' : 'auto',
		'sizes'         => $sizes ?: '(max-width: 600px) 100vw, 320px',
		'alt'     => '',
	] );
	$badges = '';
	if ( null !== $r['temp'] ) {
		$badges .= '<span class="sv-badge sv-badge--t">🌡 ' . esc_html( sousvide_format_temp( $r['temp'] ) ) . '</span>';
	}
	if ( $r['sv_minutes'] ) {
		$badges .= '<span class="sv-badge">⏱ ' . esc_html( sousvide_format_minutes( $r['sv_minutes'] ) ) . '</span>';
	}
	$likes = function_exists( 'sousvide_likes' ) ? sousvide_likes( $post_id ) : 0;
	$like  = $likes ? '<span class="sv-card-like" aria-label="' . esc_attr( $likes . ' lidem se líbí' ) . '">♥ ' . $likes . '</span>' : '';
	$meta = $main ? $main->name : '';
	if ( $r['difficulty'] ) {
		$meta .= ( $meta ? ' · ' : '' ) . $r['difficulty'];
	}
	return sprintf(
		'<a class="sv-card" href="%s"><div class="ph">%s%s%s</div><b role="heading" aria-level="%d">%s</b>%s</a>',
		esc_url( get_permalink( $post_id ) ),
		$img,
		$like,
		$badges ? '<div class="sv-badges">' . $badges . '</div>' : '',
		'h2' === $heading ? 2 : 3,
		esc_html( get_the_title( $post_id ) ),
		$meta ? '<small>' . esc_html( $meta ) . '</small>' : ''
	);
}

/**
 * Ingredience receptu. Starší recepty (z Neptune) mají název suroviny jako odkaz na termín
 * taxonomie recipe_ingredient (meta ingredients_N_ingredient_obj), ne jako text – doplníme ho.
 */
function sousvide_ingredients( int $post_id ): array {
	$rows = sousvide_field( 'ingredients', $post_id );
	if ( ! is_array( $rows ) ) {
		return [];
	}
	foreach ( $rows as $n => &$row ) {
		if ( '' !== trim( (string) ( $row['ingredient_name'] ?? '' ) ) ) {
			continue;
		}
		$obj  = $row['ingredient_obj'] ?? get_post_meta( $post_id, "ingredients_{$n}_ingredient_obj", true );
		$term = is_object( $obj ) ? $obj : ( is_numeric( $obj ) && $obj ? get_term( (int) $obj, 'recipe_ingredient' ) : null );
		if ( $term && ! is_wp_error( $term ) ) {
			$row['ingredient_name'] = $term->name;
		}
	}
	return $rows;
}
