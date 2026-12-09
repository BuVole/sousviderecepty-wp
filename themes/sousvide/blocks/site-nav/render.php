<?php
/**
 * Hlavička: logo, menu s rozbalovacím panelem „Recepty“, hledání, přepínač režimu, mobilní menu.
 * Počty receptů se berou z kategorií (cache 12 h).
 */

$cats = get_transient( 'sv_nav_cats' );
if ( false === $cats ) {
	$cats = [];
	foreach ( [ 'hovezi-maso' => '🥩', 'veprove-maso' => '🐖', 'drubez' => '🍗', 'ryby' => '🐟', 'zelenina' => '🥕', 'zverina-skopove-a-jehneci' => '🦌', 'vejce' => '🥚', 'dezerty' => '🍮' ] as $slug => $icon ) {
		$t = get_term_by( 'slug', $slug, 'category' );
		if ( $t ) {
			$cats[] = [ 'icon' => $icon, 'name' => preg_replace( '/,.*$/', '', $t->name ), 'url' => get_term_link( $t ), 'count' => (int) $t->count ];
		}
	}
	set_transient( 'sv_nav_cats', $cats, 12 * HOUR_IN_SECONDS );
}
$quick = [
	[ '⏱', 'Hotové do 1 hodiny', add_query_arg( 'cas', 'do-1h', get_post_type_archive_link( 'osetin_recipe' ) ) ],
	[ '🔥', 'Na gril', '/category/recepty/na-gril/' ],
	[ '🌱', 'Vegetariánské', '/category/recepty/vegetarianske/' ],
	[ '🥗', 'Low Carb', '/category/recepty/low-carb/' ],
	[ '🌾', 'Bez lepku', '/category/recepty/bez-lepku/' ],
	[ '🍲', 'Polévky', '/category/recepty/polevky/' ],
];
$path    = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
$current = static fn( string $u ): string => str_starts_with( $path, (string) wp_parse_url( $u, PHP_URL_PATH ) ) ? ' aria-current="page"' : '';
$in_recipes = is_post_type_archive( 'osetin_recipe' ) || is_singular( 'osetin_recipe' ) || ( is_category() && ! is_category( 'sous-vide' ) );
$table   = '/sous-vide-tabulka-teplot-a-casu/';
$articles = '/category/sous-vide/';
$fb      = 'https://www.facebook.com/groups/sousvidevareni';
$fb_icon = '<svg class="sv-fb" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M24 12a12 12 0 1 0-13.9 11.9v-8.4H7.1V12h3V9.4c0-3 1.8-4.7 4.5-4.7 1.3 0 2.7.2 2.7.2v3h-1.5c-1.5 0-2 .9-2 1.9V12h3.4l-.5 3.5h-2.9v8.4A12 12 0 0 0 24 12z"/></svg>';
$logo    = '<img src="' . esc_url( get_theme_file_uri( 'assets/img/logo.webp' ) ) . '?v=2" width="360" height="192" alt="Sous vide recepty">';
?>
<div <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-hbar' ] ); ?>
	data-wp-interactive="sousvide/nav"
	<?php echo wp_interactivity_data_wp_context( [ 'mega' => false, 'drawer' => false ] ); ?>
	data-wp-on-document--keydown="actions.onKey"
	data-wp-on-document--click="actions.outside">

	<a class="sv-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo $logo; // phpcs:ignore ?></a>

	<nav class="sv-menu" aria-label="Hlavní menu">
		<div class="sv-dd" data-wp-class--is-open="context.mega" data-wp-on--mouseenter="actions.hoverOpen" data-wp-on--mouseleave="actions.hoverClose">
			<button type="button" class="sv-menu-link<?php echo $in_recipes ? ' is-current' : ''; ?>" aria-haspopup="true" aria-expanded="false" aria-controls="sv-mega"
				data-wp-bind--aria-expanded="context.mega" data-wp-on--click="actions.toggleMega">Recepty</button>
			<div class="sv-mega" id="sv-mega" hidden data-wp-bind--hidden="!context.mega">
				<div>
					<h4>Podle suroviny</h4>
					<div class="sv-mega-cats">
						<?php foreach ( $cats as $c ) : ?>
							<a href="<?php echo esc_url( $c['url'] ); ?>"<?php echo $current( $c['url'] ); ?>><b aria-hidden="true"><?php echo $c['icon']; ?></b><span><?php echo esc_html( $c['name'] ); ?><small><?php echo (int) $c['count']; ?> receptů</small></span></a>
						<?php endforeach; ?>
					</div>
					<a class="sv-mega-all" href="<?php echo esc_url( get_post_type_archive_link( 'osetin_recipe' ) ); ?>">Všechny recepty →</a>
				</div>
				<div class="sv-mega-quick">
					<h4>Rychlý výběr</h4>
					<?php foreach ( $quick as [ $icon, $label, $url ] ) : ?>
						<a href="<?php echo esc_url( $url ); ?>"><span aria-hidden="true"><?php echo $icon; ?></span> <?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<a class="sv-menu-link sv-menu-table" href="<?php echo esc_url( $table ); ?>"<?php echo $current( $table ); ?>>Tabulka teplot</a>
		<a class="sv-menu-link" href="<?php echo esc_url( $articles ); ?>"<?php echo is_category( 'sous-vide' ) || is_singular( 'post' ) ? ' aria-current="page"' : ''; ?>>O sous vide</a>
		<a class="sv-menu-link sv-menu-fb" href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener" title="Facebooková skupina, kde si čtenáři radí s vařením sous vide"><?php echo $fb_icon; // phpcs:ignore ?>Komunita</a>
	</nav>

	<div class="sv-hright">
		<form class="sv-hsearch" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="sv-q">Hledat</label>
			<input id="sv-q" type="search" name="s" placeholder="Hledat recept…" value="<?php echo esc_attr( get_search_query() ); ?>">
			<button type="submit" aria-label="Hledat" data-wp-on--click="actions.searchBtn">⌕</button>
		</form>
		<button class="sv-theme-toggle" type="button" aria-label="Přepnout světlý / tmavý režim" data-wp-on--click="actions.toggleTheme">◐</button>
		<button class="sv-burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="sv-drawer" data-wp-bind--aria-expanded="context.drawer" data-wp-on--click="actions.toggleDrawer"><span></span></button>
	</div>

	<div class="sv-drawer" id="sv-drawer" hidden data-wp-bind--hidden="!context.drawer">
		<form class="sv-hsearch" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="search" name="s" placeholder="Hledat recept…" aria-label="Hledat recept">
			<button type="submit" aria-label="Hledat">⌕</button>
		</form>
		<a class="sv-drawer-table" href="<?php echo esc_url( $table ); ?>">🌡 Tabulka teplot a časů</a>
		<h4>Recepty podle suroviny</h4>
		<div class="sv-mega-cats">
			<?php foreach ( $cats as $c ) : ?>
				<a href="<?php echo esc_url( $c['url'] ); ?>"><b aria-hidden="true"><?php echo $c['icon']; ?></b><span><?php echo esc_html( $c['name'] ); ?><small><?php echo (int) $c['count']; ?></small></span></a>
			<?php endforeach; ?>
		</div>
		<a class="sv-mega-all" href="<?php echo esc_url( get_post_type_archive_link( 'osetin_recipe' ) ); ?>">Všechny recepty →</a>
		<h4>Rychlý výběr</h4>
		<div class="sv-drawer-quick">
			<?php foreach ( $quick as [ $icon, $label, $url ] ) : ?>
				<a class="sv-chip" href="<?php echo esc_url( $url ); ?>"><?php echo $icon . ' ' . esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>
		<a class="sv-drawer-link" href="<?php echo esc_url( $articles ); ?>">O sous vide – články a návody</a>
		<a class="sv-drawer-link sv-drawer-fb" href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener"><?php echo $fb_icon; // phpcs:ignore ?> Facebooková skupina – poraďte se s ostatními</a>
	</div>
</div>
