<?php
defined( 'ABSPATH' ) || exit;

add_action( 'acf/init', function () {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page( array(
			'page_title' => '网站设置',
			'menu_slug'  => 'likor-settings',
			'capability' => 'manage_options',
			'redirect'   => false,
		) );
	}
} );

function likor_option( $name ) {
	return function_exists( 'get_field' ) ? get_field( $name, 'option' ) : '';
}

function likor_success_url() {
	$id = absint( likor_option( 'success_page' ) );
	return $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id )
		? get_permalink( $id ) : home_url( '/submit-success/' );
}

function likor_is_success() {
	return is_page() && ( is_page_template( 'template-submit-success.php' ) || is_page( 'submit-success' )
		|| get_queried_object_id() === absint( likor_option( 'success_page' ) ) );
}

add_filter( 'template_include', function ( $path ) {
	return likor_is_success() ? get_theme_file_path( 'template-submit-success.php' ) : $path;
} );

add_filter( 'wp_robots', function ( $robots ) {
	if ( likor_is_success() ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
	}
	return $robots;
} );

// Core normally substitutes the site name for the static front page's title.
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_front_page() && is_page() && has_block( 'acf/drone-hero', get_queried_object_id() ) ) {
		$parts['title'] = get_post_field( 'post_title', get_queried_object_id() );
		unset( $parts['tagline'] );
	}
	return $parts;
} );

add_action( 'wp_head', function () {
	if ( is_page() ) {
		$description = get_post_meta( get_queried_object_id(), '_likor_description', true );
		if ( $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}
	}
} );

function likor_logo( $footer = false ) {
	$logo = likor_option( 'site_logo' );
	if ( $logo ) {
		printf( '<a href="%s">', esc_url( is_front_page() ? '#top' : home_url( '/' ) ) );
		likor_image( $logo, 'logo', '', array( 'loading' => $footer ? 'lazy' : 'eager' ) );
		echo '</a>';
	} elseif ( has_custom_logo() ) {
		the_custom_logo();
	} else {
		printf( '<a href="%s">%s</a>', esc_url( home_url( '/' ) ), esc_html( get_bloginfo( 'name' ) ) );
	}
}

function likor_contacts( $as_dd = false ) {
	$whatsapp = trim( (string) likor_option( 'company_whatsapp' ) );
	$phone    = trim( (string) likor_option( 'company_phone' ) );
	$email    = sanitize_email( likor_option( 'company_email' ) );
	$number   = preg_replace( '/^00/', '', preg_replace( '/\D/', '', $whatsapp ) );
	$tel      = preg_replace( '/\D/', '', $phone );
	$links    = array();
	if ( preg_match( '/^[1-9]\d{6,14}$/D', $number ) ) {
		$links[] = array( "https://wa.me/$number", 'phone', $whatsapp, ' target="_blank" rel="noopener noreferrer"' );
	}
	if ( $tel ) {
		$links[] = array( 'tel:' . ( '+' === $phone[0] ? '+' : '' ) . $tel, 'phone', $phone, '' );
	}
	if ( is_email( $email ) ) {
		$links[] = array( "mailto:$email", 'mail', $email, '' );
	}
	if ( ! $links ) {
		return;
	}
	if ( ! $as_dd ) {
		echo '<div class="contacts">';
	}
	foreach ( $links as list( $href, $icon, $text, $target ) ) {
		echo $as_dd ? '<dd>' : '';
		printf( '<a href="%s"%s>', esc_url( $href ), $target );
		likor_icon( $icon );
		echo esc_html( $text ) . '</a>';
		echo $as_dd ? '</dd>' : '';
	}
	if ( ! $as_dd ) {
		echo '</div>';
	}
}
