<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inquiry-admin.php';

// The WP user may be logged in while testing the same public form.
add_action( 'wp_ajax_likor_submit_inquiry', 'likor_submit_inquiry' );
add_action( 'wp_ajax_nopriv_likor_submit_inquiry', 'likor_submit_inquiry' );

function likor_inquiry_error( $message, $status = 422 ) {
	wp_send_json_error( array( 'message' => $message ), $status );
}

function likor_inquiry_input( $key, $limit ) {
	$value = $_POST[ $key ] ?? '';
	if ( ! is_string( $value ) ) {
		likor_inquiry_error( 'Invalid form data. Please check your entries.' );
	}
	$value = trim( wp_unslash( $value ) );
	if ( strlen( $value ) > 4 * $limit || mb_strlen( $value, 'UTF-8' ) > $limit ) {
		likor_inquiry_error( 'One of the fields is too long. Please shorten your entry.' );
	}
	if ( 'details' !== $key && preg_match( '/[\r\n\0]/', $value ) ) {
		likor_inquiry_error( 'Please remove line breaks from single-line fields.' );
	}
	return $value;
}

function likor_inquiry_source() {
	$id  = likor_inquiry_input( 'source_id', 20 );
	$url = likor_inquiry_input( 'source_url', 4096 );
	$src = wp_parse_url( $url );
	$own = wp_parse_url( home_url( '/' ) );
	if ( ! ctype_digit( $id ) || ! (int) $id || 'page' !== get_post_type( (int) $id )
		|| 'publish' !== get_post_status( (int) $id )
		|| ! in_array( $src['scheme'] ?? '', array( 'http', 'https' ), true )
		|| strtolower( $src['host'] ?? '' ) !== strtolower( $own['host'] )
		|| ( $src['port'] ?? null ) !== ( $own['port'] ?? null )
		|| isset( $src['user'] ) || isset( $src['pass'] ) ) {
		likor_inquiry_error( 'Invalid source page. Please reload the page and try again.' );
	}

	// Keep attribution, not arbitrary query parameters, tokens or URL fragments.
	wp_parse_str( $src['query'] ?? '', $params );
	$tracking = array();
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid' ) as $name ) {
		$raw = $params[ $name ] ?? '';
		if ( ! is_string( $raw ) || mb_strlen( $raw, 'UTF-8' ) > 512 ) {
			likor_inquiry_error( 'Invalid campaign parameters. Please reopen the page.' );
		}
		$tracking[ $name ] = sanitize_text_field( $raw );
	}
	$permalink = get_permalink( (int) $id );
	$source    = add_query_arg( array_map( 'rawurlencode', array_filter( $tracking, 'strlen' ) ), $permalink );
	return array_merge( $tracking, array(
		'source_id'    => (int) $id,
		'source_title' => sanitize_text_field( get_the_title( (int) $id ) ),
		'source_url'   => esc_url_raw( $source, array( 'http', 'https' ) ),
	) );
}

function likor_inquiry_products() {
	$raw = likor_inquiry_input( 'motor_ids', 1050 );
	if ( '' === $raw ) {
		return array( 'motor_ids' => array(), 'motors' => '' );
	}
	if ( ! preg_match( '/^[1-9][0-9]{0,18}(?:,[1-9][0-9]{0,18}){0,49}$/D', $raw ) ) {
		likor_inquiry_error( 'Invalid motor selection. Please review your selection.' );
	}
	$ids    = array_values( array_unique( array_map( 'intval', explode( ',', $raw ) ) ) );
	$motors = get_posts( array(
		'post_type'      => 'drone_motor',
		'post_status'    => 'publish',
		'post__in'       => $ids,
		'orderby'        => 'post__in',
		'posts_per_page' => count( $ids ),
		'has_password'   => false,
	) );
	if ( count( $ids ) !== count( $motors ) ) {
		likor_inquiry_error( 'A selected motor is no longer available. Please refresh the catalog.' );
	}
	// Snapshot names and ratings so later product changes cannot rewrite the inquiry.
	$labels = array();
	foreach ( $motors as $motor ) {
		$kv       = get_post_meta( $motor->ID, 'motor_kv', true );
		$labels[] = sanitize_text_field( $motor->post_title ) . ( is_numeric( $kv ) ? ' · ' . $kv . ' KV' : '' );
	}
	return array( 'motor_ids' => $ids, 'motors' => implode( ', ', $labels ) );
}

