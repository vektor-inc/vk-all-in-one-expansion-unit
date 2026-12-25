<?php
/**
 * Parent metabox tests.
 * 統合メタボックスのテスト。
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

require_once __DIR__ . '/helpers/trait-veu-html-assertions.php';
require_once VEU_DIRECTORY_PATH . '/admin/admin-post-metabox.php';

/**
 * Verify the parent metabox controls.
 * 統合メタボックスの操作ボタンを検証する。
 */
class AdminPostMetaboxTest extends WP_UnitTestCase {

	use VEU_Test_Html_Assertions;

	/**
	 * Verify that bulk toggle buttons cannot submit the post form (#1588).
	 * 一括開閉ボタンが投稿フォームを送信しないことを検証する（#1588）。
	 *
	 * @return void
	 */
	public function test_veu_parent_metabox_body() {
		// Test the parent controls independently of registered child metaboxes.
		// 子メタボックスの登録に依存せず、親の操作ボタンを検証する。
		global $wp_filter;
		$hook = isset( $wp_filter['veu_post_metabox_body'] ) ? clone $wp_filter['veu_post_metabox_body'] : null;
		remove_all_actions( 'veu_post_metabox_body' );

		ob_start();
		try {
			veu_parent_metabox_body();
			$html = ob_get_contents();
		} finally {
			ob_end_clean();
			if ( null === $hook ) {
				unset( $wp_filter['veu_post_metabox_body'] );
			} else {
				$wp_filter['veu_post_metabox_body'] = $hook;
			}
		}

		// Check both controls regardless of attribute order.
		// 両方のボタンを、属性の並び順に依存せず検証する。
		foreach ( array( 'open', 'close' ) as $state ) {
			$this->assert_html_tag_has_attributes(
				$html,
				'button',
				array(
					'class' => 'button button-default veu_metabox_all_section_toggle_btn_' . $state,
					'type'  => 'button',
				),
				$state . ' button must not submit the post form.'
			);
		}
	}
}
