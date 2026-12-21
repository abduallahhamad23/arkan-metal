<?php
/**
 * Marketplace: listing data, search/filter/sort, front-end CRUD, expiry and moderation.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------- */

function arkan_listing_data( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$id      = $post->ID;
	$author  = (int) $post->post_author;
	$profile = arkan_user_profile_id( $author );
	$cats    = get_the_terms( $id, 'listing_category' );
	$govs    = get_the_terms( $id, 'governorate' );
	$gallery = array_filter( array_map( 'intval', (array) get_post_meta( $id, '_am_gallery', true ) ) );
	if ( has_post_thumbnail( $id ) ) {
		array_unshift( $gallery, (int) get_post_thumbnail_id( $id ) );
	}
	$gallery = array_values( array_unique( $gallery ) );

	$phone    = get_post_meta( $id, '_am_phone', true );
	$whatsapp = get_post_meta( $id, '_am_whatsapp', true );
	if ( ! $phone && $profile ) {
		$phone = get_post_meta( $profile, '_am_phone', true );
	}
	if ( ! $whatsapp && $profile ) {
		$whatsapp = get_post_meta( $profile, '_am_whatsapp', true );
	}

	return array(
		'id'          => $id,
		'title'       => get_the_title( $id ),
		'url'         => get_permalink( $id ),
		'status'      => $post->post_status,
		'type'        => get_post_meta( $id, '_am_type', true ) ?: 'sell',
		'category'    => ( $cats && ! is_wp_error( $cats ) ) ? $cats[0] : null,
		'governorate' => ( $govs && ! is_wp_error( $govs ) ) ? $govs[0] : null,
		'quantity'    => (float) get_post_meta( $id, '_am_quantity', true ),
		'unit'        => get_post_meta( $id, '_am_unit', true ) ?: 'ton',
		'price'       => (float) get_post_meta( $id, '_am_price', true ),
		'currency'    => get_post_meta( $id, '_am_currency', true ) ?: 'EGP',
		'negotiable'  => (bool) get_post_meta( $id, '_am_negotiable', true ),
		'min_order'   => (float) get_post_meta( $id, '_am_min_order', true ),
		'condition'   => get_post_meta( $id, '_am_condition', true ),
		'delivery'    => array_filter( (array) get_post_meta( $id, '_am_delivery', true ) ),
		'expires'     => (int) get_post_meta( $id, '_am_expires', true ),
		'featured'    => (bool) get_post_meta( $id, '_am_featured', true ),
		'views'       => (int) get_post_meta( $id, '_am_views', true ),
		'gallery'     => $gallery,
		'phone'       => $phone,
		'whatsapp'    => $whatsapp,
		'author'      => $author,
		'profile_id'  => $profile,
		'seller'      => $profile ? get_the_title( $profile ) : get_the_author_meta( 'display_name', $author ),
		'seller_type' => $profile ? arkan_label( 'business_types', get_post_meta( $profile, '_am_business_type', true ) ) : '',
		'verified'    => $profile ? arkan_is_verified_profile( $profile ) : false,
		'published'   => get_post_time( 'U', true, $id ),
	);
}

function arkan_listing_price_html( $d ) {
	if ( $d['price'] > 0 ) {
		$html = '<span class="am-price__value">' . esc_html( arkan_number( $d['price'] ) ) . '</span> '
			. '<span class="am-price__unit">' . esc_html( ( 'EGP' === $d['currency'] ? 'ج.م' : 'USD' ) . ' / ' . arkan_label( 'units', $d['unit'] ) ) . '</span>';
		if ( $d['negotiable'] ) {
			$html .= ' <span class="am-tag am-tag--soft">قابل للتفاوض</span>';
		}
		return $html;
	}
	return '<span class="am-price__value am-price__value--neg">السعر بالتفاوض</span>';
}

/* -------------------------------------------------------------------------
 * Search & filters (archive, taxonomy pages and the aluminum section)
 * ---------------------------------------------------------------------- */

