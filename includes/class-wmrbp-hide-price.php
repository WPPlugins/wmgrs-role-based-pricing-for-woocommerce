<?php

defined( 'ABSPATH' ) || exit;

/**
 * Optionally hides prices and purchasing from logged-out visitors.
 */
class WMRBP_Hide_Price {

	public function __construct() {

		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		add_filter( 'woocommerce_get_price_html', array( $this, 'maybe_hide_price_html' ), 999, 2 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'maybe_disable_purchasing' ), 999, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'maybe_disable_purchasing' ), 999, 2 );
		add_action( 'wp', array( $this, 'maybe_remove_loop_add_to_cart' ) );
	}

	protected function active() {
		return ! is_user_logged_in() && 'yes' === WMRBP_Rules::get_setting( 'hide_price_guests', 'no' );
	}

	public function maybe_hide_price_html( $price_html, $product ) {

		if ( ! $this->active() ) {
			return $price_html;
		}

		$text = WMRBP_Rules::get_setting( 'hide_price_text', __( 'Login to see prices', 'wmgrs-role-based-pricing-for-woocommerce' ) );

		$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();

		return '<a class="wmrbp-login-to-see" href="' . esc_url( $account_url ) . '">' . esc_html( $text ) . '</a>';
	}

	public function maybe_disable_purchasing( $purchasable, $product ) {

		if ( $this->active() && 'yes' === WMRBP_Rules::get_setting( 'disable_purchasing', 'yes' ) ) {
			return false;
		}

		return $purchasable;
	}

	public function maybe_remove_loop_add_to_cart() {

		if ( $this->active() && 'yes' === WMRBP_Rules::get_setting( 'disable_purchasing', 'yes' ) ) {
			remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
		}
	}
}
