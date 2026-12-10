<?php
/**
 * Toolbar + results grid. Args: query (WP_Query), action (base URL).
 */
defined( 'ABSPATH' ) || exit;
$q      = $args['query'];
$action = $args['action'];
$f      = arkan_market_filters();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$params = array_filter( array_map( 'sanitize_text_field', wp_unslash( $_GET ) ), 'strlen' );
$sorts  = array( 'latest' => 'الأحدث', 'price_asc' => 'الأقل سعرًا', 'qty_desc' => 'الأكبر كمية', 'nearby' => 'الأقرب لي' );
?>
<div>
	<div class="am-toolbar">
		<div class="am-type-tabs" role="tablist" aria-label="نوع الإعلان">
			<?php foreach ( array( '' => 'الكل', 'sell' => 'للبيع', 'buy' => 'طلبات شراء' ) as $k => $label ) : ?>
				<a role="tab" aria-selected="<?php echo $k === $f['type'] ? 'true' : 'false'; ?>" class="<?php echo $k === $f['type'] ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'type' => $k ? $k : false, 'paged' => false ), add_query_arg( $params, $action ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>
		<span class="am-toolbar__count"><?php echo esc_html( sprintf( '%s نتيجة', number_format_i18n( $q->found_posts ) ) ); ?></span>
		<div style="display:flex;gap:8px;align-items:center">
			<button class="am-btn am-btn--ghost am-btn--sm am-filters__toggle" type="button" aria-controls="am-filters" aria-expanded="false"><?php echo arkan_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>الفلاتر</button>
			<label class="screen-reader-text" for="am-sort">ترتيب</label>
			<select id="am-sort" data-am-sort>
				<?php foreach ( $sorts as $k => $label ) : ?>
					<option value="<?php echo esc_url( add_query_arg( array( 'sort' => $k, 'paged' => false ), add_query_arg( $params, $action ) ) ); ?>" <?php selected( $f['sort'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
	<?php if ( 'nearby' === $f['sort'] && ! is_user_logged_in() && ! $f['gov'] ) : ?>
		<div class="am-alert">لعرض العروض الأقرب لك، <a href="<?php echo esc_url( arkan_page_url( 'login' ) ); ?>">سجّل الدخول</a> أو اختر محافظتك من الفلاتر.</div>
	<?php endif; ?>
	<?php if ( $q->have_posts() ) : ?>
		<div class="am-listing-grid">
			<?php
			while ( $q->have_posts() ) :
				$q->the_post();
				get_template_part( 'template-parts/listing-card', null, array( 'id' => get_the_ID() ) );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
		<?php arkan_pagination( $q ); ?>
	<?php else : ?>
		<div class="am-empty">
			<h3>لا توجد عروض مطابقة حاليًا</h3>
			<p>جرّب توسيع نطاق البحث، أو انشر طلب شراء وسيتواصل معك البائعون.</p>
			<a class="am-btn am-btn--primary" href="<?php echo esc_url( add_query_arg( 'type', 'buy', arkan_page_url( 'add' ) ) ); ?>">انشر طلب شراء</a>
			<a class="am-btn am-btn--ghost" href="<?php echo esc_url( $action ); ?>">عرض كل العروض</a>
		</div>
	<?php endif; ?>
</div>
