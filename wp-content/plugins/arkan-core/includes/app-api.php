<?php
/**
 * Mobile app API (namespace arkan/v1). The ARKAN app and the website share one database:
 * same accounts, listings, categories, activities and prices.
 *
 * Public:
 *   GET  /config                 app bootstrap: slogan, activities, categories, governorates, units, products
 *   GET  /ticker                 global exchange prices (refreshes a due live source first)
 *   GET  /prices?group=global|local
 *   GET  /listings               (rest.php) approved listings with filters
 *   GET  /listings/{id}          one approved listing
 *   GET  /traders                approved trader directory
 *
 * Signed in (HTTPS, Basic auth with the app password returned by /auth/login):
 *   POST /auth/login             email/mobile + password -> app password for this device
 *   POST /auth/logout            revokes this device's app password
 *   GET  /me                     account, status and trader profile
 *   GET  /me/listings            own listings in every status
 *   POST /listings               create (moderated exactly like the website)
 *   POST /listings/{id}          update own listing
 *   POST /listings/{id}/images   upload images (multipart field "images[]")
 *
 * See docs/APP-API.md.
 */

defined( 'ABSPATH' ) || exit;

function arkan_app_listing( $post, $with_contact = true ) {
	$d   = arkan_listing_data( $post );
	$out = array(
		'id'          => $d['id'],
		'title'       => $d['title'],
		'url'         => $d['url'],
		'status'      => $d['status'],
		'type'        => $d['type'],
		'category'    => $d['category'] ? array( 'slug' => $d['category']->slug, 'name' => $d['category']->name ) : null,
		'governorate' => $d['governorate'] ? array( 'slug' => $d['governorate']->slug, 'name' => $d['governorate']->name ) : null,
		'description' => wp_strip_all_tags( get_post_field( 'post_content', $d['id'] ) ),
		'quantity'    => $d['quantity'],
		'unit'        => $d['unit'],
		'price'       => $d['price'] > 0 ? $d['price'] : null,
		'currency'    => $d['currency'],
		'negotiable'  => $d['negotiable'],
		'min_order'   => $d['min_order'] ?: null,
		'condition'   => $d['condition'] ?: null,
		'delivery'    => array_values( $d['delivery'] ),
		'images'      => array_values( array_filter( array_map( function ( $a ) {
			return wp_get_attachment_image_url( $a, 'large' );
		}, $d['gallery'] ) ) ),
		'seller'      => array(
			'name'       => $d['seller'],
			'type'       => $d['seller_type'],
			'verified'   => $d['verified'],
			'profile_id' => $d['profile_id'] ?: null,
		),
		'published'   => ( 'publish' === $d['status'] && $d['published'] > 0 ) ? gmdate( 'c', $d['published'] ) : null,
		'expires'     => $d['expires'] ? gmdate( 'c', $d['expires'] ) : null,
	);
	if ( $with_contact ) {
		// Same contact details the public listing page shows.
		$out['contact'] = array( 'phone' => $d['phone'] ?: null, 'whatsapp' => $d['whatsapp'] ?: null );
	}
	return $out;
}

function arkan_app_category_tree() {
	$flat = arkan_term_options( 'listing_category' );
	$tree = array();
	$last = null;
	foreach ( $flat as $slug => $name ) {
		if ( 0 === strpos( $name, '— ' ) && null !== $last ) {
			$tree[ $last ]['children'][] = array( 'slug' => $slug, 'name' => substr( $name, strlen( '— ' ) ), 'image' => arkan_product_image( $slug ) );
		} else {
			$tree[ $slug ] = array( 'slug' => $slug, 'name' => $name, 'image' => arkan_product_image( $slug ), 'children' => array() );
			$last          = $slug;
		}
	}
	return array_values( $tree );
}

function arkan_app_pairs( $map ) {
	$out = array();
	foreach ( $map as $k => $v ) {
		$out[] = array( 'key' => $k, 'label' => is_array( $v ) ? $v[0] : $v );
	}
	return $out;
}

