<?php
defined( 'ABSPATH' ) || exit;
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' ); add_theme_support( 'post-thumbnails' ); add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 700, 'single_image_width' => 1000 ) );
	add_theme_support( 'wc-product-gallery-zoom' ); add_theme_support( 'wc-product-gallery-lightbox' ); add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus( array( 'fo' => 'Főmenü (fejléc)' ) );
} );
add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'szirony', get_stylesheet_uri(), class_exists( 'WooCommerce' ) ? array( 'woocommerce-general' ) : array(), $v );
	wp_enqueue_script( 'szirony', get_theme_file_uri( 'assets/szirony.js' ), array(), $v, true );
	foreach ( array( 'bordo' => 'szin_fo', 'mely' => 'szin_mely', 'konyak' => 'szin_kiemelo' ) as $css => $mod ) {
		$c = sanitize_hex_color( get_theme_mod( $mod, '' ) );
		if ( $c ) { wp_add_inline_style( 'szirony', ":root{--$css:$c}" ); }
	}
} );
/* Testreszabás: Megjelenés → Testreszabás → Szirony */
function szirony_alap( $k ) {
	$a = array(
		'nyito_cim' => 'Bőrtáskák magyar műhelyből', 'nyito_szoveg' => 'Kézzel szabott, viaszolt cérnával varrott táskák, pénztárcák és övek, kis szériában.', 'nyito_gomb' => 'Megnézem a táskákat', 'nyito_link' => '/kategoria/taskak/',
		'nyito_kep' => get_theme_file_uri( 'assets/hero.jpg' ), 'nyito_kep_mobil' => get_theme_file_uri( 'assets/hero-mobil.jpg' ), 'lab_szoveg' => 'Táskák, pénztárcák és övek magyar bőrdíszműves műhelyből.',
	);
	return isset( $a[ $k ] ) ? $a[ $k ] : '';
}
function szirony_mod( $k ) { return get_theme_mod( $k, szirony_alap( $k ) ); }
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'szirony', array( 'title' => 'Szirony – kezdőlap és színek', 'priority' => 20 ) );
	foreach ( array( 'nyito_cim' => 'Nyitó cím', 'nyito_szoveg' => 'Nyitó szöveg', 'nyito_gomb' => 'Gomb felirata', 'nyito_link' => 'Gomb hivatkozása', 'lab_szoveg' => 'Lábléc szövege' ) as $k => $n ) {
		$c->add_setting( $k, array( 'default' => szirony_alap( $k ), 'sanitize_callback' => 'nyito_link' === $k ? 'esc_url_raw' : 'sanitize_text_field' ) );
		$c->add_control( $k, array( 'label' => $n, 'section' => 'szirony', 'type' => 'text' ) );
	}
	foreach ( array( 'nyito_kep' => 'Nyitókép (széles, 2400×1200)', 'nyito_kep_mobil' => 'Nyitókép mobilra (1080×1350)' ) as $k => $n ) {
		$c->add_setting( $k, array( 'default' => szirony_alap( $k ), 'sanitize_callback' => 'esc_url_raw' ) );
		$c->add_control( new WP_Customize_Image_Control( $c, $k, array( 'label' => $n, 'section' => 'szirony' ) ) );
	}
	foreach ( array( 'szin_fo' => array( 'Fő szín', '#5a0f1a' ), 'szin_mely' => array( 'Lábléc színe', '#2f070d' ), 'szin_kiemelo' => array( 'Kiemelő szín', '#b4611f' ) ) as $k => $d ) {
		$c->add_setting( $k, array( 'default' => $d[1], 'sanitize_callback' => 'sanitize_hex_color' ) );
		$c->add_control( new WP_Customize_Color_Control( $c, $k, array( 'label' => $d[0], 'section' => 'szirony' ) ) );
	}
} );
/* Színminták: a „Szín” tulajdonság értékeihez. Új színt itt lehet felvenni. */
function szirony_minta( $slug ) {
	$m = apply_filters( 'szirony_szinmintak', array( 'konyak' => '#a9591f', 'bordo' => '#5d1119', 'fekete' => '#1f1c1b', 'oliva' => '#55582a', 'homok' => '#cfae88', 'barna' => '#5b3a24', 'kek' => '#24395c', 'zold' => '#24452f', 'piros' => '#a5201f', 'szurke' => '#77736f', 'feher' => '#f4f0ea' ) );
	return isset( $m[ $slug ] ) ? $m[ $slug ] : '#b9a9a5';
}
/* Kosár darabszám frissítése újratöltés nélkül */
function szirony_kosar_db() { $n = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0; return '<span class="kosar-db" ' . ( $n ? '' : 'hidden' ) . '>' . (int) $n . '</span>'; }
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) { $f['.kosar-db'] = szirony_kosar_db(); return $f; } );

