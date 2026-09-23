<?php
/**
 * Plugin Name: WMGRs Role Based Pricing for WooCommerce
 * Plugin URI: https://woomanagers.com/extensions/role-based-pricing-for-woocommerce/
 * Description: Set different prices per user role — percentage discounts, fixed discounts, or fixed prices — storewide or for specific products. Hide prices from guests.
 * Version: 1.1.2
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 4.0
 * WC tested up to: 10.1
 * Author: WooManagers (WMGRs)
 * Author URI: https://woomanagers.com/
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: wmgrs-role-based-pricing-for-woocommerce
 * Domain Path: /languages/
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WMRBP_VERSION' ) ) {
	define( 'WMRBP_VERSION', '1.1.2' );
}

if ( ! defined( 'WMRBP_PLUGIN_DIR' ) ) {
	define( 'WMRBP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'WMRBP_URL' ) ) {
	define( 'WMRBP_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Declare HPOS compatibility (we don't touch order storage, but declaring
 * avoids the incompatibility warning).
 */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'Role Based Pricing for WooCommerce requires WooCommerce to be installed and active.', 'wmgrs-role-based-pricing-for-woocommerce' );
			echo '</p></div>';
		} );
		return;
	}

	include_once WMRBP_PLUGIN_DIR . 'includes/class-wmrbp-rules.php';
	include_once WMRBP_PLUGIN_DIR . 'includes/class-wmrbp-pricing.php';
	include_once WMRBP_PLUGIN_DIR . 'includes/class-wmrbp-hide-price.php';

	new WMRBP_Pricing();
	new WMRBP_Hide_Price();

	if ( is_admin() ) {
		include_once WMRBP_PLUGIN_DIR . 'includes/class-wmrbp-admin.php';
		new WMRBP_Admin();
	}
}, 20 );
