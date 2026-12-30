<?php
defined( 'ABSPATH' ) || exit;

// Effective immediately, including when deployed to an already active theme.
// Other users/roles must be explicitly granted manage_drone_inquiries.
add_filter( 'user_has_cap', function ( $caps, $required, $args, $user ) {
	if ( in_array( 'administrator', $user->roles, true ) && ! isset( $caps['manage_drone_inquiries'] ) ) {
		$caps['manage_drone_inquiries'] = true;
	}
	return $caps;
}, 10, 4 );

add_action( 'init', function () {
	$caps = array_fill_keys( array(
		'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
		'delete_posts', 'delete_others_posts', 'read_private_posts', 'edit_private_posts',
		'delete_private_posts', 'edit_published_posts', 'delete_published_posts', 'read',
	), 'manage_drone_inquiries' );
	$caps['create_posts']  = 'do_not_allow';
	$caps['publish_posts'] = 'do_not_allow';
	register_post_type( 'drone_inquiry', array(
		'labels'              => array(
			'name'          => '询盘管理',
			'singular_name' => '询盘',
			'all_items'     => '所有询盘',
			'edit_item'     => '查看与跟进询盘',
			'search_items'  => '搜索联系人、邮箱或公司',
			'not_found'     => '未找到询盘',
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'has_archive'         => false,
		'show_ui'             => true,
		'show_in_rest'        => false,
		'show_in_nav_menus'   => false,
		'show_in_admin_bar'   => false,
		'can_export'          => false,
		'query_var'           => false,
		'rewrite'             => false,
		'supports'            => false,
		'menu_icon'           => 'dashicons-email-alt',
		'capability_type'     => array( 'drone_inquiry', 'drone_inquiries' ),
		'map_meta_cap'        => false,
		'capabilities'        => $caps,
	) );
} );

add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	unset( $types['drone_inquiry'] );
	return $types;
} );

// No publish path, including quick edits, bulk actions and trash restoration.
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( 'drone_inquiry' === $data['post_type'] && 'trash' !== $data['post_status'] ) {
		$data['post_status'] = 'private';
	}
	return $data;
} );

if ( ! is_admin() ) {
	return;
}

function likor_inquiry_states() {
	return array(
		'pending'   => array( '待处理', '#875600', '#fff4ce' ),
		'contacted' => array( '已联系', '#135e96', '#e1f1ff' ),
		'following' => array( '跟进中', '#64338c', '#f1e8ff' ),
		'won'       => array( '已成交', '#125b32', '#dcfce7' ),
		'invalid'   => array( '无效询盘', '#8a2020', '#ffe4e4' ),
	);
}

function likor_inquiry_state_select( $current, $filter = false ) {
	echo '<select name="likor_status" aria-label="跟进状态">';
	if ( $filter ) {
		echo '<option value="">所有跟进状态</option>';
	}
	foreach ( likor_inquiry_states() as $value => $state ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $state[0] ) );
	}
	echo '</select>';
}

function likor_inquiry_mail_label( $id ) {
	$states = array( 'queued' => '待发送', 'sending' => '发送中', 'sent' => '已发送', 'failed' => '发送失败' );
	return $states[ get_post_meta( $id, '_likor_mail_status', true ) ] ?? '未知';
}

add_filter( 'manage_drone_inquiry_posts_columns', function ( $columns ) {
	return array(
		'cb'             => $columns['cb'],
		'title'          => '询盘编号',
		'contact_person' => '联系人',
		'company_name'   => '公司名称',
		'email'          => '邮箱',
		'country'        => '国家',
		'motors'         => '关联产品',
		'submitted'      => '提交时间',
		'status'         => '跟进状态',
		'mail_status'    => '邮件通知',
	);
} );

