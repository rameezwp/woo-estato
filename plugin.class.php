<?php

class REM_WOO_ESTATO {
	
	function __construct()
	{
		add_action( 'init', array($this, 'load_textdomain') );
		add_action( 'admin_notices', array($this, 'check_if_rem_activated') );
		add_filter( 'admin_menu', array($this, 'menu_pages') );
		add_action( 'admin_enqueue_scripts', array($this, 'admin_scripts' ) );
		add_action( 'wp_ajax_wcp_rem_save_woo_estato', array($this, 'rem_save_woo_estato' ) );
		add_action( 'admin_post_rem_woo_estato_assign', array($this, 'assign_package' ) );

		add_action( 'woocommerce_order_status_completed', array($this, 'order_completed' ), 10, 1);
		add_filter( 'woocommerce_is_sold_individually', array($this, 'sold_individually' ), 10, 2 );
		add_filter( 'woocommerce_checkout_registration_required', array($this, 'require_account' ) );
		add_action( 'template_redirect', array($this, 'handle_package_link' ), 5 );
		add_action( 'template_redirect', array($this, 'login_before_checkout' ), 6 );

		add_filter( 'rem_property_publish_status', array($this, 'limit_user_properties_frontend'), 20, 3 );
		add_filter( 'wp_insert_post_data', array($this, 'limit_status_change'), 20, 2 );
		add_filter( 'admin_print_footer_scripts', array( $this, 'remove_capability_publish' ) );
		add_filter( 'post_submitbox_start', array( $this, 'display_alert' ) );
		add_action( 'rem_create_property_before_submit', array( $this, 'display_alert_front' ) );
		add_action( 'rem_edit_property_before_submit', array( $this, 'display_alert_front' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'register_front_styles' ) );
		add_action( 'elementor/widgets/register', array( $this, 'elementor_widgets' ) );
		add_shortcode( 'rem_packages', array( $this, 'show_pakage_detail' ) );
		add_shortcode( 'rem_pricing_table', array( $this, 'show_pricing_table' ) );
	}

	function load_textdomain() {
		load_plugin_textdomain( 'woo-estato', false, basename( WOO_ESTATO_PATH ) . '/languages/' );
	}

	function check_if_rem_activated() {
		if (!class_exists('WCP_Real_Estate_Management')) { ?>
		    <div class="notice notice-info is-dismissible">
		        <p>Please install and activate <a target="_blank" href="https://wordpress.org/plugins/real-estate-manager/">Real Estate Manager</a> for using <strong>Woo Estato</strong></p>
		    </div>
		<?php }
	}

	function admin_scripts($check){
        if ($check == 'rem_property_page_rem_woo_estato' || $check == 'rem_property_page_rem_woo_estato_subs') {
            wp_enqueue_style( 'rem-woo-admin', WOO_ESTATO_URL.'/css/admin.css', array(), WOO_ESTATO_VERSION );
            wp_enqueue_script( 'rem-woo-admin', WOO_ESTATO_URL.'/js/admin.js', array('jquery'), WOO_ESTATO_VERSION, true );
            wp_localize_script( 'rem-woo-admin', 'rem_woo_vars', array(
            	'nonce'          => wp_create_nonce( 'rem-woo-estato' ),
            	'saving'         => __( 'Saving...', 'woo-estato' ),
            	'failed'         => __( 'The settings were not saved. Reload the page and try again.', 'woo-estato' ),
            	'confirm_remove' => __( 'Remove the package from this agent?', 'woo-estato' ),
            ) );
        }
	}

	function menu_pages($settings){
	    add_submenu_page( 'edit.php?post_type=rem_property', 'Real Estate Manager - WooCommerce Addon', __( 'Woo Estato Subscriptions', 'woo-estato' ), 'manage_options', 'rem_woo_estato_subs', array($this, 'render_woo_estato_subs') );
	    add_submenu_page( 'edit.php?post_type=rem_property', 'Real Estate Manager - WooCommerce Addon', __( 'Woo Estato Settings', 'woo-estato' ), 'manage_options', 'rem_woo_estato', array($this, 'render_woo_estato') );
	}

