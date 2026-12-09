<?php
/**
 * Bannery (affiliate / partnerské reklamy).
 *
 * Administrace: Bannery → Přidat banner. Každý banner má obrázek, cílový (affiliate) odkaz,
 * formát, umístění, pozici ve výpisu, volitelně kategorie a platnost od–do.
 * Kliknutí se počítají přes /?sv_go=ID, který přesměruje na cílový odkaz.
 */

defined( 'ABSPATH' ) || exit;

/** Formáty banneru: název, doporučený rozměr obrázku, poměr stran. */
function sousvide_banner_formats(): array {
	return [
		'card' => [ 'Karta mezi recepty', '800 × 600 px', '4/3' ],
		'wide' => [ 'Široký pruh přes celou šířku', '1200 × 250 px (mobil 600 × 400 px)', '24/5' ],
		'box'  => [ 'Čtverec v detailu receptu (pod ingrediencemi)', '600 × 500 px', '6/5' ],
	];
}

/** Umístění banneru. */
function sousvide_banner_places(): array {
	return [
		'listing' => 'Výpisy receptů (všechny recepty, kategorie, hledání)',
		'home'    => 'Úvodní stránka (mřížka nejnovějších receptů)',
		'recipe'  => 'Detail receptu',
		'article' => 'Detail článku',
	];
}

/* ------------------------------------------------------------------ */
/* Typ obsahu a pole                                                   */
/* ------------------------------------------------------------------ */

add_action( 'init', function () {
	register_post_type( 'sv_banner', [
		'labels'          => [
			'name'          => 'Bannery',
			'singular_name' => 'Banner',
			'add_new'       => 'Přidat banner',
			'add_new_item'  => 'Přidat banner',
			'edit_item'     => 'Upravit banner',
			'all_items'     => 'Všechny bannery',
			'not_found'     => 'Zatím žádné bannery',
		],
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_position'   => 25,
		'menu_icon'       => 'dashicons-megaphone',
		'supports'        => [ 'title', 'thumbnail' ],
		'capability_type' => 'post',
		'show_in_rest'    => false, // klasický editor s jednoduchým formulářem
	] );
} );

/** Hodnoty polí banneru (s výchozími hodnotami). */
function sousvide_banner_meta( int $id ): array {
	$m = [
		'url'      => (string) get_post_meta( $id, '_sv_url', true ),
		'format'   => (string) get_post_meta( $id, '_sv_format', true ) ?: 'card',
		'places'   => (array) ( get_post_meta( $id, '_sv_places', true ) ?: [ 'listing' ] ),
		'position' => (int) get_post_meta( $id, '_sv_position', true ),
		'cats'     => array_map( 'intval', (array) ( get_post_meta( $id, '_sv_cats', true ) ?: [] ) ),
		'from'     => (string) get_post_meta( $id, '_sv_from', true ),
		'to'       => (string) get_post_meta( $id, '_sv_to', true ),
		'label'    => (string) get_post_meta( $id, '_sv_label', true ),
		'cta'      => (string) get_post_meta( $id, '_sv_cta', true ),
		'text'     => (string) get_post_meta( $id, '_sv_text', true ),
		'mobile'   => (int) get_post_meta( $id, '_sv_mobile_image', true ),
		'weight'   => max( 1, (int) get_post_meta( $id, '_sv_weight', true ) ?: 1 ),
		'clicks'   => (int) get_post_meta( $id, '_sv_clicks', true ),
	];
	if ( ! $m['position'] ) {
		$m['position'] = 'wide' === $m['format'] ? 8 : 4;
	}
	if ( '' === $m['label'] ) {
		$m['label'] = 'Partner';
	}
	return $m;
}

