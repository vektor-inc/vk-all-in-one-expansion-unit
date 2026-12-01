<?php
/**
 * Class TemplateTagsTest
 *
 * @package Vk_All_In_One_Expansion_Unit
 */
/*
cd /app
bash setup-phpunit.sh
source ~/.bashrc
cd $(wp plugin path --dir vk-all-in-one-expansion-unit)
phpunit
 */


class TemplateTagsTest extends WP_UnitTestCase {

	/**
	 * vk_sanitize_array() は配列を wp_kses_post でサニタイズし、配列以外は空配列を返す。
	 * （配列以外を渡した際に未定義変数 $return の Notice を出さない事を含めて検証）
	 */
	public function test_vk_sanitize_array() {
		$test_cases = array(
			array(
				'test_condition_name' => '文字列要素の連想配列 => キー構造を保ったまま返す（正常系）',
				'input'               => array(
					'k1' => 'plain text',
					'k2' => 'safe value',
				),
				'expected'            => array(
					'k1' => 'plain text',
					'k2' => 'safe value',
				),
			),
			array(
				'test_condition_name' => '許可タグを含む配列 => 許可タグは保持される（正常系）',
				'input'               => array(
					'html' => '<strong>bold</strong>',
				),
				'expected'            => array(
					'html' => '<strong>bold</strong>',
				),
			),
			array(
				'test_condition_name' => '配列でない文字列 => 空配列を返す（未定義変数 Notice を出さない・境界値）',
				'input'               => 'not an array',
				'expected'            => array(),
			),
			array(
				'test_condition_name' => 'null => 空配列を返す（未定義変数 Notice を出さない・異常系）',
				'input'               => null,
				'expected'            => array(),
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = vk_sanitize_array( $case['input'] );
			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * vk_get_post_type() / veu_get_post_type() のテスト。
	 * Tests vk_get_post_type() / veu_get_post_type().
	 *
	 * 公開側・管理画面それぞれの条件（画面の状態・現在の利用者・$_SERVER['REQUEST_URI']・URL の
	 * クエリ・表示中の投稿）をセットにした条件配列で、返る投稿タイプのスラッグを確かめる。
	 * - $_SERVER['REQUEST_URI'] が未設定（WP-CLI / cron 相当）でも警告を出さない。
	 * - 管理画面かどうかは画面の状態（set_current_screen()）だけで決まり、公開側の URL に
	 *   wp-admin の文字が入っているだけでは管理画面扱いにならない。
	 * - 管理画面では、表示中の投稿 → URL の post_type → URL の post の順に調べる。
	 * - URL の post_type・post が配列、post が数字以外・負数・小数のときは、指定が無いときと同じ扱い。
	 * - URL の post から投稿タイプを調べるのは、現在の利用者がその投稿を閲覧できる場合だけ。
	 * Checks the returned post type slug with condition sets (screen, current user,
	 * $_SERVER['REQUEST_URI'], URL query and current post) for both the front end and the admin:
	 * no warning without REQUEST_URI; "admin" is decided only by the screen, not by "wp-admin" in
	 * a front-end URL; the admin lookup order is current post, URL post_type, then URL post; an
	 * array post_type/post or a non-numeric, negative or decimal post is treated as not given; and
	 * the URL post is used only when the current user can read it.
	 *
	 * 外部互換レイヤーの vk_get_post_type() と、ExUnit 本番が実際に呼ぶ veu_get_post_type()
	 * の両方を同一条件でループして検証する。PHPUnit 実行時は vk_get_post_type() も ExUnit
	 * 自身のコピー（package/template-tags.php）に解決されるため、vk_ 側だけを検証しても
	 * veu_get_post_type() の壊れを検知できない。
	 * Loops both the external compatibility layer vk_get_post_type() and
	 * veu_get_post_type(), which is what ExUnit's production code actually calls, under the
	 * same conditions. Under PHPUnit, vk_get_post_type() also resolves to ExUnit's own copy
	 * (package/template-tags.php), so testing only the vk_ name cannot catch a broken
	 * veu_get_post_type().
	 */
	public function test_vk_get_post_type() {
		global $post;

		// 権限の異なる利用者を用意する（未ログインは 0）.
		// Prepare users with different roles (0 means logged out).
		$user_ids = array(
			''              => 0,
			'administrator' => self::factory()->user->create( array( 'role' => 'administrator' ) ),
			'author'        => self::factory()->user->create( array( 'role' => 'author' ) ),
			'subscriber'    => self::factory()->user->create( array( 'role' => 'subscriber' ) ),
		);

		// 配列を投稿 ID として読むと 1 になるため、ID 1 の投稿を拾わないことを確かめられるよう ID 1 の固定ページを用意する.
		// An array read as a post ID becomes 1, so prepare a page with ID 1 to prove that it is not picked up.
		if ( get_post( 1 ) ) {
			wp_update_post(
				array(
					'ID'        => 1,
					'post_type' => 'page',
				)
			);
		} else {
			wp_insert_post(
				array(
					'import_id'   => 1,
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'ID 1 page',
				)
			);
		}
		$this->assertSame( 'page', get_post_type( 1 ), 'テストの前提: ID 1 の投稿が固定ページとして存在すること' );

		// URL の post に付ける通常の投稿、投稿者が書いた非公開の固定ページと下書き、存在しない投稿 ID を用意する.
		// Prepare a normal post, a private page and a draft written by the author, and a deleted post ID.
		$normal_post_id  = self::factory()->post->create( array( 'post_type' => 'post' ) );
		$private_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'private',
				'post_author' => $user_ids['author'],
			)
		);
		$draft_post_id   = self::factory()->post->create(
			array(
				'post_type'   => 'post',
				'post_status' => 'draft',
				'post_author' => $user_ids['author'],
			)
		);
		$deleted_post_id = self::factory()->post->create( array( 'post_type' => 'post' ) );
		wp_delete_post( $deleted_post_id, true );

		$test_cases = array(
			array(
				'test_condition_name' => '公開側で REQUEST_URI が通常どおり設定されている場合 => post（正常系）',
				'conditions'          => array(
					'screen'      => 'front',
					'user_role'   => '',
					'request_uri' => '/',
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '公開側で任意のパスが REQUEST_URI に設定されている場合 => post（正常系）',
				'conditions'          => array(
					'screen'      => 'front',
					'user_role'   => '',
					'request_uri' => '/sample-page/',
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '公開側で REQUEST_URI が未設定（WP-CLI / cron 相当）の場合 => 警告を出さず post（境界値）',
				'conditions'          => array(
					'screen'      => 'front',
					'user_role'   => '',
					'request_uri' => null,
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '公開側の URL のクエリに wp-admin が入っているだけの場合 => 管理画面扱いにせず、URL の post_type=page は使わず post',
				'conditions'          => array(
					'screen'      => 'front',
					'user_role'   => '',
					'request_uri' => '/?s=wp-admin',
					'get'         => array( 'post_type' => 'page' ),
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '公開側の URL のパスに wp-admin を含むスラッグがある場合 => 管理画面扱いにせず、URL の post_type=page は使わず post',
				'conditions'          => array(
					'screen'      => 'front',
					'user_role'   => '',
					'request_uri' => '/wp-admin-guide/',
					'get'         => array( 'post_type' => 'page' ),
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '管理画面の固定ページの新規作成（post-new.php?post_type=page）=> page（正常系）',
				'conditions'          => array(
					'screen'      => 'page',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post-new.php?post_type=page',
					'get'         => array( 'post_type' => 'page' ),
				),
				'expected_slug'       => 'page',
			),
			array(
				'test_condition_name' => '管理画面の投稿の新規作成（post-new.php?post_type=post）=> post（正常系）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post-new.php?post_type=post',
					'get'         => array( 'post_type' => 'post' ),
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '管理画面で表示中の投稿も URL の post_type も post も無い場合 => false（境界値）',
				'conditions'          => array(
					'screen'      => 'dashboard',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/index.php',
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面の URL の post_type に大文字や記号が入っている場合 => キーに使える文字だけの小文字',
				'conditions'          => array(
					'screen'      => 'edit-post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/edit.php',
					'get'         => array( 'post_type' => 'My_Type-1<b>' ),
				),
				'expected_slug'       => 'my_type-1b',
			),
			array(
				'test_condition_name' => '管理画面の URL の post_type が配列の場合 => post_type の指定が無いときと同じ false（異常系）',
				'conditions'          => array(
					'screen'      => 'edit-post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/edit.php',
					'get'         => array( 'post_type' => array( 'page' ) ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面の URL に post（数字の投稿 ID）だけがある場合 => その投稿の post（正常系）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => (string) $normal_post_id ),
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '管理画面の URL の post が配列の場合 => ID 1 の固定ページを拾わず、post の指定が無いときと同じ false（異常系）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => array( (string) $normal_post_id ) ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面の URL の post が数字以外を含む場合 => 投稿 ID に読み替えず false（異常系）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => $normal_post_id . 'abc' ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面の URL の post が負の数の場合 => 絶対値の投稿を拾わず false（境界値）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => '-' . $normal_post_id ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面の URL の post が小数の場合 => 整数部の投稿を拾わず false（境界値）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => $normal_post_id . '.5' ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面の URL の post が存在しない投稿 ID の場合 => false（境界値）',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => (string) $deleted_post_id ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面で表示中の投稿（ID 1 の固定ページ）と URL の post（投稿）の両方がある場合 => 表示中の投稿の page を優先',
				'conditions'          => array(
					'screen'      => 'page',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => (string) $normal_post_id ),
					'global_post' => 1,
				),
				'expected_slug'       => 'page',
			),
			array(
				'test_condition_name' => '画面の状態が管理画面なら、REQUEST_URI に wp-admin が無くても管理画面として扱う => URL の post の post',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'administrator',
					'request_uri' => '/',
					'get'         => array( 'post' => (string) $normal_post_id ),
				),
				'expected_slug'       => 'post',
			),
			array(
				'test_condition_name' => '管理画面で管理者が URL の post に他人の非公開の固定ページを指定した場合 => 閲覧できるので page',
				'conditions'          => array(
					'screen'      => 'page',
					'user_role'   => 'administrator',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => (string) $private_page_id ),
				),
				'expected_slug'       => 'page',
			),
			array(
				'test_condition_name' => '管理画面で購読者が URL の post に他人の非公開の固定ページを指定した場合 => 閲覧権限が無いので false',
				'conditions'          => array(
					'screen'      => 'page',
					'user_role'   => 'subscriber',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => (string) $private_page_id ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面で購読者が URL の post に他人の下書きを指定した場合 => 閲覧権限が無いので false',
				'conditions'          => array(
					'screen'      => 'post',
					'user_role'   => 'subscriber',
					'request_uri' => '/wp-admin/post.php',
					'get'         => array( 'post' => (string) $draft_post_id ),
				),
				'expected_slug'       => false,
			),
			array(
				'test_condition_name' => '管理画面で購読者の URL に閲覧権限の無い post と post_type の両方がある場合 => 優先順どおり post_type の post',
				'conditions'          => array(
					'screen'      => 'edit-post',
					'user_role'   => 'subscriber',
					'request_uri' => '/wp-admin/edit.php',
					'get'         => array(
						'post_type' => 'post',
						'post'      => (string) $private_page_id,
					),
				),
				'expected_slug'       => 'post',
			),
		);

		$original_user_id     = get_current_user_id();
		$original_post        = $post;
		$original_get         = $_GET;
		$original_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : null;

		try {
			// 互換レイヤー（vk_）と ExUnit 本番実装（veu_）の両方を同一条件で検証する.
			// Verify both the compatibility layer (vk_) and ExUnit's production
			// implementation (veu_) under the same conditions.
			foreach ( array( 'vk_get_post_type', 'veu_get_post_type' ) as $function_name ) {
				foreach ( $test_cases as $case ) {
					$condition_name = $function_name . '() / ' . $case['test_condition_name'];
					$conditions     = $case['conditions'];

					// フロントページに移動して $wp_query を用意する（go_to() は画面の状態と $_GET も空に戻す）.
					// Go to the front page to prepare $wp_query (go_to() also clears the screen and $_GET).
					$this->go_to( home_url( '/' ) );

					// 画面の状態と現在の利用者を条件どおりにする（管理画面かどうかは画面の状態で決まる）.
					// Set the screen and the current user (whether it is the admin depends on the screen).
					set_current_screen( $conditions['screen'] );
					wp_set_current_user( $user_ids[ $conditions['user_role'] ] );

					// REQUEST_URI・URL のクエリ・表示中の投稿を条件どおりにする.
					// Set REQUEST_URI, the URL query and the current post.
					if ( null === $conditions['request_uri'] ) {
						unset( $_SERVER['REQUEST_URI'] );
					} else {
						$_SERVER['REQUEST_URI'] = $conditions['request_uri'];
					}
					$_GET = isset( $conditions['get'] ) ? $conditions['get'] : array();
					$post = isset( $conditions['global_post'] ) ? get_post( $conditions['global_post'] ) : null;

					$actual = call_user_func( $function_name );

					$this->assertIsArray( $actual, $condition_name );
					$this->assertArrayHasKey( 'slug', $actual, $condition_name );
					$this->assertSame( $case['expected_slug'], $actual['slug'], $condition_name );
				}
			}
		} finally {
			// アサーション失敗（例外）時も含め、書き換えたグローバルな状態を必ず元に戻す.
			// Always restore the globals changed above (even when an assertion throws).
			set_current_screen( 'front' );
			wp_set_current_user( $original_user_id );
			$post = $original_post;
			$_GET = $original_get;
			if ( null !== $original_request_uri ) {
				$_SERVER['REQUEST_URI'] = $original_request_uri;
			} else {
				unset( $_SERVER['REQUEST_URI'] );
			}
		}
	}

	/**
	 * メインクエリの投稿タイプが配列で渡された場合の正規化（#1375）。
	 * pre_get_posts 等でメインクエリに post_type を配列で set した場合でも、
	 * vk_get_post_type() / veu_get_post_type() は "Array to string conversion" Warning を
	 * 出さず、配列の先頭要素を文字列 slug として返す。vk_ / veu_ 両方をループして検証する
	 * （理由は test_vk_get_post_type() の docblock を参照）。
	 * Normalization when the main query's post type is passed as an array (#1375). Even when
	 * post_type is set to an array on the main query (e.g. via pre_get_posts), both
	 * vk_get_post_type() and veu_get_post_type() must not trigger an "Array to string
	 * conversion" warning and must return the array's first element as a string slug. Loops
	 * both names (see test_vk_get_post_type()'s docblock for why).
	 */
	public function test_vk_get_post_type_main_query_post_type_array_normalization() {

		// メインクエリが投稿を1件もヒットさせない投稿タイプ（未使用のカスタム投稿タイプ）を用意する。
		// get_post_type() は $GLOBALS['post']（=クエリが実際にヒットした先頭の投稿）を見るため、
		// 何かヒットしてしまうと $wp_query->query_vars['post_type'] を見る分岐まで到達できない。
		// Register post types with zero posts so the main query matches nothing. get_post_type()
		// (no args) reads $GLOBALS['post'] (the first post the query actually matched); if
		// anything matches, execution never reaches the branch that reads
		// $wp_query->query_vars['post_type'], which is the branch under test here.
		register_post_type(
			'veu_1375_type_a',
			array(
				'public' => true,
				'label'  => 'VEU 1375 Type A',
			)
		);
		register_post_type(
			'veu_1375_type_b',
			array(
				'public' => true,
				'label'  => 'VEU 1375 Type B',
			)
		);
		register_post_type(
			'veu_1375_type_c',
			array(
				'public' => true,
				'label'  => 'VEU 1375 Type C',
			)
		);

		$test_cases = array(
			array(
				'test_condition_name' => 'post_type が array( "veu_1375_type_a", "veu_1375_type_b" ) の場合 => 先頭要素に正規化される（#1375, 正常系）',
				'post_type'           => array( 'veu_1375_type_a', 'veu_1375_type_b' ),
				'expected_slug'       => 'veu_1375_type_a',
			),
			array(
				'test_condition_name' => 'post_type が array( "veu_1375_type_b", "veu_1375_type_a" ) の場合 => 先頭要素に正規化される（#1375, 正常系）',
				'post_type'           => array( 'veu_1375_type_b', 'veu_1375_type_a' ),
				'expected_slug'       => 'veu_1375_type_b',
			),
			array(
				'test_condition_name' => 'post_type が要素1件の配列 array( "veu_1375_type_c" ) の場合 => その要素に正規化される（#1375, 境界値）',
				'post_type'           => array( 'veu_1375_type_c' ),
				'expected_slug'       => 'veu_1375_type_c',
			),
		);

		foreach ( array( 'vk_get_post_type', 'veu_get_post_type' ) as $function_name ) {
			foreach ( $test_cases as $case ) {
				$condition_name = $function_name . '() / ' . $case['test_condition_name'];

				// pre_get_posts でメインクエリの post_type を配列で set し、
				// #1375 が対象としていた「pre_get_posts で配列を set するケース」を再現する.
				// Use pre_get_posts to set the main query's post_type to an array, reproducing the
				// "post_type set as an array via pre_get_posts" scenario that #1375 targets.
				$post_type_override = $case['post_type'];
				$set_post_type      = function ( $query ) use ( $post_type_override ) {
					if ( $query->is_main_query() ) {
						$query->set( 'post_type', $post_type_override );
					}
				};
				add_filter( 'pre_get_posts', $set_post_type );
				$this->go_to( home_url( '/' ) );
				remove_filter( 'pre_get_posts', $set_post_type );

				$actual = call_user_func( $function_name );

				$this->assertIsArray( $actual, $condition_name );
				$this->assertIsString( $actual['slug'], $condition_name . ' / slug は配列ではなく文字列に正規化されていること' );
				$this->assertSame( $case['expected_slug'], $actual['slug'], $condition_name );
			}
		}
	}

	public static function setup_data() {

		/**
		 * カスタム投稿タイプを設置
		 */
		register_post_type(
			'event',
			array(
				'has_archive' => true,
				'public'      => true,
				'label'       => 'Event',
			)
		);

		/**
		 * カスタム投稿タイプにカスタム分類を関連付け
		 */
		register_taxonomy(
			'genre',
			'event',
			array(
				'label'        => 'Genre',
				'rewrite'      => array( 'slug' => 'genre' ),
				'hierarchical' => true,
			)
		);

		/**
		 * Test Category 01 を作成
		 */
		$catarr             = array(
			'cat_name'             => 'test_category_01',
			'category_description' => 'test_category_01',
			'category_nicename'    => 'Test Category 01',
		);
		$data['cate_id_01'] = wp_insert_category( $catarr );

		/**
		 * Test Category 02 を作成
		 */
		$catarr             = array(
			'cat_name'          => 'test_category_02',
			'category_nicename' => 'Test Category 02',
		);
		$data['cate_id_02'] = wp_insert_category( $catarr );

		/**
		 * Test Tag 01 を作成
		 */
		$args              = array(
			'slug'        => 'test_tag_01',
			'description' => 'test_tag_01',
		);
		$term_info         = wp_insert_term( 'test_tag_01', 'post_tag', $args );
		$data['tag_id_01'] = $term_info['term_id'];

		/**
		 * Test Tag 02 を作成
		 */
		$args              = array(
			'slug' => 'test_tag_02',
		);
		$term_info         = wp_insert_term( 'test_tag_02', 'post_tag', $args );
		$data['tag_id_02'] = $term_info['term_id'];

		/**
		 * Test Genre 01 を作成
		 */
		$args                = array(
			'slug'        => 'test_genre_01',
			'description' => 'test_genre_01',
		);
		$term_info           = wp_insert_term( 'test_genre_01', 'genre', $args );
		$data['genre_id_01'] = $term_info['term_id'];

		/**
		 * Test Genre 02 を作成
		 */
		$args                = array(
			'slug' => 'test_genre_02',
		);
		$term_info           = wp_insert_term( 'test_genre_02', 'genre', $args );
		$data['genre_id_02'] = $term_info['term_id'];

		/**
		 * Front Page 01 を作成
		 */
		$post                     = array(
			'post_name'     => 'front-page',
			'post_title'    => 'front-page',
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_content'  => 'front-page-content',
			'post_excerpt'  => 'front-page-excerpt',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['front_page_id_01'] = wp_insert_post( $post );

		/**
		 * Front Page 02 を作成
		 */
		$post                     = array(
			'post_name'     => 'front-page',
			'post_title'    => 'front-page',
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_content'  => 'front-page-content',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['front_page_id_02'] = wp_insert_post( $post );

		/**
		 * Home Page 01 を作成
		 */
		$post                    = array(
			'post_name'     => 'blog',
			'post_title'    => 'Blog',
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_content'  => 'blog-content',
			'post_excerpt'  => 'blog-excerpt',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['home_page_id_01'] = wp_insert_post( $post );

		/**
		 * Home Page 02 を作成
		 */
		$post                    = array(
			'post_name'     => 'blog',
			'post_title'    => 'Blog',
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_content'  => 'blog-content',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['home_page_id_02'] = wp_insert_post( $post );

		/**
		 * Test Post 01 を作成
		 */
		$post               = array(
			'post_name'     => 'test-post',
			'post_title'    => 'test-post',
			'post_status'   => 'publish',
			'post_content'  => 'test-post-content',
			'post_excerpt'  => 'test-post-excerpt',
			'post_category' => array( $data['cate_id_01'], $data['cate_id_02'] ),
			'post_date'     => '2021-11-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['post_id_01'] = wp_insert_post( $post );
		wp_set_object_terms( $data['post_id_01'], array( $data['tag_id_01'], $data['tag_id_02'] ), 'post_tag' );

		/**
		 * Test Post 02 を作成
		 */
		$post               = array(
			'post_name'     => 'test-post',
			'post_title'    => 'test-post',
			'post_status'   => 'publish',
			'post_content'  => 'test-post-content',
			'post_category' => array( $data['cate_id_01'], $data['cate_id_02'] ),
			'post_date'     => '2021-11-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['post_id_02'] = wp_insert_post( $post );
		wp_set_object_terms( $data['post_id_02'], array( $data['tag_id_01'], $data['tag_id_02'] ), 'post_tag' );

		/**
		 * Test Post 03 を作成
		 */
		$post               = array(
			'post_name'     => 'test-post',
			'post_title'    => 'test-post',
			'post_status'   => 'publish',
			'post_content'  => 'test-post-content',
			'post_category' => array( $data['cate_id_01'], $data['cate_id_02'] ),
			'post_password' => 'test-password',
			'post_date'     => '2021-11-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['post_id_03'] = wp_insert_post( $post );
		wp_set_object_terms( $data['post_id_03'], array( $data['tag_id_01'], $data['tag_id_02'] ), 'post_tag' );

		/**
		 * Test Page 01 を作成
		 */
		$post               = array(
			'post_name'     => 'test-page',
			'post_title'    => 'test-page',
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_content'  => 'test-page-content',
			'post_excerpt'  => 'test-page-excerpt',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['page_id_01'] = wp_insert_post( $post );

		/**
		 * Test Page 02 を作成
		 */
		$post               = array(
			'post_name'     => 'test-page',
			'post_title'    => 'test-page',
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_content'  => 'test-page-content',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['page_id_02'] = wp_insert_post( $post );

		/**
		 * Test Page 03 を作成
		 */
		$post               = array(
			'post_name'     => 'test-page',
			'post_title'    => 'test-page',
			'post_type'     => 'page',
			'post_password' => 'test-password',
			'post_status'   => 'publish',
			'post_content'  => 'test-page-content',
			'post_date'     => '2020-07-01 00:00:00',
			'post_modified' => '2022-01-01 00:00:00',
		);
		$data['page_id_03'] = wp_insert_post( $post );

		/**
		 * Test Event 01 を作成.
		 */
		$post                = array(
			'post_name'     => 'test-event',
			'post_title'    => 'test-event',
			'post_type'     => 'event',
			'post_status'   => 'publish',
			'post_content'  => 'test-event-content',
			'post_excerpt'  => 'test-event-excerpt',
			'post_date'     => '2021-12-01 00:00:00',
			'post_modified' => '2021-11-01 12:00:00',
		);
		$data['event_id_01'] = wp_insert_post( $post );
		wp_set_object_terms( $data['event_id_01'], array( $data['genre_id_01'], $data['genre_id_02'] ), 'genre' );

		/**
		 * Test Event 02 を作成.
		 */
		$post                = array(
			'post_name'     => 'test-event',
			'post_title'    => 'test-event',
			'post_type'     => 'event',
			'post_status'   => 'publish',
			'post_content'  => 'test-event-content',
			'post_date'     => '2021-12-01 00:00:00',
			'post_modified' => '2021-11-01 12:00:00',
		);
		$data['event_id_02'] = wp_insert_post( $post );
		wp_set_object_terms( $data['event_id_02'], array( $data['genre_id_01'], $data['genre_id_02'] ), 'genre' );

		/**
		 * Test Event 02 を作成.
		 */
		$post                = array(
			'post_name'     => 'test-event',
			'post_title'    => 'test-event',
			'post_type'     => 'event',
			'post_status'   => 'publish',
			'post_password' => 'test-password',
			'post_content'  => 'test-event-content',
			'post_date'     => '2021-12-01 00:00:00',
			'post_modified' => '2021-11-01 12:00:00',
		);
		$data['event_id_03'] = wp_insert_post( $post );
		wp_set_object_terms( $data['event_id_03'], array( $data['genre_id_01'], $data['genre_id_02'] ), 'genre' );

		update_option( 'blogname', 'PHP Unit Test' ); // 抜粋
		update_option( 'blogdescription', 'This test is checker for PHP.' ); // 抜粋

		return $data;
	}

	/**
	 * vk_the_post_type_check_list_saved_array_convert() /
	 * veu_the_post_type_check_list_saved_array_convert() の両方をループして検証する
	 * （理由は test_vk_get_post_type() の docblock を参照）。
	 * Loops both vk_the_post_type_check_list_saved_array_convert() and
	 * veu_the_post_type_check_list_saved_array_convert() (see test_vk_get_post_type()'s
	 * docblock for why).
	 */
	public function test_vk_the_post_type_check_list_saved_array_convert() {

		$tests = array(
			array(
				'option'  => array(
					'post' => true,
					'info' => '',
				),
				'correct' => array( 'post' ),
			),
			array(
				'option'  => array(
					'post' => true,
					'info' => true,
				),
				'correct' => array( 'post', 'info' ),
			),
			array(
				'option'  => array(
					'post' => 'true',
					'info' => true,
				),
				'correct' => array( 'post', 'info' ),
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_vk_the_post_type_check_list_saved_array_convert' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		foreach ( array( 'vk_the_post_type_check_list_saved_array_convert', 'veu_the_post_type_check_list_saved_array_convert' ) as $function_name ) {
			foreach ( $tests as $key => $test_value ) {
				update_option( 'vkExUnit_Ads', $test_value['option'] );

				$return = call_user_func( $function_name, $test_value['option'] );

				// PHPunit
				$this->assertEquals( $test_value['correct'], $return, $function_name . '() / case ' . $key );
				print PHP_EOL;
				// 帰り値が配列だから print してもエラーになるだけなのでコメントアウト
				// print 'return    :' . $return. PHP_EOL;
				// print 'correct   :' . $test_value['correct'] . PHP_EOL;
			}
		}
	}

	/**
	 * vk_is_checked() / veu_is_checked() のテスト。両者をループして検証する（理由は
	 * test_vk_get_post_type() の docblock を参照）。
	 * $checked_value と $value が一致する場合に ' checked' を echo し、一致しない場合は
	 * 何も出力しないことを検証する。
	 *
	 * Test for vk_is_checked() / veu_is_checked(), looping both names (see
	 * test_vk_get_post_type()'s docblock for why). Verifies ' checked' is echoed when
	 * $checked_value equals $value, and nothing is echoed otherwise.
	 */
	public function test_vk_is_checked() {

		$test_cases = array(
			array(
				'test_condition_name' => 'checked_value と value が一致する場合 => 半角スペース区切りで checked が出力される（正常系）',
				'checked_value'       => 'true',
				'value'               => 'true',
				'expected'            => ' checked',
			),
			array(
				'test_condition_name' => 'checked_value と value が一致しない場合 => 何も出力されない（正常系）',
				'checked_value'       => 'true',
				'value'               => 'false',
				'expected'            => '',
			),
			array(
				'test_condition_name' => 'checked_value・value とも既定値の空文字列同士の場合 => 一致するため checked が出力される（境界値）',
				'checked_value'       => '',
				'value'               => '',
				'expected'            => ' checked',
			),
		);

		foreach ( array( 'vk_is_checked', 'veu_is_checked' ) as $function_name ) {
			foreach ( $test_cases as $case ) {
				$condition_name = $function_name . '() / ' . $case['test_condition_name'];

				ob_start();
				call_user_func( $function_name, $case['checked_value'], $case['value'] );
				$actual = ob_get_clean();

				$this->assertSame( $case['expected'], $actual, $condition_name );
			}
		}
	}

	/**
	 * vk_sanitize_number() / veu_sanitize_number() のテスト。両者をループして検証する
	 * （理由は test_vk_get_post_type() の docblock を参照）。
	 * 全角数字の半角変換を含め、数値以外の文字を含む入力でも整数化されることを検証する。
	 *
	 * Test for vk_sanitize_number() / veu_sanitize_number(), looping both names (see
	 * test_vk_get_post_type()'s docblock for why). Verifies full-width digits are converted
	 * to half-width, and non-numeric input is coerced to an integer.
	 */
	public function test_vk_sanitize_number() {

		$test_cases = array(
			array(
				'test_condition_name' => '半角数字の文字列 "123" => "123"（正常系）',
				'input'               => '123',
				'expected'            => '123',
			),
			array(
				'test_condition_name' => '全角数字の文字列 "１２３" => 半角変換されて "123"（正常系）',
				'input'               => '１２３',
				'expected'            => '123',
			),
			array(
				'test_condition_name' => '数値を含まない文字列 "abc" => 0 として扱われ "0"（境界値）',
				'input'               => 'abc',
				'expected'            => '0',
			),
		);

		foreach ( array( 'vk_sanitize_number', 'veu_sanitize_number' ) as $function_name ) {
			foreach ( $test_cases as $case ) {
				$condition_name = $function_name . '() / ' . $case['test_condition_name'];

				$actual = call_user_func( $function_name, $case['input'] );

				$this->assertSame( $case['expected'], $actual, $condition_name );
			}
		}
	}

	/**
	 * vk_get_page_for_posts() / veu_get_page_for_posts() のテスト。両者をループして検証する
	 * （理由は test_vk_get_post_type() の docblock を参照）。
	 * 「page_for_posts」オプションの値から、投稿トップページの使用有無とタイトルを
	 * 正しく判定・取得できることを検証する。
	 *
	 * Test for vk_get_page_for_posts() / veu_get_page_for_posts(), looping both names (see
	 * test_vk_get_post_type()'s docblock for why). Verifies whether a posts page is in use,
	 * and its title, is derived correctly from the "page_for_posts" option.
	 */
	public function test_vk_get_page_for_posts() {

		$blog_page_id = wp_insert_post(
			array(
				'post_title'   => 'VEU Test Blog Page',
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => 'veu-test-blog-page-content',
			)
		);

		$test_cases = array(
			array(
				'test_condition_name' => '投稿トップページとして実在するページが設定されている場合 => post_top_use は true、post_top_name はそのページタイトル（正常系）',
				'page_for_posts'      => $blog_page_id,
				'expected_use'        => true,
				'expected_name'       => 'VEU Test Blog Page',
			),
			array(
				'test_condition_name' => '投稿トップページが未設定（0）の場合 => post_top_use は false、post_top_name は空文字列（正常系）',
				'page_for_posts'      => 0,
				'expected_use'        => false,
				'expected_name'       => '',
			),
			array(
				'test_condition_name' => '投稿トップページとして存在しない投稿IDが設定されている場合 => post_top_use は true だが post_top_name は空文字列（境界値）',
				'page_for_posts'      => 999999999,
				'expected_use'        => true,
				'expected_name'       => '',
			),
		);

		foreach ( array( 'vk_get_page_for_posts', 'veu_get_page_for_posts' ) as $function_name ) {
			foreach ( $test_cases as $case ) {
				$condition_name = $function_name . '() / ' . $case['test_condition_name'];

				update_option( 'page_for_posts', $case['page_for_posts'] );

				$actual = call_user_func( $function_name );

				$this->assertSame( $case['expected_use'], $actual['post_top_use'], $condition_name );
				$this->assertSame( $case['expected_name'], $actual['post_top_name'], $condition_name );
			}
		}

		delete_option( 'page_for_posts' );
	}

	/**
	 * vk_is_excerpt() / veu_is_excerpt() のテスト。両者をループして検証する（理由は
	 * test_vk_get_post_type() の docblock を参照）。
	 * $wp_current_filter に 'get_the_excerpt' が含まれる場合のみ true を返すことを検証する。
	 *
	 * Test for vk_is_excerpt() / veu_is_excerpt(), looping both names (see
	 * test_vk_get_post_type()'s docblock for why). Verifies it returns true only when
	 * $wp_current_filter contains 'get_the_excerpt'.
	 */
	public function test_vk_is_excerpt() {
		global $wp_current_filter;

		$original_filter = $wp_current_filter;

		$test_cases = array(
			array(
				'test_condition_name' => '現在のフィルタースタックに get_the_excerpt が含まれる場合 => true（正常系）',
				'current_filter'      => array( 'get_the_excerpt' ),
				'expected'            => true,
			),
			array(
				'test_condition_name' => '現在のフィルタースタックが get_the_excerpt 以外の場合 => false（正常系）',
				'current_filter'      => array( 'the_content' ),
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'フィルタースタックが空の場合 => false（境界値）',
				'current_filter'      => array(),
				'expected'            => false,
			),
		);

		try {
			foreach ( array( 'vk_is_excerpt', 'veu_is_excerpt' ) as $function_name ) {
				foreach ( $test_cases as $case ) {
					$condition_name = $function_name . '() / ' . $case['test_condition_name'];

					$wp_current_filter = $case['current_filter'];

					$actual = call_user_func( $function_name );

					$this->assertSame( $case['expected'], $actual, $condition_name );
				}
			}
		} finally {
			$wp_current_filter = $original_filter;
		}
	}

	/**
	 * vk_the_post_type_check_list() / veu_the_post_type_check_list() のテスト。両者を
	 * ループして検証する（理由は test_vk_get_post_type() の docblock を参照）。
	 * checked の有無・除外指定（既定で attachment を除外）・全件除外時に空の <ul> のみが
	 * 出力されることを検証する。
	 *
	 * Test for vk_the_post_type_check_list() / veu_the_post_type_check_list(), looping both
	 * names (see test_vk_get_post_type()'s docblock for why). Verifies the checked state,
	 * the default "attachment" exclusion, and that excluding every matched post type leaves
	 * only an empty <ul> (no fallback message, unlike the taxonomy version).
	 */
	public function test_vk_the_post_type_check_list() {

		$test_cases = array(
			array(
				'test_condition_name'   => '既定の args のみで post が checked 指定されている場合 => post は checked、page は非 checked、attachment は既定で除外される（正常系）',
				'args'                  => array(
					'name'    => 'tpc_test',
					'checked' => array( 'post' => true ),
				),
				'expected_contains'     => array(
					'name="tpc_test[post]"',
					'name="tpc_test[page]"',
				),
				'expected_not_contains' => array( 'tpc_test[attachment]' ),
			),
			array(
				'test_condition_name'   => 'checked を空配列にした場合 => post・page とも checked は出力されない（正常系）',
				'args'                  => array(
					'name'    => 'tpc_test',
					'checked' => array(),
				),
				'expected_contains'     => array(
					'name="tpc_test[post]"',
					'name="tpc_test[page]"',
				),
				'expected_not_contains' => array( ' checked' ),
			),
			array(
				'test_condition_name'   => '呼び出し元が独自の exclude_post_types を渡した場合 => 既定の attachment 除外を上書きし、指定した投稿タイプのみ除外される（正常系）',
				'args'                  => array(
					'name'               => 'tpc_test',
					'checked'            => array(),
					'exclude_post_types' => array( 'page' ),
				),
				'expected_contains'     => array(
					'name="tpc_test[post]"',
				),
				'expected_not_contains' => array(
					'tpc_test[page]',
				),
			),
			array(
				// post_types_args で絶対に一致しない投稿タイプ名を指定し、対象0件の状態を作る.
				// この plugin の PHPUnit 実行では他テストで register_post_type() した
				// カスタム投稿タイプが自動リセットされない（WP_RUN_CORE_TESTS 時のみ有効な
				// 挙動のため）ので、exclude_post_types で既知の型を列挙する方式だと他テストが
				// 追加した型の残留に弱い。post_types_args 側で「一致しない名前」を指定すれば
				// 実行順に関係なく対象0件を再現できる.
				// Use post_types_args to match no post type name at all, producing zero
				// results. Under this plugin's PHPUnit run, custom post types registered by
				// other tests are not auto-reset between tests (that reset only runs when
				// WP_RUN_CORE_TESTS is set), so enumerating known types via
				// exclude_post_types would be fragile against leftovers from other tests.
				// Filtering by a name nothing can match reproduces "zero results" regardless
				// of test execution order.
				'test_condition_name' => '境界値: post_types_args で一致する投稿タイプが1件も無い場合 => 空の <ul> のみが出力される（フォールバック文言なし）',
				'args'                => array(
					'name'            => 'tpc_test',
					'checked'         => array(),
					'post_types_args' => array( 'name' => 'veu_no_such_post_type_zzz' ),
				),
				'expected_html'       => '<ul class="no-style"></ul>',
			),
		);

		foreach ( array( 'vk_the_post_type_check_list', 'veu_the_post_type_check_list' ) as $function_name ) {
			foreach ( $test_cases as $case ) {
				$condition_name = $function_name . '() / ' . $case['test_condition_name'];

				ob_start();
				call_user_func( $function_name, $case['args'] );
				$html = ob_get_clean();

				if ( isset( $case['expected_html'] ) ) {
					$this->assertSame( $case['expected_html'], $html, $condition_name );
					continue;
				}

				foreach ( $case['expected_contains'] as $expected ) {
					$this->assertStringContainsString( $expected, $html, $condition_name );
				}
				foreach ( $case['expected_not_contains'] as $unexpected ) {
					$this->assertStringNotContainsString( $unexpected, $html, $condition_name );
				}
			}
		}
	}

	/**
	 * 抜粋のテスト。2ページ目以降で、説明文が空のとき（検索・404）にページ数表記だけが付かないことも確かめる。
	 * Excerpt test, including that a paged search or 404 page with an empty description does not
	 * get a description consisting only of the page number.
	 *
	 * vk_get_page_description()（互換レイヤー）と veu_get_page_description()（meta
	 * description・OGP・Twitter card の実際の出力元）の両方をループして検証する（理由は
	 * test_vk_get_post_type() の docblock を参照）。
	 * Excerpt test. Loops both vk_get_page_description() (the compatibility layer) and
	 * veu_get_page_description() (the function that actually produces the meta description,
	 * OGP and Twitter card output). See test_vk_get_post_type()'s docblock for why both are
	 * tested.
	 */
	public function test_vk_get_page_description() {
		$data = self::setup_data();
		print PHP_EOL;
		print '---------------------------------------' . PHP_EOL;
		print ' VK Get Page Description Test' . PHP_EOL;
		print '---------------------------------------' . PHP_EOL;
		$test_array = array(
			array(
				'test_name'  => 'Home Page',
				'target_url' => home_url( '/' ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Front Page Description',
				'target_url' => home_url( '/' ),
				'options'    => array(
					'show_on_front'  => 'page',
					'page_on_front'  => $data['front_page_id_01'],
					'page_for_posts' => $data['home_page_id_01'],
				),
				'correct'    => 'front-page-excerpt',
			),
			array(
				'test_name'  => 'Front Page no Description',
				'target_url' => home_url( '/' ),
				'options'    => array(
					'show_on_front'  => 'page',
					'page_on_front'  => $data['front_page_id_02'],
					'page_for_posts' => $data['home_page_id_02'],
				),
				'correct'    => 'This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Page for Posts Description',
				'target_url' => get_permalink( $data['home_page_id_01'] ),
				'options'    => array(
					'show_on_front'  => 'page',
					'page_on_front'  => $data['front_page_id_01'],
					'page_for_posts' => $data['home_page_id_01'],
				),
				'correct'    => 'blog-excerpt',
			),

			// https://github.com/vektor-inc/vk-all-in-one-expansion-unit/issues/1076
			array(
				'test_name'  => 'Page for Posts Description( PHP Error test )',
				'target_url' => home_url() . '/?author=0',
				'options'    => array(
					'show_on_front'  => 'page',
					'page_on_front'  => $data['front_page_id_01'],
					'page_for_posts' => $data['home_page_id_01'],
				),
				'correct'    => 'blog-excerpt',
			),

			array(
				'test_name'  => 'Page for Posts no Description',
				'target_url' => get_permalink( $data['home_page_id_02'] ),
				'options'    => array(
					'show_on_front'  => 'page',
					'page_on_front'  => $data['front_page_id_02'],
					'page_for_posts' => $data['home_page_id_02'],
				),
				'correct'    => 'Article of Blog. PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Event Archive',
				'target_url' => get_post_type_archive_link( 'event' ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'Article of Event. PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Category Archive Description',
				'target_url' => get_term_link( $data['cate_id_01'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test_category_01',
			),
			array(
				'test_name'  => 'Category Archive no Description',
				'target_url' => get_term_link( $data['cate_id_02'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'About test_category_02 PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Tag Archive Description',
				'target_url' => get_term_link( $data['tag_id_01'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test_tag_01',
			),
			array(
				'test_name'  => 'Tag Archive no Description',
				'target_url' => get_term_link( $data['tag_id_02'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'About test_tag_02 PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Genre Archive Description',
				'target_url' => get_term_link( $data['genre_id_01'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test_genre_01',
			),
			array(
				'test_name'  => 'Genre Archive no Description',
				'target_url' => get_term_link( $data['genre_id_02'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'About test_genre_02 PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Yearly Archive',
				'target_url' => home_url( '/' ) . '?year=2021',
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'Article of 2021. PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Monthly Archive',
				'target_url' => home_url( '/' ) . '?m=202111',
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'Article of November 2021. PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Dayly Archive',
				'target_url' => home_url( '/' ) . '?d=20211101',
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Author Archive',
				'target_url' => get_author_posts_url( 1 ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'Article of admin. PHP Unit Test This test is checker for PHP.',
			),
			array(
				'test_name'  => 'Page Description',
				'target_url' => get_permalink( $data['page_id_01'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test-page-excerpt',
			),
			array(
				'test_name'  => 'Page no Description',
				'target_url' => get_permalink( $data['page_id_02'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test-page-content',
			),
			array(
				'test_name'  => 'Page has Password',
				'target_url' => get_permalink( $data['page_id_03'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'This article is protected by a password.',
			),
			array(
				'test_name'  => 'Post Description',
				'target_url' => get_permalink( $data['post_id_01'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test-post-excerpt',
			),
			array(
				'test_name'  => 'Post no Description',
				'target_url' => get_permalink( $data['post_id_02'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test-post-content',
			),
			array(
				'test_name'  => 'Post has Password',
				'target_url' => get_permalink( $data['post_id_03'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'This article is protected by a password.',
			),
			array(
				'test_name'  => 'Event Description',
				'target_url' => get_permalink( $data['event_id_01'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test-event-excerpt',
			),
			array(
				'test_name'  => 'Event no Description',
				'target_url' => get_permalink( $data['event_id_02'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'test-event-content',
			),
			array(
				'test_name'  => 'Event has Password',
				'target_url' => get_permalink( $data['event_id_03'] ),
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => 'This article is protected by a password.',
			),
			array(
				'test_name'  => 'Search Result',
				'target_url' => home_url( '/' ) . '?s=test',
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => '',
			),
			array(
				'test_name'  => '404',
				'target_url' => home_url( '/' ) . '?s=aaa',
				'options'    => array(
					'show_on_front' => 'posts',
				),
				'correct'    => '',
			),
			array(
				'test_name'  => '2ページ目で説明文がある場合 => 先頭にページ数表記が付く（正常系）',
				'target_url' => home_url( '/' ) . '?paged=2',
				'options'    => array(
					'show_on_front'  => 'posts',
					'posts_per_page' => 1,
				),
				'correct'    => '[Page of 2] This test is checker for PHP.',
			),
			array(
				'test_name'  => '検索結果の2ページ目で説明文が空の場合 => ページ数表記だけの説明文にせず空文字（境界値）',
				'target_url' => home_url( '/' ) . '?s=test&paged=2',
				'options'    => array(
					'show_on_front'  => 'posts',
					'posts_per_page' => 1,
				),
				'correct'    => '',
			),
			array(
				'test_name'  => '404 の2ページ目で説明文が空の場合 => ページ数表記だけの説明文にせず空文字（境界値）',
				'target_url' => home_url( '/' ) . '?p=999999&paged=2',
				'options'    => array(
					'show_on_front'  => 'posts',
					'posts_per_page' => 10,
				),
				'correct'    => '',
			),
		);

		foreach ( array( 'vk_get_page_description', 'veu_get_page_description' ) as $function_name ) {
			foreach ( $test_array as $test ) {
				foreach ( $test['options'] as $key => $value ) {
					update_option( $key, $value );
				}

				// Move to test page
				$this->go_to( $test['target_url'] );
				$return  = call_user_func( $function_name );
				$correct = $test['correct'];
				// print PHP_EOL;
				// print 'Name    : ' . $test['test_name'] . PHP_EOL;
				// print 'url     : ' . $test['target_url'] . PHP_EOL;
				// print 'return  : ' . $return . PHP_EOL;
				// print 'correct : ' . $correct . PHP_EOL;

				$this->assertEquals( $correct, $return, $function_name . '() / ' . $test['test_name'] );
			}
		}
	}

	/**
	 * プラグインフォルダの URL に、渡したパスをつなげて返す veu_get_directory_uri() のテスト。
	 * Tests veu_get_directory_uri(): returns the plugin folder URL followed by the given path.
	 */
	public function test_veu_get_directory_uri() {
		$test_cases = array(
			array(
				'test_condition_name' => 'ロゴ画像のパスを渡した場合 => プラグインフォルダの URL + パス（正常系）',
				'args'                => array( '/assets/images/head_logo_ExUnit.png' ),
				'expected'            => VEU_DIRECTORY_URI . '/assets/images/head_logo_ExUnit.png',
			),
			array(
				'test_condition_name' => 'フォルダのパスを渡した場合 => プラグインフォルダの URL + パス（正常系）',
				'args'                => array( '/assets/images/' ),
				'expected'            => VEU_DIRECTORY_URI . '/assets/images/',
			),
			array(
				'test_condition_name' => '空文字を渡した場合 => プラグインフォルダの URL だけ（境界値）',
				'args'                => array( '' ),
				'expected'            => VEU_DIRECTORY_URI,
			),
			array(
				'test_condition_name' => '引数を省略した場合 => プラグインフォルダの URL だけ（境界値）',
				'args'                => array(),
				'expected'            => VEU_DIRECTORY_URI,
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = call_user_func_array( 'veu_get_directory_uri', $case['args'] );
			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * ExUnit のロゴの HTML を返す veu_get_systemlogo_html() のテスト。同梱コピーが呼ぶ
	 * veu_get_directory_uri() が無いと致命的エラーになるため、ロゴの HTML が組み立てられることを確かめる。
	 * Tests veu_get_systemlogo_html(). The bundled copy calls veu_get_directory_uri(), and a
	 * missing helper is a fatal error, so this checks that the logo HTML is built.
	 */
	public function test_veu_get_systemlogo_html() {
		$test_cases = array(
			array(
				'test_condition_name' => 'フィルターなし => プラグインフォルダのロゴ画像を出す（正常系）',
				'url_filter'          => null,
				'html_filter'         => null,
				'expected'            => '<div class="logo_exUnit"><img src="' . VEU_DIRECTORY_URI . '/assets/images/head_logo_ExUnit.png" alt="VK ExUnit" /></div>',
			),
			array(
				'test_condition_name' => 'ロゴ画像の URL をフィルターで差し替えた場合 => 差し替えた URL を出す（正常系）',
				'url_filter'          => 'https://example.com/logo.png',
				'html_filter'         => null,
				'expected'            => '<div class="logo_exUnit"><img src="https://example.com/logo.png" alt="VK ExUnit" /></div>',
			),
			array(
				'test_condition_name' => 'ロゴの HTML をフィルターで空にした場合 => 空文字（境界値）',
				'url_filter'          => null,
				'html_filter'         => '',
				'expected'            => '',
			),
		);

		foreach ( $test_cases as $case ) {
			// 条件に応じてロゴ画像の URL・ロゴの HTML を差し替えるフィルターを付ける.
			// Add filters that replace the logo URL or the logo HTML when the case needs them.
			$url_filter  = function () use ( $case ) {
				return $case['url_filter'];
			};
			$html_filter = function () use ( $case ) {
				return $case['html_filter'];
			};
			if ( null !== $case['url_filter'] ) {
				add_filter( 'vkExUnit_news_image_URL_small', $url_filter );
			}
			if ( null !== $case['html_filter'] ) {
				add_filter( 'veu_get_systemlogo_html', $html_filter );
			}

			try {
				$actual = veu_get_systemlogo_html();
			} finally {
				// 次のケースへ持ち越さないようフィルターを外す.
				// Remove the filters so they do not leak into the next case.
				remove_filter( 'vkExUnit_news_image_URL_small', $url_filter );
				remove_filter( 'veu_get_systemlogo_html', $html_filter );
			}

			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * 投稿タイプの埋め込み可能判定テスト
	 */
	public function test_is_post_type_embeddable() {
		// Create a post and set the meta value for 'veu_is_embeddable'.
		$factory = new WP_UnitTest_Factory();
		$post_id = $factory->post->create();

		// Test when 'veu_is_embeddable' is not set (default should be true).
		$this->assertTrue( VK_Post_Type_Manager::is_post_type_embeddable( $post_id ) );

		// Test when 'veu_is_embeddable' is set to 'true'.
		update_post_meta( $post_id, 'veu_is_embeddable', 'true' );
		$this->assertTrue( VK_Post_Type_Manager::is_post_type_embeddable( $post_id ) );

		// Test when 'veu_is_embeddable' is set to 'false'.
		update_post_meta( $post_id, 'veu_is_embeddable', 'false' );
		$this->assertFalse( VK_Post_Type_Manager::is_post_type_embeddable( $post_id ) );
	}

	/**
	 * 複数のカスタム投稿タイプで同一のタクソノミーが登録されている場合のテスト
	 */
	public function test_taxonomy_integration_with_metadata() {
		// カスタム投稿タイプ 'event' と 'voice' に同一タクソノミーを設定
		register_post_type( 'event', array( 'public' => true ) );
		register_post_type( 'voice', array( 'public' => true ) );

		// タクソノミー設定を再登録し、最新の設定を取得
		$refresh_taxonomy = function ( $taxonomy, $args ) {
			register_taxonomy( $taxonomy, array( 'event', 'voice' ), $args );
			return get_taxonomy( $taxonomy );
		};

		// タクソノミーの初期設定
		$taxonomy = $refresh_taxonomy(
			'genre',
			array(
				'label'        => 'Genre',
				'hierarchical' => true,
				'show_in_rest' => true,
				'rest_base'    => 'genre-api',
			)
		);
		$this->assertTrue( $taxonomy->hierarchical );
		$this->assertTrue( $taxonomy->show_in_rest );

		// メタデータを使用して階層化設定を変更
		update_option( 'veu_taxonomy_hierarchy', array( 'genre' => false ) );

		// 設定を反映
		$taxonomy = $refresh_taxonomy(
			'genre',
			array(
				'label'        => 'Genre',
				'hierarchical' => false,
				'show_in_rest' => true,
				'rest_base'    => 'genre-api',
			)
		);
		$this->assertFalse( $taxonomy->hierarchical );

		// メタデータを使用してREST API設定を変更
		update_option( 'veu_taxonomy_rest_api', array( 'genre' => false ) );

		// 設定を反映
		$taxonomy = $refresh_taxonomy(
			'genre',
			array(
				'label'        => 'Genre',
				'hierarchical' => false,
				'show_in_rest' => false,
				'rest_base'    => 'genre-api',
			)
		);
		$this->assertFalse( $taxonomy->show_in_rest );

		// メタデータを使用して設定を元に戻す
		update_option( 'veu_taxonomy_hierarchy', array( 'genre' => true ) );
		update_option( 'veu_taxonomy_rest_api', array( 'genre' => true ) );

		// 設定を反映
		$taxonomy = $refresh_taxonomy(
			'genre',
			array(
				'label'        => 'Genre',
				'hierarchical' => true,
				'show_in_rest' => true,
				'rest_base'    => 'genre-api',
			)
		);
		$this->assertTrue( $taxonomy->hierarchical );
		$this->assertTrue( $taxonomy->show_in_rest );
	}

	/**
	 * Regression test for the include guard in inc/template-tags/template-tags-config.php.
	 * template-tags-config.php の読み込みガードに関する回帰テスト。
	 *
	 * 背景・経緯の詳細は読み込み元である template-tags-config.php 側の docblock を正とする。
	 * The background and rationale are documented in the docblock of
	 * template-tags-config.php, which is the source of truth.
	 *
	 * @see inc/template-tags/template-tags-config.php
	 * @see https://github.com/vektor-inc/vk-all-in-one-expansion-unit/issues/1450
	 */
	public function test_template_tags_config_include_guard() {

		// exec() が disable_functions 等で無効な実行環境（phpdbg 経由の実行を含む）では
		// このテストの前提が成立しないため、失敗ではなくスキップとして扱う。
		// On environments where exec() is disabled (e.g. via disable_functions, or when
		// running under phpdbg), the premise of this test cannot hold, so skip rather than fail.
		if ( ! function_exists( 'exec' ) ) {
			$this->markTestSkipped( 'exec() が無効なためスキップ' );
		}

		$config_path = VEU_DIRECTORY_PATH . '/inc/template-tags/template-tags-config.php';

		$test_cases = array(
			array(
				'test_condition_name' => '何も事前定義されていない通常の読み込み => vk_the_taxonomy_check_list() が定義される（正常系）',
				'prelude'             => '',
			),
			array(
				'test_condition_name' => 'ExUnit 自身の関数が既に全て定義済みの二重読み込み => 再宣言エラーにならず vk_the_taxonomy_check_list() が定義されたまま（正常系）',
				// var_export() はデバッグ出力ではなく、生成する一時 PHP スクリプト内に埋め込むための
				// リテラルなファイルパス文字列を組み立てるために使用している。
				// var_export() here is not debug output; it builds a literal file path string to
				// embed inside the generated temporary PHP script.
				'prelude'             => 'require ' . var_export( VEU_DIRECTORY_PATH . '/inc/template-tags/package/template-tags.php', true ) . ';', // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			),
			array(
				'test_condition_name' => '他プラグイン同梱の共有パッケージの古いコピー相当（vk_get_post_type() のみ先に定義）が読み込まれた場合 => vk_the_taxonomy_check_list() が定義される（Issue #1450 の境界値）',
				'prelude'             => 'function vk_get_post_type() { return array( "slug" => "stub" ); }',
			),
		);

		foreach ( $test_cases as $case ) {
			// 各ケースを独立した PHP プロセスで実行し、テストプロセス側で既に定義済みの
			// 関数群の影響を受けずに「まだ何も読み込まれていない状態」を再現する。
			// Run each case in an isolated PHP process so it is unaffected by functions
			// already defined in the test process, reproducing a "nothing loaded yet" state.
			//
			// このブロックはテスト実行用の一時 PHP スクリプトをローカルファイルシステムに
			// 書き出して CLI 実行するためのもので、WordPress のリクエスト処理経路では
			// 使われないため、WP_Filesystem や wp_delete_file() 等の代替を必須にする
			// WordPress 標準の直接ファイル操作／システムコール制限を意図的に無視する。
			// This block writes a temporary PHP script to the local filesystem and runs it
			// via CLI purely for test isolation; it is never reached through a WordPress
			// request, so the WordPress-standard restriction against direct file operations
			// and system calls (which exists to protect production request handling) is
			// intentionally bypassed here.
			// phpcs:disable WordPress.PHP.DevelopmentFunctions.error_log_var_export, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec, WordPress.WP.AlternativeFunctions.unlink_unlink

			// 子プロセス側は "[RESULT:YES]" / "[RESULT:NO]" のマーカー付きで結果を出力する。
			// 警告・Deprecated 等が標準エラーに1行でも混ざると完全一致比較は容易に壊れるため、
			// 親側は完全一致ではなくこのマーカーの包含判定で結果を見る。
			// The child process emits its result wrapped in a "[RESULT:YES]" / "[RESULT:NO]"
			// marker. Since even a single warning/deprecated notice on stderr would break an
			// exact-match comparison, the parent checks for this marker's presence instead.
			// template-tags-config.php は Issue #1469 対応でファイル直接アクセス防止ガード
			// （if ( ! defined( 'ABSPATH' ) ) exit;）を追加した。本番ではこのファイルは
			// initialize.php 経由（WordPress 読み込み後）でしか require されないため ABSPATH は
			// 必ず定義済みであり、このガードが実際の読み込みを妨げることはない。このテストは
			// あくまで「テストプロセス側で定義済みの関数の影響を受けない、まっさらな状態」を
			// 再現するためだけに別プロセスに分離しているので、ABSPATH は本番同様に定義しておく。
			// template-tags-config.php gained a direct-file-access guard
			// (if ( ! defined( 'ABSPATH' ) ) exit;) as part of the Issue #1469 fix. In production
			// this file is only ever required via initialize.php, i.e. after WordPress has
			// loaded, so ABSPATH is always defined by then and the guard never blocks the real
			// load path. This test isolates a separate process purely to avoid interference from
			// functions already defined in the test runner's own process, so define ABSPATH here
			// too to match the guaranteed real-world condition.
			$script  = '<?php' . PHP_EOL;
			$script .= 'define( "ABSPATH", ' . var_export( ABSPATH, true ) . ' );' . PHP_EOL;
			$script .= $case['prelude'] . PHP_EOL;
			$script .= 'require ' . var_export( $config_path, true ) . ';' . PHP_EOL;
			$script .= 'echo "[RESULT:" . ( function_exists( "vk_the_taxonomy_check_list" ) ? "YES" : "NO" ) . "]";' . PHP_EOL;

			$script_path = tempnam( sys_get_temp_dir(), 'veu-template-tags-config-' );
			$this->assertNotFalse( $script_path, $case['test_condition_name'] . ' / tempnam() が一時ファイルパスの発行に失敗しました' );

			$write_result = file_put_contents( $script_path, $script );
			$this->assertNotFalse( $write_result, $case['test_condition_name'] . ' / file_put_contents() が一時スクリプトの書き込みに失敗しました' );

			try {
				$output    = array();
				$exit_code = 0;
				exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $script_path ) . ' 2>&1', $output, $exit_code );

				$this->assertSame( 0, $exit_code, $case['test_condition_name'] . ' / stderr: ' . implode( PHP_EOL, $output ) );
				$this->assertStringContainsString( '[RESULT:YES]', implode( PHP_EOL, $output ), $case['test_condition_name'] );
			} finally {
				unlink( $script_path );
			}
			// phpcs:enable
		}
	}

	/**
	 * Verifies that template-tags-config.php's own ABSPATH guard (added in Issue #1469)
	 * correctly controls whether execution reaches the
	 * "require_once package/template-tags.php" line. package/template-tags.php itself also
	 * carries its own ABSPATH guard, so merely observing "no functions got defined" cannot
	 * distinguish whether config.php's own guard fired, or whether it was removed and the
	 * downstream package guard caught it instead — meaning a regression in config.php's own
	 * guard would go undetected. This test instead uses get_included_files() together with
	 * register_shutdown_function() to check precisely whether execution ever reached the
	 * "require_once package/template-tags.php" line (shutdown functions still run after
	 * exit(), so this check works even when the guard calls exit). Covering the normal case
	 * (ABSPATH defined) in addition to the abnormal one (ABSPATH undefined) also catches other
	 * regressions, such as the require_once line itself being removed or the load path
	 * otherwise breaking.
	 * template-tags-config.php 自身の ABSPATH ガード（Issue #1469 で追加）が、
	 * require_once package/template-tags.php の行への到達を正しく制御することを検証する。
	 * package/template-tags.php 自体にも別途 ABSPATH ガードがあるため、単に
	 * 「vk_the_taxonomy_check_list() 等の関数が定義されないこと」だけを見ると、
	 * config.php 自身のガードを消しても package 側のガードで結果的に関数未定義のままになり、
	 * どちらのガードが効いたのか区別できず、config.php 自身のガード退行を検出できない。
	 * そこで get_included_files() と register_shutdown_function() を使い、
	 * 「require_once package/template-tags.php の行に実際に到達したか」を厳密に判定する
	 * （exit() 後も shutdown 関数は実行されるため、ガードで exit した場合もこの判定は行える）。
	 * 異常系（ABSPATH 未定義）だけでなく正常系（ABSPATH 定義済み）も含めることで、
	 * require_once の行自体を消す・読み込み経路を壊す等の別の退行も検出できるようにしている。
	 *
	 * @see inc/template-tags/template-tags-config.php
	 * @see https://github.com/vektor-inc/vk-all-in-one-expansion-unit/issues/1469
	 */
	public function test_template_tags_config_guard_blocks_direct_access_without_abspath() {

		// exec() が disable_functions 等で無効な実行環境（phpdbg 経由の実行を含む）では
		// このテストの前提が成立しないため、失敗ではなくスキップとして扱う。
		// On environments where exec() is disabled (e.g. via disable_functions, or when
		// running under phpdbg), the premise of this test cannot hold, so skip rather than fail.
		if ( ! function_exists( 'exec' ) ) {
			$this->markTestSkipped( 'exec() が無効なためスキップ' );
		}

		$config_path  = VEU_DIRECTORY_PATH . '/inc/template-tags/template-tags-config.php';
		$package_path = VEU_DIRECTORY_PATH . '/inc/template-tags/package/template-tags.php';

		$test_cases = array(
			array(
				'test_condition_name' => 'ABSPATH が未定義（直接アクセス相当） => config.php 自身のガードで exit し、package/template-tags.php の require には到達しない（異常系・境界値）',
				'define_abspath'      => false,
				'prelude'             => '',
				'expect_reached'      => false,
			),
			array(
				'test_condition_name' => 'ABSPATH が定義済み（WordPress 読み込み後相当）、他に何も事前定義なし => ガードを通過して package/template-tags.php の require に到達する（正常系）',
				'define_abspath'      => true,
				'prelude'             => '',
				'expect_reached'      => true,
			),
			array(
				'test_condition_name' => 'ABSPATH が定義済みで、他プラグイン同梱の共有パッケージの古いコピー相当（vk_get_post_type() のみ先に定義）が読み込まれた場合 => ガードを通過して package/template-tags.php の require に到達する（正常系・Issue #1450 と同じ prelude）',
				'define_abspath'      => true,
				// var_export() はデバッグ出力ではなく、生成する一時 PHP スクリプト内に埋め込むための
				// リテラルなファイルパス文字列を組み立てるために使用している。
				// var_export() here is not debug output; it builds a literal file path string to
				// embed inside the generated temporary PHP script.
				'prelude'             => 'function vk_get_post_type() { return array( "slug" => "stub" ); }',
				'expect_reached'      => true,
			),
		);

		foreach ( $test_cases as $case ) {
			// 各ケースを独立した PHP プロセスで実行し、テストプロセス側で既に定義済みの
			// 関数群の影響を受けずに「まだ何も読み込まれていない状態」を再現する。
			// Run each case in an isolated PHP process so it is unaffected by functions
			// already defined in the test process, reproducing a "nothing loaded yet" state.
			//
			// このブロックはテスト実行用の一時 PHP スクリプトをローカルファイルシステムに
			// 書き出して CLI 実行するためのもので、WordPress のリクエスト処理経路では
			// 使われないため、WP_Filesystem や wp_delete_file() 等の代替を必須にする
			// WordPress 標準の直接ファイル操作／システムコール制限を意図的に無視する。
			// This block writes a temporary PHP script to the local filesystem and runs it
			// via CLI purely for test isolation; it is never reached through a WordPress
			// request, so the WordPress-standard restriction against direct file operations
			// and system calls (which exists to protect production request handling) is
			// intentionally bypassed here.
			// phpcs:disable WordPress.PHP.DevelopmentFunctions.error_log_var_export, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec, WordPress.WP.AlternativeFunctions.unlink_unlink

			$script = '<?php' . PHP_EOL;
			if ( $case['define_abspath'] ) {
				$script .= 'define( "ABSPATH", ' . var_export( ABSPATH, true ) . ' );' . PHP_EOL;
			}
			$script .= $case['prelude'] . PHP_EOL;
			$script .= '$package_path = ' . var_export( $package_path, true ) . ';' . PHP_EOL;
			$script .= 'register_shutdown_function( function () use ( $package_path ) {' . PHP_EOL;
			$script .= '	echo in_array( $package_path, get_included_files(), true ) ? "[REACHED_PACKAGE:YES]" : "[REACHED_PACKAGE:NO]";' . PHP_EOL;
			$script .= '} );' . PHP_EOL;
			$script .= 'require ' . var_export( $config_path, true ) . ';' . PHP_EOL;

			$script_path = tempnam( sys_get_temp_dir(), 'veu-template-tags-config-direct-access-' );
			$this->assertNotFalse( $script_path, $case['test_condition_name'] . ' / tempnam() が一時ファイルパスの発行に失敗しました' );

			$write_result = file_put_contents( $script_path, $script );
			$this->assertNotFalse( $write_result, $case['test_condition_name'] . ' / file_put_contents() が一時スクリプトの書き込みに失敗しました' );

			try {
				$output    = array();
				$exit_code = 0;
				exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $script_path ) . ' 2>&1', $output, $exit_code );

				$combined_output = implode( PHP_EOL, $output );
				$expected_marker = $case['expect_reached'] ? '[REACHED_PACKAGE:YES]' : '[REACHED_PACKAGE:NO]';
				$this->assertStringContainsString( $expected_marker, $combined_output, $case['test_condition_name'] . ' / stdout: ' . $combined_output );
			} finally {
				unlink( $script_path );
			}
			// phpcs:enable
		}
	}
}
