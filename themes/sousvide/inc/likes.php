<?php
/**
 * Srdíčka u receptů („Líbí se mi“). Navazuje na původní šablonu Neptune:
 * počet je v meta _osetin_vote, kdo už hlasoval, pozná se podle cookie osetin_vote_{ID}.
 */

/** Počet srdíček receptu. */
function sousvide_likes( int $post_id ): int {
	return (int) get_post_meta( $post_id, '_osetin_vote', true );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'sousvide/v1', '/like/(?P<id>\d+)', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'args'                => [ 'action' => [ 'enum' => [ 'vote', 'unvote' ], 'default' => 'vote' ] ],
		'callback'            => function ( WP_REST_Request $req ) {
			$id = (int) $req['id'];
			if ( 'osetin_recipe' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return new WP_Error( 'sv_like', 'Recept nenalezen', [ 'status' => 404 ] );
			}
			$cookie = 'osetin_vote_' . $id;
			$voted  = isset( $_COOKIE[ $cookie ] );
			$count  = sousvide_likes( $id );

			// Ochrana proti opakovanému klikání: nejvýš 20 změn za hodinu z jedné IP.
			$ip_key = 'sv_like_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt() );
			$hits   = (int) get_transient( $ip_key );
			if ( $hits >= 20 ) {
				return [ 'count' => $count, 'liked' => $voted ];
			}
			set_transient( $ip_key, $hits + 1, HOUR_IN_SECONDS );

			if ( 'vote' === $req['action'] && ! $voted ) {
				$count++;
				setcookie( $cookie, (string) $id, time() + YEAR_IN_SECONDS, '/', '', is_ssl(), false );
				$voted = true;
			} elseif ( 'unvote' === $req['action'] && $voted ) {
				$count = max( 0, $count - 1 );
				setcookie( $cookie, '', time() - HOUR_IN_SECONDS, '/' );
				$voted = false;
			} else {
				return [ 'count' => $count, 'liked' => $voted ];
			}
			update_post_meta( $id, '_osetin_vote', $count );
			update_post_meta( $id, '_sv_likes', $count );
			return [ 'count' => $count, 'liked' => $voted ];
		},
	] );
} );
