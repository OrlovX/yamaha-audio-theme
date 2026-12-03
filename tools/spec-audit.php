<?php
/**
 * Spec audit (read-only): how many published products have a specification table (visible attributes), by brand.
 * Writes the per-product list to uploads/hx-spec-audit.txt.  wp eval-file wp-content/themes/<theme>/tools/spec-audit.php
 */
$fn    = function_exists( 'hifiexpert_spec_rows' ) ? 'hifiexpert_spec_rows' : 'yamaha_audio_spec_rows';
$music = function_exists( 'hifiexpert_is_music' ) ? 'hifiexpert_is_music' : null;
$ids   = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
$by    = array();
$lines = array();
foreach ( $ids as $id ) {
	$p = wc_get_product( $id );
	if ( ! $p || ( $music && $music( $p ) ) ) {
		continue;
	}
	$rows  = count( $fn( $p ) );
	$desc  = $p->get_description();
	$table = (bool) preg_match( '/<table|<dl|specifica/i', $desc );
	$brand = implode( ',', wc_get_product_terms( $id, 'pa_producator', array( 'fields' => 'names' ) ) );
	$cats  = wc_get_product_terms( $id, 'product_cat', array( 'fields' => 'names' ) );
	$key   = $brand ? $brand : '(none)';
	if ( ! $music ) {
		$key = $cats ? $cats[0] : '(none)';
	}
	$by[ $key ] = $by[ $key ] ?? array( 0, 0, 0, 0 );
	++$by[ $key ][0];
	if ( 0 === $rows ) {
		++$by[ $key ][1];
		if ( ! $table ) {
			++$by[ $key ][3];
		}
	} elseif ( $rows < 4 ) {
		++$by[ $key ][2];
	}
	$lines[] = implode( '|', array( $id, $p->get_sku(), $rows, $table ? 'T' : '-', strlen( wp_strip_all_tags( $desc ) ), $key, $p->get_name() ) );
}
uasort( $by, function ( $a, $b ) { return $b[0] <=> $a[0]; } );
$up = wp_upload_dir();
file_put_contents( $up['basedir'] . '/hx-spec-audit.txt', implode( "\n", $lines ) );
echo "group: products / no specs / 1-3 rows / no specs and no table in text\n";
foreach ( array_slice( $by, 0, 45, true ) as $k => $v ) {
	echo str_pad( mb_substr( $k, 0, 24 ), 26 ) . implode( ' / ', $v ) . "\n";
}
echo 'TOTAL ' . count( $lines ) . ' groups ' . count( $by ) . "\n";