/**
 * Reserve one rolling-window slot. A unique option_name makes INSERT atomic
 * across PHP workers, also on sites without a persistent object cache.
 * These non-autoloaded rows are used only via SQL; they contain no raw PII.
 */
function likor_inquiry_claim( $key, $ttl, $slots = 1 ) {
	global $wpdb;
	$prefix = '_likor_guard_' . wp_hash( $key ) . '_';
	$now    = time();
	for ( $i = 0; $i < $slots; ++$i ) {
		$name = $prefix . $i;
		$wpdb->query( $wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) <= %d",
			$name, $now
		) );
		$result = $wpdb->query( $wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %d, 'no')",
			$name, $now + $ttl
		) );
		if ( false === $result ) {
			return false;
		}
		if ( 1 === $result ) {
			return $name;
		}
	}
	return '';
}

add_action( 'wp_scheduled_delete', function () {
	global $wpdb;
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) <= %d",
		$wpdb->esc_like( '_likor_guard_' ) . '%', time()
	) );
} );

function likor_store_inquiry( $data ) {
	global $wpdb;
	// Avoid printing or logging SQL with customer details if a write fails.
	$previous = $wpdb->suppress_errors();
	try {
		$id = wp_insert_post( array(
			'post_type'      => 'drone_inquiry',
			'post_title'     => 'INQ-' . wp_date( 'Ymd' ) . '-' . wp_generate_password( 10, false, false ),
			'post_author'    => 0,
			'post_status'    => 'private',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		), true );
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		$data['status']      = 'pending';
		$data['notes']       = '';
		$data['mail_status'] = 'queued';
		foreach ( $data as $key => $value ) {
			if ( ! add_post_meta( $id, '_likor_' . $key, wp_slash( $value ), true ) ) {
				// Roll back only the incomplete post created in this request.
				wp_delete_post( $id, true );
				return 0;
			}
		}
		return $id;
	} finally {
		$wpdb->suppress_errors( $previous );
	}
}

function likor_submit_inquiry() {
	global $wpdb;
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		likor_inquiry_error( 'Please submit the form using POST.', 405 );
	}
	if ( ! is_string( $_POST['nonce'] ?? null ) || ! wp_verify_nonce( wp_unslash( $_POST['nonce'] ), 'likor_submit_inquiry' ) ) {
		likor_inquiry_error( 'Your form has expired. Please reload the page and try again.', 403 );
	}
	if ( '' !== ( $_POST['website'] ?? '' ) ) {
		likor_inquiry_error( 'Unable to submit this form.', 400 );
	}

	$email = likor_inquiry_input( 'email', 254 );
	$data  = array(
		'contact_person' => sanitize_text_field( likor_inquiry_input( 'contact_person', 100 ) ),
		'email'          => sanitize_email( $email ),
		'company_name'   => sanitize_text_field( likor_inquiry_input( 'company_name', 200 ) ),
		'country'        => sanitize_text_field( likor_inquiry_input( 'country', 100 ) ),
		'details'        => sanitize_textarea_field( likor_inquiry_input( 'details', 5000 ) ),
	);
	if ( '' === $data['contact_person'] || '' === $data['company_name'] || '' === $data['details'] ) {
		likor_inquiry_error( 'Please complete all required fields.' );
	}
	if ( $email !== $data['email'] || ! is_email( $data['email'] ) ) {
		likor_inquiry_error( 'Please enter a valid email address.' );
	}

	$failure = 'We could not save your inquiry. Please try again later.';
	$rate    = likor_inquiry_claim( 'ip:' . ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ), 10 * MINUTE_IN_SECONDS, 5 );
	if ( false === $rate ) {
		likor_inquiry_error( $failure, 503 );
	}
	if ( ! $rate ) {
		likor_inquiry_error( 'Too many submissions. Please try again in 10 minutes.', 429 );
	}

	$products = likor_inquiry_products();
	$source   = likor_inquiry_source();
	$ids      = $products['motor_ids'];
	sort( $ids, SORT_NUMERIC );
	$guard = likor_inquiry_claim( 'submission:' . wp_json_encode( array( $data, $ids ) ), 10 * MINUTE_IN_SECONDS );
	if ( false === $guard ) {
		likor_inquiry_error( $failure, 503 );
	}
	if ( ! $guard ) {
		likor_inquiry_error( 'This inquiry has already been submitted. Please do not submit it again.', 409 );
	}
	$id = likor_store_inquiry( array_merge( $data, $products, $source ) );
	if ( ! $id ) {
		$wpdb->delete( $wpdb->options, array( 'option_name' => $guard ) );
		$wpdb->delete( $wpdb->options, array( 'option_name' => $rate ) );
		likor_inquiry_error( $failure, 500 );
	}

	likor_queue_inquiry_mail( $id );
	wp_send_json_success( array(
		'redirect'   => likor_success_url(),
		'conversion' => wp_generate_uuid4(),
	) );
}

