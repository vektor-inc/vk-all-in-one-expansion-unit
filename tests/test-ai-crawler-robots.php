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
	 * Verify appending rules without extending existing unfinished groups (issue #1520).
	 * 未完グループへ拒否指定を連結しないことを確認する (issue #1520).
	 *
	 * @dataProvider existing_groups
	 * @param string $input Existing robots.txt. / 既存の robots.txt.
	 * @param bool   $append Whether rules should be appended. / 追記するか.
	 */
	public function test_veu_ai_crawler_robots_output( $input, $append ) {
		update_option( 'vkExUnit_ai_crawler_robots', array( 'gptbot' => true ) );
		$expected = $append ? $input . "\n\nUser-agent: GPTBot\nDisallow: /\n\n" : $input;
		$this->assertSame( $expected, veu_ai_crawler_robots_output( $input ) );
	}

	/**
	 * List inputs and expectations from the specification table.
	 * 仕様書の表に対応する入力と期待結果を返す.
	 *
	 * @return array Existing content and append expectations. / 既存内容と追記の期待結果.
	 */
	public function existing_groups() {
		return array(
			'empty'                  => array( '', true ),
			'wordpress'              => array( "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n", true ),
			'agent_only'             => array( 'User-agent: *', false ),
			'crawl_delay'            => array( "User-agent: *\nCrawl-delay: 10", false ),
			'sitemap'                => array( "User-agent: *\nSitemap: https://example.org/sitemap.xml", false ),
			'unfinished_second'      => array( "User-agent: *\nDisallow: /private/\nUser-agent: bingbot\nCrawl-delay: 10", false ),
			'consecutive_agents'     => array( "User-agent: *\nUser-agent: bingbot\nDisallow: /private/", true ),
			'empty_disallow'         => array( "User-agent: *\nDisallow:", true ),
			'allow_only'             => array( "User-agent: *\nAllow: /", true ),
			'completed_then_sitemap' => array( "User-agent: *\nDisallow: /private/\nSitemap: https://example.org/sitemap.xml", true ),
			'unfinished_comments'    => array( "User-agent: *\n# comment\n\nCrawl-delay: 10 # comment\n", false ),
			'completed_comments'     => array( "User-agent: *\n# comment\n\nDisallow: # comment\n", true ),
			'unfinished_mixed_case'  => array( "uSeR-aGeNt: *\ncRaWl-DeLaY: 10", false ),
			'completed_mixed_case'   => array( "uSeR-aGeNt: *\ndIsAlLoW: /", true ),
			'unfinished_whitespace'  => array( " User-agent \t: * \n Crawl-delay : 10 ", false ),
			'completed_whitespace'   => array( " User-agent \t: * \n Allow \t: / ", true ),
			'unfinished_crlf'        => array( "User-agent: *\r\nSitemap: https://example.org/sitemap.xml\r\n", false ),
			'completed_crlf'         => array( "User-agent: *\r\nDisallow:\r\n", true ),
			'unfinished_cr'          => array( "User-agent: *\rCrawl-delay: 10\r", false ),
			'completed_cr'           => array( "User-agent: *\rAllow: /\r", true ),
			'comment_only'           => array( "# User-agent: *\n\n", true ),
			'unknown_directives'     => array( "User-agent: *\nNot-Allow: /\nDisallow-other: /", false ),
			'existing_gptbot'        => array( "User-agent: gPtBoT\nAllow: /", false ),
		);
	}

	/**
	 * Reject invalid and duplicate filtered definitions.
	 * フィルター入力の不正値と重複を取り除く.
	 */
	public function test_agents_filter() {
		$filter = function ( $agents ) {
			$agents['bad']                            = array(
				'user_agent'  => "Bot\nDisallow",
				'label'       => 'bad',
				'description' => '',
			);
			$agents['google-extended']['description'] = '<a href="https://example.org">Search Console</a>';
			$agents['invalid']                        = 'bad';
			$agents['duplicate']                      = $agents['gptbot'];
			$agents['custom']                         = array(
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
			$this->assertStringNotContainsString( 'href="https://search.google.com/search-console"', $html );
			$this->assertStringContainsString( '&lt;a href=', $html );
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
		foreach ( array( false, true ) as $subdirectory ) {
			foreach ( array( '', '/%postname%/' ) as $permalinks ) {
				update_option( 'permalink_structure', $permalinks );
				$home_filter = function () use ( $subdirectory ) {
					return $subdirectory ? 'https://example.org/blog/' : 'https://example.org/';
				};
				add_filter( 'home_url', $home_filter );
				try {
					ob_start();
					veu_ai_crawler_robots_admin();
					$html = ob_get_clean();
					// Keep the responsive spacing scoped to this settings table (#1520).
					$this->assertStringContainsString( 'class="form-table veu-ai-crawler-table"', $html );
					$this->assertSame( $subdirectory, (bool) strpos( $html, 'Your public site URL is in a subdirectory' ) );
					$this->assertSame( ! $subdirectory && '' === $permalinks, (bool) strpos( $html, 'With plain permalinks' ) );
					$this->assertStringNotContainsString( 'disabled', $html );
					$this->assertStringContainsString( 'https://example.org/robots.txt" target="_blank"', $html );
					$this->assertStringContainsString( 'Open robots.txt (new tab)', $html );
					$this->assertStringContainsString( 'Open Settings &gt; Reading', $html );
					// Inspect attributes independently of the order added by WordPress.
					// WordPress が付ける属性の順序に依存せず確認する.
					$link = new WP_HTML_Tag_Processor( $html );
					while ( $link->next_tag( 'a' ) && 'https://search.google.com/search-console' !== $link->get_attribute( 'href' ) ) {
						continue;
					}
					$this->assertSame( 'https://search.google.com/search-console', $link->get_attribute( 'href' ) );
					$this->assertSame( '_blank', $link->get_attribute( 'target' ) );
					$this->assertContains( 'noopener', explode( ' ', $link->get_attribute( 'rel' ) ) );
					$this->assertContains( 'noreferrer', explode( ' ', $link->get_attribute( 'rel' ) ) );
					$this->assertStringContainsString( 'unchecked crawlers.</p><p>Blocking uses', $html );
					$this->assertStringContainsString( 'directly to that file.</p><p>If robots.txt', $html );
				} finally {
					remove_filter( 'home_url', $home_filter );
				}
			}
		}
	}

	/**
	 * Keep file warnings consistent with permalink guidance.
	 * 実ファイルがある場合は設定変更だけで解決すると案内しない.
	 */
	public function test_physical_file_warning() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$file = get_home_path() . 'robots.txt';
		$this->assertFileDoesNotExist( $file );
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$filesystem = new WP_Filesystem_Direct( null );
		$this->assertTrue( $filesystem->put_contents( $file, "User-agent: *\nAllow: /\n", 0644 ) );
		try {
			foreach ( array( '', '/%postname%/' ) as $permalinks ) {
				update_option( 'permalink_structure', $permalinks );
				ob_start();
				veu_ai_crawler_robots_admin();
				$html = ob_get_clean();
				$this->assertStringContainsString( 'A robots.txt file was found on your server.', $html );
				$this->assertStringNotContainsString( 'Change the permalink structure', $html );
				$this->assertStringNotContainsString( 'disabled', $html );
			}
		} finally {
			wp_delete_file( $file );
		}
	}

	/**
	 * Accept numeric keys while preserving user-agent validation.
	 * 数字入りキーと数字だけのキーを許可し、名前の検証を維持する.
	 */
	public function test_numeric_keys() {
		$filter = function () {
			$agents = array();
			foreach ( array( 'bot2', 123, 'bad.key', "bad\nkey", '' ) as $index => $key ) {
				$agents[ $key ] = array(
					'user_agent'  => 'Bot' . str_repeat( 'x', $index ),
					'label'       => 'Bot',
					'description' => '',
				);
			}
			$agents['bad_agent2'] = array(
				'user_agent'  => 'Bot2',
				'label'       => 'Bot',
				'description' => '',
			);
			return $agents;
		};
		add_filter( 'veu_ai_crawler_robots_agents', $filter );
		try {
			$this->assertSame( array( 'bot2', 123 ), array_keys( veu_ai_crawler_robots_agents() ) );
			$selected = array(
				'bot2' => true,
				123    => true,
			);
			$this->assertSame( $selected, veu_ai_crawler_robots_sanitize( $selected ) );
			update_option( 'vkExUnit_ai_crawler_robots', $selected );
			$this->assertSame( "original\n\nUser-agent: Bot\nDisallow: /\n\nUser-agent: Botx\nDisallow: /\n\n", veu_ai_crawler_robots_output( 'original' ) );
		} finally {
			remove_filter( 'veu_ai_crawler_robots_agents', $filter );
		}
	}
}
