<?php
/**
 * Things that help a visitor decide: questions answered on the product page, ratings where there are any, an
 * invitation to review after delivery, and the product's barcode (EAN) in the data search engines read.
 *
 * @package YamahaAudio
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * EAN / GTIN in the product data (Google matches products by it)
 * ---------------------------------------------------------------------- */

/** The barcode typed on the product ("GTIN, UPC, EAN or ISBN"), as schema.org properties; empty when none. */
function yamaha_audio_gtin_props( $product ) {
	if ( ! $product || ! method_exists( $product, 'get_global_unique_id' ) ) {
		return array();
	}
	$code = preg_replace( '/\D+/', '', (string) $product->get_global_unique_id() );
	if ( ! in_array( strlen( $code ), array( 8, 12, 13, 14 ), true ) ) {
		return array();
	}
	return 13 === strlen( $code ) ? array( 'gtin13' => $code, 'gtin' => $code ) : array( 'gtin' => $code );
}

/** A Product / ProductGroup node, with the barcode of the product (and of each variant, found by its SKU). */
function yamaha_audio_schema_gtin( $node, $product ) {
	if ( ! is_array( $node ) || ! $product ) {
		return $node;
	}
	if ( empty( $node['gtin'] ) && empty( $node['gtin13'] ) && ! $product->is_type( 'variable' ) ) {
		$node = array_merge( $node, yamaha_audio_gtin_props( $product ) );
	}
	if ( ! empty( $node['hasVariant'] ) && is_array( $node['hasVariant'] ) ) {
		foreach ( $node['hasVariant'] as $i => $variant ) {
			if ( ! is_array( $variant ) || ! empty( $variant['gtin'] ) || ! empty( $variant['gtin13'] ) || empty( $variant['sku'] ) ) {
				continue;
			}
			$id = wc_get_product_id_by_sku( (string) $variant['sku'] );
			if ( $id ) {
				$node['hasVariant'][ $i ] = array_merge( $variant, yamaha_audio_gtin_props( wc_get_product( $id ) ) );
			}
		}
	}
	return $node;
}

add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_array( $data ) || ! function_exists( 'is_product' ) || ! is_product() ) {
		return $data;
	}
	$product = wc_get_product( get_queried_object_id() );
	foreach ( $data as $key => $node ) {
		$types = is_array( $node ) && isset( $node['@type'] ) ? (array) $node['@type'] : array();
		if ( array_intersect( $types, array( 'Product', 'ProductGroup' ) ) ) {
			$data[ $key ] = yamaha_audio_schema_gtin( $node, $product );
		}
	}
	return $data;
}, 110 );

add_filter( 'woocommerce_structured_data_product', function ( $markup, $product = null ) {
	return yamaha_audio_schema_gtin( $markup, $product );
}, 35, 2 );

/* -------------------------------------------------------------------------
 * Rating under the title (only when the product has reviews)
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_single_product_summary', 'yamaha_audio_single_rating', 6 );
function yamaha_audio_single_rating() {
	global $product;
	if ( ! $product || ! wc_review_ratings_enabled() || $product->get_review_count() < 1 ) {
		return;
	}
	$count = (int) $product->get_review_count();
	printf(
		'<a class="hx-single__rating" href="#reviews">%s<span>%s · %s</span></a>',
		wc_get_rating_html( $product->get_average_rating(), $count ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html( number_format_i18n( (float) $product->get_average_rating(), 1 ) ),
		esc_html( sprintf( _n( '%d recenzie', '%d recenzii', $count, 'yamaha-audio' ), $count ) )
	);
}

/* -------------------------------------------------------------------------
 * Questions people ask before buying, answered from the shop's own settings
 * ---------------------------------------------------------------------- */

