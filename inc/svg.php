<?php
defined( 'ABSPATH' ) || exit;

/**
 * Rebuild static, path-based logos only. No stylesheets, external references,
 * entities, animation, foreign markup, comments or processing instructions.
 */
function likor_sanitize_svg( $xml ) {
	if ( ! is_string( $xml ) || ! $xml || strlen( $xml ) > 524288 || ! class_exists( 'DOMDocument' )
		|| preg_match( '/<!DOCTYPE|<!ENTITY|\x00/i', $xml ) ) {
		return '';
	}
	$source = new DOMDocument();
	$ns     = 'http://www.w3.org/2000/svg';
	if ( ! @$source->loadXML( $xml, LIBXML_NONET ) || $source->doctype
		|| 'svg' !== $source->documentElement->tagName || $source->documentElement->namespaceURI !== $ns ) {
		return '';
	}
	$clean = new DOMDocument();
	$root  = $clean->appendChild( $clean->createElementNS( $ns, 'svg' ) );
	$shapes = array( 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polygon', 'polyline', 'title', 'desc' );
	$attrs = array( 'viewBox', 'width', 'height', 'preserveAspectRatio', 'd', 'points', 'transform', 'x', 'y', 'cx', 'cy', 'r', 'rx', 'ry', 'x1', 'x2', 'y1', 'y2', 'opacity', 'fill-opacity', 'fill-rule', 'stroke-opacity', 'stroke-linejoin', 'stroke-linecap', 'stroke-width', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-miterlimit' );
	$copy = static function ( $from, $to ) use ( &$copy, $clean, $ns, $shapes, $attrs ) {
		foreach ( $from->attributes as $attr ) {
			if ( $attr->namespaceURI ) {
				continue;
			}
			if ( in_array( $attr->name, array( 'fill', 'stroke' ), true ) ) {
				if ( ! preg_match( '/^(?:#[a-f0-9]{3,8}|[a-z]+|rgba?\([0-9., %]+\))$/iD', $attr->value ) ) {
					continue;
				}
			} elseif ( ! in_array( $attr->name, $attrs, true ) || ! preg_match( '/^[a-z0-9.,%+()\s-]+$/iD', $attr->value ) ) {
				continue;
			}
			$to->setAttribute( $attr->name, $attr->value );
		}
		foreach ( $from->childNodes as $child ) {
			if ( $child instanceof DOMElement && $child->namespaceURI === $ns && in_array( $child->tagName, $shapes, true ) ) {
				$next = $to->appendChild( $clean->createElementNS( $ns, $child->tagName ) );
				if ( in_array( $child->tagName, array( 'title', 'desc' ), true ) ) {
					$next->appendChild( $clean->createTextNode( $child->textContent ) );
				} else {
					$copy( $child, $next );
				}
			}
		}
	};
	$copy( $source->documentElement, $root );
	return $root->hasChildNodes() ? $clean->saveXML( $root ) : '';
}

add_filter( 'upload_mimes', function ( $mimes ) {
	if ( current_user_can( 'manage_options' ) && current_user_can( 'upload_files' ) ) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
} );

function likor_filter_svg( $file ) {
	if ( 'svg' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) || ! empty( $file['error'] ) ) {
		return $file;
	}
	$path = $file['tmp_name'];
	$xml = current_user_can( 'manage_options' ) && current_user_can( 'upload_files' ) && is_file( $path ) && filesize( $path ) <= 524288
		? likor_sanitize_svg( file_get_contents( $path ) ) : '';
	if ( ! $xml || strlen( $xml ) !== file_put_contents( $path, $xml ) ) {
		$file['error'] = '仅管理员可上传 512 KB 以内的静态 SVG 图形。请先将文字转换为路径。';
	}
	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'likor_filter_svg' );
add_filter( 'wp_handle_sideload_prefilter', 'likor_filter_svg' );
