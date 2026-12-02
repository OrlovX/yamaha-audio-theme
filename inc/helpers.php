<?php
/**
 * Small helpers used across templates.
 *
 * @package yamaha-audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme option with default (wraps get_theme_mod so defaults live in one place).
 */
function yamaha_audio_opt( $key, $default = '' ) {
	$defaults = yamaha_audio_option_defaults();
	$fallback = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : $default;
	return get_theme_mod( $key, $fallback );
}

/**
 * Inline SVG icon (stroke icons, inherit currentColor).
 */
function yamaha_audio_icon( $name, $size = 20, $label = '' ) {
	$paths = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
		'heart'    => '<path d="M12 20.5l-7.5-7.6a4.6 4.6 0 0 1 6.5-6.5l1 1 1-1a4.6 4.6 0 0 1 6.5 6.5z"/>',
		'cart'     => '<path d="M6 7h12l1 13H5z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
		'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
		'moon'     => '<path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11z"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'chevron'  => '<path d="M9 6l6 6-6 6"/>',
		'building' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>',
		'truck'    => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>',
		'card'     => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/>',
		'pin'      => '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'chat'     => '<path d="M4 5h16v11H9l-5 4z"/>',
		'check'    => '<path d="M5 12l4 4L19 7"/>',
		'expand'   => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'clock'    => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
		'filter'   => '<path d="M4 6h16M7 12h10M10 18h4"/>',
		'laurel'   => '<path d="M12 4c-3 2-5 5-5 9 0 3 2 6 5 7 3-1 5-4 5-7 0-4-2-7-5-9z"/><path d="M12 6v14M7 10c-2-1-3-3-3-5 2 0 4 1 5 3M17 10c2-1 3-3 3-5-2 0-4 1-5 3M6 15c-2 0-3-1-4-3 2-1 4 0 5 1M18 15c2 0 3-1 4-3-2-1-4 0-5 1"/>',
	);
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	$aria = $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true"';
	return sprintf(
		'<svg%s class="hx-icon hx-icon--%s" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">%s</svg>',
		$aria,
		esc_attr( $name ),
		(int) $size,
		(int) $size,
		$paths[ $name ]
	);
}

/**
 * Main product category of a product (or null): Yoast's primary category when set, otherwise the
 * deepest assigned category. Used where a multi-brand shop would show the brand.
 */
function yamaha_audio_product_category( $product ) {
	static $cache = array();
	if ( ! $product ) {
		return null;
	}
	$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	if ( array_key_exists( $id, $cache ) ) {
		return $cache[ $id ];
	}
	$primary = (int) get_post_meta( $id, '_yoast_wpseo_primary_product_cat', true );
	if ( $primary ) {
		$t = get_term( $primary, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			return $cache[ $id ] = $t;
		}
	}
	$terms = get_the_terms( $id, 'product_cat' );
	$best  = null;
	$depth = -1;
	foreach ( is_array( $terms ) ? $terms : array() as $t ) {
		if ( 'uncategorized' === $t->slug ) {
			continue;
		}
		$d = count( get_ancestors( $t->term_id, 'product_cat' ) );
		if ( $d > $depth ) {
			$depth = $d;
			$best  = $t;
		}
	}
	return $cache[ $id ] = $best;
}

/**
 * Format a lei amount the Romanian way: 17.999 lei.
 */
function yamaha_audio_lei( $amount ) {
	$amount = (float) $amount;
	$has_cents = abs( $amount - round( $amount ) ) > 0.004;
	return number_format( $amount, $has_cents ? 2 : 0, ',', '.' ) . ' lei';
}

/**
 * Monthly installment (price / count), or 0 when below the threshold.
 */
function yamaha_audio_installment( $price ) {
	if ( ! yamaha_audio_opt( 'rates_enabled' ) ) {
		return 0;
	}
	$count = max( 2, (int) yamaha_audio_opt( 'rates_count' ) );
	$min   = (float) yamaha_audio_opt( 'rates_min_price' );
	$price = (float) $price;
	if ( $price < $min || $price <= 0 ) {
		return 0;
	}
	return (int) ceil( $price / $count );
}

/**
 * Discount percentage for a product on sale (variable: based on min prices).
 */
function yamaha_audio_discount_percent( $product ) {
	if ( ! $product || ! $product->is_on_sale() ) {
		return 0;
	}
	if ( $product->is_type( 'variable' ) ) {
		$regular = (float) $product->get_variation_regular_price( 'min' );
		$sale    = (float) $product->get_variation_sale_price( 'min' );
	} else {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
	}
	if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
		return 0;
	}
	return (int) round( ( 1 - $sale / $regular ) * 100 );
}

/**
 * Current "active" price used for the installment line.
 */