/** [ question, answer (plain text), optional link [ url, label ] ] — only what the shop has actually set. */
function yamaha_audio_product_faq( $product ) {
	$faq  = array();
	$page = function ( $slug ) {
		$p = get_page_by_path( $slug );
		return $p ? get_permalink( $p ) : '';
	};

	if ( $product && $product->is_in_stock() && ! $product->is_on_backorder( 1 ) ) {
		$min    = (int) yamaha_audio_opt( 'free_shipping_min' );
		$answer = trim( yamaha_audio_opt( 'delivery_promise' ) . ' ' . ( $min > 0 ? sprintf( 'Transportul este gratuit pentru comenzi peste %s lei.', number_format_i18n( $min ) ) : '' ) . ' ' . yamaha_audio_opt( 'pickup_promise' ) );
		if ( $answer ) {
			$faq[] = array( 'Când ajunge comanda?', $answer, array( $page( 'politica-livrare' ), 'Politica de livrare' ) );
		}
	}

	$methods = array();
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->get_available_payment_gateways() as $gateway ) {
			$methods[] = wp_strip_all_tags( $gateway->get_title() );
		}
	}
	$pay = $methods ? 'Poți plăti: ' . implode( '; ', array_map( 'lcfirst', $methods ) ) . '.' : '';
	if ( yamaha_audio_opt( 'rates_enabled' ) && (int) yamaha_audio_opt( 'rates_count' ) > 1 ) {
		$pay = trim( sprintf( 'Da, în până la %d rate %s.', (int) yamaha_audio_opt( 'rates_count' ), yamaha_audio_opt( 'rates_label' ) ) . ' ' . $pay );
		$faq[] = array( 'Pot plăti în rate?', $pay );
	} elseif ( $pay ) {
		$faq[] = array( 'Cum pot plăti?', $pay );
	}

	if ( yamaha_audio_opt( 'returns_text' ) ) {
		$faq[] = array( 'Pot returna produsul?', yamaha_audio_opt( 'returns_text' ) . ', fără să dai o explicație. Ne scrii, iar noi îți spunem pașii.', array( $page( 'politica-retur' ), 'Politica de retur' ) );
	}
	if ( yamaha_audio_opt( 'warranty_text' ) ) {
		$faq[] = array( 'Ce garanție are?', yamaha_audio_opt( 'warranty_text' ) . '. Dacă apare o problemă, vorbești direct cu noi.', array( $page( 'garantie' ), 'Garanție și service' ) );
	}
	$faq[] = array( 'Pot să-l ascult înainte să cumpăr?', 'Da. Îl poți asculta în showroomul nostru din București, cu muzica ta; scrie-ne sau sună-ne și stabilim o oră.', array( $page( 'contact' ), 'Programează o audiție' ) );

	return apply_filters( 'yamaha_audio_product_faq', $faq, $product );
}

function yamaha_audio_single_faq() {
	global $product;
	$faq = yamaha_audio_product_faq( $product );
	if ( count( $faq ) < 2 ) {
		return;
	}
	echo '<section class="hx-section hx-section--tight hx-faq"><h2 class="hx-section__title">' . esc_html__( 'Întrebări frecvente', 'yamaha-audio' ) . '</h2><div class="hx-faq__list">';
	foreach ( $faq as $row ) {
		echo '<details class="hx-faq__item"><summary>' . esc_html( $row[0] ) . '</summary><p>' . esc_html( $row[1] );
		if ( ! empty( $row[2][0] ) ) {
			echo ' <a href="' . esc_url( $row[2][0] ) . '">' . esc_html( $row[2][1] ) . ' →</a>';
		}
		echo '</p></details>';
	}
	echo '</div></section>';
}