function arkan_market_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filters.
	$g = wp_unslash( $_GET );
	// phpcs:enable
	return array(
		'q'         => isset( $g['q'] ) ? sanitize_text_field( $g['q'] ) : '',
		'type'      => isset( $g['type'] ) && in_array( $g['type'], array( 'sell', 'buy' ), true ) ? $g['type'] : '',
		'cat'       => isset( $g['cat'] ) ? sanitize_title( $g['cat'] ) : '',
		'gov'       => isset( $g['gov'] ) ? sanitize_title( $g['gov'] ) : '',
		'pmin'      => isset( $g['pmin'] ) && '' !== $g['pmin'] ? max( 0, (float) $g['pmin'] ) : '',
		'pmax'      => isset( $g['pmax'] ) && '' !== $g['pmax'] ? max( 0, (float) $g['pmax'] ) : '',
		'qmin'      => isset( $g['qmin'] ) && '' !== $g['qmin'] ? max( 0, (float) $g['qmin'] ) : '',
		'condition' => isset( $g['condition'] ) && array_key_exists( $g['condition'], arkan_conditions() ) ? $g['condition'] : '',
		'verified'  => ! empty( $g['verified'] ),
		'sort'      => isset( $g['sort'] ) && in_array( $g['sort'], array( 'latest', 'price_asc', 'qty_desc', 'nearby' ), true ) ? $g['sort'] : 'latest',
	);
}

