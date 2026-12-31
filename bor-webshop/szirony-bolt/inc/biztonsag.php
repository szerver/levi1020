<?php
/** Kibervédelem: fejlécek, belépésvédelem, felderítés elleni védelem, napló. */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) { define( 'DISALLOW_FILE_EDIT', true ); }

/* --- Biztonsági fejlécek --- */
function szirony_fejlecek() {
	if ( headers_sent() ) { return; }
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), browsing-topics=()' );
	header( "Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'" . ( is_ssl() ? '; upgrade-insecure-requests' : '' ) );
	if ( is_ssl() ) { header( 'Strict-Transport-Security: max-age=31536000' ); }
	header_remove( 'X-Powered-By' );
}
add_action( 'send_headers', 'szirony_fejlecek' );
add_action( 'login_init', 'szirony_fejlecek' );
add_action( 'admin_init', 'szirony_fejlecek' );

/* --- Támadási felület csökkentése --- */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'wp_headers', function ( $h ) { unset( $h['X-Pingback'] ); return $h; } );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'wp_is_application_passwords_available_for_user', function ( $ok, $u ) { return $ok && user_can( $u, 'manage_options' ); }, 10, 2 );
// Felhasználónevek kiszivárgása ellen
add_filter( 'rest_endpoints', function ( $e ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $e ) as $ut ) { if ( 0 === strpos( $ut, '/wp/v2/users' ) ) { unset( $e[ $ut ] ); } }
	}
	return $e;
} );
add_action( 'parse_request', function ( $wp ) {
	if ( ! is_admin() && ( ! empty( $wp->query_vars['author'] ) || ! empty( $wp->query_vars['author_name'] ) ) && ! current_user_can( 'list_users' ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );
add_filter( 'wp_sitemaps_add_provider', function ( $p, $n ) { return 'users' === $n ? false : $p; }, 10, 2 );
add_filter( 'oembed_response_data', function ( $d ) { unset( $d['author_name'], $d['author_url'] ); return $d; } );

/* --- Automatikus frissítések --- */
foreach ( array( 'auto_update_plugin', 'auto_update_theme' ) as $szuro ) {
	add_filter( $szuro, function ( $v ) { return '1' === szirony_opt( 'autofrissites', '1' ) ? true : $v; } );
}

/* --- Napló (30 napos megőrzés) --- */
function szirony_naplo( $esemeny, $reszlet = '' ) {
	$n = array_filter( (array) get_option( 'szirony_naplo', array() ), function ( $s ) { return $s[0] > time() - 30 * DAY_IN_SECONDS; } );
	array_unshift( $n, array( time(), $esemeny, substr( $reszlet, 0, 80 ), szirony_ip() ) );
	update_option( 'szirony_naplo', array_slice( $n, 0, 200 ), false );
}
function szirony_naplo_tabla() {
	$n = (array) get_option( 'szirony_naplo', array() );
	echo '<h2>Biztonsági napló (utolsó 30 nap)</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>Időpont</th><th>Esemény</th><th>Részlet</th><th>IP-cím</th></tr></thead><tbody>';
	foreach ( array_slice( $n, 0, 30 ) as $s ) {
		if ( $s ) { printf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( wp_date( 'Y.m.d. H:i', $s[0] ) ), esc_html( $s[1] ), esc_html( $s[2] ), esc_html( $s[3] ) ); }
	}
	echo $n ? '' : '<tr><td colspan="4">Nincs esemény.</td></tr>';
	echo '</tbody></table>';
}
add_action( 'szirony_napi', function () {
	update_option( 'szirony_naplo', array_values( array_filter( (array) get_option( 'szirony_naplo', array() ), function ( $s ) { return $s[0] > time() - 30 * DAY_IN_SECONDS; } ) ), false );
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'szirony_napi' ) ) { wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'szirony_napi' ); }
} );

