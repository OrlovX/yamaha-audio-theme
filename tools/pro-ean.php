<?php
/**
 * EAN codes for the Pro Audio products (by SKU). Only fills an empty field.
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-ean.php
 */
$hx_ean = array(
	'YAM-HS5-BK' => '4957812532945', 'YAM-HS5-WH' => '4957812558259',
	'YAM-HS7-BK' => '4957812533010', 'YAM-HS7-WH' => '4957812558167',
	'YAM-HS8-BK' => '4957812533089', 'YAM-HS8-WH' => '4957812558068',
	'YAM-MSP5-STUDIO' => '4957812352529',
	'YAM-HPH-MT5-BK' => '4957812607971', 'YAM-HPH-MT5-WH' => '4957812607995',
	'YAM-HPH-MT7-BK' => '4957812590969', 'YAM-HPH-MT7-WH' => '4957812590983',
	'YAM-HPH-MT8' => '4957812607957',
	'YAM-MG06X' => '4957812542722', 'YAM-MG10X' => '4957812679671',
	'YAM-PX3' => '4957812587334',
	'YAM-STAGEPAS-400BT' => '4957812624589', 'YAM-STAGEPAS-600BT' => '4957812624664',
	'YAM-RX-V4A' => '4957812660334',
);
$n = 0;
foreach ( $hx_ean as $sku => $ean ) {
	$id = wc_get_product_id_by_sku( $sku );
	$p  = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) {
		WP_CLI::log( "no product with SKU $sku" );
		continue;
	}
	if ( '' === (string) $p->get_global_unique_id() ) {
		try {
			$p->set_global_unique_id( $ean );
			$p->save();
			++$n;
		} catch ( Exception $e ) {
			WP_CLI::log( "$sku: " . $e->getMessage() );
		}
	}
}
WP_CLI::success( "$n EAN codes filled." );
