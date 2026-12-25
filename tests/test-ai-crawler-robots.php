<?php
/**
 * Tests for AI crawler settings.
 * AI クローラー設定のテスト.
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * Validate crawler settings.
 * クローラー設定の検証.
 */
class AiCrawlerRobotsTest extends WP_UnitTestCase {
	/**
	 * Verify validation and clearing all selections.
	 * 保存・取得の検証と全解除を確認する.
	 */
	public function test_validation() {
		$this->assertCount( 10, veu_ai_crawler_robots_agents() );
		$this->assertSame( array(), veu_ai_crawler_robots_sanitize( null ) );
		$this->assertSame(
			array( 'gptbot' => true ),
			veu_ai_crawler_robots_sanitize(
				array(
					'gptbot'    => '1',
					'unknown'   => true,
					'ccbot'     => array( 1 ),
					'claudebot' => 'false',
				)
			)
		);
		update_option( 'vkExUnit_ai_crawler_robots', array( 'gptbot' => array( 1 ) ) );
		$this->assertSame( "original\r\n", veu_ai_crawler_robots_output( "original\r\n" ) );
	}
	/**
	 * Protect existing content, groups and unfinished groups.
	 * 既存内容、既存グループ、未完グループを保護する.
	 */
	public function test_output() {
		delete_option( 'vkExUnit_ai_crawler_robots' );
		$original = "User-agent: *\r\nAllow: /\r\n";
		$this->assertSame( $original, veu_ai_crawler_robots_output( $original ) );
		update_option( 'vkExUnit_ai_crawler_robots', array( 'gptbot' => true ) );
		$this->assertSame( $original . "\n\nUser-agent: GPTBot\nDisallow: /\n\n", veu_ai_crawler_robots_output( $original ) );
		foreach ( array( "User-agent: gPtBoT\nAllow: /", "User-agent: Other\n\n# comment\n", "User-agent: Other\r\nUser-agent: Another" ) as $input ) {
			$this->assertSame( $input, veu_ai_crawler_robots_output( $input ) );
		}
		update_option( 'blog_public', '0' );
		$this->assertStringContainsString( 'User-agent: GPTBot', apply_filters( 'robots_txt', $original, '0' ) );
		update_option( 'vkExUnit_ai_crawler_robots', veu_ai_crawler_robots_sanitize( null ) );
		$this->assertSame( $original, veu_ai_crawler_robots_output( $original ) );
	}
	/**
	 * Reject invalid and duplicate filtered definitions.
	 * フィルター入力の不正値と重複を取り除く.
	 */
	public function test_agents_filter() {
		$filter = function ( $agents ) {
			$agents['bad']       = array(
				'user_agent'  => "Bot\nDisallow",
				'label'       => 'bad',
				'description' => '',
			);
			$agents['invalid']   = 'bad';
			$agents['duplicate'] = $agents['gptbot'];
			$agents['custom']    = array(
				'user_agent'  => 'Custom_Bot',
				'label'       => '<script>alert(1)</script>',
				'description' => '<img src=x onerror=alert(1)>',
			);
			return $agents;
		};
		add_filter( 'veu_ai_crawler_robots_agents', $filter );
		try {
			$agents = veu_ai_crawler_robots_agents();
			$this->assertCount( 11, $agents );
			$this->assertSame( 'other', $agents['custom']['purpose'] );
			ob_start();
			veu_ai_crawler_robots_admin();
			$html = ob_get_clean();
			$this->assertStringNotContainsString( '<script>alert', $html );
			$this->assertStringNotContainsString( '<img src=x', $html );
			$this->assertStringContainsString( 'name="vkExUnit_ai_crawler_robots[custom]"', $html );
		} finally {
			remove_filter( 'veu_ai_crawler_robots_agents', $filter );
		}
	}
	/**
	 * Verify delivery warnings and enabled controls.
	 * 配信条件に応じた案内と有効な入力欄を確認する.
	 */
	public function test_delivery_warnings() {
		update_option( 'permalink_structure', '' );
		ob_start();
		veu_ai_crawler_robots_admin();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'notice notice-warning inline', $html );
		$this->assertStringContainsString( 'plain permalinks', $html );
		$this->assertStringNotContainsString( 'disabled', $html );
		update_option( 'permalink_structure', '/%postname%/' );
		// Override the public URL after the wp-env WP_HOME constant.
		// wp-env の WP_HOME 定数より後に公開URLを差し替える.
			$home_filter = function () {
				return 'https://example.org/blog/';
			};
			add_filter( 'home_url', $home_filter );
		ob_start();
		veu_ai_crawler_robots_admin();
		$html = ob_get_clean();
			remove_filter( 'home_url', $home_filter );
			$this->assertStringContainsString( 'plain permalinks', $html );
			$this->assertStringContainsString( 'https://example.org/robots.txt', $html );
	}
}
