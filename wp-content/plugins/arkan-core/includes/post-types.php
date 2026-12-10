<?php
/**
 * Custom post types, taxonomies, custom statuses and registered meta.
 */

defined( 'ABSPATH' ) || exit;

function arkan_cpt_labels( $singular, $plural ) {
	return array(
		'name'               => $plural,
		'singular_name'      => $singular,
		'add_new'            => 'إضافة جديد',
		'add_new_item'       => 'إضافة ' . $singular,
		'edit_item'          => 'تعديل ' . $singular,
		'new_item'           => $singular . ' جديد',
		'view_item'          => 'عرض ' . $singular,
		'search_items'       => 'بحث في ' . $plural,
		'not_found'          => 'لا توجد نتائج',
		'not_found_in_trash' => 'لا توجد نتائج في سلة المهملات',
		'all_items'          => 'كل ' . $plural,
		'menu_name'          => $plural,
	);
}

function arkan_register_post_types() {
	register_post_type( 'marketplace_listing', array(
		'labels'          => arkan_cpt_labels( 'عرض', 'عروض السوق' ),
		'public'          => true,
		'has_archive'     => 'market',
		'rewrite'         => array( 'slug' => 'market/offer', 'with_front' => false ),
		'menu_icon'       => 'dashicons-store',
		'supports'        => array( 'title', 'editor', 'thumbnail', 'author' ),
		'show_in_rest'    => true,
		'capability_type' => array( 'arkan_listing', 'arkan_listings' ),
		'map_meta_cap'    => true,
		'menu_position'   => 26,
	) );

	register_post_type( 'trader_profile', array(
		'labels'          => arkan_cpt_labels( 'تاجر', 'دليل التجار' ),
		'public'          => true,
		'has_archive'     => 'traders',
		'rewrite'         => array( 'slug' => 'traders', 'with_front' => false ),
		'menu_icon'       => 'dashicons-id-alt',
		'supports'        => array( 'title', 'editor', 'thumbnail', 'author' ),
		'show_in_rest'    => true,
		'capability_type' => array( 'arkan_profile', 'arkan_profiles' ),
		'map_meta_cap'    => true,
		'menu_position'   => 27,
	) );

	register_post_type( 'metal_price', array(
		'labels'          => arkan_cpt_labels( 'مؤشر سعر', 'مؤشرات الأسعار' ),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'arkan',
		'supports'        => array( 'title', 'page-attributes' ),
		'show_in_rest'    => false,
		'capability_type' => array( 'arkan_price', 'arkan_prices' ),
		'map_meta_cap'    => true,
	) );

	register_post_type( 'market_news', array(
		'labels'          => arkan_cpt_labels( 'خبر', 'أخبار السوق' ),
		'public'          => true,
		'has_archive'     => 'news',
		'rewrite'         => array( 'slug' => 'news', 'with_front' => false ),
		'menu_icon'       => 'dashicons-chart-line',
		'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions' ),
		'show_in_rest'    => true,
		'capability_type' => array( 'arkan_news', 'arkan_newss' ),
		'map_meta_cap'    => true,
		'menu_position'   => 28,
	) );
}

function arkan_register_taxonomies() {
	register_taxonomy( 'listing_category', array( 'marketplace_listing', 'trader_profile' ), array(
		'labels'            => array( 'name' => 'فئات السوق', 'singular_name' => 'فئة', 'menu_name' => 'فئات السوق' ),
		'hierarchical'      => true,
		'public'            => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'market/category', 'with_front' => false, 'hierarchical' => true ),
		'capabilities'      => array(
			'manage_terms' => 'arkan_manage_taxonomies',
			'edit_terms'   => 'arkan_manage_taxonomies',
			'delete_terms' => 'arkan_manage_taxonomies',
			'assign_terms' => 'read',
		),
	) );

	register_taxonomy( 'governorate', array( 'marketplace_listing', 'trader_profile' ), array(
		'labels'            => array( 'name' => 'المحافظات', 'singular_name' => 'محافظة' ),
		'hierarchical'      => true,
		'public'            => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'market/governorate', 'with_front' => false ),
		'capabilities'      => array(
			'manage_terms' => 'arkan_manage_taxonomies',
			'edit_terms'   => 'arkan_manage_taxonomies',
			'delete_terms' => 'arkan_manage_taxonomies',
			'assign_terms' => 'read',
		),
	) );

	register_taxonomy( 'news_topic', array( 'market_news' ), array(
		'labels'            => array( 'name' => 'أقسام الأخبار', 'singular_name' => 'قسم' ),
		'hierarchical'      => true,
		'public'            => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'news/topic', 'with_front' => false ),
	) );
}

function arkan_register_statuses() {
	$statuses = array(
		'am_rejected'  => 'مرفوض',
		'am_expired'   => 'منتهي',
		'am_paused'    => 'موقوف مؤقتًا',
		'am_suspended' => 'معلّق',
	);
	foreach ( $statuses as $key => $label ) {
		register_post_status( $key, array(
			'label'                     => $label,
			'public'                    => false,
			'protected'                 => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: count */
			'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'arkan' ),
		) );
	}
}

/** Public, non-sensitive meta is exposed through REST; private fields are not. */
function arkan_register_meta() {
	$public_listing = array(
		'_am_type'       => 'string',
		'_am_quantity'   => 'number',
		'_am_unit'       => 'string',
		'_am_price'      => 'number',
		'_am_currency'   => 'string',
		'_am_negotiable' => 'boolean',
		'_am_min_order'  => 'number',
		'_am_condition'  => 'string',
		'_am_expires'    => 'integer',
		'_am_featured'   => 'boolean',
	);
	foreach ( $public_listing as $key => $type ) {
		register_post_meta( 'marketplace_listing', $key, array(
			'type'          => $type,
			'single'        => true,
			'show_in_rest'  => true,
			'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		) );
	}
	register_post_meta( 'trader_profile', '_am_verified', array(
		'type'          => 'boolean',
		'single'        => true,
		'show_in_rest'  => true,
		'auth_callback' => function () {
			return current_user_can( 'arkan_moderate' );
		},
	) );
	register_post_meta( 'trader_profile', '_am_business_type', array(
		'type'          => 'string',
		'single'        => true,
		'show_in_rest'  => true,
		'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		},
	) );
}

add_action( 'init', function () {
	arkan_register_post_types();
	arkan_register_taxonomies();
	arkan_register_statuses();
	arkan_register_meta();
}, 5 );

/* Hide author's private profile fields from the REST user endpoint for guests. */
add_filter( 'rest_prepare_user', function ( $response ) {
	if ( ! current_user_can( 'list_users' ) ) {
		$data = $response->get_data();
		unset( $data['link'], $data['url'], $data['description'] );
		$response->set_data( $data );
	}
	return $response;
} );

/* Block REST user enumeration for anonymous visitors. */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );
