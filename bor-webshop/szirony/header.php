<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<a class="ugras" href="#tartalom">Ugrás a tartalomhoz</a>
<?php wp_body_open(); ?>
<header class="fej"><div class="fej-sor">
	<div>
		<button class="menu-gomb" type="button" aria-expanded="false" aria-controls="fomenu"><span class="screen-reader-text">Menü</span><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 7h18M3 12h18M3 17h18"/></svg></button>
		<nav id="fomenu" aria-label="Főmenü"><?php wp_nav_menu( array( 'theme_location' => 'fo', 'container' => false, 'depth' => 1, 'fallback_cb' => 'wp_page_menu' ) ); ?></nav>
	</div>
	<a class="fej-jel" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php $l = get_theme_mod( 'custom_logo' ); echo $l ? wp_get_attachment_image( $l, 'medium', false, array( 'alt' => get_bloginfo( 'name' ) ) ) : esc_html( get_bloginfo( 'name' ) ); ?></a>
	<div class="fej-jobb"><?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c.6-4.4 3.8-7 8-7s7.4 2.6 8 7"/></svg><span class="felirat"><?php echo is_user_logged_in() ? 'Fiókom' : 'Belépés'; ?></span></a>
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16l-1 13H5L4 8Z"/><path d="M8.5 8V6a3.5 3.5 0 0 1 7 0v2"/></svg><span class="felirat">Kosár</span><?php echo szirony_kosar_db(); // phpcs:ignore ?></a>
	<?php endif; ?></div>
</div></header>
