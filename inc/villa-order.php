<?php
/**
 * Villa order on the villas page (list, filter results and map).
 *
 * Each line is a distinctive word from the ENGLISH villa's name or address
 * (lowercase, no accents). The first English villa whose address or name
 * contains it takes that rank; French and Italian follow through their
 * Polylang link. Villas not matched come after, newest first.
 */

function plh_villa_ranking() {
	return [
		'acquamarina', //  1 Villa Acquamarina
		'arteviva',    //  2 Villa Arteviva
		'leucade',     //  3 Villa Leucade
		'maxine',      //  4 Masseria Maxine
		'exclusive',   //  5 Palazzo Cesare (exclusive use)
		'lazare',      //  6 Villa Lazare V.
		'alba',        //  7 Villa Alba
		'corte',       //  8 Masseria Corte Nia
		'georges',     //  9 Dimora Georges
		'java',        // 10 Villa Java C.
		'sognoblu',    // 11 Villa Sognoblu
		'campanella',  // 12 Casa Campanella
		'onirica',     // 13 Onirica's Apartment
		'marquis',     // 14 Marquis' Apartment
	];
}

/** Lowercase, accents removed, everything else turned into dashes. */
function plh_villa_order_key( $text ) {
	$text = strtolower( remove_accents( wp_strip_all_tags( (string) $text ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', '-', $text ), '-' );
}

/** Position of a villa in the ranking (any language), or null if unranked. */
function plh_villa_rank( $post_id ) {
	static $positions = null;
	if ( $positions === null ) {
		$positions = [];
		$args = [ 'post_type' => 'villa', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'ID', 'order' => 'ASC' ];
		if ( function_exists( 'pll_get_post' ) ) $args['lang'] = 'en';
		$villas = get_posts( $args );
		foreach ( array_values( plh_villa_ranking() ) as $i => $word ) {
			foreach ( $villas as $v ) {
				if ( isset( $positions[ $v->ID ] ) ) continue; // one rank per villa
				$haystack = '-' . $v->post_name . '-' . plh_villa_order_key( $v->post_title ) . '-';
				if ( strpos( $haystack, $word ) !== false ) { $positions[ $v->ID ] = $i; break; }
			}
		}
	}
	$en_id = function_exists( 'pll_get_post' ) ? ( pll_get_post( $post_id, 'en' ) ?: $post_id ) : $post_id;
	return $positions[ (int) $en_id ] ?? null;
}

/**
 * Queries that pass 'plh_ranked' => true come back in ranking order.
 * Sorting the results (instead of using post__in) keeps every filter
 * working and never hides a villa that is missing from the list.
 */
add_filter( 'the_posts', function ( $posts, $query ) {
	if ( empty( $posts ) || ! $query->get( 'plh_ranked' ) ) return $posts;
	$index = array_flip( array_map( fn( $p ) => $p->ID, $posts ) ); // query order (newest first) as tie-break
	usort( $posts, function ( $a, $b ) use ( $index ) {
		$ra = plh_villa_rank( $a->ID );
		$rb = plh_villa_rank( $b->ID );
		if ( $ra !== null && $rb !== null ) return $ra <=> $rb;
		if ( $ra !== null ) return -1;
		if ( $rb !== null ) return 1;
		return $index[ $a->ID ] <=> $index[ $b->ID ];
	} );
	return $posts;
}, 10, 2 );
