<?php

defined( 'ABSPATH' ) || exit;

class WMRBP_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Role Based Pricing', 'wmgrs-role-based-pricing-for-woocommerce' ),
			__( 'Role Based Pricing', 'wmgrs-role-based-pricing-for-woocommerce' ),
			'manage_woocommerce',
			'wmgrs-role-based-pricing-for-woocommerce',
			array( $this, 'render_page' )
		);
	}

	public function enqueue_assets( $hook ) {

		if ( false === strpos( $hook, 'wmgrs-role-based-pricing-for-woocommerce' ) ) {
			return;
		}

		// WooCommerce enhanced product search select.
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
	}

	protected function get_tabs() {
		return array(
			'rules'    => __( 'Pricing Rules', 'wmgrs-role-based-pricing-for-woocommerce' ),
			'settings' => __( 'Display & Guest Prices', 'wmgrs-role-based-pricing-for-woocommerce' ),
		);
	}

	protected function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'rules'; // phpcs:ignore WordPress.Security.NonceVerification
		return array_key_exists( $tab, $this->get_tabs() ) ? $tab : 'rules';
	}

	protected function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'wmgrs-role-based-pricing-for-woocommerce' ), $args ), admin_url( 'admin.php' ) );
	}

	public function render_page() {

		$tab = $this->current_tab();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Role Based Pricing', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></h1>

			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $this->get_tabs() as $key => $label ) : ?>
					<a href="<?php echo esc_url( $this->page_url( array( 'tab' => $key ) ) ); ?>"
						class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'settings' === $tab ) {
				$this->render_settings_tab();
			} else {
				$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				if ( in_array( $action, array( 'add', 'edit' ), true ) ) {
					$this->render_rule_form();
				} else {
					$this->render_rules_list();
				}
			}
			?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Rules list                                                          */
	/* ------------------------------------------------------------------ */

	protected function render_rules_list() {

		$rules = WMRBP_Rules::get_rules();
		$roles = WMRBP_Rules::get_role_choices();

		$type_labels = array(
			'percent_discount' => __( 'Percentage discount', 'wmgrs-role-based-pricing-for-woocommerce' ),
			'fixed_discount'   => __( 'Fixed discount', 'wmgrs-role-based-pricing-for-woocommerce' ),
			'fixed_price'      => __( 'Fixed price', 'wmgrs-role-based-pricing-for-woocommerce' ),
			'percent_markup'   => __( 'Percentage markup', 'wmgrs-role-based-pricing-for-woocommerce' ),
		);
		?>
		<p>
			<a href="<?php echo esc_url( $this->page_url( array( 'tab' => 'rules', 'action' => 'add' ) ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add Rule', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
			</a>
		</p>

		<p class="description">
			<?php esc_html_e( 'Rules are checked top to bottom — the first enabled rule matching the customer\'s role and the product is applied.', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
		</p>

		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width:30px;"><?php esc_html_e( 'Order', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Rule', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Role', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Adjustment', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Applies to', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Status', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $rules ) ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No rules yet. Click "Add Rule" to create your first pricing rule.', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rules as $id => $rule ) : ?>
					<tr>
						<td>
							<a href="<?php echo esc_url( wp_nonce_url( $this->page_url( array( 'tab' => 'rules', 'action' => 'move', 'dir' => 'up', 'rule' => $id ) ), 'wmrbp_move_' . $id ) ); ?>" title="<?php esc_attr_e( 'Move up', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>">▲</a>
							<a href="<?php echo esc_url( wp_nonce_url( $this->page_url( array( 'tab' => 'rules', 'action' => 'move', 'dir' => 'down', 'rule' => $id ) ), 'wmrbp_move_' . $id ) ); ?>" title="<?php esc_attr_e( 'Move down', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>">▼</a>
						</td>
						<td><strong><?php echo esc_html( $rule['name'] ? $rule['name'] : __( '(no name)', 'wmgrs-role-based-pricing-for-woocommerce' ) ); ?></strong></td>
						<td><?php echo esc_html( isset( $roles[ $rule['role'] ] ) ? $roles[ $rule['role'] ] : $rule['role'] ); ?></td>
						<td>
							<?php
							$label = isset( $type_labels[ $rule['adjust_type'] ] ) ? $type_labels[ $rule['adjust_type'] ] : $rule['adjust_type'];
							if ( in_array( $rule['adjust_type'], array( 'percent_discount', 'percent_markup' ), true ) ) {
								echo esc_html( $label . ': ' . $rule['amount'] . '%' );
							} else {
								echo esc_html( $label . ': ' ) . wp_kses_post( wc_price( (float) $rule['amount'] ) );
							}
							?>
						</td>
						<td>
							<?php
							if ( 'products' === $rule['apply_to'] ) {
								printf(
									/* translators: %d: number of products */
									esc_html( _n( '%d product', '%d products', count( $rule['product_ids'] ), 'wmgrs-role-based-pricing-for-woocommerce' ) ),
									(int) count( $rule['product_ids'] )
								);
							} else {
								esc_html_e( 'All products', 'wmgrs-role-based-pricing-for-woocommerce' );
							}
							?>
						</td>
						<td>
							<?php echo 'yes' === $rule['enabled']
								? '<span style="color:green;">' . esc_html__( 'Enabled', 'wmgrs-role-based-pricing-for-woocommerce' ) . '</span>'
								: '<span style="color:#999;">' . esc_html__( 'Disabled', 'wmgrs-role-based-pricing-for-woocommerce' ) . '</span>'; ?>
						</td>
						<td>
							<a href="<?php echo esc_url( $this->page_url( array( 'tab' => 'rules', 'action' => 'edit', 'rule' => $id ) ) ); ?>"><?php esc_html_e( 'Edit', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></a>
							|
							<a href="<?php echo esc_url( wp_nonce_url( $this->page_url( array( 'tab' => 'rules', 'action' => 'delete', 'rule' => $id ) ), 'wmrbp_delete_' . $id ) ); ?>"
								onclick="return confirm('<?php echo esc_js( __( 'Delete this rule?', 'wmgrs-role-based-pricing-for-woocommerce' ) ); ?>');"
								style="color:#b32d2e;"><?php esc_html_e( 'Delete', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Rule form                                                           */
	/* ------------------------------------------------------------------ */

	protected function render_rule_form() {

		$id   = isset( $_GET['rule'] ) ? sanitize_key( $_GET['rule'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$rule = $id ? WMRBP_Rules::get_rule( $id ) : null;

		if ( ! $rule ) {
			$id   = '';
			$rule = WMRBP_Rules::get_rule_defaults();
		}

		$roles = WMRBP_Rules::get_role_choices();
		?>
		<h2><?php echo $id ? esc_html__( 'Edit Rule', 'wmgrs-role-based-pricing-for-woocommerce' ) : esc_html__( 'Add Rule', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $this->page_url( array( 'tab' => 'rules' ) ) ); ?>">
			<?php wp_nonce_field( 'wmrbp_save_rule' ); ?>
			<input type="hidden" name="wmrbp_action" value="save_rule">
			<input type="hidden" name="rule_id" value="<?php echo esc_attr( $id ); ?>">

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wmrbp_name"><?php esc_html_e( 'Rule name', 'wmgrs-role-based-pricing-for-woocommerce' ); ?> *</label></th>
					<td>
						<input type="text" name="rule[name]" id="wmrbp_name" class="regular-text" required
							value="<?php echo esc_attr( $rule['name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Wholesale 20% off', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmrbp_role"><?php esc_html_e( 'User role', 'wmgrs-role-based-pricing-for-woocommerce' ); ?> *</label></th>
					<td>
						<select name="rule[role]" id="wmrbp_role" required>
							<option value=""><?php esc_html_e( '— Select role —', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></option>
							<?php foreach ( $roles as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $rule['role'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmrbp_type"><?php esc_html_e( 'Adjustment type', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></label></th>
					<td>
						<select name="rule[adjust_type]" id="wmrbp_type">
							<option value="percent_discount" <?php selected( $rule['adjust_type'], 'percent_discount' ); ?>><?php esc_html_e( 'Percentage discount (%)', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></option>
							<option value="fixed_discount" <?php selected( $rule['adjust_type'], 'fixed_discount' ); ?>><?php esc_html_e( 'Fixed discount (amount off)', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></option>
							<option value="fixed_price" <?php selected( $rule['adjust_type'], 'fixed_price' ); ?>><?php esc_html_e( 'Fixed price (set exact price)', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></option>
							<option value="percent_markup" <?php selected( $rule['adjust_type'], 'percent_markup' ); ?>><?php esc_html_e( 'Percentage markup (%)', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmrbp_amount"><?php esc_html_e( 'Amount', 'wmgrs-role-based-pricing-for-woocommerce' ); ?> *</label></th>
					<td>
						<input type="text" name="rule[amount]" id="wmrbp_amount" class="small-text" required
							value="<?php echo esc_attr( $rule['amount'] ); ?>" placeholder="20">
						<p class="description"><?php esc_html_e( 'A percentage for percentage types, or an amount in your store currency for fixed types.', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Apply to', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="radio" name="rule[apply_to]" value="all" <?php checked( $rule['apply_to'], 'all' ); ?>>
							<?php esc_html_e( 'All products', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
						</label><br>
						<label>
							<input type="radio" name="rule[apply_to]" value="products" <?php checked( $rule['apply_to'], 'products' ); ?>>
							<?php esc_html_e( 'Specific products', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmrbp_products"><?php esc_html_e( 'Products', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></label></th>
					<td>
						<select class="wc-product-search" multiple="multiple" style="width: 50%;" id="wmrbp_products"
							name="rule[product_ids][]"
							data-placeholder="<?php esc_attr_e( 'Search for products…', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>"
							data-action="woocommerce_json_search_products_and_variations">
							<?php
							foreach ( (array) $rule['product_ids'] as $product_id ) {
								$product = wc_get_product( $product_id );
								if ( $product ) {
									echo '<option value="' . esc_attr( $product_id ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
								}
							}
							?>
						</select>
						<p class="description"><?php esc_html_e( 'Only used when "Specific products" is selected above.', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="rule[enabled]" value="yes" <?php checked( $rule['enabled'], 'yes' ); ?>>
							<?php esc_html_e( 'Rule is enabled', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Rule', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></button>
				<a class="button" href="<?php echo esc_url( $this->page_url( array( 'tab' => 'rules' ) ) ); ?>"><?php esc_html_e( 'Cancel', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></a>
			</p>
		</form>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Settings tab                                                        */
	/* ------------------------------------------------------------------ */

	protected function render_settings_tab() {

		$settings = WMRBP_Rules::get_settings();
		?>
		<form method="post" action="<?php echo esc_url( $this->page_url( array( 'tab' => 'settings' ) ) ); ?>">
			<?php wp_nonce_field( 'wmrbp_save_settings' ); ?>
			<input type="hidden" name="wmrbp_action" value="save_settings">

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show discount as sale price', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[show_strikethrough]" value="yes" <?php checked( $settings['show_strikethrough'], 'yes' ); ?>>
							<?php esc_html_e( 'When a rule lowers the price, show the original price struck through next to the discounted price', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Hide prices from guests', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[hide_price_guests]" value="yes" <?php checked( $settings['hide_price_guests'], 'yes' ); ?>>
							<?php esc_html_e( 'Replace prices with a message for logged-out visitors', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmrbp_hide_text"><?php esc_html_e( 'Replacement text', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" name="settings[hide_price_text]" id="wmrbp_hide_text" class="regular-text"
							value="<?php echo esc_attr( $settings['hide_price_text'] ); ?>">
						<p class="description"><?php esc_html_e( 'Shown instead of the price. Links to the My Account / login page.', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Disable purchasing for guests', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[disable_purchasing]" value="yes" <?php checked( $settings['disable_purchasing'], 'yes' ); ?>>
							<?php esc_html_e( 'Also remove the add-to-cart button while prices are hidden', 'wmgrs-role-based-pricing-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'wmgrs-role-based-pricing-for-woocommerce' ); ?></button>
			</p>
		</form>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Handlers                                                            */
	/* ------------------------------------------------------------------ */

	public function handle_actions() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// GET actions: delete / move.
		if ( isset( $_GET['page'], $_GET['action'], $_GET['rule'] ) && 'wmgrs-role-based-pricing-for-woocommerce' === $_GET['page'] ) {

			$rule_id = sanitize_key( $_GET['rule'] );
			$action  = sanitize_key( $_GET['action'] );

			if ( 'delete' === $action ) {
				check_admin_referer( 'wmrbp_delete_' . $rule_id );
				WMRBP_Rules::delete_rule( $rule_id );
				wp_safe_redirect( $this->page_url( array( 'tab' => 'rules', 'saved' => 1 ) ) );
				exit;
			}

			if ( 'move' === $action ) {
				check_admin_referer( 'wmrbp_move_' . $rule_id );
				$dir = ( isset( $_GET['dir'] ) && 'up' === $_GET['dir'] ) ? 'up' : 'down';
				WMRBP_Rules::move_rule( $rule_id, $dir );
				wp_safe_redirect( $this->page_url( array( 'tab' => 'rules' ) ) );
				exit;
			}
		}

		// POST actions.
		if ( ! isset( $_POST['wmrbp_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['wmrbp_action'] ) );

		if ( 'save_rule' === $action ) {

			check_admin_referer( 'wmrbp_save_rule' );

			$raw  = isset( $_POST['rule'] ) ? (array) wp_unslash( $_POST['rule'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$data = WMRBP_Rules::sanitize_rule_input( $raw );
			$id   = isset( $_POST['rule_id'] ) ? sanitize_key( $_POST['rule_id'] ) : '';

			WMRBP_Rules::save_rule( $data, $id ? $id : null );

			wp_safe_redirect( $this->page_url( array( 'tab' => 'rules', 'saved' => 1 ) ) );
			exit;
		}

		if ( 'save_settings' === $action ) {

			check_admin_referer( 'wmrbp_save_settings' );

			$raw = isset( $_POST['settings'] ) ? (array) wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			WMRBP_Rules::save_settings( $raw );

			wp_safe_redirect( $this->page_url( array( 'tab' => 'settings', 'saved' => 1 ) ) );
			exit;
		}
	}
}
