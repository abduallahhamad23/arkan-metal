<?php
/**
 * Admin back-office: overview, moderation, prices, sources, reports, messages, audit log, settings.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'أركان ميتال', 'أركان ميتال', 'arkan_access_admin', 'arkan', 'arkan_admin_overview', 'dashicons-chart-area', 3 );
	add_submenu_page( 'arkan', 'نظرة عامة', 'نظرة عامة', 'arkan_access_admin', 'arkan', 'arkan_admin_overview' );
	add_submenu_page( 'arkan', 'الإشراف والاعتماد', 'الإشراف والاعتماد', 'arkan_moderate', 'arkan-moderation', 'arkan_admin_moderation' );
	add_submenu_page( 'arkan', 'تحديث الأسعار', 'تحديث الأسعار', 'arkan_manage_prices', 'arkan-prices', 'arkan_admin_prices' );
	add_submenu_page( 'arkan', 'مصادر الأسعار', 'مصادر الأسعار', 'arkan_manage_prices', 'arkan-sources', 'arkan_admin_sources' );
	add_submenu_page( 'arkan', 'البلاغات', 'البلاغات', 'arkan_moderate', 'arkan-reports', 'arkan_admin_reports' );
	add_submenu_page( 'arkan', 'رسائل التواصل', 'رسائل التواصل', 'arkan_manage_settings', 'arkan-messages', 'arkan_admin_messages' );
	add_submenu_page( 'arkan', 'سجل العمليات', 'سجل العمليات', 'arkan_manage_settings', 'arkan-audit', 'arkan_admin_audit' );
	add_submenu_page( 'arkan', 'الإعدادات', 'الإعدادات', 'arkan_manage_settings', 'arkan-settings', 'arkan_admin_settings' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	wp_enqueue_style( 'arkan-admin', ARKAN_URL . 'assets/admin.css', array(), ARKAN_VERSION );
} );

function arkan_admin_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$m = isset( $_GET['am_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['am_notice'] ) ) : '';
	if ( $m ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type = ( isset( $_GET['am_err'] ) ) ? 'error' : 'success';
		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $m ) . '</p></div>';
	}
}

function arkan_admin_back( $notice, $error = false, $url = '' ) {
	$url = $url ? $url : remove_query_arg( array( 'am_notice', 'am_err' ), wp_get_referer() );
	$url = add_query_arg( 'am_notice', rawurlencode( $notice ), $url );
	if ( $error ) {
		$url = add_query_arg( 'am_err', 1, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

function arkan_admin_action_url( $action, $args ) {
	return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) ), $action );
}

/* -------------------------------------------------------------------------
 * Overview
 * ---------------------------------------------------------------------- */

