<?php
/**
 * Activation: database tables, roles, terms, pages and cron.
 */

defined( 'ABSPATH' ) || exit;

function arkan_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	$p = $wpdb->prefix;

	dbDelta( "CREATE TABLE {$p}arkan_price_records (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		instrument_id BIGINT UNSIGNED NOT NULL,
		price DECIMAL(20,4) NOT NULL,
		currency VARCHAR(8) NOT NULL,
		unit VARCHAR(16) NOT NULL,
		source_id VARCHAR(64) NOT NULL DEFAULT '',
		source_name VARCHAR(191) NOT NULL DEFAULT '',
		source_url VARCHAR(500) NOT NULL DEFAULT '',
		data_type VARCHAR(16) NOT NULL DEFAULT 'manual',
		verification VARCHAR(16) NOT NULL DEFAULT 'indicative',
		note VARCHAR(255) NOT NULL DEFAULT '',
		recorded_at DATETIME NOT NULL,
		created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY instrument_time (instrument_id, recorded_at)
	) $c;" );

	dbDelta( "CREATE TABLE {$p}arkan_inquiries (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		type VARCHAR(16) NOT NULL DEFAULT 'listing',
		listing_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		profile_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		sender_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		recipient_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		name VARCHAR(191) NOT NULL DEFAULT '',
		phone VARCHAR(32) NOT NULL DEFAULT '',
		email VARCHAR(191) NOT NULL DEFAULT '',
		subject VARCHAR(191) NOT NULL DEFAULT '',
		intent VARCHAR(16) NOT NULL DEFAULT '',
		quantity VARCHAR(64) NOT NULL DEFAULT '',
		message TEXT NOT NULL,
		is_read TINYINT(1) NOT NULL DEFAULT 0,
		ip VARCHAR(45) NOT NULL DEFAULT '',
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY recipient (recipient_id, is_read),
		KEY sender (sender_id)
	) $c;" );

	dbDelta( "CREATE TABLE {$p}arkan_reports (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		object_type VARCHAR(32) NOT NULL DEFAULT 'listing',
		object_id BIGINT UNSIGNED NOT NULL,
		reporter_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		reason VARCHAR(64) NOT NULL DEFAULT '',
		details TEXT NOT NULL,
		status VARCHAR(16) NOT NULL DEFAULT 'open',
		ip VARCHAR(45) NOT NULL DEFAULT '',
		created_at DATETIME NOT NULL,
		resolved_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		resolved_at DATETIME NULL,
		PRIMARY KEY  (id),
		KEY status (status)
	) $c;" );

	dbDelta( "CREATE TABLE {$p}arkan_notifications (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		user_id BIGINT UNSIGNED NOT NULL,
		message VARCHAR(500) NOT NULL,
		link VARCHAR(500) NOT NULL DEFAULT '',
		is_read TINYINT(1) NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY user_read (user_id, is_read)
	) $c;" );

	dbDelta( "CREATE TABLE {$p}arkan_audit_log (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		action VARCHAR(64) NOT NULL,
		object_type VARCHAR(32) NOT NULL DEFAULT '',
		object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		details TEXT NOT NULL,
		ip VARCHAR(45) NOT NULL DEFAULT '',
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY action (action),
		KEY created (created_at)
	) $c;" );

	update_option( 'arkan_db_version', ARKAN_DB_VERSION );
}

function arkan_install_terms() {
	foreach ( arkan_listing_categories() as $slug => $def ) {
		if ( term_exists( $slug, 'listing_category' ) ) {
			continue;
		}
		$args = array( 'slug' => $slug );
		if ( $def[1] ) {
			$parent = get_term_by( 'slug', $def[1], 'listing_category' );
			if ( $parent ) {
				$args['parent'] = $parent->term_id;
			}
		}
		wp_insert_term( $def[0], 'listing_category', $args );
	}
	foreach ( arkan_governorates() as $slug => $name ) {
		if ( ! term_exists( $slug, 'governorate' ) ) {
			wp_insert_term( $name, 'governorate', array( 'slug' => $slug ) );
		}
	}
	$topics = array(
		'global-markets' => 'الأسواق العالمية',
		'egypt-industry' => 'صناعة المعادن في مصر',
		'gold'           => 'الذهب',
		'iron-steel'     => 'الحديد والصلب',
		'aluminum'       => 'سوق الألومنيوم',
		'scrap'          => 'تجارة الخردة',
		'trade'          => 'الاستيراد والتصدير',
	);
	foreach ( $topics as $slug => $name ) {
		if ( ! term_exists( $slug, 'news_topic' ) ) {
			wp_insert_term( $name, 'news_topic', array( 'slug' => $slug ) );
		}
	}
}

