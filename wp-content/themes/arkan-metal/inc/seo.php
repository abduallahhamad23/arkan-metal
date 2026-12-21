<?php
/**
 * Arabic SEO: titles, meta descriptions, Open Graph, JSON-LD, robots, sitemap tuning.
 * Automatically steps aside if Yoast SEO or Rank Math is active.
 */

defined( 'ABSPATH' ) || exit;

function arkan_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}

function arkan_private_page_keys() {
	return array( 'register', 'login', 'dashboard', 'add' );
}

function arkan_is_private_page() {
	if ( ! function_exists( 'arkan_page_id' ) || ! is_page() ) {
		return false;
	}
	foreach ( arkan_private_page_keys() as $k ) {
		if ( arkan_page_id( $k ) === get_queried_object_id() ) {
			return true;
		}
	}
	return false;
}

add_filter( 'document_title_separator', function () {
	return '|';
} );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_front_page() ) {
		$parts['title']   = 'أركان ميتال – سوق المعادن والخردة في مصر';
		$parts['tagline'] = 'سعر الألومنيوم اليوم – البورصة والسوق المحلي';
	} elseif ( is_post_type_archive( 'marketplace_listing' ) ) {
		$parts['title'] = 'سوق بيع وشراء الخردة والمعادن في مصر';
	} elseif ( is_post_type_archive( 'trader_profile' ) ) {
		$parts['title'] = 'دليل تجار المعادن والخردة في مصر';
	} elseif ( is_post_type_archive( 'market_news' ) ) {
		$parts['title'] = 'أخبار سوق الألومنيوم والمعادن';
	} elseif ( is_page_template( 'page-templates/prices.php' ) ) {
		$parts['title'] = 'سعر الألومنيوم اليوم في مصر وبورصة لندن';
	} elseif ( is_page_template( 'page-templates/aluminum.php' ) ) {
		$parts['title'] = 'سوق الألومنيوم في مصر – خردة وقطاعات وسبائك';
	} elseif ( is_tax( 'listing_category' ) ) {
		$parts['title'] = 'بيع وشراء ' . single_term_title( '', false ) . ' في مصر';
	} elseif ( is_tax( 'governorate' ) ) {
		$parts['title'] = 'عروض المعادن والخردة في ' . single_term_title( '', false );
	}
	return $parts;
} );

function arkan_meta_description() {
	if ( is_front_page() ) {
		return 'أركان ميتال – نحول المعدن إلى قيمة. منصة تجارة الألومنيوم في مصر: سعر الألومنيوم في بورصة لندن وأسعار البيليت والقطاعات والإسكراب والقوالب في السوق المحلي، وعروض بيع وطلبات شراء من تجار ومصانع.';
	}
	if ( is_singular( 'marketplace_listing' ) ) {
		$d = arkan_listing_data();
		return wp_trim_words( sprintf(
			'%s %s – الكمية %s %s في %s. %s',
			'buy' === $d['type'] ? 'طلب شراء:' : 'للبيع:',
			$d['title'],
			arkan_number( $d['quantity'] ),
			arkan_label( 'units', $d['unit'] ),
			$d['governorate'] ? $d['governorate']->name : 'مصر',
			wp_strip_all_tags( get_the_content() )
		), 30, '…' );
	}
	if ( is_singular( 'trader_profile' ) ) {
		return wp_trim_words( get_the_title() . ' – ' . arkan_label( 'business_types', get_post_meta( get_the_ID(), '_am_business_type', true ) ) . ' على أركان ميتال. ' . wp_strip_all_tags( get_the_content() ), 30, '…' );
	}
	if ( is_singular() ) {
		return has_excerpt() ? wp_strip_all_tags( get_the_excerpt() ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', get_queried_object_id() ) ), 30, '…' );
	}
	if ( is_post_type_archive( 'marketplace_listing' ) ) {
		return 'بيع وشراء بيليت وقطاعات وإسكراب وقوالب وكابلات وإكسسوارات الألومنيوم في جميع محافظات مصر. عروض بيع وطلبات شراء من تجار ومصانع موثقين.';
	}
	if ( is_post_type_archive( 'trader_profile' ) ) {
		return 'دليل تجار الخردة وتجار الألومنيوم والمصانع وشركات إعادة التدوير وموردي المعادن في مصر مع بيانات التواصل المباشر.';
	}
	if ( is_post_type_archive( 'market_news' ) ) {
		return 'آخر أخبار سوق الألومنيوم والمعادن في مصر والعالم: البورصات، الخردة، والاستيراد والتصدير.';
	}
	if ( is_tax() ) {
		$t = get_queried_object();
		return $t->description ? $t->description : 'أحدث عروض ' . $t->name . ' على منصة أركان ميتال لتجارة المعادن والخردة في مصر.';
	}
	return get_bloginfo( 'description' );
}

function arkan_og_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		return get_the_post_thumbnail_url( null, 'arkan-wide' );
	}
	return get_template_directory_uri() . '/assets/images/logo-full.png';
}

