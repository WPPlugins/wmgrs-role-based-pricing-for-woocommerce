<?php

defined( 'ABSPATH' ) || exit;

/**
 * Rule storage and matching.
 *
 * Rules live in the 'wmrbp_rules' option as an ordered array:
 *
 * [
 *   'rule_ab12cd34' => [
 *     'name'        => 'Wholesale 20% off',
 *     'role'        => 'wholesale',        // any WP role key, or 'guest' for logged-out visitors
 *     'adjust_type' => 'percent_discount', // percent_discount | fixed_discount | fixed_price | percent_markup
 *     'amount'      => '20',
 *     'apply_to'    => 'all',              // all | products
 *     'product_ids' => [ 12, 34 ],
 *     'enabled'     => 'yes',
 *   ],
 * ]
 *
 * The FIRST enabled rule (top to bottom) that matches the current user's role
 * and the product wins. Order = priority.
 */
class WMRBP_Rules {

	const OPTION_RULES    = 'wmrbp_rules';
	const OPTION_SETTINGS = 'wmrbp_settings';

	public static function get_rule_defaults() {
		return array(
			'name'        => '',
			'role'        => '',
			'adjust_type' => 'percent_discount',
			'amount'      => '',
			'apply_to'    => 'all',
			'product_ids' => array(),
			'enabled'     => 'yes',
		);
	}

	/**
	 * @return array All rules keyed by rule id, in priority order.
	 */
	public static function get_rules() {
		$rules = get_option( self::OPTION_RULES, array() );

		if ( ! is_array( $rules ) ) {
			$rules = array();
		}

		foreach ( $rules as $id => $rule ) {
			$rules[ $id ] = wp_parse_args( $rule, self::get_rule_defaults() );
		}

		return $rules;
	}

	public static function get_rule( $id ) {
		$rules = self::get_rules();
		return isset( $rules[ $id ] ) ? $rules[ $id ] : null;
	}

	public static function save_rule( $data, $id = null ) {
		$rules = self::get_rules();

		if ( empty( $id ) ) {
			$id = 'rule_' . substr( md5( uniqid( 'wmrbp', true ) ), 0, 8 );
		}

		$existing     = isset( $rules[ $id ] ) ? $rules[ $id ] : self::get_rule_defaults();
		$rules[ $id ] = wp_parse_args( $data, $existing );

		update_option( self::OPTION_RULES, $rules, false );

		return $id;
	}

	public static function delete_rule( $id ) {
		$rules = self::get_rules();
		unset( $rules[ $id ] );
		update_option( self::OPTION_RULES, $rules, false );
	}

	/**
	 * Move a rule one position up or down (priority).
	 */
	public static function move_rule( $id, $direction ) {

		$rules = self::get_rules();
		$keys  = array_keys( $rules );
		$pos   = array_search( $id, $keys, true );

		if ( false === $pos ) {
			return;
		}

		$new_pos = ( 'up' === $direction ) ? $pos - 1 : $pos + 1;

		if ( $new_pos < 0 || $new_pos >= count( $keys ) ) {
			return;
		}

		$swap             = $keys[ $new_pos ];
		$keys[ $new_pos ] = $keys[ $pos ];
		$keys[ $pos ]     = $swap;

		$reordered = array();
		foreach ( $keys as $key ) {
			$reordered[ $key ] = $rules[ $key ];
		}

		update_option( self::OPTION_RULES, $reordered, false );
	}

	/**
	 * Sanitize a raw $_POST rule payload.
	 */
	public static function sanitize_rule_input( $raw ) {

		$clean = array();

		$clean['name'] = isset( $raw['name'] ) ? sanitize_text_field( wp_unslash( $raw['name'] ) ) : '';

		$clean['role'] = isset( $raw['role'] ) ? sanitize_key( $raw['role'] ) : '';
		if ( 'guest' !== $clean['role'] && ! array_key_exists( $clean['role'], self::get_role_choices() ) ) {
			$clean['role'] = '';
		}

		$allowed_types        = array( 'percent_discount', 'fixed_discount', 'fixed_price', 'percent_markup' );
		$clean['adjust_type'] = isset( $raw['adjust_type'] ) && in_array( $raw['adjust_type'], $allowed_types, true )
			? $raw['adjust_type']
			: 'percent_discount';

		$amount          = isset( $raw['amount'] ) ? wc_format_decimal( wp_unslash( $raw['amount'] ) ) : '';
		$clean['amount'] = ( '' !== $amount && (float) $amount >= 0 ) ? (string) $amount : '';

		$clean['apply_to'] = ( isset( $raw['apply_to'] ) && 'products' === $raw['apply_to'] ) ? 'products' : 'all';

		$clean['product_ids'] = array();
		if ( isset( $raw['product_ids'] ) && is_array( $raw['product_ids'] ) ) {
			$clean['product_ids'] = array_values( array_filter( array_map( 'absint', $raw['product_ids'] ) ) );
		}

		if ( 'products' === $clean['apply_to'] && empty( $clean['product_ids'] ) ) {
			$clean['apply_to'] = 'all';
		}

		$clean['enabled'] = ( isset( $raw['enabled'] ) && 'yes' === $raw['enabled'] ) ? 'yes' : 'no';

		return $clean;
	}

