<?php
/**
 * Homepage.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$snaps   = arkan_home_price_snapshots();
$hero_id = (int) arkan_setting( 'hero_image' );
$hero    = $hero_id ? wp_get_attachment_image_url( $hero_id, 'full' ) : '';
$offers  = new WP_Query( array(
	'post_type'      => 'marketplace_listing',
	'post_status'    => 'publish',
	'posts_per_page' => (int) arkan_setting( 'home_offers_count' ),
	'no_found_rows'  => true,
) );
$featured = get_posts( array(
	'post_type'      => 'marketplace_listing',
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'fields'         => 'ids',
	'meta_key'       => '_am_featured', // phpcs:ignore WordPress.DB.SlowDBQuery
	'meta_value'     => '1',            // phpcs:ignore WordPress.DB.SlowDBQuery
) );
$news = new WP_Query( array(
	'post_type'      => 'market_news',
	'posts_per_page' => (int) arkan_setting( 'home_news_count' ),
	'no_found_rows'  => true,
) );
$cats = array(
	'aluminum-billets'     => array( 'بيليت ألومنيوم', '' ),
	'aluminum-profiles'    => array( 'قطاعات ألومنيوم', '' ),
	'aluminum-scrap'       => array( 'إسكراب ألومنيوم', '' ),
	'aluminum-ingots'      => array( 'قوالب ألومنيوم', '' ),
	'aluminum-cables'      => array( 'كابلات ألومنيوم أرضي', '' ),
	'aluminum-accessories' => array( 'إكسسوارات ألومنيوم', '' ),
);
?>

<section class="am-hero" <?php echo $hero ? 'style="--am-hero-img:url(' . esc_url( $hero ) . ')"' : ''; ?>>
	<div class="am-container am-hero__inner">
		<div>
			<span class="am-eyebrow"><?php echo esc_html( ARKAN_SLOGAN ); ?></span>
			<h1>أركان ميتال... <span>بوابتك لتجارة المعادن</span></h1>
			<p class="am-hero__lead">تابع أسعار المعادن العالمية لحظة بلحظة وأسعار الألومنيوم في السوق المحلي، اكتشف فرص البيع والشراء، وتواصل مباشرة مع التجار والموردين في مصر.</p>
			<div class="am-hero__ctas">
				<a class="am-btn am-btn--primary am-btn--lg" href="<?php echo esc_url( arkan_market_url() ); ?>">استكشف السوق</a>
				<a class="am-btn am-btn--light am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'add' ) ); ?>">اعرض منتجك للبيع</a>
				<a class="am-btn am-btn--outline-light am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'prices' ) ); ?>">تابع أسعار المعادن</a>
			</div>
			<form class="am-hero__search" role="search" action="<?php echo esc_url( arkan_market_url() ); ?>" method="get">
				<label class="screen-reader-text" for="am-hero-q">ابحث في السوق</label>
				<input id="am-hero-q" type="search" name="q" placeholder="ابحث عن بيليت، قطاعات، إسكراب، قوالب ألومنيوم...">
				<button class="am-btn am-btn--secondary" type="submit"><?php echo arkan_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>بحث</button>
			</form>
		</div>
		<aside class="am-hero__panel" aria-label="ملخص الأسعار">
			<h2><span>أسعار الألومنيوم – السوق المحلي</span><a href="<?php echo esc_url( arkan_page_url( 'prices' ) ); ?>" style="color:var(--am-gold);font-size:14px">التفاصيل</a></h2>
			<ul>
				<?php foreach ( array_slice( $snaps, 0, 7 ) as $s ) : ?>
					<li>
						<span><?php echo esc_html( arkan_label( 'metals', $s['metal'], $s['title'] ) ); ?></span>
						<?php if ( null !== $s['price'] ) : ?>
							<span><span class="am-mini-price num"><?php echo esc_html( arkan_format_price( $s['price'] ) ); ?></span> <small style="color:#AEB6BF"><?php echo esc_html( arkan_unit_label( $s['currency'], $s['unit'] ) ); ?></small> <?php echo arkan_change_html( $s['change'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<?php else : ?>
							<span style="color:#AEB6BF;font-size:14px">بانتظار التحديث</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</aside>
	</div>
</section>

<section class="am-section" id="prices">
	<div class="am-container">
		<div class="am-section__head">
			<div>
				<span class="am-eyebrow">أسعار الألومنيوم اليوم</span>
				<h2>أسعار السوق المحلي</h2>
				<p>منتجات الألومنيوم في السوق المصري، كل سعر بمصدره ووقت تحديثه. سعر بورصة لندن في الشريط العلوي.</p>
			</div>
			<a class="am-btn am-btn--ghost" href="<?php echo esc_url( arkan_page_url( 'prices' ) ); ?>">لوحة الأسعار الكاملة</a>
		</div>
		<div class="am-price-grid">
			<?php
			foreach ( array_slice( $snaps, 0, 7 ) as $s ) {
				echo arkan_price_card( $s ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</div>
		<p class="am-disclaimer">أسعار السوق المحلي ينشرها فريق أركان ميتال لأغراض المتابعة ولا تمثل سعر تعاقد ملزم. يتم الاتفاق على السعر النهائي مباشرة بين البائع والمشتري.</p>
	</div>
</section>

<section class="am-section am-section--alt">
	<div class="am-container">
		<div class="am-section__head">
			<div><span class="am-eyebrow">أقسام السوق</span><h2>تصفح منتجات الألومنيوم</h2></div>
			<a class="am-btn am-btn--ghost" href="<?php echo esc_url( arkan_market_url() ); ?>">كل الأقسام</a>
		</div>
		<div class="am-cat-grid">
			<?php
			foreach ( $cats as $slug => $c ) :
				$term  = get_term_by( 'slug', $slug, 'listing_category' );
				$url   = $c[1] ? $c[1] : ( $term ? get_term_link( $term ) : arkan_market_url() );
				$style = arkan_category_style( $slug );
				$count = $term ? (int) $term->count : 0;
				?>
				<a class="am-cat-card" href="<?php echo esc_url( is_wp_error( $url ) ? arkan_market_url() : $url ); ?>" style="--am-cat-bg:<?php echo esc_attr( $style[1] ); ?>">
					<?php $img = arkan_product_img( $slug, 'am-cat-card__img', 56 ); ?>
					<span class="am-cat-card__icon<?php echo $img ? ' am-cat-card__icon--img' : ''; ?>"><?php echo $img ? $img : arkan_icon( $style[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<strong><?php echo esc_html( $c[0] ); ?></strong>
					<span><?php echo $count ? esc_html( sprintf( '%s عرض متاح', number_format_i18n( $count ) ) ) : 'تصفح العروض'; ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="am-section">
	<div class="am-container">
		<div class="am-section__head">
			<div><span class="am-eyebrow">أحدث الفرص</span><h2>أحدث عروض البيع وطلبات الشراء</h2></div>
			<div class="am-quick">
				<a class="am-btn am-btn--ghost" href="<?php echo esc_url( arkan_market_url( array( 'type' => 'sell' ) ) ); ?>">عروض البيع</a>
				<a class="am-btn am-btn--ghost" href="<?php echo esc_url( arkan_market_url( array( 'type' => 'buy' ) ) ); ?>">طلبات الشراء</a>
			</div>
		</div>
		<?php if ( $featured ) : ?>
			<div class="am-listing-grid" style="margin-bottom:18px">
				<?php
				foreach ( $featured as $fid ) {
					echo arkan_render_listing_card( $fid ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</div>
		<?php endif; ?>
		<?php if ( $offers->have_posts() ) : ?>
			<div class="am-listing-grid">
				<?php
				while ( $offers->have_posts() ) :
					$offers->the_post();
					if ( in_array( get_the_ID(), $featured, true ) ) {
						continue;
					}
					get_template_part( 'template-parts/listing-card', null, array( 'id' => get_the_ID() ) );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<div class="am-empty">
				<h3>كن أول من ينشر عرضًا على أركان ميتال</h3>
				<p>سجّل حسابك مجانًا وانشر عروض البيع أو طلبات الشراء لتصل إلى التجار والمصانع في كل المحافظات.</p>
				<a class="am-btn am-btn--primary" href="<?php echo esc_url( arkan_page_url( 'add' ) ); ?>">أضف عرضك الآن</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="am-section am-section--alt">
	<div class="am-container">
		<div class="am-section__head"><div><span class="am-eyebrow">كيف تعمل المنصة</span><h2>من التسجيل إلى إتمام الصفقة في 5 خطوات</h2></div></div>
		<ol class="am-steps">
			<li><h3>سجل حسابك</h3><p>اختر نوع نشاطك: تاجر خردة، تاجر ألومنيوم، مصنع، مورد أو مشتري.</p></li>
			<li><h3>اعرض منتجاتك أو احتياجاتك</h3><p>انشر عرض بيع أو طلب شراء بالكمية والسعر والمحافظة.</p></li>
			<li><h3>تواصل مع التجار</h3><p>عبر واتساب أو الهاتف أو نموذج الاستفسار مباشرة.</p></li>
			<li><h3>اتفق على السعر والكمية</h3><p>تفاوض بحرية مع الطرف الآخر دون وسيط.</p></li>
			<li><h3>أكمل عملية البيع والشراء</h3><p>الاستلام والدفع يتمان مباشرة بين الطرفين.</p></li>
		</ol>
	</div>
</section>

<section class="am-section am-section--dark">
	<div class="am-container">
		<div class="am-section__head"><div><span class="am-eyebrow">لماذا أركان ميتال</span><h2>منصة مصممة لتاجر المعادن المصري</h2></div></div>
		<div class="am-features">
			<div class="am-feature"><?php echo arkan_icon( 'network' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>شبكة واسعة من التجار</h3><p>تجار خردة وألومنيوم ومصانع وشركات تدوير من كل المحافظات.</p></div>
			<div class="am-feature"><?php echo arkan_icon( 'chart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>متابعة أسعار المعادن</h3><p>مؤشرات محلية وعالمية بمصدرها ووقت تحديثها.</p></div>
			<div class="am-feature"><?php echo arkan_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>سهولة نشر العروض</h3><p>انشر عرض البيع أو طلب الشراء من موبايلك في دقيقة.</p></div>
			<div class="am-feature"><?php echo arkan_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>تواصل مباشر</h3><p>واتساب وهاتف واستفسارات بدون عمولة على الصفقة.</p></div>
			<div class="am-feature"><?php echo arkan_icon( 'growth' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>دعم نمو التجارة في مصر</h3><p>شفافية أكبر وفرص أكثر لتجارة المعادن والخردة.</p></div>
		</div>
	</div>
</section>

<?php if ( $news->have_posts() ) : ?>
<section class="am-section">
	<div class="am-container">
		<div class="am-section__head">
			<div><span class="am-eyebrow">أخبار وتحليلات</span><h2>أخبار السوق</h2></div>
			<a class="am-btn am-btn--ghost" href="<?php echo esc_url( get_post_type_archive_link( 'market_news' ) ); ?>">كل الأخبار</a>
		</div>
		<div class="am-news-grid">
			<?php
			while ( $news->have_posts() ) :
				$news->the_post();
				get_template_part( 'template-parts/news-card' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="am-section">
	<div class="am-container">
		<div class="am-cta">
			<div>
				<h2>ابدأ تجارتك مع أركان ميتال</h2>
				<p>انضم مجانًا ووصّل عروضك لآلاف التجار والمصانع في السوق المصري.</p>
			</div>
			<div class="am-cta__btns">
				<a class="am-btn am-btn--primary am-btn--lg" href="<?php echo esc_url( is_user_logged_in() ? arkan_dashboard_url() : arkan_page_url( 'register' ) ); ?>">انضم إلى المنصة</a>
				<a class="am-btn am-btn--outline-light am-btn--lg" href="<?php echo esc_url( arkan_page_url( 'add' ) ); ?>">أضف عرضك الآن</a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
