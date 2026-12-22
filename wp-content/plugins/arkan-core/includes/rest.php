<?php
/**
 * REST API: namespace arkan/v1
 *
 * GET  /prices                         latest snapshot for every instrument (filters: metal, market)
 * GET  /prices/{id}/history            history (from, to, unit, currency)
 * POST /prices/{id}/records            add a record (arkan_manage_prices)
 * GET  /listings                       public approved listings (same filters as the market page)
 * GET  /meta                           dictionaries (categories, governorates, units, metals)
 */

defined( 'ABSPATH' ) || exit;

function arkan_rest_snapshot( $snap ) {
	return array(
		'id'           => $snap['id'],
		'title'        => $snap['title'],
		'metal'        => $snap['metal'],
		'metal_label'  => arkan_label( 'metals', $snap['metal'], $snap['metal'] ),
		'market'       => $snap['market'],
		'market_label' => arkan_label( 'markets', $snap['market'], $snap['market'] ),
		'currency'     => $snap['currency'],
		'unit'         => $snap['unit'],
		'unit_label'   => arkan_unit_label( $snap['currency'], $snap['unit'] ),
		'image'        => arkan_product_image( $snap['metal'] ),
		'price'        => $snap['price'],
		'change'       => $snap['change'],
		'change_day'   => $snap['change_day'],
		'change_week'  => $snap['change_week'],
		'change_month' => $snap['change_month'],
		'status'       => $snap['status'],
		'status_label' => arkan_price_status_label( $snap['status'], $snap['market'] ),
		'data_type'    => $snap['data_type'],
		'verification' => $snap['verification'],
		'verification_label' => $snap['verification'] ? arkan_verification_label( $snap['verification'], $snap['market'] ) : '',
		'updated_at'   => $snap['updated_at'],
		'source'       => $snap['source_name'],
		'source_url'   => $snap['source_url'],
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'arkan/v1', '/prices', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'metal'  => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
			'market' => array( 'type' => 'string', 'enum' => array( '', 'egypt', 'international' ) ),
			'group'  => array( 'type' => 'string', 'enum' => array( '', 'global', 'local' ) ),
		),
		'callback'            => function ( WP_REST_Request $r ) {
			$insts = arkan_get_instruments( array(
				'metal'  => $r['metal'] ? array( $r['metal'] ) : array(),
				'market' => 'global' === $r['group'] ? 'international' : ( 'local' === $r['group'] ? 'egypt' : $r['market'] ),
			) );
			if ( 'local' === $r['group'] ) {
				$insts = array_values( array_filter( $insts, function ( $i ) {
					return 'fx_usd_egp' !== $i['metal'];
				} ) );
			}
			$fx = arkan_fx_rate();
			return rest_ensure_response( array(
				'items'      => array_map( function ( $i ) {
					return arkan_rest_snapshot( arkan_price_snapshot( $i ) );
				}, $insts ),
				'fx'         => $fx,
				'disclaimer' => 'الأسعار العالمية أسعار بورصة رسمية من مصدرها. أسعار السوق المحلي ينشرها فريق أركان ميتال ولا تمثل سعر تعاقد ملزم.',
			) );
		},
	) );

	register_rest_route( 'arkan/v1', '/prices/(?P<id>\d+)/history', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'from'     => array( 'type' => 'string', 'format' => 'date' ),
			'to'       => array( 'type' => 'string', 'format' => 'date' ),
			'unit'     => array( 'type' => 'string', 'enum' => array( '', 'ton', 'kg', 'gram', 'ounce' ) ),
			'currency' => array( 'type' => 'string', 'enum' => array( '', 'EGP', 'USD' ) ),
		),
		'callback'            => function ( WP_REST_Request $r ) {
			$inst = arkan_instrument_meta( (int) $r['id'] );
			if ( ! $inst || 'metal_price' !== get_post_type( $inst['id'] ) || 'publish' !== get_post_status( $inst['id'] ) ) {
				return new WP_Error( 'not_found', 'Not found', array( 'status' => 404 ) );
			}
			$to_unit = $r['unit'] ? $r['unit'] : $inst['unit'];
			$to_cur  = $r['currency'] ? $r['currency'] : $inst['currency'];
			$rows    = arkan_price_history( $inst['id'], $r['from'], $r['to'] );
			$points  = array();
			$convertible = true;
			foreach ( $rows as $row ) {
				$v = arkan_convert_price( (float) $row->price, $inst['currency'], $inst['unit'], $to_cur, $to_unit, $row->recorded_at );
				if ( null === $v ) {
					$convertible = false;
					$v           = (float) $row->price;
				}
				$points[] = array(
					't'      => gmdate( 'c', strtotime( $row->recorded_at . ' UTC' ) ),
					'v'      => round( $v, 4 ),
					'type'   => $row->data_type,
					'source' => $row->source_name,
				);
			}
			return rest_ensure_response( array(
				'instrument'  => arkan_rest_snapshot( arkan_price_snapshot( $inst ) ),
				'unit'        => $convertible ? $to_unit : $inst['unit'],
				'currency'    => $convertible ? $to_cur : $inst['currency'],
				'unit_label'  => $convertible ? arkan_unit_label( $to_cur, $to_unit ) : arkan_unit_label( $inst['currency'], $inst['unit'] ),
				'converted'   => $convertible && ( $to_unit !== $inst['unit'] || $to_cur !== $inst['currency'] ),
				'points'      => $points,
			) );
		},
	) );

	register_rest_route( 'arkan/v1', '/prices/(?P<id>\d+)/records', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'arkan_manage_prices' );
		},
		'args'                => array(
			'price'        => array( 'type' => 'number', 'required' => true ),
			'recorded_at'  => array( 'type' => 'string' ),
			'verification' => array( 'type' => 'string', 'enum' => array( 'verified', 'unverified', 'indicative' ) ),
			'note'         => array( 'type' => 'string' ),
			'source_url'   => array( 'type' => 'string', 'format' => 'uri' ),
		),
		'callback'            => function ( WP_REST_Request $r ) {
			$id = arkan_add_price_record( (int) $r['id'], array(
				'price'        => $r['price'],
				'recorded_at'  => $r['recorded_at'],
				'source_id'    => 'manual',
				'data_type'    => 'manual',
				'verification' => $r['verification'] ? $r['verification'] : 'indicative',
				'note'         => $r['note'],
				'source_url'   => $r['source_url'],
			) );
			if ( is_wp_error( $id ) ) {
				$id->add_data( array( 'status' => 400 ) );
				return $id;
			}
			arkan_audit( 'price_added_api', 'instrument', (int) $r['id'], (string) $r['price'] );
			return rest_ensure_response( array( 'id' => $id ) );
		},
	) );

	register_rest_route( 'arkan/v1', '/listings', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$args = array(
				'post_type'      => 'marketplace_listing',
				'post_status'    => 'publish',
				'posts_per_page' => min( 50, max( 1, (int) ( $r['per_page'] ?? 12 ) ) ),
				'paged'          => max( 1, (int) ( $r['page'] ?? 1 ) ),
			);
			arkan_apply_market_filters( $args, arkan_market_filters() );
			$q     = new WP_Query( $args );
			$items = array();
			foreach ( $q->posts as $p ) {
				$d       = arkan_listing_data( $p );
				$items[] = array(
					'id'          => $d['id'],
					'title'       => $d['title'],
					'url'         => $d['url'],
					'type'        => $d['type'],
					'category'    => $d['category'] ? $d['category']->name : '',
					'governorate' => $d['governorate'] ? $d['governorate']->name : '',
					'quantity'    => $d['quantity'],
					'unit'        => $d['unit'],
					'price'       => $d['price'] > 0 ? $d['price'] : null,
					'currency'    => $d['currency'],
					'negotiable'  => $d['negotiable'],
					'seller'      => $d['seller'],
					'seller_type' => $d['seller_type'],
					'verified'    => $d['verified'],
					'image'       => $d['gallery'] ? wp_get_attachment_image_url( $d['gallery'][0], 'medium' ) : null,
					'published'   => gmdate( 'c', $d['published'] ),
				);
			}
			$res = rest_ensure_response( $items );
			$res->header( 'X-WP-Total', (int) $q->found_posts );
			$res->header( 'X-WP-TotalPages', (int) $q->max_num_pages );
			return $res;
		},
	) );

	register_rest_route( 'arkan/v1', '/meta', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			return rest_ensure_response( array(
				'categories'     => arkan_term_options( 'listing_category' ),
				'governorates'   => arkan_term_options( 'governorate' ),
				'units'          => arkan_units(),
				'metals'         => arkan_metals(),
				'markets'        => arkan_markets(),
				'business_types' => arkan_business_types(),
			) );
		},
	) );
} );

/* Never leak private profile/listing meta through core REST endpoints. */
foreach ( array( 'marketplace_listing', 'trader_profile' ) as $arkan_pt ) {
	add_filter( "rest_{$arkan_pt}_query", function ( $args ) {
		if ( ! current_user_can( 'arkan_moderate' ) ) {
			$args['post_status'] = 'publish';
		}
		return $args;
	} );
}
