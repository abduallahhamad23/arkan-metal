<?php
/**
 * Single marketplace listing.
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$d      = arkan_listing_data();
	$is_buy = 'buy' === $d['type'];
	$wa     = arkan_whatsapp_url( $d['whatsapp'], 'مرحبًا، أتواصل معك بخصوص إعلانك على أركان ميتال: ' . $d['title'] . ' ' . $d['url'] );
	$tel    = arkan_tel_url( $d['phone'] );
	$crumbs = array( 'السوق' => arkan_market_url() );
	if ( $d['category'] ) {
		$crumbs[ $d['category']->name ] = get_term_link( $d['category'] );
	}
	$crumbs[ $d['title'] ] = '';
	$is_owner = (int) get_post_field( 'post_author' ) === get_current_user_id();
	?>
	<header class="am-page-hero">
		<div class="am-container">
			<?php echo arkan_breadcrumbs( $crumbs ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
				<span class="am-tag am-tag--<?php echo esc_attr( $d['type'] ); ?>"><?php echo $is_buy ? 'طلب شراء' : 'عرض للبيع'; ?></span>
				<?php if ( $d['featured'] ) : ?><span class="am-tag am-tag--featured">مميز</span><?php endif; ?>
				<?php if ( 'publish' !== $d['status'] ) : ?><?php echo arkan_status_badge( $d['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
			</div>
			<h1><?php the_title(); ?></h1>
			<p>نُشر <?php echo esc_html( arkan_time_ago( $d['published'] ) ); ?> · <?php echo esc_html( sprintf( '%s مشاهدة', number_format_i18n( $d['views'] ) ) ); ?></p>
		</div>
	</header>

	<div class="am-container">
		<?php echo arkan_flash(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="am-single">
			<div>
				<?php if ( $d['gallery'] ) : ?>
					<div class="am-gallery" data-am-gallery>
						<div class="am-gallery__main"><?php echo wp_get_attachment_image( $d['gallery'][0], 'large', false, array( 'data-am-main' => '1', 'alt' => esc_attr( $d['title'] ) ) ); ?></div>
						<?php if ( count( $d['gallery'] ) > 1 ) : ?>
							<div class="am-gallery__thumbs">
								<?php foreach ( $d['gallery'] as $i => $att ) : ?>
									<button type="button" class="<?php echo 0 === $i ? 'is-active' : ''; ?>" data-full="<?php echo esc_url( wp_get_attachment_image_url( $att, 'large' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( 'صورة %d', $i + 1 ) ); ?>"><?php echo wp_get_attachment_image( $att, 'thumbnail', false, array( 'alt' => '' ) ); ?></button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<dl class="am-specs">
					<div><dt>الفئة</dt><dd><?php echo $d['category'] ? '<a href="' . esc_url( get_term_link( $d['category'] ) ) . '">' . esc_html( $d['category']->name ) . '</a>' : '—'; ?></dd></div>
					<div><dt><?php echo $is_buy ? 'الكمية المطلوبة' : 'الكمية المتاحة'; ?></dt><dd><span class="num"><?php echo esc_html( arkan_number( $d['quantity'] ) ); ?></span> <?php echo esc_html( arkan_label( 'units', $d['unit'] ) ); ?></dd></div>
					<div><dt>السعر</dt><dd><?php echo wp_kses_post( arkan_listing_price_html( $d ) ); ?></dd></div>
					<div><dt>الحد الأدنى للطلب</dt><dd><?php echo $d['min_order'] ? '<span class="num">' . esc_html( arkan_number( $d['min_order'] ) ) . '</span> ' . esc_html( arkan_label( 'units', $d['unit'] ) ) : 'غير محدد'; ?></dd></div>
					<div><dt>حالة المنتج</dt><dd><?php echo esc_html( arkan_label( 'conditions', $d['condition'], 'غير محدد' ) ); ?></dd></div>
					<div><dt>المحافظة</dt><dd><?php echo $d['governorate'] ? '<a href="' . esc_url( get_term_link( $d['governorate'] ) ) . '">' . esc_html( $d['governorate']->name ) . '</a>' : '—'; ?></dd></div>
					<div><dt>التسليم</dt><dd><?php echo $d['delivery'] ? esc_html( implode( '، ', array_map( function ( $k ) { return arkan_label( 'delivery_options', $k ); }, $d['delivery'] ) ) ) : 'بالاتفاق'; ?></dd></div>
					<div><dt>تاريخ النشر</dt><dd><?php echo esc_html( wp_date( 'j F Y', $d['published'] ) ); ?></dd></div>
					<div><dt>صالح حتى</dt><dd><?php echo $d['expires'] ? esc_html( wp_date( 'j F Y', $d['expires'] ) ) : '—'; ?></dd></div>
				</dl>

				<?php if ( get_the_content() ) : ?>
					<h2>تفاصيل الإعلان</h2>
					<div class="am-prose"><?php the_content(); ?></div>
				<?php endif; ?>

				<?php
				$related = new WP_Query( array(
					'post_type'      => 'marketplace_listing',
					'post_status'    => 'publish',
					'posts_per_page' => 3,
					'post__not_in'   => array( get_the_ID() ),
					'no_found_rows'  => true,
					'tax_query'      => $d['category'] ? array( array( 'taxonomy' => 'listing_category', 'terms' => $d['category']->term_id ) ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
				) );
				if ( $related->have_posts() ) :
					?>
					<h2 style="margin-top:36px">عروض مشابهة</h2>
					<div class="am-listing-grid">
						<?php
						while ( $related->have_posts() ) :
							$related->the_post();
							get_template_part( 'template-parts/listing-card', null, array( 'id' => get_the_ID() ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				<?php endif; ?>
			</div>

			<aside id="contact">
				<div class="am-side-card">
					<div class="am-seller">
						<span class="am-avatar"><?php echo ( $d['profile_id'] && has_post_thumbnail( $d['profile_id'] ) ) ? get_the_post_thumbnail( $d['profile_id'], 'thumbnail', array( 'alt' => '' ) ) : esc_html( mb_substr( $d['seller'], 0, 1 ) ); ?></span>
						<div>
							<strong><?php echo esc_html( $d['seller'] ); ?></strong>
							<div class="am-muted" style="font-size:14px"><?php echo esc_html( $d['seller_type'] ); ?></div>
							<?php echo $d['verified'] ? arkan_verified_badge() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
					</div>
					<?php if ( $is_owner ) : ?>
						<a class="am-btn am-btn--secondary am-btn--block" href="<?php echo esc_url( arkan_dashboard_url( 'listing-form', array( 'id' => get_the_ID() ) ) ); ?>">تعديل إعلانك</a>
					<?php else : ?>
						<div class="am-contact-stack">
							<?php if ( $wa ) : ?><a class="am-btn am-btn--wa am-btn--lg am-btn--block" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo arkan_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>تواصل عبر واتساب</a><?php endif; ?>
							<?php if ( $tel ) : ?><a class="am-btn am-btn--ghost am-btn--lg am-btn--block" href="<?php echo esc_url( $tel ); ?>"><?php echo arkan_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span dir="ltr"><?php echo esc_html( $d['phone'] ); ?></span></a><?php endif; ?>
							<?php echo arkan_save_button( get_the_ID(), 'am-btn am-btn--ghost am-btn--block' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
					<?php endif; ?>
					<?php if ( $d['profile_id'] && 'publish' === get_post_status( $d['profile_id'] ) ) : ?>
						<p style="margin:12px 0 0"><a class="am-link" href="<?php echo esc_url( get_permalink( $d['profile_id'] ) ); ?>">عرض الملف التجاري وكل الإعلانات ←</a></p>
					<?php endif; ?>
				</div>
				<?php if ( ! $is_owner && 'publish' === $d['status'] ) : ?>
					<div class="am-side-card">
						<h2><?php echo $is_buy ? 'قدّم عرضك للمشتري' : 'أرسل استفسارًا للبائع'; ?></h2>
						<?php echo arkan_inquiry_form( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
					<p class="am-muted" style="font-size:13px">نصيحة أمان: عاين البضاعة قبل الدفع ولا تحوّل أي مبالغ قبل التأكد من الطرف الآخر. أركان ميتال لا تتدخل في الدفع.</p>
					<?php echo arkan_report_form( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
			</aside>
		</div>
	</div>

	<?php if ( ! $is_owner && ( $wa || $tel ) ) : ?>
		<div class="am-sticky-contact">
			<?php if ( $wa ) : ?><a class="am-btn am-btn--wa" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener">واتساب</a><?php endif; ?>
			<?php if ( $tel ) : ?><a class="am-btn am-btn--secondary" href="<?php echo esc_url( $tel ); ?>">اتصال</a><?php else : ?><a class="am-btn am-btn--secondary" href="#contact">استفسار</a><?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
endwhile;
get_footer();
