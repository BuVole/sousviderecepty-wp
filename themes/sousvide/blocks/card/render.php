<?php
/** Karta receptu v Query Loop. */
$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $post_id ) {
	return;
}
// Mozaika na úvodní stránce (queryId 10): první karta je vysoká přes dva řádky – potřebuje větší obrázek a je to LCP.
$qid   = (int) ( $GLOBALS['sousvide_query_id'] ?? 0 ); // Post Template nepředává queryId do vnitřních bloků.
$first = ! isset( $GLOBALS['sousvide_query_seen'][ $qid ] );
$GLOBALS['sousvide_query_seen'][ $qid ] = true;
$big   = 10 === $qid && $first;
echo sousvide_card_html( $post_id, 'h3', $big, $big ? '(max-width: 782px) 100vw, 640px' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapováno uvnitř.
