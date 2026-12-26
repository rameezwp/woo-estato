<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) { ?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Woo Estato Subscriptions', 'woo-estato' ); ?></h1>
		<div class="notice notice-error"><p><?php esc_html_e( 'Install and activate WooCommerce to sell packages.', 'woo-estato' ); ?></p></div>
	</div>
	<?php
	return;
}

$statuses = array(
	'active'  => __( 'Active', 'woo-estato' ),
	'expired' => __( 'Ended', 'woo-estato' ),
	'none'    => __( 'No package', 'woo-estato' ),
);
$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$filter = isset( $_GET['we_status'] ) ? sanitize_key( $_GET['we_status'] ) : '';
$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$per    = 30;
$base   = admin_url( 'edit.php?post_type=rem_property&page=rem_woo_estato_subs' );

$args = array( 'role' => 'rem_property_agent', 'orderby' => 'display_name' );
if ( '' !== $search ) {
	$args['search'] = '*' . $search . '*';
	$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
}
$agents = get_users( $args );
$counts = array_fill_keys( array_keys( $statuses ), 0 );
$rows   = array();
foreach ( $agents as $agent ) {
	$status = $agent->rem_latest_package && is_array( $agent->rem_latest_package ) ? ( $this->is_subscription_valid( $agent->ID ) ? 'active' : 'expired' ) : 'none';
	$counts[ $status ]++;
	if ( ! isset( $statuses[ $filter ] ) || $filter === $status ) {
		$rows[] = $agent;
	}
}
$total    = count( $rows );
$rows     = array_slice( $rows, ( $paged - 1 ) * $per, $per );
$settings = $this->get_settings();
$options  = array();
foreach ( $settings['packages'] as $pkg ) {
	$product = wc_get_product( $pkg['woo_product_id'] );
	if ( $product ) {
		$options[ $product->get_id() ] = $product->get_name();
	}
}
$done     = isset( $_GET['rem_done'] ) ? sanitize_key( $_GET['rem_done'] ) : '';
$messages = array(
	'assigned' => array( 'success', __( 'Package assigned.', 'woo-estato' ) ),
	'removed'  => array( 'success', __( 'Package removed.', 'woo-estato' ) ),
	'failed'   => array( 'error', __( 'Nothing was changed. Choose a package and try again.', 'woo-estato' ) ),
);
?>
<div class="wrap we-admin">
	<h1><?php esc_html_e( 'Woo Estato Subscriptions', 'woo-estato' ); ?></h1>
	<?php if ( isset( $messages[ $done ] ) ) : ?>
	<div class="notice notice-<?php echo esc_attr( $messages[ $done ][0] ); ?> is-dismissible"><p><?php echo esc_html( $messages[ $done ][1] ); ?></p></div>
	<?php endif; ?>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( $search ? add_query_arg( 's', rawurlencode( $search ), $base ) : $base ); ?>" <?php echo isset( $statuses[ $filter ] ) ? '' : 'class="current"'; ?>><?php esc_html_e( 'All', 'woo-estato' ); ?> <span class="count">(<?php echo (int) array_sum( $counts ); ?>)</span></a></li>
		<?php foreach ( $statuses as $key => $label ) : ?>
		<li>| <a href="<?php echo esc_url( add_query_arg( array_filter( array( 'we_status' => $key, 's' => rawurlencode( $search ) ) ), $base ) ); ?>" <?php echo $filter === $key ? 'class="current"' : ''; ?>><?php echo esc_html( $label ); ?> <span class="count">(<?php echo (int) $counts[ $key ]; ?>)</span></a></li>
		<?php endforeach; ?>
	</ul>
	<form method="get" class="we-search">
		<input type="hidden" name="post_type" value="rem_property">
		<input type="hidden" name="page" value="rem_woo_estato_subs">
		<?php if ( isset( $statuses[ $filter ] ) ) : ?><input type="hidden" name="we_status" value="<?php echo esc_attr( $filter ); ?>"><?php endif; ?>
		<label class="screen-reader-text" for="we-s"><?php esc_html_e( 'Search agents', 'woo-estato' ); ?></label>
		<input type="search" id="we-s" name="s" value="<?php echo esc_attr( $search ); ?>">
		<button class="button"><?php esc_html_e( 'Search agents', 'woo-estato' ); ?></button>
	</form>

	<table class="wp-list-table widefat striped we-subs">
		<thead><tr>
			<th><?php esc_html_e( 'Agent', 'woo-estato' ); ?></th>
			<th><?php esc_html_e( 'Package', 'woo-estato' ); ?></th>
			<th><?php esc_html_e( 'Status', 'woo-estato' ); ?></th>
			<th><?php esc_html_e( 'Live listings', 'woo-estato' ); ?></th>
			<th><?php esc_html_e( 'Bought', 'woo-estato' ); ?></th>
			<th><?php esc_html_e( 'Ends', 'woo-estato' ); ?></th>
			<th><?php esc_html_e( 'Change package', 'woo-estato' ); ?></th>
		</tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="7"><?php esc_html_e( 'No agents found.', 'woo-estato' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $agent ) :
			$info = $this->get_agent_status( $agent->ID );
			$name = trim( $agent->first_name . ' ' . $agent->last_name );
			$over = null !== $info['limit'] && $info['used'] >= $info['limit']; ?>
			<tr>
				<td><strong><a href="<?php echo esc_url( get_edit_user_link( $agent->ID ) ); ?>"><?php echo esc_html( $name ? $name : $agent->display_name ); ?></a></strong><br><?php echo esc_html( $agent->user_login ); ?>, <a href="mailto:<?php echo esc_attr( $agent->user_email ); ?>"><?php echo esc_html( $agent->user_email ); ?></a></td>
				<td><?php echo $info['product_id'] ? '<a href="' . esc_url( (string) get_edit_post_link( $info['product_id'] ) ) . '">' . esc_html( $info['name'] ) . '</a>' : '&ndash;'; ?></td>
				<td><span class="we-pill we-pill-<?php echo esc_attr( $info['status'] ); ?>"><?php echo esc_html( $statuses[ $info['status'] ] ); ?></span></td>
				<td<?php echo $over ? ' class="we-over"' : ''; ?>><?php echo (int) $info['used']; ?> / <?php echo null === $info['limit'] ? esc_html__( 'no limit', 'woo-estato' ) : (int) $info['limit']; ?></td>
				<td><?php echo $info['purchased'] ? esc_html( wp_date( get_option( 'date_format' ), $info['purchased'] ) ) : '&ndash;'; ?></td>
				<td><?php
					if ( 'none' === $info['status'] ) {
						echo '&ndash;';
					} elseif ( ! $info['expires'] ) {
						esc_html_e( 'No end date', 'woo-estato' );
					} else {
						echo esc_html( wp_date( get_option( 'date_format' ), $info['expires'] ) );
						if ( 'active' === $info['status'] ) {
							/* translators: %d: days */
							echo '<br>' . esc_html( sprintf( _n( '%d day left', '%d days left', $info['days_left'], 'woo-estato' ), $info['days_left'] ) );
						}
					} ?></td>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="we-assign">
						<?php wp_nonce_field( 'rem-woo-estato-assign' ); ?>
						<input type="hidden" name="action" value="rem_woo_estato_assign">
						<input type="hidden" name="agent_id" value="<?php echo esc_attr( $agent->ID ); ?>">
						<select name="product_id" required aria-label="<?php echo esc_attr( sprintf( /* translators: %s: agent */ __( 'Package for %s', 'woo-estato' ), $agent->display_name ) ); ?>">
							<option value=""><?php esc_html_e( 'Choose...', 'woo-estato' ); ?></option>
							<?php foreach ( $options as $id => $label ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>"><?php
								/* translators: %s: package */
								echo esc_html( $id === $info['product_id'] && $info['expires'] ? sprintf( __( 'Extend %s', 'woo-estato' ), $label ) : $label ); ?></option>
							<?php endforeach; ?>
							<?php if ( $info['product_id'] ) : ?><option value="remove"><?php esc_html_e( 'Remove package', 'woo-estato' ); ?></option><?php endif; ?>
						</select>
						<button class="button"><?php esc_html_e( 'Apply', 'woo-estato' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
	$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', remove_query_arg( 'rem_done' ) ), 'format' => '', 'current' => $paged, 'total' => max( 1, (int) ceil( $total / $per ) ) ) );
	if ( $links ) {
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
	}
	?>
</div>