/** Errors from arkan_save_listing_fields() -> REST errors with the same Arabic messages as the site. */
function arkan_app_error( WP_Error $e ) {
	$code   = $e->get_error_code();
	$status = in_array( $code, array( 'forbidden', 'not_approved' ), true ) ? 403 : 400;
	return new WP_Error( 'arkan_' . $code, arkan_app_message( $code ), array( 'status' => $status ) );
}

function arkan_app_message( $code ) {
	$m = arkan_messages();
	return $m[ $code ] ?? $m['forbidden'];
}

function arkan_app_signed_in() {
	return is_user_logged_in();
}

add_action( 'rest_api_init', function () {
	$ns = 'arkan/v1';

	register_rest_route( $ns, '/config', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$logo = (int) get_theme_mod( 'custom_logo' );
			return rest_ensure_response( array(
				'api_version'     => ARKAN_VERSION,
				'name'            => get_bloginfo( 'name' ),
				'slogan'          => ARKAN_SLOGAN,
				'site_url'        => home_url( '/' ),
				'logo'            => $logo ? wp_get_attachment_image_url( $logo, 'full' ) : null,
				'register_url'    => arkan_page_url( 'register' ),
				'activities'      => arkan_app_pairs( arkan_business_types() ),
				'categories'      => arkan_app_category_tree(),
				'governorates'    => arkan_app_pairs( arkan_term_options( 'governorate' ) ),
				'units'           => arkan_app_pairs( arkan_units() ),
				'conditions'      => arkan_app_pairs( arkan_conditions() ),
				'delivery'        => arkan_app_pairs( arkan_delivery_options() ),
				'local_products'  => arkan_app_products( arkan_local_aluminum_products() ),
				'global_metals'   => arkan_app_products( wp_list_pluck( arkan_global_metals(), 0 ) ),
				'contact'         => array(
					'phone'    => arkan_setting( 'phone' ) ?: null,
					'whatsapp' => arkan_setting( 'whatsapp' ) ?: null,
					'email'    => arkan_setting( 'email' ) ?: null,
				),
			) );
		},
	) );

	register_rest_route( $ns, '/ticker', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			arkan_fetch_due_sources();
			$items = array_map( function ( $i ) {
				return arkan_rest_snapshot( arkan_price_snapshot( $i ) );
			}, arkan_get_instruments( array( 'market' => 'international' ) ) );
			$res = rest_ensure_response( array( 'items' => $items, 'server_time' => gmdate( 'c' ) ) );
			$res->header( 'Cache-Control', 'no-store' );
			return $res;
		},
	) );

	register_rest_route( $ns, '/listings/(?P<id>\d+)', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $r ) {
				$p = get_post( (int) $r['id'] );
				if ( ! $p || 'marketplace_listing' !== $p->post_type || 'publish' !== $p->post_status ) {
					return new WP_Error( 'not_found', 'العرض غير موجود.', array( 'status' => 404 ) );
				}
				return rest_ensure_response( arkan_app_listing( $p ) );
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => 'arkan_app_signed_in',
			'callback'            => function ( WP_REST_Request $r ) {
				if ( ! arkan_rate_limit( 'save_listing', 20, HOUR_IN_SECONDS ) ) {
					return new WP_Error( 'arkan_rate_limited', arkan_app_message( 'rate_limited' ), array( 'status' => 429 ) );
				}
				$id = arkan_save_listing_fields( $r->get_params(), get_current_user_id(), (int) $r['id'] );
				if ( is_wp_error( $id ) ) {
					return arkan_app_error( $id );
				}
				arkan_notify_pending_listing( $id );
				return rest_ensure_response( arkan_app_listing( $id ) );
			},
		),
	) );

	register_rest_route( $ns, '/listings', array(
		'methods'             => 'POST',
		'permission_callback' => 'arkan_app_signed_in',
		'callback'            => function ( WP_REST_Request $r ) {
			if ( ! arkan_rate_limit( 'save_listing', 20, HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'arkan_rate_limited', arkan_app_message( 'rate_limited' ), array( 'status' => 429 ) );
			}
			$params = $r->get_params();
			unset( $params['id'] );
			$id = arkan_save_listing_fields( $params, get_current_user_id(), 0 );
			if ( is_wp_error( $id ) ) {
				return arkan_app_error( $id );
			}
			arkan_notify_pending_listing( $id );
			$res = rest_ensure_response( arkan_app_listing( $id ) );
			$res->set_status( 201 );
			return $res;
		},
	) );

	register_rest_route( $ns, '/listings/(?P<id>\d+)/images', array(
		'methods'             => 'POST',
		'permission_callback' => function ( WP_REST_Request $r ) {
			return is_user_logged_in() && arkan_user_can_manage_listing( (int) $r['id'] );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$id      = (int) $r['id'];
			$gallery = array_map( 'intval', (array) get_post_meta( $id, '_am_gallery', true ) );
			$max     = (int) arkan_setting( 'max_images' ) - count( $gallery );
			$uploads = arkan_handle_image_uploads( 'images', $id, max( 0, $max ) );
			if ( is_wp_error( $uploads ) ) {
				return new WP_Error( 'arkan_upload_error', $uploads->get_error_message(), array( 'status' => 400 ) );
			}
			$gallery = array_values( array_unique( array_merge( $gallery, $uploads ) ) );
			update_post_meta( $id, '_am_gallery', $gallery );
			if ( $gallery && ! has_post_thumbnail( $id ) ) {
				set_post_thumbnail( $id, $gallery[0] );
			}
			return rest_ensure_response( arkan_app_listing( $id ) );
		},
	) );

	register_rest_route( $ns, '/traders', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$q = new WP_Query( array(
				'post_type'      => 'trader_profile',
				'post_status'    => 'publish',
				'posts_per_page' => min( 50, max( 1, (int) ( $r['per_page'] ?? 20 ) ) ),
				'paged'          => max( 1, (int) ( $r['page'] ?? 1 ) ),
				's'              => sanitize_text_field( (string) ( $r['q'] ?? '' ) ),
			) );
			$items = array();
			foreach ( $q->posts as $p ) {
				$govs    = get_the_terms( $p->ID, 'governorate' );
				$items[] = array(
					'id'          => $p->ID,
					'name'        => get_the_title( $p ),
					'url'         => get_permalink( $p ),
					'activity'    => arkan_label( 'business_types', get_post_meta( $p->ID, '_am_business_type', true ) ),
					'governorate' => ( $govs && ! is_wp_error( $govs ) ) ? $govs[0]->name : null,
					'verified'    => arkan_is_verified_profile( $p->ID ),
					'logo'        => has_post_thumbnail( $p ) ? get_the_post_thumbnail_url( $p, 'medium' ) : null,
				);
			}
			$res = rest_ensure_response( $items );
			$res->header( 'X-WP-Total', (int) $q->found_posts );
			$res->header( 'X-WP-TotalPages', (int) $q->max_num_pages );
			return $res;
		},
	) );

	register_rest_route( $ns, '/auth/login', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'args'                => array(
			'login'    => array( 'type' => 'string', 'required' => true ),
			'password' => array( 'type' => 'string', 'required' => true ),
			'device'   => array( 'type' => 'string' ),
		),
		'callback'            => function ( WP_REST_Request $r ) {
			if ( ! arkan_rate_limit( 'app_login', 8, 15 * MINUTE_IN_SECONDS ) ) {
				return new WP_Error( 'arkan_rate_limited', arkan_app_message( 'rate_limited' ), array( 'status' => 429 ) );
			}
			if ( ! wp_is_application_passwords_available() ) {
				return new WP_Error( 'arkan_https_required', 'تسجيل الدخول من التطبيق يتطلب تفعيل HTTPS على الموقع.', array( 'status' => 503 ) );
			}
			$login = sanitize_text_field( $r['login'] );
			// Same rules as the website login: email or username, and the same
			// authenticate filters (so suspended accounts are refused here too).
			if ( is_email( $login ) ) {
				$u = get_user_by( 'email', $login );
				if ( $u ) {
					$login = $u->user_login;
				}
			}
			$user = wp_authenticate( $login, (string) $r['password'] );
			if ( is_wp_error( $user ) ) {
				$code = 'arkan_suspended' === $user->get_error_code() ? 'suspended' : 'login_failed';
				return new WP_Error( 'arkan_' . $code, arkan_app_message( $code ), array( 'status' => 'suspended' === $code ? 403 : 401 ) );
			}
			$device  = sanitize_text_field( (string) ( $r['device'] ?: 'جهاز' ) );
			$created = WP_Application_Passwords::create_new_application_password( $user->ID, array( 'name' => 'ARKAN App – ' . mb_substr( $device, 0, 40 ) ) );
			if ( is_wp_error( $created ) ) {
				return new WP_Error( 'arkan_login_failed', 'تعذر إنشاء جلسة للتطبيق.', array( 'status' => 500 ) );
			}
			arkan_audit( 'app_login', 'user', $user->ID, $device );
			return rest_ensure_response( array(
				'username'     => $user->user_login,
				'app_password' => $created[0],
				'auth'         => 'Basic base64(username:app_password)',
			) );
		},
	) );

	register_rest_route( $ns, '/auth/logout', array(
		'methods'             => 'POST',
		'permission_callback' => 'arkan_app_signed_in',
		'callback'            => function () {
			$uuid = rest_get_authenticated_app_password();
			if ( $uuid ) {
				WP_Application_Passwords::delete_application_password( get_current_user_id(), $uuid );
			}
			return rest_ensure_response( array( 'ok' => true ) );
		},
	) );

	register_rest_route( $ns, '/me', array(
		'methods'             => 'GET',
		'permission_callback' => 'arkan_app_signed_in',
		'callback'            => function () {
			$u   = wp_get_current_user();
			$pid = arkan_user_profile_id( $u->ID );
			return rest_ensure_response( array(
				'id'       => $u->ID,
				'name'     => $u->display_name,
				'email'    => $u->user_email,
				'mobile'   => get_user_meta( $u->ID, 'am_mobile', true ) ?: null,
				'status'   => arkan_account_status( $u->ID ),
				'can_post' => user_can( $u, 'arkan_trade' ) && 'approved' === arkan_account_status( $u->ID ),
				'profile'  => $pid ? array(
					'id'       => $pid,
					'name'     => get_the_title( $pid ),
					'activity' => get_post_meta( $pid, '_am_business_type', true ),
					'verified' => arkan_is_verified_profile( $pid ),
					'url'      => 'publish' === get_post_status( $pid ) ? get_permalink( $pid ) : null,
				) : null,
			) );
		},
	) );

	register_rest_route( $ns, '/me/listings', array(
		'methods'             => 'GET',
		'permission_callback' => 'arkan_app_signed_in',
		'callback'            => function () {
			$posts = get_posts( array(
				'post_type'      => 'marketplace_listing',
				'post_status'    => array( 'publish', 'pending', 'draft', 'am_paused', 'am_expired', 'am_rejected' ),
				'author'         => get_current_user_id(),
				'posts_per_page' => 100,
			) );
			return rest_ensure_response( array_map( 'arkan_app_listing', $posts ) );
		},
	) );
} );

/** Products/metals for the app: key, label and picture URL ('' when there is none). */
function arkan_app_products( $map ) {
	$out = array();
	foreach ( $map as $k => $label ) {
		$out[] = array( 'key' => $k, 'label' => $label, 'image' => arkan_product_image( $k ) );
	}
	return $out;
}
