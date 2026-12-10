<?php
defined( 'ABSPATH' ) || exit;
get_header();
$title = is_search() ? 'نتائج البحث عن: ' . get_search_query() : ( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : 'المقالات' );
arkan_page_hero( $title );
?>
<div class="am-container am-page">
	<?php if ( have_posts() ) : ?>
		<div class="am-news-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				if ( 'marketplace_listing' === get_post_type() ) {
					get_template_part( 'template-parts/listing-card', null, array( 'id' => get_the_ID() ) );
				} else {
					get_template_part( 'template-parts/news-card' );
				}
			endwhile;
			?>
		</div>
		<?php arkan_pagination(); ?>
	<?php else : ?>
		<div class="am-empty">
			<h3>لا توجد نتائج</h3>
			<p>جرّب البحث داخل سوق المعادن مباشرة.</p>
			<a class="am-btn am-btn--primary" href="<?php echo esc_url( arkan_market_url( is_search() ? array( 'q' => get_search_query() ) : array() ) ); ?>">ابحث في السوق</a>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
