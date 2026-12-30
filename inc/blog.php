<?php
defined( 'ABSPATH' ) || exit;

function likor_blog_query() {
	return new WP_Query( array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'paged'               => max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ),
	) );
}
