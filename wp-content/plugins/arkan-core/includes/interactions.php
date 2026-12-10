<?php
/**
 * Inquiries, reports, contact form, saved listings and favourite traders.
 */

defined( 'ABSPATH' ) || exit;

function arkan_report_reasons() {
	return array(
		'fake'       => 'عرض وهمي أو غير حقيقي',
		'fraud'      => 'محاولة احتيال',
		'wrong_info' => 'معلومات أو سعر مضلل',
		'duplicate'  => 'عرض مكرر',
		'prohibited' => 'منتج مخالف أو مسروق',
		'other'      => 'سبب آخر',
	);
}

/* -------------------------------------------------------------------------
 * Inquiry to a seller / trader
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_arkan_send_inquiry', 'arkan_handle_inquiry' );
add_action( 'admin_post_nopriv_arkan_send_inquiry', 'arkan_handle_inquiry' );

function arkan_handle_inquiry() {
	$back = arkan_back_url();
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_send_inquiry' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( arkan_is_spam() ) {
		arkan_redirect( $back, 'spam', 'error' );
	}
	if ( ! arkan_rate_limit( 'inquiry', 10, HOUR_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}
	$p          = wp_unslash( $_POST );
	$listing_id = absint( $p['listing_id'] ?? 0 );
	$profile_id = absint( $p['profile_id'] ?? 0 );
	$recipient  = 0;
	$subject    = '';
	if ( $listing_id && 'marketplace_listing' === get_post_type( $listing_id ) && 'publish' === get_post_status( $listing_id ) ) {
		$recipient  = (int) get_post_field( 'post_author', $listing_id );
		$subject    = get_the_title( $listing_id );
		$profile_id = arkan_user_profile_id( $recipient );
	} elseif ( $profile_id && 'trader_profile' === get_post_type( $profile_id ) && 'publish' === get_post_status( $profile_id ) ) {
		$recipient = (int) get_post_meta( $profile_id, '_am_user_id', true );
		$subject   = get_the_title( $profile_id );
	}
	$user    = wp_get_current_user();
	$name    = sanitize_text_field( $p['name'] ?? ( $user->exists() ? $user->display_name : '' ) );
	$phone   = sanitize_text_field( $p['phone'] ?? get_user_meta( $user->ID, 'am_mobile', true ) );
	$email   = sanitize_email( $p['email'] ?? ( $user->exists() ? $user->user_email : '' ) );
	$intent  = in_array( $p['intent'] ?? '', array( 'buy', 'sell', 'question' ), true ) ? $p['intent'] : 'question';
	$qty     = sanitize_text_field( $p['quantity'] ?? '' );
	$message = sanitize_textarea_field( $p['message'] ?? '' );

	if ( ! $recipient || ! $name || ! arkan_is_valid_phone( $phone ) || mb_strlen( $message ) < 5 ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}
	if ( $recipient === $user->ID ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}

	global $wpdb;
	$wpdb->insert( $wpdb->prefix . 'arkan_inquiries', array(
		'type'         => $listing_id ? 'listing' : 'profile',
		'listing_id'   => $listing_id,
		'profile_id'   => $profile_id,
		'sender_id'    => $user->ID,
		'recipient_id' => $recipient,
		'name'         => $name,
		'phone'        => $phone,
		'email'        => $email,
		'subject'      => $subject,
		'intent'       => $intent,
		'quantity'     => $qty,
		'message'      => $message,
		'ip'           => arkan_client_ip(),
		'created_at'   => current_time( 'mysql', true ),
	) );

	$intents = array( 'buy' => 'طلب شراء', 'sell' => 'عرض بيع', 'question' => 'استفسار' );
	arkan_notify( $recipient, sprintf( 'استفسار جديد (%s) بخصوص "%s" من %s – %s', $intents[ $intent ], $subject, $name, $phone ), arkan_dashboard_url( 'inquiries' ) );
	arkan_redirect( $back, 'inquiry_sent' );
}

/* -------------------------------------------------------------------------
 * Report suspicious listing / trader
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_arkan_report', 'arkan_handle_report' );
add_action( 'admin_post_nopriv_arkan_report', 'arkan_handle_report' );

function arkan_handle_report() {
	$back = arkan_back_url();
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_report' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( arkan_is_spam() ) {
		arkan_redirect( $back, 'spam', 'error' );
	}
	if ( ! arkan_rate_limit( 'report', 5, HOUR_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}
	$p      = wp_unslash( $_POST );
	$id     = absint( $p['object_id'] ?? 0 );
	$type   = get_post_type( $id );
	$reason = sanitize_key( $p['reason'] ?? '' );
	if ( ! in_array( $type, array( 'marketplace_listing', 'trader_profile' ), true ) || ! array_key_exists( $reason, arkan_report_reasons() ) ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}
	global $wpdb;
	$wpdb->insert( $wpdb->prefix . 'arkan_reports', array(
		'object_type' => 'marketplace_listing' === $type ? 'listing' : 'profile',
		'object_id'   => $id,
		'reporter_id' => get_current_user_id(),
		'reason'      => $reason,
		'details'     => sanitize_textarea_field( $p['details'] ?? '' ),
		'status'      => 'open',
		'ip'          => arkan_client_ip(),
		'created_at'  => current_time( 'mysql', true ),
	) );
	wp_mail( get_option( 'admin_email' ), 'أركان ميتال: بلاغ جديد', get_the_title( $id ) . ' – ' . arkan_report_reasons()[ $reason ] . "\n" . admin_url( 'admin.php?page=arkan-reports' ) );
	arkan_redirect( $back, 'report_sent' );
}

/* -------------------------------------------------------------------------
 * Contact / business inquiries form
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_arkan_contact', 'arkan_handle_contact' );
add_action( 'admin_post_nopriv_arkan_contact', 'arkan_handle_contact' );

function arkan_handle_contact() {
	$back = arkan_back_url( arkan_page_url( 'contact' ) );
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_contact' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( arkan_is_spam() ) {
		arkan_redirect( $back, 'spam', 'error' );
	}
	if ( ! arkan_rate_limit( 'contact', 5, HOUR_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}
	$p       = wp_unslash( $_POST );
	$name    = sanitize_text_field( $p['name'] ?? '' );
	$phone   = sanitize_text_field( $p['phone'] ?? '' );
	$email   = sanitize_email( $p['email'] ?? '' );
	$topic   = sanitize_text_field( $p['topic'] ?? '' );
	$message = sanitize_textarea_field( $p['message'] ?? '' );
	if ( ! $name || ( ! is_email( $email ) && ! arkan_is_valid_phone( $phone ) ) || mb_strlen( $message ) < 5 ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}
	global $wpdb;
	$wpdb->insert( $wpdb->prefix . 'arkan_inquiries', array(
		'type'       => 'contact',
		'sender_id'  => get_current_user_id(),
		'name'       => $name,
		'phone'      => $phone,
		'email'      => $email,
		'subject'    => $topic,
		'message'    => $message,
		'ip'         => arkan_client_ip(),
		'created_at' => current_time( 'mysql', true ),
	) );
	$to      = arkan_setting( 'email' ) ? arkan_setting( 'email' ) : get_option( 'admin_email' );
	$headers = is_email( $email ) ? array( 'Reply-To: ' . $name . ' <' . $email . '>' ) : array();
	wp_mail( $to, 'أركان ميتال – رسالة تواصل: ' . $topic, "الاسم: $name\nالهاتف: $phone\nالبريد: $email\n\n$message", $headers );
	arkan_redirect( $back, 'contact_sent' );
}

/* -------------------------------------------------------------------------
 * Saved listings & favourite traders (AJAX, logged-in only)
 * ---------------------------------------------------------------------- */

