<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$topics = get_the_terms( get_the_ID(), 'news_topic' );
	$crumbs = array( 'أخبار السوق' => get_post_type_archive_link( 'market_news' ) );
	if ( $topics && ! is_wp_error( $topics ) ) {
		$crumbs[ $topics[0]->name ] = get_term_link( $topics[0] );
	}
	?>
	<header class="am-page-hero">
		<div class="am-container">
			<?php echo arkan_breadcrumbs( $crumbs ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h1><?php the_title(); ?></h1>
			<p><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time><?php echo get_the_modified_date( 'U' ) - get_the_date( 'U' ) > HOUR_IN_SECONDS ? ' · آخر تحديث ' . esc_html( get_the_modified_date( 'j F Y' ) ) : ''; ?></p>
		</div>
	</header>
	<article class="am-container am-page">
		<?php if ( has_post_thumbnail() ) : ?>
			<figure style="margin:0 0 24px;max-width:960px"><?php the_post_thumbnail( 'arkan-wide', array( 'style' => 'border-radius:16px' ) ); ?></figure>
		<?php endif; ?>
		<div class="am-prose"><?php the_content(); ?></div>
		<div class="am-cta" style="margin-top:40px">
			<div><h2>تابع أسعار المعادن اليوم</h2><p>مؤشرات محلية وعالمية بمصدرها ووقت تحديثها.</p></div>
			<div class="am-cta__btns"><a class="am-btn am-btn--primary" href="<?php echo esc_url( arkan_page_url( 'prices' ) ); ?>">لوحة الأسعار</a><a class="am-btn am-btn--outline-light" href="<?php echo esc_url( arkan_market_url() ); ?>">تصفح السوق</a></div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
