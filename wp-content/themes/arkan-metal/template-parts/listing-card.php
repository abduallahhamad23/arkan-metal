<?php
/**
 * Marketplace listing card. Args: id.
 */
defined( 'ABSPATH' ) || exit;
$d = arkan_listing_data( $args['id'] ?? get_the_ID() );
if ( ! $d ) {
	return;
}
$wa_msg = 'مرحبًا، أتواصل معك بخصوص إعلانك على أركان ميتال: ' . $d['title'] . ' ' . $d['url'];
$wa     = arkan_whatsapp_url( $d['whatsapp'], $wa_msg );
?>
<article class="am-listing<?php echo $d['featured'] ? ' is-featured' : ''; ?>">
	<a class="am-listing__media" href="<?php echo esc_url( $d['url'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $d['gallery'] ) : ?>
			<?php echo wp_get_attachment_image( $d['gallery'][0], 'arkan-card', false, array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<span class="am-listing__placeholder"><?php echo arkan_icon( 'scrap' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<?php endif; ?>
		<span class="am-listing__badges">
			<span class="am-tag am-tag--<?php echo esc_attr( $d['type'] ); ?>"><?php echo 'buy' === $d['type'] ? 'طلب شراء' : 'للبيع'; ?></span>
			<?php if ( $d['featured'] ) : ?><span class="am-tag am-tag--featured">مميز</span><?php endif; ?>
		</span>
	</a>
	<?php echo arkan_save_button( $d['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="am-listing__body">
		<h3 class="am-listing__title"><a href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $d['title'] ); ?></a></h3>
		<ul class="am-listing__facts">
			<?php if ( $d['category'] ) : ?><li><?php echo arkan_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $d['category']->name ); ?></li><?php endif; ?>
			<li><span class="num"><?php echo esc_html( arkan_number( $d['quantity'] ) ); ?></span>&nbsp;<?php echo esc_html( arkan_label( 'units', $d['unit'] ) ); ?></li>
			<?php if ( $d['governorate'] ) : ?><li><?php echo arkan_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $d['governorate']->name ); ?></li><?php endif; ?>
		</ul>
		<div class="am-listing__price"><?php echo wp_kses_post( arkan_listing_price_html( $d ) ); ?></div>
		<div class="am-listing__seller">
			<?php echo arkan_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span><?php echo esc_html( $d['seller'] ); ?><?php echo $d['seller_type'] ? ' · ' . esc_html( $d['seller_type'] ) : ''; ?></span>
			<?php echo $d['verified'] ? arkan_verified_badge() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<div class="am-listing__actions">
			<?php if ( $wa ) : ?>
				<a class="am-btn am-btn--wa am-btn--sm" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo arkan_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>واتساب</a>
			<?php endif; ?>
			<a class="am-btn am-btn--ghost am-btn--sm"<?php echo $wa ? '' : ' style="grid-column:1/-1"'; ?> href="<?php echo esc_url( $d['url'] . '#contact' ); ?>">تواصل مع <?php echo 'buy' === $d['type'] ? 'المشتري' : 'البائع'; ?></a>
		</div>
	</div>
</article>
