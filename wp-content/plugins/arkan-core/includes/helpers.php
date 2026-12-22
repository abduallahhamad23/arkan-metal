<?php
/**
 * Shared helpers: dictionaries, options, formatting, security utilities.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Dictionaries
 * ---------------------------------------------------------------------- */

function arkan_governorates() {
	return array(
		'cairo'          => 'القاهرة',
		'giza'           => 'الجيزة',
		'alexandria'     => 'الإسكندرية',
		'qalyubia'       => 'القليوبية',
		'sharqia'        => 'الشرقية',
		'dakahlia'       => 'الدقهلية',
		'gharbia'        => 'الغربية',
		'monufia'        => 'المنوفية',
		'beheira'        => 'البحيرة',
		'kafr-el-sheikh' => 'كفر الشيخ',
		'damietta'       => 'دمياط',
		'port-said'      => 'بورسعيد',
		'ismailia'       => 'الإسماعيلية',
		'suez'           => 'السويس',
		'fayoum'         => 'الفيوم',
		'beni-suef'      => 'بني سويف',
		'minya'          => 'المنيا',
		'asyut'          => 'أسيوط',
		'sohag'          => 'سوهاج',
		'qena'           => 'قنا',
		'luxor'          => 'الأقصر',
		'aswan'          => 'أسوان',
		'red-sea'        => 'البحر الأحمر',
		'new-valley'     => 'الوادي الجديد',
		'matrouh'        => 'مطروح',
		'north-sinai'    => 'شمال سيناء',
		'south-sinai'    => 'جنوب سيناء',
	);
}

/** Marketplace categories (slug => [name, parent slug]). Aluminum products mirror the ARKAN mobile app. */
function arkan_listing_categories() {
	return array(
		'aluminum-billets'      => array( 'بيليت ألومنيوم', '' ),
		'aluminum-profiles'     => array( 'قطاعات ألومنيوم', '' ),
		'aluminum-scrap'        => array( 'إسكراب ألومنيوم', '' ),
		'aluminum-ingots'       => array( 'قوالب ألومنيوم', '' ),
		'aluminum-cables'       => array( 'كابلات ألومنيوم أرضي', '' ),
		'aluminum-accessories'  => array( 'إكسسوارات ألومنيوم', '' ),
		'raw-aluminum'          => array( 'ألومنيوم خام', '' ),
		'other-metals'          => array( 'معادن أخرى', '' ),
		// Ingot grades.
		'aluminum-ingots-99'    => array( 'قوالب ألومنيوم 99', 'aluminum-ingots' ),
		'aluminum-ingots-98'    => array( 'قوالب ألومنيوم 98', 'aluminum-ingots' ),
		'aluminum-ingots-97'    => array( 'قوالب ألومنيوم 97', 'aluminum-ingots' ),
		// Scrap classifications.
		'aluminum-white-scrap'  => array( 'خردة ألومنيوم بيضاء', 'aluminum-scrap' ),
		'aluminum-color-scrap'  => array( 'خردة ألومنيوم ملونة', 'aluminum-scrap' ),
		'aluminum-section-scrap'=> array( 'خردة قطاعات', 'aluminum-scrap' ),
		'aluminum-window-scrap' => array( 'خردة شبابيك وأبواب', 'aluminum-scrap' ),
		'aluminum-can-scrap'    => array( 'خردة علب ألومنيوم', 'aluminum-scrap' ),
		'aluminum-industrial'   => array( 'خردة ألومنيوم صناعية', 'aluminum-scrap' ),
		'aluminum-production-waste' => array( 'هالك إنتاج ألومنيوم', 'aluminum-scrap' ),
	);
}

/**
 * Categories switched off for now (iron and copper). Their terms are removed when empty,
 * or hidden everywhere when old listings still use them.
 */
function arkan_disabled_category_slugs() {
	return array( 'iron-scrap', 'iron-steel', 'copper' );
}