/** Apply filters to a WP_Query (or args array) for listings. */
function arkan_apply_market_filters( &$args, $f, $restrict_slugs = array() ) {
	$tax  = isset( $args['tax_query'] ) ? (array) $args['tax_query'] : array();
	$meta = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array();

	if ( $f['q'] ) {
		$args['s'] = $f['q'];
	}
	if ( $f['type'] ) {
		$meta[] = array( 'key' => '_am_type', 'value' => $f['type'] );
	}
	if ( $f['cat'] ) {
		$tax[] = array( 'taxonomy' => 'listing_category', 'field' => 'slug', 'terms' => $f['cat'], 'include_children' => true );
	} elseif ( $restrict_slugs ) {
		$tax[] = array( 'taxonomy' => 'listing_category', 'field' => 'slug', 'terms' => $restrict_slugs, 'include_children' => true );
	}
	$gov = $f['gov'];
	if ( ! $gov && 'nearby' === $f['sort'] && is_user_logged_in() ) {
		$pid = arkan_user_profile_id();
		if ( $pid ) {
			$terms = wp_get_post_terms( $pid, 'governorate', array( 'fields' => 'slugs' ) );
			$gov   = $terms ? $terms[0] : '';
		}
	}
	if ( $gov ) {
		$tax[] = array( 'taxonomy' => 'governorate', 'field' => 'slug', 'terms' => $gov );
	}
	if ( '' !== $f['pmin'] || '' !== $f['pmax'] ) {
		$meta[] = array(
			'key'     => '_am_price',
			// Negotiable listings (no price) are excluded when a price range is requested.
			'value'   => array( max( 0.01, (float) $f['pmin'] ), '' !== $f['pmax'] ? $f['pmax'] : 999999999999 ),
			'type'    => 'DECIMAL(20,2)',
			'compare' => 'BETWEEN',
		);
	}
	if ( '' !== $f['qmin'] ) {
		$meta[] = array( 'key' => '_am_quantity', 'value' => $f['qmin'], 'type' => 'NUMERIC', 'compare' => '>=' );
	}
	if ( $f['condition'] ) {
		$meta[] = array( 'key' => '_am_condition', 'value' => $f['condition'] );
	}
	if ( $f['verified'] ) {
		$meta[] = array( 'key' => '_am_seller_verified', 'value' => '1' );
	}

	switch ( $f['sort'] ) {
		case 'price_asc':
			$meta['price_clause'] = array( 'key' => '_am_price', 'value' => 0, 'type' => 'NUMERIC', 'compare' => '>' );
			$args['orderby']      = array( 'price_clause' => 'ASC', 'date' => 'DESC' );
			break;
		case 'qty_desc':
			$meta['qty_clause'] = array( 'key' => '_am_quantity', 'type' => 'NUMERIC', 'compare' => 'EXISTS' );
			$args['orderby']    = array( 'qty_clause' => 'DESC', 'date' => 'DESC' );
			break;
		default:
			$args['orderby'] = array( 'date' => 'DESC' );
	}
	if ( $tax ) {
		$tax['relation']   = 'AND';
		$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( $meta ) {
		$meta['relation']   = 'AND';
		$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
}

/*
 * Iron and copper are switched off for now: listings still filed under those categories
 * are left out of every public list (market, homepage, related, REST). Their owners still
 * see them in their dashboard (queries filtered by author), and admins see everything.
 */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || $q->get( 'author' ) || 'marketplace_listing' !== $q->get( 'post_type' ) && ! $q->is_tax( 'listing_category' ) && ! $q->is_post_type_archive( 'marketplace_listing' ) ) {
		return;
	}
	if ( $q->is_singular() ) {
		return;
	}
	$off = array_filter( array_map( function ( $slug ) {
		$t = get_term_by( 'slug', $slug, 'listing_category' );
		return $t ? $t->term_id : 0;
	}, arkan_disabled_category_slugs() ) );
	if ( $off ) {
		$tax   = (array) $q->get( 'tax_query' );
		$tax[] = array( 'taxonomy' => 'listing_category', 'terms' => array_values( $off ), 'operator' => 'NOT IN' );
		$q->set( 'tax_query', $tax );
	}
}, 20 );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_post_type_archive( 'marketplace_listing' ) || $q->is_tax( array( 'listing_category', 'governorate' ) ) ) {
		$args = array();
		arkan_apply_market_filters( $args, arkan_market_filters() );
		foreach ( $args as $k => $v ) {
			if ( 'tax_query' === $k && $q->get( 'tax_query' ) ) {
				$v = array_merge( (array) $q->get( 'tax_query' ), $v );
			}
			$q->set( $k, $v );
		}
		$q->set( 'post_type', 'marketplace_listing' );
		$q->set( 'posts_per_page', 12 );
	}
	if ( $q->is_post_type_archive( 'trader_profile' ) ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$tax  = array();
		$meta = array();
		if ( ! empty( $_GET['btype'] ) ) {
			$meta[] = array( 'key' => '_am_business_type', 'value' => sanitize_key( $_GET['btype'] ) );
		}
		if ( ! empty( $_GET['gov'] ) ) {
			$tax[] = array( 'taxonomy' => 'governorate', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['gov'] ) ) );
		}
		if ( ! empty( $_GET['cat'] ) ) {
			$tax[] = array( 'taxonomy' => 'listing_category', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['cat'] ) ) );
		}
		if ( ! empty( $_GET['verified'] ) ) {
			$meta[] = array( 'key' => '_am_verified', 'value' => '1' );
		}
		if ( ! empty( $_GET['q'] ) ) {
			$q->set( 's', sanitize_text_field( wp_unslash( $_GET['q'] ) ) );
		}
		// phpcs:enable
		if ( $tax ) {
			$q->set( 'tax_query', $tax );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
		$q->set( 'posts_per_page', 12 );
	}
	if ( $q->is_post_type_archive( 'market_news' ) || $q->is_tax( 'news_topic' ) ) {
		$q->set( 'posts_per_page', 9 );
	}
} );

/* -------------------------------------------------------------------------
 * Views
 * ---------------------------------------------------------------------- */

add_action( 'template_redirect', function () {
	if ( is_singular( 'marketplace_listing' ) ) {
		$id = get_queried_object_id();
		$key = 'am_v_' . $id . '_' . md5( arkan_client_ip() );
		if ( ! get_transient( $key ) ) {
			set_transient( $key, 1, HOUR_IN_SECONDS );
			update_post_meta( $id, '_am_views', (int) get_post_meta( $id, '_am_views', true ) + 1 );
		}
	}
} );

