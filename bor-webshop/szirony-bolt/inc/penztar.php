<?php
/** Magyar pénztár: mezősorrend, irányítószám, adószám, fizetési kötelezettség, utánvét díja, csomagautomata. */
defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_order_button_text', function () { return 'Megrendelés fizetési kötelezettséggel'; }, 99 );
add_filter( 'woocommerce_order_button_html', function ( $h ) { return $h; } );

add_filter( 'woocommerce_default_address_fields', function ( $m ) {
	$m['last_name']['priority']  = 10; $m['last_name']['class']  = array( 'form-row-first' );
	$m['first_name']['priority'] = 20; $m['first_name']['class'] = array( 'form-row-last' );
	if ( isset( $m['company'] ) ) { $m['company']['priority'] = 110; }
	$m['last_name']['label']  = 'Vezetéknév';
	$m['first_name']['label'] = 'Keresztnév';
	return $m;
} );
add_filter( 'woocommerce_get_country_locale', function ( $l ) {
	$l['HU'] = array_replace_recursive( isset( $l['HU'] ) ? $l['HU'] : array(), array(
		'postcode'  => array( 'label' => 'Irányítószám', 'priority' => 65, 'class' => array( 'form-row-first' ) ),
		'city'      => array( 'label' => 'Település', 'priority' => 66, 'class' => array( 'form-row-last' ) ),
		'address_1' => array( 'label' => 'Utca, házszám', 'placeholder' => 'pl. Kossuth Lajos utca 12.', 'priority' => 70 ),
		'address_2' => array( 'label' => 'Emelet, ajtó', 'placeholder' => 'Emelet, ajtó, kapucsengő (nem kötelező)', 'priority' => 75 ),
		'state'     => array( 'required' => false, 'hidden' => true ),
	) );
	return $l;
} );
add_filter( 'woocommerce_checkout_fields', function ( $m ) {
	$m['billing']['billing_company']['label'] = 'Cégnév (ha céges számlát kérsz)';
	$m['billing']['billing_adoszam'] = array( 'label' => 'Adószám (csak céges számlához)', 'placeholder' => '12345678-1-42', 'required' => false, 'class' => array( 'form-row-wide' ), 'priority' => 111 );
	$m['billing']['billing_email']['priority'] = 5;
	$m['billing']['billing_email']['description'] = 'Ide küldjük a visszaigazolást.';
	$m['order']['order_comments']['label'] = 'Megjegyzés a futárnak vagy a műhelynek';
	$m['order']['order_comments']['placeholder'] = '';
	return $m;
} );
/** Magyar adószám ellenőrző számjeggyel. */
function szirony_adoszam_jo( $a ) {
	if ( ! preg_match( '/^(\d{8})-?([1-5])-?(\d{2})$/', trim( $a ), $m ) ) { return false; }
	$s = 0;
	foreach ( array( 9, 7, 3, 1, 9, 7, 3 ) as $i => $w ) { $s += $w * (int) $m[1][ $i ]; }
	return ( 10 - $s % 10 ) % 10 === (int) $m[1][7];
}
add_action( 'woocommerce_after_checkout_validation', function ( $a, $e ) {
	foreach ( array( 'billing' => 'számlázási', 'shipping' => 'szállítási' ) as $t => $n ) {
		if ( 'shipping' === $t && empty( $a['ship_to_different_address'] ) ) { continue; }
		if ( isset( $a[ $t . '_country' ] ) && 'HU' === $a[ $t . '_country' ] && ! preg_match( '/^[1-9]\d{3}$/', trim( $a[ $t . '_postcode' ] ) ) ) { $e->add( 'sz_irsz', "A $n irányítószám négy számjegyből áll (pl. 1052)." ); }
	}
	$ado = isset( $a['billing_adoszam'] ) ? trim( $a['billing_adoszam'] ) : '';
	if ( '' !== $ado && ! szirony_adoszam_jo( $ado ) ) { $e->add( 'sz_ado', 'Az adószám hibás. Helyes formátum: 12345678-1-42.' ); }
	if ( ! empty( $a['billing_company'] ) && '' === $ado ) { $e->add( 'sz_ado', 'Céges számlához az adószámot is add meg.' ); }
	if ( ! empty( $a['billing_phone'] ) && ! preg_match( '/^(\+|00)?[\d\s\/()-]{8,20}$/', $a['billing_phone'] ) ) { $e->add( 'sz_tel', 'A telefonszám hibás. Példa: +36 30 123 4567.' ); }
	if ( szirony_automata_valasztva() && empty( $_POST['sz_automata'] ) ) { $e->add( 'sz_automata', 'Add meg, melyik csomagautomatába kéred a csomagot.' ); } // phpcs:ignore
}, 10, 2 );
add_action( 'woocommerce_checkout_create_order', function ( $o, $a ) {
	if ( ! empty( $a['billing_adoszam'] ) ) {
		$o->update_meta_data( '_billing_adoszam', sanitize_text_field( $a['billing_adoszam'] ) );
	}
	if ( szirony_automata_valasztva() && ! empty( $_POST['sz_automata'] ) ) { $o->update_meta_data( '_sz_automata', mb_substr( sanitize_text_field( wp_unslash( $_POST['sz_automata'] ) ), 0, 200 ) ); } // phpcs:ignore
}, 10, 2 );
function szirony_rendeles_adatok( $o ) {
	foreach ( array( '_billing_adoszam' => 'Adószám', '_sz_automata' => 'Csomagautomata' ) as $k => $c ) {
		if ( $o->get_meta( $k ) ) { echo '<p><strong>' . esc_html( $c ) . ':</strong> ' . esc_html( $o->get_meta( $k ) ) . '</p>'; }
	}
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'szirony_rendeles_adatok' );
add_action( 'woocommerce_order_details_after_customer_details', 'szirony_rendeles_adatok' );
add_action( 'woocommerce_email_customer_details', function ( $o, $admin, $plain ) { if ( ! $plain ) { szirony_rendeles_adatok( $o ); } }, 25, 3 );
add_filter( 'woocommerce_privacy_export_order_personal_data_props', function ( $p ) { $p['sz_adoszam'] = 'Adószám'; $p['sz_automata'] = 'Csomagautomata'; return $p; } );
add_filter( 'woocommerce_privacy_export_order_personal_data_prop', function ( $v, $k, $o ) { return 'sz_adoszam' === $k ? $o->get_meta( '_billing_adoszam' ) : ( 'sz_automata' === $k ? $o->get_meta( '_sz_automata' ) : $v ); }, 10, 3 );
add_action( 'woocommerce_privacy_before_remove_order_personal_data', function ( $o ) { foreach ( array( '_billing_adoszam', '_sz_automata', '_sz_hirlevel' ) as $k ) { $o->delete_meta_data( $k ); } } );

