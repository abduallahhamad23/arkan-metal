<?php
/**
 * Price engine.
 *
 * - An "instrument" is a metal_price post (e.g. "Aluminum – LME, USD/ton").
 * - Every observed price is a row in {prefix}arkan_price_records (full history).
 * - Rows come ONLY from a configured source (API) or an authorised admin. Nothing is generated.
 * - Each row carries: source, source URL, timestamp, data type (live/updated/manual) and verification.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Sources
 * ---------------------------------------------------------------------- */

function arkan_source_defaults() {
	return array(
		'name'        => '',
		'type'        => 'json_api', // manual | json_api
		'url'         => '',         // API endpoint (never shown publicly)
		'public_url'  => '',         // Public attribution URL
		'auth_header' => '',         // e.g. "x-access-token" or "Authorization"
		'auth_value'  => '',         // secret; stored in options, never output
		'interval'    => 60,         // minutes between fetches
		'time_path'   => '',         // JSON path to the quote time (ISO 8601), e.g. "timestamps.metal"
		'enabled'     => 0,
		'is_live'     => 0,          // provider delivers real-time quotes
		'verified'    => 0,          // admin vouches for the provider
		'notes'       => '',
	);
}

/**
 * metals.dev preset for official LME prices (USD per metric ton).
 * Disabled until an API key is saved in ARKAN → Price sources.
 */
function arkan_metals_dev_source() {
	return array_merge( arkan_source_defaults(), array(
		'name'       => 'البورصات العالمية عبر metals.dev',
		'type'       => 'json_api',
		'url'        => 'https://api.metals.dev/v1/latest?api_key={key}&currency=USD&unit=mt',
		'public_url' => 'https://metals.dev',
		'interval'   => 1,
		'time_path'  => 'timestamps.metal',
		'enabled'    => 0,
		'is_live'    => 1,
		'verified'   => 1,
		'notes'      => 'أسعار بورصة لندن للمعادن الرسمية. يتطلب اشتراكًا مدفوعًا في metals.dev يشمل أسعار LME.',
	) );
}

function arkan_default_sources() {
	return array(
		'manual' => array_merge( arkan_source_defaults(), array(
			'name'     => 'تحديث إداري – أركان ميتال',
			'type'     => 'manual',
			'enabled'  => 1,
			'verified' => 1,
			'notes'    => 'أسعار السوق المحلي يدخلها فريق أركان ميتال بناءً على مدخلات سوقية موثقة.',
		) ),
		'metals_dev' => arkan_metals_dev_source(),
	);
}

function arkan_get_sources() {
	$sources = get_option( 'arkan_price_sources', array() );
	if ( ! is_array( $sources ) || ! $sources ) {
		$sources = arkan_default_sources();
	}
	foreach ( $sources as $id => $s ) {
		$sources[ $id ] = wp_parse_args( $s, arkan_source_defaults() );
	}
	return $sources;
}

function arkan_get_source( $id ) {
	$sources = arkan_get_sources();
	return $sources[ $id ] ?? null;
}

/* -------------------------------------------------------------------------
 * Instruments
 * ---------------------------------------------------------------------- */

function arkan_instrument_meta( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}
	return array(
		'id'         => $post->ID,
		'title'      => get_the_title( $post ),
		'metal'      => get_post_meta( $post->ID, '_am_metal', true ),
		'market'     => get_post_meta( $post->ID, '_am_market', true ),
		'currency'   => get_post_meta( $post->ID, '_am_currency', true ) ?: 'EGP',
		'unit'       => get_post_meta( $post->ID, '_am_unit', true ) ?: 'ton',
		'source_id'  => get_post_meta( $post->ID, '_am_source_id', true ) ?: 'manual',
		'path'       => get_post_meta( $post->ID, '_am_source_path', true ),
		'multiplier' => (float) ( get_post_meta( $post->ID, '_am_multiplier', true ) ?: 1 ),
		'invert'     => (bool) get_post_meta( $post->ID, '_am_invert', true ),
		'home'       => (bool) get_post_meta( $post->ID, '_am_home', true ),
		'order'      => (int) $post->menu_order,
	);
}

/**
 * @param array $args metal, market, home (bool).
 * @return array[] instrument meta arrays.
 */
