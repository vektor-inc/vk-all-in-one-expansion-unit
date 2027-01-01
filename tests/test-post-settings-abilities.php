<?php
/**
 * Tests of the abilities to read and update the per-post settings.
 * 投稿ごとの設定を確認・更新するアビリティのテスト。
 *
 * @package vk-all-in-one-expansion-unit
 */

if ( ! class_exists( '\\VektorInc\\AiConnectorCore\\Permissions' ) ) {
	require_once __DIR__ . '/helpers/class-permissions.php';
}

/**
 * PostSettingsAbilitiesTest
 */
class PostSettingsAbilitiesTest extends WP_UnitTestCase {

	const GET    = 'vk-all-in-one-expansion-unit/get-post-settings';
	const UPDATE = 'vk-all-in-one-expansion-unit/update-post-settings';

	/**
	 * Activate all features and log in as an administrator.
	 * すべての機能を有効にし、管理者でログインする。
	 */
	public function set_up() {
		parent::set_up();
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'Abilities API is not available.' );
		}
		$this->set_features( array() );
		// 自動アイキャッチは既定でオフのため、有効なサイトと同じくクラスを読み込む。
		// The automatic featured image is off by default, so load the class as on a site where it is active.
		require_once dirname( __DIR__ ) . '/inc/auto-eyecatch/class-veu-auto-eyecatch.php';
		\VektorInc\AiConnectorCore\Permissions::$allowed = array( 'draft', 'live' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Restore the stub and the login state.
	 * スタブとログイン状態を戻す。
	 */
	public function tear_down() {
		\VektorInc\AiConnectorCore\Permissions::$allowed = array( 'draft', 'live' );
		\VektorInc\AiConnectorCore\Permissions::$result  = null;
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Save the activation settings. Features not listed are active.
	 * 機能の有効化設定を保存する。指定しない機能はすべて有効。
	 *
	 * @param string[] $disabled 無効にする機能.
	 */
	private function set_features( $disabled ) {
		$options = array();
		foreach ( array_merge( array_keys( veu_get_feature_meta_map() ), array( 'wpTitle' ) ) as $feature ) {
			$options[ 'active_' . $feature ] = ! in_array( $feature, $disabled, true );
		}
		update_option( 'vkExUnit_common_options', $options );
	}

	/**
	 * Create a post.
	 * 投稿を作る。
	 *
	 * @param array $args 投稿の内容.
	 * @return int
	 */
	private function create_post( $args = array() ) {
		return self::factory()->post->create( $args );
	}

	/**
	 * Run get-post-settings.
	 * get を実行する。
	 *
	 * @param int $post_id 投稿ID.
	 * @return array|WP_Error
	 */
	private function get_settings( $post_id ) {
		return wp_get_ability( self::GET )->execute( array( 'post_id' => $post_id ) );
	}

	/**
	 * Run update-post-settings.
	 * update を実行する。
	 *
	 * @param int   $post_id  投稿ID.
	 * @param array $settings 設定.
	 * @return array|WP_Error
	 */
	private function update_settings( $post_id, $settings ) {
		return wp_get_ability( self::UPDATE )->execute(
			array(
				'post_id'  => $post_id,
				'settings' => $settings,
			)
		);
	}

	/**
	 * Registration ( MCP exposure and annotations ).
	 * 登録内容（MCP 公開と annotations）.
	 */
	public function test_veu_register_post_settings_abilities() {
		$expected = array(
			self::GET    => array( true, false, true ),
			self::UPDATE => array( false, true, true ),
		);
		foreach ( $expected as $name => $annotations ) {
			$meta = wp_get_ability( $name )->get_meta();
			$this->assertTrue( $meta['mcp']['public'], $name );
			$this->assertSame(
				$annotations,
				array( $meta['annotations']['readonly'], $meta['annotations']['destructive'], $meta['annotations']['idempotent'] ),
				$name
			);
		}
	}

	/**
	 * Registration causes no error without the Abilities API.
	 * It runs in another process where the functions of the Abilities API do not exist.
	 * Abilities API が無い環境で登録処理を呼んでもエラーにならない。
	 * 別プロセスで、WordPress の Abilities API の関数が無い状態を作って実行する。
	 */
	public function test_veu_register_post_settings_abilities_without_api() {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Quote a path for the child process.
		$path   = var_export( dirname( __DIR__ ) . '/inc/post-settings-abilities/post-settings-abilities.php', true );
		$script = 'define( "ABSPATH", "/" );'
			. 'function add_action() {}'
			. 'require ' . $path . ';'
			. 'veu_register_post_settings_ability_category(); veu_register_post_settings_abilities(); echo "ok";';
		$output = array();
		$status = null;
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- A test which needs a process without the API.
		exec( escapeshellarg( PHP_BINARY ) . ' -d error_reporting=E_ALL -d display_errors=1 -r ' . escapeshellarg( $script ) . ' 2>&1', $output, $status );
		$this->assertSame( 0, $status );
		$this->assertSame( 'ok', implode( "\n", $output ) );
	}

	/**
	 * Result of get-post-settings.
	 * 取得の内容.
	 */
	public function test_veu_execute_get_post_settings() {
		$cta_id  = self::factory()->post->create(
			array(
				'post_type'  => 'cta',
				'post_title' => 'My CTA',
			)
		);
		$post_id = $this->create_post();
		$page_id = $this->create_post( array( 'post_type' => 'page' ) );

		update_post_meta( $post_id, '_vk_print_noindex', 'true' );
		// 旧処理が保存する '1' も、表示側と同じく有効扱い。
		// '1' saved by the old processing is also on, the same as the front end.
		update_post_meta( $post_id, 'sns_share_botton_hide', '1' );
		update_post_meta( $post_id, '_veu_custom_css', '.a{color:red}' );
		update_post_meta(
			$post_id,
			'veu_head_title',
			array(
				'title'          => 'Head',
				'add_site_title' => 'checked',
			)
		);
		// サイトマップの除外は 'true' しか見ないので '1' は無効扱い。
		// The sitemap only looks for 'true', so '1' is off.
		update_post_meta( $page_id, 'sitemap_hide', '1' );

		$result   = $this->get_settings( $post_id );
		$settings = $result['settings'];
		$this->assertSame( 'post', $result['post_type'] );
		$this->assertTrue( $settings['_vk_print_noindex'] );
		$this->assertTrue( $settings['sns_share_botton_hide'] );
		$this->assertFalse( $settings['vkExUnit_EyeCatch_disable'] );
		$this->assertSame( '', $settings['vkExUnit_sns_title'] );
		$this->assertSame( '.a{color:red}', $settings['_veu_custom_css'] );
		$this->assertSame( 'common', $settings['veu_display_promotion_alert'] );
		$this->assertSame( '0', $settings['vkexunit_cta_each_option'] );
		$this->assertSame(
			array(
				'title'          => 'Head',
				'add_site_title' => true,
			),
			$settings['veu_head_title']
		);
		$this->assertContains( (string) $cta_id, wp_list_pluck( $result['cta_choices'], 'value' ) );

		// 固定ページ限定の項目は投稿に含めない。
		// Page only settings are not included for posts.
		$page_only = array( 'sitemap_hide', 'vkExUnit_sitemap', '_exclude_from_list_pages', 'vkExUnit_childPageIndex', 'vkExUnit_pageList_ancestor', 'vkExUnit_contact_enable' );
		$this->assertSame( array(), array_intersect( $page_only, array_keys( $settings ) ) );

		$page_settings = $this->get_settings( $page_id )['settings'];
		$this->assertSame( array(), array_diff( $page_only, array_keys( $page_settings ) ) );
		$this->assertFalse( $page_settings['sitemap_hide'] );

		// CTA 投稿タイプは公開投稿タイプではないため扱わない。CTA の選択も対象外。
		// The CTA post type is not public, so it is not handled. The CTA selection is not available either.
		$this->assertSame( 'veu_unsupported_post', $this->get_settings( $cta_id )->get_error_code() );
		$fields = veu_get_post_setting_fields();
		$this->assertNotSame( '', veu_get_post_setting_unavailable_reason( $fields['vkexunit_cta_each_option'], get_post( $cta_id ) ) );
	}

	/**
	 * Only the sent settings change, and they are saved in the same form as the editor.
	 * 渡した項目だけが変わり、編集画面と同じ形で保存される。
	 */
	public function test_veu_execute_update_post_settings() {
		$cta_id  = self::factory()->post->create( array( 'post_type' => 'cta' ) );
		$page_id = $this->create_post( array( 'post_type' => 'page' ) );
		update_post_meta( $page_id, 'vkExUnit_sns_title', 'Keep' );
		update_post_meta( $page_id, 'sns_share_botton_hide', 'true' );

		$test_cases = array(
			array( '_vk_print_noindex', true, 'true' ),
			array( '_vk_print_noindex', false, '' ),
			array( 'sitemap_hide', true, 'true' ),
			array( 'vkExUnit_sitemap', true, 'true' ),
			array( 'vkExUnit_EyeCatch_disable', true, 'true' ),
			array( '_exclude_from_list_pages', true, 'true' ),
			array( 'vkExUnit_childPageIndex', true, 'true' ),
			array( 'vkExUnit_pageList_ancestor', true, 'true' ),
			array( 'vkExUnit_contact_enable', true, 'true' ),
			array( 'veu_display_promotion_alert', 'hide', 'hide' ),
			array( 'vkexunit_cta_each_option', 'random', 'random' ),
			array( 'vkexunit_cta_each_option', 'disable', 'disable' ),
			array( 'vkexunit_cta_each_option', (string) $cta_id, (string) $cta_id ),
			array( 'vkexunit_cta_each_option', '0', '0' ),
		);
		foreach ( $test_cases as $case ) {
			list( $key, $value, $stored ) = $case;
			$result                       = $this->update_settings( $page_id, array( $key => $value ) );
			$this->assertNotWPError( $result, $key );
			$this->assertSame( array( $key ), $result['updated'] );
			$this->assertSame( $value, $result['settings'][ $key ], $key );
			$this->assertSame( $stored, get_post_meta( $page_id, $key, true ), $key );
		}
		$this->assertSame( 'Keep', get_post_meta( $page_id, 'vkExUnit_sns_title', true ) );
		$this->assertSame( 'true', get_post_meta( $page_id, 'sns_share_botton_hide', true ) );
		$this->assertSame( (string) $page_id, (string) veu_sitemap_exclude_page_ids() );
	}

	/**
	 * Updating noindex is reflected in the output.
	 * noindex の更新が出力に反映される。
	 */
	public function test_veu_save_post_setting_noindex_output() {
		update_option( 'blog_public', '1' );
		$post_id = $this->create_post();

		$test_cases = array(
			array( true, true ),
			array( false, false ),
		);
		foreach ( $test_cases as $case ) {
			$this->update_settings( $post_id, array( '_vk_print_noindex' => $case[0] ) );
			$this->go_to( get_permalink( $post_id ) );
			$this->assertSame( $case[1], veu_is_noindex_print_head() );
		}
	}

	/**
	 * Sending one part of veu_head_title keeps the other.
	 * veu_head_title は片方だけ渡しても他方が残る。
	 */
	public function test_veu_save_post_setting_head_title() {
		$post_id = $this->create_post();

		$test_cases = array(
			array( array( 'title' => 'First' ), 'First', '' ),
			array( array( 'add_site_title' => true ), 'First', 'checked' ),
			array( array( 'title' => 'Second' ), 'Second', 'checked' ),
			array( array( 'add_site_title' => false ), 'Second', '' ),
		);
		foreach ( $test_cases as $case ) {
			$this->assertNotWPError( $this->update_settings( $post_id, array( 'veu_head_title' => $case[0] ) ) );
			$this->assertSame(
				array(
					'title'          => $case[1],
					'add_site_title' => $case[2],
				),
				get_post_meta( $post_id, 'veu_head_title', true )
			);
		}
	}

	/**
	 * Backslashes are kept and values are sanitized, also without custom-fields support.
	 * 「\」を含む値が壊れず、無害化される。custom-fields 非対応の投稿タイプでも同じ。
	 */
	public function test_veu_save_post_setting_backslash_and_sanitize() {
		register_post_type(
			'veu_nocf',
			array(
				'public'   => true,
				'supports' => array( 'title' ),
			)
		);
		$post_ids = array(
			$this->create_post(),
			$this->create_post( array( 'post_type' => 'veu_nocf' ) ),
		);
		foreach ( $post_ids as $post_id ) {
			$result = $this->update_settings(
				$post_id,
				array(
					'vkExUnit_sns_title' => 'C:\\temp \\\\ a<script>alert(1)</script>',
					'veu_head_title'     => array( 'title' => 'D:\\dir<b>x</b>' ),
				)
			);
			$this->assertNotWPError( $result );
			$this->assertSame( 'C:\\temp \\\\ a', get_post_meta( $post_id, 'vkExUnit_sns_title', true ) );
			$this->assertSame( 'D:\\dirx', get_post_meta( $post_id, 'veu_head_title', true )['title'] );
		}
		unregister_post_type( 'veu_nocf' );
	}

	/**
	 * Without the capability or the post, both abilities fail with the same error.
	 * 編集権限が無い・記事が無い場合は、同じエラーで取得も更新もできない。
	 */
	public function test_veu_can_get_post_settings() {
		$post_id = $this->create_post( array( 'post_status' => 'private' ) );
		$users   = array(
			0,
			self::factory()->user->create( array( 'role' => 'subscriber' ) ),
			self::factory()->user->create( array( 'role' => 'author' ) ),
		);
		foreach ( $users as $user_id ) {
			wp_set_current_user( $user_id );
			foreach ( array( $post_id, 999999 ) as $target ) {
				$get    = $this->get_settings( $target );
				$update = $this->update_settings( $target, array( '_vk_print_noindex' => true ) );
				$this->assertSame( 'ability_invalid_permissions', $get->get_error_code() );
				$this->assertSame( 'ability_invalid_permissions', $update->get_error_code() );
			}
		}
		$this->assertSame( '', get_post_meta( $post_id, '_vk_print_noindex', true ) );
	}

	/**
	 * Combinations of draft / live of the operations AI is allowed to do.
	 * 「AI に任せる操作」の draft / live の組み合わせ。
	 */
	public function test_veu_can_update_post_settings() {
		$statuses = array(
			'draft'   => 'draft',
			'pending' => 'draft',
			'publish' => 'live',
			'private' => 'live',
			'future'  => 'live',
		);
		$allows   = array( array(), array( 'draft' ), array( 'live' ), array( 'draft', 'live' ) );

		foreach ( $statuses as $status => $item ) {
			$post_id = $this->create_post(
				array(
					'post_status' => $status,
					'post_date'   => 'future' === $status ? gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) : gmdate( 'Y-m-d H:i:s' ),
				)
			);
			foreach ( $allows as $allowed ) {
				\VektorInc\AiConnectorCore\Permissions::$allowed = $allowed;
				delete_post_meta( $post_id, '_vk_print_noindex' );
				$input   = array(
					'post_id'  => $post_id,
					'settings' => array( '_vk_print_noindex' => true ),
				);
				$check   = wp_get_ability( self::UPDATE )->check_permissions( $input );
				$message = $status . ' / ' . implode( ',', $allowed );

				if ( in_array( $item, $allowed, true ) ) {
					$this->assertTrue( $check, $message );
					$this->assertNotWPError( $this->update_settings( $post_id, $input['settings'] ), $message );
					$this->assertSame( 'true', get_post_meta( $post_id, '_vk_print_noindex', true ), $message );
				} else {
					// Core の判定のエラーはそのまま返す。
					// The error of the Core check is returned as is.
					$this->assertSame( 'stub_denied_' . $item, $check->get_error_code(), $message );
					// execute() は本体が汎用のエラーに差し替え、_doing_it_wrong を出す。
					// execute() replaces it with a generic error and calls _doing_it_wrong in Core.
					$this->setExpectedIncorrectUsage( 'WP_Ability::execute' );
					$this->assertWPError( $this->update_settings( $post_id, $input['settings'] ), $message );
					$this->assertSame( '', get_post_meta( $post_id, '_vk_print_noindex', true ), $message );
				}
				// 取得は編集権限だけで判定する。
				// Reading only needs the edit capability.
				$this->assertNotWPError( $this->get_settings( $post_id ), $message );
			}
		}
	}

	/**
	 * Without the permission class or method, only the capability is used.
	 * 判定クラス・メソッドが無い場合は WordPress の権限だけで判定する。
	 */
	public function test_veu_check_post_settings_ai_permission() {
		$post = get_post( $this->create_post() );
		\VektorInc\AiConnectorCore\Permissions::$allowed = array();
		$this->assertTrue( veu_check_post_settings_ai_permission( $post, get_current_user_id(), 'VeuNoSuchClass' ) );
		$this->assertTrue( veu_check_post_settings_ai_permission( $post, get_current_user_id(), 'stdClass' ) );
		$this->assertWPError( veu_check_post_settings_ai_permission( $post, get_current_user_id() ) );
	}

	/**
	 * Settings of inactive features are not returned and cannot be updated.
	 * オフの機能の項目は取得されず、更新はエラー。
	 */
	public function test_veu_get_post_setting_unavailable_reason() {
		$page_id = $this->create_post( array( 'post_type' => 'page' ) );

		$test_cases = array(
			'noindex'      => array( '_vk_print_noindex', true ),
			'wpTitle'      => array( 'veu_head_title', array( 'title' => 'x' ) ),
			'sitemap_page' => array( 'sitemap_hide', true ),
			'sns'          => array( 'vkExUnit_sns_title', 'x' ),
		);
		foreach ( $test_cases as $feature => $case ) {
			$this->set_features( array( $feature ) );
			$this->assertArrayNotHasKey( $case[0], $this->get_settings( $page_id )['settings'], $feature );
			$result = $this->update_settings( $page_id, array( $case[0] => $case[1] ) );
			$this->assertSame( 'veu_invalid_post_settings', $result->get_error_code(), $feature );
			$this->assertSame( array( $case[0] ), array_keys( $result->get_error_data()['errors'] ), $feature );
			$this->assertSame( '', get_post_meta( $page_id, $case[0], true ), $feature );
		}
	}

	/**
	 * Custom CSS can be read, but updating it fails and the value is kept.
	 * カスタム CSS は取得できるが、更新はエラーで値は変わらない。
	 */
	public function test_veu_execute_update_post_settings_custom_css() {
		$post_id = $this->create_post();
		update_post_meta( $post_id, '_veu_custom_css', '.a{}' );

		foreach ( array( '.b{}', '', true, null ) as $value ) {
			$result = $this->update_settings( $post_id, array( '_veu_custom_css' => $value ) );
			$this->assertSame( 'veu_invalid_post_settings', $result->get_error_code() );
			$this->assertStringContainsString( 'Custom CSS cannot be changed by AI.', $result->get_error_message() );
		}
		$this->assertSame( '.a{}', $this->get_settings( $post_id )['settings']['_veu_custom_css'] );
	}

	/**
	 * If any value is invalid, nothing is saved and the reason for each is returned.
	 * 不正な値が混ざったら全体を保存せず、項目ごとの理由を返す。
	 */
	public function test_veu_get_post_setting_invalid_reason() {
		$post_id = $this->create_post();

		$test_cases = array(
			array( '_vk_print_noindex', 'true' ),
			array( '_vk_print_noindex', 1 ),
			array( 'vkExUnit_sns_title', array( 'a' ) ),
			array( 'veu_display_promotion_alert', 'show' ),
			array( 'vkexunit_cta_each_option', '999999' ),
			array( 'vkexunit_cta_each_option', 0 ),
			array( 'veu_head_title', 'title' ),
			array( 'veu_head_title', array() ),
			array( 'veu_head_title', array( 'add_site_title' => 'checked' ) ),
			array( 'veu_head_title', array( 'other' => 'a' ) ),
			array( 'sitemap_hide', true ),
			array( 'unknown_key', 'a' ),
		);
		foreach ( $test_cases as $case ) {
			$settings = array( 'sns_share_botton_hide' => true );
			// 正しい項目と混ぜて渡す。
			// Send it together with a valid setting.
			$settings[ $case[0] ] = $case[1];
			$result               = $this->update_settings( $post_id, $settings );
			$message              = $case[0] . ' ' . wp_json_encode( $case[1] );
			$this->assertSame( 'veu_invalid_post_settings', $result->get_error_code(), $message );
			$this->assertSame( array( $case[0] ), array_keys( $result->get_error_data()['errors'] ), $message );
			$this->assertStringContainsString( $case[0] . ':', $result->get_error_message(), $message );
			$this->assertSame( '', get_post_meta( $post_id, 'sns_share_botton_hide', true ), $message );
		}

		// 複数の不正はすべて返す。
		// All invalid settings are returned.
		$result = $this->update_settings(
			$post_id,
			array(
				'_veu_custom_css' => 'a',
				'unknown_key'     => 1,
			)
		);
		$this->assertSame( array( '_veu_custom_css', 'unknown_key' ), array_keys( $result->get_error_data()['errors'] ) );
	}

	/**
	 * Trash, empty settings, non public post types and invalid input are errors.
	 * ごみ箱・空の指定・公開でない投稿タイプ・不正な入力はエラー。
	 */
	public function test_veu_get_post_for_settings() {
		$post_id = $this->create_post();

		$this->assertSame( 'veu_no_settings', $this->update_settings( $post_id, array() )->get_error_code() );
		$this->assertSame( 'ability_invalid_input', $this->update_settings( $post_id, 'noindex' )->get_error_code() );
		$this->assertSame( 'ability_invalid_input', $this->get_settings( 0 )->get_error_code() );

		$nav_id = $this->create_post( array( 'post_type' => 'wp_block' ) );
		$this->assertSame( 'veu_unsupported_post', $this->get_settings( $nav_id )->get_error_code() );

		wp_trash_post( $post_id );
		$result = $this->update_settings( $post_id, array( '_vk_print_noindex' => true ) );
		$this->assertSame( 'veu_post_in_trash', $result->get_error_code() );
		$this->assertSame( '', get_post_meta( $post_id, '_vk_print_noindex', true ) );
	}

	/**
	 * Run a callback once, when the hook is called for the first time.
	 * フックが最初に呼ばれたときに一度だけ処理を実行する。
	 *
	 * @param string   $hook     フック名.
	 * @param callable $callback 実行する処理.
	 */
	private function run_once_on( $hook, $callback ) {
		$done = false;
		add_filter(
			$hook,
			function ( $value = null ) use ( &$done, $callback ) {
				if ( ! $done ) {
					$done = true;
					$callback();
				}
				return $value;
			}
		);
	}

	/**
	 * The permission is checked again on execution, after the permission callback.
	 * 権限コールバックの後に状態や権限が変わった場合、実行側で中断する。
	 */
	public function test_veu_get_permitted_post_for_settings() {
		$test_cases = array(
			'取得: 実行前に編集権限が無くなった'              => array( self::GET, 'role', 'veu_post_settings_forbidden' ),
			'取得: 実行前に記事が削除された'                => array( self::GET, 'delete', 'veu_post_settings_forbidden' ),
			'更新: 実行前に編集権限が無くなった'              => array( self::UPDATE, 'role', 'veu_post_settings_forbidden' ),
			'更新: 実行前に Connector の許可が無くなった'    => array( self::UPDATE, 'deny', 'stub_denied_draft' ),
			'更新: 実行前に Connector が true 以外を返す' => array( self::UPDATE, 'false', 'veu_post_settings_forbidden' ),
			'更新: 実行前にごみ箱へ移された'                => array( self::UPDATE, 'trash', 'veu_post_in_trash' ),
			'更新: 実行前に公開された'                   => array( self::UPDATE, 'publish', 'stub_denied_live' ),
		);

		// 別のインスタンス・別のプロセス（キャッシュに古い値が残る）による変更。
		// Changes by another instance, or by another process which leaves the old values in the cache.
		$test_cases += array(
			'取得: 別のインスタンスでロールが変わった'   => array( self::GET, 'role_instance', 'veu_post_settings_forbidden' ),
			'取得: 別のプロセスでロールが変わった'     => array( self::GET, 'role_db', 'veu_post_settings_forbidden' ),
			'更新: 別のインスタンスでロールが変わった'   => array( self::UPDATE, 'role_instance', 'veu_post_settings_forbidden' ),
			'更新: 別のプロセスでロールが変わった'     => array( self::UPDATE, 'role_db', 'veu_post_settings_forbidden' ),
			'更新: 別のプロセスで保存された許可が変わった' => array( self::UPDATE, 'meta_db', 'stub_denied_draft' ),
		);

		// wp_before_execute_ability は権限判定と実行の間に呼ばれる。
		// wp_before_execute_ability is called between the permission check and the execution.
		$change  = null;
		$post_id = 0;
		add_action(
			'wp_before_execute_ability',
			function () use ( &$change, &$post_id ) {
				$this->change_state( $change, $post_id );
			}
		);
		foreach ( $test_cases as $name => $case ) {
			list( $ability, $change, $expected ) = $case;
			$this->reset_state();
			$post_id = $this->create_post( array( 'post_status' => 'draft' ) );
			if ( 'publish' === $change ) {
				update_user_meta( get_current_user_id(), 'vk_ai_connector_core_ai_permissions_' . get_current_blog_id(), array( 'allowed' => array( 'draft' ) ) );
			}

			$result = self::GET === $ability ? $this->get_settings( $post_id ) : $this->update_settings( $post_id, array( '_vk_print_noindex' => true ) );
			$this->assertSame( $expected, is_wp_error( $result ) ? $result->get_error_code() : 'saved', $name );
			$this->assertSame( '', get_post_meta( $post_id, '_vk_print_noindex', true ), $name );
		}
	}

	/**
	 * The permission is checked again between the validation and the first write, without the cache.
	 * 検証の後、最初の書き込みの前にも、キャッシュを使わず確かめ直す。
	 */
	public function test_veu_check_post_settings_permission() {
		$test_cases = array(
			'編集権限が無くなった'             => array( 'role', 'veu_post_settings_forbidden' ),
			'Connector の許可が無くなった'    => array( 'deny', 'stub_denied_draft' ),
			'Connector が true 以外を返す' => array( 'false', 'veu_post_settings_forbidden' ),
			'別の処理がキャッシュを残してごみ箱へ'     => array( 'trash_db', 'veu_post_in_trash' ),
			'別のインスタンスでロールが変わった'      => array( 'role_instance', 'veu_post_settings_forbidden' ),
			'別のプロセスで保存された許可が変わった'    => array( 'meta_db', 'stub_denied_draft' ),
		);

		// 機能の有効化設定は検証中に読まれる。
		// The activation settings are read during the validation.
		$change  = null;
		$post_id = 0;
		foreach ( $test_cases as $name => $case ) {
			list( $change, $expected ) = $case;
			$this->reset_state();
			$post_id = $this->create_post( array( 'post_status' => 'draft' ) );
			$this->run_once_on(
				'option_vkExUnit_common_options',
				function () use ( $change, $post_id ) {
					$this->change_state( $change, $post_id );
				}
			);

			$result = $this->update_settings( $post_id, array( '_vk_print_noindex' => true ) );
			$this->assertSame( $expected, is_wp_error( $result ) ? $result->get_error_code() : 'saved', $name );
			$this->assertSame( '', get_post_meta( $post_id, '_vk_print_noindex', true ), $name );
		}
	}

	/**
	 * Changes made by the time the lock is taken are used for the check and the validation.
	 * ロックを取る時点までの利用者の権限・投稿の状態の変更が、確認と検証に反映される。
	 */
	public function test_veu_execute_update_post_settings_changed_when_lock_taken() {
		$test_cases = array(
			'編集権限が取り消された'       => array( 'role_db', 'veu_post_settings_forbidden', '' ),
			'Connector の許可が外れた' => array( 'meta_db', 'stub_denied_draft', '' ),
			'下書きから公開された'        => array( 'publish_db', 'stub_denied_live', '' ),
			'投稿タイプが変わった'        => array( 'type_db', 'veu_invalid_post_settings', 'sitemap_hide' ),
		);

		// GET_LOCK のクエリが流れる時点で、キャッシュを古いまま残して DB だけを変える。
		// Change only the database when the GET_LOCK query runs, leaving the caches old.
		$change  = null;
		$post_id = 0;
		add_filter(
			'query',
			function ( $query ) use ( &$change, &$post_id ) {
				if ( $change && false !== strpos( $query, 'GET_LOCK' ) ) {
					$type   = $change;
					$change = null;
					$this->change_database( $type, $post_id );
				}
				return $query;
			}
		);
		$other = new wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
		foreach ( $test_cases as $name => $case ) {
			$this->reset_state();
			$post_id = $this->create_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'draft',
				)
			);
			if ( 'publish_db' === $case[0] ) {
				update_user_meta( get_current_user_id(), 'vk_ai_connector_core_ai_permissions_' . get_current_blog_id(), array( 'allowed' => array( 'draft' ) ) );
			}
			// 変更前の状態をキャッシュに読み込んでおく。
			// Load the state before the change into the caches.
			$this->assertNotWPError( $this->get_settings( $post_id ), $name );

			$settings = array(
				'veu_head_title'    => array( 'title' => 'x' ),
				'sitemap_hide'      => true,
				'_vk_print_noindex' => true,
			);
			$change   = $case[0];
			$result   = $this->update_settings( $post_id, $settings );

			$this->assertNull( $change, $name );
			$this->assertSame( $case[1], is_wp_error( $result ) ? $result->get_error_code() : 'saved', $name );
			if ( $case[2] ) {
				$this->assertArrayHasKey( $case[2], $result->get_error_data()['errors'], $name );
			}
			wp_cache_delete( $post_id, 'post_meta' );
			foreach ( array_keys( $settings ) as $key ) {
				$this->assertSame( '', get_post_meta( $post_id, $key, true ), $name . ' ' . $key );
			}
			$this->assertSame( '1', $other->get_var( $other->prepare( 'SELECT IS_FREE_LOCK( %s )', veu_get_head_title_lock_name( $post_id ) ) ), $name );
		}
		$other->close();
	}

	/**
	 * Change the database only, leaving the caches old.
	 * キャッシュを古いまま残して、DB だけを変える。
	 *
	 * @param string $change  変更の種類.
	 * @param int    $post_id 投稿ID.
	 */
	private function change_database( $change, $post_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB -- Change the values without clearing the caches, like another process.
		switch ( $change ) {
			case 'publish_db':
				$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $post_id ) );
				break;
			case 'type_db':
				$wpdb->update( $wpdb->posts, array( 'post_type' => 'post' ), array( 'ID' => $post_id ) );
				break;
			default:
				$this->change_state( $change, $post_id );
		}
		// phpcs:enable WordPress.DB
	}

	/**
	 * Create a post of each kind used in the table.
	 * 受理表の投稿の種類ごとに投稿を作る。
	 *
	 * @param string $kind post / page / custom / front_page / posts_page.
	 * @return int
	 */
	private function create_post_of_kind( $kind ) {
		$types   = array(
			'post'   => 'post',
			'custom' => 'veu_custom',
		);
		$post_id = $this->create_post( array( 'post_type' => isset( $types[ $kind ] ) ? $types[ $kind ] : 'page' ) );
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
		update_option( 'page_for_posts', 0 );
		if ( 'posts_page' === $kind || 'front_page' === $kind ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'posts_page' === $kind ? 'page_for_posts' : 'page_on_front', $post_id );
		}
		return $post_id;
	}

	/**
	 * Table of settings and kinds of posts.
	 * 項目と投稿の種類の受理表。
	 */
	public function test_veu_get_post_setting_unavailable_reason_by_post_kind() {
		$cta_id = (string) $this->create_post( array( 'post_type' => 'cta' ) );
		register_post_type(
			'veu_custom',
			array(
				'public'   => true,
				'supports' => array( 'title', 'editor', 'thumbnail' ),
			)
		);
		// 項目 => 値, 投稿, 固定ページ, 公開カスタム投稿タイプ, 静的フロントページ, 投稿ページ.
		$table = array(
			'sns_share_botton_hide'       => array( true, true, true, true, true, false ),
			'vkExUnit_sns_title'          => array( 'x', true, true, true, false, false ),
			'_vk_print_noindex'           => array( true, true, true, true, true, false ),
			'sitemap_hide'                => array( true, false, true, false, true, true ),
			'vkExUnit_sitemap'            => array( true, false, true, false, true, false ),
			'vkExUnit_EyeCatch_disable'   => array( true, true, true, false, true, false ),
			'_veu_custom_css'             => array( 'a{}', true, true, true, true, true ),
			'veu_display_promotion_alert' => array( 'hide', true, true, true, true, false ),
			'_exclude_from_list_pages'    => array( true, false, true, false, true, true ),
			'vkexunit_cta_each_option'    => array( $cta_id, true, true, true, true, false ),
			'vkExUnit_childPageIndex'     => array( true, false, true, false, true, false ),
			'vkExUnit_pageList_ancestor'  => array( true, false, true, false, true, false ),
			'vkExUnit_contact_enable'     => array( true, false, true, false, true, false ),
			'veu_head_title'              => array( array( 'title' => 'x' ), true, true, true, true, false ),
		);
		$this->assertSame( array(), array_diff( array_keys( veu_get_post_setting_fields() ), array_keys( $table ) ) );

		foreach ( array( 'post', 'page', 'custom', 'front_page', 'posts_page' ) as $index => $kind ) {
			$post_id = $this->create_post_of_kind( $kind );
			update_post_meta( $post_id, '_veu_custom_css', '.b{}' );
			$returned = (array) $this->get_settings( $post_id )['settings'];
			$this->assertSame( '.b{}', $returned['_veu_custom_css'], $kind );
			delete_post_meta( $post_id, '_veu_custom_css' );
			foreach ( $table as $key => $row ) {
				$available = $row[ $index + 1 ];
				$message   = $kind . ' ' . $key;
				$this->assertSame( $available, array_key_exists( $key, $returned ), $message );

				// カスタム CSS はどの投稿でも更新できない。
				// Custom CSS cannot be updated for any post.
				$result = $this->update_settings( $post_id, array( $key => $row[0] ) );
				$this->assertSame( $available && '_veu_custom_css' !== $key, ! is_wp_error( $result ), $message );
				if ( is_wp_error( $result ) ) {
					$this->assertSame( array( $key ), array_keys( $result->get_error_data()['errors'] ), $message );
					$this->assertSame( '', get_post_meta( $post_id, $key, true ), $message );
				}
			}
		}

		// 自動アイキャッチの対象に加えた投稿タイプでは使える。
		// It can be used for a post type added to the targets of the automatic featured image.
		add_filter(
			'veu_auto_eye_catch_post_types',
			function ( $post_types ) {
				$post_types[] = 'veu_custom';
				return $post_types;
			}
		);
		$this->assertNotWPError( $this->update_settings( $this->create_post_of_kind( 'custom' ), array( 'vkExUnit_EyeCatch_disable' => true ) ) );
		unregister_post_type( 'veu_custom' );

		// 表示設定が「最新の投稿」の場合、page_for_posts に残った固定ページは通常の固定ページ。
		// When the front page shows the latest posts, the page left in page_for_posts is a normal page.
		$page_id = $this->create_post_of_kind( 'page' );
		update_option( 'page_for_posts', $page_id );
		$this->assertNotWPError( $this->update_settings( $page_id, array( '_vk_print_noindex' => true ) ) );
	}

	/**
	 * Table of values of the title settings.
	 * タイトルの2項目の値の受理表。
	 */
	public function test_veu_get_post_setting_invalid_reason_zero_title() {
		// 値の種類 => 値, 保存される値（null は保存できない）.
		$table = array(
			'空文字'         => array( '', '' ),
			'文字列'         => array( 'x', 'x' ),
			'0'           => array( '0', null ),
			'前後が空白の 0'    => array( ' 0 ', null ),
			'改行とタブで囲んだ 0' => array( "\n0\t", null ),
			'タグで囲んだ 0'    => array( '<b>0</b>', null ),
			'00'          => array( '00', '00' ),
			'0.0'         => array( '0.0', '0.0' ),
			'全角の 0'       => array( '０', '０' ),
			'タグだけ（空になる）'  => array( '<br>', '' ),
			'整数の 0'       => array( 0, null ),
			'null'        => array( null, null ),
		);
		foreach ( array( 'post', 'page', 'posts_page', 'front_page' ) as $kind ) {
			foreach ( array( 'vkExUnit_sns_title', 'veu_head_title' ) as $key ) {
				foreach ( $table as $name => $row ) {
					$post_id = $this->create_post_of_kind( $kind );
					$value   = 'veu_head_title' === $key ? array( 'title' => $row[0] ) : $row[0];
					$result  = $this->update_settings( $post_id, array( $key => $value ) );
					// SNS のタイトルは静的フロントページでも使えない。
					// The title for social media cannot be used on the static front page either.
					$unused  = 'posts_page' === $kind || ( 'front_page' === $kind && 'vkExUnit_sns_title' === $key );
					$saved   = ! $unused && null !== $row[1];
					$message = $kind . ' ' . $key . ' ' . $name;
					$this->assertSame( $saved, ! is_wp_error( $result ), $message );

					$stored = get_post_meta( $post_id, $key, true );
					if ( $saved ) {
						$this->assertSame( $row[1], 'veu_head_title' === $key ? $stored['title'] : $stored, $message );
					} else {
						$this->assertSame( '', $stored, $message );
					}
				}
			}
		}
	}

	/**
	 * The table matches the output: what is refused is not reflected on the front end.
	 * 受理表と出力側の一致。保存できないとした値・投稿は公開側に反映されない。
	 */
	public function test_veu_get_post_setting_table_matches_output() {
		update_option( 'blog_public', '1' );
		$test_cases = array(
			'固定ページ'         => array( 'page', 'Custom', true ),
			'静的フロントページ'     => array( 'front_page', 'Custom', true ),
			'投稿ページ'         => array( 'posts_page', 'Custom', false ),
			'固定ページでタイトルが 0' => array( 'page', '0', false ),
		);
		foreach ( $test_cases as $name => $case ) {
			list( $kind, $title, $used ) = $case;

			$post_id = $this->create_post_of_kind( $kind );
			update_post_meta( $post_id, 'veu_head_title', array( 'title' => $title ) );
			update_post_meta( $post_id, 'vkExUnit_sns_title', $title );
			update_post_meta( $post_id, '_vk_print_noindex', 'true' );
			$this->go_to( get_permalink( $post_id ) );

			$this->assertSame( $used, vkExUnit_get_wp_head_title() === $title, $name );
			// フロントページの SNS タイトルは投稿の設定を使わない。
			// The SNS title of the front page does not use the setting of the post.
			$this->assertSame( $used && 'front_page' !== $kind, veu_get_the_sns_title() === $title, $name );
			$this->assertSame( 'posts_page' !== $kind, veu_is_noindex_print_head(), $name );
		}
	}

	/**
	 * Whether a CTA can be read is checked with the user read again.
	 * CTA を読めるかは、取り直した利用者で判定する。
	 */
	public function test_veu_get_post_setting_cta_choices_uses_latest_user() {
		$cta_id = $this->create_post( array( 'post_type' => 'cta' ) );
		add_filter(
			'map_meta_cap',
			function ( $caps, $cap, $user_id, $args ) use ( $cta_id ) {
				return 'read_post' === $cap && isset( $args[0] ) && (int) $args[0] === $cta_id ? array( 'edit_others_posts' ) : $caps;
			},
			10,
			4
		);
		foreach ( array( 'get', 'update' ) as $ability ) {
			$user_id = self::factory()->user->create( array( 'role' => 'editor' ) );
			wp_set_current_user( $user_id );
			$post_id = $this->create_post( array( 'post_author' => $user_id ) );
			$this->assertContains( (string) $cta_id, wp_list_pluck( $this->get_settings( $post_id )['cta_choices'], 'value' ), $ability );

			// 現在のユーザーの権限を古いまま残して、投稿者に変える。
			// Change the role to author, leaving the capabilities of the current user old.
			global $wpdb;
			$this->change_user_meta_in_db( $wpdb->get_blog_prefix() . 'capabilities', array( 'author' => true ) );
			if ( 'get' === $ability ) {
				$this->assertNotContains( (string) $cta_id, wp_list_pluck( $this->get_settings( $post_id )['cta_choices'], 'value' ) );
			} else {
				$result = $this->update_settings( $post_id, array( 'vkexunit_cta_each_option' => (string) $cta_id ) );
				$this->assertSame( 'veu_invalid_post_settings', $result->get_error_code() );
				$this->assertSame( '', get_post_meta( $post_id, 'vkexunit_cta_each_option', true ) );
			}
		}
	}

	/**
	 * The number of queries to read posts does not grow with the number of CTAs.
	 * CTA の件数が増えても、投稿を読むクエリは増えない。
	 */
	public function test_veu_get_post_setting_cta_choices_queries() {
		global $wpdb;
		$post_id = $this->create_post();
		$count   = 0;
		add_filter(
			'query',
			function ( $query ) use ( &$count, $wpdb ) {
				$count += preg_match( '/FROM\s+`?' . $wpdb->posts . '\b/', $query ) ? 1 : 0;
				return $query;
			}
		);
		$counts = array();
		foreach ( array( 1, 5 ) as $number ) {
			self::factory()->post->create_many( $number, array( 'post_type' => 'cta' ) );
			wp_cache_flush();
			$count = 0;
			$this->get_settings( $post_id );
			$counts[] = $count;
		}
		$this->assertGreaterThan( 0, $counts[0] );
		$this->assertSame( $counts[0], $counts[1] );
	}

	/**
	 * Nothing is saved if the post type changes between the validation and the saving.
	 * 検証から保存までの間に投稿タイプが変わった場合は何も保存しない。
	 */
	public function test_veu_validate_and_save_post_settings() {
		$post_id = $this->create_post( array( 'post_type' => 'page' ) );
		// 機能の有効化設定は検証中に読まれる。
		// The activation settings are read during the validation.
		$this->run_once_on(
			'option_vkExUnit_common_options',
			function () use ( $post_id ) {
				set_post_type( $post_id, 'post' );
			}
		);
		$result = $this->update_settings( $post_id, array( 'sitemap_hide' => true ) );
		$this->assertSame( 'post', get_post_type( $post_id ) );
		$this->assertSame( 'veu_post_type_changed', is_wp_error( $result ) ? $result->get_error_code() : 'saved' );
		$this->assertSame( '', get_post_meta( $post_id, 'sitemap_hide', true ) );
	}

	/**
	 * Log in as a new administrator and restore the stub.
	 * 新しい管理者でログインし、スタブを戻す。
	 */
	private function reset_state() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		\VektorInc\AiConnectorCore\Permissions::$allowed = array( 'draft', 'live' );
		\VektorInc\AiConnectorCore\Permissions::$result  = null;
		// 保存された許可（すべて）を用意する。
		// Prepare the saved permission which allows all.
		update_user_meta( get_current_user_id(), 'vk_ai_connector_core_ai_permissions_' . get_current_blog_id(), array( 'allowed' => array( 'draft', 'live' ) ) );
	}

	/**
	 * Change the user meta in the database only, leaving the old value in the cache.
	 * キャッシュに古い値を残したまま、DB の利用者メタだけを変える。
	 *
	 * @param string $meta_key メタキー.
	 * @param mixed  $value    値.
	 */
	private function change_user_meta_in_db( $meta_key, $value ) {
		global $wpdb;
		$user_id = get_current_user_id();
		get_user_meta( $user_id, $meta_key, true );
		// phpcs:disable WordPress.DB -- Change the value without clearing the cache, like another process.
		$wpdb->update(
			$wpdb->usermeta,
			array( 'meta_value' => maybe_serialize( $value ) ),
			array(
				'user_id'  => $user_id,
				'meta_key' => $meta_key,
			)
		);
		// phpcs:enable WordPress.DB
	}

	/**
	 * Change the state of the user, the post or the stub.
	 * ユーザー・投稿・スタブの状態を変える。
	 *
	 * @param string $change  変更の種類.
	 * @param int    $post_id 投稿ID.
	 */
	private function change_state( $change, $post_id ) {
		global $wpdb;
		switch ( $change ) {
			case 'role':
				wp_get_current_user()->set_role( 'subscriber' );
				break;
			case 'role_instance':
				$user = new WP_User( get_current_user_id() );
				$user->set_role( 'subscriber' );
				break;
			case 'role_db':
				$this->change_user_meta_in_db( $wpdb->get_blog_prefix() . 'capabilities', array( 'subscriber' => true ) );
				break;
			case 'meta_db':
				$this->change_user_meta_in_db( 'vk_ai_connector_core_ai_permissions_' . get_current_blog_id(), array( 'allowed' => array() ) );
				break;
			case 'delete':
				wp_delete_post( $post_id, true );
				break;
			case 'deny':
				update_user_meta( get_current_user_id(), 'vk_ai_connector_core_ai_permissions_' . get_current_blog_id(), array( 'allowed' => array() ) );
				break;
			case 'false':
				\VektorInc\AiConnectorCore\Permissions::$result = false;
				break;
			case 'trash':
				wp_trash_post( $post_id );
				break;
			case 'trash_db':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Change the post without clearing the cache, like another process.
				$wpdb->update( $wpdb->posts, array( 'post_status' => 'trash' ), array( 'ID' => $post_id ) );
				break;
			case 'publish':
				wp_publish_post( $post_id );
				break;
		}
	}

	/**
	 * CTA choices are only the CTAs which can be displayed and read.
	 * CTA の候補は表示できて読めるものだけ。候補外の ID は保存できない。
	 */
	public function test_veu_get_post_setting_cta_choices() {
		$cases = array(
			'公開'                => array( array( 'post_status' => 'publish' ), true ),
			'公開・パスワードあり'        => array(
				array(
					'post_status'   => 'publish',
					'post_password' => 'secret',
				),
				false,
			),
			'下書き'               => array( array( 'post_status' => 'draft' ), false ),
			'非公開'               => array( array( 'post_status' => 'private' ), false ),
			'予約'                => array(
				array(
					'post_status' => 'future',
					'post_date'   => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
				),
				false,
			),
			'公開だが read_post 不可' => array( array( 'post_status' => 'publish' ), false ),
		);
		$ids   = array();
		foreach ( $cases as $name => $case ) {
			$ids[ $name ] = (string) $this->create_post( array_merge( array( 'post_type' => 'cta' ), $case[0] ) );
		}
		$unreadable = (int) $ids['公開だが read_post 不可'];
		add_filter(
			'map_meta_cap',
			function ( $caps, $cap, $user_id, $args ) use ( $unreadable ) {
				return 'read_post' === $cap && isset( $args[0] ) && (int) $args[0] === $unreadable ? array( 'do_not_allow' ) : $caps;
			},
			10,
			4
		);

		$post_id = $this->create_post();
		$values  = wp_list_pluck( $this->get_settings( $post_id )['cta_choices'], 'value' );
		foreach ( $cases as $name => $case ) {
			$this->assertSame( $case[1], in_array( $ids[ $name ], $values, true ), $name );

			delete_post_meta( $post_id, '_vk_print_noindex' );
			$result = $this->update_settings(
				$post_id,
				array(
					'_vk_print_noindex'        => true,
					'vkexunit_cta_each_option' => $ids[ $name ],
				)
			);
			$this->assertSame( ! $case[1], is_wp_error( $result ), $name );
			$this->assertSame( $case[1] ? 'true' : '', get_post_meta( $post_id, '_vk_print_noindex', true ), $name );
		}
	}

	/**
	 * The result of writing is reflected in the response.
	 * 書き込みの失敗はエラーになり、同じ値の指定は成功になる。
	 */
	public function test_veu_save_post_setting() {
		$post_id  = $this->create_post();
		$settings = array(
			'_vk_print_noindex'     => true,
			'sns_share_botton_hide' => true,
			'veu_head_title'        => array( 'title' => 'x' ),
		);

		// 同じ値をもう一度渡しても成功。
		// Sending the same values again succeeds.
		foreach ( array( 1, 2 ) as $time ) {
			$result = $this->update_settings( $post_id, $settings );
			$this->assertNotWPError( $result, (string) $time );
			$this->assertSame( array_keys( $settings ), $result['updated'], (string) $time );
		}

		// 書き込みが失敗する項目がある場合。
		// When writing some of them fails.
		add_filter(
			'update_post_metadata',
			function ( $check, $object_id, $meta_key ) {
				return in_array( $meta_key, array( 'sns_share_botton_hide', 'veu_head_title' ), true ) ? false : $check;
			},
			10,
			3
		);
		$result = $this->update_settings(
			$post_id,
			array(
				'_vk_print_noindex'     => false,
				'sns_share_botton_hide' => false,
				'veu_head_title'        => array( 'title' => 'y' ),
			)
		);
		$this->assertSame( 'veu_post_settings_save_failed', $result->get_error_code() );
		$this->assertSame( array( '_vk_print_noindex' ), $result->get_error_data()['updated'] );
		$this->assertSame( array( 'sns_share_botton_hide', 'veu_head_title' ), $result->get_error_data()['failed'] );
		$this->assertStringContainsString( 'sns_share_botton_hide', $result->get_error_message() );
	}

	/**
	 * Objects such as stdClass are accepted in the input.
	 * 入力が stdClass でも取得・更新できる。型違いの値は拒否する。
	 */
	public function test_veu_normalize_post_settings_input() {
		$post_id = $this->create_post();
		$input   = array( 'post_id' => $post_id );

		$result = wp_get_ability( self::GET )->execute( (object) $input );
		$this->assertNotWPError( $result );
		$this->assertSame( $post_id, $result['post_id'] );

		$head_title = (object) array( 'title' => 'x' );
		$test_cases = array(
			'全体が stdClass'                  => (object) array(
				'post_id'  => $post_id,
				'settings' => (object) array( 'veu_head_title' => $head_title ),
			),
			'内側の veu_head_title が stdClass' => array(
				'post_id'  => $post_id,
				'settings' => array( 'veu_head_title' => $head_title ),
			),
		);
		foreach ( $test_cases as $name => $case ) {
			delete_post_meta( $post_id, 'veu_head_title' );
			$this->assertNotWPError( wp_get_ability( self::UPDATE )->execute( $case ), $name );
			$this->assertSame( 'x', get_post_meta( $post_id, 'veu_head_title', true )['title'], $name );
		}

		// 型違いの値は空の配列として扱わない。
		// Values of wrong types are not treated as an empty array.
		$this->assertSame( 'abc', veu_normalize_post_settings_input( array( 'settings' => 'abc' ) )['settings'] );
		$this->assertSame( 'veu_invalid_post_settings', $this->update_settings( $post_id, array( 'veu_head_title' => 'abc' ) )->get_error_code() );
	}

	/**
	 * Only the sent part of veu_head_title changes, also when it is changed concurrently.
	 * veu_head_title は渡した要素だけを変え、並行した変更を戻さない。
	 */
	public function test_veu_save_head_title_setting() {
		// 渡していない要素は保存されているまま。
		// The part which was not sent is kept as stored.
		$post_id = $this->create_post();
		update_post_meta( $post_id, 'veu_head_title', array( 'title' => 'a <b>b</b>' ) );
		$this->assertTrue( veu_save_head_title_setting( $post_id, array( 'add_site_title' => true ) ) );
		$this->assertSame(
			array(
				'title'          => 'a <b>b</b>',
				'add_site_title' => 'checked',
			),
			get_post_meta( $post_id, 'veu_head_title', true )
		);

		// 初回の保存でメタは1行。大文字と小文字だけの変更も保存する。
		// The first save makes one row. A change of the letter case only is also saved.
		$post_id = $this->create_post();
		foreach ( array( 'News', 'NEWS', 'NEWS', 'news' ) as $title ) {
			$this->assertTrue( veu_save_head_title_setting( $post_id, array( 'title' => $title ) ), $title );
			$rows = get_post_meta( $post_id, 'veu_head_title', false );
			$this->assertCount( 1, $rows, $title );
			$this->assertSame( $title, $rows[0]['title'] );
		}

		// 読み取りと書き込みの間は、別の接続がロックを取れない。
		// Another connection cannot take the lock while reading and writing.
		$other = new wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
		$lock  = veu_get_head_title_lock_name( $post_id );
		$free  = array();
		foreach ( array( 'get_post_metadata', 'update_post_metadata' ) as $hook ) {
			add_filter(
				$hook,
				function ( $value, $object_id, $meta_key ) use ( $other, $lock, $hook, &$free ) {
					if ( 'veu_head_title' === $meta_key && ! isset( $free[ $hook ] ) ) {
						$free[ $hook ] = $other->get_var( $other->prepare( 'SELECT IS_FREE_LOCK( %s )', $lock ) );
					}
					return $value;
				},
				10,
				3
			);
		}
		$this->assertNotWPError( $this->update_settings( $post_id, array( 'veu_head_title' => array( 'title' => 'locked' ) ) ) );
		$this->assertSame(
			array(
				'get_post_metadata'    => '0',
				'update_post_metadata' => '0',
			),
			$free
		);

		// 別の接続がロックを持っていると、待たずに 409 で何も保存しない。
		// While another connection holds the lock, it returns 409 without waiting and saves nothing.
		$this->assertSame( '1', $other->get_var( $other->prepare( 'SELECT GET_LOCK( %s, 0 )', $lock ) ) );
		$lock_query = '';
		$capture    = function ( $query ) use ( &$lock_query ) {
			$lock_query = false !== strpos( $query, 'GET_LOCK' ) ? $query : $lock_query;
			return $query;
		};
		add_filter( 'query', $capture );
		$result = $this->update_settings(
			$post_id,
			array(
				'_vk_print_noindex' => true,
				'veu_head_title'    => array( 'title' => 'after' ),
			)
		);
		remove_filter( 'query', $capture );
		$this->assertStringEndsWith( ', 0 )', $lock_query );
		$this->assertSame( 'veu_post_settings_busy', $result->get_error_code() );
		$this->assertSame( 409, $result->get_error_data()['status'] );
		$this->assertStringContainsString( 'try again', $result->get_error_message() );
		$this->assertStringContainsString( 'without veu_head_title', $result->get_error_message() );
		$this->assertSame( '', get_post_meta( $post_id, '_vk_print_noindex', true ) );
		$this->assertSame( 'locked', get_post_meta( $post_id, 'veu_head_title', true )['title'] );

		// veu_head_title を含まない更新はロックを使わない。
		// Updates without veu_head_title do not use the lock.
		$lock_queries = 0;
		$counter      = function ( $query ) use ( &$lock_queries ) {
			$lock_queries += false !== strpos( $query, 'GET_LOCK' ) ? 1 : 0;
			return $query;
		};
		add_filter( 'query', $counter );
		$this->assertNotWPError( $this->update_settings( $post_id, array( '_vk_print_noindex' => true ) ) );
		remove_filter( 'query', $counter );
		$this->assertSame( 0, $lock_queries );
		$this->assertSame( '1', $other->get_var( $other->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) ) );

		// 成功・検証エラー・書き込み失敗のどの経路でもロックを解放する。
		// The lock is released on success, on a validation error and on a failed write.
		add_filter(
			'update_post_metadata',
			function ( $check, $object_id, $meta_key, $meta_value ) {
				if ( 'veu_head_title' !== $meta_key ) {
					return $check;
				}
				if ( 'exception' === $meta_value['title'] ) {
					throw new RuntimeException( 'write' );
				}
				return 'failure' === $meta_value['title'] ? false : $check;
			},
			10,
			4
		);
		$test_cases = array(
			'成功'     => array( array( 'title' => 'after' ), '' ),
			'同じ値'    => array( array( 'title' => 'after' ), '' ),
			'検証エラー'  => array( array( 'other' => 'a' ), 'veu_invalid_post_settings' ),
			'書き込み失敗' => array( array( 'title' => 'failure' ), 'veu_post_settings_save_failed' ),
		);
		foreach ( $test_cases as $name => $case ) {
			$result = $this->update_settings( $post_id, array( 'veu_head_title' => $case[0] ) );
			$this->assertSame( $case[1], is_wp_error( $result ) ? $result->get_error_code() : '', $name );
			$this->assertSame( '1', $other->get_var( $other->prepare( 'SELECT IS_FREE_LOCK( %s )', $lock ) ), $name );
		}

		// 例外でも解放する。
		// The lock is also released on an exception.
		$message = '';
		try {
			veu_execute_update_post_settings(
				array(
					'post_id'  => $post_id,
					'settings' => array( 'veu_head_title' => array( 'title' => 'exception' ) ),
				)
			);
		} catch ( RuntimeException $e ) {
			$message = $e->getMessage();
		}
		$this->assertSame( 'write', $message );
		$this->assertSame( '1', $other->get_var( $other->prepare( 'SELECT IS_FREE_LOCK( %s )', $lock ) ) );
		$other->close();
	}
}
