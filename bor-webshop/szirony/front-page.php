<?php get_header(); $kat = function ( $s ) { $l = taxonomy_exists( 'product_cat' ) ? get_term_link( $s, 'product_cat' ) : ''; return is_wp_error( $l ) || ! $l ? home_url( '/bolt/' ) : $l; }; ?>
<main id="tartalom">
<section class="nyito">
	<picture><source media="(max-width:800px)" srcset="<?php echo esc_url( szirony_mod( 'nyito_kep_mobil' ) ); ?>"><img src="<?php echo esc_url( szirony_mod( 'nyito_kep' ) ); ?>" width="2400" height="1200" fetchpriority="high" alt="Konyakszínű bőr aktatáska, nyeregtáska és homokszínű vödörtáska bordó boltív előtt"></picture>
	<div class="nyito-szoveg"><h1><?php echo esc_html( szirony_mod( 'nyito_cim' ) ); ?></h1><p><?php echo esc_html( szirony_mod( 'nyito_szoveg' ) ); ?></p><a class="gomb gomb-vilagos" href="<?php echo esc_url( szirony_mod( 'nyito_link' ) ); ?>"><?php echo esc_html( szirony_mod( 'nyito_gomb' ) ); ?></a></div>
</section>
<section class="szakasz keret"><div class="szakasz-fej"><h2>Táskák</h2><a href="<?php echo esc_url( $kat( 'taskak' ) ); ?>">Minden táska</a></div><?php echo do_shortcode( '[products limit="4" columns="4" category="taskak" orderby="menu_order"]' ); ?></section>
<section class="korbe">
	<div class="korbe-kep"><video src="<?php echo esc_url( get_theme_file_uri( 'assets/forgo-taska.mp4' ) ); ?>" poster="<?php echo esc_url( get_theme_file_uri( 'assets/forgo-poszter.jpg' ) ); ?>" autoplay muted loop playsinline aria-label="A Zselic nyeregtáska körbeforog"></video></div>
	<div class="korbe-szoveg"><h2>Nézd meg minden oldalról</h2><p>A termékoldalakon 3D-ben forgathatod a táskákat: látod a varrást, a csatot és a hátoldalt is, mielőtt döntesz.</p><a class="gomb gomb-vilagos" href="<?php echo esc_url( home_url( '/termek/zselic-nyeregtaska/' ) ); ?>">Zselic nyeregtáska 3D-ben</a></div>
</section>
<section class="szakasz keret"><div class="szakasz-fej"><h2>Így készül</h2><a href="<?php echo esc_url( home_url( '/rolunk/' ) ); ?>">A műhelyről</a></div>
	<ol class="lepesek"><li><h3>Szabás</h3><p>A sablon a bőr hibátlan részére kerül, kézzel vágjuk körbe.</p></li><li><h3>Vékonyítás</h3><p>A hajtásoknál elvékonyítjuk a bőrt, hogy szépen forduljon.</p></li><li><h3>Varrás</h3><p>Viaszolt cérnával, egyenletes öltésekkel fogjuk össze.</p></li><li><h3>Élfestés</h3><p>Az éleket csiszoljuk, festjük, majd fényesre dörzsöljük.</p></li></ol></section>
<section class="kiskepes"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/apro.jpg' ) ); ?>" width="1600" height="1000" loading="lazy" alt="Bőr pénztárcák, kártyatartó és öv olívazöld háttér előtt"></section>
<section class="szakasz keret"><div class="szakasz-fej"><h2>Pénztárcák és övek</h2><a href="<?php echo esc_url( $kat( 'penztarcak' ) ); ?>">Minden pénztárca</a></div><?php echo do_shortcode( '[products limit="4" columns="4" category="penztarcak,ovek" orderby="menu_order"]' ); ?></section>
<section class="monogram"><div class="keret"><div><h2>Monogrammal is kérheted</h2><p>A táskákba és pénztárcákba legfeljebb három betűt nyomunk. A termékoldalon írd be, a felárat azonnal látod. A monogramos darab egyedi, ezért nem küldhető vissza.</p></div><b aria-hidden="true">KA</b></div></section>
<?php while ( have_posts() ) { the_post(); if ( trim( get_the_content() ) ) { echo '<section class="szakasz keret lap-szoveg">'; the_content(); echo '</section>'; } } ?>
</main>
<?php get_footer(); ?>
