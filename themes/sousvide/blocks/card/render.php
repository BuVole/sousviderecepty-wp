<?php
/** Karta receptu v Query Loop. */
$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $post_id ) {
	return;
}
echo sousvide_card_html( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapováno uvnitř.
