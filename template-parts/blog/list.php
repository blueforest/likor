<?php
$likor_query = $args['query'] ?? $GLOBALS['wp_query'];
if ( ! $likor_query->have_posts() ) {
	echo '<p>' . esc_html__( 'Nothing found.', 'likor' ) . '</p>';
	return;
}
?>
<div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
	<?php
	while ( $likor_query->have_posts() ) {
		$likor_query->the_post();
		get_template_part( 'template-parts/blog/card' );
	}
	if ( isset( $args['query'] ) ) {
		wp_reset_postdata();
	}
	?>
</div>
<?php if ( $likor_query->max_num_pages > 1 ) : ?>
	<nav class="mt-10 flex flex-wrap gap-4" aria-label="<?php esc_attr_e( 'Pagination', 'likor' ); ?>">
		<?php
		echo wp_kses_post( paginate_links( array(
			'current' => max( 1, (int) $likor_query->get( 'paged' ) ),
			'total'   => $likor_query->max_num_pages,
		) ) );
		?>
	</nav>
<?php endif; ?>
