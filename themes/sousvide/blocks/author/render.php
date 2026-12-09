<?php
/**
 * Stránka autora. section=profile: fotka, jméno, specializace, bio, sítě, počty.
 * section=other: druhý typ obsahu (články, pokud hlavní výpis jsou recepty).
 */
$a = sousvide_author( (int) get_queried_object_id() );
if ( ! $a ) {
	return;
}
$plural = static fn( int $n, string $one, string $few, string $many ): string => $n . ' ' . ( 1 === $n ? $one : ( $n >= 2 && $n <= 4 ? $few : $many ) );
$main   = $a['recipes'] ? 'osetin_recipe' : 'post';

if ( 'other' === $attributes['section'] ) {
	if ( 'osetin_recipe' !== $main || ! $a['posts'] || is_paged() ) {
		return;
	}
	$q = new WP_Query( [ 'author' => $a['id'], 'post_type' => 'post', 'posts_per_page' => 6, 'no_found_rows' => true, 'ignore_sticky_posts' => true ] );
	?>
	<section <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-author-other' ] ); ?>>
		<h2>Články</h2>
		<div class="sv-articles"><ul class="wp-block-post-template">
		<?php while ( $q->have_posts() ) : $q->the_post(); ?>
			<li class="sv-article-card">
				<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'sv-card', [ 'loading' => 'lazy', 'style' => 'aspect-ratio:16/10;object-fit:cover;width:100%;height:auto;border-radius:16px' ] ); ?></a>
				<h3 class="wp-block-post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
				<p class="has-muted-color"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
			</li>
		<?php endwhile; wp_reset_postdata(); ?>
		</ul></div>
		<h2 style="margin-top:56px">Recepty</h2>
	</section>
	<?php
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-author' ] ); ?>>
	<div class="sv-author-photo"><?php echo get_avatar( $a['id'], 320, '', $a['name'], [ 'loading' => 'eager' ] ); ?></div>
	<div class="sv-author-main">
		<nav class="sv-crumbs"><a href="/">Úvod</a> › Autoři</nav>
		<h1><?php echo esc_html( $a['name'] ); ?></h1>
		<?php if ( $a['job'] ) : ?><p class="sv-author-job"><?php echo esc_html( $a['job'] ); ?></p><?php endif; ?>
		<p class="sv-author-stats">
			<?php
			$parts = [];
			if ( $a['recipes'] ) {
				$parts[] = $plural( $a['recipes'], 'recept', 'recepty', 'receptů' );
			}
			if ( $a['posts'] ) {
				$parts[] = $plural( $a['posts'], 'článek', 'články', 'článků' );
			}
			echo esc_html( implode( ' · ', $parts ) );
			?>
		</p>
		<?php if ( $a['bio'] ) : ?><div class="sv-author-bio"><?php echo wpautop( esc_html( $a['bio'] ) ); ?></div><?php elseif ( $a['short'] ) : ?><div class="sv-author-bio"><p><?php echo esc_html( $a['short'] ); ?></p></div><?php endif; ?>
		<?php if ( $a['social'] ) : ?>
			<ul class="sv-author-social">
				<?php foreach ( $a['social'] as $label => $url ) : ?>
					<li><a class="sv-chip" href="<?php echo esc_url( $url ); ?>" rel="me noopener" target="_blank"><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
<?php if ( 'post' === $main && ! $a['recipes'] ) : ?><h2 class="sv-author-h">Články</h2><?php endif; ?>
