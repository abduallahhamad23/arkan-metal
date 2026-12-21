<?php
/**
 * Template Name: من نحن
 *
 * Slogan, vision, mission, core values and products (company profile, Arabic version).
 * The page's own editor content appears as the intro paragraph.
 */
defined( 'ABSPATH' ) || exit;
get_header();
arkan_page_hero( 'من نحن', ARKAN_SLOGAN, array( 'من نحن' => '' ) );

$values = array(
	array( 'النزاهة', 'الأمانة والشفافية والمسؤولية في كل معاملة.' ),
	array( 'الموثوقية', 'الوفاء بالتزاماتنا في كل مرة.' ),
	array( 'التميز', 'الارتقاء المستمر بمستوى منتجاتنا وخدماتنا وكفاءة التنفيذ.' ),
	array( 'الاستدامة', 'بناء علاقات قائمة على الثقة والنمو المشترك والقيمة المستدامة.' ),
);
$products = array(
	'aluminum-billets' => 'بيليت ألومنيوم',
	'aluminum-ingots'  => 'قوالب ألومنيوم',
	'aluminum-scrap'   => 'إسكراب ألومنيوم',
	'aluminum-cables'  => 'كابلات ألومنيوم',
);
?>
<div class="am-container am-page">
	<p class="am-eyebrow" style="font-size:15px">شعارنا</p>
	<p class="am-slogan">نحول المعدن إلى قيمة</p>

	<div class="am-two-col">
		<div class="am-prose">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
			<h2>رؤيتنا</h2>
			<p>أن نصبح الشريك الأكثر موثوقية في تجارة المعادن في مصر، والبوابة الرائدة للربط بين الأسواق الإقليمية من خلال الشفافية، والموثوقية، وسلاسل الإمداد الفعالة.</p>
			<h2>رسالتنا</h2>
			<p>في "أركان ميتال"، نحول المعادن إلى فرص من خلال الجمع بين الخبرة السوقية العميقة، والتسعير الشفاف، والتوريد الموثوق، وحلول الإمداد الفعالة. نحن نربط بين الموردين والعملاء، ونخلق قيمة مستدامة، ونساهم في بناء قطاع معادن أكثر انفتاحاً وكفاءة وموثوقية.</p>
			<h2>منتجاتنا</h2>
			<ul class="am-product-list">
				<?php foreach ( $products as $slug => $name ) : ?>
					<?php
					$term = get_term_by( 'slug', $slug, 'listing_category' );
					$link = $term ? get_term_link( $term ) : '';
					?>
					<li><?php echo ( $link && ! is_wp_error( $link ) ) ? '<a href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p class="am-muted">أركان ميتال منصة وسيطة للتواصل: لا نمتلك البضائع المعروضة من التجار ولا نتدخل في عمليات الدفع، ويتم الاتفاق على السعر والكمية مباشرة بين البائع والمشتري.</p>
		</div>
		<div>
			<h2 style="margin-top:0">قيمنا الأساسية</h2>
			<div class="am-values">
				<?php foreach ( $values as $v ) : ?>
					<div class="am-value"><h3><?php echo esc_html( $v[0] ); ?></h3><p class="am-muted"><?php echo esc_html( $v[1] ); ?></p></div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<div class="am-cta" style="margin-top:40px">
		<div><h2>ابدأ تجارتك مع أركان ميتال</h2><p>التسجيل مجاني لجميع التجار والمصانع.</p></div>
		<div class="am-cta__btns"><a class="am-btn am-btn--primary am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'register' ) ); ?>">انضم إلى المنصة</a><a class="am-btn am-btn--outline-light am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'contact' ) ); ?>">تواصل معنا</a></div>
	</div>
</div>
<?php
get_footer();