function arkan_get_instruments( $args = array() ) {
	$meta_query = array();
	if ( ! empty( $args['metal'] ) ) {
		$meta_query[] = array( 'key' => '_am_metal', 'value' => (array) $args['metal'], 'compare' => 'IN' );
	}
	if ( ! empty( $args['market'] ) ) {
		$meta_query[] = array( 'key' => '_am_market', 'value' => $args['market'] );
	}
	if ( ! empty( $args['home'] ) ) {
		$meta_query[] = array( 'key' => '_am_home', 'value' => '1' );
	}
	$posts = get_posts( array(
		'post_type'      => 'metal_price',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
		'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return array_map( 'arkan_instrument_meta', $posts );
}

/* -------------------------------------------------------------------------
 * Records
 * ---------------------------------------------------------------------- */

function arkan_prices_table() {
	global $wpdb;
	return $wpdb->prefix . 'arkan_price_records';
}

/**
 * Insert a price observation.
 *
 * @param int   $instrument_id metal_price post ID.
 * @param array $data price (required), recorded_at (mysql UTC), source_id, data_type, verification, note.
 * @return int|WP_Error Record ID.
 */
function arkan_add_price_record( $instrument_id, $data ) {
	global $wpdb;
	$inst = arkan_instrument_meta( $instrument_id );
	if ( ! $inst || 'metal_price' !== get_post_type( $instrument_id ) ) {
		return new WP_Error( 'arkan_bad_instrument', 'مؤشر السعر غير موجود.' );
	}
	$price = isset( $data['price'] ) ? (float) $data['price'] : 0;
	if ( $price <= 0 || ! is_finite( $price ) ) {
		return new WP_Error( 'arkan_bad_price', 'قيمة السعر غير صحيحة.' );
	}
	$source_id = $data['source_id'] ?? $inst['source_id'];
	$source    = arkan_get_source( $source_id );
	if ( ! $source ) {
		return new WP_Error( 'arkan_bad_source', 'مصدر السعر غير معرّف.' );
	}
	$data_type = in_array( $data['data_type'] ?? '', array( 'live', 'updated', 'manual' ), true ) ? $data['data_type'] : 'manual';
	$verif     = in_array( $data['verification'] ?? '', array( 'verified', 'unverified', 'indicative' ), true ) ? $data['verification'] : 'indicative';
	$recorded  = ! empty( $data['recorded_at'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $data['recorded_at'] . ' UTC' ) ) : current_time( 'mysql', true );

	$ok = $wpdb->insert(
		arkan_prices_table(),
		array(
			'instrument_id' => $instrument_id,
			'price'         => $price,
			'currency'      => $inst['currency'],
			'unit'          => $inst['unit'],
			'source_id'     => $source_id,
			'source_name'   => $source['name'],
			'source_url'    => esc_url_raw( $data['source_url'] ?? $source['public_url'] ),
			'data_type'     => $data_type,
			'verification'  => $verif,
			'note'          => sanitize_text_field( $data['note'] ?? '' ),
			'recorded_at'   => $recorded,
			'created_by'    => get_current_user_id(),
			'created_at'    => current_time( 'mysql', true ),
		),
		array( '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
	);
	if ( ! $ok ) {
		return new WP_Error( 'arkan_db', 'تعذر حفظ السعر.' );
	}
	$id = (int) $wpdb->insert_id;
	wp_cache_delete( 'snap_' . $instrument_id, 'arkan' );
	do_action( 'arkan_price_recorded', $id, $instrument_id, $price );
	return $id;
}

function arkan_latest_records( $instrument_id, $limit = 2 ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare(
		'SELECT * FROM ' . arkan_prices_table() . ' WHERE instrument_id = %d ORDER BY recorded_at DESC, id DESC LIMIT %d',
		$instrument_id,
		$limit
	) );
}

function arkan_price_before( $instrument_id, $gmt_datetime ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare(
		'SELECT * FROM ' . arkan_prices_table() . ' WHERE instrument_id = %d AND recorded_at <= %s ORDER BY recorded_at DESC, id DESC LIMIT 1',
		$instrument_id,
		$gmt_datetime
	) );
}

function arkan_price_history( $instrument_id, $from = '', $to = '', $limit = 1000 ) {
	global $wpdb;
	$from = $from ? gmdate( 'Y-m-d H:i:s', strtotime( $from ) ) : gmdate( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS );
	$to   = $to ? gmdate( 'Y-m-d 23:59:59', strtotime( $to ) ) : gmdate( 'Y-m-d H:i:s' );
	return $wpdb->get_results( $wpdb->prepare(
		'SELECT id, price, currency, unit, source_name, source_url, data_type, verification, recorded_at FROM ' . arkan_prices_table() . '
		 WHERE instrument_id = %d AND recorded_at BETWEEN %s AND %s ORDER BY recorded_at ASC LIMIT %d',
		$instrument_id,
		$from,
		$to,
		$limit
	) );
}

function arkan_pct( $now, $then ) {
	if ( ! $then || (float) $then == 0.0 ) {
		return null;
	}
	return round( ( (float) $now - (float) $then ) / (float) $then * 100, 2 );
}

/**
 * Complete display snapshot for one instrument.
 * status: none | live | updated | manual | stale
 */
function arkan_price_snapshot( $instrument ) {
	$inst = is_array( $instrument ) ? $instrument : arkan_instrument_meta( $instrument );
	if ( ! $inst ) {
		return null;
	}
	$cached = wp_cache_get( 'snap_' . $inst['id'], 'arkan' );
	if ( false !== $cached ) {
		return $cached;
	}
	$rows   = arkan_latest_records( $inst['id'], 2 );
	$latest = $rows[0] ?? null;
	$snap   = array_merge( $inst, array(
		'status'      => 'none',
		'price'       => null,
		'previous'    => null,
		'change'      => null,
		'change_day'  => null,
		'change_week' => null,
		'change_month'=> null,
		'updated_at'  => null,
		'updated_ts'  => null,
		'source_name' => '',
		'source_url'  => '',
		'data_type'   => '',
		'verification'=> '',
	) );
	if ( $latest ) {
		$ts   = strtotime( $latest->recorded_at . ' UTC' );
		$prev = $rows[1] ?? null;
		$snap['price']        = (float) $latest->price;
		$snap['previous']     = $prev ? (float) $prev->price : null;
		$snap['change']       = $prev ? arkan_pct( $latest->price, $prev->price ) : null;
		$day                  = arkan_price_before( $inst['id'], gmdate( 'Y-m-d H:i:s', $ts - DAY_IN_SECONDS ) );
		$week                 = arkan_price_before( $inst['id'], gmdate( 'Y-m-d H:i:s', $ts - WEEK_IN_SECONDS ) );
		$month                = arkan_price_before( $inst['id'], gmdate( 'Y-m-d H:i:s', $ts - 30 * DAY_IN_SECONDS ) );
		$snap['change_day']   = $day ? arkan_pct( $latest->price, $day->price ) : null;
		$snap['change_week']  = $week ? arkan_pct( $latest->price, $week->price ) : null;
		$snap['change_month'] = $month ? arkan_pct( $latest->price, $month->price ) : null;
		$snap['updated_ts']   = $ts;
		$snap['updated_at']   = gmdate( 'c', $ts );
		$snap['source_name']  = $latest->source_name;
		$snap['source_url']   = $latest->source_url;
		$snap['data_type']    = $latest->data_type;
		$snap['verification'] = $latest->verification;
		$snap['status']       = $latest->data_type;

		// "Live" is only claimed when the provider is real-time AND the quote is fresh.
		if ( 'live' === $latest->data_type ) {
			$source   = arkan_get_source( $latest->source_id );
			$max_age  = $source ? max( 15, (int) $source['interval'] * 2 ) * MINUTE_IN_SECONDS : HOUR_IN_SECONDS;
			if ( ! $source || ! $source['is_live'] || ( time() - $ts ) > $max_age ) {
				$snap['status'] = 'updated';
			}
		}
		if ( ( time() - $ts ) > (int) arkan_setting( 'stale_hours' ) * HOUR_IN_SECONDS ) {
			$snap['status'] = 'stale';
		}
	}
	wp_cache_set( 'snap_' . $inst['id'], $snap, 'arkan', 5 * MINUTE_IN_SECONDS );
	return $snap;
}

/**
 * @param string $status Snapshot status.
 * @param string $market Instrument market: international prices are official exchange
 *                       prices and are never called "indicative".
 */
function arkan_price_status_label( $status, $market = '' ) {
	$map = array(
		'live'    => 'مباشر',
		'updated' => 'محدّث',
		'manual'  => 'international' === $market ? 'سعر البورصة' : 'سعر السوق المحلي',
		'stale'   => 'آخر سعر متاح',
		'none'    => 'international' === $market ? 'بانتظار ربط البورصة' : 'بانتظار مصدر بيانات',
	);
	return $map[ $status ] ?? $status;
}

function arkan_verification_label( $v, $market = '' ) {
	if ( 'international' === $market ) {
		return 'unverified' === $v ? 'غير مُراجع' : 'سعر بورصة رسمي';
	}
	$map = array(
		'verified'   => 'مصدر موثّق',
		'unverified' => 'غير مُراجع',
		'indicative' => 'سعر سوق – ليس سعر تعاقد',
	);
	return $map[ $v ] ?? $v;
}

function arkan_unit_label( $currency, $unit ) {
	$units = arkan_price_units();
	$cur   = 'EGP' === $currency ? 'جنيه' : 'دولار';
	if ( 'unit' === $unit ) {
		return $cur;
	}
	return $cur . ' / ' . ( $units[ $unit ][0] ?? $unit );
}

/* -------------------------------------------------------------------------
 * Conversion (weight units + USD/EGP using the latest FX record)
 * ---------------------------------------------------------------------- */

function arkan_fx_rate() {
	$fx = arkan_get_instruments( array( 'metal' => 'fx_usd_egp' ) );
	if ( ! $fx ) {
		return null;
	}
	$snap = arkan_price_snapshot( $fx[0] );
	return $snap && $snap['price'] ? array( 'rate' => $snap['price'], 'updated_at' => $snap['updated_at'], 'source' => $snap['source_name'] ) : null;
}

/**
 * FX rate in force at a given GMT datetime (last FX record at or before it).
 * Used for history so old points are not re-priced with today's rate.
 */
function arkan_fx_rate_at( $gmt_datetime ) {
	$fx = arkan_get_instruments( array( 'metal' => 'fx_usd_egp' ) );
	if ( ! $fx ) {
		return null;
	}
	$row = arkan_price_before( $fx[0]['id'], $gmt_datetime );
	return $row ? array( 'rate' => (float) $row->price, 'updated_at' => $row->recorded_at ) : null;
}

/**
 * @return float|null Converted price or null when conversion is impossible.
 */
function arkan_convert_price( $price, $from_cur, $from_unit, $to_cur, $to_unit, $at = "" ) {
	$units = arkan_price_units();
	if ( $from_unit !== $to_unit ) {
		$g_from = $units[ $from_unit ][1] ?? 0;
		$g_to   = $units[ $to_unit ][1] ?? 0;
		if ( ! $g_from || ! $g_to ) {
			return null;
		}
		$price = $price / $g_from * $g_to;
	}
	if ( $from_cur !== $to_cur ) {
		$fx = $at ? arkan_fx_rate_at( $at ) : arkan_fx_rate();
		if ( ! $fx || ! (float) $fx['rate'] ) {
			return null;
		}
		$price = ( 'USD' === $from_cur ) ? $price * $fx['rate'] : $price / $fx['rate'];
	}
	return $price;
}

/* -------------------------------------------------------------------------
 * API fetcher
 * ---------------------------------------------------------------------- */

function arkan_json_path( $data, $path ) {
	if ( '' === $path || null === $path ) {
		return $data;
	}
	foreach ( explode( '.', $path ) as $seg ) {
		if ( is_array( $data ) && array_key_exists( $seg, $data ) ) {
			$data = $data[ $seg ];
		} elseif ( is_object( $data ) && isset( $data->$seg ) ) {
			$data = $data->$seg;
		} else {
			return null;
		}
	}
	return $data;
}

/**
 * Fetch one JSON source and record a price for each linked instrument.
 *
 * @return array{ok:int, errors:string[]}
 */
function arkan_fetch_source( $source_id ) {
	$source = arkan_get_source( $source_id );
	$result = array( 'ok' => 0, 'errors' => array() );
	if ( ! $source || 'json_api' !== $source['type'] || ! $source['url'] ) {
		$result['errors'][] = 'المصدر غير مُعدّ كواجهة API.';
		return $result;
	}
	$headers = array( 'Accept' => 'application/json' );
	if ( $source['auth_header'] && $source['auth_value'] ) {
		$headers[ $source['auth_header'] ] = $source['auth_value'];
	}
	$url = str_replace( '{key}', rawurlencode( $source['auth_value'] ), $source['url'] );
	$res = wp_safe_remote_get( $url, array( 'timeout' => 15, 'headers' => $headers ) );
	if ( is_wp_error( $res ) ) {
		$result['errors'][] = $res->get_error_message();
	} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		$result['errors'][] = 'HTTP ' . wp_remote_retrieve_response_code( $res );
	} else {
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		$quote_at = '';
		if ( is_array( $json ) && $source['time_path'] ) {
			$t = arkan_json_path( $json, $source['time_path'] );
			$t = is_string( $t ) ? strtotime( $t ) : false;
			// Use the provider's quote time, unless it is in the future or unparseable.
			if ( $t && $t <= time() + 300 ) {
				$quote_at = gmdate( 'Y-m-d H:i:s', min( $t, time() ) );
			}
		}
		if ( ! is_array( $json ) ) {
			$result['errors'][] = 'استجابة JSON غير صالحة.';
		} elseif ( isset( $json['status'] ) && in_array( $json['status'], array( 'failure', 'error' ), true ) ) {
			// Provider-reported error (e.g. metals.dev: invalid key, quota exceeded, plan without LME).
			$result['errors'][] = trim( 'المزود رفض الطلب: ' . sanitize_text_field( (string) ( $json['error_code'] ?? '' ) ) . ' ' . sanitize_text_field( (string) ( $json['error_message'] ?? '' ) ) );
		} else {
			$posts = get_posts( array(
				'post_type'      => 'metal_price',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'meta_key'       => '_am_source_id', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $source_id,     // phpcs:ignore WordPress.DB.SlowDBQuery
			) );
			foreach ( $posts as $p ) {
				$inst = arkan_instrument_meta( $p );
				$val  = arkan_json_path( $json, $inst['path'] );
				if ( ! is_numeric( $val ) || (float) $val <= 0 ) {
					$result['errors'][] = $inst['title'] . ': المسار "' . $inst['path'] . '" لا يحتوي على قيمة رقمية.';
					continue;
				}
				$price = (float) $val;
				if ( $inst['invert'] ) {
					$price = 1 / $price;
				}
				// Round to the 4 decimals the price table stores (otherwise e.g. 2649.99999… is cut to 2649.9999).
				$price = round( $price * $inst['multiplier'], 4 );
				// Same quote as last time (market closed, provider not updated): don't store a duplicate.
				$last = arkan_latest_records( $inst['id'], 1 );
				if ( $quote_at && $last && $last[0]->recorded_at === $quote_at && abs( (float) $last[0]->price - $price ) < 0.000001 ) {
					++$result['ok'];
					continue;
				}
				$r = arkan_add_price_record( $inst['id'], array(
					'price'        => $price,
					'recorded_at'  => $quote_at,
					'source_id'    => $source_id,
					'data_type'    => $source['is_live'] ? 'live' : 'updated',
					'verification' => $source['verified'] ? 'verified' : 'unverified',
				) );
				if ( is_wp_error( $r ) ) {
					$result['errors'][] = $inst['title'] . ': ' . $r->get_error_message();
				} else {
					++$result['ok'];
				}
			}
		}
	}
	$log = (array) get_option( 'arkan_source_status', array() );
	$log[ $source_id ] = array(
		'time'   => time(),
		'ok'     => $result['ok'],
		'errors' => array_slice( $result['errors'], 0, 10 ),
	);
	update_option( 'arkan_source_status', $log, false );
	return $result;
}

