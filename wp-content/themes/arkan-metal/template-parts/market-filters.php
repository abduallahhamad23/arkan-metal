<?php
/**
 * Marketplace filter sidebar. Args: action (form URL), cat_options (optional), hide_cat (bool).
 */
defined( 'ABSPATH' ) || exit;
$f        = arkan_market_filters();
$action   = $args['action'] ?? arkan_market_url();
$cat_opts = $args['cat_options'] ?? arkan_term_options( 'listing_category' );
?>
<aside class="am-filters" id="am-filters" aria-label="تصفية العروض">
	<h2><?php echo arkan_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> تصفية النتائج</h2>
	<form method="get" action="<?php echo esc_url( $action ); ?>">
		<div class="am-field"><label for="f-q">كلمة البحث</label><input id="f-q" type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="مثال: خردة علب"></div>
		<div class="am-field"><label for="f-type">نوع الإعلان</label><?php echo arkan_select( 'type', array( 'sell' => 'عروض البيع', 'buy' => 'طلبات الشراء' ), $f['type'], 'id="f-type"', 'الكل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php if ( empty( $args['hide_cat'] ) ) : ?>
			<div class="am-field"><label for="f-cat">الفئة</label><?php echo arkan_select( 'cat', $cat_opts, $f['cat'], 'id="f-cat"', 'كل الفئات' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
		<div class="am-field"><label for="f-gov">المحافظة</label><?php echo arkan_select( 'gov', arkan_term_options( 'governorate' ), $f['gov'], 'id="f-gov"', 'كل المحافظات' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field"><label>السعر للوحدة (ج.م)</label>
			<div class="am-grid-2"><input type="number" name="pmin" min="0" placeholder="من" dir="ltr" value="<?php echo esc_attr( $f['pmin'] ); ?>" aria-label="أقل سعر"><input type="number" name="pmax" min="0" placeholder="إلى" dir="ltr" value="<?php echo esc_attr( $f['pmax'] ); ?>" aria-label="أعلى سعر"></div>
		</div>
		<div class="am-field"><label for="f-qmin">أقل كمية</label><input id="f-qmin" type="number" name="qmin" min="0" step="0.01" dir="ltr" value="<?php echo esc_attr( $f['qmin'] ); ?>"></div>
		<div class="am-field"><label for="f-cond">حالة المنتج</label><?php echo arkan_select( 'condition', arkan_conditions(), $f['condition'], 'id="f-cond"', 'أي حالة' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field"><label class="am-check"><input type="checkbox" name="verified" value="1" <?php checked( $f['verified'] ); ?>> تجار موثّقون فقط</label></div>
		<input type="hidden" name="sort" value="<?php echo esc_attr( $f['sort'] ); ?>">
		<button class="am-btn am-btn--primary am-btn--block" type="submit">تطبيق</button>
		<a class="am-btn am-btn--ghost am-btn--block" style="margin-top:8px" href="<?php echo esc_url( $action ); ?>">مسح الفلاتر</a>
	</form>
</aside>
