<?php
/**
 * ARKAN METAL – first-install setup (must-use plugin).
 *
 * Runs once, right after the standard WordPress installer finishes:
 * removes WordPress sample content, sets Arabic / Cairo / pretty permalinks,
 * activates the Arkan Core plugin and the Arkan Metal theme.
 * Safe to keep: after it has run it only checks one option.
 * Delete this file if you prefer to configure the site manually.
 */

defined( 'ABSPATH' ) || exit;

const ARKAN_AUTO_SETUP_OPTION = 'arkan_auto_setup_done';

/** Fired by wp_install() after the admin user and default content exist. */
add_action( 'wp_install', function () {
	// wp_install only fires on a brand-new site, so every post/page that exists now is
	// WordPress sample content ("Hello world", "Sample page", draft privacy page) – in any
	// language, so match by type, not by (translated) slug. Remove it before Arkan creates
	// its own pages, otherwise the plugin would reuse the draft privacy page.
	$samples = get_posts( array(
		'post_type'   => array( 'post', 'page' ),
		'post_status' => 'any',
		'numberposts' => 20,
		'fields'      => 'ids',
	) );
	foreach ( $samples as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'wp_page_for_privacy_policy', 0 );
	foreach ( get_comments( array( 'number' => 10 ) ) as $c ) {
		wp_delete_comment( $c->comment_ID, true );
	}

	update_option( 'WPLANG', 'ar' );
	update_option( 'timezone_string', 'Africa/Cairo' );
	update_option( 'date_format', 'j F Y' );
	update_option( 'time_format', 'g:i a' );
	update_option( 'start_of_week', 6 ); // Saturday.
	update_option( 'blogdescription', 'سوق المعادن في مكان واحد' );
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );

	arkan_auto_setup_activate();
}, 20 );

/** Fallback: if the files were added to an already-installed site, finish setup on the first admin visit. */
add_action( 'admin_init', function () {
	if ( get_option( ARKAN_AUTO_SETUP_OPTION ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	arkan_auto_setup_activate();
} );

function arkan_auto_setup_activate() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$errors = array();

	if ( wp_get_theme( 'arkan-metal' )->exists() && 'arkan-metal' !== get_stylesheet() ) {
		switch_theme( 'arkan-metal' );
	}
	$plugin = 'arkan-core/arkan-core.php';
	if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) && ! is_plugin_active( $plugin ) ) {
		$r = activate_plugin( $plugin );
		if ( is_wp_error( $r ) ) {
			$errors[] = $r->get_error_message();
		}
	}
	if ( function_exists( 'arkan_page_id' ) && ! get_option( 'wp_page_for_privacy_policy' ) && arkan_page_id( 'privacy' ) ) {
		update_option( 'wp_page_for_privacy_policy', arkan_page_id( 'privacy' ) );
	}
	flush_rewrite_rules();
	update_option( ARKAN_AUTO_SETUP_OPTION, $errors ? 'error: ' . implode( '; ', $errors ) : time(), false );
}
