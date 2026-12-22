<?php
/**
 * Admin meta boxes for listings, trader profiles and price instruments.
 * (Native meta boxes – no ACF dependency. Field keys are ACF-compatible if a team prefers ACF UI.)
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'arkan_listing', 'بيانات العرض', 'arkan_mb_listing', 'marketplace_listing', 'normal', 'high' );
	add_meta_box( 'arkan_profile', 'بيانات التاجر', 'arkan_mb_profile', 'trader_profile', 'normal', 'high' );
	add_meta_box( 'arkan_instrument', 'إعداد مؤشر السعر', 'arkan_mb_instrument', 'metal_price', 'normal', 'high' );
	add_meta_box( 'arkan_instrument_history', 'سجل الأسعار', 'arkan_mb_instrument_history', 'metal_price', 'normal', 'default' );
} );

function arkan_mb_row( $label, $control ) {
	echo '<tr><th scope="row"><label>' . esc_html( $label ) . '</label></th><td>' . $control . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- controls are escaped by builders.
}

function arkan_mb_listing( $post ) {
	wp_nonce_field( 'arkan_mb_listing', '_am_mb_nonce' );
	$m = function ( $k ) use ( $post ) {
		return get_post_meta( $post->ID, $k, true );
	};
	echo '<table class="form-table">';
	arkan_mb_row( 'النوع', arkan_select( 'am[_am_type]', array( 'sell' => 'عرض للبيع', 'buy' => 'طلب شراء' ), $m( '_am_type' ) ) );
	arkan_mb_row( 'الكمية', '<input type="number" step="0.01" name="am[_am_quantity]" value="' . esc_attr( $m( '_am_quantity' ) ) . '"> ' . arkan_select( 'am[_am_unit]', arkan_units(), $m( '_am_unit' ) ) );
	arkan_mb_row( 'السعر', '<input type="number" step="0.01" name="am[_am_price]" value="' . esc_attr( $m( '_am_price' ) ) . '"> ' . arkan_select( 'am[_am_currency]', array( 'EGP' => 'EGP', 'USD' => 'USD' ), $m( '_am_currency' ) ) . ' <label><input type="checkbox" name="am[_am_negotiable]" value="1"' . checked( $m( '_am_negotiable' ), 1, false ) . '> قابل للتفاوض</label>' );
	arkan_mb_row( 'الحد الأدنى للطلب', '<input type="number" step="0.01" name="am[_am_min_order]" value="' . esc_attr( $m( '_am_min_order' ) ) . '">' );
	arkan_mb_row( 'الحالة', arkan_select( 'am[_am_condition]', arkan_conditions(), $m( '_am_condition' ), '', '—' ) );
	$del  = (array) $m( '_am_delivery' );
	$html = '';
	foreach ( arkan_delivery_options() as $k => $label ) {
		$html .= '<label style="margin-inline-end:12px"><input type="checkbox" name="am[_am_delivery][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $del, true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	arkan_mb_row( 'التسليم', $html );
	arkan_mb_row( 'هاتف / واتساب', '<input type="text" dir="ltr" name="am[_am_phone]" value="' . esc_attr( $m( '_am_phone' ) ) . '"> <input type="text" dir="ltr" name="am[_am_whatsapp]" value="' . esc_attr( $m( '_am_whatsapp' ) ) . '">' );
	$exp = (int) $m( '_am_expires' );
	arkan_mb_row( 'تاريخ الانتهاء', '<input type="date" name="am[_am_expires]" value="' . esc_attr( $exp ? wp_date( 'Y-m-d', $exp ) : '' ) . '">' );
	arkan_mb_row( 'عرض مميز', '<label><input type="checkbox" name="am[_am_featured]" value="1"' . checked( $m( '_am_featured' ), 1, false ) . '> يظهر في المساحات المميزة</label>' );
	if ( $m( '_am_reject_reason' ) ) {
		arkan_mb_row( 'سبب الرفض', esc_html( $m( '_am_reject_reason' ) ) );
	}
	arkan_mb_row( 'المشاهدات', esc_html( (int) $m( '_am_views' ) ) );
	echo '</table>';
}

function arkan_mb_profile( $post ) {
	wp_nonce_field( 'arkan_mb_profile', '_am_mb_nonce' );
	$m = function ( $k ) use ( $post ) {
		return get_post_meta( $post->ID, $k, true );
	};
	$uid = (int) $m( '_am_user_id' );
	echo '<table class="form-table">';
	arkan_mb_row( 'حساب المستخدم', $uid ? '<a href="' . esc_url( get_edit_user_link( $uid ) ) . '">' . esc_html( get_the_author_meta( 'user_email', $uid ) ) . '</a> — ' . arkan_status_badge( arkan_account_status( $uid ) ) : '—' );
	arkan_mb_row( 'النشاط', arkan_select( 'am[_am_business_type]', arkan_business_type_choices( $m( '_am_business_type' ) ), $m( '_am_business_type' ) ) );
	arkan_mb_row( 'المسؤول', '<input type="text" name="am[_am_contact_name]" value="' . esc_attr( $m( '_am_contact_name' ) ) . '">' );
	arkan_mb_row( 'موبايل / واتساب', '<input type="text" dir="ltr" name="am[_am_phone]" value="' . esc_attr( $m( '_am_phone' ) ) . '"> <input type="text" dir="ltr" name="am[_am_whatsapp]" value="' . esc_attr( $m( '_am_whatsapp' ) ) . '">' );
	arkan_mb_row( 'بريد التواصل', '<input type="email" dir="ltr" name="am[_am_email]" value="' . esc_attr( $m( '_am_email' ) ) . '">' );
	arkan_mb_row( 'السجل التجاري (خاص)', '<input type="text" dir="ltr" name="am[_am_cr_number]" value="' . esc_attr( $m( '_am_cr_number' ) ) . '"> البطاقة الضريبية: ' . esc_html( $m( '_am_tax_card' ) ?: '—' ) );
	if ( current_user_can( 'arkan_moderate' ) ) {
		arkan_mb_row( 'التوثيق', '<label><input type="checkbox" name="am[_am_verified]" value="1"' . checked( $m( '_am_verified' ), 1, false ) . '> تاجر موثّق</label>' . ( $m( '_am_verification_requested' ) ? ' <strong style="color:#b26a00">— يوجد طلب توثيق معلّق</strong>' : '' ) );
	}
	echo '</table>';
}

function arkan_mb_instrument( $post ) {
	wp_nonce_field( 'arkan_mb_instrument', '_am_mb_nonce' );
	$i       = arkan_instrument_meta( $post );
	$sources = array();
	foreach ( arkan_get_sources() as $id => $s ) {
		$sources[ $id ] = $s['name'] . ( 'manual' === $s['type'] ? ' (يدوي)' : ' (API)' );
	}
	$units = array();
	foreach ( arkan_price_units() as $k => $u ) {
		$units[ $k ] = $u[0];
	}
	echo '<table class="form-table">';
	arkan_mb_row( 'المعدن', arkan_select( 'am[_am_metal]', arkan_metals(), $i['metal'] ) );
	arkan_mb_row( 'السوق', arkan_select( 'am[_am_market]', arkan_markets(), $i['market'] ) );
	arkan_mb_row( 'العملة / الوحدة', arkan_select( 'am[_am_currency]', array( 'EGP' => 'EGP', 'USD' => 'USD' ), $i['currency'] ) . ' ' . arkan_select( 'am[_am_unit]', $units, $i['unit'] ) );
	arkan_mb_row( 'مصدر البيانات', arkan_select( 'am[_am_source_id]', $sources, $i['source_id'] ) );
	arkan_mb_row( 'مسار القيمة في JSON', '<input type="text" dir="ltr" class="regular-text" name="am[_am_source_path]" value="' . esc_attr( $i['path'] ) . '" placeholder="rates.XAU"><p class="description">لمصادر API فقط. مثال: <code>data.aluminum.price</code></p>' );
	arkan_mb_row( 'معامل التحويل', '<input type="number" step="any" name="am[_am_multiplier]" value="' . esc_attr( $i['multiplier'] ) . '"> <label><input type="checkbox" name="am[_am_invert]" value="1"' . checked( $i['invert'], true, false ) . '> عكس القيمة (1 ÷ القيمة)</label><p class="description">يُطبق على قيمة الـ API قبل الحفظ (مثلًا تحويل من أونصة إلى طن).</p>' );
	arkan_mb_row( 'الصفحة الرئيسية', '<label><input type="checkbox" name="am[_am_home]" value="1"' . checked( $i['home'], true, false ) . '> عرض في بطاقات الأسعار وشريط الأسعار</label>' );
	echo '</table>';
}

function arkan_mb_instrument_history( $post ) {
	$rows = arkan_latest_records( $post->ID, 15 );
	echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=arkan-prices&instrument=' . $post->ID ) ) . '">+ إضافة سعر</a></p>';
	if ( ! $rows ) {
		echo '<p>لا توجد أسعار مسجلة لهذا المؤشر. لن يظهر أي سعر في الموقع حتى يُضاف سعر يدويًا أو يُربط مصدر API.</p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>السعر</th><th>التاريخ</th><th>النوع</th><th>التحقق</th><th>المصدر</th><th>ملاحظة</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( arkan_number( $r->price, 2 ) . ' ' . $r->currency . '/' . $r->unit ) . '</td><td>' . esc_html( get_date_from_gmt( $r->recorded_at, 'Y-m-d H:i' ) ) . '</td><td>' . esc_html( $r->data_type ) . '</td><td>' . esc_html( arkan_verification_label( $r->verification ) ) . '</td><td>' . esc_html( $r->source_name ) . '</td><td>' . esc_html( $r->note ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	$map = array(
		'marketplace_listing' => 'arkan_mb_listing',
		'trader_profile'      => 'arkan_mb_profile',
		'metal_price'         => 'arkan_mb_instrument',
	);
	if ( ! isset( $map[ $post->post_type ], $_POST['_am_mb_nonce'], $_POST['am'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( $_POST['_am_mb_nonce'] ), $map[ $post->post_type ] ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in = (array) wp_unslash( $_POST['am'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised per key below.

	$text    = array( '_am_type', '_am_unit', '_am_currency', '_am_condition', '_am_phone', '_am_whatsapp', '_am_business_type', '_am_contact_name', '_am_cr_number', '_am_metal', '_am_market', '_am_source_id', '_am_source_path' );
	$numbers = array( '_am_quantity', '_am_price', '_am_min_order', '_am_multiplier' );
	$bools   = array(
		'marketplace_listing' => array( '_am_negotiable', '_am_featured' ),
		'trader_profile'      => current_user_can( 'arkan_moderate' ) ? array( '_am_verified' ) : array(),
		'metal_price'         => array( '_am_invert', '_am_home' ),
	);
	foreach ( $text as $k ) {
		if ( isset( $in[ $k ] ) ) {
			update_post_meta( $post_id, $k, sanitize_text_field( $in[ $k ] ) );
		}
	}
	foreach ( $numbers as $k ) {
		if ( isset( $in[ $k ] ) ) {
			update_post_meta( $post_id, $k, (float) $in[ $k ] );
		}
	}
	foreach ( $bools[ $post->post_type ] as $k ) {
		$was = (int) get_post_meta( $post_id, $k, true );
		$now = empty( $in[ $k ] ) ? 0 : 1;
		update_post_meta( $post_id, $k, $now );
		if ( '_am_verified' === $k && $was !== $now ) {
			arkan_sync_seller_verified( $post_id );
			arkan_audit( $now ? 'trader_verify' : 'trader_unverify', 'profile', $post_id );
		}
	}
	if ( isset( $in['_am_email'] ) ) {
		update_post_meta( $post_id, '_am_email', sanitize_email( $in['_am_email'] ) );
	}
	if ( 'marketplace_listing' === $post->post_type ) {
		$del = array_values( array_intersect( (array) ( $in['_am_delivery'] ?? array() ), array_keys( arkan_delivery_options() ) ) );
		update_post_meta( $post_id, '_am_delivery', $del );
		if ( ! empty( $in['_am_expires'] ) ) {
			update_post_meta( $post_id, '_am_expires', strtotime( sanitize_text_field( $in['_am_expires'] ) . ' 23:59:59' ) );
		}
	}
	if ( 'metal_price' === $post->post_type ) {
		wp_cache_delete( 'snap_' . $post_id, 'arkan' );
		arkan_audit( 'instrument_saved', 'instrument', $post_id );
	}
}, 10, 2 );

/* Notify authors when moderators change a listing status from the native editor. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ! is_admin() || ! empty( $GLOBALS['arkan_moderating'] ) || $new === $old ) {
		return;
	}
	if ( 'marketplace_listing' === $post->post_type && 'pending' === $old && 'publish' === $new ) {
		if ( ! get_post_meta( $post->ID, '_am_expires', true ) ) {
			update_post_meta( $post->ID, '_am_expires', time() + (int) arkan_setting( 'listing_days' ) * DAY_IN_SECONDS );
		}
		arkan_notify( (int) $post->post_author, 'تمت الموافقة على عرضك ونشره: ' . $post->post_title, get_permalink( $post ) );
		arkan_audit( 'listing_approve', 'listing', $post->ID, 'editor' );
	}
}, 10, 3 );

/* Custom statuses in the classic/Gutenberg status dropdown for moderators. */
add_filter( 'display_post_states', function ( $states, $post ) {
	$labels = arkan_statuses();
	if ( 0 === strpos( $post->post_status, 'am_' ) && isset( $labels[ $post->post_status ] ) && get_query_var( 'post_status' ) !== $post->post_status ) {
		$states[] = $labels[ $post->post_status ];
	}
	return $states;
}, 10, 2 );