/* Bolt elrendezés */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_action( 'woocommerce_before_main_content', function () { echo '<main id="tartalom" class="keret lap">'; }, 10 );
add_action( 'woocommerce_after_main_content', function () { echo '</main>'; }, 10 );
add_filter( 'loop_shop_columns', function () { return 4; } );
add_filter( 'loop_shop_per_page', function () { return 16; } );
add_action( 'woocommerce_before_shop_loop', function () {
	if ( is_search() ) { return; }
	$akt = is_product_category() ? get_queried_object_id() : 0;
	echo '<nav class="kat-sor" aria-label="Kategóriák"><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '"' . ( $akt ? '' : ' aria-current="page"' ) . '>Minden</a>';
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0 ) ) as $t ) { echo '<a href="' . esc_url( get_term_link( $t ) ) . '"' . ( $akt === $t->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $t->name ) . '</a>'; }
	echo '</nav>';
}, 5 );
add_action( 'woocommerce_before_shop_loop', function () { echo '<div class="bolt-sav">'; }, 15 );
add_action( 'woocommerce_before_shop_loop', function () { echo '</div>'; }, 35 );
/* Termékkártya: kép + második kép, színminták; a „Kosárba” gomb a termékoldalon van */
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', function () {
	global $product;
	$g = $product->get_gallery_image_ids();
	echo '<div class="kep">' . $product->get_image( 'woocommerce_thumbnail' ) . ( $g ? wp_get_attachment_image( $g[0], 'woocommerce_thumbnail', false, array( 'class' => 'kep2', 'alt' => '' ) ) : '' ) . '</div>'; // phpcs:ignore
}, 10 );
add_action( 'woocommerce_after_shop_loop_item_title', function () {
	global $product;
	if ( ! $product->is_type( 'variable' ) ) { return; }
	$a = $product->get_variation_attributes();
	if ( empty( $a['pa_szin'] ) ) { return; }
	echo '<span class="szinek" role="img" aria-label="' . esc_attr( count( $a['pa_szin'] ) . ' színben' ) . '">';
	foreach ( $a['pa_szin'] as $s ) { echo '<i style="background:' . esc_attr( szirony_minta( $s ) ) . '"></i>'; }
	echo '</span>';
}, 15 );
/* Színválasztó gombok a legördülő helyett */
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', function ( $h, $a ) {
	if ( 'pa_szin' !== $a['attribute'] ) { return $h; }
	$g = '';
	foreach ( $a['options'] as $s ) { $t = get_term_by( 'slug', $s, 'pa_szin' ); $g .= '<button type="button" data-ertek="' . esc_attr( $s ) . '" aria-pressed="' . ( $a['selected'] === $s ? 'true' : 'false' ) . '"><i style="background:' . esc_attr( szirony_minta( $s ) ) . '"></i>' . esc_html( $t ? $t->name : $s ) . '</button>'; }
	return '<div class="szin-valaszto">' . $g . '</div><div class="van-valaszto">' . $h . '</div>';
}, 10, 2 );
add_filter( 'woocommerce_output_related_products_args', function ( $a ) { $a['posts_per_page'] = 4; $a['columns'] = 4; return $a; } );
/* Ha a bolt beállítása a sablon bekapcsolása előtt futott le, itt kerül helyére a menü */
add_action( 'after_switch_theme', function () {
	$h = get_theme_mod( 'nav_menu_locations', array() );
	$m = wp_get_nav_menu_object( 'Főmenü' );
	if ( empty( $h['fo'] ) && $m ) { $h['fo'] = $m->term_id; set_theme_mod( 'nav_menu_locations', $h ); }
} );
