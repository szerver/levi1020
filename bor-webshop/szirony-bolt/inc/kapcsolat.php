<?php
/** [kapcsolat_urlap] – egyszerű, robotok ellen védett kapcsolati űrlap. Az üzenetet nem tároljuk, csak elküldjük. */
defined( 'ABSPATH' ) || exit;
add_shortcode( 'kapcsolat_urlap', function () {
	$h = ''; $a = array( 'nev' => '', 'email' => '', 'uzenet' => '' );
	if ( isset( $_POST['sz_kapcs'] ) ) {
		$a = array( 'nev' => sanitize_text_field( wp_unslash( isset( $_POST['k_nev'] ) ? $_POST['k_nev'] : '' ) ), 'email' => sanitize_email( wp_unslash( isset( $_POST['k_email'] ) ? $_POST['k_email'] : '' ) ), 'uzenet' => mb_substr( sanitize_textarea_field( wp_unslash( isset( $_POST['k_uzenet'] ) ? $_POST['k_uzenet'] : '' ) ), 0, 4000 ) );
		if ( ! wp_verify_nonce( sanitize_key( $_POST['sz_kapcs'] ), 'sz_kapcs' ) ) { $h = 'Az oldal lejárt, kérjük, küldd el újra.'; }
		elseif ( ! $a['nev'] || ! is_email( $a['email'] ) || ! $a['uzenet'] ) { $h = 'Kérjük, tölts ki minden mezőt.'; }
		elseif ( ! empty( $_POST['sz_honlap'] ) || ! szirony_korlat( 'kapcs', 5, HOUR_IN_SECONDS ) ) { $h = 'Az üzenetet most nem tudjuk fogadni. Kérjük, írj e-mailt.'; }
		elseif ( wp_mail( szirony_opt( 'ceg_email', get_option( 'admin_email' ) ), 'Üzenet a weboldalról', $a['nev'] . ' <' . $a['email'] . ">\n\n" . $a['uzenet'], array( 'Reply-To: ' . $a['email'] ) ) ) { return '<div class="sz-uzenet" role="status"><h2>Köszönjük, megkaptuk az üzeneted</h2></div>'; }
		else { $h = 'Az üzenetet nem sikerült elküldeni. Kérjük, írj közvetlenül e-mailt.'; }
	}
	ob_start();
	echo $h ? '<p class="sz-hiba" role="alert">' . esc_html( $h ) . '</p>' : '';
	echo '<form method="post" class="sz-urlap">';
	wp_nonce_field( 'sz_kapcs', 'sz_kapcs', false );
	szirony_csapda();
	echo '<p><label for="k_nev">Név</label><input id="k_nev" name="k_nev" required autocomplete="name" value="' . esc_attr( $a['nev'] ) . '"></p><p><label for="k_email">E-mail-cím</label><input id="k_email" name="k_email" type="email" required autocomplete="email" value="' . esc_attr( $a['email'] ) . '"></p><p><label for="k_uzenet">Üzenet</label><textarea id="k_uzenet" name="k_uzenet" rows="5" required>' . esc_textarea( $a['uzenet'] ) . '</textarea></p><p>Az adataidat csak a válaszadáshoz használjuk, lásd az <a href="/adatkezelesi-tajekoztato/">adatkezelési tájékoztatót</a>.</p><button class="sz-gomb">Üzenet küldése</button></form>';
	return ob_get_clean();
} );
