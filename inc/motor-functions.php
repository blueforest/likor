<?php
defined( 'ABSPATH' ) || exit;

/** Prime attachments in one batch, including their alt text and responsive sizes. */
function likor_prime_motor_media( $ids, $attachments = array() ) {
	foreach ( $ids as $id ) {
		$attachments[] = get_post_meta( $id, 'motor_image', true );
		$attachments[] = get_post_meta( $id, 'motor_pdf', true );
	}
	$attachments = wp_parse_id_list( array_filter( $attachments ) );
	if ( $attachments ) {
		_prime_post_caches( $attachments, false, true );
	}
}

/** Missing numbers stay null so sorting and display never confuse them with zero. */
function likor_motor_number( $id, $field ) {
	$value = get_post_meta( $id, $field, true );
	return is_numeric( $value ) ? (float) $value : null;
}

/** Public view model shared by the cards, Hero, dialogs and inquiry selection. */
function get_drone_motor_data( $post_id ) {
	static $cache = array();
	$id   = absint( $post_id );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'drone_motor' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return null;
	}
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}

	$image = absint( get_post_meta( $id, 'motor_image', true ) );
	$pdf   = absint( get_post_meta( $id, 'motor_pdf', true ) );
	$extra = array();
	$rows  = function_exists( 'get_field' ) ? get_field( 'field_likor_motor_extra_specs', $id ) : array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$name  = trim( $row['name'] ?? '' );
		$value = trim( $row['value'] ?? '' );
		if ( '' !== $name && '' !== $value ) {
			$extra[] = array( 'name' => $name, 'value' => $value, 'unit' => trim( $row['unit'] ?? '' ) );
		}
	}
	if ( $image && ! wp_attachment_is_image( $image ) ) {
		$image = 0;
	}
	$cache[ $id ] = array(
		'id'          => $id,
		'model'       => $post->post_title,
		'kv'          => likor_motor_number( $id, 'motor_kv' ),
		'battery'     => get_post_meta( $id, 'motor_battery', true ),
		'propeller'   => get_post_meta( $id, 'motor_propeller', true ),
		'weight'      => likor_motor_number( $id, 'motor_weight' ),
		'peakThrust'  => likor_motor_number( $id, 'motor_peak_thrust' ),
		'esc'         => get_post_meta( $id, 'motor_esc', true ),
		'imageId'     => $image,
		'image'       => $image ? (string) wp_get_attachment_image_url( $image, 'large' ) : '',
		'srcset'      => $image ? (string) wp_get_attachment_image_srcset( $image, 'large' ) : '',
		'imageAlt'    => $image ? get_post_meta( $image, '_wp_attachment_image_alt', true ) : '',
		'video'       => esc_url_raw( get_post_meta( $id, 'motor_video', true ), array( 'https', 'http' ) ),
		'pdf'         => $pdf && 'application/pdf' === get_post_mime_type( $pdf ) ? esc_url_raw( wp_get_attachment_url( $pdf ) ) : '',
		'note'        => get_post_meta( $id, 'motor_note', true ),
		'photoNote'   => get_post_meta( $id, 'motor_photo_note', true ),
		'description' => wp_kses_post( wpautop( get_post_meta( $id, 'motor_description', true ) ) ),
		'extraSpecs'  => $extra,
	);
	return $cache[ $id ];
}

/** Query each selection once. An empty manual/category selection must never fall through to all. */
function likor_get_motors( $source, $selection = array(), $attachments = array() ) {
	$args = array(
		'post_type'              => 'drone_motor',
		'post_status'            => 'publish',
		'has_password'           => false,
		'posts_per_page'         => -1,
		'orderby'                => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
		'update_post_term_cache' => false,
	);
	if ( 'all' !== $source ) {
		$ids = array_filter( wp_parse_id_list( $selection ) );
		if ( ! $ids ) {
			// The Hero can still have certification images without a carousel.
			likor_prime_motor_media( array(), $attachments );
			return array();
		}
		if ( 'manual' === $source ) {
			$args['post__in'] = $ids;
			$args['orderby']  = 'post__in';
		} elseif ( 'category' === $source ) {
			$args['tax_query'] = array(
				array( 'taxonomy' => 'motor_category', 'field' => 'term_id', 'terms' => $ids ),
			);
		} else {
			return array();
		}
	}
	$ids = wp_list_pluck( get_posts( $args ), 'ID' );
	likor_prime_motor_media( $ids, $attachments );
	return array_values( array_filter( array_map( 'get_drone_motor_data', $ids ) ) );
}

/** Match the browser's sort directions and retain the editor's order for ties. */
function likor_sort_motors( &$motors, $sort, $positions ) {
	$keys = array( 'model' => 'model', 'peak' => 'peakThrust', 'weight' => 'weight', 'kv' => 'kv' );
	if ( ! isset( $keys[ $sort ] ) ) {
		return;
	}
	$key = $keys[ $sort ];
	usort( $motors, static function ( $a, $b ) use ( $key, $positions ) {
		if ( null === $a[ $key ] || null === $b[ $key ] ) {
			$order = (int) is_null( $a[ $key ] ) <=> (int) is_null( $b[ $key ] );
		} elseif ( 'model' === $key ) {
			$order = strcasecmp( $a[ $key ], $b[ $key ] );
		} elseif ( 'peakThrust' === $key ) {
			$order = $b[ $key ] <=> $a[ $key ];
		} else {
			$order = $a[ $key ] <=> $b[ $key ];
		}
		return $order ?: ( $positions[ $a['id'] ] <=> $positions[ $b['id'] ] );
	} );
}

function likor_motor_card_specs( $motor ) {
	return array(
		'Battery'     => '' !== $motor['battery'] ? $motor['battery'] : '—',
		'Propeller'   => '' !== $motor['propeller'] ? $motor['propeller'] : '—',
		'Weight'      => null !== $motor['weight'] ? $motor['weight'] . ' g' : '—',
		'Peak thrust' => null !== $motor['peakThrust'] ? number_format( $motor['peakThrust'] / 1000, 2, '.', '' ) . ' kgf' : '—',
	);
}
