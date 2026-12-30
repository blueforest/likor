<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/nav-menu.php';
require_once __DIR__ . '/inc/block-settings.php';
require_once __DIR__ . '/inc/blog.php';
require_once __DIR__ . '/inc/global-options.php';
require_once __DIR__ . '/inc/svg.php';
require_once __DIR__ . '/inc/components.php';
require_once __DIR__ . '/inc/post-types.php';
require_once __DIR__ . '/inc/motor-functions.php';
require_once __DIR__ . '/inc/inquiry-handler.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/inc/migrate.php';
}

function likor_setup() {
	load_theme_textdomain( 'likor', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/app.min.css', 'assets/css/landing.min.css' ) );

	// Remove discovery tags without disabling the underlying endpoints.
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 4 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );
	remove_action( 'wp_head', 'rest_output_link_wp_head' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );

	// Use native emoji on the front end only.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
add_action( 'after_setup_theme', 'likor_setup' );

function likor_enqueue_assets() {
	$css = 'assets/css/app.min.css';
	$js  = 'assets/js/main.js';
	wp_enqueue_style( 'likor-app', get_theme_file_uri( $css ), array(), filemtime( get_theme_file_path( $css ) ) );
	wp_enqueue_script( 'likor-main', get_theme_file_uri( $js ), array(), filemtime( get_theme_file_path( $js ) ), true );
	$landing = 'assets/css/landing.min.css';
	wp_register_style( 'likor-landing', get_theme_file_uri( $landing ), array( 'likor-app' ), filemtime( get_theme_file_path( $landing ) ) );
	if ( is_singular() ) {
		foreach ( likor_block_names() as $name ) {
			if ( has_block( $name ) ) {
				wp_enqueue_style( 'likor-landing' );
				break;
			}
		}
	}

	$icons = 'assets/iconfont/font/iconfont.css';
	if ( is_file( get_theme_file_path( $icons ) ) ) {
		wp_enqueue_style( 'likor-iconfont', get_theme_file_uri( $icons ), array(), filemtime( get_theme_file_path( $icons ) ) );
	}
}
add_action( 'wp_enqueue_scripts', 'likor_enqueue_assets' );

function likor_trim_landing_styles() {
	$landing_home = is_front_page() && is_page() && wp_style_is( 'likor-landing', 'enqueued' );
	if ( ! $landing_home && ! likor_is_success() ) {
		return;
	}

	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );

	// With on-demand styles, WordPress fills a head placeholder from wp_footer.
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	wp_dequeue_style( 'wp-global-styles-placeholder' );
}
add_action( 'wp_enqueue_scripts', 'likor_trim_landing_styles', 100 );
