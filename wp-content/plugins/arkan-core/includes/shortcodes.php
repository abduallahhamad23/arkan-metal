<?php
/**
 * Front-end UI: shortcodes (register, login, dashboard, listing form, contact) and reusable fragments.
 * Markup uses theme-agnostic "am-" classes; the Arkan Metal theme styles them.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Small field helpers
 * ---------------------------------------------------------------------- */

function arkan_select( $name, $options, $selected = '', $attrs = '', $placeholder = '' ) {
	$html = '<select name="' . esc_attr( $name ) . '" id="am-' . esc_attr( sanitize_key( $name ) ) . '" ' . $attrs . '>';
	if ( $placeholder ) {
		$html .= '<option value="">' . esc_html( $placeholder ) . '</option>';
	}
	foreach ( $options as $val => $label ) {
		$label = is_array( $label ) ? $label[0] : $label;
		$html .= '<option value="' . esc_attr( $val ) . '"' . selected( (string) $selected, (string) $val, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return $html . '</select>';
}

function arkan_term_options( $taxonomy, $with_children = true ) {
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'term_id' ) );
	$out   = array();
	if ( is_wp_error( $terms ) ) {
		return $out;
	}
	if ( 'listing_category' === $taxonomy ) {
		// Iron and copper are switched off for now: never offer them in forms or filters.
		$off   = arkan_disabled_category_slugs();
		$terms = array_filter( $terms, function ( $t ) use ( $off ) {
			return ! in_array( $t->slug, $off, true );
		} );
		// Keep the app's product order rather than creation order.
		$order = array_flip( array_keys( arkan_listing_categories() ) );
		usort( $terms, function ( $a, $b ) use ( $order ) {
			return ( $order[ $a->slug ] ?? 999 ) <=> ( $order[ $b->slug ] ?? 999 ) ?: $a->term_id <=> $b->term_id;
		} );
	}
	$parents = array();
	foreach ( $terms as $t ) {
		if ( ! $t->parent ) {
			$parents[ $t->term_id ] = $t;
		}
	}
	foreach ( $parents as $t ) {
		$out[ $t->slug ] = $t->name;
		if ( $with_children ) {
			foreach ( $terms as $c ) {
				if ( (int) $c->parent === (int) $t->term_id ) {
					$out[ $c->slug ] = '— ' . $c->name;
				}
			}
		}
	}
	return $out;
}

function arkan_field( $label, $control, $hint = '', $required = false, $class = '' ) {
	return '<div class="am-field ' . esc_attr( $class ) . '"><label>' . esc_html( $label )
		. ( $required ? ' <span class="am-req" aria-hidden="true">*</span>' : '' ) . '</label>'
		. $control . ( $hint ? '<small class="am-hint">' . esc_html( $hint ) . '</small>' : '' ) . '</div>';
}

