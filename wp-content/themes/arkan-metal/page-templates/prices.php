<?php
/**
 * Template Name: أسعار المعادن (لوحة الأسعار)
 */
defined( 'ABSPATH' ) || exit;
get_header();

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$g       = wp_unslash( $_GET );
$metal   = isset( $g['metal'] ) && array_key_exists( $g['metal'], arkan_metals() ) ? $g['metal'] : '';
$market  = isset( $g['market'] ) && array_key_exists( $g['market'], arkan_markets() ) ? $g['market'] : '';
$unit    = isset( $g['unit'] ) && in_array( $g['unit'], array( 'ton', 'kg', 'gram', 'ounce' ), true ) ? $g['unit'] : '';
$cur     = isset( $g['currency'] ) && in_array( $g['currency'], array( 'EGP', 'USD' ), true ) ? $g['currency'] : '';
$from    = isset( $g['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $g['from'] ) ? $g['from'] : wp_date( 'Y-m-d', time() - 30 * DAY_IN_SECONDS );
$to      = isset( $g['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $g['to'] ) ? $g['to'] : wp_date( 'Y-m-d' );
// phpcs:enable
$insts   = arkan_get_instruments( array( 'metal' => $metal ? array( $metal ) : array(), 'market' => $market ) );
$snaps   = array_map( 'arkan_price_snapshot', $insts );
$fx      = arkan_fx_rate();
$units   = array( 'ton' => 'للطن', 'kg' => 'للكيلوجرام', 'gram' => 'للجرام', 'ounce' => 'للأونصة' );
$chartable = array_values( array_filter( $snaps, function ( $s ) {
	return null !== $s['price'];
} ) );

arkan_page_hero( 'أسعار المعادن اليوم', 'أسعار الذهب والحديد والألومنيوم والنحاس والخردة في السوق المصري والعالمي، مع المصدر ووقت التحديث وحالة التحقق لكل سعر.', array( 'أسعار المعادن' => '' ) );
?>
<div class="am-container" style="padding-block:28px 56px">

	<form class="am-pd-filters" method="get" action="<?php echo esc_url( get_permalink() ); ?>">
		<div class="am-field" style="margin:0"><label for="p-metal">المعدن</label><?php echo arkan_select( 'metal', arkan_metals(), $metal, 'id="p-metal"', 'كل المعادن' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field" style="margin:0"><label for="p-market">السوق</label><?php echo arkan_select( 'market', arkan_markets(), $market, 'id="p-market"', 'المصري والعالمي' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field" style="margin:0"><label for="p-unit">وحدة القياس</label><?php echo arkan_select( 'unit', $units, $unit, 'id="p-unit"', 'الوحدة الأصلية' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field" style="margin:0"><label for="p-cur">العملة</label><?php echo arkan_select( 'currency', array( 'EGP' => 'جنيه مصري', 'USD' => 'دولار أمريكي' ), $cur, 'id="p-cur"', 'العملة الأصلية' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<button class="am-btn am-btn--primary" type="submit">عرض</button>
	</form>

	<?php if ( $unit || $cur ) : ?>
		<p class="am-disclaimer">
			الأسعار المحوّلة محسوبة رياضيًا من السعر الأصلي<?php echo $fx ? ' باستخدام سعر الصرف المسجل (' . esc_html( number_format( $fx['rate'], 2 ) ) . ' جنيه للدولار – ' . esc_html( $fx['source'] ) . ')' : ''; ?>.
			<?php echo ( $cur && ! $fx ) ? ' لا يوجد سعر صرف مسجل، لذلك لم يتم تحويل العملة.' : ''; ?>
		</p>
	<?php endif; ?>

	<h2 style="margin-top:28px">مقارنة الأسعار</h2>
	<div class="am-table-wrap">
		<table class="am-table am-table--stack">
			<thead><tr><th>المؤشر</th><th>السوق</th><th>السعر</th><th>الوحدة</th><th>يومي</th><th>أسبوعي</th><th>شهري</th><th>آخر تحديث</th><th>المصدر والحالة</th></tr></thead>
			<tbody>
			<?php foreach ( $snaps as $s ) : ?>
				<?php
				$p      = $s['price'];
				$t_unit = ( $unit && 'unit' !== $s['unit'] ) ? $unit : $s['unit'];
				$t_cur  = ( $cur && 'fx_usd_egp' !== $s['metal'] ) ? $cur : $s['currency'];
				$conv   = null !== $p ? arkan_convert_price( $p, $s['currency'], $s['unit'], $t_cur, $t_unit ) : null;
				if ( null === $conv ) {
					$t_unit = $s['unit'];
					$t_cur  = $s['currency'];
					$conv   = $p;
				}
				?>
				<tr>
					<td data-label="المؤشر"><strong><?php echo esc_html( $s['title'] ); ?></strong></td>
					<td data-label="السوق"><?php echo esc_html( arkan_label( 'markets', $s['market'] ) ); ?></td>
					<td data-label="السعر"><?php echo null !== $conv ? '<strong class="num">' . esc_html( arkan_format_price( $conv ) ) . '</strong>' : '<span class="am-muted">لا يوجد سعر موثّق</span>'; ?></td>
					<td data-label="الوحدة"><?php echo esc_html( arkan_unit_label( $t_cur, $t_unit ) ); ?></td>
					<td data-label="يومي"><?php echo arkan_change_html( $s['change_day'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td data-label="أسبوعي"><?php echo arkan_change_html( $s['change_week'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td data-label="شهري"><?php echo arkan_change_html( $s['change_month'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td data-label="آخر تحديث"><?php echo $s['updated_ts'] ? '<time datetime="' . esc_attr( $s['updated_at'] ) . '">' . esc_html( wp_date( 'j M Y – H:i', $s['updated_ts'] ) ) . '</time>' : '—'; ?></td>
					<td data-label="المصدر والحالة">
						<?php echo arkan_live_badge( $s['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php if ( $s['source_name'] ) : ?>
							<br><small><?php echo $s['source_url'] ? '<a href="' . esc_url( $s['source_url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $s['source_name'] ) . '</a>' : esc_html( $s['source_name'] ); ?> · <?php echo esc_html( arkan_verification_label( $s['verification'] ) ); ?></small>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $snaps ) : ?>
				<tr><td colspan="9">لا توجد مؤشرات مطابقة.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>

	<section class="am-chart" aria-labelledby="am-chart-title" data-am-chart
		data-from="<?php echo esc_attr( $from ); ?>" data-to="<?php echo esc_attr( $to ); ?>"
		data-unit="<?php echo esc_attr( $unit ); ?>" data-currency="<?php echo esc_attr( $cur ); ?>">
		<div class="am-chart__head">
			<h2 id="am-chart-title">تاريخ الأسعار</h2>
			<?php if ( $chartable ) : ?>
			<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
				<div class="am-field" style="margin:0"><label for="c-inst">المؤشر</label>
					<select id="c-inst" data-am-chart-inst>
						<?php foreach ( $chartable as $s ) : ?>
							<option value="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="am-field" style="margin:0"><label for="c-from">من</label><input id="c-from" type="date" value="<?php echo esc_attr( $from ); ?>" data-am-chart-from></div>
				<div class="am-field" style="margin:0"><label for="c-to">إلى</label><input id="c-to" type="date" value="<?php echo esc_attr( $to ); ?>" data-am-chart-to></div>
				<div class="am-segment" role="group" aria-label="الفترة">
					<label><input type="radio" name="am-range" value="7"><span>أسبوع</span></label>
					<label><input type="radio" name="am-range" value="30" checked><span>شهر</span></label>
					<label><input type="radio" name="am-range" value="90"><span>3 شهور</span></label>
				</div>
			</div>
			<?php endif; ?>
		</div>
		<div class="am-chart__wrap" data-am-chart-canvas>
			<div class="am-chart__empty"><?php echo $chartable ? 'جارٍ تحميل البيانات...' : 'لا توجد بيانات تاريخية بعد. سيظهر الرسم البياني بمجرد تسجيل أسعار من مصدر معتمد.'; ?></div>
		</div>
		<p class="am-muted" style="font-size:13px;margin:8px 0 0" data-am-chart-note></p>
	</section>

	<p class="am-disclaimer">
		<strong>منهجية الأسعار:</strong> الأسعار العالمية تأتي من مزودي بيانات معتمدين عند ربطهم. أسعار السوق المصري والخردة هي أسعار استرشادية ينشرها فريق أركان ميتال بناءً على مدخلات سوقية موثقة، ولا تمثل سعر تعاقد ملزم.
		شارة "مباشر" لا تظهر إلا عند ربط مزود بيانات فوري وحداثة السعر. يتم الاتفاق على السعر النهائي بين البائع والمشتري مباشرة.
	</p>
</div>
<?php
get_footer();
