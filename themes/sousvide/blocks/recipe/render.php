<?php
/**
 * Blok „Recept“ – vykresluje se na serveru, interaktivitu (porce, časovače, režim vaření)
 * přidává Interactivity API ve view.js.
 *
 * @var WP_Block $block
 */

$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $post_id || 'osetin_recipe' !== get_post_type( $post_id ) ) {
	return;
}

$r     = sousvide_recipe( $post_id );
$title = get_the_title( $post_id );
$main  = sousvide_main_category( $post_id );
$cuis  = get_the_terms( $post_id, 'recipe_cuisine' );
$steps = array_values( array_filter( $r['steps'], fn( $s ) => ! empty( $s['step_description'] ) || ! empty( $s['step_title'] ) ) );
$base  = $r['serves'];

/** Zvýrazní teploty a časy v textu kroku (jen mimo HTML značky). */
$highlight = static function ( string $html ): string {
	return preg_replace(
		'/(\d+(?:[.,]\d+)?\s?°\s?C|\d+(?:[–-]\d+)?\s?(?:hodin[auy]?|hodiny|minut[ay]?|sekund[ay]?|h\b|min\b))(?![^<]*>)/u',
		'<mark>$1</mark>',
		$html
	);
};

$context = [
	'servings' => $base,
	'base'     => $base,
	'cook'     => false,
	'step'     => 0,
	'steps'    => count( $steps ),
	'lockOk'   => null,
	'bodyVisible' => false,
	'copied'   => false,
	'likes'    => sousvide_likes( $post_id ),
	'liked'    => false,
	'likeId'   => $post_id,
	'likeUrl'  => rest_url( 'sousvide/v1/like/' . $post_id ),
];
?>
<article <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-recipe' ] ); ?>
	data-wp-interactive="sousvide/recipe"
	<?php echo wp_interactivity_data_wp_context( $context ); ?>
	data-wp-on-window--keydown="actions.onKey">

	<header class="sv-r-head">
		<nav class="sv-crumbs" aria-label="Drobečková navigace">
			<a href="<?php echo esc_url( get_post_type_archive_link( 'osetin_recipe' ) ); ?>">Recepty</a>
			<?php if ( $main ) : ?> › <a href="<?php echo esc_url( get_term_link( $main ) ); ?>"><?php echo esc_html( $main->name ); ?></a><?php endif; ?>
			<?php if ( $cuis && ! is_wp_error( $cuis ) ) : ?> › <a href="<?php echo esc_url( get_term_link( $cuis[0] ) ); ?>"><?php echo esc_html( $cuis[0]->name ); ?> kuchyně</a><?php endif; ?>
		</nav>
		<h1 class="sv-r-title"><?php echo esc_html( $title ); ?></h1>
		<?php $sv_author = sousvide_author( (int) get_post_field( 'post_author', $post_id ) ); if ( $sv_author ) : ?>
			<p class="sv-r-by"><a href="<?php echo esc_url( $sv_author['url'] ); ?>" rel="author"><?php echo get_avatar( $sv_author['id'], 28, '', '', [ 'loading' => 'eager' ] ); ?><span>Recept: <b><?php echo esc_html( $sv_author['name'] ); ?></b></span></a></p>
		<?php endif; ?>
		<?php if ( $r['sub_title'] ) : ?><p class="sv-r-sub"><?php echo esc_html( $r['sub_title'] ); ?></p><?php endif; ?>
		<div class="sv-r-actions">
			<a class="sv-btn" href="#postup">↓ Přejít na recept</a>
			<?php if ( $steps ) : ?><button type="button" class="sv-btn sv-btn--ghost" data-wp-on--click="actions.openCook">▶ Režim vaření</button><?php endif; ?>
			<button type="button" class="sv-btn sv-btn--ghost sv-like" aria-pressed="false" data-wp-init="callbacks.initLike" data-wp-bind--aria-pressed="context.liked" data-wp-on--click="actions.like" aria-label="Líbí se mi"><span class="sv-like-i" aria-hidden="true">♥</span> <span data-wp-text="context.likes"><?php echo (int) sousvide_likes( $post_id ); ?></span></button>
			<?php $sv_cc = (int) get_comments_number( $post_id ); if ( $sv_cc || comments_open( $post_id ) ) : ?><a class="sv-btn sv-btn--ghost sv-ccount" href="#komentare"><span aria-hidden="true">💬</span> <?php echo $sv_cc ? esc_html( $sv_cc ) : 'Komentovat'; ?><span class="screen-reader-text"> komentářů</span></a><?php endif; ?>
			<button type="button" class="sv-btn sv-btn--ghost" data-wp-on--click="actions.print">Tisk</button>
			<button type="button" class="sv-btn sv-btn--ghost" data-wp-on--click="actions.share">Sdílet</button>
		</div>
	</header>

	<?php if ( has_post_thumbnail( $post_id ) ) : ?>
		<figure class="sv-r-hero" style="margin-top:26px">
			<?php echo get_the_post_thumbnail( $post_id, 'sv-hero', [ 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(max-width: 1250px) 100vw, 1200px', 'alt' => esc_attr( $title ) ] ); ?>
		</figure>
	<?php endif; ?>

	<?php
	$sv_ico = static function ( string $k ): string {
		$p = [
			'temp'  => '<path d="M14 14.8V4a2 2 0 1 0-4 0v10.8a4 4 0 1 0 4 0Z"/><path d="M12 9v7"/>',
			'time'  => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M10 2h4"/>',
			'prep'  => '<path d="M4 20 15.5 8.5M14 4l6 6-3.5 3.5-6-6z"/>',
			'total' => '<path d="M6 2h12M6 22h12M7 2c0 5 5 6 5 10s-5 5-5 10M17 2c0 5-5 6-5 10s5 5 5 10"/>',
			'serve' => '<path d="M3 12h18M5 12a7 7 0 0 1 14 0M12 5V3M2 16h20"/>',
			'diff'  => '<path d="M4 18a8 8 0 1 1 16 0"/><path d="m12 18 4-6"/>',
		][ $k ];
		return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
	};
	$sv_level = (int) array_search( $r['difficulty'], [ 1 => 'Snadná', 2 => 'Střední', 3 => 'Náročná' ], true );
	$sv_more  = array_filter( [
		'prep'  => [ 'Příprava', $r['prep'] ],
		'total' => [ 'Celkem', $r['total'] ],
		'serve' => [ 'Porce', $r['serves_text'] ],
		'diff'  => [ 'Obtížnost', $r['difficulty'] ],
	], static fn( $i ) => '' !== (string) $i[1] );
	?>
	<div class="sv-svcard<?php echo has_post_thumbnail( $post_id ) ? '' : ' sv-svcard--flat'; ?>">
		<?php if ( $r['temp_text'] || $r['sv_text'] ) : ?>
		<div class="sv-sv-main">
			<?php if ( $r['temp_text'] ) : ?><div class="sv-stat"><?php echo $sv_ico( 'temp' ); // phpcs:ignore ?><small>Teplota lázně</small><b><?php echo esc_html( $r['temp'] ? sousvide_format_temp( $r['temp'] ) : $r['temp_text'] ); ?></b></div><?php endif; ?>
			<?php if ( $r['sv_text'] ) : ?><div class="sv-stat"><?php echo $sv_ico( 'time' ); // phpcs:ignore ?><small>Čas v lázni</small><b><?php echo esc_html( $r['sv_text'] ); ?></b></div><?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ( $sv_more ) : ?>
		<div class="sv-sv-more">
			<?php foreach ( $sv_more as $k => $i ) : ?>
			<div class="sv-stat"><?php echo $sv_ico( $k ); // phpcs:ignore ?><small><?php echo esc_html( $i[0] ); ?></small><b><?php echo esc_html( $i[1] ); ?><?php if ( 'diff' === $k && $sv_level ) : ?><span class="sv-dots" data-l="<?php echo $sv_level; ?>" aria-hidden="true"><i></i><i></i><i></i></span><?php endif; ?></b></div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>

	<div class="sv-intro">
		<div class="sv-quick"><?php echo wp_kses_post( $r['quick'] ); ?></div>
		<?php
		// Věcné poznámky podle teploty a času tohoto receptu (jen u receptů s vodní lázní).
		$sv_notes = [];
		if ( $r['temp'] ) {
			$sv_notes[] = 'Lázeň drží přesně ' . sousvide_format_temp( $r['temp'] ) . ', takže je jídlo hotové stejně od kraje ke kraji.';
		}
		if ( $r['sv_minutes'] ) {
			$sv_notes[] = 'Sáček vkládejte až do nahřáté lázně, čas ' . $r['sv_text'] . ' se počítá od vložení.';
		}
		if ( $r['temp'] && $r['temp'] <= 70 ) {
			$sv_notes[] = 'Šťávu ze sáčku nevylévejte, je to dobrý základ omáčky.';
		}
		if ( $sv_notes ) :
			?>
		<aside class="sv-why"><b>Na co myslet</b><ul><?php foreach ( $sv_notes as $note ) : ?><li><?php echo esc_html( $note ); ?></li><?php endforeach; ?></ul></aside>
		<?php endif; ?>
	</div>

	<div class="sv-r-body" id="postup">
		<?php if ( $r['ingredients'] ) : ?>
		<aside class="sv-ing" aria-labelledby="sv-ing-h">
			<h2 id="sv-ing-h">Ingredience</h2>
			<?php if ( $base ) : ?>
				<div class="sv-servings">
					<button type="button" aria-label="Méně porcí" data-wp-on--click="actions.less">−</button>
					<span aria-live="polite"><span data-wp-text="context.servings"><?php echo (int) $base; ?></span> porcí</span>
					<button type="button" aria-label="Více porcí" data-wp-on--click="actions.more">+</button>
				</div>
			<?php endif; ?>
			<ul class="sv-ing-list">
				<?php foreach ( $r['ingredients'] as $i ) :
					$name = is_object( $i['ingredient_obj'] ?? null ) ? $i['ingredient_obj']->name : ( $i['ingredient_name'] ?? '' );
					if ( ! empty( $i['separator'] ) ) : ?>
						<li class="sep"><?php echo esc_html( $name ); ?></li>
					<?php continue; endif;
					$amount = (string) ( $i['ingredient_amount'] ?? '' );
					if ( '' === trim( (string) $name ) && ! preg_match( '/^\s*[\d½¼¾]/u', $amount ) ) {
						// Celý text suroviny je zapsaný v poli „množství“ – zobrazíme ho jako název.
						[ $name, $amount ] = [ $amount, '' ];
					}
					$parsed = ( $base && preg_match( '/\d|[½¼¾⅓⅔⅛]/u', $amount ) ) ? [ 't' => $amount ] : null;
					?>
					<li><label><input type="checkbox">
						<span class="amt"<?php if ( $parsed ) { echo ' ' . wp_interactivity_data_wp_context( $parsed ) . ' data-wp-text="state.amount"'; } ?>><?php echo esc_html( $amount ); ?></span>
						<span><?php echo esc_html( $name ); ?><?php if ( ! empty( $i['ingredient_note'] ) ) : ?><span class="note"><?php echo esc_html( $i['ingredient_note'] ); ?></span><?php endif; ?></span>
					</label></li>
				<?php endforeach; ?>
			</ul>
			<button type="button" class="sv-btn sv-btn--ghost" data-wp-on--click="actions.copyList" data-wp-text="state.copyLabel">Kopírovat nákupní seznam</button>
			<?php echo sousvide_banner_for( 'box', 'recipe', wp_get_post_categories( $post_id ) ); // phpcs:ignore ?>
		</aside>
		<?php endif; ?>

		<section class="sv-steps" aria-labelledby="sv-steps-h">
			<h2 id="sv-steps-h">Postup</h2>
			<ol>
				<?php foreach ( $steps as $n => $s ) :
					$secs = sousvide_parse_minutes( (string) ( $s['step_duration'] ?? '' ) ) * 60;
					$is_sv = (bool) preg_match( '/sous\s?vide|lázn|lázeň|vodní/iu', ( $s['step_title'] ?? '' ) );
					?>
					<li id="krok-<?php echo $n + 1; ?>" class="<?php echo $is_sv ? 'is-sv' : ''; ?>">
						<div class="sv-num" aria-hidden="true"><?php echo $n + 1; ?></div>
						<div>
							<h3><?php echo esc_html( $s['step_title'] ?: 'Krok ' . ( $n + 1 ) ); ?>
								<?php if ( $secs ) : ?>
									<button type="button" class="sv-timer"
										<?php echo wp_interactivity_data_wp_context( [ 'id' => $n, 'secs' => $secs, 'left' => $secs, 'running' => false, 'done' => false, 'label' => $s['step_duration'] ] ); ?>
										data-wp-on--click="actions.toggleTimer"
										data-wp-class--is-running="context.running"
										data-wp-text="state.timerLabel"
										aria-label="Spustit časovač">⏱ <?php echo esc_html( $s['step_duration'] ); ?></button>
								<?php endif; ?>
							</h3>
							<?php echo $highlight( wp_kses_post( wpautop( $s['step_description'] ?? '' ) ) ); ?>
							<?php if ( ! empty( $s['step_has_images'] ) && ! empty( $s['step_images'] ) && is_array( $s['step_images'] ) ) : ?>
								<div class="sv-step-imgs">
									<?php foreach ( $s['step_images'] as $img ) :
										$iid = is_array( $img ) ? ( $img['ID'] ?? 0 ) : (int) $img;
										if ( $iid ) {
											echo wp_get_attachment_image( $iid, 'sv-card', false, [ 'loading' => 'lazy', 'alt' => '' ] );
										}
									endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>

			<?php if ( $r['nutritions'] ) : ?>
				<div class="sv-nut" style="margin-top:20px">
					<h2>Nutriční hodnoty</h2>
					<dl>
						<?php foreach ( $r['nutritions'] as $nu ) : if ( empty( $nu['nutrition_value'] ) ) { continue; } ?>
							<div><dt><?php echo esc_html( $nu['nutrition_name'] ?? '' ); ?></dt><dd><?php echo esc_html( $nu['nutrition_value'] ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</div>
			<?php endif; ?>
		</section>
	</div>

	<a class="sv-btn sv-jump" href="#postup" data-wp-bind--hidden="context.bodyVisible" data-wp-init="callbacks.watchBody">↓ Na recept</a>

	<?php if ( $steps ) : ?>
	<div class="sv-cook" role="dialog" aria-modal="true" aria-label="Režim vaření" hidden data-wp-bind--hidden="!context.cook">
		<div class="sv-cook-top">
			<b><?php echo esc_html( $title ); ?></b>
			<small data-wp-text="state.lockLabel"></small>
			<button type="button" class="sv-theme-toggle" aria-label="Zavřít režim vaření" data-wp-on--click="actions.closeCook">✕</button>
		</div>
		<div class="sv-cook-main">
			<?php foreach ( $steps as $n => $s ) : ?>
				<div class="sv-cook-step" <?php echo wp_interactivity_data_wp_context( [ 'i' => $n ] ); ?> data-wp-bind--hidden="!state.isCurrent" <?php echo $n ? 'hidden' : ''; ?>>
					<p class="sv-eyebrow" style="font-size:14px">Krok <?php echo $n + 1; ?> z <?php echo count( $steps ); ?><?php echo ! empty( $s['step_duration'] ) ? ' · ' . esc_html( $s['step_duration'] ) : ''; ?></p>
					<h2><?php echo esc_html( $s['step_title'] ?: 'Krok ' . ( $n + 1 ) ); ?></h2>
					<?php echo $highlight( wp_kses_post( wpautop( $s['step_description'] ?? '' ) ) ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="sv-cook-bot">
			<button type="button" class="sv-btn sv-btn--ghost" data-wp-on--click="actions.prev" data-wp-bind--disabled="state.isFirst">← Zpět</button>
			<div class="sv-dots" aria-hidden="true">
				<?php foreach ( $steps as $n => $s ) : ?><i <?php echo wp_interactivity_data_wp_context( [ 'i' => $n ] ); ?> data-wp-class--on="state.isCurrent"></i><?php endforeach; ?>
			</div>
			<button type="button" class="sv-btn" data-wp-on--click="actions.next" data-wp-text="state.nextLabel">Další krok →</button>
		</div>
	</div>
	<?php endif; ?>
</article>