function yamaha_audio_active_price( $product ) {
	if ( ! $product ) {
		return 0;
	}
	if ( $product->is_type( 'variable' ) ) {
		return (float) $product->get_variation_price( 'min' );
	}
	return (float) $product->get_price();
}

/**
 * Availability of a product, the way the shop talks about it (WooCommerce's is_in_stock() is true for backorders):
 * [ 'kind' => instock|low|backorder|outofstock, 'class' => ok|warn|muted, 'label' => …, 'qty' => int|null ].
 * Variable products aggregate their variations: any purchasable in-stock variation wins, then backorder.
 */
function yamaha_audio_availability( $product ) {
	if ( ! $product ) {
		return array( 'kind' => 'outofstock', 'class' => 'muted', 'label' => '', 'qty' => null );
	}
	if ( $product->is_type( 'variable' ) ) {
		$best = null;
		$rank = array( 'instock' => 0, 'low' => 1, 'backorder' => 2, 'outofstock' => 3 );
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child || ! $child->is_purchasable() ) {
				continue;
			}
			$a = yamaha_audio_availability( $child );
			if ( null === $best || $rank[ $a['kind'] ] < $rank[ $best['kind'] ] ) {
				$best = $a;
			}
		}
		if ( $best ) {
			$best['qty'] = null; // per-variation quantities are shown once a variation is chosen
			return $best;
		}
		return array( 'kind' => 'outofstock', 'class' => 'muted', 'label' => __( 'Stoc epuizat', 'yamaha-audio' ), 'qty' => null );
	}
	$status = $product->get_stock_status();
	$qty    = $product->managing_stock() ? $product->get_stock_quantity() : null;
	if ( 'instock' === $status && ( null === $qty || $qty > 0 ) ) {
		if ( null !== $qty && $qty <= 2 ) {
			return array( 'kind' => 'low', 'class' => 'warn', 'label' => __( 'Ultimele bucăți', 'yamaha-audio' ), 'qty' => (int) $qty );
		}
		return array( 'kind' => 'instock', 'class' => 'ok', 'label' => __( 'În stoc', 'yamaha-audio' ), 'qty' => null === $qty ? null : (int) $qty );
	}
	if ( 'onbackorder' === $status || ( null !== $qty && $qty <= 0 && $product->backorders_allowed() ) ) {
		return array( 'kind' => 'backorder', 'class' => 'warn', 'label' => __( 'La comandă', 'yamaha-audio' ), 'qty' => null );
	}
	return array( 'kind' => 'outofstock', 'class' => 'muted', 'label' => __( 'Stoc epuizat', 'yamaha-audio' ), 'qty' => null );
}

/**
 * Stock state → array( class, label ). Kept for the cards and badges.
 */
function yamaha_audio_stock_state( $product ) {
	$a = yamaha_audio_availability( $product );
	return array( $a['class'], $a['label'] );
}

/**
 * Opening hours as [ dow(1=Mon..7=Sun) => [open, close] ] in minutes since midnight.
 */
function yamaha_audio_hours_table() {
	$parse = function ( $s ) {
		if ( ! preg_match( '/(\d{1,2})[:.](\d{2})\s*-\s*(\d{1,2})[:.](\d{2})/', (string) $s, $m ) ) {
			return null;
		}
		return array( (int) $m[1] * 60 + (int) $m[2], (int) $m[3] * 60 + (int) $m[4] );
	};
	$wd = $parse( yamaha_audio_opt( 'hours_weekday' ) );
	$sa = $parse( yamaha_audio_opt( 'hours_saturday' ) );
	$su = $parse( yamaha_audio_opt( 'hours_sunday' ) );
	return array( 1 => $wd, 2 => $wd, 3 => $wd, 4 => $wd, 5 => $wd, 6 => $sa, 7 => $su );
}

/**
 * Romanian public holidays (zile libere legale) of a year: [ 'Y-m-d' => short name ]. The fixed ones, plus the
 * ones that move with Orthodox Easter (Good Friday, Easter, Easter Monday, Pentecost and its Monday).
 */
