<?php
/** Termékek: 30 napos legalacsonyabb ár, gyártói adatok (GPSR), 3D nézet, monogram. */
defined( 'ABSPATH' ) || exit;

/* --- Admin mezők --- */
add_action( 'woocommerce_product_options_general_product_data', function () {
	echo '<div class="options_group">';
	woocommerce_wp_text_input( array( 'id' => '_sz_3d', 'label' => '3D modell (.glb) webcíme', 'description' => 'A Médiatárba feltöltött .glb fájl címe. Üresen hagyva nincs 3D nézet.', 'desc_tip' => true ) );
	woocommerce_wp_checkbox( array( 'id' => '_sz_monogram', 'label' => 'Monogram kérhető' ) );
	woocommerce_wp_text_input( array( 'id' => '_sz_gyarto', 'label' => 'Gyártó neve, címe, e-mail címe', 'description' => 'Az uniós termékbiztonsági rendelet (GPSR) szerint kötelező. Üresen hagyva a saját cégadataid jelennek meg.', 'desc_tip' => true ) );
	woocommerce_wp_textarea_input( array( 'id' => '_sz_biztonsag', 'label' => 'Biztonsági figyelmeztetés, ápolás' ) );
	echo '</div>';
} );
add_action( 'woocommerce_admin_process_product_object', function ( $t ) {
	// phpcs:disable WordPress.Security.NonceVerification -- a WooCommerce ellenőrizte
	$t->update_meta_data( '_sz_3d', isset( $_POST['_sz_3d'] ) ? esc_url_raw( wp_unslash( $_POST['_sz_3d'] ) ) : '' );
	$t->update_meta_data( '_sz_monogram', empty( $_POST['_sz_monogram'] ) ? 'no' : 'yes' );
	$t->update_meta_data( '_sz_gyarto', isset( $_POST['_sz_gyarto'] ) ? sanitize_text_field( wp_unslash( $_POST['_sz_gyarto'] ) ) : '' );
	$t->update_meta_data( '_sz_biztonsag', isset( $_POST['_sz_biztonsag'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_sz_biztonsag'] ) ) : '' );
	// phpcs:enable
} );
/* .glb feltöltés engedélyezése csak adminisztrátornak / boltkezelőnek */
add_filter( 'upload_mimes', function ( $m ) { if ( current_user_can( 'manage_woocommerce' ) ) { $m['glb'] = 'model/gltf-binary'; } return $m; } );
add_filter( 'wp_check_filetype_and_ext', function ( $d, $fajl, $nev ) {
	if ( preg_match( '/\.glb$/i', $nev ) && current_user_can( 'manage_woocommerce' ) && 'glTF' === file_get_contents( $fajl, false, null, 0, 4 ) ) { // phpcs:ignore
		return array( 'ext' => 'glb', 'type' => 'model/gltf-binary', 'proper_filename' => false );
	}
	return $d;
}, 10, 3 );

/* --- 3D nézet --- */
add_action( 'woocommerce_product_thumbnails', function () {
	global $product;
	$u = $product ? $product->get_meta( '_sz_3d' ) : '';
	if ( ! $u ) { return; }
	wp_enqueue_script( 'szirony-3d', SZIRONY_URL . 'assets/nezet3d.js', array(), SZIRONY_VER, true );
	printf( '<div class="sz-3d"><button type="button" class="sz-gomb" data-3d="%s" data-lib="%s" data-cim="%s">Körbeforgatom 3D-ben</button></div>', esc_url( $u ), esc_url( SZIRONY_URL . 'assets/model-viewer.min.js' ), esc_attr( $product->get_name() . ' 3D modellje' ) );
}, 50 );

/* --- Legalacsonyabb ár az elmúlt 30 napban (akciónál kötelező) --- */
function szirony_ar_naploz( $t ) {
	$n = $t->get_meta( '_sz_arak' );
	$n = is_array( $n ) ? $n : array();
	$ar = $t->get_price();
	if ( '' === $ar ) { return; }
	$u = end( $n );
	if ( ! $u || (float) $u[1] !== (float) $ar ) {
		$n[] = array( time(), (float) $ar );
		$t->update_meta_data( '_sz_arak', array_slice( $n, -60 ) );
	}
}
add_action( 'woocommerce_before_product_object_save', 'szirony_ar_naploz' );
add_action( 'woocommerce_before_product_variation_object_save', 'szirony_ar_naploz' );
/** Az akció kezdete előtti 30 nap legalacsonyabb ára. */
function szirony_30_nap( $t ) {
	$n = $t->get_meta( '_sz_arak' );
	if ( ! $t->is_on_sale() || ! is_array( $n ) ) { return 0; }
	$akt = (float) $t->get_price();
	$kezd = time();
	for ( $i = count( $n ) - 1; $i >= 0 && (float) $n[ $i ][1] === $akt; $i-- ) { $kezd = $n[ $i ][0]; }
	$min = 0;
	foreach ( $n as $i => $s ) {
		$veg = isset( $n[ $i + 1 ] ) ? $n[ $i + 1 ][0] : time();
		if ( $s[0] < $kezd && $veg >= $kezd - 30 * DAY_IN_SECONDS ) { $min = $min ? min( $min, $s[1] ) : $s[1]; }
	}
	return $min ? $min : (float) $t->get_regular_price();
}
add_filter( 'woocommerce_get_price_html', function ( $h, $t ) {
	if ( is_admin() || ! $t->is_on_sale() || $t->is_type( 'variable' ) ) { return $h; }
	$m = szirony_30_nap( $t );
	return $m ? $h . '<small class="sz-30nap">Az akció előtti 30 nap legalacsonyabb ára: ' . wc_price( wc_get_price_to_display( $t, array( 'price' => $m ) ) ) . '</small>' : $h;
}, 20, 2 );

/* --- Monogram (egyedi termék: nincs elállási jog) --- */
add_action( 'woocommerce_before_add_to_cart_button', function () {
	global $product;
	if ( 'yes' !== $product->get_meta( '_sz_monogram' ) ) { return; }
	echo '<div class="sz-monogram"><label for="sz_monogram">Monogram, legfeljebb 3 betű (+' . wp_kses_post( wc_price( (float) szirony_opt( 'monogram_dij', 0 ) ) ) . ', nem kötelező)</label><input id="sz_monogram" name="sz_monogram" maxlength="3" autocomplete="off"><small>A monogrammal ellátott termék egyedi, ezért arra nem vonatkozik a 14 napos elállási jog.</small></div>';
} );
function szirony_monogram_be() {
	$m = isset( $_POST['sz_monogram'] ) ? mb_strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['sz_monogram'] ) ) ) ) : ''; // phpcs:ignore
	return $m;
}
add_filter( 'woocommerce_add_to_cart_validation', function ( $ok ) {
	$m = szirony_monogram_be();
	if ( '' !== $m && ! preg_match( '/^\p{L}{1,3}$/u', $m ) ) { wc_add_notice( 'A monogram 1–3 betűből állhat.', 'error' ); return false; }
	return $ok;
} );
add_filter( 'woocommerce_add_cart_item_data', function ( $a, $id ) {
	$t = wc_get_product( $id ); $m = szirony_monogram_be();
	if ( '' !== $m && $t && 'yes' === $t->get_meta( '_sz_monogram' ) ) { $a['sz_monogram'] = $m; }
	return $a;
}, 10, 2 );
add_action( 'woocommerce_before_calculate_totals', function ( $kosar ) {
	foreach ( $kosar->get_cart() as $s ) {
		if ( ! empty( $s['sz_monogram'] ) ) {
			$friss = wc_get_product( $s['variation_id'] ? $s['variation_id'] : $s['product_id'] );
			if ( $friss ) { $s['data']->set_price( (float) $friss->get_price() + (float) szirony_opt( 'monogram_dij', 0 ) ); }
		}
	}
} );
add_filter( 'woocommerce_get_item_data', function ( $d, $s ) { if ( ! empty( $s['sz_monogram'] ) ) { $d[] = array( 'key' => 'Monogram', 'value' => $s['sz_monogram'] . ' (egyedi, nem visszaküldhető)' ); } return $d; }, 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $i, $k, $s ) { if ( ! empty( $s['sz_monogram'] ) ) { $i->add_meta_data( 'Monogram', $s['sz_monogram'] ); } }, 10, 3 );

