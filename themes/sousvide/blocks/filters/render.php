<?php
/** Filtry výpisu receptů – obyčejné odkazy s parametry v adrese (?surovina=…&cas=…). */

$f    = sousvide_filter_values();
$base = remove_query_arg( [ 'surovina', 'cas', 'teplota', 'strava', 'razeni', 'paged' ] );
$base = preg_replace( '#/page/\d+/?#', '/', $base );
$link = static function ( string $key, string $val ) use ( $f, $base ): string {
	$args = array_filter( [ 'surovina' => $f['surovina'], 'cas' => $f['cas'], 'teplota' => $f['teplota'] ?: '', 'strava' => $f['strava'], 'razeni' => sanitize_key( $_GET['razeni'] ?? '' ) ] );
	if ( ( $args[ $key ] ?? '' ) == $val ) {
		unset( $args[ $key ] );
	} else {
		$args[ $key ] = $val;
	}
	return esc_url( add_query_arg( $args, $base ) );
};
$chip = static function ( string $key, string $val, string $label ) use ( $f, $link ): string {
	$on = ( (string) $f[ $key ] === $val );
	return '<a class="sv-chip" href="' . $link( $key, $val ) . '"' . ( $on ? ' aria-current="true"' : '' ) . ' rel="nofollow">' . esc_html( $label ) . '</a>';
};
$is_cat = is_category();
$cur    = $is_cat ? get_queried_object()->slug : '';
?>
<aside <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-filters' ] ); ?> aria-label="Filtry receptů">
	<?php $sv_sort = sanitize_key( $_GET['razeni'] ?? '' ); $sv_sargs = array_filter( [ 'surovina' => $f['surovina'], 'cas' => $f['cas'], 'teplota' => $f['teplota'] ?: '', 'strava' => $f['strava'] ] ); ?>
	<div><h4>Řadit</h4><div class="sv-seg" role="group" aria-label="Řazení receptů">
		<a href="<?php echo esc_url( add_query_arg( $sv_sargs, $base ) ); ?>"<?php echo 'oblibene' !== $sv_sort ? ' aria-current="true"' : ''; ?> rel="nofollow">Nejnovější</a>
		<a href="<?php echo esc_url( add_query_arg( $sv_sargs + [ 'razeni' => 'oblibene' ], $base ) ); ?>"<?php echo 'oblibene' === $sv_sort ? ' aria-current="true"' : ''; ?> rel="nofollow">♥ Nejoblíbenější</a>
	</div></div>
	<?php if ( ! $is_cat || ! in_array( $cur, [ 'hovezi-maso', 'veprove-maso', 'drubez', 'ryby', 'zelenina' ], true ) ) : ?>
	<div><h4>Surovina</h4><div class="sv-chips">
		<?php foreach ( [ 'hovezi-maso' => 'Hovězí', 'veprove-maso' => 'Vepřové', 'drubez' => 'Drůbež', 'ryby' => 'Ryby', 'zelenina' => 'Zelenina', 'zverina-skopove-a-jehneci' => 'Zvěřina a jehněčí', 'vejce' => 'Vejce', 'dezerty' => 'Dezerty' ] as $slug => $label ) {
			echo $chip( 'surovina', $slug, $label ); // phpcs:ignore
		} ?>
	</div></div>
	<?php endif; ?>
	<div><h4>Čas ve vodní lázni</h4><div class="sv-chips">
		<?php foreach ( sousvide_time_buckets() as $slug => $b ) {
			echo $chip( 'cas', $slug, $b[0] ); // phpcs:ignore
		} ?>
	</div></div>
	<div><h4>Teplota lázně</h4><div class="sv-chips">
		<?php foreach ( [ '55' => 'do 55 °C', '60' => 'do 60 °C', '65' => 'do 65 °C', '75' => 'do 75 °C' ] as $t => $label ) {
			echo $chip( 'teplota', (string) $t, $label ); // phpcs:ignore
		} ?>
	</div></div>
	<div><h4>Strava</h4><div class="sv-chips">
		<?php foreach ( [ 'bez-lepku' => 'Bez lepku', 'low-carb' => 'Low Carb', 'vegetarianske' => 'Vegetariánské', 'veganske' => 'Veganské', 'na-gril' => 'Na gril' ] as $slug => $label ) {
			echo $chip( 'strava', $slug, $label ); // phpcs:ignore
		} ?>
	</div></div>
	<?php if ( array_filter( $f ) ) : ?><a class="sv-reset" href="<?php echo esc_url( $base ); ?>">× Zrušit filtry</a><?php endif; ?>
</aside>
