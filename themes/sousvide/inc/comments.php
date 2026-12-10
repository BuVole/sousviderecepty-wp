<?php
/** Komentáře: český nadpis se správným skloňováním a texty formuláře. */

add_filter( 'render_block_core/comments-title', function ( $html, $block ) {
	$n = (int) get_comments_number();
	if ( ! $n ) {
		return '';
	}
	$word = 1 === $n ? 'komentář' : ( $n < 5 ? 'komentáře' : 'komentářů' );
	return '<h2 class="wp-block-comments-title">' . esc_html( $n . ' ' . $word ) . '</h2>';
}, 10, 2 );

add_filter( 'comment_form_defaults', function ( $d ) {
	$d['title_reply']          = 'Napište komentář';
	$d['title_reply_to']       = 'Odpověď pro %s';
	$d['label_submit']         = 'Odeslat komentář';
	$d['comment_notes_before'] = '<p class="comment-notes">Vaše e-mailová adresa nebude zveřejněna. Komentáře před zveřejněním schvalujeme.</p>';
	return $d;
} );

/** Nadpis sekce: počet + tlačítko na formulář. */
add_filter( 'render_block_core/comments-title', function ( $html ) {
	if ( '' === $html || ! comments_open() ) {
		return $html;
	}
	return '<div class="sv-comments-head">' . $html . '<a class="sv-btn sv-btn--ghost" href="#respond">Napsat komentář</a></div>';
}, 20 );

/**
 * Avatar u komentáře: čtenáři bez účtu dostanou barevné kolečko s iniciálami
 * (rychlejší než Gravatar a bez šedých siluet), autoři webu svou fotku.
 */
add_filter( 'render_block_core/avatar', function ( $html, $block, $instance ) {
	$cid = $instance->context['commentId'] ?? 0;
	if ( ! $cid ) {
		return $html;
	}
	$c = get_comment( $cid );
	if ( ! $c || (int) $c->user_id ) {
		return $html;
	}
	$name  = trim( wp_strip_all_tags( $c->comment_author ) ) ?: '?';
	$parts = preg_split( '/\s+/u', $name );
	$ini   = mb_strtoupper( mb_substr( $parts[0], 0, 1 ) . ( isset( $parts[1] ) ? mb_substr( $parts[1], 0, 1 ) : '' ) );
	$hue   = [ 4, 22, 140, 170, 200, 260, 320, 35 ][ crc32( $name ) % 8 ];
	return '<div class="wp-block-avatar sv-ini" style="--h:' . $hue . '" aria-hidden="true">' . esc_html( $ini ) . '</div>';
}, 10, 3 );

/** Štítek u odpovědí autora receptu / redakce. */
add_filter( 'render_block_core/comment-author-name', function ( $html, $block, $instance ) {
	$cid = $instance->context['commentId'] ?? 0;
	$c   = $cid ? get_comment( $cid ) : null;
	if ( $c && (int) $c->user_id ) {
		$is_author = (int) $c->user_id === (int) get_post_field( 'post_author', $c->comment_post_ID );
		$label     = $is_author ? ( 'osetin_recipe' === get_post_type( $c->comment_post_ID ) ? 'Autor receptu' : 'Autor článku' ) : ( user_can( (int) $c->user_id, 'edit_posts' ) ? 'Redakce' : '' );
		if ( $label ) {
			$html .= '<span class="sv-badge">' . esc_html( $label ) . '</span>';
		}
	}
	return $html;
}, 10, 3 );
