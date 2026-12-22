<?php
/**
 * Top bar: global prices only (aluminum, gold, silver, copper – app order), refreshed live in the browser from REST /ticker.
 * Every global metal is always listed, in order. A metal with no price yet shows "بانتظار السعر"
 * instead of a number — never a placeholder price.
 */
defined( 'ABSPATH' ) || exit;
$snaps = array_map( 'arkan_price_snapshot', arkan_get_instruments( array( 'market' => 'international' ) ) );
?>
<div class="am-ticker" role="region" aria-label="أسعار البورصات العالمية" data-am-ticker>
	<div class="am-container am-ticker__inner">
		<span class="am-ticker__label">البورصات العالمية</span>
		<div class="am-ticker__track" aria-live="polite" data-am-ticker-track>
			<?php if ( $snaps ) : ?>
				<?php foreach ( $snaps as $s ) : ?>
					<span class="am-ticker__item">
						<?php echo arkan_product_img( $s['metal'], 'am-ticker__img', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span title="<?php echo esc_attr( $s['title'] ); ?>"><?php echo esc_html( arkan_label( 'metals', $s['metal'], $s['title'] ) ); ?></span>
						<?php if ( null === $s['price'] ) : ?>
							<span class="am-live am-live--none">بانتظار السعر</span>
						<?php else : ?>
							<b class="num"><?php echo esc_html( arkan_format_price( $s['price'] ) ); ?></b>
							<small><?php echo esc_html( arkan_unit_label( $s['currency'], $s['unit'] ) ); ?></small>
							<?php echo arkan_change_html( $s['change'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php echo arkan_live_badge( $s['status'], $s['market'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php endif; ?>
					</span>
				<?php endforeach; ?>
			<?php else : ?>
				<span class="am-ticker__item">أسعار البورصة العالمية تظهر هنا فور ربط مزود الأسعار.</span>
			<?php endif; ?>
		</div>
		<a class="am-ticker__link" href="<?php echo esc_url( arkan_page_url( 'prices' ) ); ?>">كل الأسعار ←</a>
	</div>
</div>
