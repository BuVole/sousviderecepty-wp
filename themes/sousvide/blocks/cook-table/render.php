<?php
/**
 * Interaktivní tabulka teplot a časů. Data: data/cook-table.json.
 * Celá tabulka se vykreslí na serveru (čitelná pro Google i bez JavaScriptu), filtry jen skrývají řádky.
 */

$cats = json_decode( (string) file_get_contents( get_theme_file_path( 'data/cook-table.json' ) ), true );
if ( ! $cats ) {
	return;
}
$norm = static fn( string $s ): string => mb_strtolower( remove_accents( $s ) );
$deg_class = [ 'Rare' => 'r', 'Medium Rare' => 'mr', 'Medium' => 'm', 'Well Done' => 'wd' ];
$fmt = static fn( $n ) => str_replace( '.', ',', (string) ( floor( $n ) == $n ? (int) $n : $n ) );

// Řádky a pořadí pro řazení.
$rows = [];
foreach ( $cats as $ci => $c ) {
	foreach ( $c['rows'] as $r ) {
		$r['c'] = $ci;
		$r['s'] = $norm( $r['food'] . ' ' . $r['sub'] . ' ' . $r['res'] . ' ' . $c['name'] );
		$rows[] = $r;
	}
}
$rank = static function ( array $rows, callable $key ): array {
	$idx = array_keys( $rows );
	usort( $idx, fn( $a, $b ) => $key( $rows[ $a ] ) <=> $key( $rows[ $b ] ) ?: $a <=> $b );
	return array_flip( $idx );
};
$by_temp = $rank( $rows, fn( $r ) => [ $r['t0'], $r['t1'] ] );
$by_time = $rank( $rows, fn( $r ) => [ $r['m0'], $r['m1'] ] );
$by_name = $rank( $rows, fn( $r ) => $norm( $r['food'] ) );

wp_interactivity_state( 'sousvide/cook-table', [
	'rows' => array_map( fn( $r ) => [ 'c' => $r['c'], 'd' => $deg_class[ $r['deg'] ] ?? '', 'st' => $r['star'], 's' => $r['s'], 't0' => $r['t0'], 't1' => $r['t1'] ], $rows ),
	'tips' => array_column( $cats, 'tip' ),
	'total' => count( $rows ),
	// Výchozí hodnoty odvozeného stavu pro server: bez JavaScriptu jsou vidět všechny řádky (v prohlížeči to přebírají gettery z view.js).
	'visible'   => true,
	'count'     => count( $rows ),
	'filtered'  => false,
	'degOff'    => false,
	'degOn'     => false,
	'tip'       => '',
	'tempLabel' => 'jakoukoli teplotu',
] );

