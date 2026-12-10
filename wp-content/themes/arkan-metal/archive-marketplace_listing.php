<?php
/**
 * Marketplace archive (also used by listing_category and governorate taxonomy pages).
 */
defined( 'ABSPATH' ) || exit;
get_header();

global $wp_query;
$term   = is_tax() ? get_queried_object() : null;
$action = $term ? get_term_link( $term ) : arkan_market_url();
$title  = $term ? ( is_tax( 'governorate' ) ? 'عروض المعادن والخردة في ' . $term->name : $term->name ) : 'سوق المعادن والخردة';
$sub    = $term && $term->description ? $term->description : 'عروض بيع وطلبات شراء من تجار ومصانع وموردين في جميع محافظات مصر. تواصل مباشرة واتفق على السعر والكمية.';
$crumbs = $term ? array( 'السوق' => arkan_market_url(), $term->name => '' ) : array( 'السوق' => '' );

arkan_page_hero( $title, $sub, $crumbs );
?>
<div class="am-container">
	<div class="am-market">
		<?php
		get_template_part( 'template-parts/market-filters', null, array(
			'action'   => $action,
			'hide_cat' => is_tax( 'listing_category' ),
		) );
		get_template_part( 'template-parts/market-results', null, array( 'query' => $wp_query, 'action' => $action ) );
		?>
	</div>
</div>
<?php
get_footer();
