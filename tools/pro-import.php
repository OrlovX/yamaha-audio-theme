<?php
/**
 * Brings the Yamaha Pro Audio products from pro.yamaha-audio.ro into this shop, under a top-level category
 * "Pro Audio" with one sub-category per kind (the main menu is built from the categories, so they appear there).
 *
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-import.php            # shows what it would do
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-import.php apply      # does it
 *
 * Each product keeps the name, texts, photos and price it has on the Pro site; it gets a SKU (YAM-<model>, with
 * -BK / -WH per colour) so the stock app can pick it up, and is listed with stock 0, available on order.
 * Safe to run again: a product already brought over (same source id or same SKU) is left as it is. A product
 * whose main photo could not be fetched stays a draft and is listed at the end.
 *
 * @package YamahaAudio
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
if ( ! function_exists( 'wc_get_product' ) ) {
	WP_CLI::error( 'WooCommerce is not active.' );
}
$hx_apply = isset( $args[0] ) && 'apply' === $args[0];
$hx_base  = rtrim( getenv( 'HX_PRO_BASE' ) ?: 'https://pro.yamaha-audio.ro', '/' );

/* Source id on the Pro site => name here, model for the SKU, sub-category. */
$hx_map = array(
	5398 => array( 'Sistem PA Yamaha STAGEPAS 1K', 'STAGEPAS-1K', 'pa' ),
	5346 => array( 'Sistem PA Yamaha STAGEPAS 600BT', 'STAGEPAS-600BT', 'pa' ),
	5153 => array( 'Sistem PA Yamaha STAGEPAS 400BT', 'STAGEPAS-400BT', 'pa' ),
	5155 => array( 'Troler Yamaha pentru STAGEPAS 300 / 400i', 'STAGEPAS-TROLLEY', 'acc' ),
	5350 => array( 'Sistem audio de conferință Yamaha ADECIA', 'ADECIA', 'conf' ),
	5168 => array( 'Sistem de conferință Yamaha YVC-1000', 'YVC-1000', 'conf' ),
	5167 => array( 'Sistem video de conferință Yamaha CS-700', 'CS-700', 'conf' ),
	5166 => array( 'Boxă de instalații Yamaha VXS3FT', 'VXS3FT', 'inst' ),
	5165 => array( 'Boxă de instalații Yamaha VXS3F', 'VXS3F', 'inst' ),
	5164 => array( 'Boxă de instalații Yamaha VXS5', 'VXS5', 'inst' ),
	5163 => array( 'Boxă de instalații Yamaha VXS8', 'VXS8', 'inst' ),
	5162 => array( 'Panou de control digital Yamaha DCP4V4S', 'DCP4V4S', 'acc' ),
	5161 => array( 'Procesor matrix Yamaha MTX3', 'MTX3', 'acc' ),
	5160 => array( 'Amplificator de putere Yamaha PX3', 'PX3', 'amp' ),
	5156 => array( 'Mixer Yamaha MG06X', 'MG06X', 'mix' ),
	5157 => array( 'Mixer Yamaha MG10X', 'MG10X', 'mix' ),
	5139 => array( 'Monitor de studio activ Yamaha HS7', 'HS7', 'mon' ),
	5140 => array( 'Monitor de studio activ Yamaha HS8', 'HS8', 'mon' ),
	5138 => array( 'Monitor de studio activ Yamaha HS5', 'HS5', 'mon' ),
	5137 => array( 'Monitor de studio activ Yamaha MSP5 STUDIO', 'MSP5-STUDIO', 'mon' ),
	5136 => array( 'Monitor de studio activ Yamaha MSP3', 'MSP3', 'mon' ),
	5103 => array( 'Căști monitor Yamaha RH5MA', 'RH5MA', 'hp' ),
	5104 => array( 'Căști monitor de studio Yamaha HPH-MT5', 'HPH-MT5', 'hp' ),
	5105 => array( 'Căști monitor de studio Yamaha HPH-MT7', 'HPH-MT7', 'hp' ),
	5106 => array( 'Căști monitor de studio Yamaha HPH-MT8', 'HPH-MT8', 'hp' ),
);
$hx_cats = array(
	'mon'  => array( 'Monitoare de studio', 'monitoare-de-studio' ),
	'hp'   => array( 'Căști monitor', 'casti-monitor' ),
	'mix'  => array( 'Mixere', 'mixere' ),
	'pa'   => array( 'Sisteme PA', 'sisteme-pa' ),
	'amp'  => array( 'Amplificatoare de putere', 'amplificatoare-de-putere' ),
	'inst' => array( 'Boxe de instalații', 'boxe-de-instalatii' ),
	'conf' => array( 'Sisteme de conferință', 'sisteme-de-conferinta' ),
	'acc'  => array( 'Procesoare și accesorii', 'procesoare-si-accesorii' ),
);
$hx_colors = array( 'alb' => array( 'Alb', 'WH' ), 'negru' => array( 'Negru', 'BK' ), 'white' => array( 'Alb', 'WH' ), 'black' => array( 'Negru', 'BK' ) );

$hx_get = static function ( $path ) use ( $hx_base ) {
	$res = wp_remote_get( $hx_base . $path, array( 'timeout' => 40 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	return json_decode( wp_remote_retrieve_body( $res ), true );
};
$hx_money = static function ( $prices, $key = 'price' ) {
	$v = isset( $prices[ $key ] ) ? (int) $prices[ $key ] : 0;
	$m = isset( $prices['currency_minor_unit'] ) ? (int) $prices['currency_minor_unit'] : 2;
	return $v > 0 ? (string) round( $v / pow( 10, $m ), 2 ) : '';
};
$hx_term = static function ( $name, $slug, $parent ) use ( $hx_apply ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $t ) {
		return (int) $t->term_id;
	}
	if ( ! $hx_apply ) {
		return 0;
	}
	$r = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'parent' => (int) $parent ) );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
};
$hx_sideload = static function ( $url, $post_id, $title ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( $url, 60 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$file = array( 'name' => sanitize_file_name( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ), 'tmp_name' => $tmp );
	$id   = media_handle_sideload( $file, $post_id, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return (int) $id;
};
/** The Pro site's text, without its contact form and scripts; pictures inside it are copied here. */
$hx_clean = static function ( $html, $post_id, $title ) use ( $hx_sideload, $hx_base ) {
	$html = preg_replace( '#<(form|script|style|iframe)\b.*?</\1>#is', '', (string) $html );
	$html = preg_replace( '#<div[^>]*class="[^"]*wpcf7[^"]*".*$#is', '', $html );
	$html = preg_replace( '#\[/?[a-z_\-]+[^\]]*\]#i', '', $html );
	$html = preg_replace( '#<p>\s*Contacteaz[aă]-ne pentru mai multe informa[tț]ii\s*</p>#iu', '', $html );
	$html = preg_replace_callback( '#<img\b[^>]*>#i', static function ( $m ) use ( $hx_sideload, $post_id, $title, $hx_base ) {
		if ( ! preg_match( '#\ssrc=["\']([^"\']+)["\']#i', $m[0], $s ) ) {
			return '';
		}
		$src = preg_replace( '#-\d+x\d+(\.[a-z]+)$#i', '$1', html_entity_decode( $s[1] ) );
		if ( 0 === strpos( $src, '/' ) ) {
			$src = $hx_base . $src;
		}
		$id = $post_id ? $hx_sideload( $src, $post_id, $title ) : 0;
		if ( ! $id && $post_id && $src !== $s[1] ) {
			$id = $hx_sideload( html_entity_decode( $s[1] ), $post_id, $title );
		}
		return $id ? wp_get_attachment_image( $id, 'large', false, array( 'alt' => $title, 'loading' => 'lazy' ) ) : '';
	}, $html );
	return trim( wp_kses_post( $html ) );
};

/* Colour attribute of this shop (global attribute whose label is "Culoare"), if there is one. */
$hx_color_tax = '';
foreach ( wc_get_attribute_taxonomies() as $tax ) {
	if ( preg_match( '/^culoare$/iu', trim( $tax->attribute_label ) ) || 'culoare' === $tax->attribute_name ) {
		$hx_color_tax = wc_attribute_taxonomy_name( $tax->attribute_name );
		break;
	}
}

$hx_list = $hx_get( '/wp-json/wc/store/v1/products?per_page=100' );
if ( ! is_array( $hx_list ) ) {
	WP_CLI::error( 'The Pro site did not answer.' );
}
$hx_parent = $hx_term( 'Pro Audio', 'pro-audio', 0 );
$hx_done   = array();
$hx_drafts = array();

foreach ( $hx_list as $src ) {
	$sid = (int) $src['id'];
	if ( ! isset( $hx_map[ $sid ] ) ) {
		WP_CLI::log( sprintf( 'not in the list, skipped: #%d %s', $sid, $src['name'] ) );
		continue;
	}
	list( $name, $model, $cat ) = $hx_map[ $sid ];
	$sku   = 'YAM-' . $model;
	$price = $hx_money( $src['prices'], 'regular_price' ) ?: $hx_money( $src['prices'] );
	$sale  = ! empty( $src['on_sale'] ) ? $hx_money( $src['prices'], 'sale_price' ) : '';

	$found = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'meta_key' => '_hx_pro_source_id', 'meta_value' => $sid, 'fields' => 'ids', 'numberposts' => 1 ) );
	$by_sku = wc_get_product_id_by_sku( $sku );
	$same   = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 's' => str_replace( '-', ' ', $model ), 'fields' => 'ids', 'numberposts' => 3 ) );
	$same   = array_filter( $same, static function ( $id ) use ( $model ) {
		// The whole model as a word: "VXS3F" is not "VXS3FT".
		return (bool) preg_match( '/(^|[^A-Za-z0-9])' . preg_quote( str_replace( '-', ' ', $model ), '/' ) . '($|[^A-Za-z0-9])/i', str_replace( '-', ' ', get_the_title( $id ) ) );
	} );
	if ( $found || $by_sku || $same ) {
		WP_CLI::log( sprintf( 'already here, left alone: %s (#%d)', $name, $found ? $found[0] : ( $by_sku ?: reset( $same ) ) ) );
		continue;
	}

	$colors = array();
	foreach ( (array) $src['attributes'] as $a ) {
		if ( ! empty( $a['has_variations'] ) && preg_match( '/culoare|color/i', $a['name'] ) ) {
			foreach ( (array) $a['terms'] as $t ) {
				$k = strtolower( remove_accents( $t['name'] ) );
				if ( isset( $hx_colors[ $k ] ) ) {
					$colors[ $k ] = $hx_colors[ $k ];
				}
			}
		}
	}
	$variable = 'variable' === $src['type'] && $colors;
	WP_CLI::log( sprintf( '%s  %s  | %s | %s | %s lei | %d photos', $hx_apply ? 'ADD ' : 'plan', $name, $sku . ( $variable ? ' (' . implode( '/', wp_list_pluck( $colors, 1 ) ) . ')' : '' ), $hx_cats[ $cat ][0], $price ?: '— (la cerere)', count( (array) $src['images'] ) ) );
	if ( ! $hx_apply ) {
		continue;
	}

	$product = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_status( 'draft' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_category_ids( array_filter( array( $hx_term( $hx_cats[ $cat ][0], $hx_cats[ $cat ][1], $hx_parent ) ) ) );
	$product->set_sku( $sku );
	$product->set_reviews_allowed( true );
	$id = $product->save();
	update_post_meta( $id, '_hx_pro_source_id', $sid );
	update_post_meta( $id, '_hx_pro_source_url', esc_url_raw( $src['permalink'] ) );

	// Photos: first is the main one, the rest the gallery.
	$ids = array();
	foreach ( (array) $src['images'] as $img ) {
		$aid = $hx_sideload( $img['src'], $id, $name );
		if ( $aid ) {
			$ids[] = $aid;
		}
	}
	$product = wc_get_product( $id );
	if ( $ids ) {
		$product->set_image_id( $ids[0] );
		$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
	}
	$product->set_description( $hx_clean( $src['description'], $id, $name ) );
	$short = trim( wp_strip_all_tags( $hx_clean( $src['short_description'], 0, $name ) ) );
	$product->set_short_description( $short && ! preg_match( '/^(nume|email|mesaj)/i', $short ) ? wp_trim_words( $short, 40, '…' ) : '' );

	if ( $variable ) {
		$labels = array_values( array_unique( wp_list_pluck( $colors, 0 ) ) );
		$attr   = new WC_Product_Attribute();
		if ( $hx_color_tax ) {
			$term_ids = array();
			foreach ( $labels as $label ) {
				$t = get_term_by( 'name', $label, $hx_color_tax );
				if ( ! $t ) {
					$r = wp_insert_term( $label, $hx_color_tax );
					$t = is_wp_error( $r ) ? null : get_term( $r['term_id'], $hx_color_tax );
				}
				if ( $t ) {
					$term_ids[ $label ] = $t;
				}
			}
			$attr->set_id( wc_attribute_taxonomy_id_by_name( $hx_color_tax ) );
			$attr->set_name( $hx_color_tax );
			$attr->set_options( array_map( static function ( $t ) {
				return (int) $t->term_id;
			}, array_values( $term_ids ) ) );
		} else {
			$attr->set_name( 'Culoare' );
			$attr->set_options( $labels );
		}
		$attr->set_visible( true );
		$attr->set_variation( true );
		$product->set_attributes( array( $attr ) );
		$product->save();

		// Price and photo per colour, where the Pro site has them.
		$per = array();
		foreach ( (array) $src['variations'] as $v ) {
			$vd = $hx_get( '/wp-json/wc/store/v1/products/' . (int) $v['id'] );
			foreach ( (array) $v['attributes'] as $va ) {
				$k = strtolower( remove_accents( (string) $va['value'] ) );
				if ( isset( $hx_colors[ $k ] ) && is_array( $vd ) ) {
					$per[ $hx_colors[ $k ][1] ] = $vd;
				}
			}
		}
		$done_codes = array();
		foreach ( $colors as $c ) {
			if ( isset( $done_codes[ $c[1] ] ) ) {
				continue;
			}
			$done_codes[ $c[1] ] = true;
			$vd        = $per[ $c[1] ] ?? null;
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $id );
			$key = $hx_color_tax ? $hx_color_tax : sanitize_title( 'Culoare' );
			$val = $hx_color_tax && isset( $term_ids[ $c[0] ] ) ? $term_ids[ $c[0] ]->slug : $c[0];
			$variation->set_attributes( array( $key => $val ) );
			$variation->set_sku( $sku . '-' . $c[1] );
			$vprice = $vd ? ( $hx_money( $vd['prices'], 'regular_price' ) ?: $hx_money( $vd['prices'] ) ) : '';
			$variation->set_regular_price( $vprice ?: $price );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( 0 );
			$variation->set_backorders( 'notify' );
			$variation->set_status( 'publish' );
			$variation->save();
		}
		WC_Product_Variable::sync( $id );
		$product = wc_get_product( $id );
	} else {
		if ( '' !== $price ) {
			$product->set_regular_price( $price );
			if ( '' !== $sale && (float) $sale < (float) $price ) {
				$product->set_sale_price( $sale );
			}
		}
		$product->set_manage_stock( true );
		$product->set_stock_quantity( 0 );
		$product->set_backorders( 'notify' );
	}
	if ( $ids ) {
		$product->set_status( 'publish' );
	} else {
		$hx_drafts[] = $name;
	}
	$product->save();
	$hx_done[] = $id;
}

if ( $hx_apply ) {
	wc_delete_product_transients();
	WP_CLI::success( sprintf( '%d products added.%s', count( $hx_done ), $hx_drafts ? ' Left as drafts (no photo): ' . implode( ', ', $hx_drafts ) : '' ) );
} else {
	WP_CLI::success( 'Nothing was written. Run again with "apply".' );
}
