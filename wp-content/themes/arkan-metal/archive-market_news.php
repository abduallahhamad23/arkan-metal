<?php
defined( 'ABSPATH' ) || exit;
get_header();
$term = is_tax( 'news_topic' ) ? get_queried_object() : null;
arkan_page_hero(
	$term ? $term->name : 'أخبار السوق',
	'أخبار وتحليلات أسواق المعادن العالمية والمصرية: الذهب، الحديد والصلب، الألومنيوم، الخردة، والاستيراد والتصدير.',
	$term ? array( 'أخبار السوق' => get_post_type_archive_link( 'market_news' ), $term->name => '' ) : array( 'أخبار السوق' => '' )
);
$topics = get_terms( array( 'taxonomy' => 'news_topic', 'hide_empty' => false ) );
?>
<div class="am-container" style="padding-block:28px 56px">
	<?php if ( $topics && ! is_wp_error( $topics ) ) : ?>
		<nav class="am-pills" aria-label="أقسام الأخبار">
			<a class="am-pill<?php echo $term ? '' : ' is-active'; ?>" href="<?php echo esc_url( get_post_type_archive_link( 'market_news' ) ); ?>">الكل</a>
			<?php foreach ( $topics as $t ) : ?>
				<a class="am-pill<?php echo ( $term && $term->term_id === $t->term_id ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
	<?php if ( have_posts() ) : ?>
		<div class="am-news-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/news-card' );
			endwhile;
			?>
		</div>
		<?php arkan_pagination(); ?>
	<?php else : ?>
		<div class="am-empty"><p>لا توجد أخبار منشورة في هذا القسم بعد.</p></div>
	<?php endif; ?>
</div>
<?php
get_footer();
