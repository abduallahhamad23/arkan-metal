<?php
/**
 * Plugin Name:       Arkan Core – أركان ميتال
 * Description:       منطق الأعمال لمنصة أركان ميتال: سوق المعادن والخردة، دليل التجار، محرك الأسعار، التسجيل ولوحات التحكم والإشراف.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            ARKAN METAL
 * Text Domain:       arkan
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'ARKAN_VERSION', '1.1.0' );
define( 'ARKAN_CONTENT_VERSION', '1.1.0' );
define( 'ARKAN_SLOGAN', 'نحول المعدن إلى قيمة' );
define( 'ARKAN_DB_VERSION', '1.0.0' );
define( 'ARKAN_FILE', __FILE__ );
define( 'ARKAN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARKAN_URL', plugin_dir_url( __FILE__ ) );

$arkan_modules = array(
	'helpers',
	'install',
	'post-types',
	'roles',
	'prices',
	'marketplace',
	'accounts',
	'interactions',
	'shortcodes',
	'rest',
	'app-api',
);
foreach ( $arkan_modules as $arkan_module ) {
	require_once ARKAN_DIR . 'includes/' . $arkan_module . '.php';
}
if ( is_admin() ) {
	require_once ARKAN_DIR . 'includes/admin/metaboxes.php';
	require_once ARKAN_DIR . 'includes/admin/admin.php';
}

register_activation_hook( __FILE__, 'arkan_activate' );
register_deactivation_hook( __FILE__, 'arkan_deactivate' );

add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'arkan', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	if ( get_option( 'arkan_db_version' ) !== ARKAN_DB_VERSION ) {
		arkan_install_tables();
	}
} );

// One-time content updates for sites installed with an older version (after post types exist).
add_action( 'init', function () {
	if ( get_option( 'arkan_instruments_seeded' ) && version_compare( get_option( 'arkan_content_version', '1.0.0' ), ARKAN_CONTENT_VERSION, '<' ) ) {
		arkan_upgrade_content();
	}
}, 99 );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'arkan-core', ARKAN_URL . 'assets/arkan.js', array(), ARKAN_VERSION, true );
	wp_localize_script( 'arkan-core', 'ArkanCore', array(
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'rest'     => esc_url_raw( rest_url( 'arkan/v1/' ) ),
		'nonce'    => wp_create_nonce( 'arkan_ajax' ),
		'loggedIn' => is_user_logged_in(),
		'login'    => arkan_page_url( 'login' ),
		'i18n'     => array(
			'saved'   => __( 'تم الحفظ', 'arkan' ),
			'removed' => __( 'تمت الإزالة', 'arkan' ),
			'error'   => __( 'حدث خطأ، حاول مرة أخرى', 'arkan' ),
			'confirm' => __( 'هل أنت متأكد؟', 'arkan' ),
		),
	) );
} );
