<?php
/** Box „O autorovi“ pod receptem nebo článkem. */
$post = get_post( (int) ( $block->context['postId'] ?? get_the_ID() ) );
$a    = $post ? sousvide_author( (int) $post->post_author ) : [];
if ( ! $a ) {
	return;
}
$label = 'osetin_recipe' === $post->post_type ? 'Recept připravil(a)' : 'Článek napsal(a)';
?>
<aside <?php echo get_block_wrapper_attributes( [ 'class' => 'sv-author-box' ] ); ?>>
	<a href="<?php echo esc_url( $a['url'] ); ?>" class="sv-author-box-photo" tabindex="-1" aria-hidden="true"><?php echo get_avatar( $a['id'], 96, '', '', [ 'loading' => 'lazy' ] ); ?></a>
	<div>
		<small><?php echo esc_html( $label ); ?></small>
		<a class="sv-author-box-name" href="<?php echo esc_url( $a['url'] ); ?>" rel="author"><?php echo esc_html( $a['name'] ); ?></a>
		<?php if ( $a['job'] ) : ?><span class="sv-author-box-job"><?php echo esc_html( $a['job'] ); ?></span><?php endif; ?>
		<?php if ( $a['short'] ) : ?><p><?php echo esc_html( $a['short'] ); ?></p><?php endif; ?>
		<a class="sv-author-box-more" href="<?php echo esc_url( $a['url'] ); ?>">Další <?php echo $a['recipes'] ? 'recepty' : 'články'; ?> autora →</a>
	</div>
</aside>
