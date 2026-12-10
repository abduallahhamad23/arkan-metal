<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$is_app = function_exists( 'arkan_is_private_page' ) && arkan_is_private_page();
	arkan_page_hero( get_the_title(), '', array( get_the_title() => '' ) );
	?>
	<div class="am-container am-page">
		<div class="<?php echo $is_app ? '' : 'am-prose'; ?>" style="<?php echo $is_app ? '' : 'margin-inline:auto'; ?>">
			<?php the_content(); ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