add_action( 'add_meta_boxes_sv_banner', function () {
	add_meta_box( 'sv_banner_settings', 'Nastavení banneru', 'sousvide_banner_metabox', 'sv_banner', 'normal', 'high' );
	add_meta_box( 'sv_banner_stats', 'Statistika', function ( $post ) {
		$m = sousvide_banner_meta( $post->ID );
		echo '<p style="font-size:28px;margin:0"><b>' . (int) $m['clicks'] . '</b></p><p>kliknutí celkem</p>';
	}, 'sv_banner', 'side' );
	// Obrázek banneru = „Náhledový obrázek“; přejmenujeme ho, ať je jasné, k čemu je.
	remove_meta_box( 'postimagediv', 'sv_banner', 'side' );
	add_meta_box( 'postimagediv', 'Obrázek banneru', 'post_thumbnail_meta_box', 'sv_banner', 'side', 'high' );
} );

function sousvide_banner_metabox( WP_Post $post ): void {
	$m = sousvide_banner_meta( $post->ID );
	wp_nonce_field( 'sv_banner_save', 'sv_banner_nonce' );
	wp_enqueue_media();
	$cats = get_terms( [ 'taxonomy' => 'category', 'hide_empty' => true, 'parent' => (int) ( get_term_by( 'slug', 'recepty', 'category' )->term_id ?? 0 ) ] );
	$mobile_src = $m['mobile'] ? wp_get_attachment_image_url( $m['mobile'], 'medium' ) : '';
	?>
	<style>
		.sv-bf th{width:190px;text-align:left;vertical-align:top;padding:12px 10px 12px 0}
		.sv-bf td{padding:8px 0}
		.sv-bf .description{margin-top:4px}
		.sv-bf .sv-cols{columns:3 180px}
		.sv-bf .sv-cols label{display:block;margin-bottom:4px}
	</style>
	<table class="sv-bf">
		<tr><th><label for="sv_url">Cílový odkaz (affiliate)</label></th>
			<td><input type="url" id="sv_url" name="sv_url" value="<?php echo esc_attr( $m['url'] ); ?>" class="large-text" placeholder="https://partner.cz/produkt?aff=…" required>
			<p class="description">Odkaz se otevře v novém okně a označí se jako reklamní (rel="sponsored").</p></td></tr>
		<tr><th>Formát</th><td>
			<?php foreach ( sousvide_banner_formats() as $k => [ $label, $size ] ) : ?>
				<label style="display:block;margin-bottom:6px"><input type="radio" name="sv_format" value="<?php echo esc_attr( $k ); ?>" <?php checked( $m['format'], $k ); ?>> <b><?php echo esc_html( $label ); ?></b> – obrázek <?php echo esc_html( $size ); ?></label>
			<?php endforeach; ?>
		</td></tr>
		<tr><th>Kde se zobrazí</th><td>
			<?php foreach ( sousvide_banner_places() as $k => $label ) : ?>
				<label style="display:block;margin-bottom:4px"><input type="checkbox" name="sv_places[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $m['places'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
			<p class="description">Karta a široký pruh se vkládají do výpisů, čtverec do detailu receptu u ingrediencí, široký pruh i pod recept a článek.</p>
		</td></tr>
		<tr><th><label for="sv_position">Pozice ve výpisu</label></th>
			<td>za <input type="number" min="1" max="24" id="sv_position" name="sv_position" value="<?php echo (int) $m['position']; ?>" style="width:70px"> receptem
			<p class="description">Výchozí: karta za 4. receptem, široký pruh za 8. receptem.</p></td></tr>
		<tr><th>Jen v kategoriích</th><td><div class="sv-cols">
			<?php foreach ( $cats as $c ) : ?>
				<label><input type="checkbox" name="sv_cats[]" value="<?php echo (int) $c->term_id; ?>" <?php checked( in_array( $c->term_id, $m['cats'], true ) ); ?>> <?php echo esc_html( $c->name ); ?></label>
			<?php endforeach; ?></div>
			<p class="description">Nic nezaškrtnuto = všude. Zaškrtnuté = jen ve výpisu těchto kategorií a u receptů z nich (např. banner na nože jen u masa).</p></td></tr>
		<tr><th>Platnost</th><td>od <input type="date" name="sv_from" value="<?php echo esc_attr( $m['from'] ); ?>"> do <input type="date" name="sv_to" value="<?php echo esc_attr( $m['to'] ); ?>">
			<p class="description">Nepovinné. Mimo toto období se banner nezobrazí.</p></td></tr>
		<tr><th><label for="sv_text">Krátký text</label></th>
			<td><input type="text" id="sv_text" name="sv_text" value="<?php echo esc_attr( $m['text'] ); ?>" class="large-text" placeholder="Např. Vakuovačka se slevou 20 % s kódem SOUSVIDE">
			<p class="description">U karty se zobrazí pod obrázkem místo názvu receptu. Nepovinné – jinak se použije název banneru.</p></td></tr>
		<tr><th><label for="sv_cta">Text tlačítka</label></th>
			<td><input type="text" id="sv_cta" name="sv_cta" value="<?php echo esc_attr( $m['cta'] ); ?>" placeholder="Zobrazit nabídku"></td></tr>
		<tr><th><label for="sv_label">Štítek</label></th>
			<td><input type="text" id="sv_label" name="sv_label" value="<?php echo esc_attr( $m['label'] ); ?>" placeholder="Partner">
			<p class="description">Zobrazí se v rohu banneru. Reklamu je potřeba označit (např. „Partner“, „Reklama“, „Doporučujeme“).</p></td></tr>
		<tr><th>Obrázek pro mobil</th><td>
			<input type="hidden" name="sv_mobile_image" id="sv_mobile_image" value="<?php echo (int) $m['mobile']; ?>">
			<img id="sv_mobile_preview" src="<?php echo esc_url( $mobile_src ); ?>" style="max-width:200px;display:<?php echo $mobile_src ? 'block' : 'none'; ?>;margin-bottom:6px">
			<button type="button" class="button" id="sv_mobile_pick">Vybrat obrázek</button>
			<button type="button" class="button-link-delete" id="sv_mobile_clear">Odebrat</button>
			<p class="description">Jen pro široký pruh: na mobilu se místo hlavního obrázku ukáže tento (600 × 400 px). Nepovinné.</p></td></tr>
		<tr><th><label for="sv_weight">Váha</label></th>
			<td><input type="number" min="1" max="10" id="sv_weight" name="sv_weight" value="<?php echo (int) $m['weight']; ?>" style="width:70px">
			<p class="description">Když se na jedno místo hodí víc bannerů, střídají se náhodně. Banner s váhou 3 se ukáže 3× častěji než s váhou 1.</p></td></tr>
	</table>
	<script>
	jQuery(function($){
		var frame;
		$('#sv_mobile_pick').on('click', function(e){
			e.preventDefault();
			frame = frame || wp.media({ title: 'Obrázek pro mobil', multiple: false, library: { type: 'image' } });
			frame.off('select').on('select', function(){
				var a = frame.state().get('selection').first().toJSON();
				$('#sv_mobile_image').val(a.id);
				$('#sv_mobile_preview').attr('src', (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url)).show();
			});
			frame.open();
		});
		$('#sv_mobile_clear').on('click', function(){ $('#sv_mobile_image').val(''); $('#sv_mobile_preview').hide(); });
	});
	</script>
	<?php
}

