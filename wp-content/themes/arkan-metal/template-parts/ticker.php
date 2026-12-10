<?php
/**
 * Top price ticker. Only shows prices that exist in the price engine (no placeholders).
 */
defined( 'ABSPATH' ) || exit;
$snaps = array_filter( array_map( 'arkan_price_snapshot', arkan_get_instruments() ), function ( $s ) {
	return null !== $s['price'];
} );
?>
<div class="am-ticker" role="region" aria-label="شريط الأسعار">
	<div class="am-container am-ticker__inner">
		<span class="am-ticker__label">أسعار اليوم</span>
		<div class="am-ticker__track">
			<?php if ( $snaps ) : ?>
				<?php foreach ( $snaps as $s ) : ?>
					<span class="am-ticker__item">
						<?php echo esc_html( arkan_label( 'metals', $s['metal'], $s['title'] ) ); ?>
						<b class="num"><?php echo esc_html( arkan_format_price( $s['price'] ) ); ?></b>
						<small><?php echo esc_html( arkan_unit_label( $s['currency'], $s['unit'] ) ); ?></small>
						<?php echo arkan_change_html( $s['change'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</span>
				<?php endforeach; ?>
			<?php else : ?>
				<span class="am-ticker__item">لم يتم نشر أسعار موثقة بعد — تابع صفحة الأسعار.</span>
			<?php endif; ?>
		</div>
		<a class="am-ticker__link" href="<?php echo esc_url( arkan_page_url( 'prices' ) ); ?>">كل الأسعار ←</a>
	</div>
</div>
