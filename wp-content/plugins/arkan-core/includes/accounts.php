<?php
/**
 * Registration, login, profile management and trader moderation.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Registration
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_nopriv_arkan_register', 'arkan_handle_register' );
add_action( 'admin_post_arkan_register', function () {
	arkan_redirect( arkan_dashboard_url() );
} );

function arkan_handle_register() {
	$back = arkan_back_url( arkan_page_url( 'register' ) );
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_register' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( arkan_is_spam() ) {
		arkan_redirect( $back, 'spam', 'error' );
	}
	if ( ! arkan_rate_limit( 'register', 5, HOUR_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}
	$p        = wp_unslash( $_POST );
	$name     = sanitize_text_field( $p['full_name'] ?? '' );
	$business = sanitize_text_field( $p['business_name'] ?? '' );
	$mobile   = sanitize_text_field( $p['mobile'] ?? '' );
	$whatsapp = sanitize_text_field( $p['whatsapp'] ?? '' );
	$email    = sanitize_email( $p['email'] ?? '' );
	$pass     = (string) ( $p['password'] ?? '' );
	$gov      = sanitize_title( $p['governorate'] ?? '' );
	$btype    = sanitize_key( $p['business_type'] ?? '' );
	$cats     = array_map( 'sanitize_title', (array) ( $p['categories'] ?? array() ) );
	$cr       = sanitize_text_field( $p['cr_number'] ?? '' );

	if ( ! $name || ! $business || ! is_email( $email ) || ! array_key_exists( $btype, arkan_business_types() ) || ! get_term_by( 'slug', $gov, 'governorate' ) || empty( $p['terms'] ) ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}
	if ( ! arkan_is_valid_phone( $mobile ) || ( $whatsapp && ! arkan_is_valid_phone( $whatsapp ) ) ) {
		arkan_redirect( $back, 'phone_invalid', 'error' );
	}
	if ( strlen( $pass ) < 8 ) {
		arkan_redirect( $back, 'password_weak', 'error' );
	}
	if ( email_exists( $email ) ) {
		arkan_redirect( $back, 'email_exists', 'error' );
	}

	$base  = sanitize_user( strtok( $email, '@' ), true );
	$base  = $base ? $base : 'trader';
	$login = $base;
	$i     = 1;
	while ( username_exists( $login ) ) {
		$login = $base . ( ++$i );
	}

	$user_id = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => $pass,
		'display_name' => $name,
		'first_name'   => $name,
		'role'         => 'arkan_trader',
	) );
	if ( is_wp_error( $user_id ) ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}

	$auto   = (bool) arkan_setting( 'auto_approve_traders' );
	$status = $auto ? 'approved' : 'pending';
	update_user_meta( $user_id, 'am_account_status', $status );
	update_user_meta( $user_id, 'am_mobile', $mobile );

	$profile_id = wp_insert_post( array(
		'post_type'   => 'trader_profile',
		'post_status' => $auto ? 'publish' : 'pending',
		'post_title'  => $business,
		'post_author' => $user_id,
	) );
	if ( $profile_id && ! is_wp_error( $profile_id ) ) {
		update_user_meta( $user_id, 'am_profile_id', $profile_id );
		update_post_meta( $profile_id, '_am_user_id', $user_id );
		update_post_meta( $profile_id, '_am_business_type', $btype );
		update_post_meta( $profile_id, '_am_phone', $mobile );
		update_post_meta( $profile_id, '_am_whatsapp', $whatsapp ? $whatsapp : $mobile );
		update_post_meta( $profile_id, '_am_email', $email );
		update_post_meta( $profile_id, '_am_contact_name', $name );
		update_post_meta( $profile_id, '_am_cr_number', $cr );
		update_post_meta( $profile_id, '_am_verified', 0 );
		wp_set_object_terms( $profile_id, $gov, 'governorate' );
		$valid_cats = array_filter( $cats, function ( $c ) {
			return (bool) get_term_by( 'slug', $c, 'listing_category' );
		} );
		wp_set_object_terms( $profile_id, $valid_cats, 'listing_category' );
	}

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );
	arkan_audit( 'register', 'user', $user_id, $btype );

	if ( ! $auto ) {
		wp_mail( get_option( 'admin_email' ), 'أركان ميتال: تسجيل تاجر جديد', $business . ' – ' . $name . "\n" . admin_url( 'admin.php?page=arkan-moderation&tab=traders' ) );
	}
	arkan_notify( $user_id, $auto ? 'مرحبًا بك في أركان ميتال! حسابك مفعّل ويمكنك نشر عروضك الآن.' : 'مرحبًا بك في أركان ميتال! حسابك قيد المراجعة وسيتم إشعارك فور اعتماده.', arkan_dashboard_url() );
	arkan_redirect( arkan_dashboard_url(), $auto ? 'registered_active' : 'registered' );
}

/* -------------------------------------------------------------------------
 * Login
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_nopriv_arkan_login', 'arkan_handle_login' );
add_action( 'admin_post_arkan_login', function () {
	arkan_redirect( arkan_dashboard_url() );
} );

function arkan_handle_login() {
	$back = arkan_back_url( arkan_page_url( 'login' ) );
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_login' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( ! arkan_rate_limit( 'login', 10, 15 * MINUTE_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}
	$p     = wp_unslash( $_POST );
	$login = sanitize_text_field( $p['login'] ?? '' );
	if ( is_email( $login ) ) {
		$u = get_user_by( 'email', $login );
		if ( $u ) {
			$login = $u->user_login;
		}
	}
	$user = wp_signon( array(
		'user_login'    => $login,
		'user_password' => (string) ( $p['password'] ?? '' ),
		'remember'      => ! empty( $p['remember'] ),
	), is_ssl() );
	if ( is_wp_error( $user ) ) {
		arkan_redirect( $back, 'arkan_suspended' === $user->get_error_code() ? 'suspended' : 'login_failed', 'error' );
	}
	$to = isset( $p['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( $p['redirect_to'] ), '' ) : '';
	if ( ! $to ) {
		$to = user_can( $user, 'arkan_access_admin' ) ? admin_url() : arkan_dashboard_url();
	}
	wp_safe_redirect( $to );
	exit;
}

/* Send core login/registration links to the branded pages. */
add_filter( 'register_url', function () {
	return arkan_page_url( 'register' );
} );

