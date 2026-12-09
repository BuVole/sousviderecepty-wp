<?php
/**
 * Přenos profilů autorů z testovacího webu na ostrý.
 * Spuštění (z kořene WordPressu):  wp eval-file wp-content/docs/nasazeni/autori/import.php [ostre]
 * Bez ostre jen vypíše, co by udělal (zkouška nanečisto).
 * - kontroluje, že ID uživatele odpovídá loginu
 * - bio (description) zapíše jen tam, kde je prázdné (stávající bio nepřepíše)
 * - avatar nahraje do médií jen jednou (pozná podle názvu souboru)
 */
$ostre = in_array( 'ostre', $args ?? [], true );
$dir   = __DIR__;
$data  = json_decode( file_get_contents( $dir . '/autori.json' ), true );
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
foreach ( $data as $a ) {
	$u = get_userdata( $a['id'] );
	if ( ! $u || $u->user_login !== $a['login'] ) { WP_CLI::warning( "ID {$a['id']}: login nesedí, přeskakuji" ); continue; }
	$zmeny = [];
	foreach ( [ 'sv_job', 'sv_short', 'sv_hide_team' ] as $k ) {
		if ( (string) get_user_meta( $u->ID, $k, true ) !== (string) $a[ $k ] ) { $zmeny[] = $k; if ( $ostre ) update_user_meta( $u->ID, $k, $a[ $k ] ); }
	}
	if ( $a['description'] && ! trim( get_user_meta( $u->ID, 'description', true ) ) ) { $zmeny[] = 'description'; if ( $ostre ) update_user_meta( $u->ID, 'description', $a['description'] ); }
	if ( $a['avatar_file'] && ! get_user_meta( $u->ID, 'sv_avatar', true ) ) {
		$zmeny[] = 'sv_avatar';
		if ( $ostre ) {
			global $wpdb;
			$ex = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value LIKE %s LIMIT 1", '%/' . $wpdb->esc_like( $a['avatar_file'] ) ) );
			if ( $ex ) { $att = (int) $ex; } else {
				$tmp = wp_tempnam( $a['avatar_file'] ); copy( $dir . '/' . $a['avatar_file'], $tmp );
				$att = media_handle_sideload( [ 'name' => $a['avatar_file'], 'tmp_name' => $tmp ], 0, $u->display_name );
			}
			if ( is_wp_error( $att ) ) { WP_CLI::warning( "{$u->user_login}: avatar – " . $att->get_error_message() ); } else { update_user_meta( $u->ID, 'sv_avatar', (int) $att ); }
		}
	}
	WP_CLI::log( sprintf( '%s %-14s %s', $ostre ? 'ZAPSÁNO' : 'NANEČISTO', $u->user_login, $zmeny ? implode( ', ', $zmeny ) : 'beze změny' ) );
}
