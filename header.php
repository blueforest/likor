<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php
	// wp_head() outputs the native Site Icon, including the Customizer preview.
	if ( ! has_site_icon() && ! is_customize_preview() && has_custom_logo() ) {
		$icon_url = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		if ( $icon_url ) {
			printf( '<link rel="icon" href="%s">' . "\n", esc_url( $icon_url ) );
		}
	}
	?>
	<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="sr-only focus:not-sr-only" href="#main-content"><?php esc_html_e( 'Skip to content', 'likor' ); ?></a>
<header class="likor-header">
	<div class="shell flex items-center justify-between">
		<?php likor_logo(); ?>
		<?php $links = likor_option( 'header_links' ); ?>
		<?php if ( $links || has_nav_menu( 'header' ) || has_nav_menu( 'utility' ) ) : ?>
			<div id="site-menus" role="navigation" aria-label="Main">
				<?php foreach ( $links ?: array() as $row ) {
					likor_link( $row['link'], '', false );
				} ?>
				<?php likor_menu( 'header' ); ?>
				<?php likor_menu( 'utility' ); ?>
			</div>
		<?php endif; ?>
		<div class="flex items-center gap-3">
			<?php likor_link( likor_option( 'header_button' ), 'btn red' ); ?>
			<?php if ( $links || has_nav_menu( 'header' ) || has_nav_menu( 'utility' ) ) : ?>
				<button type="button" id="toggle" aria-controls="site-menus" aria-expanded="false" aria-label="Navigation"><?php likor_icon( 'menu' ); ?></button>
			<?php endif; ?>
		</div>
	</div>
</header>