	function render_woo_estato(){
		include 'templates/settings.php';
	}

	function render_woo_estato_subs(){
		include 'templates/subscriptions.php';
	}

	/**
	 * Saved settings with every key present.
	 *
	 * @since 1.2
	 */
	function get_settings(){
		$settings = get_option( 'rem_woo_packages' );
		$settings = wp_parse_args( is_array( $settings ) ? $settings : array(), array(
			'subscription_type' => 'disable',
			'packages'          => array(),
			'free_listings'     => '',
			'pricing_page'      => 0,
			'login_page'        => 0,
		) );
		if ( ! is_array( $settings['packages'] ) ) {
			$settings['packages'] = array();
		}
		foreach ( $settings['packages'] as $key => $pkg ) {
			$settings['packages'][ $key ] = wp_parse_args( $pkg, array(
				'count'          => 0,
				'woo_product_id' => 0,
				'description'    => '',
				'features'       => '',
				'highlight'      => '',
			) );
		}
		return $settings;
	}

	/** Settings of the package that uses this product, or false. */
	function get_package_by_product($product_id){
		$settings = $this->get_settings();
		foreach ( $settings['packages'] as $pkg ) {
			if ( $product_id && (int) $pkg['woo_product_id'] === (int) $product_id ) {
				return $pkg;
			}
		}
		return false;
	}

	/** Length of a package in days. 0 means that packages do not expire. */
	function get_period_days(){
		$settings = $this->get_settings();
		$days = array( 'monthly' => 30, 'annually' => 365 );
		return isset( $days[ $settings['subscription_type'] ] ) ? $days[ $settings['subscription_type'] ] : 0;
	}

	/** Timestamp when a purchased package ends, or 0 when it does not end. */
	function get_expiry($pkg_data){
		$days   = $this->get_period_days();
		$expiry = $days ? (int) $pkg_data['time'] + $days * DAY_IN_SECONDS : 0;
		return (int) apply_filters( 'rem_woo_estato_expiry', $expiry, $pkg_data );
	}

