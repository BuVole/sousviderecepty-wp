<?php
/**
 * Změny v databázi ostrého webu pro novou šablonu (podle docs/NASAZENI-DATABAZE.md).
 * Spouští nasadit.sh:  wp eval-file nasadit-db.php [ostre]
 * Bez "ostre" jen vypíše, co by změnil. Každý krok lze spustit opakovaně.
 */
$ostre = in_array( 'ostre', $args ?? [], true );
$dir   = __DIR__;
$log   = function ( $co, $stav ) use ( $ostre ) { WP_CLI::log( sprintf( '%-10s %-34s %s', $ostre ? 'ZAPSÁNO' : 'NANEČISTO', $co, $stav ) ); };

// 1) Yoast – titulek a popis archivu receptů, šablona popisu kategorií
$t    = get_option( 'wpseo_titles', [] );
$nove = [
	'title-ptarchive-osetin_recipe'    => 'Sous vide recepty – teploty a časy vaření %%page%% %%sep%% %%sitename%%',
	'metadesc-ptarchive-osetin_recipe' => 'Všechny sous vide recepty na jednom místě: hovězí, vepřové, drůbež, ryby, zelenina i dezerty. U každého receptu přesná teplota lázně a čas vaření.',
	'metadesc-tax-category'            => '%%category_description%%',
];
foreach ( $nove as $k => $v ) {
	$log( "Yoast $k", ( $t[ $k ] ?? '' ) === $v ? 'už nastaveno' : 'změnit' );
	$t[ $k ] = $v;
}
if ( $ostre ) {
	update_option( 'wpseo_titles', $t );
	global $wpdb;
	$wpdb->update( $wpdb->prefix . 'yoast_indexable',
		[ 'title' => $nove['title-ptarchive-osetin_recipe'], 'description' => $nove['metadesc-ptarchive-osetin_recipe'] ],
		[ 'object_type' => 'post-type-archive', 'object_sub_type' => 'osetin_recipe' ] );
}

// 2) Popis kategorie „Sous vide“ (ID 102)
$popis = 'Články a návody o vaření metodou sous vide: jak to funguje, jaké vybavení zvolit, bezpečnost, vakuování a tipy, jak dosáhnout dokonalého výsledku.';
$term  = get_term( 102, 'category' );
if ( ! $term || is_wp_error( $term ) ) { WP_CLI::warning( 'Kategorie 102 neexistuje' ); }
else {
	$log( 'Popis kategorie ' . $term->name, trim( $term->description ) ? 'už má popis – nechávám' : 'doplnit' );
	if ( $ostre && ! trim( $term->description ) ) wp_update_term( 102, 'category', [ 'description' => $popis ] );
}

// 3) Stránka O nás (/o-nas/)
$onas = get_page_by_path( 'o-nas' );
$log( 'Stránka O nás', $onas ? 'existuje (ID ' . $onas->ID . ') – nechávám' : 'vytvořit' );
if ( $ostre && ! $onas ) {
	wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'O nás', 'post_name' => 'o-nas',
		'post_content' => wp_slash( file_get_contents( $dir . '/o-nas.html' ) ) ] );
}

// 4) Ukázkové stránky po šabloně Neptune → koncept
$demo = [ 2755, 3337, 12, 11, 10, 9, 8, 7, 6, 5, 2, 744, 730, 920, 919, 692, 688, 632, 631, 630, 629, 607, 600, 598, 596, 585, 579, 568, 564, 563, 562, 561, 560, 559, 558, 557, 548, 494, 490, 476, 472, 470, 465, 415, 918, 320, 723, 333, 331 ];
$k = 0;
foreach ( $demo as $id ) {
	$p = get_post( $id );
	if ( $p && 'page' === $p->post_type && 'publish' === $p->post_status ) { $k++; if ( $ostre ) wp_update_post( [ 'ID' => $id, 'post_status' => 'draft' ] ); }
}
$log( 'Ukázkové stránky do konceptu', "$k stránek" );
