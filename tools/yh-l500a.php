<?php
/**
 * Adds the Yamaha YH-L500A wireless headphones: 1,099 lei, on sale at 799 lei.
 *   wp eval-file wp-content/themes/<theme>/tools/yh-l500a.php [stock]     (stock = pieces on hand, default 0 = on order)
 * Safe to run again: does nothing if the SKU exists. Category and brand/warranty attributes are copied from the
 * YH-L700A already on the shop.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
$sku   = 'YAM-YH-L500A';
$stock = isset( $args[0] ) ? max( 0, (int) $args[0] ) : 0;
if ( wc_get_product_id_by_sku( $sku ) ) {
	WP_CLI::success( 'Already here: #' . wc_get_product_id_by_sku( $sku ) );
	return;
}
$name = 'Căști wireless Yamaha YH-L500A';
$specs = array(
	'Tip căști'            => 'Over-ear, wireless',
	'Carcasă'              => 'Closed-back (închise)',
	'Driver'               => 'Dinamic, 40 mm',
	'Răspuns în frecvență' => '20 Hz - 20 kHz',
	'Bluetooth'            => '5.4 (A2DP, AVRCP, HFP), conexiune multipoint, Google Fast Pair',
	'Codecuri'             => 'SBC, AAC, Qualcomm aptX Adaptive',
	'Sound Field 3D'       => 'Da, 2 moduri (Cinema și Music)',
	'Autonomie'            => 'aprox. 20 h (cu Sound Field pornit)',
	'Încărcare'            => 'aprox. 2 h, USB-C',
	'Intrare cu fir'       => 'Jack stereo 3,5 mm (cablu de 3 m inclus)',
	'Greutate'             => '265 g',
	'Altele'               => 'Listening Care, Gaming Mode, microfon pentru apeluri, asistent vocal, aplicația Headphone Control',
);
$short = 'Căști wireless pentru filme și muzică, cu sunet tridimensional la o apăsare de buton: modul Cinema pentru filme și seriale, modul Music pentru concerte. Ușoare (265 g), cu până la 20 de ore de autonomie.';
$desc  = '<h2>Pe scurt</h2><ul class="hx-keyfacts"><li>Sunet tridimensional în 2 moduri: Cinema și Music</li><li>265 g – confortabile pentru un film întreg</li><li>Aprox. 20 h autonomie, încărcare în 2 h</li><li>Bluetooth 5.4 cu aptX Adaptive și conexiune multipoint</li></ul>'
	. '<h2>Cinema acasă, în căști</h2><p>YH-L500A sunt gândite pentru filme, seriale și concerte urmărite pe televizor, tabletă sau telefon. Funcția Sound Field creează, la o apăsare de buton, un spațiu sonor tridimensional: modul Cinema pentru dialoguri clare și efecte care te înconjoară, modul Music pentru senzația unei săli de concert.</p>'
	. '<h2>Confort pentru vizionări lungi</h2><p>Cu doar 265 g și pernițe moi, le poți purta pe toată durata unui film fără să obosești. Listening Care ajustează inteligent egalizarea, astfel încât sunetul rămâne plin și la volum mic.</p>'
	. '<h2>Conectare fără bătăi de cap</h2><p>Bluetooth 5.4 cu aptX Adaptive, conexiune multipoint pentru două dispozitive în același timp și Google Fast Pair. Gaming Mode reduce întârzierea dintre imagine și sunet la filme și jocuri. Pentru surse fără Bluetooth, în cutie găsești un cablu audio de 3 m.</p>'
	. '<h2>În cutie</h2><ul><li>Căști YH-L500A</li><li>Cablu audio 3,5 mm (3 m)</li><li>Cablu de încărcare USB-A – USB-C (50 cm)</li></ul>';

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$product = new WC_Product_Simple();
$product->set_name( $name );
$product->set_status( 'draft' );
$product->set_sku( $sku );
$product->set_regular_price( '1099' );
$product->set_sale_price( '799' );
$product->set_manage_stock( true );
$product->set_stock_quantity( $stock );
$product->set_backorders( 'notify' );
$product->set_short_description( $short );
$product->set_description( $desc );
$product->set_reviews_allowed( true );

$attrs = array();
$model = wc_get_product_id_by_sku( 'YAM-YH-L700A' );
if ( $model ) {
	$m = wc_get_product( $model );
	$product->set_category_ids( $m->get_category_ids() );
	foreach ( $m->get_attributes() as $key => $a ) {
		if ( $a->is_taxonomy() ) {
			$attrs[ $key ] = $a; // brand, warranty.
		}
	}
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

$ids = array();
foreach ( array( '01_tcm113-2352455', '02_tcm113-2352462', '03_tcm113-2352457', '04_tcm113-2352454', '05_tcm113-2352452' ) as $i => $f ) {
	$tmp = download_url( 'https://europe.yamaha.com/en/files/' . $f . '.jpg', 60 );
	if ( is_wp_error( $tmp ) ) {
		continue;
	}
	$aid = media_handle_sideload( array( 'name' => 'yamaha-yh-l500a-' . ( $i + 1 ) . '.jpg', 'tmp_name' => $tmp ), $id, $name );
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
WP_CLI::success( sprintf( '%s #%d: %s, %d photos, stock %d, 1099 / 799 lei', $name, $id, $product->get_status(), count( $ids ), $stock ) );
