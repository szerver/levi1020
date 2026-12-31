<?php get_header(); ?>
<main id="tartalom" class="keret lap"><?php while ( have_posts() ) : the_post(); ?><h1><?php the_title(); ?></h1><div class="lap-szoveg"><?php the_content(); ?></div><?php endwhile; ?></main>
<?php get_footer(); ?>
