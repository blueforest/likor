<?php get_header(); ?>
<main id="main-content" class="site-wrap py-12">
	<h1 class="mb-6 text-3xl font-bold"><?php single_cat_title(); ?></h1>
	<?php the_archive_description( '<div class="richtext mb-8">', '</div>' ); ?>
	<?php get_template_part( 'template-parts/blog/list' ); ?>
</main>
<?php get_footer(); ?>
