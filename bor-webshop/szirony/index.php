<?php get_header(); ?>
<main id="tartalom" class="keret lap"><?php if ( ! is_singular() ) { echo '<h1>' . esc_html( is_search() ? 'Keresés: ' . get_search_query() : wp_strip_all_tags( get_the_archive_title() ) ) . '</h1>'; }
if ( have_posts() ) { while ( have_posts() ) { the_post(); if ( is_singular() ) { the_title( '<h1>', '</h1>' ); echo '<div class="lap-szoveg">'; the_content(); echo '</div>'; } else { echo '<article class="lap-szoveg"><h2><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h2>'; the_excerpt(); echo '</article>'; } } the_posts_pagination(); } else { echo '<p>Nincs találat.</p>'; } ?></main>
<?php get_footer(); ?>
