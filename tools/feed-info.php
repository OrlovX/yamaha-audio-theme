<?php
/** Prints the column mapping of the CTX Feed Google feeds (read-only). wp eval-file wp-content/themes/<theme>/tools/feed-info.php */
global $wpdb;
foreach ( $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'wf\_feed\_%' OR option_name LIKE 'wf\_config%'" ) as $name ) {
	$value = get_option( $name );
	$rules = is_array( $value ) && isset( $value['feedrules'] ) ? $value['feedrules'] : $value;
	if ( ! is_array( $rules ) || empty( $rules['mattributes'] ) ) {
		continue;
	}
	echo $name . ' [' . ( $rules['provider'] ?? '' ) . '/' . ( $rules['feedType'] ?? '' ) . '] ' . implode( ' ', array_map( function ( $m, $a ) { return $m . '<' . $a; }, $rules['mattributes'], $rules['attributes'] ) ) . "\n";
}
echo 'plugin: ' . ( defined( 'WOO_FEED_FREE_VERSION' ) ? WOO_FEED_FREE_VERSION : '?' ) . ' cron: ' . wp_date( 'd.m H:i', (int) wp_next_scheduled( 'woo_feed_cron_build_feed' ) ) . "\n";