function yamaha_audio_public_holidays( $year ) {
	static $cache = array();
	$year = (int) $year;
	if ( isset( $cache[ $year ] ) ) {
		return $cache[ $year ];
	}
	$days = array(
		'01-01' => 'Anul Nou',
		'01-02' => 'Anul Nou',
		'01-06' => 'Boboteaza',
		'01-07' => 'Sf. Ioan',
		'01-24' => 'Ziua Unirii',
		'05-01' => 'Ziua Muncii',
		'06-01' => 'Ziua Copilului',
		'08-15' => 'Sf. Maria',
		'11-30' => 'Sf. Andrei',
		'12-01' => 'Ziua Națională',
		'12-25' => 'Crăciunul',
		'12-26' => 'Crăciunul',
	);
	$out = array();
	foreach ( $days as $md => $name ) {
		$out[ $year . '-' . $md ] = $name;
	}
	// Orthodox Easter: the Julian-calendar date (Meeus), moved to the civil calendar (+13 days until 2099).
	$a      = $year % 4;
	$b      = $year % 7;
	$c      = $year % 19;
	$d      = ( 19 * $c + 15 ) % 30;
	$e      = ( 2 * $a + 4 * $b - $d + 34 ) % 7;
	$month  = intdiv( $d + $e + 114, 31 );
	$day    = ( $d + $e + 114 ) % 31 + 1;
	$easter = ( new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $year, $month, $day ), new DateTimeZone( 'UTC' ) ) )->modify( '+13 days' );
	foreach ( array( -2 => 'Vinerea Mare', 0 => 'Paștele', 1 => 'Paștele', 49 => 'Rusaliile', 50 => 'Rusaliile' ) as $offset => $name ) {
		$out[ $easter->modify( ( $offset >= 0 ? '+' : '' ) . $offset . ' days' )->format( 'Y-m-d' ) ] = $name;
	}
	ksort( $out );
	$cache[ $year ] = $out;
	return $out;
}

/**
 * Days the showroom is closed although the weekly programme says open: the public holidays, plus any dates typed
 * in the Customizer ("Zile închise suplimentare", e.g. "2026-12-24, 2026-12-31: Inventar"). Dates listed under
 * "Zile lucrate" are open even if they are a public holiday. Returns [ 'Y-m-d' => name ] from today, $days ahead.
 */
function yamaha_audio_closed_days( $days = 75 ) {
	$parse = function ( $text ) {
		$out = array();
		foreach ( preg_split( '/[,;\n]+/', (string) $text ) as $piece ) {
			if ( preg_match( '/(\d{4})-(\d{1,2})-(\d{1,2})\s*:?\s*(.*)$/', trim( $piece ), $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
				$out[ sprintf( '%04d-%02d-%02d', $m[1], $m[2], $m[3] ) ] = trim( $m[4] );
			}
		}
		return $out;
	};
	$extra  = $parse( yamaha_audio_opt( 'hours_closed_dates' ) );
	$worked = $parse( yamaha_audio_opt( 'hours_open_dates' ) );
	$today  = current_datetime();
	$all    = yamaha_audio_public_holidays( (int) $today->format( 'Y' ) ) + yamaha_audio_public_holidays( (int) $today->format( 'Y' ) + 1 );
	foreach ( $extra as $date => $name ) {
		$all[ $date ] = '' !== $name ? $name : ( $all[ $date ] ?? '' );
	}
	$from = $today->format( 'Y-m-d' );
	$to   = $today->modify( '+' . (int) $days . ' days' )->format( 'Y-m-d' );
	$out  = array();
	foreach ( $all as $date => $name ) {
		if ( $date >= $from && $date <= $to && ! isset( $worked[ $date ] ) ) {
			$out[ $date ] = $name;
		}
	}
	ksort( $out );
	return (array) apply_filters( 'yamaha_audio_closed_days', $out );
}

/**
 * The attributes a live open/closed label carries so the script can keep it right on cached pages:
 * the weekly programme and the closed days ahead.
 */
function yamaha_audio_open_attrs() {
	$hours = wp_json_encode( array_map( function ( $r ) { return $r ?: null; }, yamaha_audio_hours_table() ) );
	return " data-hx-hours='" . esc_attr( $hours ) . "' data-hx-closed='" . esc_attr( wp_json_encode( (object) yamaha_audio_closed_days() ) ) . "'";
}

/**
 * Open/closed state right now (site timezone): [ is_open, label ]. Public holidays count as closed days.
 */
function yamaha_audio_open_state() {
	$table  = yamaha_audio_hours_table();
	$closed = yamaha_audio_closed_days();
	$now    = current_datetime(); // site timezone
	$dow    = (int) $now->format( 'N' );
	$mins   = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
	$fmt    = function ( $m ) { return sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 ); };
	$days   = array( 1 => 'luni', 2 => 'marți', 3 => 'miercuri', 4 => 'joi', 5 => 'vineri', 6 => 'sâmbătă', 7 => 'duminică' );

	$date    = $now->format( 'Y-m-d' );
	$holiday = array_key_exists( $date, $closed );
	$today   = $holiday ? null : $table[ $dow ];
	if ( $today && $mins >= $today[0] && $mins < $today[1] ) {
		return array( true, sprintf( __( 'Deschis acum · până la %s', 'yamaha-audio' ), $fmt( $today[1] ) ) );
	}
	if ( $today && $mins < $today[0] ) {
		return array( false, sprintf( __( 'Deschidem azi la %s', 'yamaha-audio' ), $fmt( $today[0] ) ) );
	}
	// "Closed today" is said only when today would normally be a working day.
	$prefix = $holiday && $table[ $dow ] ? ( '' !== $closed[ $date ] ? sprintf( __( 'Închis azi (%s) · ', 'yamaha-audio' ), $closed[ $date ] ) : __( 'Închis azi · ', 'yamaha-audio' ) ) : '';
	for ( $i = 1; $i <= 21; $i++ ) {
		$next = $now->modify( '+' . $i . ' days' );
		$d    = (int) $next->format( 'N' );
		if ( $table[ $d ] && ! array_key_exists( $next->format( 'Y-m-d' ), $closed ) ) {
			$when = 1 === $i ? __( 'mâine', 'yamaha-audio' ) : ( $i <= 6 ? $days[ $d ] : sprintf( '%s, %s', $days[ $d ], $next->format( 'j.m' ) ) );
			$text = sprintf( __( 'Ne vedem %1$s de la %2$s', 'yamaha-audio' ), $when, $fmt( $table[ $d ][0] ) );
			return array( false, $prefix ? $prefix . lcfirst( $text ) : $text );
		}
	}
	return array( false, __( 'Închis', 'yamaha-audio' ) );
}

