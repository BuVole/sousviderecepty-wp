<?php
/**
 * Autoři: fotka, specializace a krátké bio v profilu uživatele, stránka autora, box autora u obsahu.
 * Sociální sítě se berou z polí Yoast SEO v profilu (Facebook, Instagram, LinkedIn…), Yoast je dává do schema „sameAs“.
 */

/** Pole v profilu uživatele. */
function sousvide_author_fields( WP_User $user ): void {
	wp_enqueue_media();
	$img = (int) get_user_meta( $user->ID, 'sv_avatar', true );
	?>
	<h2>Profil autora na webu</h2>
	<p>Zobrazuje se na stránce autora (<a href="<?php echo esc_url( get_author_posts_url( $user->ID ) ); ?>" target="_blank">otevřít</a>) a pod každým receptem a článkem. Google ocení skutečné jméno, fotku a pár vět o zkušenostech.</p>
	<table class="form-table" role="presentation">
		<tr><th>Fotka autora</th><td>
			<div id="sv-av-prev" style="margin-bottom:8px"><?php echo $img ? wp_get_attachment_image( $img, [ 120, 120 ], false, [ 'style' => 'border-radius:50%;width:120px;height:120px;object-fit:cover' ] ) : ''; ?></div>
			<input type="hidden" name="sv_avatar" id="sv-av" value="<?php echo esc_attr( $img ?: '' ); ?>">
			<button type="button" class="button" id="sv-av-pick">Vybrat fotku</button>
			<button type="button" class="button-link-delete" id="sv-av-del" style="margin-left:8px">Odebrat</button>
			<p class="description">Čtvercová fotka obličeje, ideálně aspoň 400 × 400 px.</p>
		</td></tr>
		<tr><th><label for="sv-job">Specializace</label></th><td>
			<input class="regular-text" id="sv-job" name="sv_job" value="<?php echo esc_attr( get_user_meta( $user->ID, 'sv_job', true ) ); ?>" placeholder="Např. Autorka receptů, kuchařka">
		</td></tr>
		<tr><th><label for="sv-short">Krátké představení</label></th><td>
			<textarea id="sv-short" name="sv_short" rows="2" class="large-text" placeholder="1–2 věty pod recepty a články"><?php echo esc_textarea( get_user_meta( $user->ID, 'sv_short', true ) ); ?></textarea>
			<p class="description">Delší bio pište do pole „Biografické údaje“ výše – zobrazí se na stránce autora.</p>
		</td></tr>
		<tr><th>Stránka O nás</th><td>
			<label><input type="checkbox" name="sv_hide_team" value="1" <?php checked( (bool) get_user_meta( $user->ID, 'sv_hide_team', true ) ); ?>> Nezobrazovat v redakci na stránce O nás</label>
		</td></tr>
	</table>
	<script>
	jQuery(function($){
		let frame;
		$('#sv-av-pick').on('click', function(e){ e.preventDefault();
			frame = frame || wp.media({ title: 'Fotka autora', library: { type: 'image' }, multiple: false });
			frame.off('select').on('select', function(){ const a = frame.state().get('selection').first().toJSON();
				$('#sv-av').val(a.id); $('#sv-av-prev').html('<img src="'+(a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url)+'" style="border-radius:50%;width:120px;height:120px;object-fit:cover">'); });
			frame.open(); });
		$('#sv-av-del').on('click', function(e){ e.preventDefault(); $('#sv-av').val(''); $('#sv-av-prev').empty(); });
	});
	</script>
	<?php
}
add_action( 'show_user_profile', 'sousvide_author_fields' );
add_action( 'edit_user_profile', 'sousvide_author_fields' );

