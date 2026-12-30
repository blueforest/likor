<?php
defined( 'ABSPATH' ) || exit;

function likor_block_names() {
	static $names;
	if ( isset( $names ) ) {
		return $names;
	}
	$names = array();
	foreach ( glob( get_template_directory() . '/blocks/*/block.json' ) as $file ) {
		$metadata = wp_json_file_decode( $file );
		if ( ! $metadata || ( isset( $metadata->acf ) && ! function_exists( 'acf_register_block_type' ) ) ) {
			continue;
		}
		$names[ dirname( $file ) ] = $metadata->name;
	}
	return $names;
}

function likor_register_blocks() {
	foreach ( likor_block_names() as $dir => $name ) {
		register_block_type( $dir );
	}
}
add_action( 'init', 'likor_register_blocks', 20 );
add_filter( 'block_categories_all', function ( $categories ) {
	array_unshift( $categories, array( 'slug' => 'likor', 'title' => 'LIKOR 落地页' ) );
	return $categories;
} );

// Enqueue from the rendered instance, including blocks nested inside synced patterns.
function likor_block_assets( $slug ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	wp_enqueue_style( 'likor-landing' );
	$scripts = array(
		'hero'         => array( 'motors' ),
		'catalog'      => array( 'motors' ),
		'video'        => array( 'video' ),
		'applications' => array( 'applications' ),
		'quote'        => array( 'inquiry' ),
		'success'      => array( 'success' ),
	);
	foreach ( $scripts[ $slug ] ?? array() as $name ) {
		$path = "assets/js/$name.js";
		wp_enqueue_script( "likor-$name", get_theme_file_uri( $path ), array( 'likor-main' ), filemtime( get_theme_file_path( $path ) ), true );
	}
}