/* Non-public listing statuses are visible only to their author and moderators. */
add_filter( 'the_posts', function ( $posts, $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_singular() || empty( $posts ) ) {
		return $posts;
	}
	$p = $posts[0];
	if ( in_array( $p->post_type, array( 'marketplace_listing', 'trader_profile' ), true ) && 'publish' !== $p->post_status ) {
		if ( (int) $p->post_author !== get_current_user_id() && ! current_user_can( 'arkan_moderate' ) ) {
			return array();
		}
	}
	return $posts;
}, 10, 2 );

/* -------------------------------------------------------------------------
 * Image uploads (front-end)
 * ---------------------------------------------------------------------- */

/**
 * Securely handle multiple uploaded images from $_FILES[$field].
 *
 * @return int[]|WP_Error attachment IDs.
 */
function arkan_handle_image_uploads( $field, $parent_id, $max ) {
	if ( empty( $_FILES[ $field ] ) || empty( $_FILES[ $field ]['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return array();
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$files   = $_FILES[ $field ]; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$names   = (array) $files['name'];
	$ids     = array();
	$max_b   = (int) arkan_setting( 'max_image_mb' ) * MB_IN_BYTES;
	$allowed = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );

	foreach ( $names as $i => $name ) {
		if ( count( $ids ) >= $max ) {
			break;
		}
		if ( '' === $name ) {
			continue;
		}
		$single = array(
			'name'     => is_array( $files['name'] ) ? $files['name'][ $i ] : $files['name'],
			'type'     => is_array( $files['type'] ) ? $files['type'][ $i ] : $files['type'],
			'tmp_name' => is_array( $files['tmp_name'] ) ? $files['tmp_name'][ $i ] : $files['tmp_name'],
			'error'    => is_array( $files['error'] ) ? $files['error'][ $i ] : $files['error'],
			'size'     => is_array( $files['size'] ) ? $files['size'][ $i ] : $files['size'],
		);
		if ( UPLOAD_ERR_OK !== (int) $single['error'] || (int) $single['size'] > $max_b ) {
			return new WP_Error( 'upload' );
		}
		$check = wp_check_filetype_and_ext( $single['tmp_name'], $single['name'], $allowed );
		if ( empty( $check['type'] ) || ! @getimagesize( $single['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return new WP_Error( 'upload' );
		}
		$single['name'] = sanitize_file_name( wp_generate_password( 8, false ) . '-' . $single['name'] );
		$_FILES['am_single_upload'] = $single;
		$att = media_handle_upload( 'am_single_upload', $parent_id, array(), array( 'test_form' => false, 'mimes' => $allowed ) );
		unset( $_FILES['am_single_upload'] );
		if ( is_wp_error( $att ) ) {
			return $att;
		}
		$ids[] = (int) $att;
	}
	return $ids;
}

/* -------------------------------------------------------------------------
 * Front-end create / edit
 * ---------------------------------------------------------------------- */

function arkan_user_can_manage_listing( $listing_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$post    = get_post( $listing_id );
	return $post && 'marketplace_listing' === $post->post_type
		&& ( (int) $post->post_author === (int) $user_id || user_can( $user_id, 'arkan_moderate' ) );
}

add_action( 'admin_post_arkan_save_listing', 'arkan_handle_save_listing' );
add_action( 'admin_post_nopriv_arkan_save_listing', function () {
	arkan_redirect( arkan_page_url( 'login' ), 'login_required', 'error' );
} );

/**
 * Validate and save a listing's fields for a user (no images). Shared by the web form
 * and the mobile app API so both apply exactly the same rules and moderation.
 *
 * @param array $p       Unslashed input (title, description, listing_type, category, governorate,
 *                       quantity, unit, price, currency, negotiable, min_order, condition, delivery[],
 *                       phone, whatsapp, duration).
 * @param int   $user_id Acting user.
 * @param int   $id      Listing ID to update, or 0 to create.
 * @return int|WP_Error  Listing ID, or an error whose code is a flash-message key.
 */
function arkan_save_listing_fields( $p, $user_id, $id = 0 ) {
	if ( ! user_can( $user_id, 'arkan_trade' ) ) {
		return new WP_Error( 'forbidden' );
	}
	if ( 'approved' !== arkan_account_status( $user_id ) ) {
		return new WP_Error( 'not_approved' );
	}
	$is_edit = $id > 0;
	if ( $is_edit && ! arkan_user_can_manage_listing( $id, $user_id ) ) {
		return new WP_Error( 'forbidden' );
	}

	$title     = sanitize_text_field( $p['title'] ?? '' );
	$desc      = wp_kses( $p['description'] ?? '', array( 'br' => array(), 'p' => array(), 'strong' => array(), 'ul' => array(), 'li' => array() ) );
	$type      = in_array( $p['listing_type'] ?? '', array( 'sell', 'buy' ), true ) ? $p['listing_type'] : '';
	$cat       = sanitize_title( $p['category'] ?? '' );
	$gov       = sanitize_title( $p['governorate'] ?? '' );
	$qty       = max( 0, (float) ( $p['quantity'] ?? 0 ) );
	$unit      = array_key_exists( $p['unit'] ?? '', arkan_units() ) ? $p['unit'] : 'ton';
	$price     = max( 0, (float) ( $p['price'] ?? 0 ) );
	$currency  = in_array( $p['currency'] ?? '', array( 'EGP', 'USD' ), true ) ? $p['currency'] : 'EGP';
	$neg       = ! empty( $p['negotiable'] ) || $price <= 0;
	$min       = max( 0, (float) ( $p['min_order'] ?? 0 ) );
	$cond      = array_key_exists( $p['condition'] ?? '', arkan_conditions() ) ? $p['condition'] : '';
	$delivery  = array_values( array_intersect( (array) ( $p['delivery'] ?? array() ), array_keys( arkan_delivery_options() ) ) );
	$phone     = sanitize_text_field( $p['phone'] ?? '' );
	$whatsapp  = sanitize_text_field( $p['whatsapp'] ?? '' );
	$days      = min( 90, max( 7, absint( ! empty( $p['duration'] ) ? $p['duration'] : arkan_setting( 'listing_days' ) ) ) );

	$cat_term = $cat && ! in_array( $cat, arkan_disabled_category_slugs(), true ) ? get_term_by( 'slug', $cat, 'listing_category' ) : false;
	$gov_term = $gov ? get_term_by( 'slug', $gov, 'governorate' ) : false;
	if ( mb_strlen( $title ) < 5 || ! $type || ! $cat_term || ! $gov_term || $qty <= 0 ) {
		return new WP_Error( 'invalid' );
	}
	if ( ( $phone && ! arkan_is_valid_phone( $phone ) ) || ( $whatsapp && ! arkan_is_valid_phone( $whatsapp ) ) ) {
		return new WP_Error( 'phone_invalid' );
	}

	$auto   = (bool) arkan_setting( 'auto_approve_listings' ) || user_can( $user_id, 'arkan_moderate' );
	$status = $auto ? 'publish' : 'pending';
	$postarr = array(
		'post_type'    => 'marketplace_listing',
		'post_title'   => $title,
		'post_content' => $desc,
		'post_status'  => $status,
	);
	if ( $is_edit ) {
		$postarr['ID'] = $id;
		$current       = get_post_status( $id );
		if ( in_array( $current, array( 'am_paused', 'am_expired' ), true ) && ! $auto ) {
			$postarr['post_status'] = 'pending';
		}
		$res = wp_update_post( $postarr, true );
	} else {
		$postarr['post_author'] = $user_id;
		$res = wp_insert_post( $postarr, true );
	}
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'invalid' );
	}
	$id = (int) $res;

	wp_set_object_terms( $id, array( $cat_term->term_id ), 'listing_category' );
	wp_set_object_terms( $id, array( $gov_term->term_id ), 'governorate' );
	update_post_meta( $id, '_am_type', $type );
	update_post_meta( $id, '_am_quantity', $qty );
	update_post_meta( $id, '_am_unit', $unit );
	update_post_meta( $id, '_am_price', $price );
	update_post_meta( $id, '_am_currency', $currency );
	update_post_meta( $id, '_am_negotiable', $neg ? 1 : 0 );
	update_post_meta( $id, '_am_min_order', $min );
	update_post_meta( $id, '_am_condition', $cond );
	update_post_meta( $id, '_am_delivery', $delivery );
	update_post_meta( $id, '_am_phone', $phone );
	update_post_meta( $id, '_am_whatsapp', $whatsapp );
	update_post_meta( $id, '_am_seller_verified', arkan_is_verified_profile( arkan_user_profile_id( (int) get_post_field( 'post_author', $id ) ) ) ? 1 : 0 );
	if ( ! $is_edit || ! empty( $p['duration'] ) ) {
		update_post_meta( $id, '_am_expires', time() + $days * DAY_IN_SECONDS );
	}
	return $id;
}

function arkan_notify_pending_listing( $id ) {
	if ( 'pending' === get_post_status( $id ) ) {
		wp_mail( get_option( 'admin_email' ), 'أركان ميتال: عرض جديد بانتظار المراجعة', get_the_title( $id ) . "\n" . admin_url( 'admin.php?page=arkan-moderation' ) );
	}
}

function arkan_handle_save_listing() {
	$back = arkan_back_url( arkan_page_url( 'add' ) );
	if ( ! isset( $_POST['_am_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_am_nonce'] ), 'arkan_save_listing' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( ! current_user_can( 'arkan_trade' ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	if ( 'approved' !== arkan_account_status() ) {
		arkan_redirect( $back, 'not_approved', 'error' );
	}
	if ( ! arkan_rate_limit( 'save_listing', 20, HOUR_IN_SECONDS ) ) {
		arkan_redirect( $back, 'rate_limited', 'error' );
	}

	$p       = wp_unslash( $_POST );
	$is_edit = isset( $p['listing_id'] ) && absint( $p['listing_id'] ) > 0;
	$id      = arkan_save_listing_fields( $p, get_current_user_id(), $is_edit ? absint( $p['listing_id'] ) : 0 );
	if ( is_wp_error( $id ) ) {
		arkan_redirect( $back, $id->get_error_code(), 'error' );
	}

	// Remove images the user unticked.
	$gallery = array_map( 'intval', (array) get_post_meta( $id, '_am_gallery', true ) );
	$keep    = array_map( 'intval', (array) ( $p['keep_images'] ?? array() ) );
	if ( $is_edit ) {
		foreach ( array_diff( $gallery, $keep ) as $att ) {
			if ( (int) get_post_field( 'post_parent', $att ) === $id ) {
				wp_delete_attachment( $att, true );
			}
		}
		$gallery = array_values( array_intersect( $gallery, $keep ) );
	}
	$max     = (int) arkan_setting( 'max_images' ) - count( $gallery );
	$uploads = arkan_handle_image_uploads( 'images', $id, max( 0, $max ) );
	if ( is_wp_error( $uploads ) ) {
		arkan_redirect( arkan_dashboard_url( 'listing-form', array( 'id' => $id ) ), 'upload_error', 'error' );
	}
	$gallery = array_values( array_unique( array_merge( $gallery, $uploads ) ) );
	update_post_meta( $id, '_am_gallery', $gallery );
	if ( $gallery ) {
		set_post_thumbnail( $id, $gallery[0] );
	} else {
		delete_post_thumbnail( $id );
	}

	arkan_notify_pending_listing( $id );
	arkan_redirect( arkan_dashboard_url( 'listings' ), 'publish' === get_post_status( $id ) ? 'listing_published' : 'listing_saved' );
}

/* Pause / resume / renew / delete. */
add_action( 'admin_post_arkan_listing_action', function () {
	$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$action = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
	$back   = arkan_dashboard_url( 'listings' );
	if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'arkan_listing_' . $action . '_' . $id ) || ! arkan_user_can_manage_listing( $id ) ) {
		arkan_redirect( $back, 'forbidden', 'error' );
	}
	$status = get_post_status( $id );
	switch ( $action ) {
		case 'pause':
			if ( 'publish' === $status ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'am_paused' ) );
			}
			arkan_redirect( $back, 'listing_paused' );
			break;
		case 'resume':
			if ( 'am_paused' === $status ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			}
			arkan_redirect( $back, 'listing_resumed' );
			break;
		case 'renew':
			if ( in_array( $status, array( 'am_expired', 'publish', 'am_paused' ), true ) ) {
				update_post_meta( $id, '_am_expires', time() + (int) arkan_setting( 'listing_days' ) * DAY_IN_SECONDS );
				if ( 'am_expired' === $status ) {
					wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
				}
			}
			arkan_redirect( $back, 'listing_renewed' );
			break;
		case 'delete':
			wp_trash_post( $id );
			arkan_redirect( $back, 'listing_deleted' );
			break;
	}
	arkan_redirect( $back );
} );

function arkan_listing_action_url( $id, $action ) {
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=arkan_listing_action&do=' . $action . '&id=' . $id ),
		'arkan_listing_' . $action . '_' . $id
	);
}

