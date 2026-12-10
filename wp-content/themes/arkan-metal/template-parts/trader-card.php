<?php
defined( 'ABSPATH' ) || exit;
$pid   = get_the_ID();
$gov   = get_the_terms( $pid, 'governorate' );
$cats  = get_the_terms( $pid, 'listing_category' );
$wa    = arkan_whatsapp_url( get_post_meta( $pid, '_am_whatsapp', true ), 'مرحبًا، وصلت إليك عبر دليل تجار أركان ميتال' );
$count = count_user_posts( (int) get_post_meta( $pid, '_am_user_id', true ), 'marketplace_listing', true );
?>
<article class="am-trader">
	<div class="am-trader__head">
		<span class="am-avatar"><?php echo has_post_thumbnail() ? get_the_post_thumbnail( $pid, 'thumbnail', array( 'alt' => '' ) ) : esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
		<div>
			<h3 class="am-trader__name"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
			<div class="am-trader__meta">
				<?php echo esc_html( arkan_label( 'business_types', get_post_meta( $pid, '_am_business_type', true ) ) ); ?>
				<?php echo ( $gov && ! is_wp_error( $gov ) ) ? ' · ' . esc_html( $gov[0]->name ) : ''; ?>
			</div>
			<?php echo arkan_is_verified_profile( $pid ) ? arkan_verified_badge() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</div>
	<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
		<div class="am-chips">
			<?php foreach ( array_slice( $cats, 0, 4 ) as $c ) : ?><span class="am-tag"><?php echo esc_html( $c->name ); ?></span><?php endforeach; ?>
		</div>
	<?php endif; ?>
	<div class="am-trader__meta"><?php echo esc_html( sprintf( '%s إعلان منشور', number_format_i18n( $count ) ) ); ?></div>
	<div class="am-listing__actions">
		<?php if ( $wa ) : ?><a class="am-btn am-btn--wa am-btn--sm" target="_blank" rel="noopener" href="<?php echo esc_url( $wa ); ?>">واتساب</a><?php endif; ?>
		<a class="am-btn am-btn--ghost am-btn--sm" href="<?php the_permalink(); ?>">الملف التجاري</a>
	</div>
</article>
