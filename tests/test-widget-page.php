<?php
/**
 * Class WidgetPage
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * WidgetPage test case.
 */
class WidgetPage extends WP_UnitTestCase {

	/**
	 * Test password protection and private page content in the widget.
	 * ウィジェットのパスワード保護と非公開ページの本文表示を確認する。
	 *
	 * @return void
	 */
	public function test_display_page() {
		$original_cookies = $_COOKIE;
		$original_user    = get_current_user_id();
		$original_pageid  = isset( $GLOBALS['widget_pageid'] ) ? $GLOBALS['widget_pageid'] : null;
		$cookie_name      = 'wp-postpass_' . COOKIEHASH;
		$widget           = new WP_Widget_vkExUnit_widget_page();
		$cases            = array(
			array(
				'status'              => 'publish',
				'password'            => '',
				'cookie'              => '',
				'protected'           => false,
				'test_condition_name' => '公開ページは本文を表示する',
			),
			array(
				'status'              => 'private',
				'password'            => '',
				'cookie'              => '',
				'protected'           => false,
				'test_condition_name' => '非公開ページも本文を表示する',
			),
			array(
				'status'              => 'publish',
				'password'            => 'secret',
				'cookie'              => '',
				'protected'           => true,
				'test_condition_name' => '未認証では本文の代わりにフォームを表示する',
			),
			array(
				'status'              => 'publish',
				'password'            => 'secret',
				'cookie'              => 'wrong',
				'protected'           => true,
				'test_condition_name' => '誤ったパスワードではフォームを表示する',
			),
			array(
				'status'              => 'publish',
				'password'            => 'secret',
				'cookie'              => 'secret',
				'protected'           => false,
				'test_condition_name' => '認証済みでは本文を表示する',
			),
		);

		// Use the same password cookie hash as WordPress.
		// WordPress と同じパスワード Cookie のハッシュを作成する.
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$hasher = new PasswordHash( 8, true );
		wp_set_current_user( 0 );
		try {
			foreach ( $cases as $case ) {
				unset( $_COOKIE[ $cookie_name ] );
				if ( $case['cookie'] ) {
					$_COOKIE[ $cookie_name ] = $hasher->HashPassword( $case['cookie'] );
				}
				$page_id = self::factory()->post->create(
					array(
						'post_type'     => 'page',
						'post_status'   => $case['status'],
						'post_password' => $case['password'],
						'post_title'    => 'Widget page title',
						'post_content'  => 'Widget protected content marker',
					)
				);

				// Capture the complete widget, including its title and wrappers.
				// タイトルと外枠を含めてウィジェットの出力を取得する.
				ob_start();
				try {
					$widget->display_page(
						array(
							'before_widget' => '<section>',
							'after_widget'  => '</section>',
							'before_title'  => '<h2>',
							'after_title'   => '</h2>',
						),
						array(
							'page_id'   => $page_id,
							'set_title' => 'title-page',
						)
					);
				} finally {
					$output = ob_get_clean();
				}
				$this->assertStringContainsString( '<h2>Widget page title</h2>', $output, $case['test_condition_name'] );
				$this->assertStringStartsWith( '<section>', $output );
				$this->assertStringEndsWith( '</section>', $output );
				if ( $case['protected'] ) {
					$this->assertStringContainsString( 'post-password-form', $output, $case['test_condition_name'] );
					$this->assertStringNotContainsString( 'Widget protected content marker', $output, $case['test_condition_name'] );
				} else {
					$this->assertStringContainsString( 'Widget protected content marker', $output, $case['test_condition_name'] );
					$this->assertStringNotContainsString( 'post-password-form', $output, $case['test_condition_name'] );
				}
			}
		} finally {
			$_COOKIE = $original_cookies;
			wp_set_current_user( $original_user );
			if ( null === $original_pageid ) {
				unset( $GLOBALS['widget_pageid'] );
			} else {
				$GLOBALS['widget_pageid'] = $original_pageid;
			}
		}
	}