/**
 * WhatsApp link from the configured number.
 */
function yamaha_audio_whatsapp_url( $text = '' ) {
	$number = preg_replace( '/[^0-9]/', '', (string) yamaha_audio_opt( 'whatsapp' ) );
	if ( ! $number ) {
		return '';
	}
	$url = 'https://wa.me/' . $number;
	if ( $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}
	return $url;
}

/**
 * Base query args shared by all homepage product pickers:
 * published, visible in catalog, in stock, not in excluded categories.
 */
function yamaha_audio_home_base_args( $limit ) {
	$vis = wc_get_product_visibility_term_ids();
	$tax = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array_values( array_filter( array( $vis['exclude-from-catalog'] ?? 0, $vis['outofstock'] ?? 0 ) ) ),
			'operator' => 'NOT IN',
		),
	);
	$exclude = array_filter( array_map( 'trim', explode( ',', (string) yamaha_audio_opt( 'home_exclude_cats' ) ) ) );
	if ( $exclude ) {
		$tax[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $exclude,
			'operator' => 'NOT IN',
		);
	}
	return array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) $limit,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'fields'              => 'ids',
		'tax_query'           => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
	);
}

/**
 * Products for the homepage grid, by source: sale | bestsellers | featured | newest.
 * "sale" and "bestsellers" both order by popularity, so the first card is the one people buy.
 */
function yamaha_audio_home_products( $limit = 8, $source = null ) {
	static $cache = array();
	$source = $source ?: yamaha_audio_opt( 'home_products_source' );
	$key    = $source . ':' . $limit;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$args = yamaha_audio_home_base_args( $limit );

	switch ( $source ) {
		case 'sale':
			$ids = wc_get_product_ids_on_sale();
			if ( empty( $ids ) ) {
				return $cache[ $key ] = array();
			}
			$args['post__in'] = $ids;
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = 'meta_value_num date';
			$args['order']    = 'DESC';
			break;
		case 'featured':
			$args['tax_query'][] = array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'featured' );
			$args['orderby']     = 'menu_order title';
			$args['order']       = 'ASC';
			break;
		case 'newest':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		case 'bestsellers':
		default:
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
	}

	$ids = get_posts( $args );
	return $cache[ $key ] = array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
}

/**
 * Products of one product category (by slug), most popular first.
 */
function yamaha_audio_term_products( $slug, $limit = 4, $tax = 'product_cat' ) {
	$args = yamaha_audio_home_base_args( $limit );
	$args['tax_query'][] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => $slug );
	$args['meta_key']    = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
	$args['orderby']     = 'meta_value_num date';
	$args['order']       = 'DESC';
	$ids = get_posts( $args );
	return array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
}

/**
 * Home rows configured in the Customizer (product-category slug per line): [ [slug, title, term], … ].
 */
function yamaha_audio_home_rows() {
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) yamaha_audio_opt( 'home_rows' ) ) as $line ) {
		$line = trim( $line );
		if ( ! $line ) {
			continue;
		}
		list( $slug, $title ) = array_pad( array_map( 'trim', explode( '|', $line, 2 ) ), 2, '' );
		$term = get_term_by( 'slug', sanitize_title( $slug ), 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$rows[] = array( 'slug' => $term->slug, 'title' => $title ?: $term->name, 'term' => $term );
	}
	return $rows;
}

/**
 * Product for the homepage hero: configured ID, else the most popular on-sale product.
 */