/* --- Kötelező tájékoztatások fül --- */
add_filter( 'woocommerce_product_tabs', function ( $f ) {
	$f['sz_info'] = array( 'title' => 'Szállítás, elállás, gyártó', 'priority' => 25, 'callback' => function () {
		global $product;
		$gy = $product->get_meta( '_sz_gyarto' );
		echo '<h2>Szállítás, elállás, gyártó</h2><h3>Elállás</h3><p>Az átvételtől számított 14 napon belül indokolás nélkül elállhatsz a vásárlástól: <a href="' . esc_url( szirony_elallas_url() ) . '">Elállás a szerződéstől</a>. A monogrammal ellátott, egyedi termékre ez nem vonatkozik.</p>';
		echo '<h3>Szavatosság</h3><p>Hibás teljesítés esetén az átvételtől számított két évig kellékszavatossági igényt érvényesíthetsz: kérhetsz javítást vagy cserét, bizonyos esetekben árleszállítást, vagy elállhatsz a szerződéstől. Részletek az ÁSZF-ben.</p>';
		szirony_harmonizalt();
		echo '<h3>Gyártó</h3><p>' . ( $gy ? esc_html( $gy ) : do_shortcode( '[ceg mezo="nev"], [ceg mezo="cim"], [ceg mezo="email"]' ) ) . '</p>'; // phpcs:ignore
		if ( $product->get_sku() ) { echo '<p>Termékazonosító: ' . esc_html( $product->get_sku() ) . '</p>'; }
		$b = $product->get_meta( '_sz_biztonsag' );
		echo $b ? '<h3>Biztonság, ápolás</h3><p>' . nl2br( esc_html( $b ) ) . '</p>' : '';
	} );
	return $f;
} );
function szirony_harmonizalt() {
	$u = szirony_opt( 'harmonizalt' );
	if ( $u ) { echo '<p><a href="' . esc_url( $u ) . '"><img class="sz-harmonizalt" src="' . esc_url( $u ) . '" alt="Harmonizált uniós tájékoztató a kellékszavatosságról" loading="lazy"></a></p>'; }
}
/* A visszaigazoló e-mailbe is bekerül a szavatossági tájékoztató */
add_action( 'woocommerce_email_after_order_table', function ( $o, $admin, $plain ) { if ( ! $admin && ! $plain ) { szirony_harmonizalt(); } }, 30, 3 );