	/**
	 * WP_Widget_vkExUnit_widget_page::widget_title() は set_title / page_id 欠落や
	 * 存在しないページIDでも Undefined array key / read property on null を出さない。
	 */
	function test_widget_title() {
		$page_id = wp_insert_post(
			array(
				'post_title'  => 'ウィジェット用固定ページ',
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);

		$test_cases = array(
			array(
				'test_condition_name' => 'set_title=title-widget かつ title 入力あり => 入力タイトルを表示（正常系）',
				'instance'            => array(
					'set_title' => 'title-widget',
					'title'     => 'ウィジェットタイトル',
					'page_id'   => $page_id,
				),
				'expected_title'      => 'ウィジェットタイトル',
				'expected_display'    => true,
			),
			array(
				'test_condition_name' => 'set_title=title-page かつ title キーなし => 固定ページのタイトルを表示（正常系）',
				'instance'            => array(
					'set_title' => 'title-page',
					'page_id'   => $page_id,
				),
				'expected_title'      => 'ウィジェット用固定ページ',
				'expected_display'    => true,
			),
			array(
				'test_condition_name' => '空のインスタンス（set_title / page_id / title 全て未設定）=> Undefined array key を出さず非表示（異常系）',
				'instance'            => array(),
				'expected_title'      => null,
				'expected_display'    => false,
			),
			array(
				'test_condition_name' => 'set_title=title-page かつ存在しないページID => read property on null を出さず空タイトル（境界値）',
				'instance'            => array(
					'set_title' => 'title-page',
					'page_id'   => 99999999,
				),
				'expected_title'      => '',
				'expected_display'    => true,
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = WP_Widget_vkExUnit_widget_page::widget_title( $case['instance'] );
			$this->assertSame( $case['expected_title'], $actual['title'], $case['test_condition_name'] . ' / title' );
			$this->assertSame( $case['expected_display'], $actual['display'], $case['test_condition_name'] . ' / display' );
		}
	}

	/**
	 * A single example test.
	 */

	// 子ページインデックス機能がアクティブかどうか
	function test_is_active_child_page_index() {
		$tests = array(
			array(
				'active_childPageIndex' => null, // 5.7.4 以前を利用で一度も有効化設定を保存していないユーザー
				'correct'               => true,
			),
			array(
				'active_childPageIndex' => true, // 有効化設定で保存している or 5.7.5以降のユーザー
				'correct'               => true,
			),
			array(
				'active_childPageIndex' => false, // 無効化しているユーザー
				'correct'               => false,
			),
		);

		foreach ( $tests as $key => $value ) {
			$resurt = WP_Widget_vkExUnit_widget_page::is_active_child_page_index( $value );
			$this->assertEquals( $value['correct'], $resurt );
		}
	}

	// 先祖階層からのページリスト表示機能がアクティブかどうか
	function test_is_active_page_list_ancestor() {
		$tests = array(
			array(
				'active_pageList_ancestor' => null, // 5.7.4 以前を利用で一度も有効化設定を保存していないユーザー
				'correct'                  => true,
			),
			array(
				'active_pageList_ancestor' => true, // 有効化設定で保存している or 5.7.5以降のユーザー
				'correct'                  => true,
			),
			array(
				'active_pageList_ancestor' => false, // 無効化しているユーザー
				'correct'                  => false,
			),
		);

		foreach ( $tests as $key => $value ) {
			$resurt = WP_Widget_vkExUnit_widget_page::is_active_page_list_ancestor( $value );
			$this->assertEquals( $value['correct'], $resurt );
		}
	}

	function test_widget_page() {
		// テスト用の投稿を追加する

		// 投稿ステータスが「公開」の固定ページを作成
		$post       = array(
			'post_name'   => 'test-page-slug',
			'post_title'  => '固定ページのタイトルです',
			'post_status' => 'publish',
			'post_type'   => 'page',
		);
		$id_publish = wp_insert_post( $post );

		// 投稿ステータスが「非公開」の固定ページを作成
		$post       = array(
			'post_name'   => 'test-page-slug',
			'post_title'  => '固定ページのタイトルです（非公開）',
			'post_status' => 'private',
			'post_type'   => 'page',
		);
		$id_private = wp_insert_post( $post );

		$test_array = array(

			// versiton - 5.4
			array(
				'title'           => null,
				'set_title'       => null,
				'page_id'         => $id_publish, // いくつでも関係ないはず
				'title_correct'   => null,
				'display_correct' => false,
			),
			array(
				'title'           => null,
				'set_title'       => true,
				'page_id'         => $id_publish, // いくつでも関係ないはず
				'title_correct'   => '固定ページのタイトルです',
				'display_correct' => true,
			),

			// versiton 5.4 -
			array(
				'title'           => 'ウィジェットに入力されたタイトル',
				'set_title'       => 'title-widget',
				'page_id'         => $id_publish, // いくつでも関係ないはず
				'title_correct'   => 'ウィジェットに入力されたタイトル',
				'display_correct' => true,
			),
			array(
				'title'           => 'ウィジェットに入力されたタイトル',
				'set_title'       => 'title-hidden',
				'page_id'         => $id_publish, // いくつでも関係ないはず
				'title_correct'   => '',
				'display_correct' => false,
			),
			array(
				'title'           => 'ウィジェットに入力されたタイトル',
				'set_title'       => 'title-page',
				'page_id'         => $id_publish,
				'title_correct'   => '固定ページのタイトルです',
				'display_correct' => true,
			),
			array(
				'title'           => '',
				'set_title'       => 'title-page',
				'page_id'         => $id_publish,
				'title_correct'   => '固定ページのタイトルです',
				'display_correct' => true,
			),
			array(
				'title'           => '',
				'set_title'       => 'title-page',
				'page_id'         => $id_private,
				'title_correct'   => '固定ページのタイトルです（非公開）',
				'display_correct' => true,
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_widget_page' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		foreach ( $test_array as $key => $test_value ) {
			// instanceに投げる変数を代入
			$instance['title']     = $test_value['title'];
			$instance['set_title'] = $test_value['set_title'];
			$instance['page_id']   = $test_value['page_id'];

			// widget_title() で タイトル情報を取得
			$widget_title = WP_Widget_vkExUnit_widget_page::widget_title( $instance );
			// print PHP_EOL;
			// print 'widget_title         :'.$widget_title['title'].PHP_EOL;
			// print 'widget_title correct :'.$test_value['title_correct'].PHP_EOL;
			// print 'widget_display         :'.$widget_title['display'].PHP_EOL;
			// print 'widget_display_correct :'.$test_value['display_correct'].PHP_EOL;
			// 取得できたタイトルの値と、想定する正しいタイトル名が等しいかテスト
			$this->assertEquals( $test_value['title_correct'], $widget_title['title'] );
			$this->assertEquals( $test_value['display_correct'], $widget_title['display'] );
		}

		$this->assertTrue( true );
	}
}
