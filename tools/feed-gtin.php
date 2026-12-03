<?php
/**
 * Adds the product barcode (EAN, WooCommerce's "GTIN, UPC, EAN or ISBN" field) to the Google feeds of CTX Feed.
 * Run once: wp eval-file wp-content/themes/<theme>/tools/feed-gtin.php   (add "apply" to write; without it, only reports)
 */
global $wpdb;
$apply = isset( $args ) && in_array( 'apply', (array) $args, true );
$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'wf\_feed\_%' OR option_name LIKE 'wf\_config%'" );
// CTX Feed's own name for Google's g:gtin is "upc"; a column called "gtin" comes out as a bare <gtin> tag, which Google ignores.
$lists = array( 'mattributes' => 'upc', 'type' => 'attribute', 'attributes' => 'gtin_upc_ean_isbn', 'default' => '', 'prefix' => '', 'suffix' => '', 'output_type' => array( '1' ), 'limit' => '' );
foreach ( $names as $name ) {
	$value = get_option( $name );
	if ( ! is_array( $value ) ) {
		continue;
	}
	$nested = isset( $value['feedrules'] ) && is_array( $value['feedrules'] );
	$rules  = $nested ? $value['feedrules'] : $value;
	if ( empty( $rules['mattributes'] ) || ! is_array( $rules['mattributes'] ) || 'google' !== ( $rules['provider'] ?? '' ) ) {
		echo "$name: not a Google feed, left alone\n";
		continue;
	}
	$at = array_search( 'gtin', $rules['mattributes'], true );
	if ( false !== $at ) {
		$rules['mattributes'][ $at ] = 'upc';
		if ( $nested ) {
			$value['feedrules'] = $rules;
		} else {
			$value = $rules;
		}
		if ( $apply ) {
			update_option( $name, $value, false );
		}
		echo "$name: gtin column " . ( $apply ? 'renamed' : 'would be renamed' ) . " to upc (g:gtin)\n";
		continue;
	}
	if ( in_array( 'upc', $rules['mattributes'], true ) ) {
		echo "$name: already sends g:gtin\n";
		continue;
	}
	$count = count( $rules['mattributes'] );
	foreach ( $lists as $key => $add ) {
		if ( isset( $rules[ $key ] ) && is_array( $rules[ $key ] ) && count( $rules[ $key ] ) === $count ) {
			$rules[ $key ][] = $add;
		}
	}
	if ( $nested ) {
		$value['feedrules'] = $rules;
	} else {
		$value = $rules;
	}
	if ( $apply ) {
		update_option( $name, $value, false );
	}
	echo "$name: gtin " . ( $apply ? 'added' : 'would be added' ) . "\n";
}
