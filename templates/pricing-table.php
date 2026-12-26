<?php
/**
 * Pricing table.
 *
 * @var array       $attrs    Shortcode options.
 * @var array       $packages Packages, each with its product in the product key.
 * @var int         $days     Length of a package in days, 0 when it does not end.
 * @var array|false $info     Package of the logged in agent.
 */
defined( 'ABSPATH' ) || exit;

if ( ! $packages ) {
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p>' . esc_html__( 'Add packages in Real Estate Manager > Woo Estato Settings to show them here.', 'woo-estato' ) . '</p>';
	}
	return;
}
$one_time = false;
$owned    = $info && 'none' !== $info['status'] ? $info['product_id'] : 0;
?>
<div class="we-pricing">
	<ul class="we-plans we-plans-<?php echo esc_attr( min( 4, count( $packages ) ) ); ?>">
	<?php foreach ( $packages as $pkg ) :
		$product   = $pkg['product'];
		$name      = $product->get_name();
		$highlight = 'yes' === $pkg['highlight'];
		$current   = $owned === $product->get_id();
		$features  = array_filter( array_map( 'trim', explode( "\n", $pkg['features'] ) ) );
		$recurring = $this->is_recurring( $product );
		$one_time  = $one_time || ! $recurring;
		$label     = $highlight ? $attrs['highlight_label'] : '';
		if ( $current ) {
			$label = __( 'Your package', 'woo-estato' );
			if ( 'expired' === $info['status'] ) {
				$label = __( 'Your package has ended', 'woo-estato' );
			} elseif ( $info['expires'] ) {
				/* translators: %d: days */
				$label = sprintf( _n( 'Your package, %d day left', 'Your package, %d days left', $info['days_left'], 'woo-estato' ), $info['days_left'] );
			}
		}
		/* translators: %s: package name */
		$button = $current ? sprintf( __( 'Renew %s', 'woo-estato' ), $name ) : str_replace( '%name%', $name, $attrs['button_text'] );
		$ends   = $days || $recurring;
		?>
		<li class="we-plan<?php echo $highlight ? ' we-highlight' : ''; ?><?php echo $current ? ' we-current' : ''; ?>">
			<p class="we-label"><?php echo esc_html( $label ); ?></p>
			<h3 class="we-name"><?php echo esc_html( $name ); ?></h3>
			<p class="we-desc"><?php echo esc_html( $pkg['description'] ); ?></p>
			<p class="we-price"><span class="we-amount"><?php echo wp_kses_post( $this->get_price_html( $product ) ); ?></span>
				<?php if ( $days && ! $recurring ) : ?>
				<span class="we-period"><?php
					/* translators: %d: days */
					echo esc_html( sprintf( __( 'for %d days', 'woo-estato' ), $days ) ); ?></span>
				<?php endif; ?>
			</p>
			<p class="we-count"><?php
				/* translators: %s: number of listings */
				echo wp_kses( sprintf( _n( '%s live listing', '%s live listings', (int) $pkg['count'], 'woo-estato' ), '<b>' . number_format_i18n( $pkg['count'] ) . '</b>' ), array( 'b' => array() ) ); ?></p>
			<?php if ( $current && ! $ends ) : ?>
			<span class="we-btn we-owned"><?php esc_html_e( 'Your package', 'woo-estato' ); ?></span>
			<?php else : ?>
			<a class="we-btn" rel="nofollow" href="<?php echo esc_url( $this->get_buy_url( $product->get_id() ) ); ?>"><?php echo esc_html( $button ); ?></a>
			<?php endif; ?>
			<?php if ( $features ) : ?>
			<ul class="we-features">
				<?php foreach ( $features as $feature ) : ?>
				<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
	</ul>
	<?php if ( 'yes' === $attrs['note'] && $one_time && $days ) : ?>
	<p class="we-note"><?php
		if ( $owned && 'active' === $info['status'] ) {
			esc_html_e( 'Renewing your package adds to the days you have left. A different package replaces it and starts right away.', 'woo-estato' );
		} else {
			/* translators: %d: days */
			echo esc_html( sprintf( __( 'One payment for %d days. Packages do not renew on their own.', 'woo-estato' ), $days ) );
		}
	?></p>
	<?php endif; ?>
</div>
