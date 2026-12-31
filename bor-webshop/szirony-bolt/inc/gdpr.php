<?php
/** GDPR: sütikezelés, hozzájárulás, érintetti jogok, külső hívások tiltása. */
defined( 'ABSPATH' ) || exit;

/* --- Alapértelmezett adatvédelem: ne menjen adat harmadik félhez --- */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );
add_filter( 'pre_option_show_avatars', '__return_zero' ); // Gravatar: az e-mail lenyomata ne kerüljön ki
add_filter( 'pre_comment_user_ip', function ( $ip ) { return wp_privacy_anonymize_ip( $ip ); } );

/* --- Süti-hozzájárulás --- */
const SZIRONY_SUTI = 'sz_suti';
const SZIRONY_SUTI_VER = '1';
function szirony_suti_url() { $p = get_page_by_path( 'suti-tajekoztato' ); return $p ? get_permalink( $p ) : home_url( '/' ); }
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'szirony-bolt', SZIRONY_URL . 'assets/bolt.css', array(), SZIRONY_VER );
	wp_enqueue_script( 'szirony-suti', SZIRONY_URL . 'assets/suti.js', array(), SZIRONY_VER, true );
	wp_localize_script( 'szirony-suti', 'sziSuti', array( 'nev' => SZIRONY_SUTI, 'ver' => SZIRONY_SUTI_VER, 'ga4' => szirony_opt( 'ga4' ), 'pixel' => szirony_opt( 'pixel' ), 'ssl' => is_ssl() ) );
} );
add_action( 'wp_footer', function () {
	?>
<div class="sz-suti" id="sz-suti" role="dialog" aria-modal="false" aria-labelledby="sz-suti-cim" hidden>
	<h2 id="sz-suti-cim">Sütik a boltban</h2>
	<p>A kosárhoz és a pénztárhoz szükséges sütik mindig működnek. Statisztikai és hirdetési sütit csak akkor használunk, ha engedélyezed. A döntésed a lábléc „Süti-beállítások” pontjánál bármikor módosíthatod. <a href="<?php echo esc_url( szirony_suti_url() ); ?>">Részletek</a></p>
	<div class="sz-suti-reszlet" id="sz-suti-reszlet" hidden>
		<label><input type="checkbox" checked disabled> <span><b>Szükséges</b> – kosár, belépés, biztonság</span></label>
		<label><input type="checkbox" id="sz-suti-stat"> <span><b>Statisztika</b> – mely oldalakat nézik (Google Analytics)</span></label>
		<label><input type="checkbox" id="sz-suti-mark"> <span><b>Hirdetés</b> – hirdetések mérése (Meta)</span></label>
		<button type="button" class="sz-gomb" data-suti="ment">Választás mentése</button>
	</div>
	<div class="sz-suti-gombok">
		<button type="button" class="sz-gomb" data-suti="nem">Csak a szükségesek</button>
		<button type="button" class="sz-gomb" data-suti="mind">Mindet elfogadom</button>
		<button type="button" class="sz-gomb sz-gomb-halvany" data-suti="reszlet" aria-expanded="false" aria-controls="sz-suti-reszlet">Beállítom</button>
	</div>
</div>
	<?php
} );
add_shortcode( 'suti_beallitas', function () { return '<button type="button" class="sz-gomb" data-suti="nyit">Süti-beállítások megnyitása</button>'; } );

/* --- Fiókom → Adataim: hozzáférés és törlés kérése --- */
add_action( 'init', function () { add_rewrite_endpoint( 'adataim', EP_ROOT | EP_PAGES ); } );
add_filter( 'woocommerce_get_query_vars', function ( $v ) { $v['adataim'] = 'adataim'; return $v; } );
add_filter( 'woocommerce_endpoint_adataim_title', function () { return 'Adataim'; } );
add_filter( 'woocommerce_account_menu_items', function ( $m ) {
	$ki = isset( $m['customer-logout'] ) ? $m['customer-logout'] : null;
	unset( $m['customer-logout'], $m['downloads'] );
	$m['adataim'] = 'Adataim (GDPR)';
	if ( $ki ) { $m['customer-logout'] = $ki; }
	return $m;
} );
add_action( 'woocommerce_account_adataim_endpoint', function () {
	echo '<h2>Adataim</h2><p>Kérheted a rólad tárolt adatok másolatát, vagy a fiókod adatainak törlését. Biztonsági okból a kérést egy e-mailben kapott linkkel kell megerősítened. A számlákon szereplő adatokat a számviteli törvény miatt 8 évig meg kell őriznünk, ezeket nem törölhetjük.</p><form method="post" class="sz-adataim">';
	wp_nonce_field( 'sz_adataim', 'sz_adataim_nonce' );
	echo '<button class="button" name="sz_adat" value="export_personal_data">Adataim másolatát kérem</button> <button class="button" name="sz_adat" value="remove_personal_data">Adataim törlését kérem</button></form>';
} );
add_action( 'template_redirect', function () {
	if ( empty( $_POST['sz_adat'] ) || ! is_user_logged_in() || ! function_exists( 'wc_add_notice' ) ) { return; }
	if ( ! isset( $_POST['sz_adataim_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sz_adataim_nonce'] ), 'sz_adataim' ) ) { return; }
	$t = sanitize_key( $_POST['sz_adat'] );
	if ( ! in_array( $t, array( 'export_personal_data', 'remove_personal_data' ), true ) ) { return; }
	$id = wp_create_user_request( wp_get_current_user()->user_email, $t );
	if ( is_wp_error( $id ) ) {
		wc_add_notice( 'Már van folyamatban ilyen kérésed. Nézd meg a postafiókodat.', 'notice' );
	} else {
		wp_send_user_request( $id );
		wc_add_notice( 'Elküldtük a megerősítő linket az e-mail-címedre. A megerősítés után legfeljebb egy hónapon belül teljesítjük a kérést.' );
	}
	wp_safe_redirect( wc_get_account_endpoint_url( 'adataim' ) );
	exit;
} );

/* --- Marketing-hozzájárulás: külön, előre be nem jelölve, időbélyeggel --- */
add_action( 'woocommerce_review_order_before_submit', function () {
	woocommerce_form_field( 'sz_hirlevel', array( 'type' => 'checkbox', 'class' => array( 'form-row-wide' ), 'label' => 'Szeretnék e-mailt kapni új termékekről és akciókról. Bármikor leiratkozhatok.', 'required' => false ), 0 );
}, 20 );
add_action( 'woocommerce_checkout_create_order', function ( $o ) {
	if ( ! empty( $_POST['sz_hirlevel'] ) ) { $o->update_meta_data( '_sz_hirlevel', gmdate( 'c' ) ); } // phpcs:ignore
	$o->update_meta_data( '_sz_aszf_elfogadva', gmdate( 'c' ) );
} );

/* --- Nem regisztrált látogatók régi rendelései: automatikus névtelenítés a WooCommerce-ben a telepítő állítja be --- */
