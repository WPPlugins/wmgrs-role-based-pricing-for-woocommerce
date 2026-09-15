<?php

defined( 'ABSPATH' ) || exit;

/**
 * Applies the matching rule to product prices on the storefront
 * (product pages, loops, cart, checkout, mini-cart).
 */
class WMRBP_Pricing {

	public function __construct() {

		// Simple/external/grouped products.
		add_filter( 'woocommerce_product_get_price', array( $this, 'adjust_product_price' ), 99, 2 );

		// Variations.
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'adjust_variation_price' ), 99, 2 );

		// Variable product price range (cached), plus cache-hash so each role
		// gets its own cached range.
		add_filter( 'woocommerce_variation_prices_price', array( $this, 'adjust_variation_prices' ), 99, 3 );
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'variation_prices_hash' ), 99, 3 );

		// Show the original price struck through when a rule lowers the price.
		add_filter( 'woocommerce_get_price_html', array( $this, 'strikethrough_price_html' ), 100, 2 );

		// WooCommerce hides the selected-variation price when it thinks all
		// variations cost the same. Our price adjustment breaks its sale-price
		// detection (adjusted price never equals the stored sale price), so
		// force the price to display whenever a rule applies to the variation.
		add_filter( 'woocommerce_show_variation_price', array( $this, 'force_show_variation_price' ), 99, 3 );
	}

	/**
	 * Always show the per-variation price when a pricing rule matches it.
	 *
	 * @param bool       $show      Whether WooCommerce would show the price.
	 * @param WC_Product $product   Parent variable product.
	 * @param WC_Product $variation The variation.
	 * @return bool
	 */
	public function force_show_variation_price( $show, $product, $variation ) {

		if ( $show || ! $this->should_adjust() ) {
			return $show;
		}

		return (bool) WMRBP_Rules::match( $product->get_id(), $variation->get_id() );
	}

	/**
	 * Display "was / now" pricing when a rule discounts the product, so
	 * customers can see the deal they are getting (like a WooCommerce sale).
	 *
	 * Applies to simple/external products and single variations. Variable
	 * product ranges keep their adjusted range display.
	 */
	public function strikethrough_price_html( $price_html, $product ) {

		if ( ! $this->should_adjust() || '' === $price_html ) {
			return $price_html;
		}

		if ( 'yes' !== WMRBP_Rules::get_setting( 'show_strikethrough', 'yes' ) ) {
			return $price_html;
		}

		if ( $product->is_type( array( 'variable', 'grouped' ) ) ) {
			return $price_html;
		}

		$parent_id    = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$variation_id = $product->is_type( 'variation' ) ? $product->get_id() : 0;

		$rule = WMRBP_Rules::match( $parent_id, $variation_id );

		if ( ! $rule ) {
			return $price_html;
		}

		// The un-adjusted base price: the product's own sale price if it has
		// one, otherwise its regular price (these are not filtered by us).
		$sale_price = $product->get_sale_price( 'edit' );
		$base       = '' !== $sale_price && null !== $sale_price ? $sale_price : $product->get_regular_price( 'edit' );

		if ( '' === $base || null === $base ) {
			return $price_html;
		}

		$adjusted = WMRBP_Rules::apply_rule( $base, $rule );

		// Only show a saving — markups and equal prices display normally.
		if ( (float) $adjusted >= (float) $base ) {
			return $price_html;
		}

		$base_display     = wc_get_price_to_display( $product, array( 'price' => (float) $base ) );
		$adjusted_display = wc_get_price_to_display( $product, array( 'price' => (float) $adjusted ) );

		return wc_format_sale_price( $base_display, $adjusted_display ) . $product->get_price_suffix();
	}

	/**
	 * Never adjust prices in the admin (order editing, reports) — only on the
	 * storefront and in front-end AJAX.
	 */
	protected function should_adjust() {

		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}

		return true;
	}

	public function adjust_product_price( $price, $product ) {

		if ( ! $this->should_adjust() || '' === $price ) {
			return $price;
		}

		$rule = WMRBP_Rules::match( $product->get_id() );

		return $rule ? WMRBP_Rules::apply_rule( $price, $rule ) : $price;
	}

	public function adjust_variation_price( $price, $variation ) {

		if ( ! $this->should_adjust() || '' === $price ) {
			return $price;
		}

		$rule = WMRBP_Rules::match( $variation->get_parent_id(), $variation->get_id() );

		return $rule ? WMRBP_Rules::apply_rule( $price, $rule ) : $price;
	}

	public function adjust_variation_prices( $price, $variation, $product ) {

		if ( ! $this->should_adjust() || '' === $price ) {
			return $price;
		}

		$rule = WMRBP_Rules::match( $product->get_id(), $variation->get_id() );

		return $rule ? WMRBP_Rules::apply_rule( $price, $rule ) : $price;
	}

	/**
	 * Include the visitor's roles and the rules version in the variation price
	 * cache hash, so cached ranges are per-role.
	 */
	public function variation_prices_hash( $hash, $product, $for_display ) {

		$hash['wmrbp_roles'] = WMRBP_Rules::get_current_user_roles();
		$hash['wmrbp_rules'] = md5( wp_json_encode( WMRBP_Rules::get_rules() ) );

		return $hash;
	}
}