function arkan_admin_overview() {
	global $wpdb;
	$pending_listings = (int) wp_count_posts( 'marketplace_listing' )->pending;
	$active_listings  = (int) wp_count_posts( 'marketplace_listing' )->publish;
	$pending_traders  = count( get_users( array( 'role' => 'arkan_trader', 'meta_key' => 'am_account_status', 'meta_value' => 'pending', 'fields' => 'ID' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$traders          = count( get_users( array( 'role' => 'arkan_trader', 'fields' => 'ID' ) ) );
	$open_reports     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}arkan_reports WHERE status = 'open'" );
	$verify_requests  = count( get_posts( array( 'post_type' => 'trader_profile', 'post_status' => 'any', 'meta_key' => '_am_verification_requested', 'fields' => 'ids', 'posts_per_page' => -1 ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$no_price         = 0;
	$stale            = 0;
	foreach ( arkan_get_instruments() as $i ) {
		$s = arkan_price_snapshot( $i );
		if ( 'none' === $s['status'] ) {
			++$no_price;
		} elseif ( 'stale' === $s['status'] ) {
			++$stale;
		}
	}
	$cards = array(
		array( 'عروض بانتظار المراجعة', $pending_listings, 'admin.php?page=arkan-moderation', $pending_listings ),
		array( 'تجار بانتظار الاعتماد', $pending_traders, 'admin.php?page=arkan-moderation&tab=traders', $pending_traders ),
		array( 'طلبات توثيق', $verify_requests, 'admin.php?page=arkan-moderation&tab=traders', $verify_requests ),
		array( 'بلاغات مفتوحة', $open_reports, 'admin.php?page=arkan-reports', $open_reports ),
		array( 'مؤشرات بدون سعر', $no_price, 'admin.php?page=arkan-prices', $no_price ),
		array( 'أسعار قديمة', $stale, 'admin.php?page=arkan-prices', $stale ),
		array( 'عروض نشطة', $active_listings, 'edit.php?post_type=marketplace_listing', 0 ),
		array( 'إجمالي التجار', $traders, 'edit.php?post_type=trader_profile', 0 ),
	);
	echo '<div class="wrap arkan-admin"><h1>أركان ميتال – نظرة عامة</h1><div class="am-admin-cards">';
	foreach ( $cards as $c ) {
		if ( ( str_contains( $c[2], 'prices' ) && ! current_user_can( 'arkan_manage_prices' ) ) || ( ! str_contains( $c[2], 'prices' ) && ! current_user_can( 'arkan_moderate' ) ) ) {
			continue;
		}
		echo '<a class="am-admin-card' . ( $c[3] ? ' is-alert' : '' ) . '" href="' . esc_url( admin_url( $c[2] ) ) . '"><strong>' . esc_html( number_format_i18n( $c[1] ) ) . '</strong><span>' . esc_html( $c[0] ) . '</span></a>';
	}
	echo '</div>';
	if ( current_user_can( 'arkan_manage_settings' ) ) {
		$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}arkan_audit_log ORDER BY id DESC LIMIT 10" );
		echo '<h2>آخر العمليات الإدارية</h2>';
		arkan_admin_audit_table( $rows );
	}
	echo '</div>';
}

/* -------------------------------------------------------------------------
 * Moderation
 * ---------------------------------------------------------------------- */

function arkan_admin_moderation() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$tab    = isset( $_GET['tab'] ) && 'traders' === $_GET['tab'] ? 'traders' : 'listings';
	$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'pending';
	// phpcs:enable
	echo '<div class="wrap arkan-admin"><h1>الإشراف والاعتماد</h1>';
	arkan_admin_notice();
	echo '<nav class="nav-tab-wrapper"><a class="nav-tab' . ( 'listings' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=arkan-moderation' ) ) . '">عروض السوق</a>'
		. '<a class="nav-tab' . ( 'traders' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=arkan-moderation&tab=traders' ) ) . '">التجار</a></nav>';

	if ( 'listings' === $tab ) {
		$filters = array( 'pending' => 'قيد المراجعة', 'publish' => 'معتمد', 'am_rejected' => 'مرفوض', 'am_expired' => 'منتهي', 'am_paused' => 'موقوف' );
		if ( ! isset( $filters[ $status ] ) ) {
			$status = 'pending';
		}
		echo '<ul class="subsubsub">';
		foreach ( $filters as $k => $label ) {
			echo '<li><a ' . ( $k === $status ? 'class="current" ' : '' ) . 'href="' . esc_url( admin_url( 'admin.php?page=arkan-moderation&status=' . $k ) ) . '">' . esc_html( $label ) . ' <span class="count">(' . (int) ( wp_count_posts( 'marketplace_listing' )->$k ?? 0 ) . ')</span></a> | </li>';
		}
		echo '</ul><br class="clear">';
		$posts = get_posts( array( 'post_type' => 'marketplace_listing', 'post_status' => $status, 'posts_per_page' => 50 ) );
		echo '<table class="widefat striped am-mod-table"><thead><tr><th>العرض</th><th>التاجر</th><th>التفاصيل</th><th>التاريخ</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>';
		if ( ! $posts ) {
			echo '<tr><td colspan="6">لا توجد عروض.</td></tr>';
		}
		foreach ( $posts as $p ) {
			$d = arkan_listing_data( $p );
			echo '<tr><td><strong><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( $d['title'] ) . '</a></strong><br><a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">معاينة</a>'
				. ( $d['gallery'] ? '<br>' . wp_get_attachment_image( $d['gallery'][0], array( 80, 60 ) ) : '' ) . '</td>';
			echo '<td>' . esc_html( $d['seller'] ) . ( $d['verified'] ? ' ✓' : '' ) . '<br><small>' . esc_html( $d['seller_type'] ) . '</small></td>';
			echo '<td>' . ( 'buy' === $d['type'] ? 'طلب شراء' : 'عرض بيع' ) . ' · ' . esc_html( $d['category'] ? $d['category']->name : '—' ) . '<br>' . esc_html( arkan_number( $d['quantity'] ) . ' ' . arkan_label( 'units', $d['unit'] ) ) . ' · ' . wp_kses_post( arkan_listing_price_html( $d ) ) . '<br>' . esc_html( $d['governorate'] ? $d['governorate']->name : '' ) . '</td>';
			echo '<td>' . esc_html( get_the_date( 'Y-m-d H:i', $p ) ) . '</td><td>' . wp_kses_post( arkan_status_badge( $p->post_status ) ) . ( $d['featured'] ? ' ★' : '' ) . '</td><td class="am-actions">';
			if ( 'publish' !== $p->post_status ) {
				echo '<a class="button button-primary" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_moderate', array( 'object' => 'listing', 'id' => $p->ID, 'decision' => 'approve' ) ) ) . '">اعتماد</a> ';
			}
			if ( 'am_rejected' !== $p->post_status ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="am-inline-form">' . wp_nonce_field( 'arkan_admin_moderate', '_wpnonce', true, false )
					. '<input type="hidden" name="action" value="arkan_admin_moderate"><input type="hidden" name="object" value="listing"><input type="hidden" name="id" value="' . esc_attr( $p->ID ) . '"><input type="hidden" name="decision" value="reject">'
					. '<input type="text" name="reason" placeholder="سبب الرفض" required> <button class="button">رفض</button></form> ';
			}
			echo '<a class="button" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_moderate', array( 'object' => 'listing', 'id' => $p->ID, 'decision' => $d['featured'] ? 'unfeature' : 'feature' ) ) ) . '">' . ( $d['featured'] ? 'إلغاء التمييز' : 'تمييز' ) . '</a>';
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	} else {
		$filters = array( 'pending' => 'بانتظار الاعتماد', 'verify' => 'طلبات التوثيق', 'approved' => 'معتمد', 'rejected' => 'مرفوض', 'suspended' => 'معلّق' );
		if ( ! isset( $filters[ $status ] ) ) {
			$status = 'pending';
		}
		echo '<ul class="subsubsub">';
		foreach ( $filters as $k => $label ) {
			echo '<li><a ' . ( $k === $status ? 'class="current" ' : '' ) . 'href="' . esc_url( admin_url( 'admin.php?page=arkan-moderation&tab=traders&status=' . $k ) ) . '">' . esc_html( $label ) . '</a> | </li>';
		}
		echo '</ul><br class="clear">';
		if ( 'verify' === $status ) {
			$pids  = get_posts( array( 'post_type' => 'trader_profile', 'post_status' => 'any', 'meta_key' => '_am_verification_requested', 'fields' => 'ids', 'posts_per_page' => 100 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$users = array_filter( array_map( function ( $pid ) {
				return get_userdata( (int) get_post_meta( $pid, '_am_user_id', true ) );
			}, $pids ) );
		} else {
			$users = get_users( array( 'role' => 'arkan_trader', 'meta_key' => 'am_account_status', 'meta_value' => $status, 'number' => 100, 'orderby' => 'registered', 'order' => 'DESC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		echo '<table class="widefat striped am-mod-table"><thead><tr><th>النشاط</th><th>المسؤول</th><th>التواصل</th><th>السجل التجاري</th><th>التسجيل</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>';
		if ( ! $users ) {
			echo '<tr><td colspan="7">لا يوجد تجار.</td></tr>';
		}
		foreach ( $users as $u ) {
			$pid = arkan_user_profile_id( $u->ID );
			$st  = arkan_account_status( $u->ID );
			echo '<tr><td><strong>' . ( $pid ? '<a href="' . esc_url( get_edit_post_link( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a>' : '—' ) . '</strong><br><small>' . esc_html( $pid ? arkan_label( 'business_types', get_post_meta( $pid, '_am_business_type', true ) ) : '' ) . '</small>' . ( $pid && arkan_is_verified_profile( $pid ) ? ' <span class="am-status am-status--approved">موثّق</span>' : '' ) . '</td>';
			echo '<td>' . esc_html( $u->display_name ) . '</td>';
			echo '<td dir="ltr">' . esc_html( $u->user_email ) . '<br>' . esc_html( $pid ? get_post_meta( $pid, '_am_phone', true ) : '' ) . '</td>';
			echo '<td dir="ltr">' . esc_html( $pid ? ( get_post_meta( $pid, '_am_cr_number', true ) ?: '—' ) : '—' ) . ( $pid && get_post_meta( $pid, '_am_tax_card', true ) ? '<br>Tax: ' . esc_html( get_post_meta( $pid, '_am_tax_card', true ) ) : '' ) . '</td>';
			echo '<td>' . esc_html( wp_date( 'Y-m-d', strtotime( $u->user_registered ) ) ) . '</td><td>' . wp_kses_post( arkan_status_badge( $st ) ) . '</td><td class="am-actions">';
			$btn = function ( $decision, $label, $primary = false ) use ( $u ) {
				echo '<a class="button' . ( $primary ? ' button-primary' : '' ) . '" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_moderate', array( 'object' => 'trader', 'id' => $u->ID, 'decision' => $decision ) ) ) . '"' . ( in_array( $decision, array( 'suspend', 'reject' ), true ) ? ' onclick="return confirm(\'تأكيد؟\')"' : '' ) . '>' . esc_html( $label ) . '</a> ';
			};
			if ( in_array( $st, array( 'pending', 'rejected' ), true ) ) {
				$btn( 'approve', 'اعتماد', true );
			}
			if ( 'pending' === $st ) {
				$btn( 'reject', 'رفض' );
			}
			if ( $pid ) {
				arkan_is_verified_profile( $pid ) ? $btn( 'unverify', 'إلغاء التوثيق' ) : $btn( 'verify', 'توثيق' );
			}
			'suspended' === $st ? $btn( 'unsuspend', 'إلغاء التعليق' ) : $btn( 'suspend', 'تعليق الحساب' );
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

function arkan_admin_handle_moderate() {
	$r = wp_unslash( $_REQUEST ); // phpcs:ignore WordPress.Security.NonceVerification
	check_admin_referer( 'arkan_admin_moderate' );
	if ( ! current_user_can( 'arkan_moderate' ) ) {
		wp_die( 'forbidden', 403 );
	}
	$id       = absint( $r['id'] ?? 0 );
	$decision = sanitize_key( $r['decision'] ?? '' );
	$reason   = sanitize_text_field( $r['reason'] ?? '' );
	$ok       = 'trader' === ( $r['object'] ?? '' ) ? arkan_moderate_trader( $id, $decision, $reason ) : arkan_moderate_listing( $id, $decision, $reason );
	arkan_admin_back( $ok ? 'تم تنفيذ الإجراء.' : 'تعذر تنفيذ الإجراء.', ! $ok );
}
add_action( 'admin_post_arkan_admin_moderate', 'arkan_admin_handle_moderate' );

/* Quick approve/reject row actions in the native listing table. */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'marketplace_listing' === $post->post_type && current_user_can( 'arkan_moderate' ) && 'publish' !== $post->post_status ) {
		$actions['am_approve'] = '<a href="' . esc_url( arkan_admin_action_url( 'arkan_admin_moderate', array( 'object' => 'listing', 'id' => $post->ID, 'decision' => 'approve' ) ) ) . '">اعتماد</a>';
	}
	return $actions;
}, 10, 2 );

/* Pending counters in the menu. */
add_action( 'admin_menu', function () {
	global $menu;
	if ( ! current_user_can( 'arkan_moderate' ) ) {
		return;
	}
	$n = (int) wp_count_posts( 'marketplace_listing' )->pending + (int) wp_count_posts( 'trader_profile' )->pending;
	if ( $n ) {
		foreach ( $menu as $k => $item ) {
			if ( 'arkan' === $item[2] ) {
				$menu[ $k ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $n . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}
}, 99 );

/* -------------------------------------------------------------------------
 * Prices
 * ---------------------------------------------------------------------- */

function arkan_admin_prices() {
	global $wpdb;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$focus = isset( $_GET['instrument'] ) ? absint( $_GET['instrument'] ) : 0;
	echo '<div class="wrap arkan-admin"><h1>تحديث أسعار المعادن <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=metal_price' ) ) . '">مؤشر جديد</a></h1>';
	arkan_admin_notice();
	echo '<div class="notice notice-info"><p><strong>سياسة الأسعار:</strong> لا يتم توليد أي سعر تلقائيًا. السعر الذي تدخله هنا يظهر للزوار مع وقت التحديث والمصدر (أسعار السوق المحلي توصف بأنها ليست سعر تعاقد؛ أسعار البورصة العالمية لا توصف بأنها استرشادية)، ولا يُعرض كسعر "مباشر" إلا إذا جاء من مصدر API فوري مفعّل.</p></div>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'arkan_admin_prices_bulk', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="arkan_admin_prices_bulk">';
	echo '<table class="widefat striped am-price-admin"><thead><tr><th>المؤشر</th><th>المصدر</th><th>آخر سعر</th><th>آخر تحديث</th><th>الحالة</th><th>سعر جديد</th><th>التحقق</th><th>رابط المصدر / ملاحظة</th></tr></thead><tbody>';
	foreach ( arkan_get_instruments() as $i ) {
		$s   = arkan_price_snapshot( $i );
		$src = arkan_get_source( $i['source_id'] );
		echo '<tr' . ( $focus === $i['id'] ? ' class="am-focus"' : '' ) . '><td><strong><a href="' . esc_url( get_edit_post_link( $i['id'] ) ) . '">' . esc_html( $i['title'] ) . '</a></strong><br><small>' . esc_html( arkan_unit_label( $i['currency'], $i['unit'] ) ) . '</small></td>';
		echo '<td>' . esc_html( $src ? $src['name'] : '—' ) . '</td>';
		echo '<td>' . ( null !== $s['price'] ? esc_html( arkan_number( $s['price'], 2 ) ) : '—' ) . '</td>';
		echo '<td>' . ( $s['updated_ts'] ? esc_html( wp_date( 'Y-m-d H:i', $s['updated_ts'] ) ) : '—' ) . '</td>';
		echo '<td>' . esc_html( arkan_price_status_label( $s['status'], $s['market'] ) ) . '</td>';
		echo '<td><input type="number" step="any" min="0" name="price[' . (int) $i['id'] . ']" style="width:120px" dir="ltr"></td>';
		echo '<td>' . arkan_select( 'verification[' . (int) $i['id'] . ']', array( 'indicative' => 'سعر سوق', 'verified' => 'موثّق من مصدر' ), 'indicative' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<td><input type="url" name="source_url[' . (int) $i['id'] . ']" placeholder="https://" dir="ltr" style="width:160px"> <input type="text" name="note[' . (int) $i['id'] . ']" placeholder="ملاحظة" style="width:140px"></td></tr>';
	}
	echo '</tbody></table><p><label>وقت السعر: <input type="datetime-local" name="recorded_at" value="' . esc_attr( wp_date( 'Y-m-d\TH:i' ) ) . '"></label> ';
	submit_button( 'حفظ الأسعار المدخلة', 'primary', 'submit', false );
	echo '</p></form>';

	$rows = $wpdb->get_results( 'SELECT r.*, p.post_title FROM ' . arkan_prices_table() . " r LEFT JOIN {$wpdb->posts} p ON p.ID = r.instrument_id ORDER BY r.id DESC LIMIT 30" );
	echo '<h2>آخر السجلات</h2><table class="widefat striped"><thead><tr><th>المؤشر</th><th>السعر</th><th>وقت السعر</th><th>النوع</th><th>التحقق</th><th>المصدر</th><th>بواسطة</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( $r->post_title ) . '</td><td dir="ltr">' . esc_html( arkan_number( $r->price, 2 ) . ' ' . $r->currency . '/' . $r->unit ) . '</td><td>' . esc_html( get_date_from_gmt( $r->recorded_at, 'Y-m-d H:i' ) ) . '</td><td>' . esc_html( $r->data_type ) . '</td><td>' . esc_html( arkan_verification_label( $r->verification ) ) . '</td><td>' . esc_html( $r->source_name ) . '</td><td>' . esc_html( $r->created_by ? get_the_author_meta( 'display_name', $r->created_by ) : 'cron' ) . '</td>';
		echo '<td><a class="am-danger" onclick="return confirm(\'حذف هذا السجل؟\')" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_price_delete', array( 'id' => $r->id ) ) ) . '">حذف</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action( 'admin_post_arkan_admin_prices_bulk', function () {
	check_admin_referer( 'arkan_admin_prices_bulk' );
	if ( ! current_user_can( 'arkan_manage_prices' ) ) {
		wp_die( 'forbidden', 403 );
	}
	$p        = wp_unslash( $_POST );
	$local    = sanitize_text_field( $p['recorded_at'] ?? '' );
	$recorded = $local ? get_gmt_from_date( str_replace( 'T', ' ', $local ) . ':00' ) : current_time( 'mysql', true );
	if ( strtotime( $recorded . ' UTC' ) > time() + 300 ) {
		arkan_admin_back( 'لا يمكن تسجيل سعر بتاريخ مستقبلي.', true );
	}
	$count = 0;
	$errs  = array();
	foreach ( (array) ( $p['price'] ?? array() ) as $id => $val ) {
		if ( '' === trim( (string) $val ) ) {
			continue;
		}
		$res = arkan_add_price_record( absint( $id ), array(
			'price'        => (float) $val,
			'recorded_at'  => $recorded,
			'source_id'    => 'manual',
			'data_type'    => 'manual',
			'verification' => sanitize_key( $p['verification'][ $id ] ?? 'indicative' ),
			'source_url'   => esc_url_raw( $p['source_url'][ $id ] ?? '' ),
			'note'         => sanitize_text_field( $p['note'][ $id ] ?? '' ),
		) );
		if ( is_wp_error( $res ) ) {
			$errs[] = get_the_title( absint( $id ) ) . ': ' . $res->get_error_message();
		} else {
			++$count;
			arkan_audit( 'price_added', 'instrument', absint( $id ), (string) $val );
		}
	}
	arkan_admin_back( sprintf( 'تم حفظ %d سعر.', $count ) . ( $errs ? ' ' . implode( ' | ', $errs ) : '' ), (bool) $errs );
} );

add_action( 'admin_post_arkan_admin_price_delete', function () {
	check_admin_referer( 'arkan_admin_price_delete' );
	if ( ! current_user_can( 'arkan_manage_prices' ) ) {
		wp_die( 'forbidden', 403 );
	}
	global $wpdb;
	$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . arkan_prices_table() . ' WHERE id = %d', $id ) );
	if ( $row ) {
		$wpdb->delete( arkan_prices_table(), array( 'id' => $id ), array( '%d' ) );
		wp_cache_delete( 'snap_' . $row->instrument_id, 'arkan' );
		arkan_audit( 'price_deleted', 'instrument', $row->instrument_id, wp_json_encode( $row ) );
	}
	arkan_admin_back( 'تم حذف السجل.' );
} );

/* -------------------------------------------------------------------------
 * Sources
 * ---------------------------------------------------------------------- */

function arkan_admin_sources() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$edit    = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : '';
	$sources = arkan_get_sources();
	$status  = (array) get_option( 'arkan_source_status', array() );
	echo '<div class="wrap arkan-admin"><h1>مصادر بيانات الأسعار</h1>';
	arkan_admin_notice();
	echo '<p>اربط مزودي بيانات المعادن وأسعار الصرف (JSON API). يتم الجلب تلقائيًا كل 15 دقيقة حسب الفاصل الزمني لكل مصدر. راجع <code>docs/API-INTEGRATION.md</code> لأمثلة الإعداد.</p>';
	echo '<table class="widefat striped"><thead><tr><th>المصدر</th><th>النوع</th><th>الحالة</th><th>فوري؟</th><th>موثّق؟</th><th>آخر جلب</th><th>إجراءات</th></tr></thead><tbody>';
	foreach ( $sources as $id => $s ) {
		$st = $status[ $id ] ?? null;
		echo '<tr><td><strong>' . esc_html( $s['name'] ) . '</strong><br><code>' . esc_html( $id ) . '</code></td><td>' . ( 'manual' === $s['type'] ? 'يدوي' : 'JSON API' ) . '</td><td>' . ( $s['enabled'] ? 'مفعّل' : 'متوقف' ) . '</td><td>' . ( $s['is_live'] ? 'نعم' : 'لا' ) . '</td><td>' . ( $s['verified'] ? 'نعم' : 'لا' ) . '</td>';
		echo '<td>' . ( $st ? esc_html( wp_date( 'Y-m-d H:i', $st['time'] ) . ' — ' . $st['ok'] . ' سعر' ) . ( $st['errors'] ? '<br><small class="am-danger">' . esc_html( implode( ' | ', $st['errors'] ) ) . '</small>' : '' ) : '—' ) . '</td><td>';
		echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=arkan-sources&edit=' . $id ) ) . '">تعديل</a> ';
		if ( 'json_api' === $s['type'] ) {
			echo '<a class="button" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_source_fetch', array( 'id' => $id ) ) ) . '">جلب الآن</a> ';
		}
		if ( 'manual' !== $id ) {
			echo '<a class="button am-danger" onclick="return confirm(\'حذف المصدر؟\')" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_source_delete', array( 'id' => $id ) ) ) . '">حذف</a>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	$s = $edit && isset( $sources[ $edit ] ) ? $sources[ $edit ] : arkan_source_defaults();
	echo '<h2>' . ( $edit ? 'تعديل المصدر' : 'إضافة مصدر API' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'arkan_admin_source_save', '_wpnonce', true, false );
	echo '<input type="hidden" name="action" value="arkan_admin_source_save"><table class="form-table">';
	arkan_mb_row( 'المعرّف', $edit ? '<code>' . esc_html( $edit ) . '</code><input type="hidden" name="id" value="' . esc_attr( $edit ) . '">' : '<input type="text" name="id" required pattern="[a-z0-9_]+" dir="ltr" placeholder="metals_provider">' );
	arkan_mb_row( 'الاسم المعروض للزوار', '<input type="text" class="regular-text" name="name" required value="' . esc_attr( $s['name'] ) . '">' );
	if ( 'manual' !== $edit ) {
		arkan_mb_row( 'رابط الـ API', '<input type="url" class="large-text" dir="ltr" name="url" value="' . esc_attr( $s['url'] ) . '" placeholder="https://api.provider.com/latest?symbols=XAU,ALU&access_key={key}"><p class="description">استخدم <code>{key}</code> لإدراج المفتاح في الرابط.</p>' );
		arkan_mb_row( 'ترويسة المصادقة', '<input type="text" dir="ltr" name="auth_header" value="' . esc_attr( $s['auth_header'] ) . '" placeholder="x-access-token">' );
		arkan_mb_row( 'مفتاح API', '<input type="password" dir="ltr" class="regular-text" name="auth_value" value="" autocomplete="new-password" placeholder="' . ( $s['auth_value'] ? '•••••••• (محفوظ — اتركه فارغًا للإبقاء)' : '' ) . '">' );
		arkan_mb_row( 'الفاصل الزمني (دقائق)', '<input type="number" min="1" name="interval" value="' . esc_attr( $s['interval'] ) . '"><p class="description">1 = كل دقيقة (للأسعار المباشرة). كل جلب يُحسب من حصة طلباتك لدى المزود.</p>' );
		arkan_mb_row( 'مسار وقت السعر في JSON', '<input type="text" dir="ltr" name="time_path" value="' . esc_attr( $s['time_path'] ) . '" placeholder="timestamps.metal"><p class="description">اختياري: يُستخدم وقت التسعير من المزود بدلًا من وقت الجلب.</p>' );
		arkan_mb_row( 'خيارات', '<label><input type="checkbox" name="enabled" value="1"' . checked( $s['enabled'], 1, false ) . '> مفعّل</label><br><label><input type="checkbox" name="is_live" value="1"' . checked( $s['is_live'], 1, false ) . '> المزود يقدم أسعارًا فورية (يسمح بعرض شارة "مباشر")</label><br><label><input type="checkbox" name="verified" value="1"' . checked( $s['verified'], 1, false ) . '> مصدر موثّق ومعتمد من الإدارة</label>' );
	}
	arkan_mb_row( 'رابط المصدر العام', '<input type="url" class="regular-text" dir="ltr" name="public_url" value="' . esc_attr( $s['public_url'] ) . '"><p class="description">يظهر للزوار كإحالة للمصدر.</p>' );
	arkan_mb_row( 'ملاحظات', '<textarea class="large-text" name="notes" rows="2">' . esc_textarea( $s['notes'] ) . '</textarea>' );
	echo '</table>';
	submit_button( 'حفظ المصدر' );
	echo '</form></div>';
}

add_action( 'admin_post_arkan_admin_source_save', function () {
	check_admin_referer( 'arkan_admin_source_save' );
	if ( ! current_user_can( 'arkan_manage_prices' ) ) {
		wp_die( 'forbidden', 403 );
	}
	$p       = wp_unslash( $_POST );
	$id      = sanitize_key( $p['id'] ?? '' );
	$sources = arkan_get_sources();
	if ( ! $id ) {
		arkan_admin_back( 'معرّف غير صالح.', true );
	}
	$old = $sources[ $id ] ?? arkan_source_defaults();
	$new = array_merge( $old, array(
		'name'       => sanitize_text_field( $p['name'] ?? '' ),
		'public_url' => esc_url_raw( $p['public_url'] ?? '' ),
		'notes'      => sanitize_textarea_field( $p['notes'] ?? '' ),
	) );
	if ( 'manual' !== $id ) {
		$new['type']        = 'json_api';
		$new['url']         = str_replace( 'ARKANKEYTOKEN', '{key}', esc_url_raw( str_replace( '{key}', 'ARKANKEYTOKEN', $p['url'] ?? '' ) ) );
		$new['time_path']   = preg_replace( '/[^A-Za-z0-9_.\-]/', '', $p['time_path'] ?? '' );
		$new['auth_header'] = preg_replace( '/[^A-Za-z0-9\-_]/', '', $p['auth_header'] ?? '' );
		$new['interval']    = max( 1, absint( $p['interval'] ?? 60 ) );
		$new['enabled']     = empty( $p['enabled'] ) ? 0 : 1;
		$new['is_live']     = empty( $p['is_live'] ) ? 0 : 1;
		$new['verified']    = empty( $p['verified'] ) ? 0 : 1;
		if ( ! empty( $p['auth_value'] ) ) {
			$new['auth_value'] = sanitize_text_field( $p['auth_value'] );
		}
	}
	$sources[ $id ] = $new;
	update_option( 'arkan_price_sources', $sources, false );
	arkan_audit( 'source_saved', 'source', 0, $id );
	arkan_admin_back( 'تم حفظ المصدر.', false, admin_url( 'admin.php?page=arkan-sources' ) );
} );

add_action( 'admin_post_arkan_admin_source_delete', function () {
	check_admin_referer( 'arkan_admin_source_delete' );
	if ( ! current_user_can( 'arkan_manage_prices' ) ) {
		wp_die( 'forbidden', 403 );
	}
	$id      = isset( $_GET['id'] ) ? sanitize_key( $_GET['id'] ) : '';
	$sources = arkan_get_sources();
	if ( 'manual' !== $id ) {
		unset( $sources[ $id ] );
		update_option( 'arkan_price_sources', $sources, false );
		arkan_audit( 'source_deleted', 'source', 0, $id );
	}
	arkan_admin_back( 'تم حذف المصدر.', false, admin_url( 'admin.php?page=arkan-sources' ) );
} );

add_action( 'admin_post_arkan_admin_source_fetch', function () {
	check_admin_referer( 'arkan_admin_source_fetch' );
	if ( ! current_user_can( 'arkan_manage_prices' ) ) {
		wp_die( 'forbidden', 403 );
	}
	$id  = isset( $_GET['id'] ) ? sanitize_key( $_GET['id'] ) : '';
	$res = arkan_fetch_source( $id );
	arkan_audit( 'source_fetch', 'source', 0, $id );
	arkan_admin_back( sprintf( 'تم جلب %d سعر.', $res['ok'] ) . ( $res['errors'] ? ' أخطاء: ' . implode( ' | ', $res['errors'] ) : '' ), (bool) $res['errors'] );
} );

/* -------------------------------------------------------------------------
 * Reports
 * ---------------------------------------------------------------------- */

function arkan_admin_reports() {
	global $wpdb;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$status = isset( $_GET['status'] ) && 'resolved' === $_GET['status'] ? 'resolved' : 'open';
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}arkan_reports WHERE status = %s ORDER BY id DESC LIMIT 100", $status ) );
	echo '<div class="wrap arkan-admin"><h1>البلاغات</h1>';
	arkan_admin_notice();
	echo '<ul class="subsubsub"><li><a ' . ( 'open' === $status ? 'class="current" ' : '' ) . 'href="' . esc_url( admin_url( 'admin.php?page=arkan-reports' ) ) . '">مفتوحة</a> | </li><li><a ' . ( 'resolved' === $status ? 'class="current" ' : '' ) . 'href="' . esc_url( admin_url( 'admin.php?page=arkan-reports&status=resolved' ) ) . '">تمت معالجتها</a></li></ul><br class="clear">';
	echo '<table class="widefat striped"><thead><tr><th>العنصر</th><th>السبب</th><th>التفاصيل</th><th>المُبلّغ</th><th>التاريخ</th><th>إجراءات</th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="6">لا توجد بلاغات.</td></tr>';
	}
	$reasons = arkan_report_reasons();
	foreach ( $rows as $r ) {
		$author = (int) get_post_field( 'post_author', $r->object_id );
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $r->object_id ) ) . '">' . esc_html( get_the_title( $r->object_id ) ) . '</a> (' . esc_html( 'listing' === $r->object_type ? 'عرض' : 'تاجر' ) . ')<br>' . wp_kses_post( arkan_status_badge( get_post_status( $r->object_id ) ) ) . '</td>';
		echo '<td>' . esc_html( $reasons[ $r->reason ] ?? $r->reason ) . '</td><td>' . esc_html( $r->details ) . '</td><td>' . esc_html( $r->reporter_id ? get_the_author_meta( 'display_name', $r->reporter_id ) : 'زائر' ) . '<br><small>' . esc_html( $r->ip ) . '</small></td><td>' . esc_html( get_date_from_gmt( $r->created_at, 'Y-m-d H:i' ) ) . '</td><td class="am-actions">';
		if ( 'open' === $r->status ) {
			if ( 'listing' === $r->object_type ) {
				echo '<a class="button" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_report_resolve', array( 'id' => $r->id, 'then' => 'reject_listing' ) ) ) . '">إيقاف العرض</a> ';
			}
			if ( $author && ! user_can( $author, 'arkan_moderate' ) ) {
				echo '<a class="button" onclick="return confirm(\'تعليق حساب التاجر؟\')" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_report_resolve', array( 'id' => $r->id, 'then' => 'suspend_user' ) ) ) . '">تعليق التاجر</a> ';
			}
			echo '<a class="button button-primary" href="' . esc_url( arkan_admin_action_url( 'arkan_admin_report_resolve', array( 'id' => $r->id, 'then' => 'dismiss' ) ) ) . '">إغلاق البلاغ</a>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action( 'admin_post_arkan_admin_report_resolve', function () {
	check_admin_referer( 'arkan_admin_report_resolve' );
	if ( ! current_user_can( 'arkan_moderate' ) ) {
		wp_die( 'forbidden', 403 );
	}
	global $wpdb;
	$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$then = isset( $_GET['then'] ) ? sanitize_key( $_GET['then'] ) : 'dismiss';
	$r    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}arkan_reports WHERE id = %d", $id ) );
	if ( ! $r ) {
		arkan_admin_back( 'البلاغ غير موجود.', true );
	}
	if ( 'reject_listing' === $then ) {
		arkan_moderate_listing( (int) $r->object_id, 'reject', 'تم إيقاف العرض بعد مراجعة بلاغ.' );
	} elseif ( 'suspend_user' === $then ) {
		arkan_moderate_trader( (int) get_post_field( 'post_author', $r->object_id ), 'suspend', 'بلاغ #' . $id );
	}
	$wpdb->update( $wpdb->prefix . 'arkan_reports', array( 'status' => 'resolved', 'resolved_by' => get_current_user_id(), 'resolved_at' => current_time( 'mysql', true ) ), array( 'id' => $id ) );
	arkan_audit( 'report_' . $then, 'report', $id );
	arkan_admin_back( 'تمت معالجة البلاغ.' );
} );