function yamaha_audio_hero_product() {
	static $product = false;
	if ( false !== $product ) {
		return $product;
	}
	$product = null;
	$id      = (int) yamaha_audio_opt( 'hero_product' );
	if ( $id ) {
		$p = wc_get_product( $id );
		if ( $p && 'publish' === $p->get_status() ) {
			return $product = $p;
		}
	}
	foreach ( array( 'sale', 'bestsellers' ) as $source ) {
		$found = yamaha_audio_home_products( 1, $source );
		if ( $found ) {
			return $product = $found[0];
		}
	}
	return $product;
}

/**
 * Description HTML with the imported junk removed: repeated name-only headings/paragraphs,
 * dead shortcodes, "/h4&gt;" fragments.
 */
/**
 * Shared pre-clean for imported product HTML (short + long descriptions):
 * hidden blocks, empty images, brand-logo/award templates, dead shortcodes, broken heading fragments.
 */
function yamaha_audio_preclean_html( $html ) {
	$html = (string) $html;
	if ( '' === $html ) {
		return '';
	}
	$html = preg_replace( '/<(h[1-6]|p|div|span)[^>]*style="[^"]*display\s*:\s*none[^"]*"[^>]*>.*?<\/\1>/is', '', $html );
	$html = preg_replace( '/<div class="(brand-logo|short-description-awards)">.*?<\/div>/is', '', $html );
	$html = preg_replace( '/<img[^>]*src=""[^>]*>/i', '', $html );
	$html = preg_replace( '/\[[^\]]+\]/', '', $html );
	$html = preg_replace( '/\/h[1-6]&gt;|(?<!<)\/h[1-6]>/i', '', $html ); // only stray fragments, never a real closing tag
	$html = preg_replace( '/(&lt;|<)(?=\s*(<\/|\r|\n|$))/', '', $html ); // "Title<" fragments
	$html = preg_replace( '/<(p|div)>\s*(&nbsp;|\s)*<\/\1>/i', '', $html ); // empty paragraphs
	return yamaha_audio_fix_heading_blocks( $html );
}

/**
 * Pasted descriptions sometimes leave a heading open around whole lists/paragraphs
 * ("<h2>Title<ul>…</ul></h2>"), which renders everything in heading size and weight.
 * Move block children out of headings, after the heading, in order.
 */
function yamaha_audio_fix_heading_blocks( $html ) {
	if ( ! class_exists( 'DOMDocument' ) || ! preg_match( '/<h[1-6][\s>]/i', $html ) ) {
		return $html;
	}
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$ok = $doc->loadHTML( '<?xml encoding="utf-8" ?><div id="hxroot">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	if ( ! $ok ) {
		return $html;
	}
	$blocks = array( 'ul', 'ol', 'p', 'div', 'table', 'blockquote', 'figure', 'pre', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
	foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $tag ) {
		$headings = iterator_to_array( $doc->getElementsByTagName( $tag ) );
		foreach ( $headings as $heading ) {
			if ( ! $heading->parentNode ) {
				continue;
			}
			$after = $heading;
			foreach ( iterator_to_array( $heading->childNodes ) as $child ) {
				if ( XML_ELEMENT_NODE === $child->nodeType && in_array( strtolower( $child->nodeName ), $blocks, true ) ) {
					$heading->removeChild( $child );
					if ( $after->nextSibling ) {
						$heading->parentNode->insertBefore( $child, $after->nextSibling );
					} else {
						$heading->parentNode->appendChild( $child );
					}
					$after = $child;
				}
			}
			if ( '' === trim( $heading->textContent ) && ! $heading->getElementsByTagName( 'img' )->length ) {
				$heading->parentNode->removeChild( $heading );
			}
		}
	}
	$root = $doc->getElementById( 'hxroot' );
	if ( ! $root ) {
		return $html;
	}
	$out = '';
	foreach ( $root->childNodes as $node ) {
		$out .= $doc->saveHTML( $node );
	}
	return preg_replace( '/<(p|div)>\s*(&nbsp;|\s)*<\/\1>/i', '', $out );
}

/**
 * Is this text just the product name (or a trivial variant of it)?
 */
