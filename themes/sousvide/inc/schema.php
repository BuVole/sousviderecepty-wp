<?php
/**
 * Strukturovaná data Recipe (JSON-LD) pro Google.
 * Nahrazuje výstup šablony Neptune (osetin_generate_google_meta), aby se zachovaly rich results.
 */

defined( 'ABSPATH' ) || exit;

/** „24 hodin 45 minut“ → „PT24H45M“ */
function sousvide_iso_duration( string $text ): ?string {
	$m = sousvide_parse_minutes( $text );
	if ( $m <= 0 ) {
		return null;
	}
	$h = intdiv( $m, 60 );
	$r = $m % 60;
	return 'PT' . ( $h ? $h . 'H' : '' ) . ( $r ? $r . 'M' : '' );
}

function sousvide_recipe_schema( int $post_id ): array {
	$r    = sousvide_recipe( $post_id );
	$post = get_post( $post_id );

	$images = [];
	foreach ( [ 'full', 'sv-hero', 'sv-card' ] as $size ) {
		$u = get_the_post_thumbnail_url( $post_id, $size );
		if ( $u && ! in_array( $u, $images, true ) ) {
			$images[] = $u;
		}
	}

	$desc = wp_strip_all_tags( $r['quick'] ?: $r['sub_title'] ?: get_the_excerpt( $post_id ) );

	$data = [
		'@context'      => 'https://schema.org',
		'@type'         => 'Recipe',
		'name'          => get_the_title( $post_id ),
		'url'           => get_permalink( $post_id ),
		'image'         => $images,
		'description'   => $desc,
		'datePublished' => get_the_date( 'c', $post_id ),
		'dateModified'  => get_the_modified_date( 'c', $post_id ),
		'author'        => [ '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $post->post_author ), 'url' => get_author_posts_url( $post->post_author ) ],
		'recipeYield'   => $r['serves_text'] ?: null,
		'prepTime'      => sousvide_iso_duration( $r['prep'] ),
		'cookTime'      => sousvide_iso_duration( $r['sv_text'] ),
		'totalTime'     => sousvide_iso_duration( $r['total'] ),
	];

	$main = sousvide_main_category( $post_id );
	if ( $main ) {
		$data['recipeCategory'] = $main->name;
	}
	$cuisine = get_the_terms( $post_id, 'recipe_cuisine' );
	if ( $cuisine && ! is_wp_error( $cuisine ) ) {
		$data['recipeCuisine'] = $cuisine[0]->name;
	}
	$tags = get_the_terms( $post_id, 'post_tag' );
	$kw   = [ 'sous vide' ];
	if ( $tags && ! is_wp_error( $tags ) ) {
		foreach ( array_slice( $tags, 0, 8 ) as $t ) {
			$kw[] = $t->name;
		}
	}
	$data['keywords'] = implode( ', ', array_unique( $kw ) );

	$ingredients = [];
	foreach ( $r['ingredients'] as $i ) {
		if ( ! empty( $i['separator'] ) ) {
			continue;
		}
		$name = is_object( $i['ingredient_obj'] ?? null ) ? $i['ingredient_obj']->name : ( $i['ingredient_name'] ?? '' );
		$line = trim( ( $i['ingredient_amount'] ?? '' ) . ' ' . $name );
		if ( $line ) {
			$ingredients[] = $line;
		}
	}
	if ( $ingredients ) {
		$data['recipeIngredient'] = $ingredients;
	}

	$steps = [];
	foreach ( $r['steps'] as $n => $s ) {
		$text = trim( wp_strip_all_tags( $s['step_description'] ?? '' ) );
		if ( ! $text ) {
			continue;
		}
		$step = [ '@type' => 'HowToStep', 'text' => $text, 'url' => get_permalink( $post_id ) . '#krok-' . ( $n + 1 ) ];
		if ( ! empty( $s['step_title'] ) ) {
			$step['name'] = $s['step_title'];
		}
		if ( ! empty( $s['step_images'][0]['url'] ) ) {
			$step['image'] = $s['step_images'][0]['url'];
		}
		$steps[] = $step;
	}
	if ( $steps ) {
		$data['recipeInstructions'] = $steps;
	}

	$map = [ 'kalorie' => 'calories', 'energie' => 'calories', 'calories' => 'calories', 'bílkoviny' => 'proteinContent', 'protein' => 'proteinContent', 'tuky' => 'fatContent', 'tuk' => 'fatContent', 'fat' => 'fatContent', 'sacharidy' => 'carbohydrateContent', 'carbs' => 'carbohydrateContent', 'cukry' => 'sugarContent', 'vláknina' => 'fiberContent', 'sůl' => 'sodiumContent' ];
	$nut = [];
	foreach ( $r['nutritions'] as $n ) {
		$key = $n['google_rich_meta_field'] ?? ( $map[ mb_strtolower( trim( $n['nutrition_name'] ?? '' ) ) ] ?? null );
		if ( $key && ! empty( $n['nutrition_value'] ) ) {
			$nut[ $key ] = $n['nutrition_value'];
		}
	}
	if ( $nut ) {
		$data['nutrition'] = [ '@type' => 'NutritionInformation' ] + $nut;
	}

	return array_filter( $data, fn( $v ) => null !== $v && '' !== $v && [] !== $v );
}

add_action( 'wp_head', function () {
	if ( ! is_singular( 'osetin_recipe' ) ) {
		return;
	}
	$json = wp_json_encode( sousvide_recipe_schema( get_queried_object_id() ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	echo '<script type="application/ld+json">' . str_replace( '</', '<\/', $json ) . "</script>\n";
} );
