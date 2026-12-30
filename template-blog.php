<?php
/**
 * Template Name: Blog
 */

get_header();
?>
<main id="main-content" class="site-wrap py-12">
	<h1 class="mb-8 text-3xl font-bold"><?php the_title(); ?></h1>
	<?php get_template_part( 'template-parts/blog/list', null, array( 'query' => likor_blog_query() ) ); ?>
</main>
<?php get_footer(); ?>