/* -------------------------------------------------------------------------
 * Profile
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_arkan_save_profile', function () {
	$back = arkan_dashboard_url( 'profile' );
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_save_profile' ) || ! current_user_can( 'arkan_trade' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	$user_id    = get_current_user_id();
	$profile_id = arkan_user_profile_id( $user_id );
	if ( ! $profile_id ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	$p        = wp_unslash( $_POST );
	$name     = sanitize_text_field( $p['full_name'] ?? '' );
	$business = sanitize_text_field( $p['business_name'] ?? '' );
	$mobile   = sanitize_text_field( $p['mobile'] ?? '' );
	$whatsapp = sanitize_text_field( $p['whatsapp'] ?? '' );
	$pub_mail = sanitize_email( $p['public_email'] ?? '' );
	$gov      = sanitize_title( $p['governorate'] ?? '' );
	$btype    = sanitize_key( $p['business_type'] ?? '' );
	$about    = sanitize_textarea_field( $p['about'] ?? '' );
	$cats     = array_map( 'sanitize_title', (array) ( $p['categories'] ?? array() ) );

	if ( ! $name || ! $business || ! array_key_exists( $btype, arkan_business_type_choices( get_post_meta( $profile_id, '_am_business_type', true ) ) ) ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}
	if ( ! arkan_is_valid_phone( $mobile ) || ( $whatsapp && ! arkan_is_valid_phone( $whatsapp ) ) ) {
		arkan_redirect( $back, 'phone_invalid', 'error' );
	}

	wp_update_user( array( 'ID' => $user_id, 'display_name' => $name, 'first_name' => $name ) );
	update_user_meta( $user_id, 'am_mobile', $mobile );
	wp_update_post( array( 'ID' => $profile_id, 'post_title' => $business, 'post_content' => $about ) );
	update_post_meta( $profile_id, '_am_business_type', $btype );
	update_post_meta( $profile_id, '_am_phone', $mobile );
	update_post_meta( $profile_id, '_am_whatsapp', $whatsapp ? $whatsapp : $mobile );
	update_post_meta( $profile_id, '_am_email', $pub_mail );
	update_post_meta( $profile_id, '_am_contact_name', $name );
	if ( get_term_by( 'slug', $gov, 'governorate' ) ) {
		wp_set_object_terms( $profile_id, $gov, 'governorate' );
	}
	$valid_cats = array_filter( $cats, function ( $c ) {
		return (bool) get_term_by( 'slug', $c, 'listing_category' );
	} );
	wp_set_object_terms( $profile_id, $valid_cats, 'listing_category' );

	$logo = arkan_handle_image_uploads( 'logo', $profile_id, 1 );
	if ( is_wp_error( $logo ) ) {
		arkan_redirect( $back, 'upload_error', 'error' );
	}
	if ( $logo ) {
		$old = get_post_thumbnail_id( $profile_id );
		set_post_thumbnail( $profile_id, $logo[0] );
		if ( $old ) {
			wp_delete_attachment( $old, true );
		}
	}

	if ( ! empty( $p['new_password'] ) ) {
		if ( strlen( $p['new_password'] ) < 8 ) {
			arkan_redirect( $back, 'password_weak', 'error' );
		}
		wp_set_password( $p['new_password'], $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
	}
	arkan_redirect( $back, 'profile_saved' );
} );

add_action( 'admin_post_arkan_request_verification', function () {
	$back = arkan_dashboard_url( 'verification' );
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_request_verification' ) || ! current_user_can( 'arkan_trade' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( ! arkan_rate_limit( 'verify_request', 3, DAY_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}
	$profile_id = arkan_user_profile_id();
	$cr         = sanitize_text_field( wp_unslash( $_POST['cr_number'] ?? '' ) );
	$tax        = sanitize_text_field( wp_unslash( $_POST['tax_card'] ?? '' ) );
	if ( ! $profile_id || ! $cr ) {
		arkan_redirect( $back, 'invalid', 'error' );
	}
	// Documents are reviewed offline by the team (never uploaded to the public uploads folder).
	update_post_meta( $profile_id, '_am_cr_number', $cr );
	update_post_meta( $profile_id, '_am_tax_card', $tax );
	update_post_meta( $profile_id, '_am_verification_requested', time() );
	arkan_audit( 'verification_requested', 'profile', $profile_id );
	wp_mail( get_option( 'admin_email' ), 'أركان ميتال: طلب توثيق جديد', get_the_title( $profile_id ) . "\n" . admin_url( 'admin.php?page=arkan-moderation&tab=traders' ) );
	arkan_redirect( $back, 'verify_requested' );
} );

/* Users only ever see their own media. */
add_filter( 'ajax_query_attachments_args', function ( $q ) {
	if ( ! current_user_can( 'arkan_moderate' ) ) {
		$q['author'] = get_current_user_id();
	}
	return $q;
} );