function yamaha_audio_is_name_like( $text, $product ) {
	$t = trim( preg_replace( '/\s+/', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	$n = trim( preg_replace( '/\s+/', ' ', html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ) ) );
	if ( '' === $t ) {
		return true;
	}
	$norm = function ( $s ) { return mb_strtolower( preg_replace( '/[^\p{L}\p{N}]+/u', '', $s ) ); };
	$tn   = $norm( $t );
	$nn   = $norm( $n );
	if ( $tn === $nn || ( mb_strlen( $tn ) < mb_strlen( $nn ) + 20 && ( false !== mb_strpos( $nn, $tn ) || false !== mb_strpos( $tn, $nn ) ) ) ) {
		return true;
	}
	// Name repeated several times in one block ("X X X")
	if ( mb_strlen( $nn ) > 8 && substr_count( $tn, $nn ) >= 2 && mb_strlen( $tn ) < mb_strlen( $nn ) * 4 ) {
		return true;
	}
	// Mostly the same words as the name (e.g. the name without the brand): a label, not a sentence.
	$tw = array_filter( preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $t ) ) );
	$nw = array_filter( preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $n ) ) );
	if ( $tw && count( $tw ) <= 12 ) {
		$hits = count( array_intersect( $tw, $nw ) );
		if ( $hits / count( $tw ) >= 0.7 ) {
			return true;
		}
	}
	if ( false !== mb_stripos( $t, 'Hi-Fi Expert' ) && mb_strlen( $t ) < 40 ) {
		return true;
	}
	return false;
}

function yamaha_audio_clean_description( $product ) {
	$html = yamaha_audio_preclean_html( $product->get_description() );
	if ( ! $html ) {
		return '';
	}
	// Blocks whose text is only the product name (or a short variant of it).
	$html = preg_replace_callback(
		'/<(h[1-6]|p|div|strong)[^>]*>(.*?)<\/\1>/is',
		function ( $m ) use ( $product ) {
			return yamaha_audio_is_name_like( wp_strip_all_tags( $m[2] ), $product ) && ! preg_match( '/<img/i', $m[2] ) ? '' : $m[0];
		},
		$html
	);
	// Demote any h1 to h2 (the page already has its h1) and drop leading <br>s.
	$html = preg_replace( '/<(\/?)h1\b/i', '<$1h2', $html );
	$html = preg_replace( '/^(\s*<br\s*\/?>)+/i', '', trim( $html ) );
	return trim( wp_strip_all_tags( $html ) ) === '' ? '' : $html;
}

/**
 * Spec rows from product attributes: visible, short values (the brand attribute is skipped). [ [label, value], … ]
 */
function yamaha_audio_spec_rows( $product ) {
	$skip = array( 'pa_producator', 'pa_brand', 'pa_disponibil-in-showroom', 'pa_testeaza-in-showroom', 'pa_pa', 'pa_pa1' ); // brand is always Yamaha; the rest are internal
	$rows = array();
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
			continue;
		}
		$name = $attribute->get_name();
		if ( in_array( $name, $skip, true ) ) {
			continue;
		}
		if ( $attribute->is_taxonomy() ) {
			$values = wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'names' ) );
		} else {
			$values = array_map( 'trim', $attribute->get_options() );
		}
		$values = array_values( array_filter( array_map( function ( $v ) { return trim( html_entity_decode( wp_strip_all_tags( $v ), ENT_QUOTES, 'UTF-8' ) ); }, $values ) ) );
		if ( ! $values ) {
			continue;
		}
		$value = implode( ' · ', $values );
		if ( mb_strlen( $value ) > 160 ) {
			$value = wp_trim_words( $value, 24, '…' );
		}
		$label = wc_attribute_label( $name, $product );
		$label = ucfirst( mb_strtolower( $label ) ) === $label ? $label : $label;
		$rows[] = array( $label, $value );
	}
	return $rows;
}

/**
 * One-sentence lead for a product: first real sentence of the (short) description.
 */
function yamaha_audio_product_lead( $product, $max_words = 32 ) {
	$name   = trim( $product->get_name() );
	$pieces = array();
	foreach ( array( $product->get_short_description(), $product->get_description() ) as $html ) {
		if ( ! $html ) {
			continue;
		}
		$html = yamaha_audio_preclean_html( strip_shortcodes( $html ) );
		$html = preg_replace( '/\/?h[1-6]&gt;|(?<!<)\/h[1-6]>/i', '</p><p>', $html ); // broken heading fragments act as block breaks
		// Split on block boundaries so headings that just repeat the product name can be dropped.
		$blocks = preg_split( '/<\/?(p|h[1-6]|li|div|br)[^>]*>/i', $html );
		foreach ( $blocks as $b ) {
			$t = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $b ), ENT_QUOTES, 'UTF-8' ) ) );
			$t = trim( $t, " \t\n\r\0\x0B-–·:" );
			if ( mb_strlen( $t ) < 30 ) {
				continue; // too short to be a sentence (names, labels, "h4>" junk)
			}
			if ( yamaha_audio_is_name_like( $t, $product ) ) {
				continue; // the product name again
			}
			// Model number + a few words (e.g. "Amplificator integrat A-S701 Hi-Fi Expert Yamaha Audio"): a label, not a sentence.
			if ( ! preg_match( '/[.!?,;:]/u', $t ) && str_word_count( $t ) <= 9 ) {
				continue;
			}
			if ( preg_match( '/^[A-ZĂÂÎȘȚ0-9][^.!?]{0,60}$/u', $t ) && mb_strlen( $t ) < 60 ) {
				continue; // a bare heading
			}
			$pieces[] = $t;
			if ( count( $pieces ) >= 2 ) {
				break 2;
			}
		}
	}
	if ( ! $pieces ) {
		return '';
	}
	$text = implode( ' ', $pieces );
	if ( preg_match( '/^(.{40,220}?[.!?])(\s|$)/u', $text, $m ) ) {
		return $m[1];
	}
	return wp_trim_words( $text, $max_words, '…' );
}