/** Slugs that belong to the aluminum market section. */
function arkan_aluminum_category_slugs() {
	return array(
		'aluminum-billets', 'aluminum-profiles', 'aluminum-scrap', 'aluminum-ingots', 'aluminum-cables',
		'aluminum-accessories', 'raw-aluminum', 'aluminum-ingots-99', 'aluminum-ingots-98', 'aluminum-ingots-97',
		'aluminum-white-scrap', 'aluminum-color-scrap', 'aluminum-section-scrap',
		'aluminum-window-scrap', 'aluminum-can-scrap', 'aluminum-industrial', 'aluminum-production-waste',
	);
}

/** Activities offered at registration, same list and order as the ARKAN mobile app. */
function arkan_business_types() {
	return array(
		'smelting_factory'      => 'مصنع صهر وسبك معادن',
		'extrusion_factory'     => 'مصنع سحب ألومنيوم',
		'doors_windows_factory' => 'مصنع أبواب وشبابيك ألومنيوم',
		'scrap_trading'         => 'تجارة إسكراب ألومنيوم',
		'ingots_trading'        => 'تجارة قوالب ألومنيوم',
		'profiles_trading'      => 'تجارة بروفايل ألومنيوم',
		'accessories_trading'   => 'تجارة إكسسوارات ألومنيوم',
		'contractor'            => 'شركة مقاولات وإنشاءات',
		'other'                 => 'أخرى',
	);
}

/** Activities from earlier versions: no longer offered, still shown on profiles that have them. */
function arkan_legacy_business_types() {
	return array(
		'scrap_trader'                => 'تاجر خردة',
		'aluminum_trader'             => 'تاجر ألومنيوم',
		'aluminum_accessories_trader' => 'تاجر إكسسوارات ألومنيوم',
		'factory'                     => 'مصنع',
		'metal_supplier'              => 'مورد معادن',
		'buyer'                       => 'مشتري',
		'recycling'                   => 'شركة إعادة تدوير',
	);
}

/** Activity choices for a profile form: the current list, plus the profile's own old activity if it has one. */
function arkan_business_type_choices( $current = '' ) {
	$types  = arkan_business_types();
	$legacy = arkan_legacy_business_types();
	if ( $current && ! isset( $types[ $current ] ) && isset( $legacy[ $current ] ) ) {
		$types[ $current ] = $legacy[ $current ];
	}
	return $types;
}

/**
 * Global (exchange) prices, in the same order as the ARKAN mobile app.
 * metal => [title, metals.dev JSON path, unit, multiplier applied to the metals.dev value].
 * The metals.dev source is requested per metric ton (unit=mt); gold and silver are shown
 * per troy ounce, so their value is divided by 32,150.7466 ounces per ton.
 */
function arkan_global_metals() {
	$per_ounce = 1 / 32150.7466;
	return array(
		'aluminum' => array( 'الألومنيوم – بورصة لندن (LME)', 'metals.lme_aluminum', 'ton', 1 ),
		'gold'     => array( 'الذهب – السعر العالمي', 'metals.gold', 'ounce', $per_ounce ),
		'silver'   => array( 'الفضة – السعر العالمي', 'metals.silver', 'ounce', $per_ounce ),
		'copper'   => array( 'النحاس – بورصة لندن (LME)', 'metals.lme_copper', 'ton', 1 ),
	);
}

/**
 * Picture for a product, metal or category key (e.g. "aluminum-billets", "gold", "al_scrap").
 * The theme supplies the files; returns '' when there is no picture, so callers keep their icon.
 */
function arkan_product_image( $key ) {
	return (string) apply_filters( 'arkan_product_image', '', (string) $key );
}

function arkan_units() {
	return array(
		'ton'   => 'طن',
		'kg'    => 'كيلوجرام',
		'piece' => 'قطعة',
		'meter' => 'متر',
		'lot'   => 'لوط / دفعة',
	);
}

