<?php
/**
 * Slevový kód: záložka u pravého okraje, po kliknutí vyjede kartička s kódem.
 * Nastavení: Bannery → Slevový kód (option sv_promo).
 */

function sousvide_promo(): array {
	return wp_parse_args( (array) get_option( 'sv_promo', [] ), [
		'on'    => 1,
		'tab'   => '−20 %',
		'kicker'=> 'Kód pro čtenáře',
		'title' => '−20 % na Lauben',
		'text'  => 'Profesionální sous vide spotřebiče, platí i na zlevněné zboží.',
		'code'  => 'SOUSVIDERECEPTY',
		'note'  => 'Zadejte v košíku do pole „Slevový kupón“.',
		'url'   => 'https://www.lauben.com/',
		'cta'   => 'Do obchodu Lauben',
		'to'    => '2026-12-31',
	] );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=sv_banner', 'Slevový kód', 'Slevový kód', 'manage_options', 'sv-promo', 'sousvide_promo_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'sv_promo', 'sv_promo', [
		'sanitize_callback' => function ( $v ) {
			$v   = (array) $v;
			$out = [ 'on' => empty( $v['on'] ) ? 0 : 1 ];
			foreach ( [ 'tab', 'kicker', 'title', 'text', 'code', 'note', 'cta', 'to' ] as $k ) {
				$out[ $k ] = sanitize_text_field( $v[ $k ] ?? '' );
			}
			$out['url'] = esc_url_raw( $v['url'] ?? '' );
			return $out;
		},
	] );
} );

function sousvide_promo_page(): void {
	$p      = sousvide_promo();
	$fields = [
		'tab'    => [ 'Text na záložce', 'Krátce, např. −20 %' ],
		'kicker' => [ 'Nadpis malý', '' ],
		'title'  => [ 'Nadpis', '' ],
		'text'   => [ 'Popis', '' ],
		'code'   => [ 'Slevový kód', '' ],
		'note'   => [ 'Poznámka pod kódem', 'Jak kód uplatnit' ],
		'url'    => [ 'Odkaz do obchodu (affiliate)', '' ],
		'cta'    => [ 'Text tlačítka', '' ],
		'to'     => [ 'Platí do', 'RRRR-MM-DD, po tomto datu se záložka sama skryje. Prázdné = bez omezení.' ],
	];
	?>
	<div class="wrap"><h1>Slevový kód</h1>
	<p>Záložka u pravého okraje na všech stránkách webu. Po kliknutí vyjede kartička s kódem a tlačítkem Kopírovat.</p>
	<form method="post" action="options.php"><?php settings_fields( 'sv_promo' ); ?>
	<table class="form-table">
		<tr><th>Zobrazovat</th><td><label><input type="checkbox" name="sv_promo[on]" value="1" <?php checked( $p['on'] ); ?>> Ano, zobrazit záložku na webu</label></td></tr>
		<?php foreach ( $fields as $k => [ $label, $help ] ) : ?>
			<tr><th><label for="sv-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td><input class="regular-text" id="sv-<?php echo esc_attr( $k ); ?>" type="<?php echo 'url' === $k ? 'url' : ( 'to' === $k ? 'date' : 'text' ); ?>" name="sv_promo[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $p[ $k ] ); ?>">
			<?php if ( $help ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?></td></tr>
		<?php endforeach; ?>
	</table><?php submit_button(); ?></form></div>
	<?php
}

add_action( 'wp_footer', function () {
	$p = sousvide_promo();
	if ( ! $p['on'] || ! $p['code'] || ( $p['to'] && $p['to'] < wp_date( 'Y-m-d' ) ) ) {
		return;
	}
	$to = $p['to'] ? 'Platí do ' . wp_date( 'j. n. Y', strtotime( $p['to'] ) ) . '.' : '';
	?>
	<button class="sv-promo-tab" type="button" aria-controls="sv-promo" aria-expanded="false"><b><?php echo esc_html( $p['tab'] ); ?></b> Slevový kód</button>
	<aside class="sv-promo" id="sv-promo" aria-label="Slevový kód" hidden>
		<div class="sv-promo-head">
			<small><?php echo esc_html( $p['kicker'] ); ?></small>
			<strong><?php echo esc_html( $p['title'] ); ?></strong>
			<p><?php echo esc_html( $p['text'] ); ?></p>
			<button class="sv-promo-x" type="button" aria-label="Zavřít">✕</button>
		</div>
		<div class="sv-promo-body">
			<div class="sv-promo-code"><span><?php echo esc_html( $p['code'] ); ?></span><button type="button" data-code="<?php echo esc_attr( $p['code'] ); ?>">Kopírovat</button></div>
			<p class="sv-promo-note"><?php echo esc_html( trim( $p['note'] . ' ' . $to ) ); ?></p>
			<?php if ( $p['url'] ) : ?><a class="sv-promo-go" href="<?php echo esc_url( $p['url'] ); ?>" target="_blank" rel="sponsored noopener nofollow"><?php echo esc_html( $p['cta'] ); ?> →</a><?php endif; ?>
		</div>
	</aside>
	<script>
	(() => {
		const tab = document.querySelector('.sv-promo-tab'), box = document.getElementById('sv-promo');
		const set = (open) => { box.hidden = false; requestAnimationFrame(() => box.classList.toggle('is-open', open)); tab.setAttribute('aria-expanded', open); if (!open) setTimeout(() => { if (!box.classList.contains('is-open')) box.hidden = true; }, 350); };
		tab.addEventListener('click', () => set(!box.classList.contains('is-open')));
		box.querySelector('.sv-promo-x').addEventListener('click', () => set(false));
		document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
		box.querySelector('[data-code]').addEventListener('click', async (e) => {
			const b = e.currentTarget; try { await navigator.clipboard.writeText(b.dataset.code); b.textContent = '✓ Zkopírováno'; } catch (err) { getSelection().selectAllChildren(b.previousElementSibling); }
		});
	})();
	</script>
	<?php
} );
