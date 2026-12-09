<?php
/** Redakce: všichni autoři s publikovaným obsahem (seřazení podle počtu), kromě skrytých v profilu. */
global $wpdb;
$rows = $wpdb->get_results( "SELECT post_author AS id, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','osetin_recipe') GROUP BY post_author ORDER BY n DESC" );
$team = [];
foreach ( $rows as $row ) {
	if ( get_user_meta( (int) $row->id, 'sv_hide_team', true ) ) {
		continue;
	}
	$a = sousvide_author( (int) $row->id );
	if ( $a ) {
		$team[] = $a;
	}
}
if ( ! $team ) {
	return;
}
$plural = static fn( int $n, string $one, string $few, string $many ): string => $n . ' ' . ( 1 === $n ? $one : ( $n >= 2 && $n <= 4 ? $few : $many ) );
?>
<section <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-team' ] ); ?>>
	<?php foreach ( $team as $a ) : ?>
		<a class="sv-team-card" href="<?php echo esc_url( $a['url'] ); ?>">
			<?php echo get_avatar( $a['id'], 240, '', $a['name'], [ 'loading' => 'lazy' ] ); ?>
			<b><?php echo esc_html( $a['name'] ); ?></b>
			<?php if ( $a['job'] ) : ?><span class="sv-team-job"><?php echo esc_html( $a['job'] ); ?></span><?php endif; ?>
			<?php if ( $a['short'] ) : ?><p><?php echo esc_html( $a['short'] ); ?></p><?php endif; ?>
			<small><?php echo esc_html( implode( ' · ', array_filter( [ $a['recipes'] ? $plural( $a['recipes'], 'recept', 'recepty', 'receptů' ) : '', $a['posts'] ? $plural( $a['posts'], 'článek', 'články', 'článků' ) : '' ] ) ) ); ?></small>
		</a>
	<?php endforeach; ?>
</section>
