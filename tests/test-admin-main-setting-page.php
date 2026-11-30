<?php
/**
 * Main setting page test
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * Test case for vkExUnit_the_main_setting_body().
 * vkExUnit_the_main_setting_body() のテスト。
 */
class AdminMainSettingPageTest extends WP_UnitTestCase {

	/**
	 * The registered settings before the test.
	 * テスト前に登録されていた設定。
	 *
	 * @var mixed
	 */
	private $backup_vkexunit_options;

	/**
	 * Back up the registered settings.
	 * 登録されている設定を退避する。
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		$this->backup_vkexunit_options = isset( $GLOBALS['vkExUnit_options'] ) ? $GLOBALS['vkExUnit_options'] : null;
	}

	/**
	 * Restore the registered settings.
	 * 退避した設定を元に戻す。
	 *
	 * @return void
	 */
	public function tear_down() {
		$GLOBALS['vkExUnit_options'] = $this->backup_vkexunit_options;
		parent::tear_down();
	}

	/**
	 * Render page callback that outputs nothing.
	 * 何も出力しない設定画面のコールバック。
	 *
	 * @return void
	 */
	public function render_nothing() {
	}

	/**
	 * Test the section output of vkExUnit_the_main_setting_body().
	 * vkExUnit_the_main_setting_body() のセクション出力をテストする。
	 *
	 * @return void
	 */
	public function test_vkExUnit_the_main_setting_body() {
		$render_page = array( $this, 'render_nothing' );

		$test_cases = array(
			array(
				'test_condition_name' => '既存の固定の option_name が1件の場合 => そのまま出力される',
				'options'             => array(
					array(
						'option_name' => 'vkExUnit_description_options',
						'render_page' => $render_page,
					),
				),
				'expected'            => '<section id="vkExUnit_description_options"></section>',
			),
			array(
				'test_condition_name' => '既存の固定の option_name が2件の場合 => どちらもそのまま出力される',
				'options'             => array(
					array(
						'option_name' => 'vkExUnit_sns_options',
						'render_page' => $render_page,
					),
					array(
						'option_name' => 'vk_google_tag_manager_related_options',
						'render_page' => $render_page,
					),
				),
				'expected'            => '<section id="vkExUnit_sns_options"></section><section id="vk_google_tag_manager_related_options"></section>',
			),
			array(
				'test_condition_name' => 'option_name に二重引用符を含む場合 => &quot; に変換して出力される',
				'options'             => array(
					array(
						'option_name' => 'sample"name',
						'render_page' => $render_page,
					),
				),
				'expected'            => '<section id="sample&quot;name"></section>',
			),
			array(
				'test_condition_name' => 'option_name に山括弧・アンパサンド・単引用符を含む場合 => 文字参照に変換して出力される',
				'options'             => array(
					array(
						'option_name' => "a<b>&c'd",
						'render_page' => $render_page,
					),
				),
				'expected'            => '<section id="a&lt;b&gt;&amp;c&#039;d"></section>',
			),
			array(
				'test_condition_name' => 'render_page が未登録の場合 => セクションを出力しない',
				'options'             => array(
					array(
						'option_name' => 'vkExUnit_description_options',
						'render_page' => '',
					),
				),
				'expected'            => '',
			),
		);

		foreach ( $test_cases as $case ) {
			// 設定の登録内容をテストケースのものに差し替える。
			// Replace the registered settings with the ones in the test case.
			$GLOBALS['vkExUnit_options'] = $case['options'];

			// 出力を取得する。
			// Capture the output.
			ob_start();
			vkExUnit_the_main_setting_body();
			$output = ob_get_clean();

			// セクションを囲む div の中身だけを取り出す（nonce の値は毎回変わるため比較しない）。
			// Extract only the inside of the div that wraps the sections ( the nonce value changes every time, so it is not compared ).
			$start  = strpos( $output, '<div>' ) + strlen( '<div>' );
			$end    = strrpos( $output, '</div>' );
			$actual = substr( $output, $start, $end - $start );

			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}
}
