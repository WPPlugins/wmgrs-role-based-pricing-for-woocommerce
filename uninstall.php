<?php
/**
 * Clean up plugin data on uninstall.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The Pro plugin and the B2B Managers Suite read these same options
// and meta. While either is installed (active or not), keep them so
// removing the free plugin never wipes the Pro or suite setup.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

foreach ( array_keys( get_plugins() ) as $wmgrs_installed ) {
	if ( in_array( basename( $wmgrs_installed ), array( 'wmrbp-role-based-pricing-pro.php', 'b2b-by-woomanagers.php' ), true ) ) {
		return;
	}
}

delete_option( 'wmrbp_rules' );
delete_option( 'wmrbp_settings' );
