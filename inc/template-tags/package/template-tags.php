<?php

/*
このファイルの元ファイルは
https://github.com/vektor-inc/vektor-wp-libraries
にあります。修正の際は上記リポジトリのデータを修正してください。
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
  Chack use post top page
  Chack post type info
  Archive title
  Page description
  vk_is_plugin_active
  Sanitize
  Post Type Check Box
  Taxonomy Check Box
  vk_is_checked
*/

if ( ! function_exists( 'vk_is_template_tags_exist' ) ) {
	function vk_is_template_tags_exist() {
		return true;
	}
}


if ( ! function_exists( 'vk_is_excerpt' ) ) {
	function vk_is_excerpt() {
		global $wp_current_filter;
		if ( in_array( 'get_the_excerpt', (array) $wp_current_filter ) ) {
			return true; }
		return false;
	}
}


/*
  Chack use post top page
/*-------------------------------------------*/
if ( ! function_exists( 'vk_get_page_for_posts' ) ) {
	function vk_get_page_for_posts() {
		// Get post top page by setting display page.
		$page_for_posts['post_top_id'] = get_option( 'page_for_posts' );

		// Set use post top page flag.
		$page_for_posts['post_top_use'] = ( isset( $page_for_posts['post_top_id'] ) && $page_for_posts['post_top_id'] ) ? true : false;

		// When use post top page that get post top page name.
		$page_for_posts['post_top_name'] = ( $page_for_posts['post_top_use'] ) ? get_the_title( $page_for_posts['post_top_id'] ) : '';

		return $page_for_posts;
	}
}


/*
  Chack post type info
/*-------------------------------------------*/
if ( ! function_exists( 'vk_get_post_type' ) ) {
	/**
	 * 現在の画面に対応する投稿タイプの情報を取得する。
	 *
	 * 管理画面では、表示中の投稿・URL の投稿タイプ指定・URL の投稿 ID 指定の順に調べ、スラッグだけを返す。
	 * URL の投稿 ID 指定から調べるのは、現在の利用者がその投稿を閲覧できる場合だけ。
	 * 公開側では、表示中の投稿・メインクエリなどから調べ、表示名とアーカイブの URL も返す。
	 *
	 * @return array {
	 *     投稿タイプの情報。
	 *
	 *     @type string|false $slug 投稿タイプのスラッグ。管理画面で確定できないときは false。
	 *     @type string       $name 投稿タイプの表示名。公開側で、投稿タイプが登録されているときだけ入る。
	 *     @type string|false $url  投稿タイプのアーカイブの URL。公開側だけ入る。
	 * }
	 */
	function vk_get_post_type() {

		$postType = array();

		// 管理画面の投稿タイプ
		// 管理画面かどうかは WordPress 標準の is_admin() だけで判定する（URL の文字列からは判定しない）。
		if ( is_admin() ) {
			global $post;
			$postType['slug'] = get_post_type( $post );
			if ( ! $postType['slug'] ) {
				// この分岐は状態を変更しない読み取り専用の判定のため、ノンス検証は不要。
				// 投稿タイプのスラッグは英数字・アンダースコア・ハイフンのみのため、sanitize_key() で情報は落ちない。
				// phpcs:disable WordPress.Security.NonceVerification.Recommended
				// URL に post_type[]=post のように配列で付いた場合は、post_type の指定が無いときと同じ扱いにする。
				// WordPress 5.8 以前の sanitize_key() は値の型を確かめないため、PHP 8.0 以上で配列を渡すと TypeError（致命的エラー）になる。
				if ( ! empty( $_GET['post_type'] ) && is_string( $_GET['post_type'] ) ) {
					$postType['slug'] = sanitize_key( wp_unslash( $_GET['post_type'] ) );
				} elseif ( ! empty( $_GET['post'] ) && ( is_int( $_GET['post'] ) || is_string( $_GET['post'] ) ) ) {
					// 配列や数字以外を含む値を absint() に通すと、無関係な投稿 ID に化けて別の投稿の投稿タイプを返してしまうため、正の整数として読める値のときだけ投稿を引く。
					$admin_post_id = wp_unslash( $_GET['post'] );
					if ( is_int( $admin_post_id ) || ctype_digit( $admin_post_id ) ) {
						$admin_post = get_post( absint( $admin_post_id ) );
						// 閲覧できない投稿の投稿タイプは返さず、投稿タイプが確定しないときと同じ扱いにする。
						// 投稿タイプの取得は読み取りの処理のため、編集権限ではなく閲覧権限で確かめる。
						if ( ! empty( $admin_post->post_type ) && current_user_can( 'read_post', $admin_post->ID ) ) {
							$postType['slug'] = $admin_post->post_type;
						}
					}
				}
				// phpcs:enable WordPress.Security.NonceVerification.Recommended
			}
			return $postType;
		}

		/*-------------------------------------------*/
		global $wp_query;
		$page_for_posts   = vk_get_page_for_posts();
		$postType['slug'] = get_post_type();
		if ( ! $postType['slug'] ) {

			if ( isset( $wp_query->query_vars['post_type'] ) && $wp_query->query_vars['post_type'] ) {

				$postType['slug'] = $wp_query->query_vars['post_type'];

				// メインクエリに post_type を配列で指定した場合（例: pre_get_posts で array( 'event', 'page' ) を set）への対策.
				// slug は文字列前提で利用されるため、配列の場合は先頭要素を採用して文字列に正規化する.
				// これをしないと後続の 'post-type-' . $slug 等で "Array to string conversion" Warning が発生する.
				if ( is_array( $postType['slug'] ) ) {
					$postType['slug'] = ! empty( $postType['slug'] ) ? reset( $postType['slug'] ) : '';
				}
			} else {
				// Case of no post type query
				if ( ! empty( $wp_query->queried_object->taxonomy ) ) {
					// Case of tax archive and no posts
					$taxonomy         = $wp_query->queried_object->taxonomy;
					$postType['slug'] = get_taxonomy( $taxonomy )->object_type[0];

				} else {
					// Case of no tax query and no post type query and no posts
					$postType['slug'] = 'post';

				} // if ( ! empty( $wp_query->queried_object->taxonomy ) ) {
			}
		}

		// Get post type name
		/*-------------------------------------------*/
		$post_type_object = get_post_type_object( $postType['slug'] );
		if ( $post_type_object ) {
			$allowed_html = array(
				'span' => array( 'class' => array() ),
				'b'    => array(),
			);
			if ( $page_for_posts['post_top_use'] && $postType['slug'] == 'post' ) {
				$postType['name'] = wp_kses( get_the_title( $page_for_posts['post_top_id'] ), $allowed_html );
			} else {
				$postType['name'] = esc_html( $post_type_object->labels->name );
			}
		}

		// Get post type archive url
		/*-------------------------------------------*/
		if ( $page_for_posts['post_top_use'] && $postType['slug'] == 'post' ) {
			$postType['url'] = get_the_permalink( $page_for_posts['post_top_id'] );
		} else {
			$postType['url'] = get_post_type_archive_link( $postType['slug'] );
		}

		$postType = apply_filters( 'vkExUnit_postType_custom', $postType );
		return $postType;
	}
}

