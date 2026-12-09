<?php
/** Dlaždice hlavních kategorií s aktuálním počtem receptů. */
$tiles = [ 'hovezi-maso' => '🥩', 'veprove-maso' => '🐖', 'drubez' => '🍗', 'ryby' => '🐟', 'zelenina' => '🥕', 'zverina-skopove-a-jehneci' => '🦌', 'vejce' => '🥚', 'dezerty' => '🍮', 'polevky' => '🍲', 'na-gril' => '🔥' ];
$out = '';
foreach ( $tiles as $slug => $icon ) {
	$t = get_term_by( 'slug', $slug, 'category' );
	if ( ! $t || ! $t->count ) {
		continue;
	}
	$out .= sprintf( '<a class="sv-cat" href="%s"><b aria-hidden="true">%s</b><span>%s</span><small>%d receptů</small></a>', esc_url( get_term_link( $t ) ), $icon, esc_html( $t->name ), (int) $t->count );
}
echo '<div ' . get_block_wrapper_attributes( [ 'class' => 'sv-cats' ] ) . '>' . $out . '</div>'; // phpcs:ignore
