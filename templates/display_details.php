<?php
/** Old design of [rem_packages], shown with style="table". */
defined( 'ABSPATH' ) || exit;

$info = $this->get_agent_status( get_current_user_id() );
if ( $info['product_id'] ) { ?>
	<table class="table table-striped">
	 	<tr>
	 		<th><?php esc_html_e( 'Your Package is : ', 'woo-estato' ); ?></th>
	 		<td><b><a href="<?php echo esc_url( (string) get_permalink( $info['product_id'] ) ); ?>"><?php echo esc_html( $info['name'] ); ?></a></b></td>
	 	</tr>
	 	<tr>
	 		<th><?php esc_html_e( 'Properties Allow : ', 'woo-estato' ); ?></th>
	 		<td><?php echo (int) $info['limit']; ?></td>
	 	</tr>
	 	<tr>
	 		<th><?php esc_html_e( 'Your Properties : ', 'woo-estato' ); ?></th>
	 		<td><?php echo (int) $info['used']; ?></td>
	 	</tr>
	 	<tr>
	 		<th><?php esc_html_e( 'Purchased Date : ', 'woo-estato' ); ?></th>
	 		<td><?php
	 			/* translators: %s: human-readable time difference */
	 			echo esc_html( sprintf( _x( '%s ago', '%s = human-readable time difference', 'woo-estato' ), human_time_diff( $info['purchased'], time() ) ) ); ?></td>
	 	</tr>
	 	<tr>
	 		<th><?php esc_html_e( 'Valid Till : ', 'woo-estato' ); ?></th>
	 		<td><?php echo $info['expires'] ? esc_html( wp_date( 'd-M-Y', $info['expires'] ) ) : esc_html__( 'No expiry', 'woo-estato' ); ?></td>
	 	</tr>
	</table>
<?php } else {
	echo esc_html__( 'No Package Purchased', 'woo-estato' );
} ?>