/*
  Archive title
/*-------------------------------------------*/
if ( ! function_exists( 'vk_get_the_archive_title' ) ) {
	function vk_get_the_archive_title() {
		if ( is_category() ) {
			$title = single_cat_title( '', false );
		} elseif ( is_tag() ) {
			$title = single_tag_title( '', false );
		} elseif ( is_author() ) {
			$title = sprintf( __( 'Author: %s', 'vk-all-in-one-expansion-unit' ), '<span class="vcard">' . get_the_author() . '</span>' );
		} elseif ( is_year() ) {
			$title = get_the_date( _x( 'Y', 'yearly archives date format', 'vk-all-in-one-expansion-unit' ) );
		} elseif ( is_month() ) {
			$title = get_the_date( _x( 'F Y', 'monthly archives date format', 'vk-all-in-one-expansion-unit' ) );
		} elseif ( is_day() ) {
			$title = get_the_date( _x( 'F j, Y', 'daily archives date format', 'vk-all-in-one-expansion-unit' ) );
		} elseif ( is_tax( 'post_format' ) ) {
			if ( is_tax( 'post_format', 'post-format-aside' ) ) {
				$title = _x( 'Asides', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-gallery' ) ) {
				$title = _x( 'Galleries', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-image' ) ) {
				$title = _x( 'Images', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-video' ) ) {
				$title = _x( 'Videos', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-quote' ) ) {
				$title = _x( 'Quotes', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-link' ) ) {
				$title = _x( 'Links', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-status' ) ) {
				$title = _x( 'Statuses', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-audio' ) ) {
				$title = _x( 'Audio', 'post format archive title' );
			} elseif ( is_tax( 'post_format', 'post-format-chat' ) ) {
				$title = _x( 'Chats', 'post format archive title' );
			}
		} elseif ( is_post_type_archive() ) {
			$title = post_type_archive_title( '', false );
		} elseif ( is_tax() ) {
			$title = single_term_title( '', false );
		} elseif ( is_home() && ! is_front_page() ) {
			$vkExUnit_page_for_posts = vkExUnit_get_page_for_posts();
			$title                   = $vkExUnit_page_for_posts['post_top_name'];
		} else {
			global $wp_query;
			// get post type
			$postType = $wp_query->query_vars['post_type'];
			if ( $postType ) {
				$title = get_post_type_object( $postType )->labels->name;
			} else {
				$title = __( 'Archives', 'vk-all-in-one-expansion-unit' );
			}
		}
		return apply_filters( 'vk_get_the_archive_title', $title );
	}
}


/*
  Page description
/*-------------------------------------------*/
if ( ! function_exists( 'vk_get_page_description' ) ) {
	function vk_get_page_description() {
		global $wp_query;
		$page_description = '';
		$post             = $wp_query->get_queried_object();
		if ( is_search() || is_404() ) {
			$page_description = '';
		} elseif ( is_front_page() ) {
			if ( isset( $post->post_excerpt ) && $post->post_excerpt && ! post_password_required( $post->ID ) ) {
				$page_description = get_the_excerpt( $post->ID );
			} else {
				$page_description = get_bloginfo( 'description' );
			}
		} elseif ( is_home() ) {
			$page_for_posts = vk_get_page_for_posts();
			if ( $page_for_posts['post_top_use'] ) {
				$page = get_post( $page_for_posts['post_top_id'] );
				if ( ! empty( $page->post_excerpt ) && ! post_password_required( $page->ID ) ) {
					$page_description = get_the_excerpt( $page->ID );
				} else {
					$page_description  = sprintf( _x( 'Article of %s.', 'Archive description', 'vk-all-in-one-expansion-unit' ), esc_html( $page_for_posts['post_top_name'] ) );
					$page_description .= ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
				}
			} else {
				$page_description = get_bloginfo( 'description' );
			}
		} elseif ( is_category() || is_tax() ) {
			if ( empty( $post->description ) ) {
				$page_description = sprintf( __( 'About %s', 'vk-all-in-one-expansion-unit' ), single_cat_title( '', false ) ) . ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
			} else {
				$page_description = $post->description;
			}
		} elseif ( is_tag() ) {
			$page_description = strip_tags( tag_description() );
			$page_description = str_replace( array( "\r\n", "\r", "\n" ), '', $page_description );  // delete br
			if ( ! $page_description ) {
				$page_description = sprintf( __( 'About %s', 'vk-all-in-one-expansion-unit' ), single_tag_title( '', false ) ) . ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
			}
		} elseif ( is_archive() ) {
			if ( is_year() ) {
				$description_date  = get_the_date( _x( 'Y', 'yearly archives date format', 'vk-all-in-one-expansion-unit' ) );
				$page_description  = sprintf( _x( 'Article of %s.', 'Yearly archive description', 'vk-all-in-one-expansion-unit' ), $description_date );
				$page_description .= ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
			} elseif ( is_month() ) {
				$description_date  = get_the_date( _x( 'F Y', 'monthly archives date format', 'vk-all-in-one-expansion-unit' ) );
				$page_description  = sprintf( _x( 'Article of %s.', 'Archive description', 'vk-all-in-one-expansion-unit' ), $description_date );
				$page_description .= ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
			} elseif ( is_author() ) {
				$userObj           = get_queried_object();
				$page_description  = sprintf( _x( 'Article of %s.', 'Archive description', 'vk-all-in-one-expansion-unit' ), esc_html( $userObj->display_name ) );
				$page_description .= ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
			} else {
				$postType = get_post_type();
				if ( $postType ) {
					$page_description  = sprintf( _x( 'Article of %s.', 'Archive description', 'vk-all-in-one-expansion-unit' ), esc_html( get_post_type_object( $postType )->label ) );
					$page_description .= ' ' . get_bloginfo( 'name' ) . ' ' . get_bloginfo( 'description' );
				} else {
					$page_description = get_bloginfo( 'description' );
				}
			}
		} elseif ( is_page() || is_single() ) {
			if ( post_password_required( $post->ID ) ) {
				$page_description = __( 'This article is protected by a password.', 'vk-all-in-one-expansion-unit' );
			} elseif ( ! empty( $post->post_excerpt ) ) {
				$page_description = get_the_excerpt( $post->ID );
			} else {
				$page_description = get_the_content( null, false, $post->ID );
			}
		} else {
			$page_description = get_bloginfo( 'description' );
		}
		global $paged;
		// 検索・404 では $page_description が空文字になり得るため、空のときは
		// 「[2ページ目] 」のようにページ数表記だけが付いた説明文にならないようにする。
		if ( $paged != '0' && '' !== $page_description ) {
			$page_description = '[' . sprintf( __( 'Page of %s', 'vk-all-in-one-expansion-unit' ), $paged ) . '] ' . $page_description;
		}
		// This filter (vkExUnit_pageDescriptionCustom) is deprecated.
		$page_description = apply_filters( 'vkExUnit_pageDescriptionCustom', $page_description );

		/*
		いままで
		* 画像ギャラリーなどのショートコードがそのまま表示される
		* ショートコードの中の引数の "" が入るとタグの終了がおかしくなりシェアやRSSで問題が出る
		という理由で do_shortcode で実行した後 html タグを除去していた
		$page_description = esc_html( strip_tags( do_shortcode( $page_description ) ) );

		しかし、ここで do_shortcode 入れるとWooCommerceなどのエラーメッセージが正常に表示されなくなる。
		なので、ショートコードの実行は行わないが、ショートコードの引き値としての " は不具合の原因となるので
		 " esc_attr でエスケープを実施する
		本来ショートコードが出る場合は適切に抜粋欄に記入して運用でカバーする。
		動的ブロックの場合も同様とする。
		*/
		// この関数は get_the_ ではないので関数内では esc_attr() は行わない

		// 余計なスタイルタグ・スクリプトタグを除去
		$page_description = preg_replace( '/<(style|script).*?>(.|\r|\n)*?<\/(style|script)>/', '', $page_description );

		// HTML タグを除去
		$page_description = strip_tags( $page_description );

		// ショートコードを削除
		$page_description = strip_shortcodes( $page_description );

		if ( is_singular() ) {
			$page_description = mb_substr( $page_description, 0, 240 ); // kill tags and trim 240 chara
		}

		// Delete Line break
		$page_description = str_replace( array( "\r\n", "\r", "\n", "\t" ), '', $page_description );

		return apply_filters( 'vk_get_page_description', $page_description );
	}
}

/*
  vk_is_plugin_active
/*-------------------------------------------*/
if ( ! function_exists( 'vk_is_plugin_active' ) ) {
	function vk_is_plugin_active( $plugin_path = '' ) {
		if ( function_exists( 'is_plugin_active' ) ) {
				return is_plugin_active( $plugin_path );
		} else {
				return in_array(
					$plugin_path,
					get_option( 'active_plugins' )
				);
		}
	}
}

/*
  Sanitize
/*-------------------------------------------*/
if ( ! function_exists( 'vk_sanitize_boolean' ) ) {
	function vk_sanitize_boolean( $input ) {
		if ( $input == true ) {
			return true;
		} else {
			return false;
		}
	}
}

// veu_sanitize_radio() と同様、PAD には template-tags.php しか配られないため、
// veu_sanitize_boolean() もここに guarded なエイリアスとして残す（詳細は template-tags/README.md）。
if ( ! function_exists( 'veu_sanitize_boolean' ) ) {
	function veu_sanitize_boolean( $input ) {
		return vk_sanitize_boolean( $input );
	}
}

if ( ! function_exists( 'veu_sanitize_radio' ) ) {
	function veu_sanitize_radio( $input ) {
		return esc_attr( $input );
	}
}

if ( ! function_exists( 'vk_sanitize_number' ) ) {
	function vk_sanitize_number( $input ) {
		$return = intval( mb_convert_kana( $input, 'n' ) );
		return esc_attr( $return );
	}
}
if ( ! function_exists( 'vk_sanitize_array' ) ) {
	function vk_sanitize_array( $input ) {
		// $input が配列でない場合に「Undefined variable $return」警告とならないよう先に初期化する。
		$return = array();
		if ( is_array( $input ) ) {
			foreach ( $input as $key => $value ) {
				$return[ $key ] = wp_kses_post( $value );
			}
		}
		return $return;
	}
}

/*
  Post Type Check Box
/*-------------------------------------------*/
/**
 * 投稿タイプのチェックボックスを表示する関数
 *
 * @param  [type] $args 取得する投稿タイプ情報の判別や保存されてる値の情報など
 * @return [type]       [description]
 */
if ( ! function_exists( 'vk_the_post_type_check_list' ) ) {
	function vk_the_post_type_check_list( $args ) {
		$default    = array(
			'post_types_args'    => array(
				'public' => true,
			),
			'name'               => '',
			'checked'            => array( 'post' => true ),
			'id'                 => '',
			'exclude_post_types' => array( 'attachment' ),
		);
		$args       = wp_parse_args( $args, $default );
		$post_types = get_post_types( $args['post_types_args'], 'object' );

		echo '<ul class="no-style">';
		foreach ( $post_types as $key => $value ) {
			if ( ! in_array( $key, $args['exclude_post_types'] ) ) {
				$checked = ( isset( $args['checked'][ $key ] ) && ( $args['checked'][ $key ] ) ) ? ' checked' : '';

				if ( ! empty( $args['id'][ $key ] ) ) {
					$id = ' id="' . esc_attr( $args['id'][ $key ] ) . '"';
				} elseif ( ! empty( $args['name'][ $key ] ) ) {
					$id = ' id="' . esc_attr( $args['name'][ $key ] ) . '"';
				} else {
					$id = '';
				}

				echo '<li><label>';
				echo '<input type="checkbox" name="' . esc_attr( $args['name'] ) . '[' . esc_attr( $key ) . ']"' . $id . ' value="true"' . $checked . ' />';
				echo ' ' . esc_html( $value->label );
				// スラッグは分類の手がかりとして表示するため、翻訳関数には通さない（自然言語ではないため i18n 対象外）。
				echo ' <span class="description">(<code>' . esc_html( $key ) . '</code>)</span>';
				echo '</label></li>';
			}
		}
		echo '</ul>';
	}
}

/*
  Taxonomy Check Box
/*-------------------------------------------*/
/**
 * タクソノミーのチェックボックスを表示する関数。
 *
 * vk_the_post_type_check_list() と同じ作法（構造・エスケープ・function_exists ガード）で、
 * タクソノミー版として新設。対象となるタクソノミーは呼び出し元が 'taxonomies' 引数で渡す
 * （どのタクソノミーを一覧に載せるかの絞り込み条件は呼び出し元のドメインロジックに委ねる）。
 * 投稿タイプ版と異なり、'id' 引数は配列形式のみ対応する。投稿タイプ版にあった文字列キーの
 * フォールバック（`$args['name'][$key]`）は、ここでは 'name' が常に文字列のため絶対に通らない
 * 死んだ分岐であり、この新規関数では意図的に落としている。
 *
 * @param  array $args {
 *     チェックボックス表示用の設定。
 *
 *     @type WP_Taxonomy[] $taxonomies         表示対象のタクソノミーオブジェクトの配列（キーはタクソノミー名）。
 *     @type string        $name               チェックボックスの name 属性のベース（例: 'vkExUnit_sitemap_options[excludeTaxonomies]'）。
 *     @type array         $checked            チェック状態を持つ保存済みの値（タクソノミー名 => 'true' 等）。
 *     @type array         $id                 タクソノミー名ごとの id 属性を指定する場合の配列。
 *     @type string[]      $exclude_taxonomies 一覧から除外するタクソノミー名の配列。
 *     @type string        $empty_message      'taxonomies' が空の場合に一覧の代わりに表示する文言。
 *                                              サイトマップの「除外タクソノミー」以外の用途で再利用しても
 *                                              文言が破綻しないよう、決め打ちにせず引数化している。
 * }
 * @return void 直接 echo で出力するため返り値はなし。'taxonomies' が空の場合は、空の一覧ではなく
 *              'empty_message' を出す（「対象が無い」と「表示が壊れている」を区別できるように）。
 */
if ( ! function_exists( 'vk_the_taxonomy_check_list' ) ) {
	function vk_the_taxonomy_check_list( $args ) {
		$default = array(
			'taxonomies'         => array(),
			'name'               => '',
			'checked'            => array(),
			'id'                 => array(),
			'exclude_taxonomies' => array(),
			'empty_message'      => __( 'No taxonomies are available to exclude.', 'vk-all-in-one-expansion-unit' ),
		);
		$args    = wp_parse_args( $args, $default );

		if ( empty( $args['taxonomies'] ) ) {
			echo '<p class="description">' . esc_html( $args['empty_message'] ) . '</p>';
			return;
		}

		echo '<ul class="no-style">';
		foreach ( $args['taxonomies'] as $key => $value ) {
			if ( ! in_array( $key, $args['exclude_taxonomies'], true ) ) {
				$checked = ( isset( $args['checked'][ $key ] ) && ( $args['checked'][ $key ] ) ) ? ' checked' : '';
				$id      = ! empty( $args['id'][ $key ] ) ? ' id="' . esc_attr( $args['id'][ $key ] ) . '"' : '';

				echo '<li><label>';
				echo '<input type="checkbox" name="' . esc_attr( $args['name'] ) . '[' . esc_attr( $key ) . ']"' . $id . ' value="true"' . $checked . ' />';
				echo ' ' . esc_html( $value->label );
				// スラッグは分類の手がかりとして表示するため、翻訳関数には通さない（自然言語ではないため i18n 対象外）。
				echo ' <span class="description">(<code>' . esc_html( $key ) . '</code>)</span>';
				echo '</label></li>';
			}
		}
		echo '</ul>';
	}
}

/**
 * vk_the_post_type_check_list で保存される配列が、キーに投稿タイプ名が入る微妙な仕様のため、投稿タイプだけを配列で返すように変換
 *
 * @param  [type] $post_types : array( 'post' => 'true', 'info' => '' );
 * @return [type] $return : array( 'post' );
 */
if ( ! function_exists( 'vk_the_post_type_check_list_saved_array_convert' ) ) {
	function vk_the_post_type_check_list_saved_array_convert( $post_types ) {
		$return = array();
		if ( is_array( $post_types ) ) {
			foreach ( $post_types as $post_type => $value ) {
				if ( $value ) {
					$return[] = $post_type;
				}
			}
		}
		return $return;
	}
}

/*
	vk_is_checked
/*-------------------------------------------*/
/**
 * [vk_is_checked description]
 *
 * @param  string  $checked_value checkedにする場合の値
 * @param  string  $value 保存値
 * @return boolean        [description]
 */
if ( ! function_exists( 'vk_is_checked' ) ) {
	function vk_is_checked( $checked_value = '', $value = '' ) {
		$checked = '';
		if ( $checked_value == $value ) {
			$checked = ' checked';
		}
		echo $checked;
	}
}
