<?php
/**
 * Author details regression tests. 著者情報の回帰テスト。
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Test fixtures. テスト用入力。
/**
 * Tests author fields. 著者情報を検証する。
 */
class Author_Details_Test extends WP_UnitTestCase {
	/**
	 * 保存・出力・拒否・消去を検証する。 Verify saving, output, rejection and clearing.
	 */
	public function test_author_details_round_trip() {
		$previous = $_POST;
		$current  = get_current_user_id();
		$id       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $id );
		try {
			$_POST = wp_slash(
				array(
					'author_type'            => 'person',
					'author_sameAs'          => "\nhttps://example.com/a\ninvalid\nhttps://example.com/b\nhttps://example.com/a",
					'veu_author_image_url'   => 'https://example.com/photo.jpg',
					'veu_author_job_title'   => '<b>Editor \\ R&D</b>',
					'veu_author_knows_about' => " PHP \\ R&D \nWordPress\nPHP \\ R&D",
				)
			);
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			update_user_meta( $id, 'description', '<b>Biography & work</b>' );
			$data = VK_Article_Srtuctured_Data::get_author_array( $id );
			$this->assertSame( array( 'https://example.com/a', 'https://example.com/b' ), $data['sameAs'] );
			$this->assertSame( 'Editor \\ R&D', $data['jobTitle'] );
			$this->assertSame( array( 'PHP \\ R&D', 'WordPress' ), $data['knowsAbout'] );
			$this->assertSame( 'Biography & work', $data['description'] );
			$this->assertSame( 'https://example.com/photo.jpg', $data['image'] );
			$this->assertSame( array( array( 'author_sameAs', 3 ) ), get_transient( 'veu_author_errors_' . $id . '_' . $id ) );
			$_POST = array(
				'author_sameAs'        => 'bad',
				'veu_author_image_url' => 'javascript:bad',
			);
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			$this->assertSame( $data, VK_Article_Srtuctured_Data::get_author_array( $id ) );
			$_POST = array( 'author_type' => 'organization' );
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			$data = VK_Article_Srtuctured_Data::get_author_array( $id );
			$this->assertArrayNotHasKey( 'jobTitle', $data );
			$this->assertArrayNotHasKey( 'description', $data );
			$this->assertSame( 'Editor \\ R&D', get_user_meta( $id, 'veu_author_job_title', true ) );
			$_POST = array(
				'author_sameAs'          => '',
				'veu_author_image_url'   => '',
				'veu_author_knows_about' => '',
			);
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			$data = VK_Article_Srtuctured_Data::get_author_array( $id );
			foreach ( array( 'sameAs', 'image', 'knowsAbout' ) as $key ) {
				$this->assertArrayNotHasKey( $key, $data );
			}
		} finally {
			$_POST = $previous;
			wp_set_current_user( $current );
		}
	}

	/**
	 * 互換性と型・権限を検証する。 Verify compatibility, types and permissions.
	 */
	public function test_legacy_and_invalid_input() {
		$previous = $_POST;
		$current  = get_current_user_id();
		$id       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $id );
		try {
			$legacy = 'https://example.com/?a=1&b=2';
			update_user_meta( $id, 'author_sameAs', $legacy );
			$_POST = wp_slash( array( 'author_sameAs' => $legacy ) );
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			$this->assertSame( $legacy, get_user_meta( $id, 'author_sameAs', true ) );
			$this->assertSame( $legacy, VK_Article_Srtuctured_Data::get_author_array( $id )['sameAs'] );
			$_POST = array(
				'author_sameAs'        => array( 'bad' ),
				'veu_author_job_title' => array( 'bad' ),
			);
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			$this->assertSame( $legacy, get_user_meta( $id, 'author_sameAs', true ) );
			wp_set_current_user( 0 );
			$_POST = array( 'author_sameAs' => '' );
			VK_Article_Srtuctured_Data::update_author_structure_data( $id, get_userdata( $id ) );
			$this->assertSame( $legacy, get_user_meta( $id, 'author_sameAs', true ) );
			update_user_meta( $id, 'author_sameAs', '' );
			update_user_meta( $id, 'veu_author_same_as_extra', array( 'https://example.com/extra' ) );
			$this->assertArrayNotHasKey( 'sameAs', VK_Article_Srtuctured_Data::get_author_array( $id ) );
			foreach ( array( 'bad', 'ftp://example.com', 'https://', "https://example.com/\nhttps://example.org" ) as $invalid ) {
				$this->assertSame( '', VK_Article_Srtuctured_Data::sanitize_author_url( $invalid ) );
			}
		} finally {
			$_POST = $previous;
			wp_set_current_user( $current );
		}
	}

	/**
	 * 入力欄と通知の関連付けを検証する。 Verify field associations and notices.
	 */
	public function test_profile_ui_and_notice() {
		global $user_id;
		$previous_id     = $user_id;
		$previous_screen = get_current_screen();
		$current         = get_current_user_id();
		$user_id         = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		try {
			ob_start();
			VK_Article_Srtuctured_Data::add_user_meta_structure_data_ui();
			$html = ob_get_clean();
			$this->assertSame( 1, substr_count( $html, 'for="veu_author_image_url"' ) );
			$this->assertStringContainsString( 'aria-describedby="veu_author_image_url_description"', $html );
			$this->assertStringContainsString( 'href="#description"', $html );
			VK_Article_Srtuctured_Data::enqueue_author_media( 'index.php' );
			$this->assertFalse( wp_script_is( 'veu-author-media', 'enqueued' ) );
			VK_Article_Srtuctured_Data::enqueue_author_media( 'profile.php' );
			$this->assertTrue( wp_script_is( 'veu-author-media', 'enqueued' ) );
			set_current_screen( 'profile' );
			$key = 'veu_author_errors_' . $user_id . '_' . $user_id;
			set_transient( $key, array( array( 'author_sameAs', 2 ) ), 60 );
			ob_start();
			VK_Article_Srtuctured_Data::author_save_notice();
			$notice = ob_get_clean();
			$this->assertStringContainsString( 'line 2', $notice );
			$this->assertFalse( get_transient( $key ) );
		} finally {
			wp_dequeue_script( 'veu-author-media' );
			$GLOBALS['current_screen'] = $previous_screen;
			wp_set_current_user( $current );
			$user_id = $previous_id;
		}
	}
}
