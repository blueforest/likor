<?php get_header(); ?>
<main id="main-content" class="site-wrap max-w-3xl py-12">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class(); ?>>
			<h1 class="mb-6 text-3xl font-bold"><?php the_title(); ?></h1>
			<?php if ( is_singular( 'post' ) ) : ?>
				<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php the_post_thumbnail( 'large', array( 'class' => 'my-6' ) ); ?>
			<?php endif; ?>
			<div class="richtext"><?php the_content(); ?></div>
			<?php wp_link_pages(); ?>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
