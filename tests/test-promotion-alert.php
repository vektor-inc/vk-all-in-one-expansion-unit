<?php
/**
 * Promotion Disclosure Test
 *
 * @package VK All in One Expansion Unit
 */

require_once __DIR__ . '/helpers/trait-veu-html-assertions.php';
require_once __DIR__ . '/helpers/trait-veu-textarea-values.php';

/**
 * Promotion Disclosure Test
 */
class PromotionAlertTest extends WP_UnitTestCase {

	use VEU_Test_Html_Assertions;
	use VEU_Test_Textarea_Values;

	public function set_up() {
		parent::set_up();

		// アイコンアクセサビリティのテストが影響するのでフィルターを外す
		remove_filter( 'the_content', array( 'VEU_Icon_Accessibility', 'add_aria_hidden_to_fontawesome' ) );
		remove_filter( 'render_block', array( 'VEU_Icon_Accessibility', 'add_aria_hidden_to_fontawesome' ), 10 );
	}

	/**
	 * テストデータ作成
	 */
	public function setup_data() {

		// 投稿タイプイベントを作成
		register_post_type(
			'event',
			array(
				'label'       => 'Event',
				'has_archive' => true,
				'public'      => true,
			)
		);

		// イベントにイベントカテゴリーを関連付け
		register_taxonomy(
			'event_cat',
			'event',
			array(
				'label'        => 'Event Category',
				'rewrite'      => array( 'slug' => 'event_cat' ),
				'hierarchical' => true,
			)
		);

		// カテゴリ「テスト」を追加
		$catarr              = array(
			'cat_name'          => 'Category Test',
			'category_nicename' => 'category-test',
		);
		$data['category_id'] = wp_insert_category( $catarr );

		// イベントカテゴリ「テスト」を追加
		$args                 = array(
			'slug' => 'event-category-test',
		);
		$term_info            = wp_insert_term( 'Event Category Test', 'event_cat', $args );
		$data['event_cat_id'] = $term_info['term_id'];

		// 投稿「テスト01」を追加
		$post               = array(
			'post_title'    => 'Post Test 01',
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_content'  => 'Post Test 01',
			'post_category' => array( $data['category_id'] ),
		);
		$data['post_id_01'] = wp_insert_post( $post );
		add_post_meta( $data['post_id_01'], 'veu_display_promotion_alert', 'common' );

		// 投稿「テスト02」を追加
		$post               = array(
			'post_title'    => 'Post Test 02',
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_content'  => 'Post Test 02',
			'post_category' => array( $data['category_id'] ),
		);
		$data['post_id_02'] = wp_insert_post( $post );
		add_post_meta( $data['post_id_02'], 'veu_display_promotion_alert', 'display' );

		// 投稿「テスト03」を追加
		$post               = array(
			'post_title'    => 'Post Test 03',
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_content'  => 'Post Test 03',
			'post_category' => array( $data['category_id'] ),
		);
		$data['post_id_03'] = wp_insert_post( $post );
		add_post_meta( $data['post_id_03'], 'veu_display_promotion_alert', 'hide' );

		// 固定ページ「テスト0１」を追加
		$post               = array(
			'post_title'   => 'Page Test 01',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => 'Page Test 01',
		);
		$data['page_id_01'] = wp_insert_post( $post );
		add_post_meta( $data['page_id_01'], 'veu_display_promotion_alert', 'common' );

		// 固定ページ「テスト02」を追加
		$post               = array(
			'post_title'   => 'Page Test 02',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => 'Page Test 02',
		);
		$data['page_id_02'] = wp_insert_post( $post );
		add_post_meta( $data['page_id_02'], 'veu_display_promotion_alert', 'display' );

		// 固定ページ「テスト03」を追加
		$post               = array(
			'post_title'   => 'Page Test 03',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => 'Page Test 03',
		);
		$data['page_id_03'] = wp_insert_post( $post );
		add_post_meta( $data['page_id_03'], 'veu_display_promotion_alert', 'hide' );

		// イベント「テスト01」を追加
		$post                = array(
			'post_title'   => 'Event Test 01',
			'post_type'    => 'event',
			'post_status'  => 'publish',
			'post_content' => 'Event Test 01',
		);
		$data['event_id_01'] = wp_insert_post( $post );
		wp_set_object_terms( $data['event_id_01'], 'event_category_name', 'event_cat' );
		add_post_meta( $data['event_id_01'], 'veu_display_promotion_alert', 'common' );

		// イベント「テスト02」を追加
		$post                = array(
			'post_title'   => 'Event Test 02',
			'post_type'    => 'event',
			'post_status'  => 'publish',
			'post_content' => 'Event Test 02',
		);
		$data['event_id_02'] = wp_insert_post( $post );
		wp_set_object_terms( $data['event_id_02'], 'event_category_name', 'event_cat' );
		add_post_meta( $data['event_id_02'], 'veu_display_promotion_alert', 'display' );

		// イベント「テスト03」を追加
		$post                = array(
			'post_title'   => 'Event Test 03',
			'post_type'    => 'event',
			'post_status'  => 'publish',
			'post_content' => 'Event Test 03',
		);
		$data['event_id_03'] = wp_insert_post( $post );
		wp_set_object_terms( $data['event_id_03'], 'event_category_name', 'event_cat' );
		add_post_meta( $data['event_id_03'], 'veu_display_promotion_alert', 'hide' );

		return $data;
	}

