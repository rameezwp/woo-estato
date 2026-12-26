<?php
/**
 * Package panel for the logged in agent.
 *
 * @var array $info See REM_WOO_ESTATO::get_agent_status().
 */
defined( 'ABSPATH' ) || exit;

$pricing = $this->get_pricing_url();
$package = $this->get_package_by_product( $info['product_id'] );
$product = $package ? wc_get_product( $info['product_id'] ) : false;
$left    = null === $info['limit'] ? null : max( 0, $info['limit'] - $info['used'] );
$full    = 0 === $left;
$soon    = 'active' === $info['status'] && $info['expires'] && $info['days_left'] <= 5;
$renew   = $product && $product->is_purchasable() && ( $soon || 'expired' === $info['status'] ) && ! $this->is_recurring( $product );
$date    = $info['expires'] ? wp_date( get_option( 'date_format' ), $info['expires'] ) : '';

// A larger package to move up to.
$larger = false;
foreach ( $this->get_settings()['packages'] as $pkg ) {
	if ( (int) $pkg['count'] > (int) $info['limit'] ) {
		$larger = true;
	}
}

if ( 'none' === $info['status'] ) {
	$title = __( 'No package yet', 'woo-estato' );
	$line  = null === $info['limit'] ? __( 'You can publish listings without a package.', 'woo-estato' ) : __( 'Choose a package to publish more listings.', 'woo-estato' );
	if ( 0 === $info['limit'] ) {
		$line = __( 'Choose a package to publish your listings.', 'woo-estato' );
	}
} else {
	$title = $info['name'];
	$line  = __( 'No end date', 'woo-estato' );
	if ( 'expired' === $info['status'] ) {
		/* translators: %s: date */
		$line = sprintf( __( 'Ended %s', 'woo-estato' ), $date );
	} elseif ( $info['expires'] ) {
		/* translators: 1: date, 2: days */
		$line = sprintf( _n( 'Ends %1$s, %2$d day left', 'Ends %1$s, %2$d days left', $info['days_left'], 'woo-estato' ), $date, $info['days_left'] );
	}
}

$message = '';
if ( 'expired' === $info['status'] ) {
	$message = __( 'Your package has ended. Live listings stay up, but new and edited listings are saved as drafts until you renew.', 'woo-estato' );
} elseif ( $full && 'none' !== $info['status'] ) {
	$message = $larger ? __( 'All your listings are in use. Upgrade for more, or take a listing down to free a place.', 'woo-estato' ) : __( 'All your listings are in use. Take a listing down to free a place.', 'woo-estato' );
} elseif ( $soon && $renew ) {
	$message = __( 'Your package ends soon. Renew now and the new period is added to the days you have left.', 'woo-estato' );
}

$waiting = $this->get_package_in_cart();
?>
<div class="we-panel we-<?php echo esc_attr( $info['status'] ); ?><?php echo $full ? ' we-full' : ''; ?>">
	<?php if ( $waiting ) : ?>
	<div class="we-notice"><p><?php
		/* translators: %s: package name */
		echo esc_html( sprintf( __( '%s is in your cart. Finish the checkout to start it.', 'woo-estato' ), $waiting->get_name() ) ); ?></p>
		<a class="we-btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Go to checkout', 'woo-estato' ); ?></a></div>
	<?php endif; ?>
	<div class="we-head">
		<div>
			<h3 class="we-title"><?php echo esc_html( $title ); ?></h3>
			<p class="we-sub"><?php echo esc_html( $line ); ?></p>
		</div>
		<div class="we-actions">
			<?php if ( $renew ) :
				$price = (float) $product->get_price() ? wp_strip_all_tags( wc_price( $product->get_price() ) ) : ''; ?>
			<a class="we-btn<?php echo $waiting ? ' we-second' : ''; ?>" rel="nofollow" href="<?php echo esc_url( $this->get_buy_url( $info['product_id'] ) ); ?>"><?php
				/* translators: %s: price */
				echo $price ? esc_html( sprintf( __( 'Renew for %s', 'woo-estato' ), html_entity_decode( $price, ENT_QUOTES, 'UTF-8' ) ) ) : esc_html__( 'Renew', 'woo-estato' ); ?></a>
			<?php endif; ?>
			<?php if ( $pricing && 'none' === $info['status'] ) : ?>
			<a class="we-btn<?php echo $waiting ? ' we-second' : ''; ?>" href="<?php echo esc_url( $pricing ); ?>"><?php esc_html_e( 'See packages', 'woo-estato' ); ?></a>
			<?php elseif ( $pricing && $larger ) : ?>
			<a class="we-btn<?php echo ( $full && ! $renew && ! $waiting ) ? '' : ' we-second'; ?>" href="<?php echo esc_url( $pricing ); ?>"><?php esc_html_e( 'Upgrade', 'woo-estato' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( $message ) : ?>
	<p class="we-message"><?php echo esc_html( $message ); ?></p>
	<?php endif; ?>
	<?php if ( $info['limit'] ) : ?>
	<div class="we-usage">
		<p><b><?php
			/* translators: 1: live listings, 2: listings allowed */
			echo esc_html( sprintf( __( '%1$d of %2$d listings live', 'woo-estato' ), $info['used'], $info['limit'] ) ); ?></b>
			<span><?php
			/* translators: %d: listings left */
			echo $left ? esc_html( sprintf( __( '%d left', 'woo-estato' ), $left ) ) : esc_html__( 'None left', 'woo-estato' ); ?></span></p>
		<div class="we-bar"><i style="width:<?php echo esc_attr( min( 100, round( $info['used'] / $info['limit'] * 100 ) ) ); ?>%"></i></div>
	</div>
	<?php endif; ?>
</div>
