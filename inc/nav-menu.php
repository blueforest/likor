<?php
defined( 'ABSPATH' ) || exit;

function likor_register_menus() {
	register_nav_menus( array(
		'header'           => __( 'Primary Menu', 'likor' ),
		'utility'          => __( 'Utility Menu', 'likor' ),
		'footer'           => __( 'Footer Menu – Column 1', 'likor' ),
		'footer_secondary' => __( 'Footer Menu – Column 2', 'likor' ),
	) );
}
add_action( 'after_setup_theme', 'likor_register_menus' );

function likor_menu( $location ) {
	if ( ! has_nav_menu( $location ) ) {
		return;
	}

	$locations = get_registered_nav_menus();
	wp_nav_menu( array(
		'theme_location'       => $location,
		'container'            => 'nav',
		'container_aria_label' => $locations[ $location ],
		'menu_class'           => 'likor-menu',
		'fallback_cb'          => false,
	) );
}
