<?php
/**
 * Online elállási funkció – 45/2014. (II. 26.) Korm. rendelet 22. § (2026. június 19-től kötelező).
 * Két lépés: nyilatkozat kitöltése, majd megerősítés; a vásárló azonnal e-mailes átvételi elismervényt kap.
 */
defined( 'ABSPATH' ) || exit;

function szirony_elallas_url( $o = null ) {
	$p = get_page_by_path( 'elallas' );
	$u = $p ? get_permalink( $p ) : home_url( '/elallas/' );
	return $o ? add_query_arg( 'rendeles', rawurlencode( $o->get_order_number() ), $u ) : $u;
}
add_action( 'init', function () {
	register_post_type( 'sz_elallas', array(
		'labels' => array( 'name' => 'Elállások', 'singular_name' => 'Elállás', 'edit_item' => 'Elállási nyilatkozat' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => 'szirony-bolt', 'supports' => array( 'title' ), 'show_in_rest' => false,
		'capability_type' => 'post', 'map_meta_cap' => true,
		'capabilities' => array( 'create_posts' => 'do_not_allow', 'edit_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'delete_posts' => 'manage_options', 'delete_others_posts' => 'manage_options', 'edit_private_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'delete_private_posts' => 'manage_options', 'publish_posts' => 'manage_options', 'edit_published_posts' => 'manage_options', 'delete_published_posts' => 'manage_options' ),
	) );
} );
function szirony_elallas_mezok() { return array( 'nev' => 'Név', 'email' => 'E-mail-cím', 'rendeles' => 'Rendelésszám', 'termek' => 'Érintett termékek' ); }
add_action( 'add_meta_boxes_sz_elallas', function () {
	add_meta_box( 'sz_el', 'Nyilatkozat adatai', function ( $p ) {
		foreach ( szirony_elallas_mezok() + array( 'idopont' => 'Beérkezett', 'egyezik' => 'Rendeléssel egyezik' ) as $k => $c ) {
			echo '<p><b>' . esc_html( $c ) . ':</b> ' . esc_html( get_post_meta( $p->ID, '_sz_' . $k, true ) ) . '</p>';
		}
	}, 'sz_elallas' );
} );

function szirony_elallas_be() {
	$a = array();
	foreach ( array_keys( szirony_elallas_mezok() ) as $k ) {
		$v       = isset( $_POST[ 'el_' . $k ] ) ? wp_unslash( $_POST[ 'el_' . $k ] ) : ''; // phpcs:ignore
		$a[ $k ] = 'email' === $k ? sanitize_email( $v ) : mb_substr( 'termek' === $k ? sanitize_textarea_field( $v ) : sanitize_text_field( $v ), 0, 'termek' === $k ? 1000 : 120 );
	}
	return $a;
}
add_shortcode( 'elallas_urlap', function () {
	$a     = szirony_elallas_be();
	$lepes = isset( $_POST['el_lepes'] ) ? sanitize_key( $_POST['el_lepes'] ) : ''; // phpcs:ignore
	$hiba  = '';
	if ( $lepes ) {
		if ( ! isset( $_POST['el_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['el_nonce'] ), 'sz_elallas' ) ) { $hiba = 'Az oldal lejárt, kérjük, küldd el újra.'; }
		elseif ( ! $a['nev'] || ! is_email( $a['email'] ) || ! $a['rendeles'] ) { $hiba = 'Kérjük, add meg a neved, az e-mail-címed és a rendelésszámot.'; }
	}
	if ( 'megerosit' === $lepes && ! $hiba && empty( $_POST['el_vissza'] ) ) {
		if ( ! szirony_korlat( 'elallas', 5, HOUR_IN_SECONDS ) || ! szirony_korlat( 'elallas_email', 5, DAY_IN_SECONDS, strtolower( $a['email'] ) ) ) {
			$hiba = 'Túl sok nyilatkozat érkezett erről a címről. Kérjük, írj e-mailt az ügyfélszolgálatnak.';
		} else {
			$ido = szirony_elallas_rogzit( $a );
			return '<div class="sz-uzenet" role="status"><h2>Megkaptuk az elállási nyilatkozatod</h2><p>Beérkezés: <b>' . esc_html( $ido ) . '</b>. Az átvételi elismervényt elküldtük erre a címre: <b>' . esc_html( $a['email'] ) . '</b>.</p><p>A terméket a nyilatkozattól számított 14 napon belül küldd vissza ide: ' . do_shortcode( '[ceg mezo="vissza"]' ) . '.</p></div>';
		}
	}
	if ( ! $lepes ) {
		$a['rendeles'] = isset( $_GET['rendeles'] ) ? sanitize_text_field( wp_unslash( $_GET['rendeles'] ) ) : ''; // phpcs:ignore
		if ( is_user_logged_in() ) {
			$u = wp_get_current_user();
			$a['nev'] = trim( $u->last_name . ' ' . $u->first_name );
			$a['email'] = $u->user_email;
		}
	}
	ob_start();
	echo $hiba ? '<p class="sz-hiba" role="alert">' . esc_html( $hiba ) . '</p>' : '';
	echo '<form method="post" class="sz-urlap" action="' . esc_url( szirony_elallas_url() ) . '">';
	wp_nonce_field( 'sz_elallas', 'el_nonce', false );
	if ( 'adat' === $lepes && ! $hiba ) {
		echo '<h2>Ellenőrizd, majd erősítsd meg</h2><p>Kijelentem, hogy gyakorlom elállási jogomat az alábbi termék(ek) adásvételére irányuló szerződés tekintetében.</p><dl>';
		foreach ( szirony_elallas_mezok() as $k => $c ) {
			echo '<dt>' . esc_html( $c ) . '</dt><dd>' . esc_html( $a[ $k ] ? $a[ $k ] : 'a teljes rendelés' ) . '</dd><input type="hidden" name="el_' . esc_attr( $k ) . '" value="' . esc_attr( $a[ $k ] ) . '">';
		}
		echo '</dl><input type="hidden" name="el_lepes" value="megerosit"><button class="sz-gomb" type="submit">Elállás megerősítése</button>';
	} else {
		echo '<p><label for="el_nev">Név</label><input id="el_nev" name="el_nev" required autocomplete="name" value="' . esc_attr( $a['nev'] ) . '"></p>';
		echo '<p><label for="el_email">E-mail-cím (ide küldjük az elismervényt)</label><input id="el_email" type="email" name="el_email" required autocomplete="email" value="' . esc_attr( $a['email'] ) . '"></p>';
		echo '<p><label for="el_rendeles">Rendelésszám</label><input id="el_rendeles" name="el_rendeles" required value="' . esc_attr( $a['rendeles'] ) . '"></p>';
		echo '<p><label for="el_termek">Mely termékektől állsz el? (Üresen hagyva: a teljes rendeléstől.)</label><textarea id="el_termek" name="el_termek" rows="3">' . esc_textarea( $a['termek'] ) . '</textarea></p>';
		echo '<input type="hidden" name="el_lepes" value="adat"><button class="sz-gomb" type="submit">Tovább a megerősítéshez</button>';
	}
	echo '</form>';
	return ob_get_clean();
} );

/** Rögzítés + átvételi elismervény. A nyilatkozatot akkor is befogadjuk, ha a rendelés nem azonosítható. */
function szirony_elallas_rogzit( $a ) {
	$ido    = wp_date( 'Y.m.d. H:i:s' );
	$rend   = null;
	if ( function_exists( 'wc_get_order' ) ) {
		$o = wc_get_order( absint( preg_replace( '/\D/', '', $a['rendeles'] ) ) );
		if ( $o instanceof WC_Order && 0 === strcasecmp( $o->get_billing_email(), $a['email'] ) ) { $rend = $o; }
	}
	$id = wp_insert_post( array( 'post_type' => 'sz_elallas', 'post_status' => 'private', 'post_title' => 'Elállás – ' . $a['rendeles'] . ' – ' . $a['nev'] ) );
	foreach ( $a as $k => $v ) { update_post_meta( $id, '_sz_' . $k, wp_slash( $v ) ); }
	update_post_meta( $id, '_sz_idopont', $ido );
	update_post_meta( $id, '_sz_egyezik', $rend ? 'igen' : 'nem – kézi ellenőrzés szükséges' );
	if ( $rend ) { $rend->add_order_note( "A vásárló online elállt a szerződéstől ($ido). Termékek: " . ( $a['termek'] ? $a['termek'] : 'teljes rendelés' ) ); }

	$vissza = szirony_opt( 'ceg_vissza', szirony_opt( 'ceg_cim' ) );
	$sz  = "Átvételi elismervény elállási nyilatkozatról\n\nMegkaptuk az alábbi nyilatkozatot.\nBeérkezés napja és időpontja: $ido\n\n";
	$sz .= "Nyilatkozat: Kijelentem, hogy gyakorlom elállási jogomat az alábbi termék(ek) adásvételére irányuló szerződés tekintetében.\n";
	foreach ( szirony_elallas_mezok() as $k => $c ) { $sz .= "$c: " . ( $a[ $k ] ? $a[ $k ] : 'a teljes rendelés' ) . "\n"; }
	$sz .= "\nKérjük, a terméket 14 napon belül küldd vissza" . ( $vissza ? " ide: $vissza" : '' ) . ". A vételárat és az eredeti (alap) szállítási díjat legkésőbb a nyilatkozat beérkezésétől számított 14 napon belül visszatérítjük; a visszatérítést visszatarthatjuk, amíg a termék vagy a visszaküldés igazolása meg nem érkezik.\n\n" . szirony_opt( 'ceg_nev', get_bloginfo( 'name' ) );
	wp_mail( $a['email'], 'Átvételi elismervény – elállás, rendelés: ' . $a['rendeles'], $sz );
	wp_mail( szirony_opt( 'ceg_email', get_option( 'admin_email' ) ), 'Új elállási nyilatkozat: ' . $a['rendeles'], $sz . "\n\nRendeléssel egyezik: " . ( $rend ? 'igen' : 'NEM – ellenőrizd kézzel' ) );
	return $ido;
}

/* Elérési pontok: Fiókom → Rendeléseim, rendelés-visszaigazoló e-mail */
add_filter( 'woocommerce_my_account_my_orders_actions', function ( $g, $o ) {
	if ( $o->has_status( array( 'processing', 'completed', 'on-hold' ) ) ) { $g['elallas'] = array( 'url' => szirony_elallas_url( $o ), 'name' => 'Elállás a szerződéstől', 'aria-label' => 'Elállás a szerződéstől, rendelés: ' . $o->get_order_number() ); }
	return $g;
}, 10, 2 );
add_action( 'woocommerce_email_after_order_table', function ( $o, $admin, $plain ) {
	if ( $admin ) { return; }
	$u = szirony_elallas_url( $o );
	echo $plain ? "\nElállás a szerződéstől (az átvételtől számított 14 napig): " . esc_url_raw( $u ) . "\n" : '<p>Az átvételtől számított 14 napon belül indokolás nélkül elállhatsz: <a href="' . esc_url( $u ) . '">Elállás a szerződéstől</a>. Az egyedi, monogrammal ellátott termékekre ez nem vonatkozik.</p>';
}, 20, 3 );

/* GDPR: az elállási nyilatkozatok is bekerülnek az adatexportba és a törlésbe */
function szirony_elallas_keres( $email ) { return get_posts( array( 'post_type' => 'sz_elallas', 'post_status' => 'any', 'numberposts' => 200, 'meta_key' => '_sz_email', 'meta_value' => $email ) ); } // phpcs:ignore
add_filter( 'wp_privacy_personal_data_exporters', function ( $e ) {
	$e['szirony-elallas'] = array( 'exporter_friendly_name' => 'Elállási nyilatkozatok', 'callback' => function ( $email ) {
		$ki = array();
		foreach ( szirony_elallas_keres( $email ) as $p ) {
			$d = array();
			foreach ( szirony_elallas_mezok() + array( 'idopont' => 'Beérkezett' ) as $k => $c ) { $d[] = array( 'name' => $c, 'value' => get_post_meta( $p->ID, '_sz_' . $k, true ) ); }
			$ki[] = array( 'group_id' => 'sz_elallas', 'group_label' => 'Elállási nyilatkozatok', 'item_id' => 'elallas-' . $p->ID, 'data' => $d );
		}
		return array( 'data' => $ki, 'done' => true );
	} );
	return $e;
} );
add_filter( 'wp_privacy_personal_data_erasers', function ( $e ) {
	$e['szirony-elallas'] = array( 'eraser_friendly_name' => 'Elállási nyilatkozatok', 'callback' => function ( $email ) {
		$t = 0; $m = 0;
		foreach ( szirony_elallas_keres( $email ) as $p ) { // 5 éves polgári jogi elévülésig megőrizzük
			if ( strtotime( $p->post_date_gmt ) < time() - 5 * YEAR_IN_SECONDS ) { wp_delete_post( $p->ID, true ); $t++; } else { $m++; }
		}
		return array( 'items_removed' => $t > 0, 'items_retained' => $m > 0, 'messages' => $m ? array( 'Az elállási nyilatkozatokat jogi igények érvényesítése miatt 5 évig megőrizzük.' ) : array(), 'done' => true );
	} );
	return $e;
} );
