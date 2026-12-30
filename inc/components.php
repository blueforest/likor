<?php
defined( 'ABSPATH' ) || exit;

function likor_section( $block, $slug, $classes = '', $default = 'white' ) {
	static $used = array();
	likor_block_assets( $slug );
	$base = sanitize_title( $block['anchor'] ?? '' ) ?: $slug;
	$id   = $base;
	for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
		$id = "$base-$i";
	}
	$used[ $id ] = true;
	$bg = ( get_field( 'background_color' ) ?: $default ) === 'warm' ? 'bg-warm' : 'bg-white';
	printf( '<section id="%s" class="%s">', esc_attr( $id ), esc_attr( "likor-section likor-$slug $classes $bg " . ( $block['className'] ?? '' ) ) );
}

function likor_kicker() {
	$text = get_field( 'kicker' );
	if ( $text ) {
		echo '<div class="kicker">' . esc_html( $text ) . '</div>';
	}
}

function likor_heading( $level = 'h2' ) {
	static $has_h1 = false;
	$title = get_field( 'section_title' );
	$mark  = get_field( 'highlight' );
	if ( ! $title && ! $mark ) {
		return;
	}
	$tag = 'h1' === $level && ! $has_h1 ? 'h1' : 'h2';
	$has_h1 = $has_h1 || 'h1' === $tag;
	printf( '<%s>%s', $tag, nl2br( esc_html( $title ) ) );
	if ( $mark ) {
		echo '<span>' . esc_html( $mark ) . '</span>';
	}
	echo "</$tag>";
}

function likor_rich_html( $content ) {
	// Keep the editor's text formatting, but not embedded media, scripts or extra headings.
	$allowed = array_fill_keys( array( 'p', 'strong', 'em', 'b', 'i', 'br', 'ul', 'ol', 'li', 'u', 's', 'blockquote', 'sub', 'sup' ), array() );
	$allowed['a'] = array( 'href' => true, 'title' => true, 'target' => true, 'rel' => true );
	return wp_kses( (string) $content, $allowed );
}

function likor_rich( $html, $classes = '' ) {
	if ( trim( (string) $html ) !== '' ) {
		printf( '<div class="likor-rich %s">%s</div>', esc_attr( $classes ), likor_rich_html( $html ) );
	}
}

function likor_image( $id, $class = '', $alt = '', $attrs = array() ) {
	if ( ! $id ) {
		return;
	}
	$attrs += array( 'class' => $class, 'loading' => 'lazy', 'decoding' => 'async' );
	if ( $alt !== '' ) {
		$attrs['alt'] = $alt;
	}
	if ( 'high' === ( $attrs['fetchpriority'] ?? '' ) ) {
		$attrs['loading'] = 'eager';
	}
	// WordPress omits empty boolean attributes in some versions.
	if ( ! empty( $attrs['hidden'] ) ) {
		$attrs['hidden'] = 'hidden';
	}
	echo wp_get_attachment_image( (int) $id, 'full', false, $attrs );
}

function likor_icon( $name ) {
	$paths = array(
		'arrow' => 'M3 12h17m-7-7 7 7-7 7',
		'grid'  => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
		'list'  => 'M3 5h1m4 0h13M3 12h1m4 0h13M3 19h1m4 0h13',
		'menu'  => 'M2 5h20M2 12h20M2 19h20',
		'close' => 'M5 5l14 14M5 19 19 5',
		'phone' => 'M7 3H4a2 2 0 0 0-2 2C3 14 10 21 19 22a2 2 0 0 0 2-2v-3l-5-2-2 2c-3-1-6-4-7-7l2-2z',
		'mail'  => 'M5 4h14a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3zM3 6l9 7 9-7',
		'check' => 'M4 12l5 5L20 6',
	);
	if ( isset( $paths[ $name ] ) ) {
		printf( '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="%s"/></svg>', esc_attr( $paths[ $name ] ) );
	}
}

function likor_link( $link, $classes = '', $arrow = true ) {
	if ( empty( $link['url'] ) || empty( $link['title'] ) ) {
		return;
	}
	$url = $link['url'];
	if ( '#' === $url[0] && ! is_front_page() && ! is_admin() && ! doing_filter( 'the_content' ) ) {
		$url = home_url( '/' ) . $url;
	}
	$url = esc_url( $url );
	if ( ! $url ) {
		return;
	}
	printf( '<a class="%s" href="%s"%s>%s', esc_attr( $classes ), $url,
		'_blank' === ( $link['target'] ?? '' ) ? ' target="_blank" rel="noopener noreferrer"' : '', esc_html( $link['title'] ) );
	if ( $arrow ) {
		likor_icon( 'arrow' );
	}
	echo '</a>';
}

function likor_video_button( $url, $label ) {
	$parts = wp_parse_url( (string) $url );
	if ( ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'https', 'http' ), true ) || isset( $parts['user'] ) ) {
		return;
	}
	$host = strtolower( $parts['host'] ?? '' );
	$path = trim( $parts['path'] ?? '', '/' );
	$short = false;
	if ( 'youtu.be' === $host ) {
		$id = $path;
	} elseif ( in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com' ), true ) ) {
		if ( 'watch' === $path ) {
			parse_str( $parts['query'] ?? '', $query );
			$id = $query['v'] ?? '';
		} elseif ( preg_match( '~^(shorts|embed)/([^/]+)$~', $path, $m ) ) {
			$id = $m[2];
			$short = 'shorts' === $m[1];
		}
	}
	if ( ! isset( $id ) || ! is_string( $id ) || ! preg_match( '/^[a-zA-Z0-9_-]{11}$/D', $id ) ) {
		return;
	}
	if ( ! wp_script_is( 'likor-video' ) ) {
		likor_block_assets( 'video' );
	}
	printf( '<button type="button" class="video-play" aria-label="%s" aria-haspopup="dialog" data-video-id="%s" data-short="%d"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 4v16l13-8z"/></svg></button>', esc_attr( $label ), esc_attr( $id ), $short );
}

function likor_motor_json( $motors ) {
	static $sent = array();
	$data = array();
	foreach ( $motors as $motor ) {
		if ( empty( $motor['id'] ) || isset( $sent[ $motor['id'] ] ) ) {
			continue;
		}
		$sent[ $motor['id'] ] = true;
		$motor['description'] = likor_rich_html( $motor['description'] ?? '' );
		$data[] = $motor;
	}
	if ( $data ) {
		echo '<script type="application/json" class="likor-motors">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
	}
}