function arkan_conditions() {
	return array(
		'new'     => 'جديد',
		'used'    => 'مستعمل',
		'scrap'   => 'خردة',
		'mixed'   => 'مخلوط',
		'waste'   => 'هالك إنتاج',
	);
}

function arkan_delivery_options() {
	return array(
		'pickup'   => 'استلام من الموقع',
		'delivery' => 'توصيل داخل المحافظة',
		'shipping' => 'شحن لجميع المحافظات',
	);
}

/**
 * Local aluminum products, in the same order as the ARKAN mobile app.
 * Each one is a price instrument in the Egyptian market.
 */
function arkan_local_aluminum_products() {
	return array(
		'al_billet'       => 'بيليت ألومنيوم',
		'al_profiles'     => 'قطاعات ألومنيوم',
		'al_scrap'        => 'إسكراب ألومنيوم',
		'al_ingot_99'     => 'قوالب ألومنيوم 99',
		'al_ingot_98'     => 'قوالب ألومنيوم 98',
		'al_ingot_97'     => 'قوالب ألومنيوم 97',
		'al_cable_ground' => 'كابلات ألومنيوم أرضي',
	);
}

/** Every metal key the price engine knows. Older keys stay so archived instruments keep their labels. */
function arkan_metals() {
	return array_merge(
		array(
			'aluminum' => 'الألومنيوم',
			'gold'     => 'الذهب',
			'silver'   => 'الفضة',
			'copper'   => 'النحاس',
		),
		arkan_local_aluminum_products(),
		array(
			'fx_usd_egp'     => 'سعر الدولار (جنيه)',
			// Switched off for now (kept for history).
			'iron'           => 'الحديد',
			'iron_scrap'     => 'خردة الحديد',
			'aluminum_scrap' => 'خردة الألومنيوم',
		)
	);
}

function arkan_markets() {
	return array(
		'egypt'         => 'السوق المحلي',
		'international' => 'البورصات العالمية',
	);
}

/** Price units: code => [label, grams per unit (for conversions)]. */
function arkan_price_units() {
	return array(
		'ton'   => array( 'طن', 1000000 ),
		'kg'    => array( 'كجم', 1000 ),
		'gram'  => array( 'جرام', 1 ),
		'ounce' => array( 'أونصة', 31.1034768 ),
		'unit'  => array( 'وحدة', 0 ),
	);
}

function arkan_currencies() {
	return array(
		'EGP' => 'ج.م',
		'USD' => '$',
	);
}

function arkan_label( $dict, $key, $fallback = '' ) {
	$map = call_user_func( 'arkan_' . $dict );
	if ( 'business_types' === $dict ) {
		$map += arkan_legacy_business_types();
	}
	if ( ! isset( $map[ $key ] ) ) {
		return $fallback;
	}
	return is_array( $map[ $key ] ) ? $map[ $key ][0] : $map[ $key ];
}

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function arkan_settings_defaults() {
	return array(
		'phone'               => '',
		'whatsapp'            => '',
		'email'               => get_option( 'admin_email' ),
		'address'             => '',
		'facebook'            => '',
		'instagram'           => '',
		'linkedin'            => '',
		'youtube'             => '',
		'tiktok'              => '',
		'listing_days'        => 30,
		'auto_approve_listings' => 0,
		'auto_approve_traders'  => 0,
		'max_images'          => 8,
		'max_image_mb'        => 5,
		'hero_image'          => 0,
		'home_offers_count'   => 8,
		'home_news_count'     => 3,
		'stale_hours'         => 48,
	);
}

function arkan_setting( $key ) {
	$opts = wp_parse_args( (array) get_option( 'arkan_settings', array() ), arkan_settings_defaults() );
	return $opts[ $key ] ?? null;
}

/* -------------------------------------------------------------------------
 * Pages created on activation (key => [slug, title, shortcode/template])
 * ---------------------------------------------------------------------- */

