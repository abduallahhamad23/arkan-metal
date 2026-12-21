<?php
/**
 * Template Name: سوق الألومنيوم
 */
defined( 'ABSPATH' ) || exit;
get_header();

$slugs = arkan_aluminum_category_slugs();
$opts  = array();
foreach ( arkan_term_options( 'listing_category' ) as $slug => $name ) {
	if ( in_array( $slug, $slugs, true ) ) {
		$opts[ $slug ] = $name;
	}
}
$paged = max( 1, (int) get_query_var( 'paged' ) );
$args  = array(
	'post_type'      => 'marketplace_listing',
	'post_status'    => 'publish',
	'posts_per_page' => 12,
	'paged'          => $paged,
);
arkan_apply_market_filters( $args, arkan_market_filters(), $slugs );
$q = new WP_Query( $args );

$snaps = array_values( array_filter( array_map( 'arkan_price_snapshot', arkan_get_instruments( array( 'metal' => array_merge( array( 'aluminum' ), array_keys( arkan_local_aluminum_products() ) ) ) ) ) ) );
$subs  = array( 'aluminum-billets', 'aluminum-profiles', 'aluminum-scrap', 'aluminum-ingots-99', 'aluminum-ingots-98', 'aluminum-ingots-97', 'aluminum-cables', 'aluminum-accessories', 'aluminum-white-scrap', 'aluminum-color-scrap', 'aluminum-section-scrap', 'aluminum-window-scrap', 'aluminum-can-scrap', 'aluminum-industrial', 'aluminum-production-waste' );

arkan_page_hero( 'سوق الألومنيوم في مصر', 'نقطة التقاء تجار ومصانع وموردي الألومنيوم: بيليت، قطاعات، إسكراب، قوالب 99 و98 و97، كابلات أرضي وإكسسوارات.', array( 'سوق الألومنيوم' => '' ) );
?>
<section class="am-section" style="padding-block:28px 8px">
	<div class="am-container">
		<div class="am-price-grid">
			<?php
			foreach ( $snaps as $s ) {
				echo arkan_price_card( $s ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</div>
		<div class="am-chips" style="margin-top:20px">
			<?php
			foreach ( $subs as $slug ) :
				$t = get_term_by( 'slug', $slug, 'listing_category' );
				if ( ! $t ) {
					continue;
				}
				?>
				<a class="am-pill<?php echo arkan_market_filters()['cat'] === $slug ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'cat', $slug, get_permalink() ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
			<?php endforeach; ?>
		</div>
		<div class="am-quick" style="margin-top:16px">
			<a class="am-btn am-btn--primary" href="<?php echo esc_url( add_query_arg( 'type', 'sell', arkan_page_url( 'add' ) ) ); ?>">اعرض ألومنيوم للبيع</a>
			<a class="am-btn am-btn--secondary" href="<?php echo esc_url( add_query_arg( 'type', 'buy', arkan_page_url( 'add' ) ) ); ?>">انشر طلب شراء ألومنيوم</a>
			<a class="am-btn am-btn--ghost" href="<?php echo esc_url( add_query_arg( 'cat', 'aluminum-scrap', get_post_type_archive_link( 'trader_profile' ) ) ); ?>">تجار الألومنيوم</a>
		</div>
	</div>
</section>
<div class="am-container">
	<div class="am-market">
		<?php
		get_template_part( 'template-parts/market-filters', null, array( 'action' => get_permalink(), 'cat_options' => $opts ) );
		get_template_part( 'template-parts/market-results', null, array( 'query' => $q, 'action' => get_permalink() ) );
		?>
	</div>
</div>
<?php
get_footer();
