<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) { ?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Woo Estato Settings', 'woo-estato' ); ?></h1>
		<div class="notice notice-error"><p><?php esc_html_e( 'Install and activate WooCommerce to sell packages.', 'woo-estato' ); ?></p></div>
	</div>
	<?php
	return;
}

$settings = $this->get_settings();
$products = wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ), 'orderby' => 'title', 'order' => 'ASC' ) );
$packages = $settings['packages'];
$packages['__i__'] = array( 'count' => '', 'woo_product_id' => 0, 'description' => '', 'features' => '', 'highlight' => '' );
?>
<div class="wrap we-admin">
	<h1><?php esc_html_e( 'Woo Estato Settings', 'woo-estato' ); ?></h1>
	<form id="rem-woo-form">
		<div class="we-box">
			<h2><?php esc_html_e( 'Rules', 'woo-estato' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="subscription_type"><?php esc_html_e( 'Packages last', 'woo-estato' ); ?></label></th>
					<td>
						<select id="subscription_type">
							<option value="disable" <?php selected( $settings['subscription_type'], 'disable' ); ?>><?php esc_html_e( 'Forever', 'woo-estato' ); ?></option>
							<option value="monthly" <?php selected( $settings['subscription_type'], 'monthly' ); ?>><?php esc_html_e( '30 days', 'woo-estato' ); ?></option>
							<option value="annually" <?php selected( $settings['subscription_type'], 'annually' ); ?>><?php esc_html_e( '365 days', 'woo-estato' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'This applies to every package, also to packages that are already sold.', 'woo-estato' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="free_listings"><?php esc_html_e( 'Listings without a package', 'woo-estato' ); ?></label></th>
					<td>
						<input type="number" min="0" step="1" class="small-text" id="free_listings" value="<?php echo esc_attr( $settings['free_listings'] ); ?>">
						<p class="description"><?php esc_html_e( 'How many live listings an agent can have before buying. Leave it empty for no limit, or enter 0 to require a package.', 'woo-estato' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="pricing_page"><?php esc_html_e( 'Pricing page', 'woo-estato' ); ?></label></th>
					<td>
						<?php wp_dropdown_pages( array( 'id' => 'pricing_page', 'name' => 'pricing_page', 'selected' => (int) $settings['pricing_page'], 'show_option_none' => esc_html__( 'None', 'woo-estato' ), 'option_none_value' => 0 ) ); ?>
						<p class="description"><?php
							/* translators: %s: shortcode */
							echo wp_kses( sprintf( __( 'The page with the pricing table: %s or the Elementor widget "Package Pricing Table". The Upgrade and See packages buttons link to it.', 'woo-estato' ), '<code>[rem_pricing_table]</code>' ), array( 'code' => array() ) ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="login_page"><?php esc_html_e( 'Page for logged out buyers', 'woo-estato' ); ?></label></th>
					<td>
						<?php wp_dropdown_pages( array( 'id' => 'login_page', 'name' => 'login_page', 'selected' => (int) $settings['login_page'], 'show_option_none' => esc_html__( 'WordPress login page', 'woo-estato' ), 'option_none_value' => 0 ) ); ?>
						<p class="description"><?php esc_html_e( 'A package needs an agent account. Choose your page with the agent registration or login form. The package stays in the cart.', 'woo-estato' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="we-box">
			<h2><?php esc_html_e( 'Packages', 'woo-estato' ); ?></h2>
			<?php if ( ! $products ) : ?>
			<p><?php esc_html_e( 'Create a WooCommerce product for each package first. The product gives the package its name and price.', 'woo-estato' ); ?>
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Add a product', 'woo-estato' ); ?></a></p>
			<?php else : ?>
			<p class="description"><?php esc_html_e( 'The name and price come from the WooCommerce product. The order here is the order in the pricing table.', 'woo-estato' ); ?></p>
			<div class="we-packages">
				<?php foreach ( $packages as $index => $pkg ) :
					$is_new = '__i__' === $index; ?>
				<?php echo $is_new ? '<template id="we-new-package">' : ''; ?>
				<div class="we-package">
					<div class="we-row">
						<label><?php esc_html_e( 'WooCommerce product', 'woo-estato' ); ?>
							<select class="woo_product">
								<?php foreach ( $products as $product ) : ?>
								<option value="<?php echo esc_attr( $product->get_id() ); ?>" data-auto="<?php echo $product->is_virtual() && $product->is_downloadable() ? 1 : 0; ?>" <?php selected( (int) $pkg['woo_product_id'], $product->get_id() ); ?>><?php echo esc_html( $product->get_name() . ( '' !== $product->get_price() ? ' (' . html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' ) . ')' : '' ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label><?php esc_html_e( 'Live listings', 'woo-estato' ); ?>
							<input type="number" min="0" step="1" class="count" value="<?php echo esc_attr( $pkg['count'] ); ?>">
						</label>
						<label class="we-check"><input type="checkbox" class="highlight" <?php checked( $pkg['highlight'], 'yes' ); ?>> <?php esc_html_e( 'Highlight', 'woo-estato' ); ?></label>
					</div>
					<p class="we-auto notice notice-warning inline"><?php esc_html_e( 'Set this product to Virtual and Downloadable. Otherwise the agent gets the package only after you complete the order by hand.', 'woo-estato' ); ?></p>
					<div class="we-row">
						<label><?php esc_html_e( 'Short description', 'woo-estato' ); ?>
							<input type="text" class="description-text" value="<?php echo esc_attr( $pkg['description'] ); ?>">
						</label>
						<label><?php esc_html_e( 'Features, one per line', 'woo-estato' ); ?>
							<textarea rows="3" class="features"><?php echo esc_textarea( $pkg['features'] ); ?></textarea>
						</label>
					</div>
					<p class="we-tools">
						<button type="button" class="button-link we-up"><?php esc_html_e( 'Move up', 'woo-estato' ); ?></button>
						<button type="button" class="button-link button-link-delete delete-field"><?php esc_html_e( 'Delete package', 'woo-estato' ); ?></button>
					</p>
				</div>
				<?php echo $is_new ? '</template>' : ''; ?>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="button add-field"><?php esc_html_e( 'Add package', 'woo-estato' ); ?></button></p>
			<?php endif; ?>
		</div>
		<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'woo-estato' ); ?></button> <span class="we-status" role="status"></span></p>
	</form>
</div>
