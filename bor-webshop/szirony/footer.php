<?php $o = function ( $s ) { $p = get_page_by_path( $s ); if ( $p && 'publish' === $p->post_status ) { echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>'; } }; ?>
<footer class="lab"><div class="keret">
	<div class="lab-racs">
		<div><p class="lab-jel"><?php bloginfo( 'name' ); ?></p><p><?php echo esc_html( szirony_mod( 'lab_szoveg' ) ); ?></p>
			<?php if ( function_exists( 'szirony_elallas_url' ) ) : ?><a class="elallas" href="<?php echo esc_url( szirony_elallas_url() ); ?>">Elállás a szerződéstől</a><?php endif; ?>
			<?php if ( function_exists( 'szirony_harmonizalt' ) ) { szirony_harmonizalt(); } ?></div>
		<div><h2>Bolt</h2><ul><?php if ( taxonomy_exists( 'product_cat' ) ) { foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0 ) ) as $t ) { echo '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>'; } } ?></ul></div>
		<div><h2>Segítség</h2><ul><?php foreach ( array( 'szallitas-es-fizetes', 'kapcsolat', 'rolunk' ) as $s ) { $o( $s ); } ?></ul></div>
		<div><h2>Jogi tudnivalók</h2><ul><?php foreach ( array( 'aszf', 'adatkezelesi-tajekoztato', 'suti-tajekoztato', 'impresszum' ) as $s ) { $o( $s ); } ?><li><button type="button" class="link" data-suti="nyit">Süti-beállítások</button></li></ul></div>
	</div>
	<p class="lab-also">© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?>. Az árak bruttó árak, az áfát tartalmazzák.</p>
</div></footer>
<?php wp_footer(); ?>
</body></html>