function sousvide_author_save( int $user_id ): void {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	check_admin_referer( 'update-user_' . $user_id );
	update_user_meta( $user_id, 'sv_avatar', absint( $_POST['sv_avatar'] ?? 0 ) ?: '' );
	update_user_meta( $user_id, 'sv_job', sanitize_text_field( wp_unslash( $_POST['sv_job'] ?? '' ) ) );
	update_user_meta( $user_id, 'sv_hide_team', empty( $_POST['sv_hide_team'] ) ? '' : '1' );
	update_user_meta( $user_id, 'sv_short', sanitize_textarea_field( wp_unslash( $_POST['sv_short'] ?? '' ) ) );
}
add_action( 'personal_options_update', 'sousvide_author_save' );
add_action( 'edit_user_profile_update', 'sousvide_author_save' );

/** Nahraná fotka místo Gravataru (všude: web, administrace, Yoast schema). */
add_filter( 'pre_get_avatar_data', function ( $args, $id_or_email ) {
	$uid = 0;
	if ( is_numeric( $id_or_email ) ) {
		$uid = (int) $id_or_email;
	} elseif ( $id_or_email instanceof WP_User ) {
		$uid = $id_or_email->ID;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$uid = (int) $id_or_email->post_author;
	} elseif ( $id_or_email instanceof WP_Comment ) {
		$uid = (int) $id_or_email->user_id;
	}
	$img = $uid ? (int) get_user_meta( $uid, 'sv_avatar', true ) : 0;
	if ( $img && ( $src = wp_get_attachment_image_url( $img, (int) $args['size'] > 150 ? 'medium' : 'thumbnail' ) ) ) {
		$args['url']          = $src;
		$args['found_avatar'] = true;
	}
	return $args;
}, 10, 2 );

/** Údaje autora pro šablonu. */
function sousvide_author( int $uid ): array {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return [];
	}
	$social = [];
	$labels = [ 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest', 'tiktok' => 'TikTok', 'twitter' => 'X', 'wikipedia' => 'Wikipedie' ];
	foreach ( $labels as $key => $label ) {
		$v = trim( (string) get_user_meta( $uid, $key, true ) );
		if ( '' === $v ) {
			continue;
		}
		if ( 'twitter' === $key && ! str_starts_with( $v, 'http' ) ) {
			$v = 'https://x.com/' . ltrim( $v, '@' );
		}
		$social[ $label ] = $v;
	}
	if ( $u->user_url ) {
		$social = [ 'Web' => $u->user_url ] + $social;
	}
	return [
		'id'      => $uid,
		'name'    => $u->display_name,
		'url'     => get_author_posts_url( $uid ),
		'job'     => (string) get_user_meta( $uid, 'sv_job', true ),
		'short'   => (string) get_user_meta( $uid, 'sv_short', true ),
		'bio'     => (string) get_user_meta( $uid, 'description', true ),
		'social'  => $social,
		'recipes' => (int) count_user_posts( $uid, 'osetin_recipe', true ),
		'posts'   => (int) count_user_posts( $uid, 'post', true ),
	];
}

/** Na stránce autora výpis receptů (nebo článků, pokud recepty nemá). */
add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_author() ) {
		return;
	}
	$uid = (int) ( $q->get( 'author' ) ?: ( get_user_by( 'slug', $q->get( 'author_name' ) )->ID ?? 0 ) );
	$q->set( 'post_type', $uid && count_user_posts( $uid, 'osetin_recipe', true ) ? 'osetin_recipe' : 'post' );
	$q->set( 'posts_per_page', 24 );
} );

/** Yoast: specializace do schema Person, jen skutečné obsahové stránky autorů v indexu. */
add_filter( 'wpseo_schema_person', function ( $data, $context = null ) {
	$uid = $context->indexable->object_id ?? 0;
	if ( ! $uid && is_author() ) {
		$uid = (int) get_queried_object_id();
	}
	if ( $uid && ( $job = get_user_meta( $uid, 'sv_job', true ) ) ) {
		$data['jobTitle'] = $job;
	}
	return $data;
}, 10, 2 );
add_filter( 'wpseo_robots_array', function ( $robots ) {
	if ( is_author() ) {
		$a = sousvide_author( (int) get_queried_object_id() );
		if ( get_option( 'blog_public' ) && $a && $a['recipes'] + $a['posts'] > 0 ) {
			$robots['index'] = 'index';
		}
	}
	return $robots;
} );
