<?php
/**
 * Presentation helpers.
 */

defined( 'ABSPATH' ) || exit;

/* If the core plugin is inactive, show a clear message instead of fatal errors. */
add_filter( 'template_include', function ( $template ) {
	if ( ! function_exists( 'arkan_listing_data' ) && ! is_admin() ) {
		return get_template_directory() . '/plugin-missing.php';
	}
	return $template;
}, 99 );

function arkan_icon( $name ) {
	$icons = array(
		'pin'      => '<path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12zm0-9.5A2.5 2.5 0 1 1 12 7.5a2.5 2.5 0 0 1 0 5z"/>',
		'box'      => '<path d="M21 7.5 12 2 3 7.5v9L12 22l9-5.5v-9zM12 4.3l6.2 3.8L12 11.9 5.8 8.1 12 4.3zM5 9.8l6 3.7v6.1l-6-3.7V9.8zm8 9.8v-6.1l6-3.7v6.1l-6 3.7z"/>',
		'user'     => '<path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/>',
		'phone'    => '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .57 3.6 1 1 0 0 1-.25 1z"/>',
		'mail'     => '<path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/>',
		'whatsapp' => '<path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8.2 8.2 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6a.6.6 0 0 0 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.1 1.1 0 0 0-.8.4 3.4 3.4 0 0 0-1.1 2.5 5.9 5.9 0 0 0 1.2 3.1 13.4 13.4 0 0 0 5.2 4.6c1.9.8 2.7.9 3.6.7a3.1 3.1 0 0 0 2-1.4 2.5 2.5 0 0 0 .2-1.4c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zM12 0a12 12 0 0 0-10.3 18L0 24l6.2-1.6A12 12 0 1 0 12 0z"/>',
		'shield'   => '<path d="M12 2 4 5v6c0 5 3.4 9.7 8 11 4.6-1.3 8-6 8-11V5l-8-3zm-1.2 14.2-3.5-3.5 1.4-1.4 2.1 2.1 4.6-4.6 1.4 1.4-6 6z"/>',
		'chart'    => '<path d="M3 3h2v16h16v2H3V3zm16.3 3.3 1.4 1.4-6.7 6.7-3.5-3.5-3.8 3.8-1.4-1.4 5.2-5.2 3.5 3.5 5.3-5.3z"/>',
		'network'  => '<path d="M12 2a3 3 0 1 1-3 3 3 3 0 0 1 3-3zM5 14a3 3 0 1 1-3 3 3 3 0 0 1 3-3zm14 0a3 3 0 1 1-3 3 3 3 0 0 1 3-3zm-6-5.9v3.5l4.4 2.6-1 1.7L12 13.3l-3.4 2.6-1-1.7L11 11.6V8.1h2z"/>',
		'bolt'     => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/>',
		'chat'     => '<path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 1-2z"/>',
		'growth'   => '<path d="M16 6h6v6l-2.3-2.3-5.7 5.7-4-4-6.3 6.3L2.3 16.3 10 8.6l4 4 4.3-4.3L16 6z"/>',
		'check'    => '<path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm-1.2 14.6-4.2-4.2 1.4-1.4 2.8 2.8 5.6-5.6 1.4 1.4-7 7z"/>',
		'filter'   => '<path d="M3 5h18l-7 8v6l-4 2v-8L3 5z"/>',
		'search'   => '<path d="M10 2a8 8 0 0 1 6.3 12.9l5.4 5.4-1.4 1.4-5.4-5.4A8 8 0 1 1 10 2zm0 2a6 6 0 1 0 0 12 6 6 0 0 0 0-12z"/>',
		'menu'     => '<path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/>',
		'ingot'    => '<path d="M6 8h12l3 8H3l3-8zm2 2-1.5 4h11L16 10H8z"/>',
		'scrap'    => '<path d="M4 18 8 6l4 6 3-4 5 10H4zm4.2-8.3L6.8 16h10l-2.2-4.4L12 15 8.2 9.7z"/>',
		'gear'     => '<path d="M19.4 13a7.5 7.5 0 0 0 0-2l2.1-1.6-2-3.5-2.5 1a7.4 7.4 0 0 0-1.7-1L15 3h-4l-.4 2.7a7.4 7.4 0 0 0-1.7 1l-2.5-1-2 3.5L6.6 11a7.5 7.5 0 0 0 0 2l-2.1 1.6 2 3.5 2.5-1a7.4 7.4 0 0 0 1.7 1L11 21h4l.4-2.7a7.4 7.4 0 0 0 1.7-1l2.5 1 2-3.5zM13 15.5a3.5 3.5 0 1 1 3.5-3.5 3.5 3.5 0 0 1-3.5 3.5z"/>',
		'facebook' => '<path d="M14 8V6c0-.9.6-1 1-1h3V1h-4c-3.4 0-4 2.6-4 4.2V8H7v4h3v11h4V12h3.5l.5-4z"/>',
		'instagram'=> '<path d="M12 7a5 5 0 1 0 5 5 5 5 0 0 0-5-5zm0 8a3 3 0 1 1 3-3 3 3 0 0 1-3 3zm5.3-9.5a1.2 1.2 0 1 0 1.2 1.2 1.2 1.2 0 0 0-1.2-1.2zM21 7a6 6 0 0 0-6-5H9a6 6 0 0 0-6 6v6a6 6 0 0 0 6 6h6a6 6 0 0 0 6-6zm-2 8a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4V9a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4z"/>',
		'linkedin' => '<path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.1a4.2 4.2 0 0 1 3.8-2c4 0 4.8 2.6 4.8 6V21h-4v-5.2c0-1.3 0-2.9-1.8-2.9s-2 1.4-2 2.8V21h-4z"/>',
		'youtube'  => '<path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.7 15.1V8.9l5.8 3.1z"/>',
		'tiktok'   => '<path d="M16.6 5.8A4.3 4.3 0 0 1 15.5 3h-3.1v12.4a2.6 2.6 0 1 1-2.6-2.6 2.7 2.7 0 0 1 .8.1V9.7a5.8 5.8 0 0 0-.8-.1 5.8 5.8 0 1 0 5.8 5.8V9a7.4 7.4 0 0 0 4.3 1.4V7.3a4.3 4.3 0 0 1-3.3-1.5z"/>',
	);
	return '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">' . ( $icons[ $name ] ?? '' ) . '</svg>';
}

