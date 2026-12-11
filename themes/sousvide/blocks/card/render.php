<?php
/** Karta receptu v Query Loop. */
$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $post_id ) {
	return;
}
// Mozaika na úvodní stránce (queryId 10): výběr 3 karet a velikost obrázku první (vysoké) karty řeší skript v šabloně.
echo sousvide_card_html( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapováno uvnitř.