/* -------------------------------------------------------------------------
 * Contact messages
 * ---------------------------------------------------------------------- */

function arkan_admin_messages() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}arkan_inquiries WHERE type = 'contact' ORDER BY id DESC LIMIT 200" );
	echo '<div class="wrap arkan-admin"><h1>رسائل التواصل والاستفسارات التجارية</h1><table class="widefat striped"><thead><tr><th>الاسم</th><th>التواصل</th><th>الموضوع</th><th>الرسالة</th><th>التاريخ</th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="5">لا توجد رسائل.</td></tr>';
	}
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( $r->name ) . '</td><td dir="ltr">' . esc_html( $r->phone ) . '<br>' . esc_html( $r->email ) . '</td><td>' . esc_html( $r->subject ) . '</td><td>' . nl2br( esc_html( $r->message ) ) . '</td><td>' . esc_html( get_date_from_gmt( $r->created_at, 'Y-m-d H:i' ) ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/* -------------------------------------------------------------------------
 * Audit log
 * ---------------------------------------------------------------------- */

function arkan_admin_audit_table( $rows ) {
	echo '<table class="widefat striped"><thead><tr><th>الوقت</th><th>المستخدم</th><th>الإجراء</th><th>العنصر</th><th>تفاصيل</th><th>IP</th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="6">لا توجد عمليات.</td></tr>';
	}
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( get_date_from_gmt( $r->created_at, 'Y-m-d H:i' ) ) . '</td><td>' . esc_html( $r->user_id ? get_the_author_meta( 'display_name', $r->user_id ) : 'system' ) . '</td><td><code>' . esc_html( $r->action ) . '</code></td><td>' . esc_html( $r->object_type . ' #' . $r->object_id ) . '</td><td>' . esc_html( mb_substr( $r->details, 0, 120 ) ) . '</td><td>' . esc_html( $r->ip ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function arkan_admin_audit() {
	global $wpdb;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}arkan_audit_log ORDER BY id DESC LIMIT 100 OFFSET %d", ( $paged - 1 ) * 100 ) );
	echo '<div class="wrap arkan-admin"><h1>سجل العمليات الإدارية</h1>';
	arkan_admin_audit_table( $rows );
	echo '<p>' . ( $paged > 1 ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=arkan-audit&paged=' . ( $paged - 1 ) ) ) . '">الأحدث</a> ' : '' ) . ( count( $rows ) === 100 ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=arkan-audit&paged=' . ( $paged + 1 ) ) ) . '">الأقدم</a>' : '' ) . '</p></div>';
}

/* Log core-level admin events too. */
add_action( 'wp_login', function ( $login, $user ) {
	if ( user_can( $user, 'arkan_access_admin' ) ) {
		wp_set_current_user( $user->ID );
		arkan_audit( 'admin_login', 'user', $user->ID );
	}
}, 10, 2 );
add_action( 'set_user_role', function ( $user_id, $role, $old ) {
	arkan_audit( 'role_changed', 'user', $user_id, implode( ',', (array) $old ) . ' → ' . $role );
}, 10, 3 );

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function arkan_admin_settings() {
	$o = wp_parse_args( (array) get_option( 'arkan_settings', array() ), arkan_settings_defaults() );
	echo '<div class="wrap arkan-admin"><h1>إعدادات أركان ميتال</h1>';
	arkan_admin_notice();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'arkan_admin_settings', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="arkan_admin_settings">';
	echo '<h2>بيانات التواصل</h2><table class="form-table">';
	foreach ( array( 'phone' => 'رقم الهاتف', 'whatsapp' => 'رقم واتساب', 'email' => 'البريد الإلكتروني', 'address' => 'العنوان' ) as $k => $l ) {
		arkan_mb_row( $l, '<input type="text" class="regular-text" name="s[' . $k . ']" value="' . esc_attr( $o[ $k ] ) . '"' . ( 'address' !== $k ? ' dir="ltr"' : '' ) . '>' );
	}
	echo '</table><h2>روابط التواصل الاجتماعي</h2><table class="form-table">';
	foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'tiktok' => 'TikTok' ) as $k => $l ) {
		arkan_mb_row( $l, '<input type="url" class="regular-text" dir="ltr" name="s[' . $k . ']" value="' . esc_attr( $o[ $k ] ) . '">' );
	}
	echo '</table><h2>قواعد السوق</h2><table class="form-table">';
	arkan_mb_row( 'مدة الإعلان الافتراضية (أيام)', '<input type="number" min="7" max="90" name="s[listing_days]" value="' . esc_attr( $o['listing_days'] ) . '">' );
	arkan_mb_row( 'عدد الصور لكل إعلان', '<input type="number" min="1" max="20" name="s[max_images]" value="' . esc_attr( $o['max_images'] ) . '">' );
	arkan_mb_row( 'الحد الأقصى لحجم الصورة (MB)', '<input type="number" min="1" max="20" name="s[max_image_mb]" value="' . esc_attr( $o['max_image_mb'] ) . '">' );
	arkan_mb_row( 'الاعتماد التلقائي', '<label><input type="checkbox" name="s[auto_approve_traders]" value="1"' . checked( $o['auto_approve_traders'], 1, false ) . '> اعتماد حسابات التجار تلقائيًا</label><br><label><input type="checkbox" name="s[auto_approve_listings]" value="1"' . checked( $o['auto_approve_listings'], 1, false ) . '> نشر الإعلانات بدون مراجعة</label>' );
	arkan_mb_row( 'اعتبار السعر قديمًا بعد (ساعة)', '<input type="number" min="1" name="s[stale_hours]" value="' . esc_attr( $o['stale_hours'] ) . '">' );
	echo '</table><h2>الصفحة الرئيسية</h2><table class="form-table">';
	arkan_mb_row( 'صورة الواجهة (Attachment ID)', '<input type="number" name="s[hero_image]" value="' . esc_attr( $o['hero_image'] ) . '"> <a href="' . esc_url( admin_url( 'upload.php' ) ) . '" target="_blank">مكتبة الوسائط</a><p class="description">صورة صناعية حقيقية بعرض 1920px على الأقل.</p>' );
	arkan_mb_row( 'عدد أحدث العروض', '<input type="number" min="4" max="24" name="s[home_offers_count]" value="' . esc_attr( $o['home_offers_count'] ) . '">' );
	arkan_mb_row( 'عدد الأخبار', '<input type="number" min="0" max="12" name="s[home_news_count]" value="' . esc_attr( $o['home_news_count'] ) . '">' );
	echo '</table>';
	submit_button( 'حفظ الإعدادات' );
	echo '</form></div>';
}

