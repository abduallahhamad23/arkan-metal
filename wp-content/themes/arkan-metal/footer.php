<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<?php if ( ! ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'footer' ) ) ) : ?>
<footer class="am-footer">
	<div class="am-container">
		<div class="am-footer__grid">
			<div>
				<a class="am-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-mark.png' ); ?>" alt="" width="52" height="40" loading="lazy">
					<span class="am-brand__text"><span class="am-brand__ar">أركان ميتال</span><span class="am-brand__en">ARKAN METAL</span></span>
				</a>
				<p style="margin-top:14px"><strong style="color:var(--am-gold)"><?php echo esc_html( ARKAN_SLOGAN ); ?></strong><br>منصة متخصصة في تجارة الألومنيوم تجمع التجار والمصانع والموردين والمشترين في السوق المصري.</p>
				<?php echo arkan_social_links(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<div>
				<h3>السوق</h3>
				<ul>
					<li><a href="<?php echo esc_url( arkan_market_url( array( 'type' => 'sell' ) ) ); ?>">عروض البيع</a></li>
					<li><a href="<?php echo esc_url( arkan_market_url( array( 'type' => 'buy' ) ) ); ?>">طلبات الشراء</a></li>
					<li><a href="<?php echo esc_url( arkan_page_url( 'aluminum' ) ); ?>">سوق الألومنيوم</a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'trader_profile' ) ); ?>">دليل التجار</a></li>
					<li><a href="<?php echo esc_url( arkan_page_url( 'add' ) ); ?>">أضف عرضك</a></li>
				</ul>
			</div>
			<div>
				<h3>الأسعار والأخبار</h3>
				<ul>
					<li><a href="<?php echo esc_url( arkan_page_url( 'prices' ) . '#global' ); ?>">سعر الألومنيوم في البورصة</a></li>
					<li><a href="<?php echo esc_url( arkan_page_url( 'prices' ) . '#local' ); ?>">أسعار السوق المحلي</a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'market_news' ) ); ?>">أخبار السوق</a></li>
				</ul>
			</div>
			<div>
				<h3>تواصل معنا</h3>
				<ul>
					<?php if ( arkan_setting( 'phone' ) ) : ?><li><a href="<?php echo esc_url( arkan_tel_url( arkan_setting( 'phone' ) ) ); ?>" dir="ltr"><?php echo esc_html( arkan_setting( 'phone' ) ); ?></a></li><?php endif; ?>
					<?php if ( arkan_setting( 'whatsapp' ) ) : ?><li><a href="<?php echo esc_url( arkan_whatsapp_url( arkan_setting( 'whatsapp' ) ) ); ?>" target="_blank" rel="noopener">واتساب</a></li><?php endif; ?>
					<?php if ( arkan_setting( 'email' ) ) : ?><li><a href="mailto:<?php echo esc_attr( arkan_setting( 'email' ) ); ?>"><?php echo esc_html( arkan_setting( 'email' ) ); ?></a></li><?php endif; ?>
					<li><a href="<?php echo esc_url( arkan_page_url( 'about' ) ); ?>">من نحن</a></li>
					<li><a href="<?php echo esc_url( arkan_page_url( 'contact' ) ); ?>">صفحة التواصل</a></li>
				</ul>
			</div>
		</div>
		<div class="am-footer__bottom">
			<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> أركان ميتال – ARKAN METAL. جميع الحقوق محفوظة.</span>
			<span>
				<a href="<?php echo esc_url( arkan_page_url( 'terms' ) ); ?>">الشروط والأحكام</a> ·
				<a href="<?php echo esc_url( arkan_page_url( 'privacy' ) ); ?>">سياسة الخصوصية</a>
			</span>
		</div>
		<p class="am-muted" style="font-size:13px;color:#8D97A1;padding-bottom:18px;margin:0">أركان ميتال منصة وسيطة للتواصل بين التجار ولا تمتلك البضائع المعروضة ولا تتدخل في عمليات الدفع. الأسعار العالمية أسعار بورصة رسمية من مصدرها، وأسعار السوق المحلي لا تمثل أسعار تعاقد ملزمة.</p>
	</div>
</footer>
<?php if ( arkan_setting( 'whatsapp' ) ) : ?>
	<a class="am-wa-float" href="<?php echo esc_url( arkan_whatsapp_url( arkan_setting( 'whatsapp' ), 'مرحبًا أركان ميتال، لدي استفسار' ) ); ?>" target="_blank" rel="noopener" aria-label="تواصل عبر واتساب"><?php echo arkan_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
<?php endif; ?>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
