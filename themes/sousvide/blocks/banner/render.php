<?php
/** Banner z administrace (Bannery) podle formátu a umístění. */
$html = sousvide_banner_for( (string) $attributes['format'], (string) $attributes['place'], sousvide_banner_context_cats() );
if ( $html ) {
	echo '<div ' . get_block_wrapper_attributes( [ 'class' => 'sv-ad-slot' ] ) . '>' . $html . '</div>'; // phpcs:ignore
}
