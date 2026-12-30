<?php
if ( is_singular() ) {
	get_template_part( 'single', 'post' );
	return;
}

get_header();
?>
<main id="main-content" class="site-wrap py-12">
	<?php if ( is_archive() ) : ?>
		<?php the_archive_title( '<h1 class="mb-8 text-3xl font-bold">', '</h1>' ); ?>
	<?php elseif ( is_home() && ! is_front_page() ) : ?>
		<h1 class="mb-8 text-3xl font-bold"><?php single_post_title(); ?></h1>
	<?php else : ?>
		<h1 class="sr-only"><?php bloginfo( 'name' ); ?></h1>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/blog/list' ); ?>
</main>
<?php get_footer(); ?>
