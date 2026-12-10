<?php
/**
 * Template Name: تواصل معنا
 */
defined( 'ABSPATH' ) || exit;
get_header();
arkan_page_hero( 'تواصل معنا', 'للاستفسارات العامة والتجارية والشراكات والإعلانات والدعم الفني.', array( 'تواصل معنا' => '' ) );
$phone = arkan_setting( 'phone' );
$wa    = arkan_setting( 'whatsapp' );
$email = arkan_setting( 'email' );
?>
<div class="am-container am-page">
	<div class="am-two-col">
		<div>
			<h2>أرسل رسالتك</h2>
			<?php echo do_shortcode( '[arkan_contact_form]' ); ?>
		</div>
		<aside>
			<div class="am-side-card">
				<h2>بيانات التواصل</h2>
				<ul class="am-contact-list">
					<?php if ( $wa ) : ?><li><?php echo arkan_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="<?php echo esc_url( arkan_whatsapp_url( $wa, 'مرحبًا أركان ميتال' ) ); ?>" target="_blank" rel="noopener">واتساب: <span dir="ltr"><?php echo esc_html( $wa ); ?></span></a></li><?php endif; ?>
					<?php if ( $phone ) : ?><li><?php echo arkan_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="<?php echo esc_url( arkan_tel_url( $phone ) ); ?>" dir="ltr"><?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
					<?php if ( $email ) : ?><li><?php echo arkan_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li><?php endif; ?>
					<?php if ( arkan_setting( 'address' ) ) : ?><li><?php echo arkan_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( arkan_setting( 'address' ) ); ?></li><?php endif; ?>
				</ul>
				<?php echo arkan_social_links(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $wa ) : ?>
					<a class="am-btn am-btn--wa am-btn--block" style="margin-top:16px" href="<?php echo esc_url( arkan_whatsapp_url( $wa, 'مرحبًا أركان ميتال، لدي استفسار تجاري' ) ); ?>" target="_blank" rel="noopener">ابدأ محادثة واتساب</a>
				<?php endif; ?>
			</div>
			<div class="am-side-card">
				<h3>استفسارات الأعمال</h3>
				<p class="am-muted" style="margin:0">للشراكات، الإعلانات والمساحات المميزة، أو ربط مصادر بيانات الأسعار، اختر "استفسار تجاري / شراكة" في النموذج.</p>
			</div>
		</aside>
	</div>
</div>
<?php
get_footer();
