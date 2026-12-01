<?php
/**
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

class InsertItemMetaBoxDisplayTest extends WP_UnitTestCase {

	/**
	 * SNSタイトル書き換えのテスト
	 */
	function test_veu_is_insert_item_metabox_display() {

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_veu_is_insert_item_metabox_display' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;

		$test_array = array(
			array(
				'vkExUnit_common_options' => array(
					'active_childPageIndex'    => '',
					'active_pageList_ancestor' => '',
					'active_contact_section'   => '',
					'active_sitemap_page'      => '',
				),
				'test_url'                => admin_url( '/post-new.php?post_type=page' ),
				'correct'                 => false,
			),
			array(
				'vkExUnit_common_options' => array(
					'active_childPageIndex'    => '',
					'active_pageList_ancestor' => '',
					'active_contact_section'   => '',
					'active_sitemap_page'      => true,
				),
				'test_url'                => admin_url( '/post-new.php?post_type=page' ),
				'correct'                 => true,
			),
			array(
				'vkExUnit_common_options' => array(
					'active_childPageIndex'    => true,
					'active_pageList_ancestor' => '',
					'active_contact_section'   => '',
					'active_sitemap_page'      => '',
				),
				'test_url'                => admin_url( '/post-new.php?post_type=page' ),
				'correct'                 => true,
			),
			array(
				'vkExUnit_common_options' => array(
					'active_childPageIndex'    => true,
					'active_pageList_ancestor' => '',
					'active_contact_section'   => '',
					'active_sitemap_page'      => '',
				),
				'post'                    => array(
					'post_type'    => 'page',
					'post_title'   => 'Test Title',
					'post_content' => 'Test Content',
				),
				'test_url'                => '',
				'correct'                 => true,
			),

		);

		$before_vkExUnit_common_options = get_option( 'vkExUnit_common_options' );

		// Log in as an administrator, as on the real edit screen (the post ID in the URL is used
		// only when the current user can read that post).
		// 実際の編集画面と同じく、管理者でログインした状態にする（URL の投稿 ID は、現在の利用者が
		// その投稿を閲覧できるときだけ使われる）.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		foreach ( $test_array as $key => $test_value ) {

			// Set site name
			update_option( 'vkExUnit_common_options', $test_value['vkExUnit_common_options'] );

			if ( ! empty( $test_value['post'] ) && is_array( $test_value['post'] ) ) {
				$posted_id              = wp_insert_post( $test_value['post'], true );
				$test_value['test_url'] = admin_url( '/post.php?post=' . $posted_id . '&action=edit' );
			}

			$this->go_to( $test_value['test_url'] );

			// Reproduce the page edit screen. vk_get_post_type() decides "admin" only by is_admin()
			// (the screen), not by "wp-admin" in the URL, and go_to() clears the screen.
			// 固定ページの編集画面を再現する。vk_get_post_type() は URL の wp-admin ではなく is_admin()
			// （画面の状態）だけで管理画面と判定し、go_to() は画面の状態を消すため、go_to() の後に設定する.
			set_current_screen( 'page' );

			$return = veu_is_insert_item_metabox_display();

			$this->assertEquals( $test_value['correct'], $return );

			print PHP_EOL;

			// print $_SERVER['REQUEST_URI'] . PHP_EOL;
			// print 'correct ::::' . $test_value['correct'] . PHP_EOL;
			// print 'return  ::::' . $return . PHP_EOL;

			// テスト用投稿を削除
			if ( ! empty( $posted_id ) ) {
				wp_delete_post( $posted_id, true );
			}
		}

		// もとの値に戻す
		update_option( 'vkExUnit_common_options', $before_vkExUnit_common_options );
		set_current_screen( 'front' );
	}
}
