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
