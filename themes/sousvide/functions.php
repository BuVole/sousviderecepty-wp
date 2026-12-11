<?php
/**
 * Sous vide recepty – bloková šablona.
 *
 * Recepty (post type osetin_recipe) a jejich pole (ACF) zakládá plugin osetin-helper.
 * Šablona je jen čte: nic v databázi nepřepisuje, kromě pomocných skrytých polí
 * _sv_temp_c a _sv_minutes (čísla pro filtrování), která dopočítává z původních textů.
 */

defined( 'ABSPATH' ) || exit;

define( 'SOUSVIDE_VERSION', '0.1.0' );
define( 'SOUSVIDE_DIR', get_template_directory() );
define( 'SOUSVIDE_URI', get_template_directory_uri() );

require SOUSVIDE_DIR . '/inc/recipe-data.php';
require SOUSVIDE_DIR . '/inc/schema.php';
require SOUSVIDE_DIR . '/inc/filters.php';
require SOUSVIDE_DIR . '/inc/banners.php';
require SOUSVIDE_DIR . '/inc/promo.php';
require SOUSVIDE_DIR . '/inc/authors.php';
require SOUSVIDE_DIR . '/inc/likes.php';
require SOUSVIDE_DIR . '/inc/comments.php';
require SOUSVIDE_DIR . '/inc/seo.php';
require SOUSVIDE_DIR . '/inc/webp.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/global.css' );
	add_image_size( 'sv-card', 640, 480, true );
	add_image_size( 'sv-hero', 1600, 800, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	// Písma jsou přímo v šabloně (assets/fonts), nic se nenačítá z Googlu.
	wp_enqueue_style( 'sousvide-fonts', SOUSVIDE_URI . '/assets/css/fonts.css', [], SOUSVIDE_VERSION . '.' . filemtime( get_theme_file_path( 'assets/css/fonts.css' ) ) );
	wp_enqueue_style( 'sousvide', SOUSVIDE_URI . '/assets/css/global.css', [ 'sousvide-fonts' ], SOUSVIDE_VERSION . '.' . filemtime( get_theme_file_path( 'assets/css/global.css' ) ) );
} );

// Přednačtení hlavních řezů (latinka), ať se text nevykresluje náhradním písmem.
add_action( 'wp_head', function () {
	foreach ( [ 'inter-latin', 'inter-latin-ext', 'fraunces-latin' ] as $f ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( SOUSVIDE_URI . "/assets/fonts/{$f}.woff2?v=2" ) );
	}
}, 2 );

/* Rychlost: nenačítat styly a skripty pluginů, které na webu nic nezobrazují. */
add_action( 'wp_enqueue_scripts', function () {
	// Widget Options – bloková šablona nemá klasické widgety.
	wp_dequeue_style( 'widgetopts-styles' );
}, 100 );

/* Logo (monogram „sv“) jako vložené SVG – barva nápisu se řídí světlým/tmavým režimem. */
function sousvide_logo(): string {
	static $svg = null;
	if ( null === $svg ) {
		$svg = trim( (string) file_get_contents( SOUSVIDE_DIR . '/assets/img/logo.svg' ) );
		$svg = preg_replace( '/(<svg[^>]*>)/', '$1<title>Sous vide recepty</title>', $svg, 1 );
	}
	return $svg;
}
add_shortcode( 'sv_logo', function () {
	return '<a class="sv-brand" href="' . esc_url( home_url( '/' ) ) . '">' . sousvide_logo() . '</a>';
} );

/* Bloky šablony (dynamické, vykreslované na serveru). */
add_action( 'init', function () {
	foreach ( [ 'recipe', 'cook-table', 'related', 'card', 'temp-guide', 'filters', 'categories', 'banner', 'site-nav', 'author', 'author-box', 'team' ] as $block ) {
		register_block_type( SOUSVIDE_DIR . '/blocks/' . $block );
	}
} );

/* Starý Neptune přidával recepty do hlavního výpisu; u blokové šablony řídíme výpisy přes Query Loop. */
add_action( 'after_setup_theme', function () {
	remove_filter( 'pre_get_posts', 'my_get_posts' );
}, 20 );

/* Archiv receptů a kategorie: 12 na stránku, i recepty v kategoriích a štítcích. */
add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_category() || $q->is_tag() || $q->is_tax( [ 'recipe_feature', 'recipe_cuisine', 'recipe_ingredient' ] ) || $q->is_search() ) {
		$q->set( 'post_type', [ 'osetin_recipe', 'post' ] );
	}
	if ( $q->is_post_type_archive( 'osetin_recipe' ) || $q->is_category() || $q->is_tax() ) {
		$q->set( 'posts_per_page', 12 );
	}
} );