add_action( 'admin_post_arkan_admin_settings', function () {
	check_admin_referer( 'arkan_admin_settings' );
	if ( ! current_user_can( 'arkan_manage_settings' ) ) {
		wp_die( 'forbidden', 403 );
	}
	$in  = (array) wp_unslash( $_POST['s'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$def = arkan_settings_defaults();
	$out = array();
	foreach ( $def as $k => $v ) {
		if ( is_int( $v ) ) {
			$out[ $k ] = absint( $in[ $k ] ?? 0 );
		} elseif ( in_array( $k, array( 'facebook', 'instagram', 'linkedin', 'youtube', 'tiktok' ), true ) ) {
			$out[ $k ] = esc_url_raw( $in[ $k ] ?? '' );
		} elseif ( 'email' === $k ) {
			$out[ $k ] = sanitize_email( $in[ $k ] ?? '' );
		} else {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
	}
	$out['listing_days'] = min( 90, max( 7, $out['listing_days'] ) );
	$out['max_images']   = min( 20, max( 1, $out['max_images'] ) );
	$out['max_image_mb'] = min( 20, max( 1, $out['max_image_mb'] ) );
	$out['stale_hours']  = max( 1, $out['stale_hours'] );
	update_option( 'arkan_settings', $out );
	arkan_audit( 'settings_saved', 'settings' );
	arkan_admin_back( 'تم حفظ الإعدادات.' );
} );
