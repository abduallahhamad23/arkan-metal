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
	arkan_install_global_instruments();
	arkan_install_local_aluminum_instruments();
	arkan_insert_instrument( 'الدولار الأمريكي مقابل الجنيه', 'fx_usd_egp', 'egypt', 'EGP', 'unit', 50 );
	update_option( 'arkan_instruments_seeded', 1 );
	update_option( 'arkan_content_version', ARKAN_CONTENT_VERSION );
}

/**
 * Global prices in the app's order (aluminum, gold, silver, copper), all from the metals.dev
 * source. Creates missing ones; an existing one is published again and put in order, and is
 * pointed at metals.dev only if it is still a plain manual instrument (admin changes are kept).
 */
function arkan_install_global_instruments() {
	$order = 0;
	foreach ( arkan_global_metals() as $metal => $def ) {
		$existing = get_posts( array(
			'post_type'      => 'metal_price',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_am_metal', 'value' => $metal ),
				array( 'key' => '_am_market', 'value' => 'international' ),
			),
		) );
		if ( ! $existing ) {
			$id = arkan_insert_instrument( $def[0], $metal, 'international', 'USD', $def[2], $order, 'metals_dev', $def[1] );
			if ( $id ) {
				update_post_meta( $id, '_am_multiplier', $def[3] );
			}
		} else {
			$p = $existing[0];
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish', 'menu_order' => $order ) );
			if ( 'manual' === get_post_meta( $p->ID, '_am_source_id', true ) && ! get_post_meta( $p->ID, '_am_source_path', true ) ) {
				wp_update_post( array( 'ID' => $p->ID, 'post_title' => $def[0] ) );
				update_post_meta( $p->ID, '_am_source_id', 'metals_dev' );
				update_post_meta( $p->ID, '_am_source_path', $def[1] );
				update_post_meta( $p->ID, '_am_currency', 'USD' );
				update_post_meta( $p->ID, '_am_unit', $def[2] );
				update_post_meta( $p->ID, '_am_multiplier', $def[3] );
				delete_post_meta( $p->ID, '_am_invert' );
			}
		}
		++$order;
	}
}

/**
 * @return int Instrument ID (0 on failure). No price is created.
 */
function arkan_insert_instrument( $title, $metal, $market, $currency, $unit, $order, $source_id = 'manual', $path = '' ) {
	$id = wp_insert_post( array(
		'post_type'   => 'metal_price',
		'post_status' => 'publish',
		'post_title'  => $title,
		'menu_order'  => $order,
	) );
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_am_metal', $metal );
	update_post_meta( $id, '_am_market', $market );
	update_post_meta( $id, '_am_currency', $currency );
	update_post_meta( $id, '_am_unit', $unit );
	update_post_meta( $id, '_am_source_id', $source_id );
	update_post_meta( $id, '_am_source_path', $path );
	update_post_meta( $id, '_am_multiplier', 1 );
	return (int) $id;
}

/** One local-market instrument per aluminum product (EGP; scrap per kg, the rest per ton). Skips ones that exist. */
function arkan_install_local_aluminum_instruments() {
	$i = 10;
	foreach ( arkan_local_aluminum_products() as $metal => $label ) {
		++$i;
		if ( arkan_get_instruments( array( 'metal' => $metal, 'market' => 'egypt' ) ) ) {
			continue;
		}
		arkan_insert_instrument( $label, $metal, 'egypt', 'EGP', 'al_scrap' === $metal ? 'kg' : 'ton', $i );
	}
}

/**
 * Content update 1.1.0 for sites installed with 1.0.x (runs once, keeps all data):
 * - local prices become the 7 aluminum products; iron, copper and gold instruments are
 *   moved to drafts (their price history is kept);
 * - global prices = LME aluminum via the metals.dev source (waiting for an API key);
 * - iron and copper categories are removed when empty, otherwise hidden;
 * - aluminum categories renamed/added to match the app;
 * - slogan and About page text updated when they still hold the old default text.
 *
 * Content update 1.2.0 (runs on 1.0 and 1.1 sites):
 * - global prices = aluminum, gold, silver, copper (app order), all from metals.dev;
 * - activities replaced by the app's list; old activities with a clear match are moved over.
 */
function arkan_upgrade_content() {
	$from = get_option( 'arkan_content_version', '1.0.0' );
	if ( version_compare( $from, ARKAN_CONTENT_VERSION, '>=' ) ) {
		return;
	}

	if ( version_compare( $from, '1.1.0', '<' ) ) {
		arkan_upgrade_content_110();
	}
	if ( version_compare( $from, '1.2.0', '<' ) ) {
		arkan_upgrade_content_120();
	}

	update_option( 'arkan_content_version', ARKAN_CONTENT_VERSION );
	arkan_audit( 'content_upgrade', 'system', 0, $from . ' → ' . ARKAN_CONTENT_VERSION );
}

