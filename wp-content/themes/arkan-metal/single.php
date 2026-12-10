<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	arkan_page_hero( get_the_title(), get_the_date( 'j F Y' ) );
	?>
	<article class="am-container am-page"><div class="am-prose"><?php the_content(); ?></div></article>
	<?php
endwhile;
get_footer();
