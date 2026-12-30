<?php get_header(); ?>
<main id="main-content" class="site-wrap py-12">
	<h1 class="mb-8 text-3xl font-bold">
		<?php
		/* translators: %s: Search query. */
		printf( esc_html__( 'Search results for “%s”', 'likor' ), get_search_query() );
		?>
	</h1>
	<?php get_template_part( 'template-parts/blog/list' ); ?>
</main>
<?php get_footer(); ?>