add_action( 'wp_head', function () {
	if ( ! function_exists( 'arkan_listing_data' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$filtered = ( is_post_type_archive( 'marketplace_listing' ) || is_post_type_archive( 'trader_profile' ) ) && array_intersect( array_keys( $_GET ), array( 'q', 'pmin', 'pmax', 'qmin', 'sort', 'verified', 'condition', 'btype' ) );
	if ( arkan_is_private_page() || is_search() || $filtered ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}
	echo '<meta name="theme-color" content="#20252B">' . "\n";
	if ( arkan_seo_plugin_active() ) {
		return;
	}
	$desc  = arkan_meta_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:locale" content="ar_EG">' . "\n";
	echo '<meta property="og:site_name" content="أركان ميتال | ARKAN METAL">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( array( 'market_news', 'post' ) ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( arkan_og_image() ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

	$graph   = array();
	$graph[] = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#org' ),
		'name'  => 'أركان ميتال – ARKAN METAL',
		'url'   => home_url( '/' ),
		'logo'  => get_template_directory_uri() . '/assets/images/logo-full.png',
		'sameAs' => array_values( array_filter( array( arkan_setting( 'facebook' ), arkan_setting( 'instagram' ), arkan_setting( 'linkedin' ), arkan_setting( 'youtube' ) ) ) ),
	);
	if ( is_front_page() ) {
		$graph[] = array(
			'@type'           => 'WebSite',
			'url'             => home_url( '/' ),
			'name'            => 'أركان ميتال',
			'inLanguage'      => 'ar-EG',
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => arkan_market_url() . '?q={search_term_string}',
				'query-input' => 'required name=search_term_string',
			),
		);
	}
	if ( is_singular( 'marketplace_listing' ) ) {
		$d = arkan_listing_data();
		if ( 'sell' === $d['type'] ) {
			$offer = array(
				'@type'         => 'Offer',
				'availability'  => 'https://schema.org/InStock',
				'priceCurrency' => $d['currency'],
				'url'           => $d['url'],
				'seller'        => array( '@type' => 'Organization', 'name' => $d['seller'] ),
				'areaServed'    => $d['governorate'] ? $d['governorate']->name : 'مصر',
			);
			if ( $d['price'] > 0 ) {
				$offer['price'] = $d['price'];
			}
			if ( $d['expires'] ) {
				$offer['priceValidUntil'] = wp_date( 'Y-m-d', $d['expires'] );
			}
			$graph[] = array(
				'@type'       => 'Product',
				'name'        => $d['title'],
				'description' => wp_strip_all_tags( get_the_content() ),
				'category'    => $d['category'] ? $d['category']->name : '',
				'image'       => $d['gallery'] ? wp_get_attachment_image_url( $d['gallery'][0], 'large' ) : null,
				'offers'      => $offer,
			);
		}
	}
	if ( is_singular( 'market_news' ) ) {
		$graph[] = array(
			'@type'         => 'NewsArticle',
			'headline'      => get_the_title(),
			'datePublished' => get_the_date( 'c' ),
			'dateModified'  => get_the_modified_date( 'c' ),
			'author'        => array( '@type' => 'Organization', 'name' => 'أركان ميتال' ),
			'publisher'     => array( '@id' => home_url( '/#org' ) ),
			'image'         => has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : null,
			'inLanguage'    => 'ar',
		);
	}
	if ( is_singular( 'trader_profile' ) ) {
		$terms   = wp_get_post_terms( get_the_ID(), 'governorate', array( 'fields' => 'names' ) );
		$graph[] = array(
			'@type'   => 'LocalBusiness',
			'name'    => get_the_title(),
			'url'     => get_permalink(),
			'image'   => has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'medium' ) : null,
			'address' => array( '@type' => 'PostalAddress', 'addressRegion' => $terms ? $terms[0] : '', 'addressCountry' => 'EG' ),
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array_values( array_filter( $graph ) ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 2 );

/* Keep private/account pages out of the XML sitemap (core wp-sitemap.xml). */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type && function_exists( 'arkan_page_id' ) ) {
		$args['post__not_in'] = array_filter( array_map( 'arkan_page_id', arkan_private_page_keys() ) );
	}
	return $args;
}, 10, 2 );

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );
