<?php
/**
 * PNG a JPG hlavní obrázky mají vedle sebe WebP verzi (soubor.png.webp, vytvořeno skriptem, příloha má meta _sv_webp).
 * Na webu pak servírujeme WebP – stejný obrázek, zlomek velikosti.
 */

defined( 'ABSPATH' ) || exit;

function sousvide_has_webp( int $id ): bool {
	return $id && in_array( get_post_mime_type( $id ), [ 'image/png', 'image/jpeg' ], true ) && get_post_meta( $id, '_sv_webp', true );
}

function sousvide_webp_url( string $url ): string {
	return preg_match( '/\.(png|jpe?g)$/i', $url ) ? $url . '.webp' : $url;
}

add_filter( 'wp_get_attachment_image_src', function ( $img, $id ) {
	if ( $img && ! is_admin() && sousvide_has_webp( (int) $id ) ) {
		$img[0] = sousvide_webp_url( $img[0] );
	}
	return $img;
}, 10, 2 );

add_filter( 'wp_calculate_image_srcset', function ( $sources, $size, $src, $meta, $id ) {
	if ( ! is_admin() && sousvide_has_webp( (int) $id ) ) {
		foreach ( $sources as &$s ) {
			$s['url'] = sousvide_webp_url( $s['url'] );
		}
	}
	return $sources;
}, 10, 5 );