/**
 * Top-level product categories for the homepage tiles.
 */
function yamaha_audio_home_categories( $limit = 6 ) {
	$exclude = array_filter( array_map( 'trim', explode( ',', (string) yamaha_audio_opt( 'home_categories_exclude' ) ) ) );
	$terms   = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$terms = array_values( array_filter( $terms, function ( $t ) use ( $exclude ) {
		return ! in_array( $t->slug, $exclude, true );
	} ) );
	return array_slice( $terms, 0, (int) $limit );
}

/**
 * "Shop by type" chips for the home page: second-level product categories with products, most
 * populated first (accessories and the excluded categories left out). [ term, … ]
 */
function yamaha_audio_type_chips( $limit = 10 ) {
	$exclude = array_filter( array_map( 'trim', explode( ',', (string) yamaha_audio_opt( 'home_categories_exclude' ) ) ) );
	$terms   = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$out = array();
	foreach ( $terms as $t ) {
		if ( ! $t->parent || in_array( $t->slug, $exclude, true ) || 0 === strpos( $t->slug, 'accesorii' ) ) {
			continue;
		}
		$parent = get_term( $t->parent, 'product_cat' );
		if ( $parent && ! is_wp_error( $parent ) && ( in_array( $parent->slug, $exclude, true ) || 0 === strpos( $parent->slug, 'accesorii' ) ) ) {
			continue;
		}
		$out[] = $t;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Image for a category tile: the category's own thumbnail, else the best-selling in-stock
 * product's image in that category.
 */
function yamaha_audio_category_image_id( $term ) {
	$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb ) {
		return $thumb;
	}
	$cache_key = 'hx_cat_img_' . $term->term_id;
	$cached    = get_transient( $cache_key );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	$ids = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_key'       => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
		'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	$img = 0;
	foreach ( $ids as $pid ) {
		$t = (int) get_post_thumbnail_id( $pid );
		if ( $t ) {
			$img = $t;
			break;
		}
	}
	set_transient( $cache_key, $img, 6 * HOUR_IN_SECONDS );
	return $img;
}

/**
 * Child category names, comma separated, for a tile's subtitle.
 */
function yamaha_audio_category_children_label( $term, $max = 3 ) {
	$children = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $term->term_id, 'hide_empty' => true, 'number' => $max, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $children ) || empty( $children ) ) {
		return $term->description ? wp_strip_all_tags( $term->description ) : '';
	}
	return implode( ' · ', wp_list_pluck( $children, 'name' ) );
}

/**
 * The active sale campaign (Black Friday Sound Edition, Winter Sales…) or null.
 * Enabled in the Customizer, optionally fenced by start/end dates (site timezone).
 */
