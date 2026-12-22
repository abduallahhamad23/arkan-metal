<?php defined( 'ABSPATH' ) || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main">تخطي إلى المحتوى</a>
<?php if ( ! ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'header' ) ) ) : ?>
<?php get_template_part( 'template-parts/ticker' ); ?>
<header class="am-header">
	<div class="am-container am-header__inner">
		<a class="am-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="أركان ميتال – الرئيسية">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'alt' => '' ) ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-mark.png' ); ?>" alt="" width="52" height="40">
			<?php endif; ?>
			<span class="am-brand__text"><span class="am-brand__ar">أركان ميتال</span><span class="am-brand__en">ARKAN METAL</span></span>
		</a>
		<nav class="am-nav" id="am-nav" aria-label="القائمة الرئيسية">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'fallback_cb'    => 'arkan_theme_default_menu',
				'depth'          => 2,
			) );
			?>
			<div class="am-nav__extras">
				<a class="am-btn am-btn--primary am-btn--block" href="<?php echo esc_url( arkan_page_url( 'add' ) ); ?>">+ أضف عرضك</a>
				<?php if ( is_user_logged_in() ) : ?>
					<a class="am-btn am-btn--outline-light am-btn--block" href="<?php echo esc_url( arkan_dashboard_url() ); ?>">حسابي</a>
				<?php else : ?>
					<a class="am-btn am-btn--outline-light am-btn--block" href="<?php echo esc_url( arkan_page_url( 'login' ) ); ?>">تسجيل الدخول</a>
					<a class="am-nav__register" href="<?php echo esc_url( arkan_page_url( 'register' ) ); ?>">ليس لديك حساب؟ سجّل مجاناً</a>
				<?php endif; ?>
			</div>
		</nav>
		<div class="am-header__actions">
			<?php if ( is_user_logged_in() ) : ?>
				<a class="am-header__account" href="<?php echo esc_url( arkan_dashboard_url() ); ?>"><?php echo arkan_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>حسابي</span><?php $n = arkan_unread_notifications( get_current_user_id() ); echo $n ? ' <span class="am-badge">' . (int) $n . '</span>' : ''; ?></a>
			<?php else : ?>
				<a class="am-header__account" href="<?php echo esc_url( arkan_page_url( 'login' ) ); ?>"><?php echo arkan_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>دخول</span></a>
			<?php endif; ?>
			<a class="am-btn am-btn--primary am-btn--sm am-btn--hide-sm" href="<?php echo esc_url( arkan_page_url( 'add' ) ); ?>">+ أضف عرضك</a>
			<button class="am-menu-toggle" type="button" aria-controls="am-nav" aria-expanded="false" aria-label="فتح القائمة">
				<span class="am-menu-toggle__open"><?php echo arkan_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<svg class="am-menu-toggle__close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
		</div>
	</div>
</header>
<?php endif; ?>
<main id="main" tabindex="-1">
