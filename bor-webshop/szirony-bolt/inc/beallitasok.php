<?php
/** Beállítóoldal és élesítési ellenőrző lista. */
defined( 'ABSPATH' ) || exit;

function szirony_mezok() {
	return array(
		'Cégadatok (ezek kerülnek az ÁSZF-be, az impresszumba és az adatkezelési tájékoztatóba)' => array(
			'ceg_nev'     => array( 'Cégnév / egyéni vállalkozó neve' ),
			'ceg_cim'     => array( 'Székhely' ),
			'ceg_nyilv'   => array( 'Cégjegyzékszám / EV nyilvántartási szám' ),
			'ceg_ado'     => array( 'Adószám' ),
			'ceg_bank'    => array( 'Bankszámlaszám' ),
			'ceg_email'   => array( 'Ügyfélszolgálati e-mail', 'email' ),
			'ceg_tel'     => array( 'Telefonszám' ),
			'ceg_kepv'    => array( 'Képviselő neve' ),
			'ceg_vissza'  => array( 'Visszaküldési cím (ha eltér a székhelytől)' ),
			'tarhely'     => array( 'Tárhelyszolgáltató neve, címe, e-mail címe' ),
			'bekelteto'   => array( 'Illetékes békéltető testület neve, címe, e-mail címe' ),
		),
		'Díjak' => array(
			'utanvet_dij'  => array( 'Utánvét kezelési díja (bruttó Ft)', 'number' ),
			'monogram_dij' => array( 'Monogram felára (bruttó Ft)', 'number' ),
		),
		'Mérés és hirdetés (csak a látogató hozzájárulása után töltődnek be)' => array(
			'ga4'   => array( 'Google Analytics 4 azonosító (G-…)' ),
			'pixel' => array( 'Meta (Facebook) Pixel azonosító' ),
		),
		'Kötelező uniós szavatossági tájékoztató' => array(
			'harmonizalt' => array( 'A hivatalos kép webcíme a Médiatárból', 'url', 'Az Európai Bizottság „harmonizált tájékoztató” képét töltsd fel változtatás nélkül a Médiatárba, és másold ide a címét. Megjelenik a láblécben és a termékoldalakon.' ),
		),
		'Működés' => array(
			'demo'          => array( 'Demó mód: próba bankkártyás fizetés és „demó” sáv (élesítéskor kapcsold ki!)', 'checkbox' ),
			'autofrissites' => array( 'Bővítmények és sablonok automatikus biztonsági frissítése', 'checkbox' ),
		),
	);
}
add_action( 'admin_menu', function () {
	add_menu_page( 'Szirony Bolt', 'Szirony Bolt', 'manage_options', 'szirony-bolt', 'szirony_admin_oldal', 'dashicons-store', 3 );
} );
add_action( 'admin_init', function () {
	register_setting( 'szirony', 'szirony_beallitasok', array( 'sanitize_callback' => 'szirony_tisztit' ) );
} );
function szirony_tisztit( $be ) {
	$ki = get_option( 'szirony_beallitasok', array() );
	$be = is_array( $be ) ? $be : array();
	foreach ( szirony_mezok() as $csoport ) {
		foreach ( $csoport as $k => $m ) {
			$v = isset( $be[ $k ] ) ? $be[ $k ] : '';
			switch ( isset( $m[1] ) ? $m[1] : '' ) {
				case 'email': $v = sanitize_email( $v ); break;
				case 'url': $v = esc_url_raw( $v ); break;
				case 'number': $v = (string) absint( $v ); break;
				case 'checkbox': $v = $v ? '1' : '0'; break;
				default: $v = sanitize_text_field( $v );
			}
			if ( 'ga4' === $k && ! preg_match( '/^G-[A-Z0-9]{4,20}$/', $v ) ) { $v = ''; }
			if ( 'pixel' === $k && ! preg_match( '/^\d{5,20}$/', $v ) ) { $v = ''; }
			$ki[ $k ] = $v;
		}
	}
	return $ki;
}
/** Élesítés előtti ellenőrző lista: [kész?, szöveg, link]. */
function szirony_lista() {
	$o  = array();
	$hi = array_filter( array( 'ceg_nev', 'ceg_cim', 'ceg_nyilv', 'ceg_ado', 'ceg_email', 'ceg_tel', 'tarhely', 'bekelteto' ), function ( $k ) { return '' === szirony_opt( $k ); } );
	$o[] = array( ! $hi, 'Cégadatok kitöltve (lentebb ezen az oldalon)', '' );
	$o[] = array( (bool) get_option( 'szirony_telepitve' ), 'Alapbeállítás lefuttatva', '' );
	$o[] = array( is_ssl() || 0 === strpos( home_url(), 'https:' ), 'Biztonságos kapcsolat (https / SSL-tanúsítvány) – a tárhelyszolgáltatónál kapcsolható be', '' );
	$o[] = array( class_exists( 'Two_Factor_Core' ), 'Kétlépcsős belépés az adminisztrátoroknak („Two-Factor” bővítmény)', admin_url( 'plugin-install.php?s=two-factor&tab=search' ) );
	$o[] = array( '1' !== szirony_opt( 'demo' ), 'Demó mód kikapcsolva', '' );
	$elo = 0;
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->payment_gateways() as $g ) {
			if ( 'yes' === $g->enabled && ! in_array( $g->id, array( 'bacs', 'cod', 'cheque', 'sz_demo_kartya' ), true ) ) { $elo++; }
		}
	}
	$o[] = array( $elo > 0, 'Valódi bankkártyás fizetés bekötve (Barion, SimplePay vagy Stripe – szerződés kell hozzá)', admin_url( 'plugin-install.php?s=barion+simplepay+woocommerce&tab=search' ) );
	$o[] = array( class_exists( 'WC_Szamlazz' ) || class_exists( 'WC_Billingo_Plus' ) || defined( 'BILLINGO_PLUGIN_VERSION' ), 'Számlázó bekötve (Billingo vagy Számlázz.hu) – ha más nevű bővítményt használsz, ezt kézzel ellenőrizd', admin_url( 'plugin-install.php?s=billingo+szamlazz.hu&tab=search' ) );
	$o[] = array( '' !== szirony_opt( 'harmonizalt' ), 'Hivatalos uniós szavatossági tájékoztató képe feltöltve', '' );
	$o[] = array( false, 'Az ÁSZF-et és az adatkezelési tájékoztatót ügyvéd átnézte (ezt a program nem tudja ellenőrizni)', admin_url( 'edit.php?post_type=page' ) );
	return $o;
}
function szirony_admin_oldal() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	echo '<div class="wrap"><h1>Szirony Bolt</h1>';
	settings_errors();
	if ( function_exists( 'szirony_telepites' ) ) {
		$kesz = get_option( 'szirony_telepitve' );
		echo '<div class="card" style="max-width:none"><h2>1. Alapbeállítás egy kattintással</h2><p>Létrehozza az oldalakat, kategóriákat, szállítási és fizetési módokat, igény szerint a mintatermékeket. A már meglévő tartalmaidat nem írja felül.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="szirony_telepites">';
		wp_nonce_field( 'szirony_telepites' );
		echo '<p><label><input type="checkbox" name="mintak" value="1" ' . checked( ! $kesz, true, false ) . '> Mintatermékek is (8 termék képekkel és 3D nézettel)</label></p>';
		submit_button( $kesz ? 'Beállítás újrafuttatása' : 'Webáruház beállítása', 'primary', 'submit', false );
		echo '</form></div>';
	}
	echo '<div class="card" style="max-width:none"><h2>2. Élesítési lista</h2><ul>';
	foreach ( szirony_lista() as $s ) {
		printf( '<li style="font-size:14px"><span class="dashicons dashicons-%s" style="color:%s"></span> %s %s</li>', $s[0] ? 'yes-alt' : 'marker', $s[0] ? '#1e7b34' : '#b45309', esc_html( $s[1] ), $s[2] && ! $s[0] ? '<a href="' . esc_url( $s[2] ) . '">Megnyitás</a>' : '' );
	}
	echo '</ul></div><form method="post" action="options.php" style="margin-top:24px"><h2>3. Beállítások</h2>';
	settings_fields( 'szirony' );
	foreach ( szirony_mezok() as $cim => $mezok ) {
		echo '<h3>' . esc_html( $cim ) . '</h3><table class="form-table">';
		foreach ( $mezok as $k => $m ) {
			$t = isset( $m[1] ) ? $m[1] : 'text';
			$n = 'szirony_beallitasok[' . $k . ']';
			echo '<tr><th><label for="' . esc_attr( $k ) . '">' . esc_html( $m[0] ) . '</label></th><td>';
			if ( 'checkbox' === $t ) {
				echo '<input type="checkbox" id="' . esc_attr( $k ) . '" name="' . esc_attr( $n ) . '" value="1" ' . checked( szirony_opt( $k ), '1', false ) . '>';
			} else {
				echo '<input class="regular-text" type="' . esc_attr( $t ) . '" id="' . esc_attr( $k ) . '" name="' . esc_attr( $n ) . '" value="' . esc_attr( szirony_opt( $k ) ) . '">';
			}
			echo isset( $m[2] ) ? '<p class="description">' . esc_html( $m[2] ) . '</p>' : '';
			echo '</td></tr>';
		}
		echo '</table>';
	}
	submit_button( 'Mentés' );
	echo '</form>';
	szirony_naplo_tabla();
	echo '</div>';
}
/** [ceg mezo="nev"] – cégadat beillesztése bármely oldalba. */
add_shortcode( 'ceg', function ( $a ) {
	$a = shortcode_atts( array( 'mezo' => 'nev' ), $a );
	$k = in_array( $a['mezo'], array( 'tarhely', 'bekelteto' ), true ) ? $a['mezo'] : 'ceg_' . sanitize_key( $a['mezo'] );
	$v = szirony_opt( $k );
	if ( 'ceg_vissza' === $k && '' === $v ) { $v = szirony_opt( 'ceg_cim' ); }
	if ( '' === $v ) { return '<mark class="sz-hianyzik">[kitöltendő: Szirony Bolt → Beállítások]</mark>'; }
	return is_email( $v ) ? '<a href="mailto:' . esc_attr( antispambot( $v ) ) . '">' . esc_html( antispambot( $v ) ) . '</a>' : esc_html( $v );
} );
