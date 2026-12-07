<?php
/**
 * Class InsertAdsTest
 *
 * @package Vk_All_In_One_Expansion_Unit
 */
/*
cd $(wp plugin path --dir vk-all-in-one-expansion-unit)
bash bin/install-wp-tests.sh wordpress_test root 'WordPress' localhost latest
 */
/**
 * WidgetPage test case.
 */
class InsertAdsTest extends WP_UnitTestCase {

	/**
	 * vExUnit_Ads::sanitize_config() は before/more/after が未送信でも
	 * Undefined array key / stripslashes(null) を出さず、既定値で保存する。
	 */
	function test_sanitize_config() {
		$ads = vExUnit_Ads::instance();

		$test_cases = array(
			array(
				'test_condition_name' => 'before/more/after が全て指定されている場合 => stripslashes 済みで保持される（正常系）',
				'input'               => array(
					'before' => array( 'before0', 'before1' ),
					'more'   => array( 'more0', 'more1' ),
					'after'  => array( 'after0', 'after1' ),
				),
				'expected'            => array(
					'before' => array( 'before0', 'before1' ),
					'more'   => array( 'more0', 'more1' ),
					'after'  => array( 'after0', 'after1' ),
				),
			),
			array(
				'test_condition_name' => 'WordPress がスラッシュを付けた $_POST のクォート（\\\'）=> 付けられたスラッシュを外して保存（正常系）',
				'input'               => array(
					'before' => array( "O\\'clock", '' ),
					'more'   => array( '', '' ),
					'after'  => array( '', '' ),
				),
				'expected'            => array(
					'before' => array( "O'clock" ),
					'more'   => array( '' ),
					'after'  => array( '' ),
				),
			),
			array(
				'test_condition_name' => 'WordPress がスラッシュを付けた $_POST のバックスラッシュ（\\\\d・\\\\n）=> 入力した \\d・\\n に戻して保存（正常系）',
				'input'               => wp_slash(
					array(
						'before' => array( '/\\d+/', '"line\\nnext"' ),
						'more'   => array( '/\\d+/', '"line\\nnext"' ),
						'after'  => array( '/\\d+/', '"line\\nnext"' ),
					)
				),
				'expected'            => array(
					'before' => array( '/\\d+/', '"line\\nnext"' ),
					'more'   => array( '/\\d+/', '"line\\nnext"' ),
					'after'  => array( '/\\d+/', '"line\\nnext"' ),
				),
			),
			array(
				'test_condition_name' => '入力が空配列（フィールド未送信）=> Undefined array key / stripslashes(null) を出さず既定値を返す（境界値）',
				'input'               => array(),
				'expected'            => array(
					'before' => array( '' ),
					'more'   => array( '' ),
					'after'  => array( '' ),
				),
			),
			array(
				'test_condition_name' => 'input が null（当該オプション群が $_POST に無い一括保存時）=> offset-on-null / stripslashes(null) を出さず既定値を返す（異常系）',
				'input'               => null,
				'expected'            => array(
					'before' => array( '' ),
					'more'   => array( '' ),
					'after'  => array( '' ),
				),
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = $ads->sanitize_config( $case['input'] );
			$this->assertSame( $case['expected']['before'], $actual['before'], $case['test_condition_name'] . ' / before' );
			$this->assertSame( $case['expected']['more'], $actual['more'], $case['test_condition_name'] . ' / more' );
			$this->assertSame( $case['expected']['after'], $actual['after'], $case['test_condition_name'] . ' / after' );
		}
	}

	/**
	 * 広告設定をメイン設定画面から保存したとき、広告コードのバックスラッシュが入力どおりに残るか。
	 * Check that backslashes in ad code are kept as entered when the ad settings are saved from the Main Setting page.
	 *
	 * メイン設定画面は options.php を通さず、WordPress がスラッシュを付けた $_POST をそのまま
	 * veu_main_sanitaize_and_update() に渡すため、入力は wp_slash() した形で渡す。
	 * The Main Setting page does not go through options.php and passes the slashed $_POST as-is
	 * to veu_main_sanitaize_and_update(), so the input is passed through wp_slash().
	 */
	public function test_veu_main_sanitaize_and_update() {
		global $vkExUnit_options;

		// 保存対象の一覧（グローバル変数）を退避し、テストの最後に戻す。
		// Back up the list of save targets (a global) and restore it at the end of the test.
		$backup_vkexunit_options = $vkExUnit_options;

		// 広告設定が保存対象に登録されていなければ登録する。
		// Register the ad settings as a save target when they are not registered yet.
		$option_names = is_array( $vkExUnit_options ) ? wp_list_pluck( $vkExUnit_options, 'option_name' ) : array();
		if ( ! in_array( 'vkExUnit_Ads', $option_names, true ) ) {
			vExUnit_Ads::instance()->option_init();
		}

		// 正規表現の \d と、文字列内の改行 \n を含む JavaScript（issue #1576 の例）。
		// JavaScript with the regex \d and a newline escape \n in a string (the example in issue #1576).
		$script_ad = "<script>\nconst pattern = /\\d+/\nconst label = \"line\\nnext\"\n</script>";
		// 通常のリンクと画像を含む広告。
		// An ordinary ad with a link and an image.
		$link_ad = '<a href="https://example.com/?a=1&b=2" target="_blank" rel="noopener"><img src="https://example.com/ad.png" alt="Ad \'sample\'"></a>';

		$test_cases = array(
			array(
				'test_condition_name' => '本文の前の 1 つ目・2 つ目にバックスラッシュを含むコード => 入力どおり保存（正常系）',
				'input'               => array(
					'before' => array( $script_ad, $script_ad ),
					'more'   => array( '', '' ),
					'after'  => array( '', '' ),
				),
				'expected'            => array(
					'before' => array( $script_ad, $script_ad ),
					'more'   => array( '' ),
					'after'  => array( '' ),
				),
			),
			array(
				'test_condition_name' => 'more タグ位置の 1 つ目・2 つ目にバックスラッシュを含むコード => 入力どおり保存（正常系）',
				'input'               => array(
					'before' => array( '', '' ),
					'more'   => array( $script_ad, $script_ad ),
					'after'  => array( '', '' ),
				),
				'expected'            => array(
					'before' => array( '' ),
					'more'   => array( $script_ad, $script_ad ),
					'after'  => array( '' ),
				),
			),
			array(
				'test_condition_name' => '本文の後の 1 つ目・2 つ目にバックスラッシュを含むコード => 入力どおり保存（正常系）',
				'input'               => array(
					'before' => array( '', '' ),
					'more'   => array( '', '' ),
					'after'  => array( $script_ad, $script_ad ),
				),
				'expected'            => array(
					'before' => array( '' ),
					'more'   => array( '' ),
					'after'  => array( $script_ad, $script_ad ),
				),
			),
			array(
				'test_condition_name' => 'リンクと画像を含む通常の広告 => 引用符も含めて入力どおり保存（正常系）',
				'input'               => array(
					'before' => array( $link_ad, '' ),
					'more'   => array( $link_ad, $script_ad ),
					'after'  => array( '', $link_ad ),
				),
				'expected'            => array(
					'before' => array( $link_ad ),
					'more'   => array( $link_ad, $script_ad ),
					'after'  => array( $link_ad ),
				),
			),
			array(
				'test_condition_name' => '全ての入力欄が空 => 空のまま保存（境界値）',
				'input'               => array(
					'before' => array( '', '' ),
					'more'   => array( '', '' ),
					'after'  => array( '', '' ),
				),
				'expected'            => array(
					'before' => array( '' ),
					'more'   => array( '' ),
					'after'  => array( '' ),
				),
			),
		);

		try {
			foreach ( $test_cases as $case ) {
				delete_option( 'vkExUnit_Ads' );

				// 管理画面から送信された $_POST と同じく、スラッシュを付けて保存する。
				// Save with slashes added, the same as the $_POST submitted from the admin screen.
				veu_main_sanitaize_and_update( wp_slash( array( 'vkExUnit_Ads' => $case['input'] ) ) );
				$saved = get_option( 'vkExUnit_Ads' );
				foreach ( array( 'before', 'more', 'after' ) as $area ) {
					$this->assertSame( $case['expected'][ $area ], $saved[ $area ], $case['test_condition_name'] . ' / ' . $area );
				}

				// 保存された値を入力欄（2 つずつ）に戻して、もう一度保存する。
				// Put the saved values back into the fields (two per area) and save again.
				$resubmit = array();
				foreach ( array( 'before', 'more', 'after' ) as $area ) {
					$resubmit[ $area ] = array(
						$saved[ $area ][0],
						isset( $saved[ $area ][1] ) ? $saved[ $area ][1] : '',
					);
				}
				veu_main_sanitaize_and_update( wp_slash( array( 'vkExUnit_Ads' => $resubmit ) ) );
				$resaved = get_option( 'vkExUnit_Ads' );
				foreach ( array( 'before', 'more', 'after' ) as $area ) {
					$this->assertSame( $case['expected'][ $area ], $resaved[ $area ], $case['test_condition_name'] . ' / ' . $area . ' / 繰り返し保存' );
				}
			}
		} finally {
			// 保存値と保存対象の一覧を元に戻す。
			// Restore the saved value and the list of save targets.
			delete_option( 'vkExUnit_Ads' );
			$vkExUnit_options = $backup_vkexunit_options;
		}
	}

	function test_vExUnit_Ads_get_option() {

		$tests = array(
			// 投稿タイプ指定が存在しなかった（投稿タイプ選択機能実装後に保存された事がない）時用
			array(
				'option'  => array(),
				'correct' => array( 'post' => true ),
			),
			array(
				'option'  => array(
					'post_types' => array( 'post' => false ),
				),
				'correct' => array( 'post' => false ),
			),
			// 固定ページにチェックがはいっている場合
			array(
				'option'  => array(
					'post_types' => array( 'page' => true ),
				),
				'correct' => array( 'page' => true ),
			),
			// 投稿にチェックがはいっている場合
			array(
				'option'  => array(
					'post_types' => array( 'post' => true ),
				),
				'correct' => array( 'post' => true ),
			),
		);

		$before_option = get_option( 'vkExUnit_Ads' );
		delete_option( 'vkExUnit_Ads' );

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_vExUnit_Ads_get_option' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		foreach ( $tests as $key => $test_value ) {
			update_option( 'vkExUnit_Ads', $test_value['option'] );

			$return = vExUnit_Ads::get_option();

			// PHPunit
			$this->assertEquals( $test_value['correct'], $return['post_types'] );
			// print PHP_EOL;
			// 帰り値が配列だから print してもエラーになるだけなのでコメントアウト
			// print 'return    :' . $return['post_types'] . PHP_EOL;
			// print 'correct   :' . $test_value['correct'] . PHP_EOL;
			// // .php test
			// print '<pre style="text-align:left">';
			// print_r( $return['post_types'] ) . PHP_EOL;
			// print_r( $test_value['correct'] );
			// print '</pre>';
			delete_option( 'vkExUnit_Ads' );
		}
		update_option( 'vkExUnit_Ads', $before_option );
	}
}
