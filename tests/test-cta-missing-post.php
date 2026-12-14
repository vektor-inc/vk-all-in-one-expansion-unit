<?php
/**
 * CTA block context regression tests.
 * CTA ブロックの表示元投稿に関する回帰テスト。
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * Check rendering when the surrounding post is absent or invalid.
 * 表示元投稿が存在しない場合や不正な場合の描画を確認する。
 */
class CTAMissingPostTest extends WP_UnitTestCase {

	/**
	 * Verify missing CTA notices without PHP warnings.
	 * PHP の警告を出さずに存在しない CTA の通知を判定する。
	 *
	 * @return void
	 */
	public function test_veu_cta_block_callback() {
		$original_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$original_user = get_current_user_id();
		$admin_id      = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$page          = self::factory()->post->create_and_get( array( 'post_type' => 'page' ) );
		$cta_id        = self::factory()->post->create( array( 'post_type' => Vk_Call_To_Action::POST_TYPE ) );
		wp_delete_post( $cta_id, true );
		$cases = array(
			array(
				'post'                => $page,
				'user'                => $admin_id,
				'notice'              => true,
				'test_condition_name' => '編集権限があるページでは通知を表示する',
			),
			array(
				'post'                => $page,
				'user'                => 0,
				'notice'              => false,
				'test_condition_name' => '未ログインでは通知を表示しない',
			),
			array(
				'post'                => null,
				'user'                => $admin_id,
				'notice'              => false,
				'test_condition_name' => '投稿が null でも警告を出さない',
			),
			array(
				'post'                => new stdClass(),
				'user'                => $admin_id,
				'notice'              => false,
				'test_condition_name' => 'WP_Post 以外でも警告を出さない',
			),
		);

		// Turn warnings into failures so invalid property access cannot pass.
		// 不正なプロパティ参照を検出するため、警告を例外に変換する.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Test-only warning detection / テスト専用の警告検出.
		set_error_handler(
			static function ( $severity, $message, $file, $line ) {
				if ( $severity & ( E_WARNING | E_NOTICE ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Preserve diagnostic values in tests / テストの診断値を保持.
					throw new ErrorException( $message, 0, $severity, $file, $line );
				}
				return false;
			}
		);
		try {
			foreach ( $cases as $case ) {
				$GLOBALS['post'] = $case['post'];
				wp_set_current_user( $case['user'] );
				$output = veu_cta_block_callback( array( 'postId' => $cta_id ), '' );
				if ( $case['notice'] ) {
					$this->assertStringContainsString( 'alert-warning', $output, $case['test_condition_name'] );
				} else {
					$this->assertSame( '', $output, $case['test_condition_name'] );
				}
			}
		} finally {
			restore_error_handler();
			$GLOBALS['post'] = $original_post;
			wp_set_current_user( $original_user );
		}
	}
}
