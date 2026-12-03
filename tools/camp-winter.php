<?php
/**
 * Switches the campaign to the winter sale (3 Dec 2026 – 31 Jan 2027). Everything stays editable in
 * Customizer → Campanie. Run: wp eval-file wp-content/themes/<theme>/tools/camp-winter.php
 */
$mods = array(
	'camp_enabled' => true,
	'camp_name'    => 'Reduceri de iarnă',
	'camp_tagline' => 'Prețuri de iarnă la hi‑fi, până în februarie.',
	'camp_style'   => 'winter',
	'camp_start'   => '2026-12-03',
	'camp_end'     => '2027-01-31 23:59 Europe/Bucharest',
	'camp_bar'     => true,
	'camp_snow'    => true,
	'camp_badge'   => '',
);
foreach ( $mods as $key => $value ) {
	set_theme_mod( $key, $value );
}
if ( function_exists( 'wp_cache_clear_cache' ) ) {
	wp_cache_clear_cache();
}
echo 'campaign: ' . get_theme_mod( 'camp_style' ) . ' until ' . get_theme_mod( 'camp_end' ) . "\n";
