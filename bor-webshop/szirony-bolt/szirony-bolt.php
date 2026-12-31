<?php
/**
 * Plugin Name: Szirony Bolt
 * Description: Magyar webáruház-csomag WooCommerce-hez: GDPR és sütikezelés, online elállás, ÁSZF- és adatkezelési minták, magyar pénztár, utánvét, demó bankkártyás fizetés, 3D termék­nézet, monogram, biztonsági védelem és egygombos beállítás.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: szirony-bolt
 */
defined( 'ABSPATH' ) || exit;

define( 'SZIRONY_VER', '1.0.0' );
define( 'SZIRONY_DIR', plugin_dir_path( __FILE__ ) );
define( 'SZIRONY_URL', plugin_dir_url( __FILE__ ) );

/** Beállítás lekérése. */
function szirony_opt( $kulcs, $alap = '' ) {
	$o = get_option( 'szirony_beallitasok', array() );
	return isset( $o[ $kulcs ] ) && '' !== $o[ $kulcs ] ? $o[ $kulcs ] : $alap;
}
/** Kliens IP – szándékosan csak REMOTE_ADDR, mert a továbbított fejlécek hamisíthatók. */
function szirony_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}
/**
 * Egyszerű kérésszámláló. Igaz, ha a művelet még engedélyezett.
 */
function szirony_korlat( $muvelet, $max, $mp, $azonosito = null ) {
	$k = 'sz_k_' . md5( $muvelet . '|' . ( null === $azonosito ? szirony_ip() : $azonosito ) );
	$t = get_transient( $k );
	if ( ! is_array( $t ) || $t['v'] < time() ) {
		$t = array( 'n' => 0, 'v' => time() + $mp );
	}
	$t['n']++;
	set_transient( $k, $t, max( 1, $t['v'] - time() ) );
	return $t['n'] <= $max;
}

foreach ( array( 'beallitasok', 'biztonsag', 'gdpr', 'elallas', 'kapcsolat' ) as $f ) {
	require_once SZIRONY_DIR . "inc/$f.php";
}
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><strong>Szirony Bolt:</strong> előbb telepítsd és kapcsold be a WooCommerce bővítményt (Bővítmények → Új hozzáadása → „WooCommerce”).</p></div>';
		} );
		return;
	}
	foreach ( array( 'penztar', 'termek', 'fizetes-demo', 'telepito' ) as $f ) {
		require_once SZIRONY_DIR . "inc/$f.php";
	}
} );
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );
register_activation_hook( __FILE__, function () {
	if ( ! get_option( 'szirony_beallitasok' ) ) {
		add_option( 'szirony_beallitasok', array( 'demo' => '1', 'autofrissites' => '1', 'utanvet_dij' => '590', 'monogram_dij' => '2500' ) );
	}
} );
