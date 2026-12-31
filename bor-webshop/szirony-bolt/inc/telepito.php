<?php
/** Egygombos beállítás. Többször is futtatható; a szerkesztett tartalmakat nem írja felül. */
defined( 'ABSPATH' ) || exit;

function szirony_szinek() { return array( 'konyak' => 'Konyak', 'bordo' => 'Bordó', 'fekete' => 'Fekete', 'oliva' => 'Olíva', 'homok' => 'Homok' ); }
add_action( 'admin_post_szirony_telepites', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Nincs jogosultságod.', 403 ); }
	check_admin_referer( 'szirony_telepites' );
	szirony_telepites( ! empty( $_POST['mintak'] ) );
	add_settings_error( 'szirony', 'kesz', 'A webáruház beállítása kész.', 'success' );
	set_transient( 'settings_errors', get_settings_errors(), 30 );
	wp_safe_redirect( admin_url( 'admin.php?page=szirony-bolt&settings-updated=1' ) );
	exit;
} );
function szirony_oldal( $slug, $cim, $tartalom ) {
	$p = get_page_by_path( $slug );
	return $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $cim, 'post_content' => $tartalom, 'comment_status' => 'closed' ) );
}
function szirony_telepites( $mintak = true ) {
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 300 ); } // phpcs:ignore
	$elso = ! get_option( 'szirony_telepitve' );

	/* 1. WooCommerce alapok – csak első alkalommal */
	if ( $elso ) {
		foreach ( array(
			'woocommerce_default_country' => 'HU', 'woocommerce_currency' => 'HUF', 'woocommerce_currency_pos' => 'right_space', 'woocommerce_price_thousand_sep' => ' ', 'woocommerce_price_decimal_sep' => ',', 'woocommerce_price_num_decimals' => '0',
			'woocommerce_allowed_countries' => 'specific', 'woocommerce_specific_allowed_countries' => array( 'HU' ), 'woocommerce_ship_to_countries' => '',
			'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'yes', 'woocommerce_tax_display_shop' => 'incl', 'woocommerce_tax_display_cart' => 'incl', 'woocommerce_tax_based_on' => 'base', 'woocommerce_tax_total_display' => 'itemized', 'woocommerce_shipping_tax_class' => '', 'woocommerce_tax_round_at_subtotal' => 'yes', 'woocommerce_checkout_phone_field' => 'required', 'woocommerce_checkout_company_field' => 'optional',
			'woocommerce_enable_guest_checkout' => 'yes', 'woocommerce_enable_checkout_login_reminder' => 'yes', 'woocommerce_enable_signup_and_login_from_checkout' => 'yes', 'woocommerce_enable_myaccount_registration' => 'yes', 'woocommerce_registration_generate_username' => 'yes', 'woocommerce_registration_generate_password' => 'no',
			'woocommerce_review_rating_verification_required' => 'yes', 'woocommerce_review_rating_verification_label' => 'yes',
			'woocommerce_feature_order_attribution_enabled' => 'no', 'woocommerce_allow_tracking' => 'no', 'woocommerce_coming_soon' => 'no', 'woocommerce_show_marketplace_suggestions' => 'no',
			'woocommerce_delete_inactive_accounts' => array( 'number' => 36, 'unit' => 'months' ), 'woocommerce_trash_pending_orders' => array( 'number' => 30, 'unit' => 'days' ), 'woocommerce_trash_failed_orders' => array( 'number' => 30, 'unit' => 'days' ), 'woocommerce_trash_cancelled_orders' => array( 'number' => 30, 'unit' => 'days' ), 'woocommerce_anonymize_completed_orders' => array( 'number' => 96, 'unit' => 'months' ),
			'woocommerce_registration_privacy_policy_text' => 'Az adataidat a fiókod kezeléséhez használjuk, részletek: [privacy_policy].',
			'woocommerce_checkout_privacy_policy_text' => 'Az adataidat a rendelésed teljesítéséhez használjuk, részletek: [privacy_policy].',
			'woocommerce_checkout_terms_and_conditions_checkbox_text' => 'Elolvastam és elfogadom a következőt: [terms]',
			'woocommerce_weight_unit' => 'kg', 'woocommerce_dimension_unit' => 'cm',
			'timezone_string' => 'Europe/Budapest', 'date_format' => 'Y. F j.', 'time_format' => 'H:i', 'start_of_week' => 1,
		) as $k => $v ) { update_option( $k, $v ); }
		update_option( 'woocommerce_permalinks', array_merge( (array) get_option( 'woocommerce_permalinks', array() ), array( 'product_base' => '/termek', 'category_base' => 'kategoria', 'tag_base' => 'cimke' ) ) );
		if ( ! get_option( 'permalink_structure' ) ) { global $wp_rewrite; $wp_rewrite->set_permalink_structure( '/%postname%/' ); }
		global $wpdb;
		if ( ! $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_country='HU'" ) ) { // phpcs:ignore
			WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'HU', 'tax_rate_state' => '', 'tax_rate' => '27', 'tax_rate_name' => 'ÁFA', 'tax_rate_priority' => 1, 'tax_rate_compound' => 0, 'tax_rate_shipping' => 1, 'tax_rate_order' => 1, 'tax_rate_class' => '' ) );
		}
	}

	/* 2. Bolt-oldalak magyar címmel */
	foreach ( array( 'shop' => array( 'bolt', 'Bolt', '' ), 'cart' => array( 'kosar', 'Kosár', '[woocommerce_cart]' ), 'checkout' => array( 'penztar', 'Pénztár', '[woocommerce_checkout]' ), 'myaccount' => array( 'fiokom', 'Fiókom', '[woocommerce_my_account]' ) ) as $k => $d ) {
		$id = (int) get_option( "woocommerce_{$k}_page_id" );
		$p  = $id ? get_post( $id ) : null;
		if ( ! $p || 'trash' === $p->post_status ) {
			update_option( "woocommerce_{$k}_page_id", szirony_oldal( $d[0], $d[1], $d[2] ) );
		} elseif ( $elso ) {
			$uj = array( 'ID' => $id, 'post_name' => $d[0], 'post_title' => $d[1] );
			if ( false !== strpos( $p->post_content, 'wp:woocommerce/' . $k ) ) { $uj['post_content'] = $d[2]; }
			wp_update_post( $uj );
		}
	}
	/* 3. Tartalmi és jogi oldalak */
	$ol = array( 'aszf' => 'Általános Szerződési Feltételek', 'adatkezelesi-tajekoztato' => 'Adatkezelési tájékoztató', 'suti-tajekoztato' => 'Süti-tájékoztató', 'impresszum' => 'Impresszum', 'szallitas-es-fizetes' => 'Szállítás és fizetés', 'elallas' => 'Elállás a szerződéstől', 'rolunk' => 'A műhely', 'kapcsolat' => 'Kapcsolat' );
	$id = array();
	foreach ( $ol as $s => $c ) { $id[ $s ] = szirony_oldal( $s, $c, file_get_contents( SZIRONY_DIR . "jogi/$s.html" ) ); } // phpcs:ignore
	if ( $elso ) {
		update_option( 'woocommerce_terms_page_id', $id['aszf'] );
		update_option( 'wp_page_for_privacy_policy', $id['adatkezelesi-tajekoztato'] );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', szirony_oldal( 'kezdolap', 'Kezdőlap', '' ) );
	}

	/* 4. Kategóriák */
	$kat = array();
	foreach ( array( 'taskak' => 'Táskák', 'penztarcak' => 'Pénztárcák', 'ovek' => 'Övek' ) as $s => $n ) {
		$t = term_exists( $s, 'product_cat' );
		if ( ! $t ) { $t = wp_insert_term( $n, 'product_cat', array( 'slug' => $s ) ); }
		if ( ! is_wp_error( $t ) ) { $kat[ $s ] = (int) $t['term_id']; }
	}
	/* 5. Menü */
	if ( ! wp_get_nav_menu_object( 'Főmenü' ) ) {
		$m = wp_create_nav_menu( 'Főmenü' );
		if ( ! is_wp_error( $m ) ) {
			foreach ( $kat as $t ) { wp_update_nav_menu_item( $m, 0, array( 'menu-item-object-id' => $t, 'menu-item-object' => 'product_cat', 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) ); }
			wp_update_nav_menu_item( $m, 0, array( 'menu-item-object-id' => $id['rolunk'], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			$h = get_theme_mod( 'nav_menu_locations', array() ); $h['fo'] = $m; set_theme_mod( 'nav_menu_locations', $h );
		}
	}
	/* 6. Szállítás */
	if ( ! get_option( 'szirony_szallitas' ) ) {
		$z = new WC_Shipping_Zone(); $z->set_zone_name( 'Magyarország' ); $z->set_locations( array( array( 'code' => 'HU', 'type' => 'country' ) ) ); $z->save();
		$mod = function ( $tipus, $be ) use ( $z ) { $i = $z->add_shipping_method( $tipus ); update_option( "woocommerce_{$tipus}_{$i}_settings", $be ); return $i; };
		$mod( 'free_shipping', array( 'title' => 'Ingyenes házhozszállítás', 'requires' => 'min_amount', 'min_amount' => '40000', 'ignore_discounts' => 'no' ) );
		$h = $mod( 'flat_rate', array( 'title' => 'Házhozszállítás futárral', 'tax_status' => 'taxable', 'cost' => (string) round( 1990 / 1.27, 4 ) ) );
		update_option( 'szirony_futar_id', "flat_rate:$h" );
		$a = $mod( 'flat_rate', array( 'title' => 'Csomagautomata', 'tax_status' => 'taxable', 'cost' => (string) round( 1290 / 1.27, 4 ) ) );
		update_option( 'szirony_automata_id', "flat_rate:$a" );
		$mod( 'local_pickup', array( 'title' => 'Személyes átvétel a műhelyben', 'tax_status' => 'none', 'cost' => '' ) );
		update_option( 'szirony_szallitas', $z->get_id() );
		WC_Cache_Helper::get_transient_version( 'shipping', true );
	}
	/* 7. Fizetés */
	if ( $elso ) {
		update_option( 'woocommerce_bacs_settings', array( 'enabled' => 'yes', 'title' => 'Banki átutalás', 'description' => 'A rendelés elküldése után megmutatjuk és e-mailben is elküldjük a számlaszámot. A csomagot az összeg beérkezése után adjuk fel.', 'instructions' => 'Kérjük, az utalás közleményébe írd be a rendelésszámot.' ) );
		update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes', 'title' => 'Utánvét', 'description' => 'Fizetés a futárnál, a csomag átvételekor. Kezelési díjat számítunk fel.', 'instructions' => 'Az összeget a csomag átvételekor fizeted ki.', 'enable_for_methods' => array(), 'enable_for_virtual' => 'no' ) );
		update_option( 'woocommerce_sz_demo_kartya_settings', array( 'enabled' => 'yes' ) );
		update_option( 'woocommerce_gateway_order', array( 'sz_demo_kartya' => 0, 'bacs' => 1, 'cod' => 2 ) );
	}
	/* 8. Mintatermékek */
	if ( $mintak ) { szirony_mintatermekek( $kat ); }
	update_option( 'szirony_telepitve', SZIRONY_VER );
	delete_option( 'rewrite_rules' );
}
/** Kép beolvasása a bővítmény mappájából a Médiatárba (egyszer). */
function szirony_kep( $fajl, $alt ) {
	$ut = SZIRONY_DIR . 'demo-kepek/' . $fajl;
	if ( ! file_exists( $ut ) ) { return 0; }
	$van = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_sz_forras', 'meta_value' => $fajl, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore
	if ( $van ) { return $van[0]; }
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$f = wp_upload_bits( 'szirony-' . $fajl, null, file_get_contents( $ut ) ); // phpcs:ignore
	if ( ! empty( $f['error'] ) ) { return 0; }
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => $alt, 'post_status' => 'inherit' ), $f['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $f['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_sz_forras', $fajl );
	return $id;
}
function szirony_mintatermekek( $kat ) {
	$sz = szirony_szinek();
	if ( ! wc_attribute_taxonomy_id_by_name( 'szin' ) ) { wc_create_attribute( array( 'name' => 'Szín', 'slug' => 'szin', 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ) ); }
	if ( ! taxonomy_exists( 'pa_szin' ) ) { register_taxonomy( 'pa_szin', array( 'product' ), array( 'hierarchical' => false ) ); }
	$tag = array();
	foreach ( $sz as $s => $n ) { $t = term_exists( $s, 'pa_szin' ); if ( ! $t ) { $t = wp_insert_term( $n, 'pa_szin', array( 'slug' => $s ) ); } if ( ! is_wp_error( $t ) ) { $tag[ $s ] = (int) $t['term_id']; } }
	$i = 0;
	foreach ( require SZIRONY_DIR . 'inc/termekek-adat.php' as $k => $d ) {
		$i++;
		$sku = 'SZ-' . strtoupper( $k );
		if ( wc_get_product_id_by_sku( $sku ) ) { continue; }
		list( $nev, $ar, $ka, $szinek, $leiras, $meret, $suly, $mono ) = $d;
		$t = new WC_Product_Variable();
		$t->set_name( $nev ); $t->set_slug( $k . '-' . sanitize_title( trim( str_ireplace( $k, '', remove_accents( $nev ) ) ) ) ); $t->set_sku( $sku ); $t->set_menu_order( $i ); $t->set_featured( $i <= 4 );
		$t->set_short_description( $leiras );
		$t->set_description( "<p>$leiras</p><ul><li>Méret: $meret</li><li>Anyag: marhabőr, viaszolt cérna, sárgaréz szerelék</li><li>Kézzel festett élek</li></ul><p><em>Mintaleírás: írd át a termék valós adataira.</em></p>" );
		$t->set_category_ids( isset( $kat[ $ka ] ) ? array( $kat[ $ka ] ) : array() ); $t->set_weight( $suly );
		$a = new WC_Product_Attribute(); $a->set_id( wc_attribute_taxonomy_id_by_name( 'szin' ) ); $a->set_name( 'pa_szin' ); $a->set_options( array_map( function ( $s ) use ( $tag ) { return $tag[ $s ]; }, $szinek ) ); $a->set_visible( true ); $a->set_variation( true );
		$t->set_attributes( array( $a ) ); $t->set_default_attributes( array( 'pa_szin' => $szinek[0] ) );
		$t->set_image_id( szirony_kep( "$k-{$szinek[0]}.jpg", "$nev, " . mb_strtolower( $sz[ $szinek[0] ] ) ) );
		$g = szirony_kep( "$k-{$szinek[0]}-2.jpg", "$nev, másik nézet" ); if ( $g ) { $t->set_gallery_image_ids( array( $g ) ); }
		if ( file_exists( SZIRONY_DIR . "demo-3d/$k.glb" ) ) { $t->update_meta_data( '_sz_3d', SZIRONY_URL . "demo-3d/$k.glb" ); }
		$t->update_meta_data( '_sz_monogram', $mono ? 'yes' : 'no' );
		$t->update_meta_data( '_sz_biztonsag', "Tartsd távol tartós nedvességtől és közvetlen hőtől. Ha megázott, szobahőmérsékleten szárítsd, majd ápold bőrbalzsammal.\nApró fémalkatrészeket tartalmaz, kisgyermektől tartsd távol." );
		$id = $t->save();
		foreach ( $szinek as $s ) {
			$v = new WC_Product_Variation(); $v->set_parent_id( $id ); $v->set_attributes( array( 'pa_szin' => $s ) ); $v->set_regular_price( (string) $ar ); $v->set_sku( $sku . '-' . strtoupper( $s ) );
			$v->set_manage_stock( true ); $v->set_stock_quantity( 5 ); $v->set_image_id( szirony_kep( "$k-$s.jpg", "$nev, " . mb_strtolower( $sz[ $s ] ) ) ); $v->save();
		}
		WC_Product_Variable::sync( $id );
	}
}
