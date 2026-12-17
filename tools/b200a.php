<?php
/**
 * Adds the Yamaha B200A compact soundbar: 1,499 lei (VAT included), no sale price.
 *   wp eval-file wp-content/themes/<theme>/tools/b200a.php [stock]     (stock = pieces on hand, default 0 = on order)
 * Safe to run again: does nothing if the SKU exists. Category and brand/warranty attributes are copied from a
 * Yamaha soundbar already on the shop. Facts and photos: europe.yamaha.com (B200A page and specifications).
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
$sku   = 'YAM-B200A';
$stock = isset( $args[0] ) ? max( 0, (int) $args[0] ) : 0;
if ( wc_get_product_id_by_sku( $sku ) ) {
	WP_CLI::success( 'Already here: #' . wc_get_product_id_by_sku( $sku ) );
	return;
}
$name  = 'Soundbar Yamaha B200A';
$specs = array(
	'Tip'                    => 'Soundbar compact 2.1, cu subwoofer încorporat',
	'Difuzoare'              => 'Față stânga/dreapta: 2 × con de 4,6 cm; subwoofer încorporat: con de 7,5 cm',
	'Putere de ieșire'       => 'Față: 2 × 20 W; subwoofer: 30 W',
	'Sunet surround'         => 'Dolby Atmos',
	'Moduri de sunet'        => 'Movie, Stereo, Standard, Game',
	'Funcții'                => 'Clear Voice, Bass Extension',
	'HDMI'                   => '1 ieșire cu eARC/ARC, control HDMI CEC',
	'Intrare optică'         => '1',
	'Intrare analogică'      => '1 × mini-jack stereo 3,5 mm',
	'Ieșire subwoofer'       => 'Nu',
	'Bluetooth'              => '5.3 (A2DP, AVRCP); codecuri SBC, AAC; rază de aprox. 10 m',
	'Control'                => 'Telecomandă, telecomanda televizorului (HDMI CEC), aplicația Sound Bar Remote',
	'Montare'                => 'Pe mobilier sau pe perete (orificii de prindere încorporate)',
	'Consum'                 => '13 W',
	'Consum în standby'      => '0,3 W (control HDMI și standby Bluetooth oprite); 0,4 W (pornite)',
	'Dimensiuni (L × Î × A)' => '600 × 64 × 94 mm (102 mm adâncime montat pe perete, cu distanțiere)',
	'Greutate'               => '1,8 kg',
);
$short = 'Cel mai compact soundbar Yamaha cu Dolby Atmos: 60 cm lățime, subwoofer încorporat și conectare la televizor printr-un singur cablu HDMI. Potrivit sub televizor, sub monitorul de gaming sau montat pe perete.';
$desc  = '<h2>Pe scurt</h2><ul class="hx-keyfacts"><li>Dolby Atmos într-un soundbar de doar 60 cm</li><li>Subwoofer încorporat și Bass Extension</li><li>Clear Voice pentru dialoguri clare</li><li>HDMI eARC/ARC, optic, AUX și Bluetooth 5.3</li></ul>'
	. '<h2>Sunet mare, loc puțin</h2><p>B200A este gândit pentru locurile în care un sistem home cinema nu are cum să încapă: dormitor, apartament, birou sau sub monitorul de gaming. Are 60 cm lățime și 6,4 cm înălțime, două difuzoare frontale și un subwoofer încorporat, iar Dolby Atmos deschide scena sonoră dincolo de marginile televizorului.</p>'
	. '<h2>Auzi fiecare replică</h2><p>Clear Voice scoate în față dialogurile, astfel încât nu mai trebuie să dai volumul mai tare la fiecare scenă vorbită. Patru moduri de sunet – Movie, Stereo, Standard și Game – potrivesc redarea cu ce urmărești, iar Bass Extension adaugă greutate basului atunci când o vrei.</p>'
	. '<h2>Pentru gaming</h2><p>Modul Game pune în evidență detaliile fine ale coloanei sonore, iar forma compactă îi permite să stea sub monitor fără să ocupe biroul.</p>'
	. '<h2>Instalare în câteva minute</h2><p>Un singur cablu HDMI (inclus) îl leagă de televizor prin eARC/ARC, iar volumul se reglează apoi din telecomanda televizorului. Mai are intrare optică și intrare analogică de 3,5 mm pentru alte surse, plus Bluetooth 5.3 pentru muzica de pe telefon. Se poate așeza pe mobilier sau monta pe perete: orificiile de prindere sunt încorporate, iar accesoriile de montaj vin în cutie.</p>'
	. '<h2>Control cum îți e mai comod</h2><p>Din butoanele de pe soundbar, din telecomanda televizorului sau din aplicația Yamaha Sound Bar Remote de pe telefon.</p>';

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$product = new WC_Product_Simple();
$product->set_name( $name );
$product->set_status( 'draft' );
$product->set_sku( $sku );
$product->set_regular_price( '1499' );
$product->set_manage_stock( true );
$product->set_stock_quantity( $stock );
$product->set_backorders( 'notify' );
$product->set_short_description( $short );
$product->set_description( $desc );
$product->set_reviews_allowed( true );

$attrs = array();
$from  = '';
foreach ( array( 'YAM-SR-B40A', 'YAM-SR-B30A', 'YAM-SR-C30A', 'YAM-SR-B20A-BK', 'YAM-SR-C20A-BK' ) as $model_sku ) {
	$mid = wc_get_product_id_by_sku( $model_sku );
	$m   = $mid ? wc_get_product( $mid ) : null;
	if ( $m && $m->get_parent_id() ) {
		$m = wc_get_product( $m->get_parent_id() );
	}
	if ( ! $m || ! $m->get_category_ids() ) {
		continue;
	}
	$from = $model_sku;
	$product->set_category_ids( $m->get_category_ids() );
	foreach ( $m->get_attributes() as $key => $a ) {
		if ( $a->is_taxonomy() && ! $a->get_variation() ) {
			$attrs[ $key ] = $a; // brand, warranty.
		}
	}
	foreach ( array( 'product_brand', 'pwb-brand' ) as $tax ) {
		if ( taxonomy_exists( $tax ) ) {
			$brand_terms = wp_get_object_terms( $m->get_id(), $tax, array( 'fields' => 'ids' ) );
		}
		if ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) {
			$brand_tax = $tax;
			break;
		}
	}
	break;
}
$pos = count( $attrs );
foreach ( $specs as $label => $value ) {
	$a = new WC_Product_Attribute();
	$a->set_name( $label );
	$a->set_options( array( $value ) );
	$a->set_visible( true );
	$a->set_position( $pos++ );
	$attrs[ sanitize_title( $label ) ] = $a;
}
$product->set_attributes( $attrs );
$id = $product->save();
if ( ! empty( $brand_tax ) && ! empty( $brand_terms ) ) {
	wp_set_object_terms( $id, array_map( 'intval', $brand_terms ), $brand_tax );
}

$ids   = array();
$files = array( 'B200Aic2_tcm113-3233146', 'B200Aic_tcm113-3233143', 'B200Aic3_tcm113-3233134', 'B200Afr_tcm113-3233137', 'B200Atop_tcm113-3233135', 'B200Are_tcm113-3233142', 'B200A_shelf_tcm113-3233141', 'B200A_wall_tcm113-3233136', 'B200A_remo_tcm113-3233139' );
foreach ( $files as $i => $f ) {
	$tmp = download_url( 'https://europe.yamaha.com/en/files/' . $f . '.jpg', 60 );
	if ( is_wp_error( $tmp ) ) {
		WP_CLI::warning( $f . ': ' . $tmp->get_error_message() );
		continue;
	}
	$aid = media_handle_sideload( array( 'name' => 'yamaha-b200a-' . ( $i + 1 ) . '.jpg', 'tmp_name' => $tmp ), $id, $name );
	if ( is_wp_error( $aid ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		continue;
	}
	update_post_meta( $aid, '_wp_attachment_image_alt', $name );
	$ids[] = $aid;
}
$product = wc_get_product( $id );
if ( $ids ) {
	$product->set_image_id( $ids[0] );
	$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
	$product->set_status( 'publish' );
}
$product->save();
if ( function_exists( 'wp_cache_clear_cache' ) ) {
	wp_cache_clear_cache();
}
WP_CLI::success( sprintf( '%s #%d: %s, %d photos, stock %d, 1499 lei, category from %s, %s', $name, $id, $product->get_status(), count( $ids ), $stock, $from ?: 'NONE', get_permalink( $id ) ) );