/*
 * Úvodní stránka nahoře: 12 nejoblíbenějších receptů (podle srdíček), prohlížeč z nich náhodně ukáže 3
 * (skript v templates/front-page.html – náhoda v prohlížeči, protože HTML je v mezipaměti).
 * Mřížka „Nejnovější recepty“ pod tím pak začíná od úplně nejnovějšího receptu.
 */
add_filter( 'query_loop_block_query_vars', function ( $vars, $block ) {
	if ( ! is_front_page() ) {
		return $vars;
	}
	$cls = (string) ( $block->parsed_block['attrs']['className'] ?? '' );
	if ( str_contains( $cls, 'sv-mosaic-q' ) ) {
		$vars['posts_per_page'] = 12;
		$vars['meta_key']       = '_sv_likes';
		$vars['orderby']        = [ 'meta_value_num' => 'DESC', 'date' => 'DESC' ];
		unset( $vars['order'] );
	} elseif ( str_contains( $cls, 'sv-grid' ) ) {
		$vars['offset'] = 0;
	}
	return $vars;
}, 20, 2 );

/* Plynulé přechody mezi stránkami (View Transitions) a přednačítání odkazů. */
add_action( 'wp_head', function () {
	echo "<meta name=\"theme-color\" content=\"#fffdfa\" media=\"(prefers-color-scheme: light)\">\n";
	echo "<meta name=\"theme-color\" content=\"#141312\" media=\"(prefers-color-scheme: dark)\">\n";
}, 1 );

add_filter( 'wp_speculation_rules_configuration', function ( $config ) {
	if ( is_array( $config ) ) {
		$config['mode']      = 'prerender';
		$config['eagerness'] = 'moderate';
	}
	return $config;
} );

/* Přepínač světlý/tmavý režim: nastaví data-theme dřív, než se stránka vykreslí (bez probliknutí). */
add_action( 'wp_head', function () {
	echo "<script>try{var t=localStorage.getItem('sv-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>\n";
}, 2 );

/* Název archivu receptů česky (plugin osetin-helper má anglický „Recipes“). */
add_filter( 'post_type_archive_title', function ( $title, $post_type ) {
	return 'osetin_recipe' === $post_type ? 'Recepty' : $title;
}, 10, 2 );

/* Označí aktivní položku menu (vlastní odkazy WordPress sám neoznačí). */
add_filter( 'render_block_core/navigation-link', function ( $html, $block ) {
	$url  = wp_parse_url( $block['attrs']['url'] ?? '', PHP_URL_PATH );
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( $url && '/' !== $url && $path && str_starts_with( $path, $url ) ) {
		$html = preg_replace( '/class="wp-block-navigation-item /', 'class="wp-block-navigation-item is-current ', $html, 1 );
		$html = preg_replace( '/<a /', '<a aria-current="page" ', $html, 1 );
	}
	return $html;
}, 10, 2 );

/**
 * Contact Form 7 + reCAPTCHA načítat jen na stránkách, kde formulář opravdu je
 * (jinak se odznak reCAPTCHA zobrazuje na celém webu a zpomaluje ho).
 */
add_action( 'wp_enqueue_scripts', function () {
	$post     = is_singular() ? get_post() : null;
	$has_form = $post && ( has_shortcode( $post->post_content, 'contact-form-7' ) || has_block( 'contact-form-7/contact-form-selector', $post ) );
	if ( $has_form ) {
		return;
	}
	foreach ( [ 'google-recaptcha', 'wpcf7-recaptcha', 'contact-form-7', 'swv' ] as $h ) {
		wp_dequeue_script( $h );
	}
	wp_dequeue_style( 'contact-form-7' );
}, 100 );

/** Staré adresy (skryté stránky po původní šabloně) → nové stránky, 301. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$map  = [
		'recepty'                          => '/recipe/',
		'hledejte-recept-podle-ingredience' => '/recipe/',
		'search-by-ingredients'            => '/recipe/',
		'contact-us'                       => '/kontakt/',
		'about-us'                         => '/o-nas/',
		'our-authors'                      => '/o-nas/',
		// Kategorie zrušené při úklidu 9. 12. 2026 (duplicity).
		'category/kureci'                  => '/category/recepty/drubez/',
		'category/nezarazene/kureci-nezarazene' => '/category/recepty/drubez/',
		'category/veprove'                 => '/category/recepty/veprove-maso/',
		'category/uncategorized'           => '/recipe/',
	];
	$slug = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( isset( $map[ $slug ] ) ) {
		wp_safe_redirect( home_url( $map[ $slug ] ), 301, 'sousvide' );
		exit;
	}
} );