/* Csomagautomata: a telepítő által létrehozott „automata” szállítási mód mellett kérjük a helyszínt */
function szirony_automata_valasztva() {
	$v = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods' ) : array();
	$a = (string) get_option( 'szirony_automata_id' );
	return $a && in_array( $a, $v, true );
}
add_action( 'woocommerce_after_shipping_rate', function ( $r ) {
	if ( is_checkout() && $r->get_id() === get_option( 'szirony_automata_id' ) && szirony_automata_valasztva() ) {
		echo '<span class="sz-automata"><label for="sz_automata">Melyik automatába kéred?</label><input type="text" id="sz_automata" name="sz_automata" placeholder="Település, automata neve vagy címe"></span>';
	}
} );

/* Ha jár az ingyenes házhozszállítás, a fizetős futárt nem mutatjuk */
add_filter( 'woocommerce_package_rates', function ( $r ) {
	foreach ( $r as $x ) { if ( 'free_shipping' === $x->get_method_id() ) { unset( $r[ (string) get_option( 'szirony_futar_id' ) ] ); break; } }
	return $r;
} );

/* Utánvét kezelési díja */
add_action( 'woocommerce_cart_calculate_fees', function ( $k ) {
	$dij = (float) szirony_opt( 'utanvet_dij', 0 );
	if ( $dij > 0 && is_checkout() && WC()->session && 'cod' === WC()->session->get( 'chosen_payment_method' ) ) {
		$k->add_fee( 'Utánvét kezelési díja', wc_tax_enabled() ? $dij / 1.27 : $dij, wc_tax_enabled() );
	}
} );
add_action( 'wp_enqueue_scripts', function () {
	if ( is_checkout() ) { wp_add_inline_script( 'wc-checkout', 'jQuery(function($){$(document.body).on("change","input[name=payment_method]",function(){$(document.body).trigger("update_checkout")});var a="";$(document.body).on("input","#sz_automata",function(){a=this.value}).on("updated_checkout",function(){$("#sz_automata").val(a)})});' ); }
}, 20 );

/* Demó sáv */
add_action( 'wp_body_open', function () {
	if ( '1' === szirony_opt( 'demo' ) ) { echo '<p class="sz-demo-sav">Demó bolt: a rendelések próbák, valódi fizetés és szállítás nem történik.</p>'; }
} );