/* -------------------------------------------------------------------------
 * A review invitation, some days after the order is completed (Customizer: off until switched on)
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_order_status_completed', function ( $order_id ) {
	if ( ! yamaha_audio_opt( 'review_request_enabled' ) ) {
		return;
	}
	$when = time() + max( 1, (int) yamaha_audio_opt( 'review_request_days' ) ) * DAY_IN_SECONDS;
	if ( function_exists( 'as_schedule_single_action' ) ) {
		if ( ! as_next_scheduled_action( 'yamaha_audio_review_request', array( (int) $order_id ), 'yamaha_audio' ) ) {
			as_schedule_single_action( $when, 'yamaha_audio_review_request', array( (int) $order_id ), 'yamaha_audio' );
		}
	} elseif ( ! wp_next_scheduled( 'yamaha_audio_review_request', array( (int) $order_id ) ) ) {
		wp_schedule_single_event( $when, 'yamaha_audio_review_request', array( (int) $order_id ) );
	}
} );

add_action( 'yamaha_audio_review_request', 'yamaha_audio_send_review_request' );

/** The products of an order a customer can review: [ name, review link ], one per product, reviews open. */
function yamaha_audio_review_request_items( $order ) {
	$items = array();
	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		$parent  = $product && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		if ( ! $parent || 'publish' !== $parent->get_status() || ! comments_open( $parent->get_id() ) ) {
			continue;
		}
		$items[ $parent->get_id() ] = array( wp_strip_all_tags( $parent->get_name() ), $parent->get_permalink() . '#review_form' );
	}
	return array_values( $items );
}

/** Subject and HTML body of the invitation (also used for the preview: wp eval "echo yamaha_audio_review_request_mail( wc_get_order( ID ) )[1];"). */
function yamaha_audio_review_request_mail( $order ) {
	$items = yamaha_audio_review_request_items( $order );
	if ( ! $items ) {
		return null;
	}
	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$name    = trim( (string) $order->get_billing_first_name() );
	$subject = 1 === count( $items ) ? sprintf( 'Cum ți se pare %s?', $items[0][0] ) : sprintf( 'Cum ți se par produsele de la %s?', $site );
	$body    = '<p>' . esc_html( $name ? "Bună, {$name}!" : 'Bună!' ) . '</p>';
	$body   .= '<p>' . esc_html( sprintf( 'Au trecut câteva zile de când ai primit comanda #%s. Ne-ar ajuta mult – pe noi și pe cei care aleg acum – să ne spui, în câteva cuvinte, cum ți se pare. Durează un minut.', $order->get_order_number() ) ) . '</p>';
	foreach ( $items as $row ) {
		$body .= '<p style="margin:0 0 14px;"><strong>' . esc_html( $row[0] ) . '</strong><br><a href="' . esc_url( $row[1] ) . '">' . esc_html__( 'Scrie o recenzie', 'yamaha-audio' ) . ' →</a></p>';
	}
	$body .= '<p>' . esc_html__( 'Dacă ceva nu este în regulă cu produsul sau cu comanda, răspunde la acest e-mail și rezolvăm.', 'yamaha-audio' ) . '</p>';
	$body .= '<p>' . esc_html( sprintf( 'Mulțumim, echipa %s', $site ) ) . '</p>';
	return array( $subject, $body );
}

function yamaha_audio_send_review_request( $order_id ) {
	$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
	if ( ! $order || ! yamaha_audio_opt( 'review_request_enabled' ) || $order->get_meta( '_hx_review_request_sent' ) ) {
		return;
	}
	// Only for orders that are still completed (not refunded or cancelled since), and with an address to write to.
	if ( 'completed' !== $order->get_status() || ! is_email( $order->get_billing_email() ) ) {
		return;
	}
	$mail = yamaha_audio_review_request_mail( $order );
	if ( ! $mail ) {
		return;
	}
	$mailer = WC()->mailer();
	$sent   = $mailer->send( $order->get_billing_email(), $mail[0], $mailer->wrap_message( __( 'Părerea ta contează', 'yamaha-audio' ), $mail[1] ) );
	if ( $sent ) {
		$order->update_meta_data( '_hx_review_request_sent', gmdate( 'c' ) );
		$order->save();
		$order->add_order_note( __( 'Invitație de recenzie trimisă clientului.', 'yamaha-audio' ) );
	}
}