	/**
	 * Role choices for the rule form: all editable roles plus "guest".
	 */
	public static function get_role_choices() {

		$choices = array();

		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->roles as $key => $role ) {
				$choices[ $key ] = translate_user_role( $role['name'] );
			}
		}

		$choices['guest'] = __( 'Guest (not logged in)', 'wmgrs-role-based-pricing-for-woocommerce' );

		return $choices;
	}

	/**
	 * Roles of the current visitor. Logged-out visitors get [ 'guest' ].
	 */
	public static function get_current_user_roles() {

		if ( ! is_user_logged_in() ) {
			return array( 'guest' );
		}

		$user = wp_get_current_user();

		return ! empty( $user->roles ) ? array_values( $user->roles ) : array();
	}

	/**
	 * Find the first enabled rule matching the current user and a product.
	 *
	 * @param int $product_id           The product (variation's PARENT for targeting checks).
	 * @param int $variation_id         Optional variation id (also matched against product_ids).
	 * @return array|null Matching rule or null.
	 */
	public static function match( $product_id, $variation_id = 0 ) {

		$roles = self::get_current_user_roles();

		if ( empty( $roles ) ) {
			return null;
		}

		foreach ( self::get_rules() as $rule ) {

			if ( 'yes' !== $rule['enabled'] || '' === $rule['amount'] || empty( $rule['role'] ) ) {
				continue;
			}

			if ( ! in_array( $rule['role'], $roles, true ) ) {
				continue;
			}

			if ( 'products' === $rule['apply_to'] ) {
				$targets = array_map( 'absint', $rule['product_ids'] );
				if ( ! in_array( (int) $product_id, $targets, true ) && ( ! $variation_id || ! in_array( (int) $variation_id, $targets, true ) ) ) {
					continue;
				}
			}

			return $rule;
		}

		return null;
	}

	/**
	 * Apply a rule to a price.
	 *
	 * @param float|string $price Original price.
	 * @param array        $rule  Rule array.
	 * @return float|string Adjusted price ('' stays '').
	 */
	public static function apply_rule( $price, $rule ) {

		if ( '' === $price || null === $price ) {
			return $price;
		}

		$price  = (float) $price;
		$amount = (float) $rule['amount'];

		switch ( $rule['adjust_type'] ) {
			case 'percent_discount':
				$new = $price - ( $price * $amount / 100 );
				break;
			case 'fixed_discount':
				$new = $price - $amount;
				break;
			case 'percent_markup':
				$new = $price + ( $price * $amount / 100 );
				break;
			case 'fixed_price':
				$new = $amount;
				break;
			default:
				return $price;
		}

		return max( 0, $new );
	}

	/* ------------------------------------------------------------------ */
	/* General settings (guest price hiding)                               */
	/* ------------------------------------------------------------------ */

	public static function get_settings_defaults() {
		return array(
			'hide_price_guests'   => 'no',
			'hide_price_text'     => __( 'Login to see prices', 'wmgrs-role-based-pricing-for-woocommerce' ),
			'disable_purchasing'  => 'yes',
			'show_strikethrough'  => 'yes',
		);
	}

	public static function get_settings() {
		$settings = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		return wp_parse_args( $settings, self::get_settings_defaults() );
	}

	public static function get_setting( $key, $default = '' ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	public static function save_settings( $raw ) {

		$clean = array();

		foreach ( array( 'hide_price_guests', 'disable_purchasing', 'show_strikethrough' ) as $bool_key ) {
			$clean[ $bool_key ] = ( isset( $raw[ $bool_key ] ) && 'yes' === $raw[ $bool_key ] ) ? 'yes' : 'no';
		}

		$clean['hide_price_text'] = isset( $raw['hide_price_text'] )
			? sanitize_text_field( wp_unslash( $raw['hide_price_text'] ) )
			: '';

		update_option( self::OPTION_SETTINGS, $clean, false );
	}
}
