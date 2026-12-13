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

require_once __DIR__ . '/helpers/trait-veu-textarea-values.php';

/**
 * WidgetPage test case.
 */
class InsertAdsTest extends WP_UnitTestCase {

	use VEU_Test_Textarea_Values;

	/**
	 * Original user ID. 元のユーザー ID。
	 *
	 * @var int
	 */
	private $original_user_id;

	/**
	 * Set up existing round-trip tests as an administrator.
	 * 既存の往復テストを管理者として準備する。
	 */
	public function set_up() {
		parent::set_up();
		$this->original_user_id = get_current_user_id();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Restore the current user after each test.
	 * 各テストの後に現在のユーザーを元に戻す。
	 */
	public function tear_down() {
		wp_set_current_user( $this->original_user_id );
		parent::tear_down();
	}

	/**
	 * Check all six saved slots and shortcode output with and without unfiltered HTML.
	 * 権限の有無ごとに全6欄の保存値とショートコード出力を確認する。
	 */
	public function test_sanitize_config_unfiltered_html() {
		global $vkExUnit_options;

		$backup_options = $vkExUnit_options;
		$backup_user_id = get_current_user_id();
		$ads            = vExUnit_Ads::instance();
		$test_cases     = array(
			array(
				'role'            => 'author',
				'unfiltered_html' => false,
			),
			array(
				'role'            => 'administrator',
				'unfiltered_html' => true,
			),
		);

		// Isolate the main settings save targets to the ad settings.
		// メイン設定画面の保存対象を広告設定だけに限定する.
		$vkExUnit_options = array();
		$ads->option_init();

		try {
			foreach ( $test_cases as $case ) {
				wp_set_current_user( self::factory()->user->create( array( 'role' => $case['role'] ) ) );
				$this->assertSame( $case['unfiltered_html'], current_user_can( 'unfiltered_html' ) );
				$input    = array();
				$expected = array();
				foreach ( array( 'before', 'more', 'after' ) as $area ) {
					foreach ( array( 0, 1 ) as $slot ) {
						$label                      = $area . $slot;
						$code                       = '<a href="https://example.com/" onclick="alert(1)">' . $label . ' /\\d+/</a><script src="https://example.com/ad.js"></script>'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Stored ad code test fixture (保存する広告コードのテストデータ).
						$input[ $area ][ $slot ]    = $code;
						$expected[ $area ][ $slot ] = $case['unfiltered_html'] ? $code : '<a href="https://example.com/">' . $label . ' /\\d+/</a>';
					}
				}

				// Exercise the callback directly and the main settings save path.
				// コールバック単体とメイン設定画面の保存経路を検証する.
				$sanitized = $ads->sanitize_config( wp_slash( $input ) );
				veu_main_sanitaize_and_update( wp_slash( array( 'vkExUnit_Ads' => $input ) ) );
				$saved = get_option( 'vkExUnit_Ads' );
				foreach ( $expected as $area => $slots ) {
					$this->assertSame( $slots, $sanitized[ $area ], $case['role'] . ' callback ' . $area );
					$this->assertSame( $slots, $saved[ $area ], $case['role'] . ' saved ' . $area );
					$output = do_shortcode( '[vkExUnit_ad area=' . $area . ']' );
					foreach ( $slots as $code ) {
						$this->assertStringContainsString( $code, $output );
					}
					if ( ! $case['unfiltered_html'] ) {
						$this->assertStringNotContainsString( '<script', $output );
						$this->assertStringNotContainsString( 'onclick', $output );
					}
				}
			}
		} finally {
			$vkExUnit_options = $backup_options;
			wp_set_current_user( $backup_user_id );
			delete_option( 'vkExUnit_Ads' );
		}
	}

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

	/**
	 * 設定画面の広告の入力欄に、保存した広告コードがそのまま表示され、表示された値を保存し直しても変わらないか。
	 * Check that the ad code fields on the settings page show the saved ad code as-is, and that saving the shown values again does not change them.
	 *
	 * 設定画面の HTML を出力し、ブラウザと同じ読み方で入力欄の値を取り出して、メイン設定画面の保存処理へ送り直す。
	 * Render the settings page HTML, read the field values the way a browser does, and send them back to the Main Setting save.
	 */
	public function test_render_configPage() {
		global $vkExUnit_options;

		// submit_button() は管理画面でのみ読み込まれるため、テストでは手動で読み込む。
		// submit_button() is only loaded on admin screens, so load it manually in the test.
		require_once ABSPATH . 'wp-admin/includes/template.php';

		// 保存対象の一覧（グローバル変数）を退避し、テストの最後に戻す。
		// Back up the list of save targets (a global) and restore it at the end of the test.
		$backup_vkexunit_options = $vkExUnit_options;

		// 広告設定が保存対象に登録されていなければ登録する。
		// Register the ad settings as a save target when they are not registered yet.
		$option_names = is_array( $vkExUnit_options ) ? wp_list_pluck( $vkExUnit_options, 'option_name' ) : array();
		if ( ! in_array( 'vkExUnit_Ads', $option_names, true ) ) {
			vExUnit_Ads::instance()->option_init();
		}

		// URL の &amp; を含む画像の広告。
		// An image ad with &amp; in the URL.
		$amp_ad = '<a href="https://example.com/?a=1&amp;b=2"><img src="https://example.com/ad.png?w=300&amp;h=250" alt="Ad"></a>';
		// &lt; &gt; で < > を文字として表示する広告。
		// An ad that shows < > as text with &lt; &gt;.
		$lt_ad = '<p class="ad-label">&lt;PR&gt; Sponsored &quot;link&quot;</p>';
		// JavaScript の文字列に </textarea> を含む広告。
		// An ad with </textarea> inside a JavaScript string.
		$textarea_ad = "<script>\nvar html = \"<textarea></textarea>\";\nvar pattern = /\\d+/;\n</script>";
		// 通常のリンクと画像を含む広告。
		// An ordinary ad with a link and an image.
		$link_ad = '<a href="https://example.com/" target="_blank" rel="noopener"><img src="https://example.com/ad.png" alt="Ad"></a>';

		$test_cases = array(
			array(
				'test_condition_name' => '&amp; / &lt; / </textarea> を含む広告を 6 つの入力欄に保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => array(
					'before' => array( $amp_ad, $lt_ad ),
					'more'   => array( $textarea_ad, $amp_ad ),
					'after'  => array( $lt_ad, $textarea_ad ),
				),
				'expected'            => array(
					'before' => array( $amp_ad, $lt_ad ),
					'more'   => array( $textarea_ad, $amp_ad ),
					'after'  => array( $lt_ad, $textarea_ad ),
				),
			),
			array(
				'test_condition_name' => '通常のリンクと画像の広告を 1 つ目だけに保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => array(
					'before' => array( $link_ad, '' ),
					'more'   => array( $link_ad, '' ),
					'after'  => array( $link_ad, '' ),
				),
				'expected'            => array(
					'before' => array( $link_ad ),
					'more'   => array( $link_ad ),
					'after'  => array( $link_ad ),
				),
			),
			array(
				'test_condition_name' => '全ての入力欄が空 => 空のまま（境界値）',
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

				// 表示 → 送り直しを 2 回繰り返し、入力欄の値と保存値が変わらないことを確かめる。
				// Repeat render -> resubmit twice and check that neither the field values nor the saved value change.
				for ( $round = 1; $round <= 2; $round++ ) {
					ob_start();
					vExUnit_Ads::instance()->render_configPage();
					$shown = $this->get_ad_textarea_values( ob_get_clean() );

					foreach ( array( 'before', 'more', 'after' ) as $area ) {
						$expected_shown = array(
							$case['expected'][ $area ][0],
							isset( $case['expected'][ $area ][1] ) ? $case['expected'][ $area ][1] : '',
						);
						$this->assertSame( $expected_shown, $shown[ $area ], $case['test_condition_name'] . ' / ' . $area . ' / ' . $round . ' 回目の表示' );
					}

					veu_main_sanitaize_and_update( wp_slash( array( 'vkExUnit_Ads' => $shown ) ) );
					$saved = get_option( 'vkExUnit_Ads' );
					foreach ( array( 'before', 'more', 'after' ) as $area ) {
						$this->assertSame( $case['expected'][ $area ], $saved[ $area ], $case['test_condition_name'] . ' / ' . $area . ' / ' . $round . ' 回目の再保存' );
					}
				}
			}
		} finally {
			// 保存値と保存対象の一覧を元に戻す。
			// Restore the saved value and the list of save targets.
			delete_option( 'vkExUnit_Ads' );
			$vkExUnit_options = $backup_vkexunit_options;
		}
	}

	/**
	 * 設定画面の HTML から、広告の入力欄（textarea）の値を、挿入位置ごとにブラウザと同じ読み方で取り出す。
	 * Read the values of the ad fields (textarea) from the settings page HTML, per insert position, the way a browser does.
	 *
	 * 読み方は VEU_Test_Textarea_Values::get_textarea_values() による。
	 * The reading is done by VEU_Test_Textarea_Values::get_textarea_values().
	 *
	 * @param string $html 設定画面の HTML / The settings page HTML.
	 * @return array 'before' / 'more' / 'after' ごとの入力欄の値の配列 / Field values keyed by 'before' / 'more' / 'after'.
	 */
	private function get_ad_textarea_values( $html ) {
		$values = array();
		foreach ( array( 'before', 'more', 'after' ) as $area ) {
			$values[ $area ] = $this->get_textarea_values( $html, 'vkExUnit_Ads[' . $area . '][]' );
		}
		return $values;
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
