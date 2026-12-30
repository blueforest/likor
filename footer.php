<footer class="likor-footer">
	<div class="shell grid md:grid-cols-[2fr_1fr_1.4fr] gap-10">
		<div>
			<?php likor_logo( true ); ?>
			<?php if ( $address = likor_option( 'company_address' ) ) : ?>
				<address><?php echo nl2br( esc_html( $address ) ); ?></address>
			<?php endif; ?>
		</div>
		<dl>
			<dt><?php echo esc_html( likor_option( 'footer_products_title' ) ); ?></dt>
			<?php foreach ( likor_option( 'footer_links' ) ?: array() as $row ) : ?>
				<dd><?php likor_link( $row['link'], '', false ); ?></dd>
			<?php endforeach; ?>
			<?php foreach ( array( 'footer', 'footer_secondary' ) as $location ) : ?>
				<?php if ( has_nav_menu( $location ) ) : ?>
					<dd><?php likor_menu( $location ); ?></dd>
				<?php endif; ?>
			<?php endforeach; ?>
		</dl>
		<dl class="footer-contacts">
			<dt><?php echo esc_html( likor_option( 'footer_contact_title' ) ); ?></dt>
			<?php likor_contacts( true ); ?>
			<?php foreach ( likor_option( 'social_media' ) ?: array() as $item ) :
				$link = $item['link'];
				if ( empty( $link['url'] ) || ! esc_url( $link['url'] ) ) {
					continue;
				}
				?>
				<dd class="inline-block mt-5 mr-3">
					<a href="<?php echo esc_url( $link['url'] ); ?>" <?php if ( '_blank' === ( $link['target'] ?? '' ) ) echo 'target="_blank" rel="noopener noreferrer"'; ?>>
						<?php if ( $item['icon'] ) {
							likor_image( $item['icon'], 'size-6 object-contain', $item['name'] );
						} else {
							echo esc_html( $item['name'] );
						} ?>
					</a>
				</dd>
			<?php endforeach; ?>
		</dl>
	</div>
	<?php if ( $copyright = likor_option( 'copyright_text' ) ) : ?>
		<p class="shell mt-6"><?php echo esc_html( $copyright ); ?></p>
	<?php endif; ?>
</footer>
<?php get_template_part( 'template-parts/dialogs' ); ?>
<?php wp_footer(); ?>
</body>
</html>
