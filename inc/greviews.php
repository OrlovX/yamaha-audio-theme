<?php
/**
 * Google reviews of the showroom (Google Business profile), shown on the homepage and on product pages.
 *
 * Data comes from Google's Places API with the shop's own key (Customizer → "Recenzii Google"). Google returns
 * the overall rating, the number of reviews and up to five reviews; the copy kept here is refreshed daily and
 * never shown when older than 30 days (Google's terms). Nothing is rendered until a key is set and Google answers.
 * The star rating is not added to the product's structured data: these are reviews of the shop, not of the product.
 *
 * @package YamahaAudio
 */

defined( 'ABSPATH' ) || exit;

/** Reviews data: [ rating, count, url, name, reviews => [ author, author_url, photo, rating, text, when ], fetched ] or null. */
function yamaha_audio_greviews() {
	if ( ! yamaha_audio_opt( 'greviews_enabled' ) ) {
		return null;
	}
	$data = get_option( 'yamaha_audio_greviews_data' );
	$data = is_array( $data ) && ! empty( $data['fetched'] ) ? $data : null;
	if ( $data && time() - (int) $data['fetched'] > 30 * DAY_IN_SECONDS ) {
		$data = null;
	}
	return $data && ! empty( $data['rating'] ) ? $data : null;
}

/** Ask Google (server side) and keep the answer. Returns a short status text. */
function yamaha_audio_greviews_refresh() {
	$key = trim( (string) yamaha_audio_opt( 'greviews_api_key' ) );
	if ( '' === $key ) {
		return 'no key';
	}
	$place = trim( (string) yamaha_audio_opt( 'greviews_place_id' ) );
	$head  = array( 'X-Goog-Api-Key' => $key, 'Content-Type' => 'application/json', 'Referer' => home_url( '/' ) );
	if ( '' === $place ) {
		$place = (string) get_option( 'yamaha_audio_greviews_place' );
	}
	if ( '' === $place ) {
		$query = trim( (string) yamaha_audio_opt( 'greviews_query' ) ) ?: 'HIFI Expert, Bulevardul Eroii Sanitari 89, București';
		$res   = wp_remote_post( 'https://places.googleapis.com/v1/places:searchText', array( 'timeout' => 20, 'headers' => $head + array( 'X-Goog-FieldMask' => 'places.id,places.displayName' ), 'body' => wp_json_encode( array( 'textQuery' => $query, 'languageCode' => 'ro' ) ) ) );
		$body  = is_wp_error( $res ) ? array() : (array) json_decode( wp_remote_retrieve_body( $res ), true );
		$place = (string) ( $body['places'][0]['id'] ?? '' );
		if ( '' === $place ) {
			return 'place not found: ' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res ) . ' ' . ( $body['error']['message'] ?? '' ) );
		}
		update_option( 'yamaha_audio_greviews_place', $place, false );
	}
	$res  = wp_remote_get( 'https://places.googleapis.com/v1/places/' . rawurlencode( $place ) . '?languageCode=ro', array( 'timeout' => 20, 'headers' => $head + array( 'X-Goog-FieldMask' => 'id,displayName,rating,userRatingCount,googleMapsUri,reviews' ) ) );
	$body = is_wp_error( $res ) ? array() : (array) json_decode( wp_remote_retrieve_body( $res ), true );
	if ( empty( $body['rating'] ) ) {
		return 'no data: ' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res ) . ' ' . ( $body['error']['message'] ?? '' ) );
	}
	$reviews = array();
	foreach ( (array) ( $body['reviews'] ?? array() ) as $r ) {
		$text = (string) ( $r['text']['text'] ?? ( $r['originalText']['text'] ?? '' ) );
		$reviews[] = array(
			'author'     => (string) ( $r['authorAttribution']['displayName'] ?? '' ),
			'author_url' => (string) ( $r['authorAttribution']['uri'] ?? '' ),
			'photo'      => (string) ( $r['authorAttribution']['photoUri'] ?? '' ),
			'rating'     => (int) ( $r['rating'] ?? 0 ),
			'text'       => $text,
			'when'       => (string) ( $r['relativePublishTimeDescription'] ?? '' ),
		);
	}
	update_option( 'yamaha_audio_greviews_data', array(
		'rating'  => (float) $body['rating'],
		'count'   => (int) ( $body['userRatingCount'] ?? 0 ),
		'url'     => (string) ( $body['googleMapsUri'] ?? '' ),
		'name'    => (string) ( $body['displayName']['text'] ?? '' ),
		'reviews' => $reviews,
		'fetched' => time(),
	), false );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	return sprintf( 'ok: %s, %.1f from %d reviews, %d shown', $body['displayName']['text'] ?? $place, $body['rating'], $body['userRatingCount'] ?? 0, count( $reviews ) );
}