function arkan_pages() {
	return array(
		'prices'    => array( 'prices', 'أسعار المعادن', '', 'page-templates/prices.php' ),
		'aluminum'  => array( 'aluminum-market', 'سوق الألومنيوم', '', 'page-templates/aluminum.php' ),
		'about'     => array( 'about', 'من نحن', '', 'page-templates/about.php' ),
		'contact'   => array( 'contact', 'تواصل معنا', '[arkan_contact_form]', 'page-templates/contact.php' ),
		'register'  => array( 'register', 'إنشاء حساب', '[arkan_register]', '' ),
		'login'     => array( 'login', 'تسجيل الدخول', '[arkan_login]', '' ),
		'dashboard' => array( 'account', 'حسابي', '[arkan_dashboard]', '' ),
		'add'       => array( 'add-listing', 'أضف عرضك', '[arkan_listing_form]', '' ),
		'terms'     => array( 'terms', 'الشروط والأحكام', '', '' ),
		'privacy'   => array( 'privacy-policy', 'سياسة الخصوصية', '', '' ),
	);
}

function arkan_page_id( $key ) {
	$ids = (array) get_option( 'arkan_page_ids', array() );
	return isset( $ids[ $key ] ) ? (int) $ids[ $key ] : 0;
}

function arkan_page_url( $key, $args = array() ) {
	$id  = arkan_page_id( $key );
	$url = $id ? get_permalink( $id ) : home_url( '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

function arkan_dashboard_url( $tab = '', $args = array() ) {
	if ( $tab ) {
		$args = array_merge( array( 'tab' => $tab ), $args );
	}
	return arkan_page_url( 'dashboard', $args );
}

/* -------------------------------------------------------------------------
 * Formatting
 * ---------------------------------------------------------------------- */

function arkan_number( $value, $decimals = null ) {
	$value = (float) $value;
	if ( null === $decimals ) {
		$decimals = ( abs( $value ) < 100 && floor( $value ) != $value ) ? 2 : 0;
	}
	return number_format_i18n( $value, $decimals );
}

function arkan_time_ago( $timestamp ) {
	/* translators: %s: human time diff. */
	return sprintf( __( 'منذ %s', 'arkan' ), human_time_diff( $timestamp, time() ) );
}

/** Normalise an Egyptian mobile number to international digits (e.g. 2010xxxxxxxx). */
function arkan_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	// Convert Arabic-Indic digits if any slipped through.
	if ( '' === $digits ) {
		$digits = preg_replace( '/\D+/', '', strtr( (string) $phone, array(
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
			'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		) ) );
	}
	if ( str_starts_with( $digits, '00' ) ) {
		$digits = substr( $digits, 2 );
	}
	if ( str_starts_with( $digits, '0' ) && 11 === strlen( $digits ) ) {
		$digits = '2' . $digits;
	}
	return $digits;
}

function arkan_is_valid_phone( $phone ) {
	$d = arkan_normalize_phone( $phone );
	return (bool) preg_match( '/^\d{10,15}$/', $d );
}

function arkan_whatsapp_url( $phone, $message = '' ) {
	$digits = arkan_normalize_phone( $phone );
	if ( ! $digits ) {
		return '';
	}
	$url = 'https://wa.me/' . $digits;
	if ( $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

function arkan_tel_url( $phone ) {
	$digits = arkan_normalize_phone( $phone );
	return $digits ? 'tel:+' . $digits : '';
}

/* -------------------------------------------------------------------------
 * Security utilities
 * ---------------------------------------------------------------------- */

function arkan_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/**
 * Simple fixed-window rate limiter backed by transients.
 *
 * @return bool True when the request is allowed.
 */
function arkan_rate_limit( $action, $max = 5, $window = 600 ) {
	$key   = 'arkan_rl_' . md5( $action . '|' . arkan_client_ip() . '|' . get_current_user_id() );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $window );
	return true;
}

/** Honeypot + minimum fill time anti-spam fields. */
function arkan_spam_fields() {
	$t = time();
	return '<div class="am-hp" aria-hidden="true"><label>Website<input type="text" name="am_website" tabindex="-1" autocomplete="off"></label></div>'
		. '<input type="hidden" name="am_ts" value="' . esc_attr( $t ) . '">'
		. '<input type="hidden" name="am_tsig" value="' . esc_attr( wp_hash( 'am_ts' . $t ) ) . '">';
}

function arkan_is_spam() {
	// phpcs:disable WordPress.Security.NonceVerification -- checked by callers.
	if ( ! empty( $_POST['am_website'] ) ) {
		return true;
	}
	$ts  = isset( $_POST['am_ts'] ) ? (int) $_POST['am_ts'] : 0;
	$sig = isset( $_POST['am_tsig'] ) ? sanitize_text_field( wp_unslash( $_POST['am_tsig'] ) ) : '';
	// phpcs:enable
	if ( ! $ts || ! hash_equals( wp_hash( 'am_ts' . $ts ), $sig ) ) {
		return true;
	}
	$elapsed = time() - $ts;
	return $elapsed < 3 || $elapsed > DAY_IN_SECONDS;
}

/** Redirect back with a flash message code. */
function arkan_redirect( $url, $msg = '', $type = 'success' ) {
	if ( $msg ) {
		$url = add_query_arg( array( 'am_msg' => $msg, 'am_type' => $type ), $url );
	}
	wp_safe_redirect( $url );
	exit;
}

function arkan_back_url( $fallback = '' ) {
	$ref = wp_get_referer();
	$url = $ref ? $ref : ( $fallback ? $fallback : home_url( '/' ) );
	return remove_query_arg( array( 'am_msg', 'am_type' ), $url );
}

function arkan_messages() {
	return array(
		'registered'        => 'تم إنشاء حسابك بنجاح. سيتم مراجعة حسابك من فريق أركان ميتال.',
		'registered_active' => 'تم إنشاء حسابك بنجاح. مرحبًا بك في أركان ميتال.',
		'login_failed'      => 'بيانات الدخول غير صحيحة.',
		'suspended'         => 'تم إيقاف هذا الحساب. تواصل مع الدعم.',
		'profile_saved'     => 'تم حفظ بيانات الحساب.',
		'listing_saved'     => 'تم حفظ العرض وإرساله للمراجعة.',
		'listing_published' => 'تم نشر العرض.',
		'listing_paused'    => 'تم إيقاف العرض مؤقتًا.',
		'listing_resumed'   => 'تمت إعادة تفعيل العرض.',
		'listing_renewed'   => 'تم تجديد العرض.',
		'listing_deleted'   => 'تم حذف العرض.',
		'inquiry_sent'      => 'تم إرسال استفسارك إلى التاجر.',
		'report_sent'       => 'شكرًا لك، تم إرسال البلاغ وسيتم مراجعته.',
		'contact_sent'      => 'تم استلام رسالتك، سنتواصل معك قريبًا.',
		'verify_requested'  => 'تم إرسال طلب التوثيق للمراجعة.',
		'rate_limited'      => 'عدد كبير من المحاولات، حاول مرة أخرى بعد قليل.',
		'spam'              => 'تعذر إرسال النموذج. حاول مرة أخرى.',
		'invalid'           => 'يرجى مراجعة الحقول المطلوبة.',
		'forbidden'         => 'غير مسموح لك بتنفيذ هذا الإجراء.',
		'not_approved'      => 'حسابك قيد المراجعة. يمكنك إضافة العروض بعد اعتماد الحساب.',
		'email_exists'      => 'البريد الإلكتروني مسجل بالفعل.',
		'phone_invalid'     => 'رقم الموبايل غير صحيح.',
		'password_weak'     => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
		'upload_error'      => 'تعذر رفع إحدى الصور. الصيغ المسموحة: JPG, PNG, WEBP.',
		'login_required'    => 'يرجى تسجيل الدخول أولًا.',
	);
}

function arkan_flash() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$code = isset( $_GET['am_msg'] ) ? sanitize_key( $_GET['am_msg'] ) : '';
	if ( ! $code ) {
		return '';
	}
	$msgs = arkan_messages();
	if ( ! isset( $msgs[ $code ] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$type = ( isset( $_GET['am_type'] ) && 'error' === $_GET['am_type'] ) ? 'error' : 'success';
	return '<div class="am-alert am-alert--' . esc_attr( $type ) . '" role="status">' . esc_html( $msgs[ $code ] ) . '</div>';
}

/* -------------------------------------------------------------------------
 * Audit log & notifications
 * ---------------------------------------------------------------------- */

function arkan_audit( $action, $object_type = '', $object_id = 0, $details = '' ) {
	global $wpdb;
	$wpdb->insert(
		$wpdb->prefix . 'arkan_audit_log',
		array(
			'user_id'     => get_current_user_id(),
			'action'      => substr( sanitize_key( $action ), 0, 64 ),
			'object_type' => substr( sanitize_key( $object_type ), 0, 32 ),
			'object_id'   => (int) $object_id,
			'details'     => is_string( $details ) ? $details : wp_json_encode( $details ),
			'ip'          => arkan_client_ip(),
			'created_at'  => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
	);
}

function arkan_notify( $user_id, $message, $link = '', $email = true ) {
	global $wpdb;
	if ( ! $user_id ) {
		return;
	}
	$wpdb->insert(
		$wpdb->prefix . 'arkan_notifications',
		array(
			'user_id'    => (int) $user_id,
			'message'    => wp_strip_all_tags( $message ),
			'link'       => esc_url_raw( $link ),
			'is_read'    => 0,
			'created_at' => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%s', '%d', '%s' )
	);
	if ( $email ) {
		$user = get_userdata( $user_id );
		if ( $user && $user->user_email ) {
			$body = $message . ( $link ? "\n\n" . $link : '' ) . "\n\n— أركان ميتال";
			wp_mail( $user->user_email, 'أركان ميتال: إشعار جديد', $body );
		}
	}
}

function arkan_unread_notifications( $user_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}arkan_notifications WHERE user_id = %d AND is_read = 0",
		$user_id
	) );
}

/* -------------------------------------------------------------------------
 * Users / profiles
 * ---------------------------------------------------------------------- */

function arkan_user_profile_id( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return (int) get_user_meta( $user_id, 'am_profile_id', true );
}

function arkan_account_status( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( user_can( $user_id, 'arkan_moderate' ) ) {
		return 'approved';
	}
	$status = get_user_meta( $user_id, 'am_account_status', true );
	return $status ? $status : 'pending';
}

function arkan_is_verified_profile( $profile_id ) {
	return (bool) get_post_meta( $profile_id, '_am_verified', true );
}

function arkan_statuses() {
	return array(
		'pending'      => 'قيد المراجعة',
		'publish'      => 'معتمد',
		'approved'     => 'معتمد',
		'am_rejected'  => 'مرفوض',
		'rejected'     => 'مرفوض',
		'am_expired'   => 'منتهي',
		'am_paused'    => 'موقوف مؤقتًا',
		'am_suspended' => 'معلّق',
		'suspended'    => 'معلّق',
		'draft'        => 'مسودة',
	);
}

function arkan_status_badge( $status ) {
	$labels = arkan_statuses();
	$label  = $labels[ $status ] ?? $status;
	$class  = str_replace( 'am_', '', $status );
	if ( 'publish' === $class ) {
		$class = 'approved';
	}
	return '<span class="am-status am-status--' . esc_attr( $class ) . '">' . esc_html( $label ) . '</span>';
}
