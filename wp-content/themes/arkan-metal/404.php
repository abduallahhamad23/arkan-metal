<?php
defined( 'ABSPATH' ) || exit;
get_header();
arkan_page_hero( 'الصفحة غير موجودة', 'ربما تم حذف الإعلان أو انتهت صلاحيته.' );
?>
<div class="am-container am-page">
	<div class="am-empty">
		<h3>لم نجد ما تبحث عنه</h3>
		<form class="am-hero__search" style="margin:16px auto;border:1px solid var(--am-line)" action="<?php echo esc_url( arkan_market_url() ); ?>" method="get">
			<label class="screen-reader-text" for="nf-q">ابحث في السوق</label>
			<input id="nf-q" type="search" name="q" placeholder="ابحث في السوق...">
			<button class="am-btn am-btn--secondary" type="submit">بحث</button>
		</form>
		<a class="am-btn am-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">العودة للرئيسية</a>
	</div>
</div>
<?php
get_footer();
