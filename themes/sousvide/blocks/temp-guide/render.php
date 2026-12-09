<?php
/** Teplotní průvodce. Příklady receptů pro každé pásmo se vybírají na serveru (cache 12 h). */

$bands = [
	[ 40, 50, 'Ryby jemné jako máslo, losos téměř syrový uprostřed.' ],
	[ 50, 55, 'Hovězí rare až medium rare – steaky, tatarák, carpaccio.' ],
	[ 55, 60, 'Medium rare až medium – roastbeef, svíčková, vepřová panenka.' ],
	[ 60, 64, 'Šťavnatá kuřecí a krůtí prsa, vepřová kotleta, hovězí medium.' ],
	[ 64, 70, 'Kuřecí stehna a křidélka, dlouho vařená žebra, vejce.' ],
	[ 70, 80, 'Trhané maso – plec, krkovička, hovězí hrudí.' ],
	[ 80, 90, 'Zelenina a ovoce – mrkev, kukuřice, chřest, dýně.' ],
];
$examples = get_transient( 'sv_temp_guide' );
if ( false === $examples ) {
	$examples = [];
	foreach ( $bands as $i => $b ) {
		$ids = get_posts( [ 'post_type' => 'osetin_recipe', 'posts_per_page' => 3, 'fields' => 'ids', 'orderby' => 'rand', 'no_found_rows' => true,
			'meta_query' => [ [ 'key' => '_sv_temp_c', 'value' => [ $b[0], $b[1] - 0.1 ], 'type' => 'DECIMAL(5,1)', 'compare' => 'BETWEEN' ] ] ] );
		$examples[ $i ] = array_map( fn( $id ) => [ 't' => get_the_title( $id ), 'u' => get_permalink( $id ) ], $ids );
	}
	set_transient( 'sv_temp_guide', $examples, 12 * HOUR_IN_SECONDS );
}
$data = array_map( fn( $b, $i ) => [ 'from' => $b[0], 'to' => $b[1], 'text' => $b[2], 'ex' => $examples[ $i ] ?? [] ], $bands, array_keys( $bands ) );
$archive = get_post_type_archive_link( 'osetin_recipe' );
?>
<section <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-guide', 'id' => 'teploty' ] ); ?>
	data-wp-interactive="sousvide/temp-guide"
	<?php echo wp_interactivity_data_wp_context( [ 'temp' => 56, 'bands' => $data ] ); ?>>
	<div>
		<p class="sv-eyebrow" style="color:var(--sv-water)">Teplotní průvodce</p>
		<h2>Jakou teplotu nastavit?</h2>
		<p>Posuňte jezdec a uvidíte, co se při dané teplotě děje s masem a které recepty se při ní vaří.</p>
		<div class="sv-btns"><a class="sv-btn sv-btn--water" data-wp-bind--href="state.listUrl" href="<?php echo esc_url( add_query_arg( 'teplota', 60, $archive ) ); ?>" <?php echo wp_interactivity_data_wp_context( [ 'archive' => $archive ] ); ?>>Recepty do této teploty →</a> <a class="sv-btn sv-btn--ghost" href="/sous-vide-tabulka-teplot-a-casu/">Celá tabulka teplot</a></div>
	</div>
	<div class="sv-dial">
		<div class="sv-dial-val"><span data-wp-text="state.tempLabel">56</span> °C</div>
		<input type="range" min="40" max="85" step="0.5" value="56" aria-label="Teplota lázně ve °C" data-wp-on--input="actions.setTemp">
		<div class="sv-scale" aria-hidden="true"><span>40 °C ryby</span><span>55 °C steak</span><span>65 °C drůbež</span><span>85 °C zelenina</span></div>
		<div class="sv-dial-what" aria-live="polite">
			<b data-wp-text="state.band.text"><?php echo esc_html( $bands[2][2] ); ?></b>
			<div class="sv-muted" style="font-size:14px;margin-top:4px">
				<template data-wp-each--ex="state.band.ex"><a data-wp-bind--href="context.ex.u" data-wp-text="context.ex.t" style="margin-right:12px;display:inline-block"></a></template>
			</div>
		</div>
	</div>
</section>