function arkan_form_open( $action, $nonce_action, $multipart = false, $class = 'am-form' ) {
	return '<form class="' . esc_attr( $class ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"'
		. ( $multipart ? ' enctype="multipart/form-data"' : '' ) . '>'
		. '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">'
		. wp_nonce_field( $nonce_action, '_am_nonce', true, false );
}

/* -------------------------------------------------------------------------
 * Reusable fragments (used by theme templates)
 * ---------------------------------------------------------------------- */

function arkan_save_button( $listing_id, $class = '' ) {
	$on = arkan_is_saved( $listing_id );
	return '<button type="button" class="am-save ' . esc_attr( $class ) . ( $on ? ' is-active' : '' ) . '" data-am-toggle="save" data-id="' . esc_attr( $listing_id ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '" aria-label="حفظ العرض">'
		. '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z" fill="currentColor"/></svg>'
		. '<span>' . ( $on ? 'محفوظ' : 'حفظ' ) . '</span></button>';
}

function arkan_fav_button( $profile_id, $class = '' ) {
	$on = arkan_is_fav_trader( $profile_id );
	return '<button type="button" class="am-btn am-btn--ghost am-fav ' . esc_attr( $class ) . ( $on ? ' is-active' : '' ) . '" data-am-toggle="fav" data-id="' . esc_attr( $profile_id ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">'
		. '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.5-9.2C1 8.3 3.2 5 6.6 5c2 0 3.5 1.1 4.4 2.5C11.9 6.1 13.4 5 15.4 5 18.8 5 21 8.3 21.5 11.8 19.5 16.4 12 21 12 21z" fill="currentColor"/></svg>'
		. '<span>' . ( $on ? 'في المفضلة' : 'أضف للمفضلة' ) . '</span></button>';
}

function arkan_inquiry_form( $listing_id = 0, $profile_id = 0 ) {
	$user  = wp_get_current_user();
	$type  = $listing_id ? get_post_meta( $listing_id, '_am_type', true ) : '';
	$html  = arkan_form_open( 'arkan_send_inquiry', 'arkan_send_inquiry', false, 'am-form am-form--inquiry' );
	$html .= '<input type="hidden" name="listing_id" value="' . esc_attr( $listing_id ) . '">';
	$html .= '<input type="hidden" name="profile_id" value="' . esc_attr( $profile_id ) . '">';
	$html .= arkan_spam_fields();
	$html .= '<div class="am-grid-2">';
	$html .= arkan_field( 'الاسم', '<input type="text" name="name" required maxlength="100" value="' . esc_attr( $user->exists() ? $user->display_name : '' ) . '">', '', true );
	$html .= arkan_field( 'رقم الموبايل', '<input type="tel" name="phone" required inputmode="tel" dir="ltr" value="' . esc_attr( $user->exists() ? get_user_meta( $user->ID, 'am_mobile', true ) : '' ) . '">', '', true );
	$html .= '</div><div class="am-grid-2">';
	$html .= arkan_field( 'نوع الطلب', arkan_select( 'intent', array( 'buy' => 'أرغب في الشراء', 'sell' => 'أرغب في البيع', 'question' => 'استفسار عام' ), 'buy' === $type ? 'sell' : 'buy' ) );
	$html .= arkan_field( 'الكمية المطلوبة', '<input type="text" name="quantity" maxlength="60" placeholder="مثال: 5 طن">' );
	$html .= '</div>';
	$html .= arkan_field( 'رسالتك', '<textarea name="message" rows="4" required maxlength="2000" placeholder="اكتب تفاصيل طلبك والسعر المقترح..."></textarea>', '', true );
	$html .= '<button type="submit" class="am-btn am-btn--primary am-btn--block">إرسال الاستفسار</button></form>';
	return $html;
}

function arkan_report_form( $object_id ) {
	$html  = '<details class="am-report"><summary>الإبلاغ عن مخالفة</summary>';
	$html .= arkan_form_open( 'arkan_report', 'arkan_report', false, 'am-form am-form--compact' );
	$html .= '<input type="hidden" name="object_id" value="' . esc_attr( $object_id ) . '">' . arkan_spam_fields();
	$html .= arkan_field( 'سبب البلاغ', arkan_select( 'reason', arkan_report_reasons(), '', 'required', 'اختر السبب' ), '', true );
	$html .= arkan_field( 'تفاصيل إضافية', '<textarea name="details" rows="3" maxlength="1000"></textarea>' );
	$html .= '<button type="submit" class="am-btn am-btn--danger-ghost">إرسال البلاغ</button></form></details>';
	return $html;
}

/** Render a listing card through the theme's template part when available. */
function arkan_render_listing_card( $listing_id ) {
	$tpl = locate_template( 'template-parts/listing-card.php' );
	if ( $tpl ) {
		ob_start();
		load_template( $tpl, false, array( 'id' => $listing_id ) );
		return ob_get_clean();
	}
	$d = arkan_listing_data( $listing_id );
	return '<article class="am-card"><a href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['title'] ) . '</a><div>' . arkan_listing_price_html( $d ) . '</div></article>';
}

/* -------------------------------------------------------------------------
 * [arkan_register]
 * ---------------------------------------------------------------------- */

add_shortcode( 'arkan_register', function () {
	if ( is_user_logged_in() ) {
		return '<div class="am-alert">أنت مسجل الدخول بالفعل. <a href="' . esc_url( arkan_dashboard_url() ) . '">اذهب إلى حسابك</a></div>';
	}
	$cats = arkan_term_options( 'listing_category', false );
	$html = arkan_flash() . '<div class="am-auth">';
	$html .= arkan_form_open( 'arkan_register', 'arkan_register', false, 'am-form am-form--register' ) . arkan_spam_fields();
	$html .= '<fieldset><legend>نوع النشاط</legend><div class="am-choice-grid">';
	$first = true;
	foreach ( arkan_business_types() as $k => $label ) {
		$html .= '<label class="am-choice"><input type="radio" name="business_type" value="' . esc_attr( $k ) . '" required' . ( $first ? ' checked' : '' ) . '><span>' . esc_html( $label ) . '</span></label>';
		$first = false;
	}
	$html .= '</div></fieldset>';
	$html .= '<fieldset><legend>البيانات الأساسية</legend><div class="am-grid-2">';
	$html .= arkan_field( 'الاسم بالكامل', '<input type="text" name="full_name" required maxlength="100" autocomplete="name">', '', true );
	$html .= arkan_field( 'اسم النشاط التجاري', '<input type="text" name="business_name" required maxlength="120" autocomplete="organization">', '', true );
	$html .= arkan_field( 'رقم الموبايل', '<input type="tel" name="mobile" required dir="ltr" inputmode="tel" autocomplete="tel" placeholder="01xxxxxxxxx">', '', true );
	$html .= arkan_field( 'رقم واتساب', '<input type="tel" name="whatsapp" dir="ltr" inputmode="tel" placeholder="اتركه فارغًا لو نفس الموبايل">' );
	$html .= arkan_field( 'البريد الإلكتروني', '<input type="email" name="email" required dir="ltr" autocomplete="email">', '', true );
	$html .= arkan_field( 'كلمة المرور', '<input type="password" name="password" required minlength="8" autocomplete="new-password">', '8 أحرف على الأقل', true );
	$html .= arkan_field( 'المحافظة', arkan_select( 'governorate', arkan_term_options( 'governorate' ), '', 'required', 'اختر المحافظة' ), '', true );
	$html .= arkan_field( 'رقم السجل التجاري (اختياري)', '<input type="text" name="cr_number" maxlength="40" dir="ltr">', 'يُستخدم للتوثيق فقط ولا يظهر للعامة' );
	$html .= '</div></fieldset>';
	$html .= '<fieldset><legend>مجالات التجارة الرئيسية</legend><div class="am-check-grid">';
	foreach ( $cats as $slug => $name ) {
		$html .= '<label class="am-check"><input type="checkbox" name="categories[]" value="' . esc_attr( $slug ) . '"> ' . esc_html( $name ) . '</label>';
	}
	$html .= '</div></fieldset>';
	$html .= '<label class="am-check"><input type="checkbox" name="terms" value="1" required> أوافق على <a href="' . esc_url( arkan_page_url( 'terms' ) ) . '" target="_blank">الشروط والأحكام</a> و<a href="' . esc_url( arkan_page_url( 'privacy' ) ) . '" target="_blank">سياسة الخصوصية</a></label>';
	$html .= '<button type="submit" class="am-btn am-btn--primary am-btn--lg am-btn--block">إنشاء الحساب</button>';
	$html .= '<p class="am-muted am-center">لديك حساب؟ <a href="' . esc_url( arkan_page_url( 'login' ) ) . '">سجّل الدخول</a></p></form></div>';
	return $html;
} );

/* -------------------------------------------------------------------------
 * [arkan_login]
 * ---------------------------------------------------------------------- */

add_shortcode( 'arkan_login', function () {
	if ( is_user_logged_in() ) {
		return '<div class="am-alert">أنت مسجل الدخول بالفعل. <a href="' . esc_url( arkan_dashboard_url() ) . '">اذهب إلى حسابك</a> · <a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">تسجيل الخروج</a></div>';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$redirect = isset( $_GET['redirect_to'] ) ? esc_url( wp_unslash( $_GET['redirect_to'] ) ) : '';
	$html  = arkan_flash() . '<div class="am-auth am-auth--narrow">';
	$html .= arkan_form_open( 'arkan_login', 'arkan_login' );
	$html .= '<input type="hidden" name="redirect_to" value="' . esc_attr( $redirect ) . '">';
	$html .= arkan_field( 'البريد الإلكتروني أو اسم المستخدم', '<input type="text" name="login" required dir="ltr" autocomplete="username">', '', true );
	$html .= arkan_field( 'كلمة المرور', '<input type="password" name="password" required autocomplete="current-password">', '', true );
	$html .= '<div class="am-row-between"><label class="am-check"><input type="checkbox" name="remember" value="1" checked> تذكرني</label><a href="' . esc_url( wp_lostpassword_url() ) . '">نسيت كلمة المرور؟</a></div>';
	$html .= '<button type="submit" class="am-btn am-btn--primary am-btn--lg am-btn--block">تسجيل الدخول</button>';
	$html .= '<p class="am-muted am-center">ليس لديك حساب؟ <a href="' . esc_url( arkan_page_url( 'register' ) ) . '">أنشئ حسابك مجانًا</a></p></form></div>';
	return $html;
} );

/* -------------------------------------------------------------------------
 * [arkan_listing_form]
 * ---------------------------------------------------------------------- */

function arkan_listing_form_html( $listing_id = 0, $flash = true ) {
	if ( ! is_user_logged_in() ) {
		return '<div class="am-empty"><h3>سجّل الدخول لإضافة عرضك</h3><p>أنشئ حسابًا مجانيًا لنشر عروض البيع وطلبات الشراء.</p><a class="am-btn am-btn--primary" href="' . esc_url( arkan_page_url( 'login', array( 'redirect_to' => rawurlencode( arkan_page_url( 'add' ) ) ) ) ) . '">تسجيل الدخول</a> <a class="am-btn am-btn--ghost" href="' . esc_url( arkan_page_url( 'register' ) ) . '">إنشاء حساب</a></div>';
	}
	if ( ! current_user_can( 'arkan_trade' ) ) {
		return '<div class="am-alert am-alert--error">حسابك لا يملك صلاحية نشر العروض.</div>';
	}
	if ( 'approved' !== arkan_account_status() ) {
		return ( $flash ? arkan_flash() : '' ) . '<div class="am-alert am-alert--warning">حسابك قيد المراجعة. ستتمكن من نشر العروض فور اعتماد الحساب من فريق أركان ميتال.</div>';
	}
	$d = array();
	if ( $listing_id ) {
		if ( ! arkan_user_can_manage_listing( $listing_id ) ) {
			return '<div class="am-alert am-alert--error">لا يمكنك تعديل هذا العرض.</div>';
		}
		$d = arkan_listing_data( $listing_id );
	}
	$profile = arkan_user_profile_id();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$pre_type = isset( $_GET['type'] ) && 'buy' === $_GET['type'] ? 'buy' : 'sell';
	$type     = $d['type'] ?? $pre_type;

	$html  = $flash ? arkan_flash() : '';
	$html .= arkan_form_open( 'arkan_save_listing', 'arkan_save_listing', true, 'am-form am-form--listing' );
	$html .= '<input type="hidden" name="listing_id" value="' . esc_attr( $listing_id ) . '">';
	$html .= '<fieldset><legend>نوع الإعلان</legend><div class="am-segment">';
	$html .= '<label><input type="radio" name="listing_type" value="sell"' . checked( $type, 'sell', false ) . '><span>عرض للبيع</span></label>';
	$html .= '<label><input type="radio" name="listing_type" value="buy"' . checked( $type, 'buy', false ) . '><span>طلب شراء</span></label>';
	$html .= '</div></fieldset>';

	$html .= '<fieldset><legend>تفاصيل المنتج</legend>';
	$html .= arkan_field( 'عنوان الإعلان', '<input type="text" name="title" required minlength="5" maxlength="120" value="' . esc_attr( $d['title'] ?? '' ) . '" placeholder="مثال: خردة ألومنيوم بيضاء نظيفة – 10 طن">', '', true );
	$html .= '<div class="am-grid-2">';
	$html .= arkan_field( 'الفئة', arkan_select( 'category', arkan_term_options( 'listing_category' ), $d['category']->slug ?? '', 'required', 'اختر الفئة' ), '', true );
	$html .= arkan_field( 'حالة المنتج', arkan_select( 'condition', arkan_conditions(), $d['condition'] ?? '', '', 'اختر الحالة' ) );
	$html .= '</div>';
	$html .= arkan_field( 'الوصف', '<textarea name="description" rows="5" maxlength="5000" placeholder="النوع، الدرجة، نسبة الشوائب، طريقة التعبئة...">' . esc_textarea( $listing_id ? get_post_field( 'post_content', $listing_id ) : '' ) . '</textarea>' );
	$html .= '</fieldset>';

	$html .= '<fieldset><legend>الكمية والسعر</legend><div class="am-grid-3">';
	$html .= arkan_field( 'الكمية المتاحة / المطلوبة', '<input type="number" name="quantity" required min="0.01" step="0.01" dir="ltr" value="' . esc_attr( $d['quantity'] ?? '' ) . '">', '', true );
	$html .= arkan_field( 'وحدة القياس', arkan_select( 'unit', arkan_units(), $d['unit'] ?? 'ton' ) );
	$html .= arkan_field( 'الحد الأدنى للطلب', '<input type="number" name="min_order" min="0" step="0.01" dir="ltr" value="' . esc_attr( $d['min_order'] ?? '' ) . '">' );
	$html .= arkan_field( 'السعر للوحدة', '<input type="number" name="price" min="0" step="0.01" dir="ltr" value="' . esc_attr( ! empty( $d['price'] ) ? $d['price'] : '' ) . '">', 'اتركه فارغًا ليظهر "السعر بالتفاوض"' );
	$html .= arkan_field( 'العملة', arkan_select( 'currency', array( 'EGP' => 'جنيه مصري', 'USD' => 'دولار أمريكي' ), $d['currency'] ?? 'EGP' ) );
	$html .= '<div class="am-field am-field--check"><label class="am-check"><input type="checkbox" name="negotiable" value="1"' . checked( ! empty( $d['negotiable'] ), true, false ) . '> السعر قابل للتفاوض</label></div>';
	$html .= '</div></fieldset>';

	$html .= '<fieldset><legend>الموقع والتسليم</legend><div class="am-grid-2">';
	$gov_default = $d['governorate']->slug ?? '';
	if ( ! $gov_default && $profile ) {
		$t = wp_get_post_terms( $profile, 'governorate', array( 'fields' => 'slugs' ) );
		$gov_default = $t ? $t[0] : '';
	}
	$html .= arkan_field( 'المحافظة', arkan_select( 'governorate', arkan_term_options( 'governorate' ), $gov_default, 'required', 'اختر المحافظة' ), '', true );
	$html .= arkan_field( 'مدة الإعلان', arkan_select( 'duration', array( '' => $listing_id ? 'بدون تغيير' : '30 يومًا (افتراضي)', 7 => '7 أيام', 15 => '15 يومًا', 30 => '30 يومًا', 60 => '60 يومًا', 90 => '90 يومًا' ), '' ) );
	$html .= '</div><div class="am-check-grid">';
	foreach ( arkan_delivery_options() as $k => $label ) {
		$html .= '<label class="am-check"><input type="checkbox" name="delivery[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $d['delivery'] ?? array(), true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	$html .= '</div></fieldset>';

	$html .= '<fieldset><legend>بيانات التواصل لهذا العرض</legend><div class="am-grid-2">';
	$html .= arkan_field( 'رقم الهاتف', '<input type="tel" name="phone" dir="ltr" value="' . esc_attr( $listing_id ? get_post_meta( $listing_id, '_am_phone', true ) : '' ) . '" placeholder="' . esc_attr( $profile ? get_post_meta( $profile, '_am_phone', true ) : '' ) . '">', 'اتركه فارغًا لاستخدام رقم حسابك' );
	$html .= arkan_field( 'رقم واتساب', '<input type="tel" name="whatsapp" dir="ltr" value="' . esc_attr( $listing_id ? get_post_meta( $listing_id, '_am_whatsapp', true ) : '' ) . '" placeholder="' . esc_attr( $profile ? get_post_meta( $profile, '_am_whatsapp', true ) : '' ) . '">' );
	$html .= '</div></fieldset>';

	$max = (int) arkan_setting( 'max_images' );
	$html .= '<fieldset><legend>صور المنتج</legend>';
	if ( ! empty( $d['gallery'] ) ) {
		$html .= '<div class="am-thumbs">';
		foreach ( $d['gallery'] as $att ) {
			$html .= '<label class="am-thumb"><input type="checkbox" name="keep_images[]" value="' . esc_attr( $att ) . '" checked>' . wp_get_attachment_image( $att, 'thumbnail' ) . '<span>إبقاء</span></label>';
		}
		$html .= '</div>';
	}
	$html .= arkan_field( 'أضف صورًا', '<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-am-max="' . esc_attr( $max ) . '">', sprintf( 'حتى %d صور، بحد أقصى %d ميجابايت للصورة (JPG, PNG, WEBP)', $max, (int) arkan_setting( 'max_image_mb' ) ) );
	$html .= '</fieldset>';

	$html .= '<div class="am-form__actions"><button type="submit" class="am-btn am-btn--primary am-btn--lg">' . ( $listing_id ? 'حفظ التعديلات' : 'نشر الإعلان' ) . '</button>';
	$html .= '<span class="am-muted">' . ( arkan_setting( 'auto_approve_listings' ) ? 'سيظهر الإعلان فورًا.' : 'سيظهر الإعلان بعد مراجعة فريق أركان ميتال.' ) . '</span></div></form>';
	return $html;
}

add_shortcode( 'arkan_listing_form', function () {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return arkan_listing_form_html( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
} );

/* -------------------------------------------------------------------------
 * [arkan_contact_form]
 * ---------------------------------------------------------------------- */

add_shortcode( 'arkan_contact_form', function () {
	$html  = arkan_flash() . arkan_form_open( 'arkan_contact', 'arkan_contact', false, 'am-form am-form--contact' ) . arkan_spam_fields();
	$html .= '<div class="am-grid-2">';
	$html .= arkan_field( 'الاسم', '<input type="text" name="name" required maxlength="100" autocomplete="name">', '', true );
	$html .= arkan_field( 'رقم الموبايل', '<input type="tel" name="phone" dir="ltr" inputmode="tel" autocomplete="tel">' );
	$html .= arkan_field( 'البريد الإلكتروني', '<input type="email" name="email" dir="ltr" autocomplete="email">' );
	$html .= arkan_field( 'نوع الرسالة', arkan_select( 'topic', array(
		'استفسار عام'          => 'استفسار عام',
		'استفسار تجاري / شراكة' => 'استفسار تجاري / شراكة',
		'إعلانات ومساحات مميزة' => 'إعلانات ومساحات مميزة',
		'دعم فني للحساب'       => 'دعم فني للحساب',
		'شكوى أو بلاغ'         => 'شكوى أو بلاغ',
	) ) );
	$html .= '</div>';
	$html .= arkan_field( 'رسالتك', '<textarea name="message" rows="5" required maxlength="3000"></textarea>', 'يرجى إدخال البريد الإلكتروني أو رقم الموبايل للتواصل معك', true );
	$html .= '<button type="submit" class="am-btn am-btn--primary am-btn--lg">إرسال الرسالة</button></form>';
	return $html;
} );

/* -------------------------------------------------------------------------
 * [arkan_dashboard]
 * ---------------------------------------------------------------------- */

function arkan_dashboard_tabs() {
	return array(
		'overview'      => 'نظرة عامة',
		'profile'       => 'ملفي التجاري',
		'listings'      => 'إعلاناتي',
		'inquiries'     => 'الرسائل والاستفسارات',
		'saved'         => 'الإعلانات المحفوظة',
		'favorites'     => 'التجار المفضلون',
		'verification'  => 'توثيق الحساب',
		'notifications' => 'الإشعارات',
	);
}

add_shortcode( 'arkan_dashboard', function () {
	if ( ! is_user_logged_in() ) {
		return '<div class="am-empty"><h3>يرجى تسجيل الدخول</h3><a class="am-btn am-btn--primary" href="' . esc_url( arkan_page_url( 'login', array( 'redirect_to' => rawurlencode( arkan_dashboard_url() ) ) ) ) . '">تسجيل الدخول</a></div>';
	}
	if ( ! current_user_can( 'arkan_trade' ) ) {
		return '<div class="am-alert">هذه اللوحة مخصصة لحسابات التجار. <a href="' . esc_url( admin_url( 'admin.php?page=arkan' ) ) . '">لوحة الإدارة</a></div>';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'overview';
	$tabs = arkan_dashboard_tabs();
	if ( ! isset( $tabs[ $tab ] ) && 'listing-form' !== $tab ) {
		$tab = 'overview';
	}
	$uid    = get_current_user_id();
	$unread = arkan_unread_notifications( $uid );

	$nav = '<nav class="am-dash__nav" aria-label="لوحة التحكم"><ul>';
	foreach ( $tabs as $key => $label ) {
		$active = ( $key === $tab || ( 'listing-form' === $tab && 'listings' === $key ) );
		$badge  = ( 'notifications' === $key && $unread ) ? ' <span class="am-badge">' . (int) $unread . '</span>' : '';
		$nav   .= '<li><a href="' . esc_url( arkan_dashboard_url( $key ) ) . '"' . ( $active ? ' aria-current="page" class="is-active"' : '' ) . '>' . esc_html( $label ) . $badge . '</a></li>';
	}
	$nav .= '<li><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">تسجيل الخروج</a></li></ul></nav>';

	$fn   = 'arkan_dash_' . str_replace( '-', '_', $tab );
	$body = function_exists( $fn ) ? call_user_func( $fn, $uid ) : '';
	return '<div class="am-dash">' . $nav . '<div class="am-dash__body">' . arkan_flash() . $body . '</div></div>';
} );

function arkan_dash_status_banner( $uid ) {
	$status = arkan_account_status( $uid );
	if ( 'pending' === $status ) {
		return '<div class="am-alert am-alert--warning">حسابك قيد المراجعة من فريق أركان ميتال. يمكنك استكمال ملفك التجاري الآن، وستتمكن من نشر الإعلانات فور الاعتماد.</div>';
	}
	if ( 'rejected' === $status ) {
		return '<div class="am-alert am-alert--error">لم يتم اعتماد حسابك. <a href="' . esc_url( arkan_page_url( 'contact' ) ) . '">تواصل معنا</a> لمزيد من التفاصيل.</div>';
	}
	return '';
}

function arkan_count_user_listings( $uid, $status ) {
	$q = new WP_Query( array(
		'post_type'      => 'marketplace_listing',
		'post_status'    => $status,
		'author'         => $uid,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	return (int) $q->found_posts;
}

function arkan_dash_overview( $uid ) {
	global $wpdb;
	$profile  = arkan_user_profile_id( $uid );
	$unread   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}arkan_inquiries WHERE recipient_id = %d AND is_read = 0", $uid ) );
	$views    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(pm.meta_value) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_am_views' AND p.post_author = %d AND p.post_type = 'marketplace_listing'", $uid ) );
	$stats    = array(
		'إعلانات نشطة'        => arkan_count_user_listings( $uid, 'publish' ),
		'قيد المراجعة'         => arkan_count_user_listings( $uid, 'pending' ),
		'استفسارات غير مقروءة' => $unread,
		'مشاهدات إعلاناتك'     => $views,
	);
	$html  = arkan_dash_status_banner( $uid );
	$html .= '<div class="am-dash__head"><h2>مرحبًا، ' . esc_html( wp_get_current_user()->display_name ) . '</h2>';
	if ( $profile && 'publish' === get_post_status( $profile ) ) {
		$html .= '<a class="am-link" href="' . esc_url( get_permalink( $profile ) ) . '">عرض صفحتي العامة ←</a>';
	}
	$html .= '</div><div class="am-stats">';
	foreach ( $stats as $label => $n ) {
		$html .= '<div class="am-stat"><strong>' . esc_html( arkan_number( $n, 0 ) ) . '</strong><span>' . esc_html( $label ) . '</span></div>';
	}
	$html .= '</div><div class="am-quick">';
	$html .= '<a class="am-btn am-btn--primary" href="' . esc_url( arkan_dashboard_url( 'listing-form', array( 'type' => 'sell' ) ) ) . '">+ عرض للبيع</a>';
	$html .= '<a class="am-btn am-btn--secondary" href="' . esc_url( arkan_dashboard_url( 'listing-form', array( 'type' => 'buy' ) ) ) . '">+ طلب شراء</a>';
	$html .= '<a class="am-btn am-btn--ghost" href="' . esc_url( get_post_type_archive_link( 'marketplace_listing' ) ) . '">تصفح السوق</a>';
	$html .= '</div>';
	return $html;
}

function arkan_dash_profile( $uid ) {
	$pid  = arkan_user_profile_id( $uid );
	$user = get_userdata( $uid );
	if ( ! $pid ) {
		return '<div class="am-alert am-alert--error">لا يوجد ملف تجاري مرتبط بالحساب. تواصل مع الدعم.</div>';
	}
	$gov  = wp_get_post_terms( $pid, 'governorate', array( 'fields' => 'slugs' ) );
	$cats = wp_get_post_terms( $pid, 'listing_category', array( 'fields' => 'slugs' ) );
	$html  = '<h2>ملفي التجاري</h2>' . arkan_form_open( 'arkan_save_profile', 'arkan_save_profile', true );
	$html .= '<div class="am-profile-logo">' . ( has_post_thumbnail( $pid ) ? get_the_post_thumbnail( $pid, 'thumbnail' ) : '<span class="am-avatar">' . esc_html( mb_substr( get_the_title( $pid ), 0, 1 ) ) . '</span>' );
	$html .= arkan_field( 'شعار النشاط', '<input type="file" name="logo[]" accept="image/jpeg,image/png,image/webp">' ) . '</div>';
	$html .= '<div class="am-grid-2">';
	$html .= arkan_field( 'الاسم بالكامل', '<input type="text" name="full_name" required value="' . esc_attr( $user->display_name ) . '">', '', true );
	$html .= arkan_field( 'اسم النشاط التجاري', '<input type="text" name="business_name" required value="' . esc_attr( get_the_title( $pid ) ) . '">', '', true );
	$html .= arkan_field( 'نوع النشاط', arkan_select( 'business_type', arkan_business_types(), get_post_meta( $pid, '_am_business_type', true ) ), '', true );
	$html .= arkan_field( 'المحافظة', arkan_select( 'governorate', arkan_term_options( 'governorate' ), $gov ? $gov[0] : '' ) );
	$html .= arkan_field( 'رقم الموبايل', '<input type="tel" name="mobile" required dir="ltr" value="' . esc_attr( get_post_meta( $pid, '_am_phone', true ) ) . '">', '', true );
	$html .= arkan_field( 'رقم واتساب', '<input type="tel" name="whatsapp" dir="ltr" value="' . esc_attr( get_post_meta( $pid, '_am_whatsapp', true ) ) . '">' );
	$html .= arkan_field( 'بريد التواصل العام', '<input type="email" name="public_email" dir="ltr" value="' . esc_attr( get_post_meta( $pid, '_am_email', true ) ) . '">', 'يظهر في صفحتك العامة' );
	$html .= arkan_field( 'كلمة مرور جديدة', '<input type="password" name="new_password" minlength="8" autocomplete="new-password">', 'اتركها فارغة لعدم التغيير' );
	$html .= '</div>';
	$html .= arkan_field( 'نبذة عن النشاط', '<textarea name="about" rows="4" maxlength="2000">' . esc_textarea( get_post_field( 'post_content', $pid ) ) . '</textarea>' );
	$html .= '<fieldset><legend>المنتجات والفئات</legend><div class="am-check-grid">';
	foreach ( arkan_term_options( 'listing_category', false ) as $slug => $name ) {
		$html .= '<label class="am-check"><input type="checkbox" name="categories[]" value="' . esc_attr( $slug ) . '"' . checked( in_array( $slug, $cats, true ), true, false ) . '> ' . esc_html( $name ) . '</label>';
	}
	$html .= '</div></fieldset><button type="submit" class="am-btn am-btn--primary">حفظ البيانات</button></form>';
	return $html;
}

function arkan_dash_listings( $uid ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$kind  = isset( $_GET['kind'] ) && in_array( $_GET['kind'], array( 'sell', 'buy' ), true ) ? sanitize_key( $_GET['kind'] ) : '';
	$args  = array(
		'post_type'      => 'marketplace_listing',
		'post_status'    => array( 'publish', 'pending', 'am_paused', 'am_expired', 'am_rejected', 'draft' ),
		'author'         => $uid,
		'posts_per_page' => 100,
	);
	if ( $kind ) {
		$args['meta_query'] = array( array( 'key' => '_am_type', 'value' => $kind ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $args );
	$html  = arkan_dash_status_banner( $uid );
	$html .= '<div class="am-dash__head"><h2>إعلاناتي</h2><a class="am-btn am-btn--primary" href="' . esc_url( arkan_dashboard_url( 'listing-form' ) ) . '">+ إعلان جديد</a></div>';
	$html .= '<div class="am-pills">';
	foreach ( array( '' => 'الكل', 'sell' => 'عروض البيع', 'buy' => 'طلبات الشراء' ) as $k => $label ) {
		$html .= '<a class="am-pill' . ( $k === $kind ? ' is-active' : '' ) . '" href="' . esc_url( arkan_dashboard_url( 'listings', $k ? array( 'kind' => $k ) : array() ) ) . '">' . esc_html( $label ) . '</a>';
	}
	$html .= '</div>';
	if ( ! $posts ) {
		return $html . '<div class="am-empty"><p>لا توجد إعلانات بعد.</p></div>';
	}
	$html .= '<div class="am-table-wrap"><table class="am-table"><thead><tr><th>الإعلان</th><th>النوع</th><th>الحالة</th><th>ينتهي</th><th>مشاهدات</th><th>إجراءات</th></tr></thead><tbody>';
	foreach ( $posts as $p ) {
		$d       = arkan_listing_data( $p );
		$actions = array( '<a href="' . esc_url( arkan_dashboard_url( 'listing-form', array( 'id' => $p->ID ) ) ) . '">تعديل</a>' );
		if ( 'publish' === $p->post_status ) {
			$actions[] = '<a href="' . esc_url( $d['url'] ) . '">عرض</a>';
			$actions[] = '<a href="' . esc_url( arkan_listing_action_url( $p->ID, 'pause' ) ) . '">إيقاف مؤقت</a>';
		}
		if ( 'am_paused' === $p->post_status && 'approved' === arkan_account_status( $uid ) ) {
			$actions[] = '<a href="' . esc_url( arkan_listing_action_url( $p->ID, 'resume' ) ) . '">إعادة تفعيل</a>';
		}
		if ( in_array( $p->post_status, array( 'publish', 'am_expired', 'am_paused' ), true ) ) {
			$actions[] = '<a href="' . esc_url( arkan_listing_action_url( $p->ID, 'renew' ) ) . '">تجديد</a>';
		}
		$actions[] = '<a class="am-danger" data-am-confirm href="' . esc_url( arkan_listing_action_url( $p->ID, 'delete' ) ) . '">حذف</a>';
		$reason    = 'am_rejected' === $p->post_status ? get_post_meta( $p->ID, '_am_reject_reason', true ) : '';
		$html     .= '<tr><td data-label="الإعلان"><strong>' . esc_html( $d['title'] ) . '</strong>' . ( $reason ? '<br><small class="am-danger">سبب الرفض: ' . esc_html( $reason ) . '</small>' : '' ) . '</td>'
			. '<td data-label="النوع">' . ( 'buy' === $d['type'] ? 'طلب شراء' : 'عرض بيع' ) . '</td>'
			. '<td data-label="الحالة">' . arkan_status_badge( $p->post_status ) . '</td>'
			. '<td data-label="ينتهي">' . ( $d['expires'] ? esc_html( wp_date( 'j M Y', $d['expires'] ) ) : '—' ) . '</td>'
			. '<td data-label="مشاهدات">' . esc_html( arkan_number( $d['views'], 0 ) ) . '</td>'
			. '<td data-label="إجراءات" class="am-actions">' . implode( ' · ', $actions ) . '</td></tr>';
	}
	return $html . '</tbody></table></div>';
}

function arkan_dash_listing_form( $uid ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	return '<h2>' . ( $id ? 'تعديل الإعلان' : 'إعلان جديد' ) . '</h2>' . arkan_listing_form_html( $id, false );
}

function arkan_dash_inquiries( $uid ) {
	global $wpdb;
	$t        = $wpdb->prefix . 'arkan_inquiries';
	$received = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE recipient_id = %d ORDER BY created_at DESC LIMIT 100", $uid ) );
	$sent     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE sender_id = %d AND type <> 'contact' ORDER BY created_at DESC LIMIT 100", $uid ) );
	$intents  = array( 'buy' => 'يرغب في الشراء', 'sell' => 'يرغب في البيع', 'question' => 'استفسار' );
	$html     = '<h2>الرسائل والاستفسارات</h2><h3>الواردة</h3>';
	if ( ! $received ) {
		$html .= '<div class="am-empty"><p>لا توجد استفسارات واردة بعد.</p></div>';
	}
	foreach ( $received as $r ) {
		$wa    = arkan_whatsapp_url( $r->phone, 'مرحبًا ' . $r->name . '، بخصوص استفسارك عن "' . $r->subject . '" على أركان ميتال' );
		$html .= '<article class="am-inquiry' . ( $r->is_read ? '' : ' is-unread' ) . '" data-am-inquiry="' . esc_attr( $r->id ) . '">'
			. '<header><strong>' . esc_html( $r->name ) . '</strong> <span class="am-tag">' . esc_html( $intents[ $r->intent ] ?? '' ) . '</span>'
			. '<time>' . esc_html( arkan_time_ago( strtotime( $r->created_at . ' UTC' ) ) ) . '</time></header>'
			. '<p class="am-muted">بخصوص: ' . ( $r->listing_id ? '<a href="' . esc_url( get_permalink( $r->listing_id ) ) . '">' . esc_html( $r->subject ) . '</a>' : esc_html( $r->subject ) ) . ( $r->quantity ? ' · الكمية: ' . esc_html( $r->quantity ) : '' ) . '</p>'
			. '<p>' . nl2br( esc_html( $r->message ) ) . '</p><div class="am-inquiry__actions">'
			. ( $wa ? '<a class="am-btn am-btn--wa am-btn--sm" target="_blank" rel="noopener" href="' . esc_url( $wa ) . '">رد عبر واتساب</a>' : '' )
			. '<a class="am-btn am-btn--ghost am-btn--sm" href="' . esc_url( arkan_tel_url( $r->phone ) ) . '" dir="ltr">' . esc_html( $r->phone ) . '</a>'
			. ( is_email( $r->email ) ? '<a class="am-btn am-btn--ghost am-btn--sm" href="mailto:' . esc_attr( $r->email ) . '">بريد إلكتروني</a>' : '' )
			. '</div></article>';
	}
	$html .= '<h3>المرسلة</h3>';
	if ( ! $sent ) {
		$html .= '<div class="am-empty"><p>لم ترسل أي استفسارات بعد.</p></div>';
	}
	foreach ( $sent as $r ) {
		$html .= '<article class="am-inquiry is-sent"><header><strong>إلى: ' . esc_html( $r->profile_id ? get_the_title( $r->profile_id ) : $r->subject ) . '</strong><time>' . esc_html( arkan_time_ago( strtotime( $r->created_at . ' UTC' ) ) ) . '</time></header>'
			. '<p class="am-muted">بخصوص: ' . esc_html( $r->subject ) . '</p><p>' . nl2br( esc_html( $r->message ) ) . '</p></article>';
	}
	return $html;
}

function arkan_dash_saved( $uid ) {
	$ids  = arkan_user_list( 'am_saved_listings', $uid );
	$html = '<h2>الإعلانات المحفوظة</h2>';
	$ids  = $ids ? get_posts( array( 'post_type' => 'marketplace_listing', 'post__in' => $ids, 'posts_per_page' => 100, 'fields' => 'ids', 'orderby' => 'post__in' ) ) : array();
	if ( ! $ids ) {
		return $html . '<div class="am-empty"><p>لم تحفظ أي إعلانات بعد. استخدم زر "حفظ" على أي إعلان للرجوع إليه لاحقًا.</p></div>';
	}
	$html .= '<div class="am-listing-grid">';
	foreach ( $ids as $id ) {
		$html .= arkan_render_listing_card( $id );
	}
	return $html . '</div>';
}

function arkan_dash_favorites( $uid ) {
	$ids  = arkan_user_list( 'am_fav_traders', $uid );
	$html = '<h2>التجار المفضلون</h2>';
	$ids  = $ids ? get_posts( array( 'post_type' => 'trader_profile', 'post__in' => $ids, 'posts_per_page' => 100 ) ) : array();
	if ( ! $ids ) {
		return $html . '<div class="am-empty"><p>لا يوجد تجار في المفضلة بعد.</p><a class="am-btn am-btn--ghost" href="' . esc_url( get_post_type_archive_link( 'trader_profile' ) ) . '">تصفح دليل التجار</a></div>';
	}
	$html .= '<ul class="am-list">';
	foreach ( $ids as $p ) {
		$wa    = arkan_whatsapp_url( get_post_meta( $p->ID, '_am_whatsapp', true ) );
		$html .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '"><strong>' . esc_html( get_the_title( $p ) ) . '</strong></a> <span class="am-muted">' . esc_html( arkan_label( 'business_types', get_post_meta( $p->ID, '_am_business_type', true ) ) ) . '</span>'
			. ( $wa ? ' <a class="am-btn am-btn--wa am-btn--sm" target="_blank" rel="noopener" href="' . esc_url( $wa ) . '">واتساب</a>' : '' ) . ' ' . arkan_fav_button( $p->ID, 'am-btn--sm' ) . '</li>';
	}
	return $html . '</ul>';
}

function arkan_dash_verification( $uid ) {
	$pid = arkan_user_profile_id( $uid );
	if ( ! $pid ) {
		return '';
	}
	$html = '<h2>توثيق الحساب</h2>';
	if ( arkan_is_verified_profile( $pid ) ) {
		return $html . '<div class="am-alert am-alert--success">حسابك موثّق ✓ — تظهر شارة "تاجر موثّق" على صفحتك وإعلاناتك.</div>';
	}
	if ( get_post_meta( $pid, '_am_verification_requested', true ) ) {
		return $html . '<div class="am-alert am-alert--warning">طلب التوثيق قيد المراجعة. سيتواصل معك فريق أركان ميتال لاستكمال المستندات.</div>';
	}
	$html .= '<p>شارة "تاجر موثّق" تزيد ثقة المشترين في إعلاناتك. يراجع فريق أركان ميتال بيانات السجل التجاري والبطاقة الضريبية ويتواصل معك للتحقق.</p>';
	$html .= arkan_form_open( 'arkan_request_verification', 'arkan_request_verification' ) . '<div class="am-grid-2">';
	$html .= arkan_field( 'رقم السجل التجاري', '<input type="text" name="cr_number" required dir="ltr" value="' . esc_attr( get_post_meta( $pid, '_am_cr_number', true ) ) . '">', '', true );
	$html .= arkan_field( 'رقم البطاقة الضريبية', '<input type="text" name="tax_card" dir="ltr">' );
	$html .= '</div><button type="submit" class="am-btn am-btn--primary">إرسال طلب التوثيق</button></form>';
	return $html;
}

function arkan_dash_notifications( $uid ) {
	global $wpdb;
	$t    = $wpdb->prefix . 'arkan_notifications';
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d ORDER BY created_at DESC LIMIT 100", $uid ) );
	$wpdb->update( $t, array( 'is_read' => 1 ), array( 'user_id' => $uid, 'is_read' => 0 ) );
	$html = '<h2>الإشعارات</h2>';
	if ( ! $rows ) {
		return $html . '<div class="am-empty"><p>لا توجد إشعارات.</p></div>';
	}
	$html .= '<ul class="am-notifications">';
	foreach ( $rows as $n ) {
		$html .= '<li class="' . ( $n->is_read ? '' : 'is-unread' ) . '"><span>' . ( $n->link ? '<a href="' . esc_url( $n->link ) . '">' . esc_html( $n->message ) . '</a>' : esc_html( $n->message ) ) . '</span><time>' . esc_html( arkan_time_ago( strtotime( $n->created_at . ' UTC' ) ) ) . '</time></li>';
	}
	return $html . '</ul>';
}
