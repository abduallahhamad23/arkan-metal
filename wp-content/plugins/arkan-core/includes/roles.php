<?php
/**
 * Roles and capabilities.
 *
 * arkan_trader         – registered trader (all six business types). Front-end only.
 * arkan_moderator      – approves traders/listings, reviews reports.
 * arkan_market_editor  – manages prices, sources and market news.
 * administrator        – everything + settings.
 */

defined( 'ABSPATH' ) || exit;

function arkan_cpt_caps( $singular, $plural ) {
	return array(
		"edit_{$plural}", "edit_others_{$plural}", "publish_{$plural}", "read_private_{$plural}",
		"delete_{$plural}", "delete_private_{$plural}", "delete_published_{$plural}", "delete_others_{$plural}",
		"edit_private_{$plural}", "edit_published_{$plural}",
	);
}

function arkan_install_roles() {
	$listing = arkan_cpt_caps( 'arkan_listing', 'arkan_listings' );
	$profile = arkan_cpt_caps( 'arkan_profile', 'arkan_profiles' );
	$price   = arkan_cpt_caps( 'arkan_price', 'arkan_prices' );
	$news    = arkan_cpt_caps( 'arkan_news', 'arkan_newss' );

	remove_role( 'arkan_trader' );
	add_role( 'arkan_trader', 'تاجر – أركان ميتال', array(
		'read'        => true,
		'arkan_trade' => true,
	) );

	$mod_caps = array( 'read' => true, 'upload_files' => true, 'arkan_moderate' => true, 'arkan_manage_taxonomies' => true, 'arkan_access_admin' => true );
	foreach ( array_merge( $listing, $profile ) as $cap ) {
		$mod_caps[ $cap ] = true;
	}
	remove_role( 'arkan_moderator' );
	add_role( 'arkan_moderator', 'مشرف السوق – أركان ميتال', $mod_caps );

	$ed_caps = array( 'read' => true, 'upload_files' => true, 'arkan_manage_prices' => true, 'arkan_manage_taxonomies' => true, 'arkan_access_admin' => true );
	foreach ( array_merge( $price, $news ) as $cap ) {
		$ed_caps[ $cap ] = true;
	}
	remove_role( 'arkan_market_editor' );
	add_role( 'arkan_market_editor', 'محرر الأسعار والأخبار – أركان ميتال', $ed_caps );

	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array_merge( $listing, $profile, $price, $news ) as $cap ) {
			$admin->add_cap( $cap );
		}
		foreach ( array( 'arkan_moderate', 'arkan_manage_prices', 'arkan_manage_taxonomies', 'arkan_manage_settings', 'arkan_access_admin', 'arkan_trade' ) as $cap ) {
			$admin->add_cap( $cap );
		}
	}
	update_option( 'arkan_roles_version', ARKAN_VERSION );
}

add_action( 'init', function () {
	if ( get_option( 'arkan_roles_version' ) !== ARKAN_VERSION ) {
		arkan_install_roles();
	}
} );

/* Traders never see wp-admin or the admin bar. */
add_action( 'admin_init', function () {
	global $pagenow;
	if ( wp_doing_ajax() || ! is_user_logged_in() || in_array( $pagenow, array( 'admin-post.php', 'async-upload.php' ), true ) ) {
		return;
	}
	if ( ! current_user_can( 'arkan_access_admin' ) && ! current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( arkan_dashboard_url() );
		exit;
	}
} );

add_filter( 'show_admin_bar', function ( $show ) {
	if ( is_user_logged_in() && ! current_user_can( 'arkan_access_admin' ) && ! current_user_can( 'edit_posts' ) ) {
		return false;
	}
	return $show;
} );

/* Suspended or rejected accounts cannot log in. */
add_filter( 'authenticate', function ( $user ) {
	if ( $user instanceof WP_User && in_array( get_user_meta( $user->ID, 'am_account_status', true ), array( 'suspended' ), true ) ) {
		return new WP_Error( 'arkan_suspended', 'تم إيقاف هذا الحساب. تواصل مع الدعم.' );
	}
	return $user;
}, 100 );

/* Kill active sessions when an account is suspended. */
add_action( 'arkan_account_suspended', function ( $user_id ) {
	WP_Session_Tokens::get_instance( $user_id )->destroy_all();
} );
