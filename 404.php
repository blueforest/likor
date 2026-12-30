<?php get_header(); ?>
<main id="main-content" class="site-wrap py-20 text-center">
	<h1 class="mb-6 text-3xl font-bold"><?php esc_html_e( '404 — Page not found', 'likor' ); ?></h1>
	<a class="underline" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'likor' ); ?></a>
</main>
<?php get_footer(); ?>