function arkan_user_list( $key, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return array_values( array_filter( array_map( 'intval', (array) get_user_meta( $user_id, $key, true ) ) ) );
}

function arkan_is_saved( $listing_id ) {
	return is_user_logged_in() && in_array( (int) $listing_id, arkan_user_list( 'am_saved_listings' ), true );
}

function arkan_is_fav_trader( $profile_id ) {
	return is_user_logged_in() && in_array( (int) $profile_id, arkan_user_list( 'am_fav_traders' ), true );
}

function arkan_ajax_toggle( $meta_key, $post_type ) {
	check_ajax_referer( 'arkan_ajax', 'nonce' );
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'login' => arkan_page_url( 'login' ) ), 401 );
	}
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( get_post_type( $id ) !== $post_type ) {
		wp_send_json_error( null, 400 );
	}
	$list = arkan_user_list( $meta_key );
	if ( in_array( $id, $list, true ) ) {
		$list  = array_values( array_diff( $list, array( $id ) ) );
		$state = false;
	} else {
		$list[] = $id;
		$list   = array_slice( array_unique( $list ), -500 );
		$state  = true;
	}
	update_user_meta( get_current_user_id(), $meta_key, $list );
	wp_send_json_success( array( 'active' => $state ) );
}

add_action( 'wp_ajax_arkan_toggle_save', function () {
	arkan_ajax_toggle( 'am_saved_listings', 'marketplace_listing' );
} );
add_action( 'wp_ajax_arkan_toggle_fav', function () {
	arkan_ajax_toggle( 'am_fav_traders', 'trader_profile' );
} );
add_action( 'wp_ajax_nopriv_arkan_toggle_save', function () {
	wp_send_json_error( array( 'login' => arkan_page_url( 'login' ) ), 401 );
} );
add_action( 'wp_ajax_nopriv_arkan_toggle_fav', function () {
	wp_send_json_error( array( 'login' => arkan_page_url( 'login' ) ), 401 );
} );

/* Mark an inquiry read (recipient only). */
add_action( 'wp_ajax_arkan_inquiry_read', function () {
	check_ajax_referer( 'arkan_ajax', 'nonce' );
	global $wpdb;
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$wpdb->update( $wpdb->prefix . 'arkan_inquiries', array( 'is_read' => 1 ), array( 'id' => $id, 'recipient_id' => get_current_user_id() ) );
	wp_send_json_success();
} );