function arkan_verified_badge() {
	return '<span class="am-verified" title="تاجر موثّق من أركان ميتال">' . arkan_icon( 'check' ) . 'موثّق</span>';
}

function arkan_change_html( $pct ) {
	if ( null === $pct ) {
		return '<span class="am-change am-change--flat">—</span>';
	}
	if ( abs( $pct ) < 0.005 ) {
		return '<span class="am-change am-change--flat">0.00%</span>';
	}
	$up = $pct > 0;
	return '<span class="am-change am-change--' . ( $up ? 'up' : 'down' ) . '" aria-label="' . esc_attr( ( $up ? 'ارتفاع ' : 'انخفاض ' ) . abs( $pct ) . '%' ) . '">' . ( $up ? '▲' : '▼' ) . ' ' . esc_html( number_format( abs( $pct ), 2 ) ) . '%</span>';
}

function arkan_live_badge( $status, $market = '' ) {
	return '<span class="am-live am-live--' . esc_attr( $status ) . '">' . esc_html( arkan_price_status_label( $status, $market ) ) . '</span>';
}

function arkan_format_price( $value ) {
	$decimals = $value < 1000 ? 2 : 0;
	return number_format( (float) $value, $decimals );
}

/** Large price card. */
function arkan_price_card( $s ) {
	$name = arkan_label( 'metals', $s['metal'], $s['title'] );
	ob_start();
	?>
	<article class="am-price-card<?php echo null === $s['price'] ? ' am-price-card--empty' : ''; ?>">
		<div class="am-price-card__head">
			<div class="am-price-card__title">
				<?php echo arkan_product_img( $s['metal'], 'am-price-card__img', 44 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div>
				<h3 class="am-price-card__name"><?php echo esc_html( $name ); ?></h3>
				<span class="am-price-card__market"><?php echo esc_html( arkan_label( 'markets', $s['market'] ) ); ?></span>
				</div>
			</div>
			<?php echo arkan_live_badge( $s['status'], $s['market'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php if ( null !== $s['price'] ) : ?>
			<div>
				<span class="am-price-card__value num"><?php echo esc_html( arkan_format_price( $s['price'] ) ); ?></span>
				<span class="am-price-card__unit"><?php echo esc_html( arkan_unit_label( $s['currency'], $s['unit'] ) ); ?></span>
			</div>
			<div><?php echo arkan_change_html( $s['change'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span class="am-muted" style="font-size:13px">مقارنة بالتحديث السابق</span></div>
			<div class="am-price-card__meta">
				<span>آخر تحديث: <time datetime="<?php echo esc_attr( $s['updated_at'] ); ?>"><?php echo esc_html( wp_date( 'j F Y – g:i a', $s['updated_ts'] ) ); ?></time></span>
				<span>المصدر:
					<?php if ( $s['source_url'] ) : ?>
						<a href="<?php echo esc_url( $s['source_url'] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $s['source_name'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $s['source_name'] ); ?>
					<?php endif; ?>
					· <?php echo esc_html( arkan_verification_label( $s['verification'], $s['market'] ) ); ?>
				</span>
			</div>
		<?php else : ?>
			<div class="am-price-card__value">لا يوجد سعر موثّق بعد</div>
			<div class="am-price-card__meta"><span>سيظهر السعر فور ربط مصدر بيانات أو اعتماد سعر من فريق السوق. لا نعرض أسعارًا تقديرية بدون مصدر.</span></div>
		<?php endif; ?>
	</article>
	<?php
	return ob_get_clean();
}

function arkan_breadcrumbs( $items ) {
	$out = '<nav class="am-breadcrumbs" aria-label="مسار التنقل"><a href="' . esc_url( home_url( '/' ) ) . '">الرئيسية</a>';
	foreach ( $items as $label => $url ) {
		$out .= '<span aria-hidden="true">‹</span>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' : '<span>' . esc_html( $label ) . '</span>' );
	}
	return $out . '</nav>';
}

function arkan_page_hero( $title, $subtitle = '', $crumbs = array() ) {
	echo '<header class="am-page-hero"><div class="am-container">';
	echo $crumbs ? arkan_breadcrumbs( $crumbs ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<h1>' . esc_html( $title ) . '</h1>';
	if ( $subtitle ) {
		echo '<p>' . esc_html( $subtitle ) . '</p>';
	}
	echo '</div></header>';
}

function arkan_pagination( $query = null ) {
	$args = array( 'mid_size' => 1, 'prev_text' => '›', 'next_text' => '‹' );
	if ( $query ) {
		$args['total']   = $query->max_num_pages;
		$args['current'] = max( 1, get_query_var( 'paged' ) );
	}
	$links = paginate_links( array_merge( $args, array( 'type' => 'plain' ) ) );
	if ( $links ) {
		echo '<nav class="am-pagination" aria-label="الصفحات"><div class="nav-links">' . wp_kses_post( $links ) . '</div></nav>';
	}
}

/** Category presentation (icon + background gradient). */
function arkan_category_style( $slug ) {
	$map = array(
		'aluminum-billets'  => array( 'ingot', 'linear-gradient(135deg,#9AA4AE,#47505A)' ),
		'aluminum-scrap'    => array( 'scrap', 'linear-gradient(135deg,#59636E,#2A3038)' ),
		'aluminum-cables'   => array( 'gear', 'linear-gradient(135deg,#4F5A66,#1E2329)' ),
		'aluminum-accessories' => array( 'box', 'linear-gradient(135deg,#A68A55,#4A3B22)' ),
		'iron-scrap'        => array( 'scrap', 'linear-gradient(135deg,#5A4636,#26201B)' ),
		'raw-aluminum'      => array( 'ingot', 'linear-gradient(135deg,#7D8792,#3A424C)' ),
		'aluminum-profiles' => array( 'box', 'linear-gradient(135deg,#6B7682,#2E353D)' ),
		'aluminum-ingots'   => array( 'ingot', 'linear-gradient(135deg,#8C96A1,#414A54)' ),
		'iron-steel'        => array( 'gear', 'linear-gradient(135deg,#3E4651,#16191D)' ),
		'copper'            => array( 'ingot', 'linear-gradient(135deg,#B8683A,#5B2E16)' ),
		'other-metals'      => array( 'box', 'linear-gradient(135deg,#8A7246,#3A2F1D)' ),
	);
	return $map[ $slug ] ?? array( 'box', 'linear-gradient(135deg,#3A424C,#20252B)' );
}

function arkan_market_url( $args = array() ) {
	$base = get_post_type_archive_link( 'marketplace_listing' );
	return $args ? add_query_arg( $args, $base ) : $base;
}

function arkan_social_links() {
	$out = '';
	foreach ( array( 'facebook', 'instagram', 'linkedin', 'youtube', 'tiktok' ) as $net ) {
		$url = arkan_setting( $net );
		if ( $url ) {
			$out .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( ucfirst( $net ) ) . '">' . arkan_icon( $net ) . '</a>';
		}
	}
	return $out ? '<div class="am-social">' . $out . '</div>' : '';
}

/*
 * Product pictures. Put a file named after the product key in assets/images/products/
 * (webp, png, jpg or svg) and it replaces the drawn icon on the site and is sent to the app.
 * The key list is in assets/images/products/README.md.
 */
add_filter( 'arkan_product_image', function ( $url, $key ) {
	static $found = array();
	if ( $url || ! preg_match( '/^[a-z0-9_-]+$/', $key ) ) {
		return $url;
	}
	if ( ! isset( $found[ $key ] ) ) {
		$found[ $key ] = '';
		foreach ( array( 'webp', 'png', 'jpg', 'jpeg', 'svg' ) as $ext ) {
			$rel = 'assets/images/products/' . $key . '.' . $ext;
			if ( file_exists( get_theme_file_path( $rel ) ) ) {
				$found[ $key ] = add_query_arg( 'v', filemtime( get_theme_file_path( $rel ) ), get_theme_file_uri( $rel ) );
				break;
			}
		}
	}
	return $found[ $key ];
}, 10, 2 );

/** <img> for a product picture, or '' when there is none. */
function arkan_product_img( $key, $class, $size = 40 ) {
	$src = function_exists( 'arkan_product_image' ) ? arkan_product_image( $key ) : '';
	return $src ? '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $src ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">' : '';
}
