<?php
/**
 * Widget attribute regression tests. / ウィジェット属性の回帰テスト。
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * Check widget settings on save and output. / 保存時と出力時の設定値を検証する。
 */
class WidgetAttributeEscapingTest extends WP_UnitTestCase {

	/**
	 * Check height normalization. / 高さの正規化を検証する。
	 */
	public function test_update_twitter() {
		$widget = new VK_Twitter_Widget();
		$cases  = array(
			array(
				'test_condition_name' => '整数の高さを保存',
				'input'               => 400,
				'expected'            => 400,
			),
			array(
				'test_condition_name' => '文字列の高さを保存',
				'input'               => '600',
				'expected'            => 600,
			),
			array(
				'test_condition_name' => '全角の高さを保存',
				'input'               => '６００',
				'expected'            => 600,
			),
			array(
				'test_condition_name' => '負の高さを正数にする',
				'input'               => '-400',
				'expected'            => 400,
			),
			array(
				'test_condition_name' => '空の高さをゼロにする',
				'input'               => '',
				'expected'            => 0,
			),
			array(
				'test_condition_name' => '属性を含む高さを整数にする',
				'input'               => '400" onmouseover="alert(1)" x="',
				'expected'            => 400,
			),
		);
		foreach ( $cases as $case ) {
			// Save the submitted height. / 入力された高さを保存する.
			$instance = $widget->update(
				array(
					'title'   => '',
					'account' => 'WordPress',
					'height'  => $case['input'],
				),
				array()
			);
			$this->assertSame( $case['expected'], $instance['height'], $case['test_condition_name'] );
		}
	}

	/**
	 * Check the format allowlist. / 表示形式の許可リストを検証する。
	 */
	public function test_update_new_posts() {
		$widget = new WP_Widget_vkExUnit_post_list();
		$cases  = array(
			array(
				'test_condition_name' => 'サムネイル形式を保存',
				'input'               => '0',
				'expected'            => '0',
			),
			array(
				'test_condition_name' => '日付形式を保存',
				'input'               => '1',
				'expected'            => '1',
			),
			array(
				'test_condition_name' => '整数の形式を保存',
				'input'               => 1,
				'expected'            => '1',
			),
			array(
				'test_condition_name' => 'フォームにない形式を既定値にする',
				'input'               => '2',
				'expected'            => '0',
			),
			array(
				'test_condition_name' => '空の形式を既定値にする',
				'input'               => '',
				'expected'            => '0',
			),
			array(
				'test_condition_name' => '未知の形式を既定値にする',
				'input'               => '3',
				'expected'            => '0',
			),
			array(
				'test_condition_name' => '属性を含む形式を既定値にする',
				'input'               => '0" onmouseover="alert(2)" x="',
				'expected'            => '0',
			),
		);
		foreach ( $cases as $case ) {
			// Use the same defaults as the form. / フォームと同じ既定値で保存する.
			$instance           = $widget::get_options();
			$instance['format'] = $case['input'];
			$saved              = $widget->update( $instance, array() );
			$this->assertSame( $case['expected'], $saved['format'], $case['test_condition_name'] );
		}
	}

	/**
	 * Check saved and legacy Twitter attributes. / 保存後と既存データの Twitter 属性を検証する。
	 */
	public function test_widget_twitter() {
		$widget = new VK_Twitter_Widget();
		$cases  = array(
			array(
				'test_condition_name' => '整数の高さ',
				'height'              => 400,
				'expected'            => '400',
			),
			array(
				'test_condition_name' => '文字列の高さ',
				'height'              => '600',
				'expected'            => '600',
			),
			array(
				'test_condition_name' => 'ゼロは既定の高さ',
				'height'              => 0,
				'expected'            => '400',
			),
			array(
				'test_condition_name' => '空文字は既定の高さ',
				'height'              => '',
				'expected'            => '400',
			),
			array(
				'test_condition_name' => '文字列のゼロは既定の高さ',
				'height'              => '0',
				'expected'            => '400',
			),
			array(
				'test_condition_name' => '高さの属性脱出を防ぐ',
				'height'              => '400" onmouseover="alert(1)" x="',
				'expected'            => null,
			),
			array(
				'test_condition_name' => 'テーマの属性脱出を防ぐ',
				'height'              => 400,
				'expected'            => '400',
				'theme'               => 'light" onmouseover="alert(3)" x="',
			),
		);
		foreach ( array( false, true ) as $save ) {
			foreach ( $cases as $case ) {
				$instance = array(
					'title'      => '',
					'account'    => 'WordPress',
					'height'     => $case['height'],
					'bg_color'   => isset( $case['theme'] ) ? $case['theme'] : 'light',
					'link_color' => '#2b7bb9',
				);
				if ( $save ) {
					$instance = $widget->update( $instance, array() );
				}
				$output = $this->render_widget( $widget, $instance );
				$this->assert_no_event_attributes( $output, $case['test_condition_name'] );
				if ( null !== $case['expected'] ) {
					$this->assertStringContainsString( 'data-height="' . $case['expected'] . '"', $output, $case['test_condition_name'] );
				}
			}
		}
	}

	/**
	 * Check saved and legacy post formats. / 保存後と既存データの表示形式を検証する。
	 */
	public function test_widget_new_posts() {
		$widget = new WP_Widget_vkExUnit_post_list();
		// Ensure both rendering branches have a post. / 両方の表示分岐で投稿を出力する.
		self::factory()->post->create(
			array(
				'post_title'  => 'Widget regression post',
				'post_status' => 'publish',
			)
		);
		foreach ( array( false, true ) as $save ) {
			foreach ( array( 0, 1, 2, '0', '1', '2', '0" onmouseover="alert(2)" x="' ) as $format ) {
				$instance           = $widget::get_options( array( 'title' => '' ) );
				$instance['format'] = $format;
				if ( $save ) {
					$instance = $widget->update( $instance, array() );
				}
				$output = $this->render_widget( $widget, $instance );
				$this->assert_no_event_attributes( $output, '表示形式から属性を追加しない' );
				if ( is_numeric( $format ) ) {
					$expected = $save && 2 === (int) $format ? '0' : (string) $format;
					$this->assertStringContainsString( 'class="veu_postList pt_' . $expected . '"', $output );
					$this->assertStringContainsString( '0' === $expected ? 'postList_miniThumb' : '<ul class="postList">', $output );
				}
			}
		}
	}

	/**
	 * Capture widget output. / ウィジェット出力を取得する。
	 *
	 * @param WP_Widget $widget Widget object. / ウィジェット.
	 * @param array     $instance Settings. / 設定値.
	 * @return string Rendered HTML. / 出力 HTML.
	 */
	private function render_widget( $widget, $instance ) {
		ob_start();
		try {
			$widget->widget(
				array(
					'before_widget' => '',
					'after_widget'  => '',
					'before_title'  => '',
					'after_title'   => '',
				),
				$instance
			);
			return ob_get_contents();
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * Parse attributes rather than matching escaped text. / エスケープ済み文字列ではなく属性を検証する。
	 *
	 * @param string $output Rendered HTML. / 出力 HTML.
	 * @param string $message Case description. / 条件の説明.
	 */
	private function assert_no_event_attributes( $output, $message ) {
		$document = new DOMDocument();
		$document->loadHTML( $output, LIBXML_NOERROR | LIBXML_NOWARNING );
		$xpath = new DOMXPath( $document );
		$this->assertSame( 0, $xpath->query( '//@onmouseover' )->length, $message );
	}
}