function yamaha_audio_campaign() {
	static $camp = false;
	if ( false !== $camp ) {
		return $camp;
	}
	$camp = null;
	// Preview of a campaign look, for this page view only: ?hx_camp=winter (or red, black…), optional &hx_camp_name=…
	$preview = isset( $_GET['hx_camp'] ) ? sanitize_key( wp_unslash( $_GET['hx_camp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $preview && in_array( $preview, array( 'neon', 'black', 'winter', 'red' ), true ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		$names = array( 'winter' => array( 'Reduceri de iarnă', 'Prețuri de iarnă la hi‑fi, până în februarie.' ), 'red' => array( 'Sărbători de iarnă', 'Oferte de sărbători: cadouri care se aud.' ) );
		$name  = isset( $_GET['hx_camp_name'] ) ? sanitize_text_field( wp_unslash( $_GET['hx_camp_name'] ) ) : ( $names[ $preview ][0] ?? (string) yamaha_audio_opt( 'camp_name' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$end   = current_datetime()->getTimestamp() + 12 * DAY_IN_SECONDS;
		$camp  = array(
			'name'    => $name ?: 'Sale',
			'tagline' => $names[ $preview ][1] ?? (string) yamaha_audio_opt( 'camp_tagline' ),
			'style'   => $preview,
			'badge'   => $name ?: 'Sale',
			'end_ts'  => $end,
			'end_txt' => wp_date( 'j F', $end ),
			'url'     => get_page_by_path( 'promotii' ) ? get_permalink( get_page_by_path( 'promotii' ) ) : home_url( '/' ),
		);
		return $camp;
	}
	if ( ! yamaha_audio_opt( 'camp_enabled' ) ) {
		return $camp;
	}
	$tz    = wp_timezone();
	$now   = current_datetime()->getTimestamp();
	$start = trim( (string) yamaha_audio_opt( 'camp_start' ) );
	$end   = trim( (string) yamaha_audio_opt( 'camp_end' ) );
	$start_ts = $start ? ( date_create( $start, $tz ) ? date_create( $start, $tz )->getTimestamp() : 0 ) : 0;
	$end_ts   = $end ? ( date_create( $end, $tz ) ? date_create( $end, $tz )->getTimestamp() : 0 ) : 0;
	if ( $end_ts && ! preg_match( '/\d{1,2}:\d{2}/', $end ) ) {
		$end_ts += DAY_IN_SECONDS - 1; // a bare date means "until the end of that day"
	}
	if ( ( $start_ts && $now < $start_ts ) || ( $end_ts && $now > $end_ts ) ) {
		return $camp;
	}
	$style = (string) yamaha_audio_opt( 'camp_style' );
	$camp  = array(
		'name'    => (string) yamaha_audio_opt( 'camp_name' ) ?: 'Sale',
		'tagline' => (string) yamaha_audio_opt( 'camp_tagline' ),
		'style'   => in_array( $style, array( 'neon', 'black', 'winter', 'red' ), true ) ? $style : 'neon',
		'badge'   => (string) yamaha_audio_opt( 'camp_badge' ) ?: (string) yamaha_audio_opt( 'camp_name' ),
		'end_ts'  => $end_ts,
		'end_txt' => $end_ts ? wp_date( 'j F', $end_ts ) : '',
		'url'     => (string) yamaha_audio_opt( 'camp_url' ) ?: ( get_page_by_path( 'promotii' ) ? get_permalink( get_page_by_path( 'promotii' ) ) : ( class_exists( 'WooCommerce' ) ? add_query_arg( 'orderby', 'popularity', wc_get_page_permalink( 'shop' ) ) : home_url( '/' ) ) ),
	);
	return $camp;
}

/**
 * Is this product part of the campaign? (any product on sale while a campaign is active)
 */
function yamaha_audio_in_campaign( $product ) {
	return $product && yamaha_audio_campaign() && $product->is_on_sale();
}

/**
 * The "can be auditioned in the showroom" attribute, whichever slug the catalogue uses ('' when none).
 */
function yamaha_audio_showroom_tax() {
	static $tax = null;
	if ( null === $tax ) {
		$tax = '';
		foreach ( array( 'pa_testeaza-in-showroom', 'pa_disponibil-in-showroom' ) as $t ) {
			if ( taxonomy_exists( $t ) ) {
				$tax = $t;
				break;
			}
		}
	}
	return $tax;
}

/**
 * tax_query clause selecting products flagged for the showroom: the "yes" terms when they exist, else any term.
 */
function yamaha_audio_showroom_tax_query() {
	$tax = yamaha_audio_showroom_tax();
	if ( ! $tax ) {
		return array();
	}
	$yes = get_terms( array( 'taxonomy' => $tax, 'slug' => array( 'da', 'yes', '1', 'true', 'in-showroom' ), 'hide_empty' => false, 'fields' => 'slugs' ) );
	if ( ! is_wp_error( $yes ) && $yes ) {
		return array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => array_values( $yes ), 'operator' => 'IN' );
	}
	return array( 'taxonomy' => $tax, 'operator' => 'EXISTS' );
}

/**
 * Social profiles set in the Customizer: [ key => [ label, url, icon class ] ]. Icons come from the
 * Font Awesome plugin when it is active; the text label is always rendered, so nothing depends on it.
 */
function yamaha_audio_social_links() {
	$all = array(
		'facebook'  => array( 'Facebook', 'fab fa-facebook-f' ),
		'instagram' => array( 'Instagram', 'fab fa-instagram' ),
		'youtube'   => array( 'YouTube', 'fab fa-youtube' ),
		'tiktok'    => array( 'TikTok', 'fab fa-tiktok' ),
	);
	$out = array();
	foreach ( $all as $key => $def ) {
		$url = trim( (string) yamaha_audio_opt( 'social_' . $key ) );
		if ( $url && filter_var( $url, FILTER_VALIDATE_URL ) ) {
			$out[ $key ] = array( 'label' => $def[0], 'url' => $url, 'icon' => $def[1] );
		}
	}
	return apply_filters( 'yamaha_audio_social_links', $out );
}
