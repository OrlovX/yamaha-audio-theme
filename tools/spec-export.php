<?php
/**
 * Writes every product's specification rows (as the product page shows them) to uploads/hx-specs.json, keyed by
 * the product's SKUs (its own and its variations'), so the sister shop can reuse them for the same products.
 *   wp eval-file wp-content/themes/yamaha-audio/tools/spec-export.php
 */
$out = array();
foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
	$p = wc_get_product( $id );
	if ( ! $p ) {
		continue;
	}
	$rows = yamaha_audio_spec_rows( $p );
	$rows = array_values( array_filter( $rows, function ( $r ) { return ! in_array( mb_strtolower( $r[0] ), array( 'culoare', 'stand' ), true ); } ) );
	if ( count( $rows ) < 4 ) {
		continue;
	}
	$skus = array_filter( array( $p->get_sku() ) );
	foreach ( $p->get_children() as $cid ) {
		$sku = get_post_meta( $cid, '_sku', true );
		if ( $sku ) {
			$skus[] = $sku;
		}
	}
	if ( $skus ) {
		$out[] = array( 'skus' => array_values( $skus ), 'name' => $p->get_name(), 'rows' => $rows );
	}
}
$up = wp_upload_dir();
file_put_contents( $up['basedir'] . '/hx-specs.json', wp_json_encode( $out ) );
echo count( $out ) . " products with specs written\n";