function arkan_upgrade_content_110() {
	// Price sources: add the metals.dev preset.
	$sources = (array) get_option( 'arkan_price_sources', array() );
	if ( $sources && ! isset( $sources['metals_dev'] ) ) {
		$sources['metals_dev'] = arkan_metals_dev_source();
		update_option( 'arkan_price_sources', $sources, false );
	}

	// Instruments.
	$all = get_posts( array( 'post_type' => 'metal_price', 'post_status' => 'any', 'posts_per_page' => 200 ) );
	foreach ( $all as $p ) {
		$metal  = get_post_meta( $p->ID, '_am_metal', true );
		$market = get_post_meta( $p->ID, '_am_market', true );
		if ( 'aluminum_scrap' === $metal && 'egypt' === $market ) {
			// Same product as the app's "aluminum scrap": keep it and its history.
			update_post_meta( $p->ID, '_am_metal', 'al_scrap' );
			wp_update_post( array( 'ID' => $p->ID, 'post_title' => 'إسكراب ألومنيوم', 'menu_order' => 13 ) );
		} elseif ( 'aluminum' === $metal && 'international' === $market ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_title' => 'الألومنيوم – بورصة لندن (LME)', 'menu_order' => 0 ) );
			if ( 'manual' === get_post_meta( $p->ID, '_am_source_id', true ) && ! get_post_meta( $p->ID, '_am_source_path', true ) ) {
				update_post_meta( $p->ID, '_am_source_id', 'metals_dev' );
				update_post_meta( $p->ID, '_am_source_path', 'metals.lme_aluminum' );
			}
		} elseif ( in_array( $metal, array( 'gold', 'iron', 'copper', 'iron_scrap', 'aluminum' ), true ) && 'publish' === $p->post_status ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
		}
	}
	arkan_install_local_aluminum_instruments();

	// Categories.
	$renames = array(
		'aluminum-scrap'    => array( 'خردة الألومنيوم', 'إسكراب ألومنيوم' ),
		'aluminum-profiles' => array( 'قطاعات الألومنيوم', 'قطاعات ألومنيوم' ),
		'aluminum-ingots'   => array( 'سبائك الألومنيوم', 'قوالب ألومنيوم' ),
	);
	foreach ( $renames as $slug => $names ) {
		$t = get_term_by( 'slug', $slug, 'listing_category' );
		if ( $t && $t->name === $names[0] ) {
			wp_update_term( $t->term_id, 'listing_category', array( 'name' => $names[1] ) );
		}
	}
	arkan_install_terms();
	foreach ( arkan_disabled_category_slugs() as $slug ) {
		$t = get_term_by( 'slug', $slug, 'listing_category' );
		if ( $t ) {
			$used = get_posts( array( 'post_type' => array( 'marketplace_listing', 'trader_profile' ), 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'listing_category', 'terms' => $t->term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( ! $used ) {
				wp_delete_term( $t->term_id, 'listing_category' );
			}
		}
	}

	// Slogan and About page.
	if ( in_array( get_option( 'blogdescription' ), array( 'سوق المعادن في مكان واحد', '' ), true ) ) {
		update_option( 'blogdescription', ARKAN_SLOGAN );
	}
	$about = arkan_page_id( 'about' );
	if ( $about && false !== strpos( (string) get_post_field( 'post_content', $about ), 'أركان ميتال منصة رقمية تهدف إلى تطوير تجارة المعادن والخردة' ) ) {
		wp_update_post( array( 'ID' => $about, 'post_content' => arkan_about_intro_content() ) );
	}
}

function arkan_upgrade_content_120() {
	$sources = (array) get_option( 'arkan_price_sources', array() );
	if ( $sources && ! isset( $sources['metals_dev'] ) ) {
		$sources['metals_dev'] = arkan_metals_dev_source();
		update_option( 'arkan_price_sources', $sources, false );
	}
	if ( isset( $sources['metals_dev']['name'] ) && 'بورصة لندن للمعادن (LME) عبر metals.dev' === $sources['metals_dev']['name'] ) {
		$sources['metals_dev']['name'] = 'البورصات العالمية عبر metals.dev';
		update_option( 'arkan_price_sources', $sources, false );
	}
	arkan_install_global_instruments();

	// Old activities with a one-to-one match in the app's list.
	$moves = array(
		'scrap_trader'                => 'scrap_trading',
		'aluminum_accessories_trader' => 'accessories_trading',
	);
	foreach ( $moves as $old => $new ) {
		$ids = get_posts( array( 'post_type' => 'trader_profile', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_am_business_type', 'meta_value' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_am_business_type', $new );
		}
	}
}

/** Intro paragraph of the About page (the theme adds vision, mission, values and products). */
function arkan_about_intro_content() {
	return '<!-- wp:paragraph --><p>أركان ميتال منصة متخصصة في تجارة الألومنيوم في مصر، تجمع التجار والموردين والمصانع والمشترين في مكان واحد، مع أسعار البورصة العالمية وأسعار السوق المحلي، وسوق لعروض البيع وطلبات الشراء.</p><!-- /wp:paragraph -->';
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
			$content = arkan_about_intro_content();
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
