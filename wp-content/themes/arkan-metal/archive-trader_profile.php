<?php
defined( 'ABSPATH' ) || exit;
get_header();
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$btype = isset( $_GET['btype'] ) ? sanitize_key( $_GET['btype'] ) : '';
$gov   = isset( $_GET['gov'] ) ? sanitize_title( wp_unslash( $_GET['gov'] ) ) : '';
$cat   = isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : '';
$q     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$ver   = ! empty( $_GET['verified'] );
// phpcs:enable
arkan_page_hero( 'دليل التجار', 'تجار الخردة والألومنيوم والمصانع وشركات إعادة التدوير وموردو المعادن في مصر. تواصل مباشرة مع الطرف المناسب.', array( 'دليل التجار' => '' ) );
?>
<div class="am-container" style="padding-block:28px 56px">
	<form class="am-pd-filters" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'trader_profile' ) ); ?>" style="margin-bottom:20px">
		<div class="am-field" style="margin:0"><label for="t-q">اسم النشاط</label><input id="t-q" type="search" name="q" value="<?php echo esc_attr( $q ); ?>"></div>
		<div class="am-field" style="margin:0"><label for="t-b">نوع النشاط</label><?php echo arkan_select( 'btype', arkan_business_types(), $btype, 'id="t-b"', 'الكل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field" style="margin:0"><label for="t-g">المحافظة</label><?php echo arkan_select( 'gov', arkan_term_options( 'governorate' ), $gov, 'id="t-g"', 'كل المحافظات' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="am-field" style="margin:0"><label for="t-c">المنتجات</label><?php echo arkan_select( 'cat', arkan_term_options( 'listing_category', false ), $cat, 'id="t-c"', 'كل المنتجات' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div style="display:flex;flex-direction:column;gap:8px">
			<label class="am-check"><input type="checkbox" name="verified" value="1" <?php checked( $ver ); ?>> موثّقون فقط</label>
			<button class="am-btn am-btn--primary" type="submit">بحث</button>
		</div>
	</form>
	<?php if ( have_posts() ) : ?>
		<div class="am-trader-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/trader-card' );
			endwhile;
			?>
		</div>
		<?php arkan_pagination(); ?>
	<?php else : ?>
		<div class="am-empty"><h3>لا يوجد تجار مطابقون</h3><p>هل أنت تاجر أو مصنع؟ أضف نشاطك إلى الدليل مجانًا.</p><a class="am-btn am-btn--primary" href="<?php echo esc_url( arkan_page_url( 'register' ) ); ?>">سجّل نشاطك</a></div>
	<?php endif; ?>
</div>
<?php
get_footer();