	public function test_is_display() {

		$data = self::setup_data();

		$test_array = array(
			/*
			投稿タイプ：投稿 */
			// オプション：表示、メタ：共通
			array(
				'post_id' => $data['post_id_01'],
				'options' => array(
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => true,
			),
			// オプション：非表示、メタ：共通
			array(
				'post_id' => $data['post_id_01'],
				'options' => array(
					'alert-display' => array(
						'post' => 'hide',
					),
				),
				'correct' => false,
			),
			// オプション：表示、メタ：表示
			array(
				'post_id' => $data['post_id_02'],
				'options' => array(
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => true,
			),
			// オプション：非表示、メタ：表示
			array(
				'post_id' => $data['post_id_02'],
				'options' => array(
					'alert-display' => array(
						'post' => 'hide',
					),
				),
				'correct' => true,
			),
			// オプション：表示、メタ：非表示
			array(
				'post_id' => $data['post_id_03'],
				'options' => array(
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => false,
			),
			// オプション：非表示、メタ：非表示
			array(
				'post_id' => $data['post_id_03'],
				'options' => array(
					'alert-display' => array(
						'post' => 'hide',
					),
				),
				'correct' => false,
			),
			/*
			投稿タイプ：固定ページ */
			// オプション：表示、メタ：共通
			array(
				'post_id' => $data['page_id_01'],
				'options' => array(
					'alert-display' => array(
						'page' => 'display',
					),
				),
				'correct' => true,
			),
			// オプション：非表示、メタ：共通
			array(
				'post_id' => $data['page_id_01'],
				'options' => array(
					'alert-display' => array(
						'page' => 'hide',
					),
				),
				'correct' => false,
			),
			// オプション：表示、メタ：表示
			array(
				'post_id' => $data['page_id_02'],
				'options' => array(
					'alert-display' => array(
						'page' => 'display',
					),
				),
				'correct' => true,
			),
			// オプション：非表示、メタ：表示
			array(
				'post_id' => $data['page_id_02'],
				'options' => array(
					'alert-display' => array(
						'page' => 'hide',
					),
				),
				'correct' => true,
			),
			// オプション：表示、メタ：非表示
			array(
				'post_id' => $data['page_id_03'],
				'options' => array(
					'alert-display' => array(
						'page' => 'display',
					),
				),
				'correct' => false,
			),
			// オプション：非表示、メタ：非表示
			array(
				'post_id' => $data['page_id_03'],
				'options' => array(
					'alert-display' => array(
						'page' => 'hide',
					),
				),
				'correct' => false,
			),
			/*
			投稿タイプ：イベント */
			// オプション：表示、メタ：共通
			array(
				'post_id' => $data['event_id_01'],
				'options' => array(
					'alert-display' => array(
						'event' => 'display',
					),
				),
				'correct' => true,
			),
			// オプション：非表示、メタ：共通
			array(
				'post_id' => $data['event_id_01'],
				'options' => array(
					'alert-display' => array(
						'event' => 'hide',
					),
				),
				'correct' => false,
			),
			// オプション：表示、メタ：表示
			array(
				'post_id' => $data['event_id_02'],
				'options' => array(
					'alert-display' => array(
						'event' => 'display',
					),
				),
				'correct' => true,
			),
			// オプション：非表示、メタ：表示
			array(
				'post_id' => $data['event_id_02'],
				'options' => array(
					'alert-display' => array(
						'event' => 'hide',
					),
				),
				'correct' => true,
			),
			// オプション：表示、メタ：非表示
			array(
				'post_id' => $data['event_id_03'],
				'options' => array(
					'alert-display' => array(
						'event' => 'display',
					),
				),
				'correct' => false,
			),
			// オプション：非表示、メタ：非表示
			array(
				'post_id' => $data['event_id_03'],
				'options' => array(
					'alert-display' => array(
						'event' => 'hide',
					),
				),
				'correct' => false,
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'Promotion Disclosure Condition Test' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print PHP_EOL;

		foreach ( $test_array as $test_value ) {

			// Set site name
			update_option( 'vkExUnit_PA', $test_value['options'] );

			$return  = VEU_Promotion_Alert::is_display( $test_value['post_id'] );
			$correct = $test_value['correct'];

			$this->assertEquals( $correct, $return );

			// print PHP_EOL;
			// print 'correct ::::' . $correct . PHP_EOL;
			// print 'return  ::::' . $return . PHP_EOL;

		}
	}

	public function test_get_alert_content() {

		$data = self::setup_data();

		$test_array = array(
			array(
				'name'    => 'No alert text and content',
				'options' => array(
					'alert-text'    => '',
					'alert-content' => '',
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => '',
			),
			array(
				'name'    => 'No alert content',
				'options' => array(
					'alert-text'    => 'aaaa',
					'alert-content' => '',
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--text"><span class="veu_promotion-alert__icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span><span class="veu_promotion-alert__text">aaaa</span></div></div>',
			),
			array(
				'name'    => 'No alert text',
				'options' => array(
					'alert-text'    => '',
					'alert-content' => 'bbbb',
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom">bbbb</div></div>',
			),
			array(
				'name'    => 'Normal text and content',
				'options' => array(
					'alert-text'    => 'aaaa',
					'alert-content' => 'bbbb',
					'alert-display' => array(
						'post' => 'display',
					),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom">bbbb</div></div>',
			),
			// XSS属性の削除をテスト
			array(
				'name'    => 'XSS content',
				'options' => array(
					'alert-content' => '<div onmouseover="alert(\'XSS\')">Hover me!</div>',
					'alert-display' => array( 'post' => 'display' ),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom"><div>Hover me!</div></div></div>',
			),
			array(
				'name'    => 'XSS content image onerror',
				'options' => array(
					'alert-content' => '<img src="#" onerror="alert(\'XSS\')"/>',
					'alert-display' => array( 'post' => 'display' ),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom"><img decoding="async" src="#" /></div></div>',
			),
			array(
				'name'    => 'XSS content script',
				'options' => array(
					'alert-content' => '<script src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-XXXXX" crossorigin="anonymous"></script>',
					'alert-display' => array( 'post' => 'display' ),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom"></div></div>',
			),
			array(
				'name'    => 'XSS content a tag js',
				'options' => array(
					'alert-content' => '<a href="javascript:alert(\'XSS\')">Click me!</a>',
					'alert-display' => array( 'post' => 'display' ),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom"><a href="alert(&apos;XSS&apos;)">Click me!</a></div></div>',
			),
			array(
				'name'    => 'XSS content iframe',
				'options' => array(
					'alert-content' => '<iframe src="javascript:alert(\'XSS\')"></iframe>',
					'alert-display' => array( 'post' => 'display' ),
				),
				'correct' => '<div class="veu_promotion-alert" data-nosnippet><div class="veu_promotion-alert__content--custom"></div></div>',
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'Promotion Disclosure Content Test' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print PHP_EOL;

		foreach ( $test_array as $test_value ) {

			// Set site name
			update_option( 'vkExUnit_PA', $test_value['options'] );

			$this->go_to( get_permalink( $data['post_id_01'] ) );

			$options = get_option( 'vkExUnit_common_options' );

			// var_dump($options['active_icon_accessibility']);

			$return  = VEU_Promotion_Alert::get_alert_content();
			$correct = $test_value['correct'];

			$this->assert_html_same( $correct, $return, $test_value['name'] );

			// print PHP_EOL;
			// print 'correct ::::' . $correct . PHP_EOL;
			// print 'return  ::::' . $return . PHP_EOL;

		}
	}

	/**
	 * 設定画面の「カスタム表記内容」の入力欄に保存値がそのまま表示され、表示された値を保存し直しても変わらないか。
	 * Check that the "Custom Disclosure Content" field on the settings page shows the saved value as-is, and that saving the shown value again does not change it.
	 *
	 * 設定画面の HTML を出力し、ブラウザと同じ読み方で入力欄の値を取り出して、メイン設定画面の保存処理へ送り直す。
	 * 保存時に wp_kses() を通るため、表示で &lt; が < に戻ると、保存し直したときにタグとして除去される。
	 * Render the settings HTML, read the field value the way a browser does, and send it back to the Main Setting save.
	 * The save runs wp_kses(), so if the display turns &lt; back into <, saving again removes it as a tag.
	 */
	public function test_render_setting() {
		global $vkExUnit_options;

		// submit_button() は管理画面でのみ読み込まれるため、テストでは手動で読み込む。
		// submit_button() is only loaded on admin screens, so load it manually in the test.
		require_once ABSPATH . 'wp-admin/includes/template.php';

		// 保存対象の一覧（グローバル変数）を退避し、プロモーション表記だけを登録する（テストの最後に戻す）。
		// Back up the list of save targets (a global) and register only the promotion disclosure (restored at the end of the test).
		$backup_vkexunit_options = $vkExUnit_options;
		$vkExUnit_options        = array();
		VEU_Promotion_Alert::option_init();

		// &lt; &gt; &amp; で、記号を文字として表示する表記。
		// A disclosure that shows symbols as text with &lt; &gt; &amp;.
		$entity_content = '<p class="pr-note">&lt;PR&gt; この記事には広告 &amp; プロモーションが含まれています</p>';
		// 文字参照を含まない、通常のタグと文字の表記。
		// An ordinary disclosure with tags and text but no character references.
		$normal_content = '<div class="pr-note"><p>この記事にはアフィリエイト広告が含まれています</p></div>';

		$test_cases = array(
			array(
				'test_condition_name' => '&lt; &gt; &amp; を含む表記を保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => $entity_content,
				'expected'            => $entity_content,
			),
			array(
				'test_condition_name' => '文字参照を含まない通常のタグと文字の表記を保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => $normal_content,
				'expected'            => $normal_content,
			),
			array(
				'test_condition_name' => '入力欄が空 => 空のまま（境界値）',
				'input'               => '',
				'expected'            => '',
			),
		);

		try {
			foreach ( $test_cases as $case ) {
				delete_option( 'vkExUnit_PA' );

				// 管理画面から送信された $_POST と同じく、スラッシュを付けて保存する。
				// Save with slashes added, the same as the $_POST submitted from the admin screen.
				veu_main_sanitaize_and_update( wp_slash( array( 'vkExUnit_PA' => array( 'alert-content' => $case['input'] ) ) ) );

				// 表示 → 送り直しを 2 回繰り返し、入力欄の値と保存値が変わらない事を確かめる。
				// Repeat render -> resubmit twice and check that neither the field value nor the saved value changes.
				for ( $round = 1; $round <= 2; $round++ ) {
					ob_start();
					VEU_Promotion_Alert::render_setting();
					$shown = $this->get_textarea_values( ob_get_clean(), 'vkExUnit_PA[alert-content]' );
					$this->assertSame( array( $case['expected'] ), $shown, $case['test_condition_name'] . ' / ' . $round . ' 回目の表示' );

					veu_main_sanitaize_and_update( wp_slash( array( 'vkExUnit_PA' => array( 'alert-content' => isset( $shown[0] ) ? $shown[0] : '' ) ) ) );
					$saved = get_option( 'vkExUnit_PA' );
					$this->assertSame( $case['expected'], $saved['alert-content'], $case['test_condition_name'] . ' / ' . $round . ' 回目の再保存' );
				}
			}
		} finally {
			// 保存値と保存対象の一覧を元に戻す。
			// Restore the saved value and the list of save targets.
			delete_option( 'vkExUnit_PA' );
			$vkExUnit_options = $backup_vkexunit_options;
		}
	}
}