/* -------------------------------------------------------------------------
 * Moderation API
 * ---------------------------------------------------------------------- */

/**
 * @param string $decision approve|reject|suspend|unsuspend|verify|unverify
 */
function arkan_moderate_trader( $user_id, $decision, $reason = '' ) {
	if ( ! current_user_can( 'arkan_moderate' ) ) {
		return false;
	}
	$user = get_userdata( $user_id );
	if ( ! $user || user_can( $user, 'arkan_moderate' ) ) {
		return false;
	}
	$profile_id = arkan_user_profile_id( $user_id );
	switch ( $decision ) {
		case 'approve':
		case 'unsuspend':
			update_user_meta( $user_id, 'am_account_status', 'approved' );
			if ( $profile_id ) {
				wp_update_post( array( 'ID' => $profile_id, 'post_status' => 'publish' ) );
			}
			// Restore only the listings that were paused by the suspension (not ones the trader paused).
			$ids = get_posts( array( 'post_type' => 'marketplace_listing', 'post_status' => 'am_paused', 'author' => $user_id, 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_am_paused_by_suspension', 'meta_value' => '1' ) );
			foreach ( $ids as $lid ) {
				delete_post_meta( $lid, '_am_paused_by_suspension' );
				if ( (int) get_post_meta( $lid, '_am_expires', true ) > time() ) {
					wp_update_post( array( 'ID' => $lid, 'post_status' => 'publish' ) );
				}
			}
			arkan_notify( $user_id, 'تم اعتماد حسابك في أركان ميتال. يمكنك الآن نشر عروض البيع وطلبات الشراء.', arkan_page_url( 'add' ) );
			break;
		case 'reject':
			update_user_meta( $user_id, 'am_account_status', 'rejected' );
			if ( $profile_id ) {
				wp_update_post( array( 'ID' => $profile_id, 'post_status' => 'am_rejected' ) );
			}
			arkan_notify( $user_id, 'لم يتم اعتماد حسابك في أركان ميتال.' . ( $reason ? ' السبب: ' . $reason : '' ), arkan_page_url( 'contact' ) );
			break;
		case 'suspend':
			update_user_meta( $user_id, 'am_account_status', 'suspended' );
			if ( $profile_id ) {
				wp_update_post( array( 'ID' => $profile_id, 'post_status' => 'am_suspended' ) );
			}
			$ids = get_posts( array( 'post_type' => 'marketplace_listing', 'post_status' => 'publish', 'author' => $user_id, 'posts_per_page' => -1, 'fields' => 'ids' ) );
			foreach ( $ids as $lid ) {
				update_post_meta( $lid, '_am_paused_by_suspension', '1' );
				wp_update_post( array( 'ID' => $lid, 'post_status' => 'am_paused' ) );
			}
			do_action( 'arkan_account_suspended', $user_id );
			break;
		case 'verify':
		case 'unverify':
			if ( ! $profile_id ) {
				return false;
			}
			update_post_meta( $profile_id, '_am_verified', 'verify' === $decision ? 1 : 0 );
			update_post_meta( $profile_id, '_am_verified_at', 'verify' === $decision ? time() : 0 );
			delete_post_meta( $profile_id, '_am_verification_requested' );
			arkan_sync_seller_verified( $profile_id );
			if ( 'verify' === $decision ) {
				arkan_notify( $user_id, 'تهانينا! تم توثيق حسابك وحصلت على شارة "تاجر موثّق".', get_permalink( $profile_id ) );
			}
			break;
		default:
			return false;
	}
	arkan_audit( 'trader_' . $decision, 'user', $user_id, $reason );
	return true;
}
