<article <?php post_class(); ?>>
	<a class="block hover:underline" href="<?php the_permalink(); ?>">
		<?php the_post_thumbnail( 'medium_large', array( 'class' => 'mb-4 aspect-video w-full object-cover' ) ); ?>
		<h2 class="text-xl font-semibold"><?php echo esc_html( get_the_title() ?: __( 'Untitled', 'likor' ) ); ?></h2>
	</a>
	<div class="mt-3 text-sm leading-relaxed"><?php the_excerpt(); ?></div>
</article>