/* -------------------------------------------------------------------------
 * Expiry (hourly cron)
 * ---------------------------------------------------------------------- */

add_action( 'arkan_hourly', function () {
	$expired = get_posts( array(
		'post_type'      => 'marketplace_listing',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array( 'key' => '_am_expires', 'value' => time(), 'type' => 'NUMERIC', 'compare' => '<' ),
		),
	) );
	foreach ( $expired as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'am_expired' ) );
		arkan_notify( (int) get_post_field( 'post_author', $id ), 'انتهت صلاحية عرضك: ' . get_the_title( $id ) . '. يمكنك تجديده من لوحة التحكم.', arkan_dashboard_url( 'listings' ) );
	}
} );

/* -------------------------------------------------------------------------
 * Moderation API (used by admin screens)
 * ---------------------------------------------------------------------- */

function arkan_moderate_listing( $id, $decision, $reason = '' ) {
	if ( ! current_user_can( 'arkan_moderate' ) || 'marketplace_listing' !== get_post_type( $id ) ) {
		return false;
	}
	$GLOBALS['arkan_moderating'] = true;
	$author = (int) get_post_field( 'post_author', $id );
	$title  = get_the_title( $id );
	switch ( $decision ) {
		case 'approve':
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			if ( ! get_post_meta( $id, '_am_expires', true ) ) {
				update_post_meta( $id, '_am_expires', time() + (int) arkan_setting( 'listing_days' ) * DAY_IN_SECONDS );
			}
			arkan_notify( $author, 'تمت الموافقة على عرضك ونشره: ' . $title, get_permalink( $id ) );
			break;
		case 'reject':
			wp_update_post( array( 'ID' => $id, 'post_status' => 'am_rejected' ) );
			update_post_meta( $id, '_am_reject_reason', sanitize_text_field( $reason ) );
			arkan_notify( $author, 'تم رفض عرضك: ' . $title . ( $reason ? ' — السبب: ' . $reason : '' ), arkan_dashboard_url( 'listings' ) );
			break;
		case 'feature':
			update_post_meta( $id, '_am_featured', 1 );
			break;
		case 'unfeature':
			delete_post_meta( $id, '_am_featured' );
			break;
		default:
			return false;
	}
	arkan_audit( 'listing_' . $decision, 'listing', $id, $reason );
	return true;
}

/** Sync seller verification flag onto all listings of a profile. */
function arkan_sync_seller_verified( $profile_id ) {
	$user_id  = (int) get_post_meta( $profile_id, '_am_user_id', true );
	$verified = arkan_is_verified_profile( $profile_id ) ? 1 : 0;
	if ( ! $user_id ) {
		return;
	}
	$ids = get_posts( array(
		'post_type'      => 'marketplace_listing',
		'post_status'    => 'any',
		'author'         => $user_id,
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );
	foreach ( $ids as $lid ) {
		update_post_meta( $lid, '_am_seller_verified', $verified );
	}
}
