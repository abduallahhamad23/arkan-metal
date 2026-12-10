<?php
/**
 * Template Name: من نحن
 */
defined( 'ABSPATH' ) || exit;
get_header();
arkan_page_hero( 'من نحن', 'منصة تعمل على تنظيم وتسهيل تجارة المعادن في مصر.', array( 'من نحن' => '' ) );
?>
<div class="am-container am-page">
	<div class="am-two-col">
		<div class="am-prose">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
			<h2>رسالتنا</h2>
			<p>أن تكون أركان ميتال نقطة الالتقاء الرقمية لبيع وشراء المعادن والخردة في مصر، بسوق أكثر شفافية ومرونة وسرعة في الوصول إلى الفرص.</p>
			<h2>ماذا نقدم</h2>
			<ul>
				<li>سوق إلكتروني لعروض البيع وطلبات الشراء في كل المحافظات.</li>
				<li>مؤشرات أسعار محلية وعالمية بمصدرها ووقت تحديثها.</li>
				<li>دليل للتجار والمصانع وشركات إعادة التدوير مع توثيق الحسابات.</li>
				<li>تواصل مباشر بين الأطراف عبر واتساب والهاتف ونماذج الاستفسار.</li>
			</ul>
			<p>أركان ميتال منصة وسيطة للتواصل: لا نمتلك البضائع المعروضة ولا نتدخل في عمليات الدفع، ويتم الاتفاق على السعر والكمية مباشرة بين البائع والمشتري.</p>
		</div>
		<div class="am-values">
			<div class="am-value"><h3>الثقة</h3><p class="am-muted">مراجعة الحسابات والإعلانات، وشارة "تاجر موثّق".</p></div>
			<div class="am-value"><h3>الشفافية</h3><p class="am-muted">كل سعر يظهر بمصدره وتاريخه، بدون أسعار وهمية.</p></div>
			<div class="am-value"><h3>القوة الصناعية</h3><p class="am-muted">مصممة لتجار ومصانع حقيقية، من الورشة إلى المصنع.</p></div>
			<div class="am-value"><h3>المرونة</h3><p class="am-muted">انشر وتفاوض واتفق بالطريقة التي تناسبك.</p></div>
		</div>
	</div>
	<div class="am-cta" style="margin-top:40px">
		<div><h2>ابدأ تجارتك مع أركان ميتال</h2><p>التسجيل مجاني لجميع التجار والمصانع.</p></div>
		<div class="am-cta__btns"><a class="am-btn am-btn--primary am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'register' ) ); ?>">انضم إلى المنصة</a><a class="am-btn am-btn--outline-light am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'contact' ) ); ?>">تواصل معنا</a></div>
	</div>
</div>
<?php
get_footer();
