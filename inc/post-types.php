<?php
defined( 'ABSPATH' ) || exit;

function likor_register_motors() {
	register_post_type( 'drone_motor', array(
		'labels' => array(
			'name'               => '电机产品',
			'singular_name'      => '电机',
			'all_items'          => '所有电机',
			'add_new'            => '添加电机',
			'add_new_item'       => '添加电机',
			'edit_item'          => '编辑电机',
			'new_item'           => '新电机',
			'search_items'       => '搜索电机型号',
			'not_found'          => '没有找到电机',
			'not_found_in_trash' => '回收站中没有电机',
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_rest'        => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => false,
		'menu_icon'           => 'dashicons-admin-tools',
		'supports'            => array( 'title', 'page-attributes' ),
		'taxonomies'          => array( 'motor_category' ),
	) );

	register_taxonomy( 'motor_category', 'drone_motor', array(
		'labels' => array(
			'name'          => '产品分类',
			'singular_name' => '产品分类',
			'all_items'     => '所有产品分类',
			'edit_item'     => '编辑产品分类',
			'add_new_item'  => '添加产品分类',
			'search_items'  => '搜索产品分类',
		),
		'public'            => false,
		'hierarchical'      => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
}
add_action( 'init', 'likor_register_motors', 5 );

function likor_motor_title_hint( $title, $post ) {
	return 'drone_motor' === $post->post_type ? '请输入电机型号（无需填写 KV）' : $title;
}
add_filter( 'enter_title_here', 'likor_motor_title_hint', 10, 2 );

function likor_motor_columns( $columns ) {
	// Keep the native title column for WordPress edit, quick edit and trash actions.
	return array(
		'cb'                      => $columns['cb'],
		'motor_image'             => '缩略图',
		'title'                   => '产品型号',
		'motor_kv'                => 'KV',
		'motor_battery'           => '电池规格',
		'motor_weight'            => '重量 (g)',
		'motor_peak_thrust'       => '最大拉力 (gf)',
		'taxonomy-motor_category' => '产品分类',
		'motor_video'             => '视频',
		'motor_status'            => '发布状态',
	) + $columns;
}
add_filter( 'manage_drone_motor_posts_columns', 'likor_motor_columns' );

function likor_motor_column_value( $column, $id ) {
	switch ( $column ) {
		case 'motor_image':
			$image = (int) get_post_meta( $id, 'motor_image', true );
			echo $image ? wp_get_attachment_image( $image, array( 56, 56 ) ) : '—';
			break;
		case 'motor_kv':
		case 'motor_battery':
		case 'motor_weight':
		case 'motor_peak_thrust':
			$value = get_post_meta( $id, $column, true );
			echo '' === $value ? '—' : esc_html( $value );
			break;
		case 'motor_video':
			echo get_post_meta( $id, 'motor_video', true ) ? '已配置' : '未配置';
			break;
		case 'motor_status':
			$status = get_post_status_object( get_post_status( $id ) );
			echo $status ? esc_html( $status->label ) : '—';
			break;
	}
}
add_action( 'manage_drone_motor_posts_custom_column', 'likor_motor_column_value', 10, 2 );

function likor_motor_sort_columns( $columns ) {
	foreach ( array( 'motor_kv', 'motor_weight', 'motor_peak_thrust' ) as $key ) {
		$columns[ $key ] = $key;
	}
	return $columns;
}
add_filter( 'manage_edit-drone_motor_sortable_columns', 'likor_motor_sort_columns' );

function likor_motor_admin_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'drone_motor' !== $query->get( 'post_type' ) ) {
		return;
	}
	$query->set( 'search_columns', array( 'post_title' ) );
	$key = $query->get( 'orderby' );
	if ( in_array( $key, likor_motor_sort_columns( array() ), true ) ) {
		// An ordinary meta_key join drops drafts that do not yet have this value.
		$query->set( 'meta_query', array(
			'relation' => 'OR',
			'number'   => array( 'key' => $key, 'compare' => 'EXISTS', 'type' => 'DECIMAL(20,6)' ),
			array( 'key' => $key, 'compare' => 'NOT EXISTS' ),
		) );
		$query->set( 'orderby', 'number' );
	}
}
add_action( 'pre_get_posts', 'likor_motor_admin_query' );

function likor_motor_category_filter( $post_type ) {
	if ( 'drone_motor' !== $post_type ) {
		return;
	}
	wp_dropdown_categories( array(
		'taxonomy'        => 'motor_category',
		'name'            => 'motor_category',
		'value_field'     => 'slug',
		'selected'        => get_query_var( 'motor_category' ),
		'show_option_all' => '所有产品分类',
		'hide_empty'      => false,
		'hierarchical'    => true,
	) );

	global $wp_query;
	likor_prime_motor_media( wp_list_pluck( $wp_query->posts, 'ID' ) );
}
add_action( 'restrict_manage_posts', 'likor_motor_category_filter' );

function likor_motor_choice_label( $title, $post ) {
	if ( 'drone_motor' !== $post->post_type ) {
		return $title;
	}
	$kv = get_post_meta( $post->ID, 'motor_kv', true );
	return is_numeric( $kv ) ? $title . ' · ' . (float) $kv . ' KV' : $title;
}
add_filter( 'acf/fields/post_object/result', 'likor_motor_choice_label', 10, 2 );
add_filter( 'acf/fields/relationship/result', 'likor_motor_choice_label', 10, 2 );
