<?php get_header(); ?>
<main id="main-content">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
		wp_link_pages();
	}
	?>
</main>
<?php get_footer(); ?>
