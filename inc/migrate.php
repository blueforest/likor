<?php
/**
 * One-way import of the original Drone v2 landing page. Only loaded by WP-CLI.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

final class Likor_Drone_Import {
	private const SOURCE = '_likor_import_key';
	private const DONE   = 'likor_drone_v2_imported';

	private $root;
	private $xpath;
	private $script;
	private $fields = array();
	private $images = array();
	private $motors = array();
	private $created = array( 'attachment' => 0, 'drone_motor' => 0, 'page' => 0 );

	/**
	 * 从静态站点导入电机、图片、落地页和网站设置，不覆盖已导入或手工维护的内容。
	 *
	 * ## OPTIONS
	 *
	 * <directory>
	 * : 包含 index-v2.html、dronev2.js、assets/、certi/ 的本地目录。
	 *
	 * [--front]
	 * : 仅首次导入且站点原来显示最新文章时设为首页。
	 *
	 * ## EXAMPLES
	 *
	 *     wp likor import "/Volumes/SANDISK SSD/立奇/likor" --user=admin --front
	 */
	public function __invoke( $args, $flags ) {
		try {
			$this->run( $args[0], ! empty( $flags['front'] ) );
		} catch ( Throwable $error ) {
			WP_CLI::error( $error->getMessage() );
		}
	}

	private function run( $directory, $front ) {
		// WP-CLI defaults to user 0. Do not bypass upload permissions or unhook KSES.
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'upload_files' ) ) {
			throw new RuntimeException( '导入含 SVG 标志，请指定 --user=<管理员登录名或ID>。' );
		}
		if ( ! function_exists( 'acf_register_block_type' ) || ! post_type_exists( 'drone_motor' ) ) {
			throw new RuntimeException( '请先启用 likor 主题和支持区块的 ACF Pro。' );
		}
		$this->root = realpath( $directory );
		if ( ! $this->root || ! is_dir( $this->root ) || ! class_exists( 'DOMDocument' ) ) {
			throw new RuntimeException( '请检查源目录及 PHP DOM 扩展。' );
		}
		$doc = new DOMDocument();
		$html = file_get_contents( $this->path( 'index-v2.html' ) );
		if ( ! $html || ! $doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) ) {
			throw new RuntimeException( '无法解析 index-v2.html。' );
		}
		$this->xpath  = new DOMXPath( $doc );
		$this->script = file_get_contents( $this->path( 'dronev2.js' ) );
		$sections = array(
			'drone-hero'    => '/html/body/main/section[1]',
			'motor-catalog' => '//*[@id="catalog"]',
			'custom-motor'  => '//*[@id="oem"]',
			'applications'  => '//*[@id="applications"]',
			'about-us'      => '//*[@id="about"]',
			'faq'           => '//*[@id="faq"]',
			'inquiry-form'  => '//*[@id="quote"]',
		);
		foreach ( array_merge( array( 'motor', 'options' ), array_keys( $sections ) ) as $slug ) {
			$key = 'group_likor_' . str_replace( '-', '_', $slug );
			$this->fields[ $slug ] = array_column( acf_get_fields( $key ), 'key', 'name' );
			if ( ! $this->fields[ $slug ] ) {
				throw new RuntimeException( "未加载 ACF 字段组：$key" );
			}
			if ( isset( $sections[ $slug ] ) && ! WP_Block_Type_Registry::get_instance()->is_registered( 'acf/' . $slug ) ) {
				throw new RuntimeException( "未注册区块：acf/$slug" );
			}
		}
		$landing   = $this->page_id( 'drone-motors' );
		$success   = $this->page_id( 'submit-success' );
		$first     = ! get_option( self::DONE );
		$set_front = $first && $front && 'posts' === get_option( 'show_on_front' ) && ! get_option( 'page_on_front' );
		if ( ! $success && ! isset( wp_get_theme()->get_page_templates()['template-submit-success.php'] ) ) {
			throw new RuntimeException( '请先安装并启用提交成功页模板 template-submit-success.php。' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$this->import_motors();
		if ( ! $landing ) {
			$blocks = array();
			foreach ( $sections as $slug => $query ) {
				$values = $this->section( $slug, $this->one( $query ) );
				$values['background_color'] = count( $blocks ) % 2 ? 'warm' : 'white';
				$blocks[] = $this->block( $slug, $values );
			}
			$meta = array( '_likor_description' => $this->one( '//head/meta[@name="description"]' )->getAttribute( 'content' ) );
			$seo = array_column( acf_get_fields( 'group_likor_seo' ), 'key', 'name' );
			if ( isset( $seo['_likor_description'] ) ) {
				$meta['__likor_description'] = $seo['_likor_description'];
			}
			$landing = $this->insert( 'page', 'page:drone-motors', array(
				'post_name'    => 'drone-motors',
				'post_title'   => $this->text( '//head/title' ),
				'post_content' => implode( "\n\n", $blocks ),
				'meta_input'   => $meta,
			) );
		}
		if ( ! $success ) {
			$success = $this->insert( 'page', 'page:submit-success', array(
				'post_name'     => 'submit-success',
				'post_title'    => 'Thank You for Your Inquiry!',
				'page_template' => 'template-submit-success.php',
			) );
		}
		if ( $first ) {
			$this->options( $success );
			if ( $set_front && 'publish' === get_post_status( $landing ) ) {
				update_option( 'page_on_front', $landing );
				update_option( 'show_on_front', 'page' );
			}
			add_option( self::DONE, 1, '', false );
		}
		WP_CLI::success( sprintf(
			'新增电机 %d、媒体 %d、页面 %d；落地页 ID %d，成功页 ID %d。已有数据保持不变。',
			$this->created['drone_motor'], $this->created['attachment'], $this->created['page'], $landing, $success
		) );
	}

	private function path( $relative ) {
		$path = realpath( $this->root . '/' . $relative );
		if ( ! $path || 0 !== strpos( $path, $this->root . DIRECTORY_SEPARATOR ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			throw new RuntimeException( "源文件缺失或路径越界：$relative" );
		}
		return $path;
	}

	private function one( $query, $context = null ) {
		$node = $this->xpath->query( $query, $context )->item( 0 );
		if ( ! $node ) {
			throw new RuntimeException( "源页面缺少节点：$query" );
		}
		return $node;
	}

	private function text( $query, $context = null ) {
		return trim( $this->one( $query, $context )->textContent );
	}

	private function link( $node ) {
		return array(
			'url'    => esc_url_raw( $node->getAttribute( 'href' ) ),
			'title'  => trim( $node->textContent ),
			'target' => '_blank' === $node->getAttribute( 'target' ) ? '_blank' : '',
		);
	}

	private function rich( $node ) {
		$html = '';
		foreach ( $node->childNodes as $child ) {
			$html .= $node->ownerDocument->saveHTML( $child );
		}
		return '<p>' . wp_kses_post( $html ) . '</p>';
	}

	// Look up the original identity, never the live title, slug, KV or attachment URL.
	private function existing( $type, $source ) {
		$ids = get_posts( array(
			'post_type'      => $type,
			'post_status'    => array_values( get_post_stati() ),
			'meta_key'       => self::SOURCE,
			'meta_value'     => $source,
			'fields'         => 'ids',
			'posts_per_page' => 1,
		) );
		return (int) ( $ids[0] ?? 0 );
	}

	private function page_id( $slug ) {
		$id = $this->existing( 'page', 'page:' . $slug );
		if ( ! $id && get_page_by_path( $slug, OBJECT, 'page' ) ) {
			throw new RuntimeException( "已有非导入页面占用 /$slug/，请先确认并处理，未覆盖原页面。" );
		}
		return $id;
	}

	private function insert( $type, $source, $post ) {
		$post['post_type']  = $type;
		$post['post_status'] = 'publish';
		$post['meta_input'][ self::SOURCE ] = $source;
		$id = wp_insert_post( wp_slash( $post ), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		++$this->created[ $type ];
		return $id;
	}

	private function image( $node ) {
		$src = $node->getAttribute( 'src' );
		if ( isset( $this->images[ $src ] ) ) {
			return $this->images[ $src ];
		}
		$key = 'media:' . $src;
		$id  = $this->existing( 'attachment', $key );
		if ( ! $id ) {
			$path = $this->path( $src );
			$name = wp_basename( $path );
			$tmp  = wp_tempnam( $name );
			if ( ! $tmp ) {
				throw new RuntimeException( '无法创建媒体临时文件。' );
			}
			try {
				// Sideload moves its input file. Always pass a private copy, never the original.
				if ( 'svg' === strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
					$xml = likor_sanitize_svg( file_get_contents( $path ) );
					if ( ! $xml || ! file_put_contents( $tmp, $xml ) ) {
						throw new RuntimeException( "SVG 清理失败：$src" );
					}
				} elseif ( ! wp_get_image_mime( $path ) || ! copy( $path, $tmp ) ) {
					throw new RuntimeException( "无效图片或复制失败：$src" );
				}
				$id = media_handle_sideload(
					array( 'name' => $name, 'tmp_name' => $tmp, 'size' => filesize( $tmp ), 'error' => 0 ),
					0, null, array( 'meta_input' => array( self::SOURCE => $key ) )
				);
				if ( is_wp_error( $id ) ) {
					throw new RuntimeException( "$src: " . $id->get_error_message() );
				}
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $node->getAttribute( 'alt' ) ) );
				++$this->created['attachment'];
			} finally {
				if ( file_exists( $tmp ) ) {
					wp_delete_file( $tmp );
				}
			}
		}
		$this->images[ $src ] = $id;
		return $id;
	}

	private function keyed( $slug, $values ) {
		$result = array();
		foreach ( $values as $name => $value ) {
			if ( ! isset( $this->fields[ $slug ][ $name ] ) ) {
				throw new RuntimeException( "缺少字段：$slug.$name" );
			}
			$result[ $this->fields[ $slug ][ $name ] ] = $value;
		}
		return $result;
	}

	private function block( $slug, $values ) {
		$local_id = 'block_likor_import_' . $slug;
		// Let ACF flatten repeaters and emit its own _field references, including row subfields.
		try {
			$data = acf_setup_meta( $this->keyed( $slug, $values ), $local_id );
		} finally {
			acf_reset_meta( $local_id );
		}
		foreach ( $values as $field => $value ) {
			if ( ! isset( $data[ '_' . $field ] ) ) {
				throw new RuntimeException( "ACF 序列化失败：$slug.$field" );
			}
			if ( isset( $value[0] ) && is_array( $value[0] ) ) {
				foreach ( $value as $index => $row ) {
					foreach ( array_keys( $row ) as $child ) {
						if ( ! isset( $data[ "_{$field}_{$index}_{$child}" ] ) ) {
							throw new RuntimeException( "缺少 ACF 子字段引用：$slug.$field.$index.$child" );
						}
					}
				}
			}
		}
		$name = 'acf/' . $slug;
		return get_comment_delimited_block_content( $name, array( 'name' => $name, 'data' => $data, 'mode' => 'preview' ), '' );
	}

	private function import_motors() {
		// Read the special note from the original JS literal; never evaluate source scripts.
		preg_match_all( '~\.id\s*===\s*\'([^\']+)\'\s*\)\s*\?\s*\'<p class="footnote">([^<]+)</p>\'~u', $this->script, $notes, PREG_SET_ORDER );
		$notes = array_column( $notes, 2, 1 );
		foreach ( $this->xpath->query( '//*[@id="products"]/article' ) as $order => $card ) {
			$model  = $card->getAttribute( 'data-id' );
			$kv     = $card->getAttribute( 'data-kv' );
			$source = 'motor:' . $model . ':' . $kv;
			if ( '' === $model || ! is_numeric( $kv ) || isset( $this->motors[ $model ][ $kv ] ) ) {
				throw new RuntimeException( "无效或重复的静态电机记录：$source" );
			}
			$id = $this->existing( 'drone_motor', $source );
			if ( ! $id ) {
				$specs = array();
				foreach ( $this->xpath->query( './/dl//dt', $card ) as $dt ) {
					$specs[ trim( $dt->textContent ) ] = $this->text( 'following-sibling::dd[1]', $dt );
				}
				// Preserve unrounded gram-force and gram values from the source attributes.
				$values = array(
					'motor_kv'          => $kv,
					'motor_battery'     => $specs['Battery'] ?? '',
					'motor_propeller'   => $specs['Propeller'] ?? '',
					'motor_weight'      => $card->getAttribute( 'data-weight' ),
					'motor_peak_thrust' => $card->getAttribute( 'data-peak' ),
					'motor_esc'         => $card->getAttribute( 'data-esc' ),
				);
				if ( in_array( '', $values, true ) || ! is_numeric( $values['motor_weight'] ) || ! is_numeric( $values['motor_peak_thrust'] ) ) {
					throw new RuntimeException( "缺少原始技术参数：$source" );
				}
				$values['motor_image'] = $this->image( $this->one( './/img', $card ) );
				$video = $this->xpath->query( './/*[@data-video-url]', $card )->item( 0 );
				if ( $video ) {
					$values['motor_video'] = esc_url_raw( $video->getAttribute( 'data-video-url' ) );
				}
				$note = $this->xpath->query( './/h3/small', $card )->item( 0 );
				if ( $note ) {
					$values['motor_photo_note'] = trim( $note->textContent );
				}
				if ( isset( $notes[ $model ] ) ) {
					$values['motor_note'] = $notes[ $model ];
				}
				$fields = $this->keyed( 'motor', $values );
				$id = $this->insert( 'drone_motor', $source, array( 'post_title' => $model, 'menu_order' => $order ) );
				foreach ( $fields as $key => $value ) {
					update_field( $key, $value, $id );
				}
			}
			$this->motors[ $model ][ $kv ] = $id;
		}
		if ( ! $this->motors ) {
			throw new RuntimeException( '静态目录未找到任何电机。' );
		}
	}

	private function section( $slug, $node ) {
		$heading = $this->one( './/h1 | .//h2', $node );
		$title = '';
		foreach ( $heading->childNodes as $child ) {
			if ( 'span' !== $child->nodeName ) {
				$title .= 'br' === $child->nodeName ? "\n" : $child->textContent;
			}
		}
		$values = array(
			'kicker'        => $this->text( './/*[@class="kicker"]', $node ),
			'section_title' => trim( $title ),
			'highlight'     => $this->xpath->evaluate( 'string(./span)', $heading ),
		);
		$description = $this->xpath->query( '../p', $heading )->item( 0 );
		if ( $description ) {
			$values['section_description'] = $this->rich( $description );
		}
		switch ( $slug ) {
			case 'drone-hero':
				$values += $this->hero( $node );
				break;
			case 'motor-catalog':
				$values += array(
					'footnote'           => $this->rich( $this->one( './/p[@class="footnote"]', $node ) ),
					'product_source'     => 'all',
					'default_sort'       => 'default',
					'default_view'       => 'grid',
					'enable_compare'     => 1,
					'enable_sort'        => 1,
					'enable_view_switch' => 1,
				);
				break;
			case 'custom-motor':
			case 'about-us':
				$values['image'] = $this->image( $this->one( './/img', $node ) );
				$values['button'] = $this->link( $this->one( './/a', $node ) );
				$video = $this->xpath->query( './/*[@data-video-url]', $node )->item( 0 );
				if ( $video ) {
					$values['video_url'] = esc_url_raw( $video->getAttribute( 'data-video-url' ) );
				}
				break;
			case 'applications':
				$cards = $this->xpath->query( './/a[@data-project]', $node );
				foreach ( $cards as $i => $card ) {
					$link = $this->link( $card );
					$link['title'] = $this->text( './h3', $card );
					$values['items'][] = array(
						'image'       => $this->image( $this->one( './/img', $card ) ),
						'title'       => $link['title'],
						'description' => $this->rich( $this->one( './p', $card ) ),
						'link'        => $link,
						'project'     => $card->getAttribute( 'data-project' ),
						'contain'     => (int) ( $i === $cards->length - 1 ),
					);
				}
				break;
			case 'faq':
				foreach ( $this->xpath->query( './/details', $node ) as $item ) {
					$values['items'][] = array(
						'question' => $this->text( './summary', $item ),
						'answer'   => $this->rich( $this->one( './p', $item ) ),
					);
				}
				break;
			case 'inquiry-form':
				$values['submit_label'] = $this->text( './/button[@type="submit"]', $node );
				break;
		}
		return $values;
	}

	private function hero( $node ) {
		$buttons = $this->xpath->query( './/*[@class="intro"]//a', $node );
		$values = array(
			'primary_button'   => $this->link( $buttons->item( 0 ) ),
			'secondary_button' => $this->link( $buttons->item( 1 ) ),
		);
		foreach ( $this->xpath->query( './/ul/li', $node ) as $li ) {
			$values['selling_points'][] = array( 'text' => trim( $li->textContent ) );
		}
		foreach ( $this->xpath->query( './/*[contains(@class,"marks")]/img', $node ) as $image ) {
			$values['certifications'][] = array( 'image' => $this->image( $image ) );
		}
		foreach ( $this->xpath->query( './/img[@data-motor]', $node ) as $image ) {
			$model = $image->getAttribute( 'data-motor' );
			$kv = $image->getAttribute( 'data-kv' );
			$variants = $this->motors[ $model ] ?? array();
			$id = $kv ? ( $variants[ $kv ] ?? 0 ) : ( count( $variants ) === 1 ? reset( $variants ) : 0 );
			if ( ! $id ) {
				throw new RuntimeException( "Hero 无法唯一关联电机：$model" );
			}
			$img = $this->image( $image );
			$values['featured_motors'][] = array(
				'motor'      => $id,
				'hero_image' => $img === (int) get_post_meta( $id, 'motor_image', true ) ? '' : $img,
				'image_alt'  => $image->getAttribute( 'alt' ),
			);
		}
		foreach ( $this->xpath->query( './/*[contains(@class,"stats")]/div', $node ) as $stat ) {
			$display = $this->text( './strong', $stat );
			preg_match( '/^(.+?)\s+(kgf|KV)$/u', $display, $parts );
			$values['stats'][] = array( 'value' => $parts[1] ?? $display, 'unit' => $parts[2] ?? '', 'label' => $this->text( './p', $stat ) );
		}
		return $values;
	}

	private function options( $success ) {
		$email = sanitize_email( $this->text( '//footer//a[starts-with(@href,"mailto:")]' ) );
		if ( ! preg_match( '~<p class="footnote">([^<]+)</p>~u', $this->script, $disclaimer )
			|| ! preg_match( '~<a [^>]*id="pick"[^>]*>([^<]+?)\s*→</a>~u', $this->script, $quote ) ) {
			throw new RuntimeException( 'dronev2.js 中缺少详情弹窗文案。' );
		}
		$values = array(
			'site_logo'             => $this->image( $this->one( '//header//img[@class="logo"]' ) ),
			'company_address'       => $this->text( '//footer//address' ),
			'company_email'         => $email,
			'notification_email'    => $email,
			'company_whatsapp'      => $this->text( '//footer//a[starts-with(@href,"https://wa.me/")]' ),
			'header_button'         => $this->link( $this->one( '//header//a[contains(@class,"btn")]' ) ),
			'footer_products_title' => $this->text( '//footer//div[a[starts-with(@href,"#catalog")]]/strong' ),
			'footer_contact_title'  => $this->text( '//footer//div[div[@class="contacts"]]/strong' ),
			'success_page'          => $success,
			'motor_disclaimer'      => $disclaimer[1],
			'quote_button_text'     => trim( $quote[1] ),
		);
		foreach ( $this->xpath->query( '//header//nav/a' ) as $link ) {
			$values['header_links'][] = array( 'link' => $this->link( $link ) );
		}
		foreach ( $this->xpath->query( '//footer//div[strong]/a' ) as $link ) {
			$values['footer_links'][] = array( 'link' => $this->link( $link ) );
		}
		foreach ( $this->keyed( 'options', $values ) as $key => $value ) {
			$name = acf_get_field( $key )['name'];
			// Respect even an explicitly cleared value; ACF's formatted defaults are not stored values.
			if ( null === get_option( 'options_' . $name, null ) && null === get_option( '_options_' . $name, null ) ) {
				update_field( $key, $value, 'option' );
			}
		}
	}
}

WP_CLI::add_command( 'likor import', 'Likor_Drone_Import' );