/**
 * Fetch every enabled API source whose interval has passed.
 * Runs from WP-Cron and, for live prices, when visitors load the ticker (see REST /ticker),
 * so a 1-minute source stays fresh without a real server cron. A short lock stops
 * parallel visitors from spending the provider quota twice.
 */
function arkan_fetch_due_sources() {
	if ( get_transient( 'arkan_fetch_lock' ) ) {
		return;
	}
	$status = (array) get_option( 'arkan_source_status', array() );
	$due    = array();
	foreach ( arkan_get_sources() as $id => $s ) {
		if ( 'json_api' !== $s['type'] || ! $s['enabled'] || ! $s['url'] ) {
			continue;
		}
		$last = $status[ $id ]['time'] ?? 0;
		if ( time() - $last >= max( 1, (int) $s['interval'] ) * MINUTE_IN_SECONDS - 5 ) {
			$due[] = $id;
		}
	}
	if ( ! $due ) {
		return;
	}
	set_transient( 'arkan_fetch_lock', 1, 45 );
	foreach ( $due as $id ) {
		arkan_fetch_source( $id );
	}
	delete_transient( 'arkan_fetch_lock' );
}
add_action( 'arkan_fetch_prices', 'arkan_fetch_due_sources' );

/** Ticker / homepage helper: snapshots for instruments flagged for the homepage (or all Egyptian). */
function arkan_home_price_snapshots() {
	$insts = arkan_get_instruments( array( 'home' => true ) );
	if ( ! $insts ) {
		$insts = array_filter( arkan_get_instruments( array( 'market' => 'egypt' ) ), function ( $i ) {
			return 'fx_usd_egp' !== $i['metal'];
		} );
	}
	return array_values( array_map( 'arkan_price_snapshot', $insts ) );
}
