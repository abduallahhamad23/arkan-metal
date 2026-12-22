<?php
/**
 * Arkan Metal theme bootstrap.
 * Presentation only — business logic lives in the Arkan Core plugin.
 */

defined( 'ABSPATH' ) || exit;

define( 'ARKAN_THEME_VERSION', '1.2.1' );
if ( ! defined( 'ARKAN_SLOGAN' ) ) {
	define( 'ARKAN_SLOGAN', 'نحول المعدن إلى قيمة' );
}

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/seo.php';

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'arkan-metal', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 104, 'flex-width' => true ) );
	add_editor_style( 'assets/css/main.css' );
	add_image_size( 'arkan-card', 640, 480, true );
	add_image_size( 'arkan-wide', 1280, 720, true );
	register_nav_menus( array(
		'primary' => 'القائمة الرئيسية',
		'footer'  => 'روابط التذييل',
	) );
} );

/* Elementor: let Elementor Pro/Free locations take over header/footer if configured. */
add_action( 'elementor/theme/register_locations', function ( $manager ) {
	$manager->register_all_core_location();
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'arkan-fonts', 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'arkan-main', get_template_directory_uri() . '/assets/css/main.css', array(), ARKAN_THEME_VERSION );
	wp_enqueue_script( 'arkan-main', get_template_directory_uri() . '/assets/js/main.js', array(), ARKAN_THEME_VERSION, true );
	wp_script_add_data( 'arkan-main', 'strategy', 'defer' );
	if ( is_page_template( 'page-templates/prices.php' ) ) {
		wp_enqueue_script( 'arkan-prices', get_template_directory_uri() . '/assets/js/prices.js', array(), ARKAN_THEME_VERSION, true );
		wp_localize_script( 'arkan-prices', 'ArkanPrices', array(
			'rest' => esc_url_raw( rest_url( 'arkan/v1/' ) ),
		) );
	}
	// Remove block library CSS on pages that do not use blocks.
	if ( is_singular( array( 'marketplace_listing', 'trader_profile' ) ) || is_post_type_archive() || is_front_page() ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'global-styles' );
	}
} );

add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
		$urls[] = 'https://fonts.googleapis.com';
	}
	return $urls;
}, 10, 2 );

/* Fallback menu when none is assigned. */
function arkan_theme_default_menu() {
	if ( ! function_exists( 'arkan_page_url' ) ) {
		return;
	}
	// Short labels so the whole menu fits on one line on a laptop screen.
	$items = array(
		home_url( '/' )                                         => 'الرئيسية',
		arkan_page_url( 'aluminum' )                            => 'سوق الألومنيوم',
		get_post_type_archive_link( 'marketplace_listing' )    => 'العروض',
		arkan_page_url( 'prices' )                              => 'الأسعار',
		get_post_type_archive_link( 'trader_profile' )         => 'دليل التجار',
		get_post_type_archive_link( 'market_news' )            => 'الأخبار',
		arkan_page_url( 'about' )                               => 'من نحن',
		arkan_page_url( 'contact' )                             => 'تواصل معنا',
	);
	$current = home_url( add_query_arg( array() ) );
	echo '<ul>';
	foreach ( $items as $url => $label ) {
		$active = untrailingslashit( strtok( $current, '?' ) ) === untrailingslashit( $url ) || ( '/' !== wp_parse_url( $url, PHP_URL_PATH ) && str_starts_with( strtok( $current, '?' ), (string) $url ) );
		echo '<li' . ( $active ? ' class="current-menu-item"' : '' ) . '><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul>';
}

/* Admin notice if the core plugin is missing. */
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'arkan_listing_data' ) ) {
		echo '<div class="notice notice-error"><p>ثيم أركان ميتال يتطلب تفعيل إضافة <strong>Arkan Core</strong>.</p></div>';
	}
} );

/*
 * The public site is Arabic-only, so it is always right-to-left, whatever
 * language WordPress itself is set to (e.g. the theme installed on an English
 * site, or the Arabic language files missing on the host). Admin screens keep
 * each user's own language and direction.
 */
function arkan_force_rtl() {
	global $wp_locale;
	if ( $wp_locale instanceof WP_Locale ) {
		$wp_locale->text_direction = 'rtl';
	}
}
add_action( 'template_redirect', 'arkan_force_rtl', 0 );
add_action( 'change_locale', function () {
	if ( ! is_admin() && did_action( 'template_redirect' ) ) {
		arkan_force_rtl();
	}
} );
add_filter( 'language_attributes', function ( $output ) {
	if ( is_admin() || ! did_action( 'template_redirect' ) ) { // admin, login and other non-theme screens keep the user's language
		return $output;
	}
	$lang = str_starts_with( strtolower( get_bloginfo( 'language' ) ), 'ar' ) ? get_bloginfo( 'language' ) : 'ar';
	return 'dir="rtl" lang="' . esc_attr( $lang ) . '"';
} );

add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'am-rtl';
	return $classes;
} );

/* Excerpt tuning for Arabic. */
add_filter( 'excerpt_length', function () {
	return 26;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );
