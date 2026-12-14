<?php
/**
 * CTA ブロックを追加
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// フィルターフックを追加
// フルサイト編集意では本文欄を経由しないため、CTAのコンテンツに対して WordPress が通常の投稿に行っているものと同じ処理をする
// Add fiter for render post content( Cope with FSE )
add_filter( 'veu_cta_content', 'do_blocks', 9 );
add_filter( 'veu_cta_content', 'wptexturize' );
add_filter( 'veu_cta_content', 'convert_smilies', 20 );
add_filter( 'veu_cta_content', 'shortcode_unautop' );
add_filter( 'veu_cta_content', 'prepend_attachment' );
add_filter( 'veu_cta_content', 'wp_filter_content_tags' );
add_filter( 'veu_cta_content', 'do_shortcode', 11 );
add_filter( 'veu_cta_content', 'capital_P_dangit', 11 );

/**
 * CTA ブロックを追加
 */
function veu_register_cta_block() {

	$asset_file = include plugin_dir_path( __FILE__ ) . '/build/block.asset.php';

	wp_register_script(
		'veu-block-cta',
		plugin_dir_url( __FILE__ ) . '/build/block.js',
		$asset_file['dependencies'],
		VEU_VERSION,
		true
	);

	register_block_type(
		__DIR__,
		array(
			'attributes'      => array_merge(
				array(
					'className' => array(
						'type'    => 'string',
						'default' => '',
					),
					'postId'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				veu_common_attributes()
			),
			'editor_script'   => 'veu-block-cta',
			'editor_style'    => 'veu-block-editor',
			'render_callback' => 'veu_cta_block_callback',
			'supports'        => array(),
		)
	);

	// CTA のカスタムフィールドをブロックエディタで読めるように.
	$args       = array(
		'public' => true,
	);
	$post_types = get_post_types( $args, 'names' );

	foreach ( $post_types  as $key => $post_type ) {
		register_post_meta(
			$post_type,
			'vkexunit_cta_each_option',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);
	}
}
add_action( 'init', 'veu_register_cta_block', 15 );

/**
 * Gutenberg ブロックにスタイルを適用
 */
function veu_cta_block_enqueue_styles() {
	// 管理画面（エディタ）でのみ適用
	if ( is_admin() ) {
		wp_enqueue_style(
			'vk-call-to-action-style-editor',
			plugin_dir_url( __DIR__ ) . 'assets/css/style.css',
			array(),
			filemtime( plugin_dir_path( __DIR__ ) . 'assets/css/style.css' )
		);
	}
}
add_action( 'enqueue_block_assets', 'veu_cta_block_enqueue_styles' );

/**
 * 翻訳を設定
 */
function veu_cta_block_translation() {
	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'veu-block-cta', 'vk-all-in-one-expansion-unit' );
	}
}
add_action( 'init', 'veu_cta_block_translation', 15 );