function likor_queue_inquiry_mail( $id ) {
	// Never pass personal information to the cron queue.
	try {
		$event = wp_schedule_single_event( time(), 'likor_notify_inquiry', array( (int) $id ), true );
		if ( true === $event || ( is_wp_error( $event ) && 'duplicate_event' === $event->get_error_code() ) ) {
			return;
		}
	} catch ( Throwable $e ) {
		// A scheduler/plugin error must not turn a saved inquiry into a failed submission.
	}
	update_post_meta( $id, '_likor_mail_status', 'failed', 'queued' );
}

function likor_inquiry_mail( $post ) {
	$to     = likor_option( 'notification_email' ) ?: likor_option( 'company_email' );
	$domain = preg_replace( '/^www\./i', '', wp_parse_url( home_url(), PHP_URL_HOST ) );
	$from   = 'wordpress@' . $domain;
	$reply  = get_post_meta( $post->ID, '_likor_email', true );
	foreach ( array( $to, $from, $reply ) as $address ) {
		if ( ! is_string( $address ) || preg_match( '/[\r\n]/', $address ) || ! is_email( $address ) ) {
			return false;
		}
	}
	$company = sanitize_text_field( get_post_meta( $post->ID, '_likor_company_name', true ) );
	$subject = 'New Drone Motor Inquiry – ' . $company;
	$lines   = array( 'Inquiry: ' . $post->post_title );
	$labels  = array(
		'contact_person' => 'Contact Person',
		'email'          => 'Email',
		'company_name'   => 'Company Name',
		'country'        => 'Country',
		'motors'         => 'Interested Motors',
		'details'        => 'Details',
		'source_url'     => 'Source URL',
	);
	foreach ( $labels as $key => $label ) {
		$value   = get_post_meta( $post->ID, '_likor_' . $key, true );
		$lines[] = $label . ': ' . ( '' !== $value ? $value : '—' );
	}
	$lines[] = 'Submitted At: ' . get_post_time( 'Y-m-d H:i:s T', false, $post );
	return wp_mail( $to, $subject, implode( "\n", $lines ), array(
		'From: ' . $from,
		'Reply-To: ' . $reply,
		'Content-Type: text/plain; charset=UTF-8',
	) );
}

function likor_notify_inquiry( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'drone_inquiry' !== $post->post_type || 'private' !== $post->post_status ) {
		return;
	}
	// Conditional update is the worker lock: only one queued -> sending winner.
	if ( ! update_post_meta( $id, '_likor_mail_status', 'sending', 'queued' ) ) {
		return;
	}
	$sent = false;
	try {
		$sent = likor_inquiry_mail( $post );
	} catch ( Throwable $e ) {
		// Do not log transport exceptions; they can contain customer addresses.
	}
	update_post_meta( $id, '_likor_mail_status', $sent ? 'sent' : 'failed', 'sending' );
}
add_action( 'likor_notify_inquiry', 'likor_notify_inquiry' );
