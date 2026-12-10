<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$pid     = get_the_ID();
	$uid     = (int) get_post_meta( $pid, '_am_user_id', true );
	$gov     = get_the_terms( $pid, 'governorate' );
	$cats    = get_the_terms( $pid, 'listing_category' );
	$phone   = get_post_meta( $pid, '_am_phone', true );
	$wa      = arkan_whatsapp_url( get_post_meta( $pid, '_am_whatsapp', true ), 'مرحبًا، وصلت إليك عبر أركان ميتال' );
	$email   = get_post_meta( $pid, '_am_email', true );
	$user    = get_userdata( $uid );
	$listings = new WP_Query( array(
		'post_type'      => 'marketplace_listing',
		'post_status'    => 'publish',
		'author'         => $uid ? $uid : -1,
		'posts_per_page' => 12,
	) );
	?>
	<header class="am-page-hero">
		<div class="am-container">
			<?php echo arkan_breadcrumbs( array( 'دليل التجار' => get_post_type_archive_link( 'trader_profile' ), get_the_title() => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="am-profile-head">
				<span class="am-avatar"><?php echo has_post_thumbnail() ? get_the_post_thumbnail( $pid, 'thumbnail', array( 'alt' => '' ) ) : esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
				<div>
					<h1 style="margin:0"><?php the_title(); ?></h1>
					<p><?php echo esc_html( arkan_label( 'business_types', get_post_meta( $pid, '_am_business_type', true ) ) ); ?><?php echo ( $gov && ! is_wp_error( $gov ) ) ? ' · ' . esc_html( $gov[0]->name ) : ''; ?><?php echo $user ? ' · عضو منذ ' . esc_html( wp_date( 'F Y', strtotime( $user->user_registered ) ) ) : ''; ?></p>
					<?php echo arkan_is_verified_profile( $pid ) ? '<span class="am-verified" style="color:#8EC1FF">' . arkan_icon( 'check' ) . ' تاجر موثّق من أركان ميتال</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</div>
		</div>
	</header>
	<div class="am-container">
		<?php echo arkan_flash(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="am-single">
			<div>
				<?php if ( get_the_content() ) : ?>
					<h2>نبذة عن النشاط</h2>
					<div class="am-prose"><?php the_content(); ?></div>
				<?php endif; ?>
				<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
					<h2>المنتجات والفئات</h2>
					<div class="am-chips" style="margin-bottom:24px"><?php foreach ( $cats as $c ) : ?><a class="am-tag" href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?></div>
				<?php endif; ?>
				<h2>الإعلانات المنشورة (<?php echo esc_html( number_format_i18n( $listings->found_posts ) ); ?>)</h2>
				<?php if ( $listings->have_posts() ) : ?>
					<div class="am-listing-grid">
						<?php
						while ( $listings->have_posts() ) :
							$listings->the_post();
							get_template_part( 'template-parts/listing-card', null, array( 'id' => get_the_ID() ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				<?php else : ?>
					<div class="am-empty"><p>لا توجد إعلانات نشطة حاليًا.</p></div>
				<?php endif; ?>
			</div>
			<aside id="contact">
				<div class="am-side-card">
					<h2>بيانات التواصل</h2>
					<div class="am-contact-stack">
						<?php if ( $wa ) : ?><a class="am-btn am-btn--wa am-btn--lg am-btn--block" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo arkan_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>واتساب</a><?php endif; ?>
						<?php if ( $phone ) : ?><a class="am-btn am-btn--ghost am-btn--block" href="<?php echo esc_url( arkan_tel_url( $phone ) ); ?>"><?php echo arkan_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span dir="ltr"><?php echo esc_html( $phone ); ?></span></a><?php endif; ?>
						<?php if ( $email ) : ?><a class="am-btn am-btn--ghost am-btn--block" href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo arkan_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>البريد الإلكتروني</a><?php endif; ?>
						<?php if ( $uid !== get_current_user_id() ) : ?><?php echo arkan_fav_button( $pid, 'am-btn--block' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
					</div>
				</div>
				<?php if ( $uid !== get_current_user_id() ) : ?>
					<div class="am-side-card"><h2>أرسل طلبًا لهذا التاجر</h2><?php echo arkan_inquiry_form( 0, $pid ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php echo arkan_report_form( $pid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
			</aside>
		</div>
	</div>
	<?php
endwhile;
get_footer();