function veu_cta_block_data() {
	// CTA のリストを取得
	$args      = array(
		'post_type'  => 'cta',
		'nopaging'   => true,
		'post_count' => -1,
	);
	$cta_posts = get_posts( $args );

	if ( $cta_posts ) {
		$cta_posts_exist = 'true';
	} else {
		$cta_posts_exist = 'false';
	}

	// CTA の選択肢の配列を作成.
	$cta_options = array();

	foreach ( $cta_posts as $cta_post ) {
		$cta_options[] = array(
			'value' => $cta_post->ID,
			'label' => $cta_post->post_title,
		);
	}

	// ランダムを先頭に追加.
	array_unshift(
		$cta_options,
		array(
			'value' => 'random',
			'label' => __( 'Random', 'vk-all-in-one-expansion-unit' ),
		)
	);

	// 「選択してください」を先頭に追加.
	array_unshift(
		$cta_options,
		array(
			'value' => '',
			'label' => __( 'Please Select', 'vk-all-in-one-expansion-unit' ),
		)
	);

	// CTA のリストをブロック側に送信.
	wp_localize_script(
		'veu-block-cta',
		'veuBlockOption',
		array(
			'cta_option'      => $cta_options,
			'cta_posts_exist' => $cta_posts_exist,
			'admin_url'       => admin_url(),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'veu_cta_block_data' );

/**
 * Render the CTA block.
 * CTA ブロックの表示内容を生成する。
 *
 * @param array  $attributes ブロック属性 / Block attributes.
 * @param string $content    ブロックの内容 / Block content.
 * @return string 表示用 HTML / Rendered HTML.
 */
function veu_cta_block_callback( $attributes, $content ) {
	$attributes = wp_parse_args(
		$attributes,
		array(
			'postId'    => '',
			'className' => '',
		)
	);

	$content = '';

	global $post;
	$post_config = '';
	if ( $post instanceof WP_Post ) {
		// 表示（CTA配置）側ページの CTA 表示設定を取得.
		$post_config = get_post_meta( $post->ID, 'vkexunit_cta_each_option', true );
	}

	// 表示（CTA配置）側のページでCTAを非表示に指定されていなかったら表示する
	if ( 'disable' !== $post_config ) {
		if ( ! empty( $attributes['postId'] ) ) {
			$cta_id = 'random' !== $attributes['postId'] ? $attributes['postId'] : Vk_Call_To_Action::cta_id_random();

			// Vk_Call_To_Action::cta_id_random() では該当する CTA がない場合 null が帰ってくる
			// get_post( $id, $output, $filter ); は $id が null の場合は現在の投稿を返すのでそれを阻止する条件分岐
			if ( $cta_id !== null ) {
				// CTA 用の投稿で公開済みのものだけを取得（他の投稿タイプ・下書き・非公開を表示しない）.
				$cta_post = Vk_Call_To_Action::get_cta_post( $cta_id );
				if ( ( empty( $cta_post ) && 'random' !== $attributes['postId'] ) ||
					( ! empty( $cta_post ) && ( 'trash' === $cta_post->post_status ) )
					) {
					// IDが指定されているが、指定されたIの CTA が存在しない場合はエラーを表示.
					if ( $post instanceof WP_Post && is_user_logged_in() && current_user_can( 'edit_page', $post->ID ) ) {
						// 編集権限があるユーザーにのみ表示
						// is_admin() が効かない && block.jsx 側で指定idのCTAが存在するかどうか判定するために、
						// wp.data.select( 'core' ).getEntityRecords( 'postType', 'post', { per_page: -1, include: postId } ) したが取得できなかったため、current_user_can で判定.
						$content .= '<div class="alert alert-warning">';
						$content .= '<div class="alert-title">' . __( 'Specified CTA does not exist.', 'vk-all-in-one-expansion-unit' ) . '</div>';
						$content .= '</div>';
					}
				} elseif ( ! empty( $cta_post ) ) {
					$class_name = 'veu-cta-block';
					if ( ! empty( $attributes['className'] ) ) {
						$class_name .= ' ' . $attributes['className'];
					}

					// 最後に wp_kses_post でエスケープはしているが、wp_kses_post は style は通してしまうので、
					// クラス名入力欄に " style="background-color:red" など入力されると通してしまうため esc_attr でエスケープ.
					$content .= '<div class="' . esc_attr( $class_name ) . '">';

					// 本文に入力がある場合は本文を表示.
					$cta_content = $cta_post->post_content;
					if ( ! empty( $cta_content ) && 'veu_cta_normal' !== $cta_post->vkExUnit_cta_use_type ) {
						$content .= apply_filters( 'veu_cta_content', $cta_content );
					} else {
						$fa = '';

						if ( class_exists( 'Vk_Font_Awesome_Versions' ) ) {
							$fa = Vk_Font_Awesome_Versions::print_fa();
						}

						$btn_text   = get_post_meta( $cta_id, 'vkExUnit_cta_button_text', true );
						$btn_before = get_post_meta( $cta_id, 'vkExUnit_cta_button_icon_before', true );

						if ( $btn_before ) {
							$raw = trim( (string) $btn_before );
							if ( strpos( $raw, '<i' ) !== false ) {
								// <i>タグが入っているケース
								preg_match( '/<i[^>]*class=["\']([^"\']+)/', $raw, $m );
								$icon_class = $m[1] ?? '';
							} else {
								// クラス名のみが入っているケース
								$icon_class = $raw;
							}

							// ボタンラベルの前に置く装飾アイコン。同じボタン内にラベルテキストがあるため読み上げから除外する。
							// トグル非依存で属性を揃えるためインラインで付与する（render_block フィルタは付与済み aria-hidden をスキップするので二重付与にならない）。
							// Decorative icon before the button label; the label text is in the same button, so hide it from screen readers.
							// Added inline so the attribute is present regardless of the toggle ( the render_block filter skips <i> that already has aria-hidden, so it is not applied twice ).
							$btn_before = $icon_class
								? '<i class="' . $fa . esc_attr( $icon_class ) . ' font_icon" aria-hidden="true"></i> '
								: '';
						}

						$btn_after = get_post_meta( $cta_id, 'vkExUnit_cta_button_icon_after', true );

						if ( $btn_after ) {
							$raw = trim( (string) $btn_after );
							if ( strpos( $raw, '<i' ) !== false ) {
								// <i>タグが入っているケース
								preg_match( '/<i[^>]*class=["\']([^"\']+)/', $raw, $m );
								$icon_class = $m[1] ?? '';
							} else {
								// クラス名のみが入っているケース
								$icon_class = $raw;
							}
							// ボタンラベルの後に置く装飾アイコン。同じボタン内にラベルテキストがあるため読み上げから除外する（トグル非依存でインライン付与）。
							// Decorative icon after the button label; the label text is in the same button, so hide it from screen readers ( added inline, toggle-independent ).
							$btn_after = $icon_class
								? '<i class="' . $fa . esc_attr( $icon_class ) . ' font_icon" aria-hidden="true"></i> '
								: '';
						}

						$url   = esc_url( get_post_meta( $cta_id, 'vkExUnit_cta_url', true ) );
						$text  = get_post_meta( $cta_id, 'vkExUnit_cta_text', true );
						$text  = preg_replace( '/\n/', '<br/>', $text );
						$imgid = get_post_meta( $cta_id, 'vkExUnit_cta_img', true );

						$image_position = get_post_meta( $cta_id, 'vkExUnit_cta_img_position', true );

						if ( ! $image_position ) {
							$image_position = Vk_Call_To_Action::IMAGE_POSITION_DEFAULT;
						}

						$content .= '<section class="veu_cta" id="veu_cta-' . esc_attr( $cta_id ) . '">';
						// タイトルはこれまでフィルタされておらず、改行調整などに <br> を入れている運用があるため esc_html() は使えない。
						// wp_kses_post() なら <script> や on* 属性は除去され、同テンプレート内の本文・ボタンラベルとも処理が揃う。
						// The title has never been filtered and is sometimes given a <br> for line breaks, so esc_html() cannot be used.
						// wp_kses_post() strips <script> and on* attributes and matches how the body and button label are handled in this template.
						$content .= '<h1 class="cta_title">' . wp_kses_post( $cta_post->post_title ) . '</h1>';
						$content .= '<div class="cta_body">';

						// 別ウィンドウで開くかどうかのカスタムフィールドの値を取得 //////.
						$target_blank = get_post_meta( $cta_id, 'vkExUnit_cta_url_blank', true );

						if ( 'window_self' !== $target_blank ) {
							$target = ' target="_blank"';
						} else {
							$target = '';
						}

						if ( $imgid ) {
							// $image_position はカスタムフィールドの値をそのまま class 属性へ連結するため必ずエスケープする。
							// Always escape $image_position because the custom field value is concatenated into a class attribute.
							$content .= '<div class="cta_body_image cta_body_image_' . esc_attr( $image_position ) . '">';
							$content .= ( $url ) ? '<a href="' . $url . '"' . $target . '>' : '';
							$content .= wp_get_attachment_image( $imgid, 'large' );
							$content .= ( $url ) ? '</a>' : '';
							$content .= '</div>';
						}

						$content .= '<div class="cta_body_txt ' . ( ( $imgid ) ? 'image_exist' : 'image_no' ) . '">';
						$content .= wp_kses_post( do_shortcode( $text ) );
						$content .= '</div>';

						if ( $url && $btn_text ) {
							$content .= '<div class="cta_body_link">';
							$content .= '<a href="' . $url . '" class="btn btn-primary btn-block btn-lg"' . $target . '>';
							// ボタンラベルはカスタムフィールドの値のため、クラシック表示 ( view-actionbox.php ) と同様に許可タグのみへ制限する。
							// The button label comes from a custom field, so restrict it to allowed tags as the classic view ( view-actionbox.php ) does.
							$content .= wp_kses_post( $btn_before . $btn_text . $btn_after );
							$content .= '</a>';
							$content .= '</div>';
						}

						$content .= '</div><!-- [ /.vkExUnit_cta_body ] -->';
						$content .= '</section>';
					}

					$content .= '</div>';

					// Display Edit Button.
					$edit_link = get_edit_post_link( $cta_post->ID );
					if ( $edit_link ) {
						$url      = esc_url( $edit_link );
						$content .= '<div class="veu_adminEdit veu_adminEdit_cta"><a href="' . $url . '" class="btn btn-default" target="_blank">' . esc_html__( 'Edit CTA', 'vk-all-in-one-expansion-unit' ) . '</a></div>';
					}
				}
			}
		}
	}

	return Vk_Call_To_Action::safe_kses_post( $content );
}