$pct_t = static fn( $t ) => max( 0, min( 100, ( $t - 40 ) / 50 * 100 ) ); // stupnice 40–90 °C
$pct_m = static fn( $m ) => max( 0, min( 100, log( max( 10, $m ) / 10 ) / log( 4320 / 10 ) * 100 ) ); // 10 min – 72 h, logaritmicky
$min_fmt = static function ( int $m ): string {
	return $m < 60 ? $m . ' min' : ( $m < 2880 ? round( $m / 60, 1 ) . ' h' : round( $m / 1440, 1 ) . ' dne' );
};
?>
<section <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-ct', 'id' => 'tabulka' ] ); ?>
	data-wp-interactive="sousvide/cook-table"
	<?php echo wp_interactivity_data_wp_context( [ 'q' => '', 'cat' => -1, 'deg' => '', 'star' => false, 'temp' => 0, 'sort' => 'cat' ] ); ?>>

	<div class="sv-ct-controls">
		<label class="sv-ct-search">
			<span class="screen-reader-text">Hledat potravinu</span>
			<input type="search" placeholder="Hledat: losos, žebra, vejce…" autocomplete="off" data-wp-on--input="actions.setQuery">
		</label>

		<div class="sv-chips" role="group" aria-label="Kategorie">
			<button type="button" class="sv-chip" aria-pressed="true" <?php echo wp_interactivity_data_wp_context( [ 'v' => -1 ] ); ?> data-wp-bind--aria-pressed="state.catOn" data-wp-on--click="actions.setCat">Vše</button>
			<?php foreach ( $cats as $ci => $c ) : ?>
				<button type="button" class="sv-chip" aria-pressed="false" <?php echo wp_interactivity_data_wp_context( [ 'v' => $ci ] ); ?> data-wp-bind--aria-pressed="state.catOn" data-wp-on--click="actions.setCat"><?php echo esc_html( $c['icon'] . ' ' . $c['name'] ); ?></button>
			<?php endforeach; ?>
		</div>

		<div class="sv-ct-row2">
			<div class="sv-chips" role="group" aria-label="Stupeň propečení">
				<?php foreach ( [ 'r' => 'Rare', 'mr' => 'Medium Rare', 'm' => 'Medium', 'wd' => 'Well Done' ] as $k => $label ) : ?>
					<button type="button" class="sv-chip sv-deg-chip d-<?php echo $k; ?>" aria-pressed="false" <?php echo wp_interactivity_data_wp_context( [ 'v' => $k ] ); ?> data-wp-bind--aria-pressed="state.degOn" data-wp-bind--hidden="state.degOff" data-wp-on--click="actions.setDeg"><i></i><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
				<button type="button" class="sv-chip" aria-pressed="false" data-wp-bind--aria-pressed="context.star" data-wp-on--click="actions.toggleStar">⭐ Doporučené</button>
			</div>
		</div>

		<div class="sv-ct-panel">
			<div class="sv-ct-temp">
				<label for="sv-ct-t">Mám lázeň na</label>
				<input id="sv-ct-t" type="range" min="40" max="90" step="1" value="40" data-wp-on--input="actions.setTemp">
				<output data-wp-text="state.tempLabel">jakoukoli teplotu</output>
				<button type="button" class="sv-ct-x" hidden data-wp-bind--hidden="!context.temp" data-wp-on--click="actions.clearTemp" aria-label="Zrušit teplotu">×</button>
			</div>
			<span class="sv-ct-sep" aria-hidden="true"></span>
			<div class="sv-ct-sort" role="radiogroup" aria-label="Řadit">
				<span class="sv-ct-sort-l">Řadit</span>
				<?php foreach ( [ 'cat' => 'Kategorie', 'name' => 'Název', 'temp' => 'Teplota', 'time' => 'Čas' ] as $v => $l ) : ?>
				<label><input type="radio" name="sv-ct-sort" value="<?php echo esc_attr( $v ); ?>"<?php checked( $v, 'cat' ); ?> data-wp-on--change="actions.setSort"><span><?php echo esc_html( $l ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</div>

		<p class="sv-ct-tip" hidden data-wp-bind--hidden="!state.tip" data-wp-text="state.tip"></p>

		<div class="sv-ct-bar">
			<span aria-live="polite"><b data-wp-text="state.count"><?php echo count( $rows ); ?></b> položek</span>
			<button type="button" class="sv-ct-reset" hidden data-wp-bind--hidden="!state.filtered" data-wp-on--click="actions.reset">× Zrušit filtry</button>
		</div>
	</div>

	<div class="sv-ct-table" role="table" aria-label="Teploty a časy sous vide">
		<div class="sv-ct-head" role="row">
			<span role="columnheader">Potravina</span>
			<span role="columnheader">Teplota</span>
			<span role="columnheader">Čas</span>
			<span role="columnheader">Výsledek</span>
		</div>
		<?php foreach ( $rows as $i => $r ) :
			$c   = $cats[ $r['c'] ];
			$dk  = $deg_class[ $r['deg'] ] ?? 'x';
			$ord = [ 'cat' => $i, 'name' => $by_name[ $i ], 'temp' => $by_temp[ $i ], 'time' => $by_time[ $i ] ];
			?>
			<div class="sv-ct-r<?php echo $r['star'] ? ' is-star' : ''; ?>" role="row"
				<?php echo wp_interactivity_data_wp_context( [ 'i' => $i, 'o' => $ord ] ); ?>
				data-wp-bind--hidden="!state.visible" data-wp-style--order="state.order">
				<span class="sv-ct-food" role="cell">
					<b><?php echo esc_html( $r['food'] ); ?><?php echo $r['star'] ? ' <span class="sv-ct-star" title="Doporučená kombinace">⭐</span>' : ''; ?></b>
					<small><?php echo esc_html( $c['icon'] . ' ' . ( $r['sub'] ?: $c['name'] ) ); ?><?php if ( $r['deg'] ) : ?> · <span class="sv-deg d-<?php echo $dk; ?>"><?php echo esc_html( $r['deg'] ); ?></span><?php endif; ?></small>
				</span>
				<span class="sv-ct-t" role="cell">
					<b><?php echo esc_html( $r['temp'] ); ?></b>
					<i class="sv-ct-scale" aria-hidden="true"><i style="left:<?php echo round( $pct_t( $r['t0'] ), 1 ); ?>%;width:<?php echo max( 2, round( $pct_t( $r['t1'] ) - $pct_t( $r['t0'] ), 1 ) ); ?>%"></i></i>
				</span>
				<span class="sv-ct-m" role="cell">
					<b><?php echo esc_html( $r['time'] ); ?></b>
					<i class="sv-ct-scale sv-ct-scale--time" aria-hidden="true"><i style="left:<?php echo round( $pct_m( $r['m0'] ), 1 ); ?>%;width:<?php echo max( 2, round( $pct_m( $r['m1'] ) - $pct_m( $r['m0'] ), 1 ) ); ?>%"></i></i>
				</span>
				<span class="sv-ct-res" role="cell"><?php echo esc_html( $r['res'] ); ?><?php if ( $r['warn'] ) : ?><em>⚠ <?php echo esc_html( $r['warn'] ); ?></em><?php endif; ?></span>
			</div>
		<?php endforeach; ?>
		<p class="sv-ct-empty" hidden data-wp-bind--hidden="state.count">Nic nenalezeno. Zkuste jiný výraz nebo zrušte filtry.</p>
	</div>
	<p class="sv-ct-legend sv-muted">Pruhy ukazují rozsah: teplota na stupnici 40–90 °C, čas na stupnici 10 minut – 3 dny. Časy platí pro kusy silné zhruba 2–4 cm; silnější kus potřebuje déle. Tabulku berte jako doporučení – jakmile zjistíte, co vám chutná, upravte si teplotu podle sebe.</p>
</section>