	/**
	 * Package of an agent with everything the templates need.
	 *
	 * @since 1.2
	 * @return array status is none, active or expired. limit is null when it is unlimited.
	 */
	function get_agent_status($agent_id){
		$settings = $this->get_settings();
		$pkg_data = get_user_meta( $agent_id, 'rem_latest_package', true );
		$used     = (int) count_user_posts( $agent_id, 'rem_property' );
		if ( ! is_array( $pkg_data ) || empty( $pkg_data ) ) {
			return array(
				'status'     => 'none',
				'product_id' => 0,
				'name'       => '',
				'limit'      => '' === (string) $settings['free_listings'] ? null : (int) $settings['free_listings'],
				'used'       => $used,
				'expires'    => 0,
				'days_left'  => 0,
				'purchased'  => 0,
			);
		}
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pkg_data['woo_product_id'] ) : false;
		$expires = $this->get_expiry( $pkg_data );
		return array(
			'status'     => $this->is_subscription_valid( $agent_id ) ? 'active' : 'expired',
			'product_id' => (int) $pkg_data['woo_product_id'],
			'name'       => $product ? $product->get_name() : __( 'Package', 'woo-estato' ),
			'limit'      => (int) $pkg_data['count'],
			'used'       => $used,
			'expires'    => $expires,
			'days_left'  => $expires ? max( 0, (int) ceil( ( $expires - time() ) / DAY_IN_SECONDS ) ) : 0,
			'purchased'  => (int) ( isset( $pkg_data['purchased'] ) ? $pkg_data['purchased'] : $pkg_data['time'] ),
		);
	}

	function get_pricing_url(){
		$settings = $this->get_settings();
		$page = (int) $settings['pricing_page'];
		return $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : '';
	}

	/** Link that puts one package in the cart and opens the checkout. */
	function get_buy_url($product_id){
		return add_query_arg( 'rem_package', absint( $product_id ), home_url( '/' ) );
	}

	/** Page where a visitor registers or logs in before buying. */
	function get_login_url(){
		$settings = $this->get_settings();
		$page = (int) $settings['login_page'];
		if ( $page && 'publish' === get_post_status( $page ) ) {
			return get_permalink( $page );
		}
		return wp_login_url( wc_get_checkout_url() );
	}

	function rem_save_woo_estato(){
		check_ajax_referer( 'rem-woo-estato', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1, 403 );
		}
		$in   = wp_unslash( $_POST );
		$type = isset( $in['subscription_type'] ) ? sanitize_key( $in['subscription_type'] ) : '';
		$free = isset( $in['free_listings'] ) ? trim( $in['free_listings'] ) : '';
		$data_to_save = array(
			'subscription_type' => in_array( $type, array( 'monthly', 'annually' ), true ) ? $type : 'disable',
			'packages' => array(),
			'free_listings' => '' === $free ? '' : absint( $free ),
			'pricing_page' => isset( $in['pricing_page'] ) ? absint( $in['pricing_page'] ) : 0,
			'login_page' => isset( $in['login_page'] ) ? absint( $in['login_page'] ) : 0,
		);
		if ( isset( $in['packages'] ) && is_array( $in['packages'] ) ) {
			foreach ( $in['packages'] as $pkg ) {
				if ( empty( $pkg['woo_product_id'] ) ) {
					continue;
				}
				$data_to_save['packages'][] = array(
					'count' => absint( $pkg['count'] ),
					'woo_product_id' => absint( $pkg['woo_product_id'] ),
					'description' => isset( $pkg['description'] ) ? sanitize_text_field( $pkg['description'] ) : '',
					'features' => isset( $pkg['features'] ) ? sanitize_textarea_field( $pkg['features'] ) : '',
					'highlight' => empty( $pkg['highlight'] ) ? '' : 'yes',
				);
			}
		}
		update_option( 'rem_woo_packages', $data_to_save );

		// Agents who already bought a package get its new limit.
		$all_users = get_users( array( 'meta_key' => 'rem_latest_package' ) );
		foreach ( $all_users as $user ) {
			$user_pkg = $user->rem_latest_package;
			if ( ! is_array( $user_pkg ) || empty( $user_pkg['woo_product_id'] ) ) {
				continue;
			}
			$pkg = $this->get_package_by_product( $user_pkg['woo_product_id'] );
			if ( $pkg ) {
				$user_pkg['count'] = $pkg['count'];
				update_user_meta( $user->ID, 'rem_latest_package', $user_pkg );
			}
		}

		wp_send_json( array(
			'status'  => 'success',
			'title'   => __( 'Settings Saved!', 'woo-estato' ),
			'message' => __( 'Settings saved.', 'woo-estato' ),
		) );
	}

	/** Assign, extend or remove the package of an agent from the subscriptions page. */
	function assign_package(){
		check_admin_referer( 'rem-woo-estato-assign' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1, 403 );
		}
		$agent   = get_userdata( isset( $_POST['agent_id'] ) ? absint( $_POST['agent_id'] ) : 0 );
		$product = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : '';
		$done    = 'failed';
		if ( $agent && in_array( 'rem_property_agent', (array) $agent->roles, true ) ) {
			if ( 'remove' === $product ) {
				delete_user_meta( $agent->ID, 'rem_latest_package' );
				$done = 'removed';
			} elseif ( $pkg = $this->get_package_by_product( absint( $product ) ) ) {
				$this->set_agent_package( $agent->ID, $pkg );
				$done = 'assigned';
			}
		}
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=rem_property&page=rem_woo_estato_subs' );
		wp_safe_redirect( add_query_arg( 'rem_done', $done, $back ) );
		exit;
	}

	function order_completed($order_id){
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		// The ID is compared because WooCommerce Subscriptions copies order meta to renewal orders.
		if ( (int) $order->get_meta( '_rem_package_given' ) === (int) $order->get_id() ) {
			return;
		}
		$user_id = $order->get_user_id();
		$given = false;
		// Loop through all purchased items to find the rem package item
		foreach( $order->get_items() as $item_product ){
			$pkg = $this->get_package_by_product( $item_product->get_product_id() );
			if ( ! $pkg ) {
				continue;
			}
			if ( ! $user_id ) {
				$order->add_order_note( __( 'No package was given because this order has no customer account. You can assign the package on the Woo Estato Subscriptions page.', 'woo-estato' ) );
				return;
			}
			$this->set_agent_package($user_id, $pkg);
			$given = true;
		}
		if ( $given ) {
			$order->update_meta_data( '_rem_package_given', $order->get_id() );
			$order->save();
		}
	}

	function set_agent_package($user_id, $pkg){
		$rem_packages = get_user_meta( $user_id, 'rem_packages', true );
		$current = get_user_meta( $user_id, 'rem_latest_package', true );

		$start = time();
		// Renewing the same package early adds the new period after the current one.
		if ( is_array( $current ) && ! empty( $current['time'] ) && (int) $current['woo_product_id'] === (int) $pkg['woo_product_id'] ) {
			$start = max( $start, $this->get_expiry( $current ) );
		}

		$data = array(
			'time' 	=> $start,
			'count' => absint( $pkg['count'] ),
			'woo_product_id' => absint( $pkg['woo_product_id'] ),
			'purchased' => time(),
		);
		update_user_meta( $user_id, 'rem_latest_package', $data );

		if ($rem_packages != '' && is_array($rem_packages)) {
			$rem_packages[] = $data;
		} else {
			$rem_packages = array($data);
		}

		update_user_meta( $user_id, 'rem_packages', $rem_packages );
	}

	function sold_individually($individually, $product){
		return $this->get_package_by_product( $product->get_id() ) ? true : $individually;
	}

	/** Package in the cart as a product, or false. */
	function get_package_in_cart(){
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( $this->get_package_by_product( $item['product_id'] ) ) {
				return $item['data'];
			}
		}
		return false;
	}

	/** Packages belong to an account, so a guest cannot check out with one. */
	function require_account($required){
		return $this->get_package_in_cart() ? true : $required;
	}

	/** Handles ?rem_package=ID from the pricing table and the package panel. */
	function handle_package_link(){
		if ( empty( $_GET['rem_package'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		nocache_headers();
		$product_id = absint( $_GET['rem_package'] );
		$pricing    = $this->get_pricing_url() ? $this->get_pricing_url() : home_url( '/' );
		$product    = $this->get_package_by_product( $product_id ) ? wc_get_product( $product_id ) : false;
		if ( ! $product || ! $product->is_purchasable() ) {
			wp_safe_redirect( $pricing );
			exit;
		}
		// An agent has one package at a time, so the cart has one as well.
		$in_cart = false;
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( (int) $item['product_id'] === $product_id ) {
				$in_cart = true;
			} elseif ( $this->get_package_by_product( $item['product_id'] ) ) {
				WC()->cart->remove_cart_item( $key );
			}
		}
		if ( ! $in_cart && ! WC()->cart->add_to_cart( $product_id ) ) {
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
		wp_safe_redirect( is_user_logged_in() ? wc_get_checkout_url() : $this->get_login_url() );
		exit;
	}

	/** Sends guests who reach the checkout with a package to the login page, unless they can register at checkout. */
	function login_before_checkout(){
		if ( is_user_logged_in() || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}
		if ( ! $this->get_package_in_cart() || WC()->checkout()->is_registration_enabled() ) {
			return;
		}
		wp_safe_redirect( $this->get_login_url() );
		exit;
	}

	/** True when the package of this agent allows one more live listing. */
	function agent_can_publish($agent_id){
		$allowed = $this->can_publish_properties( $agent_id ) && $this->is_subscription_valid( $agent_id );
		return (bool) apply_filters( 'rem_woo_estato_can_publish', $allowed, $agent_id );
	}

	/** True when the limits apply to this user. */
	function is_limited_agent($user_id){
		$user = $user_id ? get_userdata( $user_id ) : false;
		return $user && $user->ID != 1 && in_array( 'rem_property_agent', (array) $user->roles, true );
	}

	function limit_user_properties_frontend($status, $agent_id, $property_id = ''){
		// Editing a live listing does not use up another slot in the package.
		if ( $property_id != '' && get_post_status( $property_id ) == 'publish' && $this->is_subscription_valid( $agent_id ) ) {
			return $status;
		}
		// The free listings setting is for agents. Administrators have no limit.
		if ( ! get_user_meta( $agent_id, 'rem_latest_package', true ) && user_can( $agent_id, 'manage_options' ) ) {
			return $status;
		}
		return $this->agent_can_publish( $agent_id ) ? $status : 'draft';
	}

	/** Applies the limit when an agent publishes a saved listing from the My Properties page or the admin area. */
	function limit_status_change($data, $postarr){
		if ( 'rem_property' !== $data['post_type'] || ! in_array( $data['post_status'], array( 'publish', 'future', 'private' ), true ) ) {
			return $data;
		}
		$user_id = get_current_user_id();
		if ( ! $this->is_limited_agent( $user_id ) || (int) $data['post_author'] !== $user_id ) {
			return $data;
		}
		if ( ! empty( $postarr['ID'] ) && 'publish' === get_post_status( $postarr['ID'] ) ) {
			return $data;
		}
		if ( ! $this->agent_can_publish( $user_id ) ) {
			$data['post_status'] = 'draft';
		}
		return $data;
	}

	function remove_capability_publish(){
		global $post;

		if ( $this->is_limited_agent( get_current_user_id() ) && isset($post->ID) && get_post_status( $post->ID ) != 'publish' ) {
			if ( ! $this->agent_can_publish( get_current_user_id() ) ) {
				?>
				<script type="text/javascript">
					jQuery(document).ready(function($){$('#publish').remove();});
				</script>
				<?php
			}
		}
	}

	/** Explains why a listing cannot go live. Empty when it can. */
	function get_limit_message($agent_id){
		if ( $this->agent_can_publish( $agent_id ) ) {
			return '';
		}
		$info = $this->get_agent_status( $agent_id );
		if ( 'expired' === $info['status'] ) {
			return __( 'Your package has ended. This property will be saved as a draft. Renew your package to publish it.', 'woo-estato' );
		}
		if ( 'none' === $info['status'] && ! $info['limit'] ) {
			return __( 'You need a package to publish. This property will be saved as a draft.', 'woo-estato' );
		}
		/* translators: 1: live listings, 2: listings allowed */
		return sprintf( __( 'You have %1$d of %2$d listings live. This property will be saved as a draft. Choose a larger package to publish it.', 'woo-estato' ), $info['used'], $info['limit'] );
	}

	function display_alert(){
		global $post;
		$user_id = get_current_user_id();
		if ( $this->is_limited_agent( $user_id ) && isset($post->ID) && get_post_status( $post->ID ) != 'publish' ) {
			$message = $this->get_limit_message( $user_id );
			if ( $message ) {
				echo '<p>' . esc_html( $message ) . '</p>';
				if ( $this->get_pricing_url() ) {
					echo '<p><a href="' . esc_url( $this->get_pricing_url() ) . '">' . esc_html__( 'See packages', 'woo-estato' ) . '</a></p>';
				}
			}
		}
	}

	function display_alert_front($property_id = 0){
		$user_id = get_current_user_id();
		if ( ! $this->is_limited_agent( $user_id ) ) {
			return;
		}
		// A live listing can still be edited when the limit is reached, but not after the package has ended.
		if ( $property_id && 'publish' === get_post_status( $property_id ) && $this->is_subscription_valid( $user_id ) ) {
			return;
		}
		$message = $this->get_limit_message( $user_id );
		if ( ! $message ) {
			return;
		}
		$this->front_styles();
		echo '<div class="we-notice" role="status"><p>' . esc_html( $message ) . '</p>';
		if ( $this->get_pricing_url() ) {
			echo '<a class="we-btn" href="' . esc_url( $this->get_pricing_url() ) . '">' . esc_html__( 'See packages', 'woo-estato' ) . '</a>';
		}
		echo '</div>';
	}

	function can_publish_properties($agent_id){
		$pkg_data = get_user_meta( $agent_id, 'rem_latest_package', true );
		if ( is_array( $pkg_data ) && ! empty( $pkg_data ) ) {
			return count_user_posts( $agent_id, 'rem_property' ) < (int) $pkg_data['count'];
		}
		$settings = $this->get_settings();
		if ( '' === (string) $settings['free_listings'] ) {
			return true;
		}
		return count_user_posts( $agent_id, 'rem_property' ) < (int) $settings['free_listings'];
	}

	function is_subscription_valid($agent_id){
		$pkg_data = get_user_meta( $agent_id, 'rem_latest_package', true );
		if ( ! is_array( $pkg_data ) || empty( $pkg_data ) ) {
			return true;
		}
		// Without an expiry date a package never ends.
		$expiry = $this->get_expiry( $pkg_data );
		return ! $expiry || $expiry >= time();
	}

	function register_front_styles(){
		wp_register_style( 'woo-estato', WOO_ESTATO_URL . '/css/style.css', array(), WOO_ESTATO_VERSION );
		$main = function_exists( 'rem_get_option' ) ? sanitize_hex_color( rem_get_option( 'rem_main_color', '#1FB7A6' ) ) : '';
		$main = $main ? $main : '#1FB7A6';
		$on   = $this->readable_on( $main );
		wp_add_inline_style( 'woo-estato', ':root{--we-main:' . $main . ';--we-on-main:' . $on . ';--we-btn:var(--we-main);--we-btn-text:var(--we-on-main);--we-hi-btn:' . $on . ';--we-hi-btn-text:' . ( '#ffffff' === $on ? '#1a1f1e' : '#ffffff' ) . '}' );
	}

	function front_styles(){
		if ( ! wp_style_is( 'woo-estato', 'registered' ) ) {
			$this->register_front_styles();
		}
		wp_enqueue_style( 'woo-estato' );
	}

	/** Black or white text, whichever is easier to read on this color. */
	function readable_on($hex){
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$light = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$light += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return $light > 0.25 ? '#1a1f1e' : '#ffffff';
	}

	/** Price without the hidden text that WooCommerce adds for screen readers in sale prices. */
	function get_price_html($product){
		if ( '' !== $product->get_price() && 0.0 === (float) $product->get_price() ) {
			return esc_html__( 'Free', 'woo-estato' );
		}
		return $product->get_price_html();
	}

	function is_recurring($product){
		return $product->is_type( array( 'subscription', 'variable-subscription' ) );
	}

	function show_pricing_table($attrs = array()){
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$attrs = shortcode_atts( array(
			'highlight_label' => __( 'Recommended', 'woo-estato' ),
			'button_text'     => __( 'Choose %name%', 'woo-estato' ),
			'note'            => 'yes',
		), $attrs, 'rem_pricing_table' );

		$settings = $this->get_settings();
		$packages = array();
		foreach ( $settings['packages'] as $pkg ) {
			$product = wc_get_product( $pkg['woo_product_id'] );
			if ( $product && 'publish' === $product->get_status() ) {
				$pkg['product'] = $product;
				$packages[] = $pkg;
			}
		}
		$packages = apply_filters( 'rem_woo_estato_pricing_packages', $packages );
		$days     = $this->get_period_days();
		$info     = is_user_logged_in() ? $this->get_agent_status( get_current_user_id() ) : false;
		$this->front_styles();
		ob_start();
		include 'templates/pricing-table.php';
		return ob_get_clean();
	}

	function show_pakage_detail($attrs = array()){
		$attrs = shortcode_atts( array( 'style' => 'panel' ), $attrs, 'rem_packages' );
		ob_start();
		if ( 'table' === $attrs['style'] ) {
			include 'templates/display_details.php';
		} elseif ( is_user_logged_in() && function_exists( 'wc_get_product' ) ) {
			$this->front_styles();
			$info = $this->get_agent_status( get_current_user_id() );
			include 'templates/package-panel.php';
		}
		return ob_get_clean();
	}

	function elementor_widgets($widgets_manager){
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once WOO_ESTATO_PATH . '/includes/elementor-widgets.php';
		$widgets_manager->register( new REM_Woo_Estato_Pricing_Widget() );
		$widgets_manager->register( new REM_Woo_Estato_Package_Widget() );
	}
}
?>