/* --- Jelszópróbálgatás elleni védelem: 5 hiba / 15 perc IP-nként, 20 hiba / óra fiókonként --- */
function szirony_zar_kulcs( $tipus, $ertek ) { return 'sz_zar_' . md5( $tipus . '|' . strtolower( $ertek ) ); }
add_filter( 'authenticate', function ( $user, $nev ) {
	if ( '' === (string) $nev ) { return $user; }
	$ip = (int) get_transient( szirony_zar_kulcs( 'ip', szirony_ip() ) );
	$fi = (int) get_transient( szirony_zar_kulcs( 'fiok', $nev ) );
	if ( $ip >= 5 || $fi >= 20 ) {
		return new WP_Error( 'sz_zar', 'Túl sok sikertelen próbálkozás. Kérjük, próbáld újra negyedóra múlva.' );
	}
	return $user;
}, 99, 2 );
add_action( 'wp_login_failed', function ( $nev, $hiba = null ) {
	if ( $hiba instanceof WP_Error && in_array( 'sz_zar', $hiba->get_error_codes(), true ) ) { return; }
	foreach ( array( array( 'ip', szirony_ip(), 15 * MINUTE_IN_SECONDS, 5 ), array( 'fiok', $nev, HOUR_IN_SECONDS, 20 ) ) as $z ) {
		$k = szirony_zar_kulcs( $z[0], $z[1] );
		$n = (int) get_transient( $k ) + 1;
		set_transient( $k, $n, $z[2] );
		if ( $n === $z[3] ) { szirony_naplo( 'Belépés zárolva', 'ip' === $z[0] ? 'IP-cím' : 'fiók' ); }
	}
	szirony_naplo( 'Sikertelen belépés' );
}, 10, 2 );
add_action( 'wp_login', function ( $nev, $user ) {
	delete_transient( szirony_zar_kulcs( 'ip', szirony_ip() ) );
	if ( user_can( $user, 'manage_options' ) ) { szirony_naplo( 'Adminisztrátori belépés', $nev ); }
}, 10, 2 );
// A hibaüzenet ne árulja el, hogy létezik-e a fiók
add_filter( 'wp_login_errors', function ( $e ) {
	if ( array_intersect( $e->get_error_codes(), array( 'invalid_username', 'incorrect_password', 'invalid_email' ) ) ) {
		return new WP_Error( 'sz_hiba', 'Hibás belépési adatok.' );
	}
	return $e;
} );
add_filter( 'login_errors', function ( $sz ) { return $sz; } );
add_filter( 'authenticate', function ( $user ) {
	if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'incorrect_password', 'invalid_email' ) ) && ! did_action( 'login_init' ) ) {
		return new WP_Error( 'sz_hiba', 'Hibás e-mail-cím vagy jelszó.' );
	}
	return $user;
}, 100 );

/* --- Regisztráció, jelszó, pénztár védelme --- */
function szirony_jelszo_hiba( $j ) {
	return strlen( $j ) < 10 || ! preg_match( '/\p{L}/u', $j ) || ! preg_match( '/[\d\W_]/u', $j ) ? 'A jelszó legyen legalább 10 karakter, és tartalmazzon betűt és számot vagy írásjelet.' : '';
}
add_action( 'woocommerce_register_form', 'szirony_csapda' );
add_action( 'woocommerce_after_order_notes', 'szirony_csapda' );
function szirony_csapda() {
	echo '<p class="sz-csapda" aria-hidden="true"><label>Ezt hagyd üresen <input type="text" name="sz_honlap" value="" tabindex="-1" autocomplete="off"></label></p>';
}
add_filter( 'woocommerce_registration_errors', function ( $e ) {
	// phpcs:disable WordPress.Security.NonceVerification -- a WooCommerce már ellenőrizte
	if ( ! empty( $_POST['sz_honlap'] ) ) { $e->add( 'sz_bot', 'A regisztráció nem sikerült.' ); }
	if ( ! isset( $_POST['woocommerce_checkout_place_order'] ) && ! szirony_korlat( 'reg', 5, HOUR_IN_SECONDS ) ) { $e->add( 'sz_sok', 'Túl sok regisztrációs kísérlet. Próbáld újra később.' ); }
	$j = isset( $_POST['account_password'] ) ? wp_unslash( $_POST['account_password'] ) : ( isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : null ); // phpcs:ignore
	if ( null !== $j && '' !== $j && szirony_jelszo_hiba( $j ) ) { $e->add( 'sz_jelszo', szirony_jelszo_hiba( $j ) ); }
	return $e;
} );
add_action( 'woocommerce_save_account_details_errors', function ( $e ) {
	$j = isset( $_POST['password_1'] ) ? wp_unslash( $_POST['password_1'] ) : ''; // phpcs:ignore
	if ( '' !== $j && szirony_jelszo_hiba( $j ) ) { $e->add( 'sz_jelszo', szirony_jelszo_hiba( $j ) ); }
} );
add_action( 'validate_password_reset', function ( $e ) {
	$j = isset( $_POST['password_1'] ) ? wp_unslash( $_POST['password_1'] ) : ( isset( $_POST['pass1'] ) ? wp_unslash( $_POST['pass1'] ) : '' ); // phpcs:ignore
	if ( '' !== $j && szirony_jelszo_hiba( $j ) ) { $e->add( 'sz_jelszo', szirony_jelszo_hiba( $j ) ); }
} );
add_action( 'lostpassword_post', function ( $e ) {
	if ( $e instanceof WP_Error && ! szirony_korlat( 'jelszo', 5, HOUR_IN_SECONDS ) ) { $e->add( 'sz_sok', 'Túl sok kérés. Próbáld újra később.' ); }
} );
// Kártyatesztelő robotok ellen: 12 rendelési kísérlet / 10 perc
add_action( 'woocommerce_after_checkout_validation', function ( $adat, $e ) {
	if ( ! empty( $_POST['sz_honlap'] ) ) { $e->add( 'sz_bot', 'A rendelés nem küldhető el.' ); } // phpcs:ignore
	if ( ! szirony_korlat( 'rendeles', 12, 10 * MINUTE_IN_SECONDS ) ) { $e->add( 'sz_sok', 'Túl sok próbálkozás. Kérjük, várj néhány percet.' ); }
}, 10, 2 );