// Daily refresh; also right after the settings are saved in the Customizer.
add_action( 'yamaha_audio_greviews_cron', 'yamaha_audio_greviews_refresh' );
add_action( 'init', function () {
	if ( yamaha_audio_opt( 'greviews_enabled' ) && yamaha_audio_opt( 'greviews_api_key' ) && ! wp_next_scheduled( 'yamaha_audio_greviews_cron' ) ) {
		wp_schedule_event( time() + 60, 'daily', 'yamaha_audio_greviews_cron' );
	}
} );
add_action( 'customize_save_after', function () {
	if ( yamaha_audio_opt( 'greviews_enabled' ) && yamaha_audio_opt( 'greviews_api_key' ) ) {
		delete_option( 'yamaha_audio_greviews_place' );
		update_option( 'yamaha_audio_greviews_status', yamaha_audio_greviews_refresh(), false );
	}
} );

function yamaha_audio_greviews_stars( $rating ) {
	$full = (int) round( (float) $rating );
	return '<span class="hx-gr__stars" role="img" aria-label="' . esc_attr( sprintf( '%s din 5', number_format_i18n( (float) $rating, 1 ) ) ) . '">' . str_repeat( '★', $full ) . '<span>' . str_repeat( '★', 5 - $full ) . '</span></span>';
}

/** The block. $context: "home" or "product". */
function yamaha_audio_greviews_render( $context = 'home' ) {
	$d = yamaha_audio_greviews();
	if ( ! $d ) {
		return;
	}
	$reviews = array_values( array_filter( $d['reviews'], function ( $r ) {
		return '' !== trim( $r['text'] );
	} ) );
	echo '<section class="hx-section hx-gr' . ( 'product' === $context ? ' hx-section--tight' : ' hx-wrap' ) . '">';
	echo '<div class="hx-gr__head"><h2 class="hx-section__title">' . esc_html( yamaha_audio_opt( 'greviews_title' ) ?: 'Clienții despre noi' ) . '</h2>';
	echo '<a class="hx-gr__score" href="' . esc_url( $d['url'] ) . '" target="_blank" rel="noopener"><strong>' . esc_html( number_format_i18n( $d['rating'], 1 ) ) . '</strong>' . yamaha_audio_greviews_stars( $d['rating'] ) . '<span>' . esc_html( sprintf( _n( '%s recenzie pe Google', '%s recenzii pe Google', $d['count'], 'yamaha-audio' ), number_format_i18n( $d['count'] ) ) ) . '</span></a></div>';
	if ( $reviews ) {
		echo '<div class="hx-gr__list">';
		foreach ( $reviews as $r ) {
			echo '<article class="hx-gr__item"><header>';
			if ( $r['photo'] ) {
				echo '<img src="' . esc_url( $r['photo'] ) . '" alt="" width="40" height="40" loading="lazy" referrerpolicy="no-referrer">';
			}
			echo '<div><a href="' . esc_url( $r['author_url'] ?: $d['url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $r['author'] ) . '</a><span>' . yamaha_audio_greviews_stars( $r['rating'] ) . ' · ' . esc_html( $r['when'] ) . '</span></div></header>';
			echo '<p>' . esc_html( $r['text'] ) . '</p></article>';
		}
		echo '</div>';
	}
	echo '<p class="hx-gr__foot"><a class="hx-link" href="' . esc_url( $d['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Vezi toate recenziile pe Google', 'yamaha-audio' ) . ' →</a><span>' . esc_html__( 'Recenzii preluate de la Google, afișate așa cum au fost scrise.', 'yamaha-audio' ) . '</span></p>';
	echo '</section>';
}