/** Default price instruments (no prices — those come only from sources or admins). */
function arkan_install_instruments() {
	if ( get_option( 'arkan_instruments_seeded' ) ) {
		return;
	}
	$defs = array(
		array( 'ذهب عيار 21 – السوق المصري', 'gold', 'egypt', 'EGP', 'gram' ),
		array( 'الذهب – السعر العالمي', 'gold', 'international', 'USD', 'ounce' ),
		array( 'حديد التسليح – السوق المصري', 'iron', 'egypt', 'EGP', 'ton' ),
		array( 'الحديد – السعر العالمي', 'iron', 'international', 'USD', 'ton' ),
		array( 'الألومنيوم – السوق المصري', 'aluminum', 'egypt', 'EGP', 'ton' ),
		array( 'الألومنيوم – بورصة لندن', 'aluminum', 'international', 'USD', 'ton' ),
		array( 'النحاس – السوق المصري', 'copper', 'egypt', 'EGP', 'ton' ),
		array( 'النحاس – بورصة لندن', 'copper', 'international', 'USD', 'ton' ),
		array( 'خردة الحديد – السوق المصري', 'iron_scrap', 'egypt', 'EGP', 'ton' ),
		array( 'خردة الألومنيوم – السوق المصري', 'aluminum_scrap', 'egypt', 'EGP', 'kg' ),
		array( 'الدولار الأمريكي مقابل الجنيه', 'fx_usd_egp', 'egypt', 'EGP', 'unit' ),
	);
	foreach ( $defs as $i => $d ) {
		$id = wp_insert_post( array(
			'post_type'   => 'metal_price',
			'post_status' => 'publish',
			'post_title'  => $d[0],
			'menu_order'  => $i,
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_am_metal', $d[1] );
			update_post_meta( $id, '_am_market', $d[2] );
			update_post_meta( $id, '_am_currency', $d[3] );
			update_post_meta( $id, '_am_unit', $d[4] );
			update_post_meta( $id, '_am_source_id', 'manual' );
			update_post_meta( $id, '_am_multiplier', 1 );
		}
	}
	update_option( 'arkan_instruments_seeded', 1 );
}

function arkan_install_pages() {
	$ids = (array) get_option( 'arkan_page_ids', array() );
	foreach ( arkan_pages() as $key => $def ) {
		if ( ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ) {
			continue;
		}
		$existing = get_page_by_path( $def[0] );
		if ( $existing ) {
			$ids[ $key ] = $existing->ID;
			continue;
		}
		$content = $def[2];
		if ( 'about' === $key ) {
			$content = '<!-- wp:paragraph --><p>أركان ميتال منصة رقمية تهدف إلى تطوير تجارة المعادن والخردة في السوق المصري من خلال توفير بيئة رقمية تجمع التجار والموردين والمصانع والمشترين، وتساعدهم على الوصول إلى فرص البيع والشراء ومتابعة أسعار المعادن والتواصل بصورة أكثر سهولة وشفافية.</p><!-- /wp:paragraph -->';
		}
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $def[0],
			'post_title'   => $def[1],
			'post_content' => $content,
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $key ] = $id;
			if ( $def[3] ) {
				update_post_meta( $id, '_wp_page_template', $def[3] );
			}
		}
	}
	update_option( 'arkan_page_ids', $ids );

	// Static front page.
	if ( 'page' !== get_option( 'show_on_front' ) ) {
		$home = get_page_by_path( 'home' );
		$home_id = $home ? $home->ID : wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_name'   => 'home',
			'post_title'  => 'الرئيسية',
		) );
		if ( $home_id && ! is_wp_error( $home_id ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home_id );
		}
	}
}

function arkan_activate() {
	arkan_install_tables();
	arkan_register_post_types();
	arkan_register_taxonomies();
	arkan_install_roles();
	arkan_install_terms();
	arkan_install_instruments();
	arkan_install_pages();
	if ( ! get_option( 'arkan_price_sources' ) ) {
		update_option( 'arkan_price_sources', arkan_default_sources() );
	}
	if ( ! wp_next_scheduled( 'arkan_hourly' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'arkan_hourly' );
	}
	if ( ! wp_next_scheduled( 'arkan_fetch_prices' ) ) {
		wp_schedule_event( time() + 120, 'arkan_15min', 'arkan_fetch_prices' );
	}
	flush_rewrite_rules();
}

function arkan_deactivate() {
	wp_clear_scheduled_hook( 'arkan_hourly' );
	wp_clear_scheduled_hook( 'arkan_fetch_prices' );
	flush_rewrite_rules();
}

add_filter( 'cron_schedules', function ( $s ) {
	$s['arkan_15min'] = array( 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'Every 15 minutes (Arkan)' );
	return $s;
} );