add_action( 'manage_drone_inquiry_posts_custom_column', function ( $column, $id ) {
	if ( ! current_user_can( 'manage_drone_inquiries' ) ) {
		return;
	}
	switch ( $column ) {
		case 'status':
			$state = likor_inquiry_states()[ get_post_meta( $id, '_likor_status', true ) ] ?? null;
			if ( $state ) {
				printf(
					'<span style="display:inline-block;padding:2px 7px;border-radius:4px;color:%s;background:%s">%s</span>',
					esc_attr( $state[1] ), esc_attr( $state[2] ), esc_html( $state[0] )
				);
			}
			break;
		case 'mail_status':
			echo esc_html( likor_inquiry_mail_label( $id ) );
			break;
		case 'submitted':
			echo esc_html( get_post_time( 'Y-m-d H:i:s', false, $id ) );
			break;
		case 'contact_person':
		case 'company_name':
		case 'email':
		case 'country':
		case 'motors':
			$value = get_post_meta( $id, '_likor_' . $column, true );
			echo esc_html( '' === $value ? '—' : $value );
			break;
	}
}, 10, 2 );

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'drone_inquiry' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
	}
	return $actions;
}, 10, 2 );

add_filter( 'bulk_actions-edit-drone_inquiry', function ( $actions ) {
	unset( $actions['edit'] );
	return $actions;
} );

function likor_inquiry_filter_value( $name ) {
	return is_string( $_GET[ $name ] ?? null ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
}

add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'drone_inquiry' !== $type || ! current_user_can( 'manage_drone_inquiries' ) ) {
		return;
	}
	likor_inquiry_state_select( likor_inquiry_filter_value( 'likor_status' ), true );
	printf( '<label>提交日期 <input type="date" name="likor_date" value="%s"></label> ', esc_attr( likor_inquiry_filter_value( 'likor_date' ) ) );
} );

function likor_is_inquiry_list( $query ) {
	return $query->is_main_query() && 'drone_inquiry' === $query->get( 'post_type' )
		&& current_user_can( 'manage_drone_inquiries' );
}

add_action( 'pre_get_posts', function ( $query ) {
	if ( ! likor_is_inquiry_list( $query ) ) {
		return;
	}
	if ( ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
	}
	$status = likor_inquiry_filter_value( 'likor_status' );
	if ( isset( likor_inquiry_states()[ $status ] ) ) {
		$query->set( 'meta_query', array( array( 'key' => '_likor_status', 'value' => $status ) ) );
	}
	$date = likor_inquiry_filter_value( 'likor_date' );
	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		$query->set( 'date_query', array( array( 'year' => (int) $m[1], 'month' => (int) $m[2], 'day' => (int) $m[3] ) ) );
	}
} );

// Replace the core title/content search only for this authorized admin list.
add_filter( 'posts_search', function ( $search, $query ) {
	global $wpdb;
	if ( ! likor_is_inquiry_list( $query ) || '' === $search ) {
		return $search;
	}
	$term = '%' . $wpdb->esc_like( sanitize_text_field( $query->get( 's' ) ) ) . '%';
	return $wpdb->prepare(
		" AND ({$wpdb->posts}.post_title LIKE %s OR EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} inquiry
			WHERE inquiry.post_id = {$wpdb->posts}.ID
			AND inquiry.meta_key IN ('_likor_contact_person', '_likor_email', '_likor_company_name')
			AND inquiry.meta_value LIKE %s
		))",
		$term, $term
	);
}, 10, 2 );