add_action( 'save_post_sv_banner', function ( int $id ) {
	if ( ! isset( $_POST['sv_banner_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sv_banner_nonce'] ), 'sv_banner_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$formats = array_keys( sousvide_banner_formats() );
	$places  = array_keys( sousvide_banner_places() );
	$date    = static fn( $v ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? $v : '';
	update_post_meta( $id, '_sv_url', esc_url_raw( wp_unslash( $_POST['sv_url'] ?? '' ) ) );
	update_post_meta( $id, '_sv_format', in_array( $_POST['sv_format'] ?? '', $formats, true ) ? $_POST['sv_format'] : 'card' );
	update_post_meta( $id, '_sv_places', array_values( array_intersect( (array) ( $_POST['sv_places'] ?? [] ), $places ) ) );
	update_post_meta( $id, '_sv_position', max( 1, min( 24, (int) ( $_POST['sv_position'] ?? 4 ) ) ) );
	update_post_meta( $id, '_sv_cats', array_map( 'intval', (array) ( $_POST['sv_cats'] ?? [] ) ) );
	update_post_meta( $id, '_sv_from', $date( $_POST['sv_from'] ?? '' ) );
	update_post_meta( $id, '_sv_to', $date( $_POST['sv_to'] ?? '' ) );
	update_post_meta( $id, '_sv_text', sanitize_text_field( wp_unslash( $_POST['sv_text'] ?? '' ) ) );
	update_post_meta( $id, '_sv_cta', sanitize_text_field( wp_unslash( $_POST['sv_cta'] ?? '' ) ) );
	update_post_meta( $id, '_sv_label', sanitize_text_field( wp_unslash( $_POST['sv_label'] ?? '' ) ) );
	update_post_meta( $id, '_sv_mobile_image', (int) ( $_POST['sv_mobile_image'] ?? 0 ) );
	update_post_meta( $id, '_sv_weight', max( 1, min( 10, (int) ( $_POST['sv_weight'] ?? 1 ) ) ) );
} );

/* Seznam bannerů v administraci: náhled, formát, umístění, kliknutí, platnost. */
add_filter( 'manage_sv_banner_posts_columns', function ( $cols ) {
	return [
		'cb'        => $cols['cb'],
		'sv_thumb'  => 'Náhled',
		'title'     => 'Název',
		'sv_format' => 'Formát',
		'sv_places' => 'Umístění',
		'sv_valid'  => 'Platnost',
		'sv_clicks' => 'Kliknutí',
	];
} );
add_action( 'manage_sv_banner_posts_custom_column', function ( $col, $id ) {
	$m = sousvide_banner_meta( (int) $id );
	switch ( $col ) {
		case 'sv_thumb':
			echo get_the_post_thumbnail( $id, [ 120, 80 ], [ 'style' => 'width:120px;height:auto;border-radius:6px' ] ) ?: '<em>bez obrázku</em>';
			break;
		case 'sv_format':
			echo esc_html( sousvide_banner_formats()[ $m['format'] ][0] ?? $m['format'] );
			if ( in_array( $m['format'], [ 'card', 'wide' ], true ) ) {
				echo '<br><small>za ' . (int) $m['position'] . '. receptem</small>';
			}
			break;
		case 'sv_places':
			echo esc_html( implode( ', ', array_map( fn( $p ) => strtok( sousvide_banner_places()[ $p ] ?? $p, ' ' ), $m['places'] ) ) );
			if ( $m['cats'] ) {
				echo '<br><small>' . esc_html( implode( ', ', array_map( fn( $c ) => get_term( $c )->name ?? '', $m['cats'] ) ) ) . '</small>';
			}
			break;
		case 'sv_valid':
			echo esc_html( ( $m['from'] ? date_i18n( 'j. n. Y', strtotime( $m['from'] ) ) : '…' ) . ' – ' . ( $m['to'] ? date_i18n( 'j. n. Y', strtotime( $m['to'] ) ) : '…' ) );
			echo sousvide_banner_is_live( (int) $id, $m ) ? '<br><span style="color:#008a20">● běží</span>' : '<br><span style="color:#b32d2e">● neběží</span>';
			break;
		case 'sv_clicks':
			echo '<b>' . (int) $m['clicks'] . '</b>';
			break;
	}
}, 10, 2 );

/* ------------------------------------------------------------------ */
/* Výběr a vykreslení                                                  */
/* ------------------------------------------------------------------ */

function sousvide_banner_is_live( int $id, array $m ): bool {
	$today = wp_date( 'Y-m-d' );
	return 'publish' === get_post_status( $id ) && $m['url'] && has_post_thumbnail( $id )
		&& ( ! $m['from'] || $m['from'] <= $today ) && ( ! $m['to'] || $m['to'] >= $today );
}

/** Všechny publikované bannery (cache do uložení banneru). */
function sousvide_banners_all(): array {
	$all = wp_cache_get( 'sv_banners', 'sousvide' );
	if ( false === $all ) {
		$all = [];
		foreach ( get_posts( [ 'post_type' => 'sv_banner', 'post_status' => 'publish', 'numberposts' => 100, 'fields' => 'ids' ] ) as $id ) {
			$all[ $id ] = sousvide_banner_meta( $id );
		}
		wp_cache_set( 'sv_banners', $all, 'sousvide', 300 );
	}
	return $all;
}

/**
 * Vybere banner pro dané místo a formát (váženě náhodně).
 *
 * @param int[] $cat_ids Kategorie aktuální stránky/receptu (pro omezení podle kategorií).
 * @param int[] $exclude Už použité bannery na stránce.
 */
function sousvide_pick_banner( string $format, string $place, array $cat_ids = [], array $exclude = [] ): ?int {
	$pool = [];
	foreach ( sousvide_banners_all() as $id => $m ) {
		if ( $m['format'] !== $format || ! in_array( $place, $m['places'], true ) || in_array( $id, $exclude, true ) ) {
			continue;
		}
		if ( $m['cats'] && ! array_intersect( $m['cats'], $cat_ids ) ) {
			continue;
		}
		if ( ! sousvide_banner_is_live( $id, $m ) ) {
			continue;
		}
		$pool = array_merge( $pool, array_fill( 0, $m['weight'], $id ) );
	}
	return $pool ? (int) $pool[ array_rand( $pool ) ] : null;
}

/** Odkaz přes počítadlo kliknutí. */
function sousvide_banner_link( int $id ): string {
	return add_query_arg( 'sv_go', $id, home_url( '/' ) );
}

/** HTML banneru. $tag = 'li' uvnitř mřížky receptů, jinak 'div'. */
function sousvide_banner_html( int $id, string $tag = 'div' ): string {
	$m     = sousvide_banner_meta( $id );
	$title = get_the_title( $id );
	$text  = $m['text'] ?: $title;
	$attrs = 'href="' . esc_url( sousvide_banner_link( $id ) ) . '" target="_blank" rel="sponsored noopener nofollow"';
	$label = '<span class="sv-ad-label">' . esc_html( $m['label'] ) . '</span>';
	$cta   = $m['cta'] ? '<span class="sv-ad-cta">' . esc_html( $m['cta'] ) . ' →</span>' : '';

	switch ( $m['format'] ) {
		case 'wide':
			$img = get_the_post_thumbnail( $id, 'full', [ 'alt' => esc_attr( $title ), 'loading' => 'lazy', 'sizes' => '(max-width: 1200px) 100vw, 1200px' ] );
			if ( $m['mobile'] ) {
				$src = wp_get_attachment_image_url( $m['mobile'], 'large' );
				$img = '<picture><source media="(max-width: 600px)" srcset="' . esc_url( $src ) . '">' . $img . '</picture>';
			}
			$inner = '<a class="sv-ad-wide" ' . $attrs . '>' . $img . $label . '</a>';
			break;
		case 'box':
			$inner = '<a class="sv-ad-box" ' . $attrs . '><span class="ph">' . get_the_post_thumbnail( $id, 'large', [ 'alt' => esc_attr( $title ), 'loading' => 'lazy', 'sizes' => '360px' ] ) . $label . '</span>'
				. ( $m['text'] ? '<span class="sv-ad-text">' . esc_html( $m['text'] ) . '</span>' : '' ) . $cta . '</a>';
			break;
		default: // card
			$inner = '<a class="sv-card sv-ad-card" ' . $attrs . '><span class="ph">' . get_the_post_thumbnail( $id, 'sv-card', [ 'alt' => esc_attr( $title ), 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 100vw, 320px' ] ) . $label . '</span>'
				. '<b>' . esc_html( $text ) . '</b>' . ( $cta ?: '<small>' . esc_html( $title ) . '</small>' ) . '</a>';
	}
	return sprintf( '<%1$s class="sv-ad sv-ad--%2$s%3$s" data-banner="%4$d">%5$s</%1$s>', $tag, esc_attr( $m['format'] ), 'li' === $tag ? ' wp-block-post' : '', $id, $inner );
}

/** Banner podle místa – pro šablony a blok sousvide/banner. */
function sousvide_banner_for( string $format, string $place, array $cat_ids = [], string $tag = 'div' ): string {
	static $used = [];
	$id = sousvide_pick_banner( $format, $place, $cat_ids, $used );
	if ( ! $id ) {
		return '';
	}
	$used[] = $id;
	return sousvide_banner_html( $id, $tag );
}

/** Kategorie aktuální stránky (výpis kategorie / detail receptu). */
function sousvide_banner_context_cats(): array {
	if ( is_category() ) {
		$t = get_queried_object();
		return array_merge( [ $t->term_id ], get_ancestors( $t->term_id, 'category' ) );
	}
	if ( ! empty( $_GET['surovina'] ) ) {
		$t = get_term_by( 'slug', sanitize_title( wp_unslash( $_GET['surovina'] ) ), 'category' );
		return $t ? [ $t->term_id ] : [];
	}
	if ( is_singular() ) {
		return wp_get_post_categories( get_queried_object_id() );
	}
	return [];
}

/* Vložení do mřížky receptů (Query Loop s třídou sv-grid). */
add_filter( 'render_block_core/query', function ( $html, $block ) {
	if ( is_admin() || false === strpos( $block['attrs']['className'] ?? '', 'sv-grid' ) || is_category( 'sous-vide' ) ) {
		return $html;
	}
	$place = is_front_page() ? 'home' : 'listing';
	$cats  = sousvide_banner_context_cats();
	$ins   = [];
	foreach ( [ 'card', 'wide' ] as $format ) {
		$id = sousvide_pick_banner( $format, $place, $cats, array_column( $ins, 1 ) );
		if ( $id ) {
			$ins[] = [ sousvide_banner_meta( $id )['position'], $id ];
		}
	}
	if ( ! $ins ) {
		return $html;
	}
	// Rozdělíme výpis za koncem každé položky </li> a vložíme bannery na jejich pozice.
	$parts = preg_split( '#(</li>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$items = (int) floor( count( $parts ) / 2 );
	usort( $ins, fn( $a, $b ) => $b[0] <=> $a[0] ); // odzadu, ať se nemění indexy
	foreach ( $ins as [ $pos, $id ] ) {
		$pos = min( $pos, $items ); // ve krátkém výpisu banner na konec
		if ( $pos < 1 ) {
			continue;
		}
		array_splice( $parts, $pos * 2, 0, sousvide_banner_html( $id, 'li' ) );
	}
	return implode( '', $parts );
}, 10, 2 );

/* ------------------------------------------------------------------ */
/* Počítání kliknutí a přesměrování                                    */
/* ------------------------------------------------------------------ */

add_action( 'template_redirect', function () {
	if ( empty( $_GET['sv_go'] ) ) {
		return;
	}
	$id = (int) $_GET['sv_go'];
	if ( 'sv_banner' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return;
	}
	$url = (string) get_post_meta( $id, '_sv_url', true );
	if ( ! $url ) {
		return;
	}
	$ua = strtolower( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
	if ( $ua && ! preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget/', $ua ) ) {
		global $wpdb; // atomické navýšení
		if ( ! $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = '_sv_clicks'", $id ) ) ) {
			add_post_meta( $id, '_sv_clicks', 1, true ) || update_post_meta( $id, '_sv_clicks', (int) get_post_meta( $id, '_sv_clicks', true ) + 1 );
		}
		wp_cache_delete( $id, 'post_meta' );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow', true );
	wp_redirect( $url, 302, 'sousviderecepty.cz' ); // phpcs:ignore WordPress.Security.SafeRedirect -- cíl zadává správce webu
	exit;
}, 1 );

/* Odkazy ?sv_go= nemají být v Google. */
add_filter( 'robots_txt', fn( $out ) => $out . "\nDisallow: /?sv_go=\n" );