add_action( 'add_meta_boxes_drone_inquiry', function ( $post ) {
	remove_meta_box( 'submitdiv', 'drone_inquiry', 'side' );
	remove_meta_box( 'slugdiv', 'drone_inquiry', 'normal' );
	if ( ! current_user_can( 'manage_drone_inquiries' ) || ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	add_meta_box( 'likor-inquiry-details', '询盘详情', 'likor_inquiry_details_box', 'drone_inquiry', 'normal', 'high' );
	add_meta_box( 'likor-inquiry-followup', '跟进管理', 'likor_inquiry_followup_box', 'drone_inquiry', 'side', 'high' );
} );

function likor_inquiry_details_box( $post ) {
	if ( ! current_user_can( 'manage_drone_inquiries' ) || ! current_user_can( 'read_post', $post->ID ) ) {
		return;
	}
	$rows = array(
		'询盘编号' => $post->post_title,
		'提交时间' => get_post_time( 'Y-m-d H:i:s T', false, $post ),
	);
	$labels = array(
		'contact_person' => '联系人', 'company_name' => '公司名称', 'country' => '国家',
		'email' => '邮箱', 'motors' => '关联产品（提交时）', 'details' => '询盘详情',
		'source_title' => '来源页面', 'source_url' => '来源网址',
		'utm_source' => '来源（utm_source）', 'utm_medium' => '媒介（utm_medium）',
		'utm_campaign' => '广告系列（utm_campaign）', 'utm_content' => '广告内容（utm_content）',
		'utm_term' => '关键词（utm_term）', 'gclid' => 'Google 点击标识（gclid）',
	);
	foreach ( $labels as $key => $label ) {
		$rows[ $label ] = get_post_meta( $post->ID, '_likor_' . $key, true );
	}
	echo '<table class="widefat striped" style="table-layout:fixed">';
	foreach ( $rows as $label => $value ) {
		printf(
			'<tr><th scope="row" style="width:28%%">%s</th><td style="white-space:pre-wrap;overflow-wrap:anywhere">%s</td></tr>',
			esc_html( $label ), esc_html( '' !== $value ? $value : '—' )
		);
	}
	echo '</table>';
}

function likor_inquiry_followup_box( $post ) {
	if ( ! current_user_can( 'manage_drone_inquiries' ) || ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	wp_nonce_field( 'likor_followup_' . $post->ID, 'likor_followup_nonce' );
	echo '<input type="hidden" name="post_status" value="private">';
	echo '<p>跟进状态：';
	likor_inquiry_state_select( get_post_meta( $post->ID, '_likor_status', true ) );
	echo '</p><label for="likor_notes">内部跟进备注（仅授权用户可见）</label>';
	printf(
		'<textarea id="likor_notes" name="likor_notes" class="widefat" rows="8" maxlength="10000">%s</textarea>',
		esc_textarea( get_post_meta( $post->ID, '_likor_notes', true ) )
	);
	submit_button( '保存跟进信息', 'primary', 'likor_save' );
	echo '<hr><p>邮件通知：' . esc_html( likor_inquiry_mail_label( $post->ID ) ) . '</p>';
	if ( 'failed' === get_post_meta( $post->ID, '_likor_mail_status', true ) ) {
		echo '<p>请检查网站设置中的收件邮箱与 SMTP 配置后重试。</p>';
		submit_button( '保存并重新发送通知', 'secondary', 'likor_resend' );
	}
}

add_action( 'save_post_drone_inquiry', function ( $id, $post, $update ) {
	if ( ! $update || 'private' !== $post->post_status || wp_is_post_autosave( $id ) || wp_is_post_revision( $id )
		|| ! current_user_can( 'manage_drone_inquiries' ) || ! current_user_can( 'edit_post', $id )
		|| ! is_string( $_POST['likor_followup_nonce'] ?? null )
		|| ! wp_verify_nonce( wp_unslash( $_POST['likor_followup_nonce'] ), 'likor_followup_' . $id ) ) {
		return;
	}
	$status = is_string( $_POST['likor_status'] ?? null ) ? sanitize_key( wp_unslash( $_POST['likor_status'] ) ) : '';
	$notes  = is_string( $_POST['likor_notes'] ?? null ) ? sanitize_textarea_field( wp_unslash( $_POST['likor_notes'] ) ) : null;
	if ( ! isset( likor_inquiry_states()[ $status ] ) || null === $notes || mb_strlen( $notes, 'UTF-8' ) > 10000 ) {
		wp_die( '跟进状态无效或备注过长（最多 10000 字）。', '无法保存', array( 'response' => 400 ) );
	}
	update_post_meta( $id, '_likor_status', $status );
	update_post_meta( $id, '_likor_notes', wp_slash( $notes ) );
	if ( isset( $_POST['likor_resend'] ) && update_post_meta( $id, '_likor_mail_status', 'queued', 'failed' ) ) {
		likor_queue_inquiry_mail( $id );
	}
}, 10, 3 );
