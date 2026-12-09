<?php
/**
 * CTA test
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

require_once __DIR__ . '/helpers/trait-veu-html-assertions.php';
require_once __DIR__ . '/helpers/trait-veu-textarea-values.php';

/**
 * CTA Test.
 */
class CTATest extends WP_UnitTestCase {

	use VEU_Test_Html_Assertions;
	use VEU_Test_Textarea_Values;

	/**
	 * Reset globals after each test.
	 */
	protected function tearDown(): void {
		parent::tearDown();
		$_POST = array();
		// テストごとにログインユーザー状態をリセットする（未ログイン状態に戻す）.
		// Reset the logged-in user state after each test ( back to logged out ).
		wp_set_current_user( 0 );
	}

	/**
	 * Create test post
	 *
	 * @return array $test_posts
	 */
	public static function create_cta() {

		$test_posts = array();
		// Create test post.
		$post                  = array(
			'post_title'   => 'cta_published',
			'post_type'    => 'CTA',
			'post_status'  => 'publish',
			'post_content' => 'content',
		);
		$test_posts['post_id'] = wp_insert_post( $post );

		$post                          = array(
			'post_title'   => 'cta_private',
			'post_type'    => 'CTA',
			'post_status'  => 'private',
			'post_content' => 'content',
		);
		$test_posts['post_id_private'] = wp_insert_post( $post );

		$post                        = array(
			'post_title'   => 'cta_draft',
			'post_type'    => 'CTA',
			'post_status'  => 'draft',
			'post_content' => 'content',
		);
		$test_posts['post_id_draft'] = wp_insert_post( $post );

		return $test_posts;
	}

	/**
	 * Restore CTA option after test execution.
	 *
	 * @param mixed $original_option Original option value.
	 * @return void
	 */
	private function restore_cta_option( $original_option = false ) {
		if ( false === $original_option ) {
			delete_option( 'vkExUnit_cta_settings' );
		} else {
			update_option( 'vkExUnit_cta_settings', $original_option );
		}
	}

	/**
	 * Create the nonce expected by save_custom_field().
	 *
	 * @return string
	 */
	private function create_cta_nonce() {
		// Use reflection to get the actual file path if available
		$reflection     = new ReflectionClass( 'Vk_Call_To_Action' );
		$cta_class_path = $reflection->getFileName();
		return wp_create_nonce( plugin_basename( $cta_class_path ) );
	}

	/**
	 * Create an administrator user and switch the current user to it.
	 * save_custom_field() が要求する edit_post 権限を満たすため、管理者ユーザーを作成しログイン状態にする.
	 *
	 * Creates an administrator and makes them the current user, so save_custom_field()'s
	 * current_user_can( 'edit_post', $post_id ) check passes.
	 *
	 * @return int 作成した管理者ユーザーのID / Created administrator user ID.
	 */
	private function login_as_administrator() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );
		return $admin_id;
	}

	/**
	 * save_custom_field() should bail when CTA switch isn't provided.
	 */
	public function test_save_custom_field_requires_switch() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => Vk_Call_To_Action::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'CTA Save Test',
				'post_content' => 'content',
			)
		);

		$_POST = array(
			'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
		);

		$return = Vk_Call_To_Action::save_custom_field( $post_id );

		$this->assertSame( $post_id, $return );
		$this->assertEmpty( get_post_meta( $post_id, 'vkexunit_cta_each_option' ) );
	}

	/**
	 * save_custom_field() should add, update and delete vkexunit_cta_each_option.
	 */
	public function test_save_custom_field_cta_number_meta_lifecycle() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => Vk_Call_To_Action::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'CTA Number Test',
				'post_content' => 'content',
			)
		);
		// save_custom_field() は edit_post 権限を要求するため、管理者としてログインする.
		// save_custom_field() requires edit_post capability, so log in as an administrator.
		$this->login_as_administrator();

		$_POST = array(
			'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
			'_vkExUnit_cta_switch'       => 'cta_number',
			'vkexunit_cta_each_option'   => array(
				'design' => 'primary',
			),
		);
		Vk_Call_To_Action::save_custom_field( $post_id );
		$this->assertSame(
			$_POST['vkexunit_cta_each_option'],
			get_post_meta( $post_id, 'vkexunit_cta_each_option', true )
		);

		$_POST['vkexunit_cta_each_option'] = array(
			'layout' => 'wide',
		);
		Vk_Call_To_Action::save_custom_field( $post_id );
		$this->assertSame(
			$_POST['vkexunit_cta_each_option'],
			get_post_meta( $post_id, 'vkexunit_cta_each_option', true )
		);

		$_POST['vkexunit_cta_each_option'] = '';
		Vk_Call_To_Action::save_custom_field( $post_id );
		$this->assertSame( '', get_post_meta( $post_id, 'vkexunit_cta_each_option', true ) );
	}

	/**
	 * save_custom_field() should sanitize CTA content field values.
	 */
	public function test_save_custom_field_cta_content_sanitizes_fields() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => Vk_Call_To_Action::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'CTA Content Test',
				'post_content' => 'content',
			)
		);
		// save_custom_field() は edit_post 権限を要求するため、管理者としてログインする.
		// save_custom_field() requires edit_post capability, so log in as an administrator.
		$this->login_as_administrator();

		$raw_button_text = "Click <script>alert(1)</script> O\\'Clock";
		$raw_cta_text    = "Line 1\\nLine 2<script>alert(2)</script>";
		$raw_url         = 'https://example.com/?q=<script>';
		$raw_img_id      = '123<script>';

		// アイコン系フィールドは wp_kses_post のみ（stripslashes なし）で保存される。
		// ただし WordPress コアは post meta 保存時（add_post_meta / update_post_meta）に wp_unslash を1回かけるため、
		// 単一バックスラッシュでは stripslashes 有無を区別できない。二重バックスラッシュ（ \\ ）を用いると、
		// アイコン系（コアの unslash 1回のみ）は \ が1つ残るのに対し、テキスト系（プラグインの stripslashes ＋ コアの unslash ＝ 2回）は \ が消える。
		// これによりアイコン系に stripslashes が適用されていない事を検証できる。
		// Icon fields are stored via wp_kses_post only ( no stripslashes ). WordPress core, however, runs wp_unslash once
		// when saving post meta, so a single backslash cannot distinguish the icon path from the text path.
		// A doubled backslash ( \\ ) can: the icon path ( only core's single unslash ) keeps one backslash,
		// whereas the text path ( plugin stripslashes + core unslash = two levels ) would drop it.
		$raw_button_icon        = "<i class=\"fa fa-star\"></i>a\\\\b<script>alert(3)</script>";
		$raw_button_icon_before = "<span class=\"dashicons dashicons-arrow-left\"></span>a\\\\b<script>alert(4)</script>";
		$raw_button_icon_after  = "<em>after a\\\\b</em><script>alert(5)</script>";

		// 各フィールドの入力値と save_custom_field() 適用後に期待されるサニタイズ結果を1つの配列で表現し、
		// $_POST の組み立てと保存結果の検証を同じ配列でループして行う。
		// Express each field's input and its expected sanitized output in a single array, and drive both the $_POST setup and the assertions from it in a loop.
		$field_cases = array(
			array(
				'name'     => 'use_type はそのまま保持される（正常系）',
				'field'    => 'vkExUnit_cta_use_type',
				'input'    => 'veu_cta_normal',
				'expected' => 'veu_cta_normal',
			),
			array(
				// vkExUnit_cta_img はアタッチメントIDを保持するため、数値以外が混入しても absint で整数（IDのみ）に正規化される。
				// vkExUnit_cta_img stores an attachment ID, so non-numeric junk is normalized to the integer ID via absint.
				'name'     => 'img はアタッチメントID（整数文字列）へ正規化される（境界値）',
				'field'    => 'vkExUnit_cta_img',
				'input'    => $raw_img_id,
				'expected' => (string) absint( $raw_img_id ),
			),
			array(
				'name'     => 'button_text は stripslashes + wp_kses_post でサニタイズされる（正常系）',
				'field'    => 'vkExUnit_cta_button_text',
				'input'    => $raw_button_text,
				'expected' => wp_kses_post( stripslashes( $raw_button_text ) ),
			),
			array(
				'name'     => 'url は esc_url でサニタイズされる（正常系）',
				'field'    => 'vkExUnit_cta_url',
				'input'    => $raw_url,
				'expected' => esc_url( $raw_url ),
			),
			array(
				'name'     => 'url_blank はそのまま保持される（正常系）',
				'field'    => 'vkExUnit_cta_url_blank',
				'input'    => 'window_self',
				'expected' => 'window_self',
			),
			array(
				'name'     => 'text は stripslashes + wp_kses_post でサニタイズされる（正常系）',
				'field'    => 'vkExUnit_cta_text',
				'input'    => $raw_cta_text,
				'expected' => wp_kses_post( stripslashes( $raw_cta_text ) ),
			),
			array(
				// アイコン系は限定HTML（許可タグ）を保持しつつ <script> 等が除去される。plugin では stripslashes を通さないため、
				// コアの unslash 1回のみが効き、二重バックスラッシュが1つ残る（期待値は wp_unslash( wp_kses_post( 入力 ) )）。
				// Icon fields keep allowed HTML while stripping <script>. The plugin does not apply stripslashes,
				// so only core's single unslash applies and one backslash survives ( expected = wp_unslash( wp_kses_post( input ) ) ).
				'name'     => 'button_icon は wp_kses_post のみで保存され stripslashes されない（許可タグ保持・二重\\は1つ残存）',
				'field'    => 'vkExUnit_cta_button_icon',
				'input'    => $raw_button_icon,
				'expected' => wp_unslash( wp_kses_post( $raw_button_icon ) ),
			),
			array(
				'name'     => 'button_icon_before は wp_kses_post のみで保存され stripslashes されない（許可タグ保持・二重\\は1つ残存）',
				'field'    => 'vkExUnit_cta_button_icon_before',
				'input'    => $raw_button_icon_before,
				'expected' => wp_unslash( wp_kses_post( $raw_button_icon_before ) ),
			),
			array(
				'name'     => 'button_icon_after は wp_kses_post のみで保存され stripslashes されない（<script> 除去・二重\\は1つ残存）',
				'field'    => 'vkExUnit_cta_button_icon_after',
				'input'    => $raw_button_icon_after,
				'expected' => wp_unslash( wp_kses_post( $raw_button_icon_after ) ),
			),
		);

		// テストケースから $_POST を組み立てる。
		// Build $_POST from the test cases.
		$_POST = array(
			'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
			'_vkExUnit_cta_switch'       => 'cta_content',
		);
		foreach ( $field_cases as $case ) {
			$_POST[ $case['field'] ] = $case['input'];
		}

		Vk_Call_To_Action::save_custom_field( $post_id );

		// 各フィールドが期待どおりサニタイズされて保存されている事を検証する。
		// Assert each field is saved with the expected sanitized value.
		foreach ( $field_cases as $case ) {
			$this->assertSame(
				$case['expected'],
				get_post_meta( $post_id, $case['field'], true ),
				$case['name']
			);
		}
	}

	/**
	 * CTA の編集画面の「テキストメッセージ」の入力欄に保存値がそのまま表示され、表示された値を保存し直しても変わらないか。
	 * Check that the "Text message" field on the CTA edit screen shows the saved value as-is, and that saving the shown value again does not change it.
	 *
	 * メタボックスの HTML を出力し、ブラウザと同じ読み方で入力欄の値を取り出して、save_custom_field() へ送り直す。
	 * 保存時に wp_kses_post() を通るため、表示で &lt; が < に戻ると、保存し直したときにタグとして除去される。
	 * Render the meta box HTML, read the field value the way a browser does, and send it back to save_custom_field().
	 * The save runs wp_kses_post(), so if the display turns &lt; back into <, saving again removes it as a tag.
	 */
	public function test_render_meta_box_cta() {
		// save_custom_field() は edit_post 権限を要求するため、管理者としてログインする.
		// save_custom_field() requires edit_post capability, so log in as an administrator.
		$this->login_as_administrator();

		// &lt; &gt; &amp; で、記号を文字として表示するメッセージ。
		// A message that shows symbols as text with &lt; &gt; &amp;.
		$entity_text = '<p>&lt;PR&gt; 資料請求 &amp; 無料相談はこちら</p>';
		// </textarea> を含むフォームを書いたメッセージ。
		// A message with a form that contains </textarea>.
		$textarea_text = '<p>ご相談内容</p><textarea name="message"></textarea><p>送信後に担当者からご連絡します</p>';
		// 文字参照を含まない、通常のタグと文字のメッセージ。
		// An ordinary message with tags and text but no character references.
		$normal_text = '<p>資料請求は<strong>こちら</strong>から</p>';

		$test_cases = array(
			array(
				'test_condition_name' => '&lt; &gt; &amp; を含むメッセージを保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => $entity_text,
				'expected'            => $entity_text,
			),
			array(
				'test_condition_name' => '</textarea> を含むフォームのメッセージを保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => $textarea_text,
				'expected'            => $textarea_text,
			),
			array(
				'test_condition_name' => '文字参照を含まない通常のタグと文字のメッセージを保存 => 表示も再保存も入力どおり（正常系）',
				'input'               => $normal_text,
				'expected'            => $normal_text,
			),
			array(
				'test_condition_name' => 'メッセージが空 => 空のまま（境界値）',
				'input'               => '',
				'expected'            => '',
			),
		);

		// get_the_id() で編集中の CTA を指すために書き換えるグローバルの投稿を退避し、テストの最後に戻す。
		// Back up the global post, which is switched so get_the_id() points to the CTA being edited, and restore it at the end of the test.
		$backup_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;

		try {
			foreach ( $test_cases as $case ) {
				$post_id = self::factory()->post->create(
					array(
						'post_type'    => Vk_Call_To_Action::POST_TYPE,
						'post_status'  => 'publish',
						'post_title'   => 'CTA Text Message Test',
						'post_content' => 'content',
					)
				);

				// 編集画面から送信された $_POST と同じく、スラッシュを付けて保存する。
				// Save with slashes added, the same as the $_POST submitted from the edit screen.
				$_POST = array(
					'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
					'_vkExUnit_cta_switch'       => 'cta_content',
					'vkExUnit_cta_text'          => wp_slash( $case['input'] ),
				);
				Vk_Call_To_Action::save_custom_field( $post_id );

				// 表示 → 送り直しを 2 回繰り返し、入力欄の値と保存値が変わらない事を確かめる。
				// Repeat render -> resubmit twice and check that neither the field value nor the saved value changes.
				for ( $round = 1; $round <= 2; $round++ ) {
					$GLOBALS['post'] = get_post( $post_id );
					ob_start();
					Vk_Call_To_Action::render_meta_box_cta();
					$shown = $this->get_textarea_values( ob_get_clean(), 'vkExUnit_cta_text' );
					$this->assertSame( array( $case['expected'] ), $shown, $case['test_condition_name'] . ' / ' . $round . ' 回目の表示' );

					$_POST['vkExUnit_cta_text'] = wp_slash( isset( $shown[0] ) ? $shown[0] : '' );
					Vk_Call_To_Action::save_custom_field( $post_id );
					$this->assertSame( $case['expected'], get_post_meta( $post_id, 'vkExUnit_cta_text', true ), $case['test_condition_name'] . ' / ' . $round . ' 回目の再保存' );
				}
			}
		} finally {
			// グローバルの投稿を元に戻す。
			// Restore the global post.
			$GLOBALS['post'] = $backup_post;
		}
	}

	/**
	 * Save_custom_field の edit_post 権限チェックを検証する.
	 * 権限が無いユーザーからの保存は拒否され、権限があるユーザーからの保存のみ許可される事を確認する ( issue #1437 項目1 ).
	 *
	 * Verify the edit_post capability check in save_custom_field().
	 * Saving must be rejected without the capability and allowed with it ( issue #1437 item 1 ).
	 */
	public function test_save_custom_field_requires_edit_post_capability() {
		$test_cases = array(
			array(
				'test_condition_name' => 'cta_content 分岐 / 権限の無いユーザー（購読者）の場合 => 保存されず post_id が返る',
				'role'                => 'subscriber',
				'switch'              => 'cta_content',
				'post_extra'          => array( 'vkExUnit_cta_button_text' => 'Save attempt' ),
				'meta_key'            => 'vkExUnit_cta_button_text',
				'expected_saved'      => false,
				'expected_value'      => null,
			),
			array(
				'test_condition_name' => 'cta_content 分岐 / 権限のあるユーザー（管理者）の場合 => 保存され post_id が返る',
				'role'                => 'administrator',
				'switch'              => 'cta_content',
				'post_extra'          => array( 'vkExUnit_cta_button_text' => 'Save attempt' ),
				'meta_key'            => 'vkExUnit_cta_button_text',
				'expected_saved'      => true,
				'expected_value'      => wp_kses_post( 'Save attempt' ),
			),
			array(
				// cta_number 分岐 ( サイドバーの表示先ごとの個別指定 ) も同じ権限チェックの対象である事を検証する.
				// Verify the cta_number branch ( per-post display override ) is covered by the same capability check.
				'test_condition_name' => 'cta_number 分岐 / 権限の無いユーザー（購読者）の場合 => 保存されず post_id が返る',
				'role'                => 'subscriber',
				'switch'              => 'cta_number',
				'post_extra'          => array( 'vkexunit_cta_each_option' => 'disable' ),
				'meta_key'            => 'vkexunit_cta_each_option',
				'expected_saved'      => false,
				'expected_value'      => null,
			),
			array(
				'test_condition_name' => 'cta_number 分岐 / 権限のあるユーザー（管理者）の場合 => 保存され post_id が返る',
				'role'                => 'administrator',
				'switch'              => 'cta_number',
				'post_extra'          => array( 'vkexunit_cta_each_option' => 'disable' ),
				'meta_key'            => 'vkexunit_cta_each_option',
				'expected_saved'      => true,
				'expected_value'      => 'disable',
			),
		);

		foreach ( $test_cases as $case ) {
			$post_id = self::factory()->post->create(
				array(
					'post_type'    => Vk_Call_To_Action::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => 'CTA Capability Test',
					'post_content' => 'content',
				)
			);
			$user_id = self::factory()->user->create( array( 'role' => $case['role'] ) );
			wp_set_current_user( $user_id );

			$_POST = array_merge(
				array(
					'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
					'_vkExUnit_cta_switch'       => $case['switch'],
				),
				$case['post_extra']
			);

			$return = Vk_Call_To_Action::save_custom_field( $post_id );

			// 権限の有無にかかわらず post_id は返り値として返る仕様のため、まず共通で検証する.
			// The return value is always $post_id regardless of permission, so assert that first.
			$this->assertSame( $post_id, $return, $case['test_condition_name'] );

			if ( $case['expected_saved'] ) {
				$this->assertSame(
					$case['expected_value'],
					get_post_meta( $post_id, $case['meta_key'], true ),
					$case['test_condition_name']
				);
			} else {
				$this->assertEmpty(
					get_post_meta( $post_id, $case['meta_key'] ),
					$case['test_condition_name']
				);
			}
		}
	}

	/**
	 * Save_custom_field が $_POST の値を二重にスラッシュ除去しない事を検証する ( issue #1437 項目2 ).
	 * バックスラッシュを含む値が単一 escape の異なる複数フィールドで1回だけ除去され、
	 * 期待どおりのバックスラッシュ数で保存される事を確認する.
	 *
	 * Verify that save_custom_field() does not strip slashes from a $_POST value twice
	 * ( issue #1437 item 2 ). A value containing backslashes must be unslashed exactly once
	 * — across multiple single-escape fields — ending up with the expected number of
	 * backslashes after saving.
	 */
	public function test_save_custom_field_does_not_double_unslash_backslash_values() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => Vk_Call_To_Action::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'CTA Backslash Test',
				'post_content' => 'content',
			)
		);
		$this->login_as_administrator();

		// WordPress の magic quotes 互換仕様では、実際の HTTP リクエストで $_POST の値に
		// スラッシュが1段だけ付加されて渡ってくる。ここではその状態を、実際の1本のバックスラッシュを
		// 意図した値として二重バックスラッシュ ( \\\\ は実体として2文字 ) で再現する。
		// 1回だけ unslash されればバックスラッシュは1本残り、二重に unslash されると消えてしまう.
		// WordPress's magic-quotes-compatible behavior slashes $_POST values by one level in a real
		// HTTP request. Reproduce that here with a doubled backslash ( \\\\ is 2 real characters )
		// representing one intended real backslash: it survives as one backslash if unslashed exactly
		// once, and disappears entirely if unslashed twice.
		$raw_value = 'Windows path C:\\\\Users\\\\test';

		$field_cases = array(
			array(
				'test_condition_name' => 'single-escape フィールド ( vkExUnit_cta_url_blank / sanitize_text_field ) はバックスラッシュが1回だけ除去される（二重除去されない）',
				'field'               => 'vkExUnit_cta_url_blank',
				'expected'            => sanitize_text_field( stripslashes( $raw_value ) ),
			),
			array(
				'test_condition_name' => 'single-escape フィールド ( vkExUnit_cta_button_text / wp_kses_post ) はバックスラッシュが1回だけ除去される（二重除去されない）',
				'field'               => 'vkExUnit_cta_button_text',
				'expected'            => wp_kses_post( stripslashes( $raw_value ) ),
			),
		);

		foreach ( $field_cases as $case ) {
			$_POST = array(
				'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
				'_vkExUnit_cta_switch'       => 'cta_content',
				$case['field']               => $raw_value,
			);

			Vk_Call_To_Action::save_custom_field( $post_id );

			$this->assertSame(
				$case['expected'],
				get_post_meta( $post_id, $case['field'], true ),
				$case['test_condition_name']
			);

			// 次のケースに影響しないようメタを削除する.
			// Delete the meta so it does not affect the next case.
			delete_post_meta( $post_id, $case['field'] );
		}
	}

	/**
	 * Save_custom_field が配列などスカラー以外の $_POST 値を渡されても致命的エラーにならず、
	 * 該当フィールドの保存だけをスキップする事を検証する ( issue #1437 項目3 の多層防御 ).
	 * esc_url() 等のエスケープ関数は配列を渡すと TypeError になるため、事前のスカラー検証で防ぐ.
	 *
	 * Verify that save_custom_field() does not fatal when a non-scalar ( e.g. array ) $_POST
	 * value is submitted, and simply skips saving that field ( defense-in-depth from issue #1437
	 * item 3 ). Escaping functions like esc_url() would throw a TypeError on an array, so a
	 * scalar check up front guards against that.
	 */
	public function test_save_custom_field_skips_non_scalar_values() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => Vk_Call_To_Action::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'CTA Non-Scalar Test',
				'post_content' => 'content',
			)
		);
		$this->login_as_administrator();

		$_POST = array(
			'_nonce_vkExUnit_custom_cta' => $this->create_cta_nonce(),
			'_vkExUnit_cta_switch'       => 'cta_content',
			// esc_url() が想定していない配列を送信する。TypeError にならず、このフィールドの
			// 保存だけがスキップされる事を検証する。
			// Submit an array, which esc_url() does not expect. Verify it does not throw a
			// TypeError and simply skips saving this field.
			'vkExUnit_cta_url'           => array( 'https://example.com' ),
			// 他のフィールドは通常どおり保存され続ける事もあわせて検証する.
			// Also verify other fields keep saving normally.
			'vkExUnit_cta_button_text'   => 'Still saved',
		);

		$return = Vk_Call_To_Action::save_custom_field( $post_id );

		$this->assertSame( $post_id, $return );
		$this->assertEmpty( get_post_meta( $post_id, 'vkExUnit_cta_url' ) );
		$this->assertSame(
			wp_kses_post( 'Still saved' ),
			get_post_meta( $post_id, 'vkExUnit_cta_button_text', true )
		);
	}

	/**
	 * Sanitize_config() が未保存状態でも初期値をベースに動作し、保存済み設定がある場合は
	 * 送信されたキーだけを上書きする事を検証する ( issue #1461 ).
	 * 修正前は get_option() が false を返す未保存時に、初期値の代入先が未使用変数
	 * $current_option になっており、$option が false のまま配列アクセスされていた.
	 *
	 * Verify sanitize_config() falls back to default values when unsaved, and only
	 * overwrites the submitted keys when a saved option already exists ( issue #1461 ).
	 * Before the fix, the default value was assigned to an unused variable
	 * ( $current_option ) instead of $option when get_option() returned false ( unsaved ),
	 * leaving $option as false and array-accessed as-is.
	 */
	public function test_sanitize_config() {
		// 元のオプション値を退避し、テスト後に復元する.
		// Back up the original option value to restore it after the test.
		$original_option = get_option( 'vkExUnit_cta_settings' );

		$default_option = Vk_Call_To_Action::get_default_option();

		$test_cases = array(
			array(
				'test_condition_name' => '未保存 ( get_option が false ) の場合、初期値をベースに送信値が反映される ( false が返らない )',
				'existing_option'     => false,
				'input'               => array( 'post' => '5' ),
				'expected'            => array_merge( $default_option, array( 'post' => '5' ) ),
			),
			array(
				'test_condition_name' => '未保存で random 指定を送信した場合、初期値をベースに random が反映される',
				'existing_option'     => false,
				'input'               => array( 'post' => 'random' ),
				'expected'            => array_merge( $default_option, array( 'post' => 'random' ) ),
			),
			array(
				'test_condition_name' => '保存済み設定がある場合、送信されたキーだけが上書きされ、それ以外の既存値は維持される',
				'existing_option'     => array(
					'post' => '3',
					'page' => '4',
				),
				'input'               => array( 'post' => '9' ),
				'expected'            => array(
					'post' => '9',
					'page' => '4',
				),
			),
			array(
				// 他プラグインの option_vkExUnit_cta_settings フィルタや DB の破損等で、
				// get_option() が false ではない配列以外の truthy な値（文字列）を返すケースを再現する。
				// ! $option だけの判定では素通りし、$option[ $key ] = ... が文字列オフセットへの
				// 書き込みとなって PHP 8 では致命的エラーになるため、初期値へ倒れる事を検証する.
				// Reproduce get_option() returning a non-array, non-false truthy value ( a string ) —
				// e.g. via another plugin's option_vkExUnit_cta_settings filter, or a corrupted DB
				// value. A ! $option -only check would let this through, and $option[ $key ] = ...
				// would become a write to a string offset, fatal on PHP 8. Verify it falls back to
				// the default value instead.
				'test_condition_name' => '保存値が配列以外の truthy な値（壊れた文字列）の場合、初期値をベースに送信値が反映される ( 文字列オフセット書き込みで致命的エラーにならない )',
				'existing_option'     => 'broken-string',
				'input'               => array( 'post' => '7' ),
				'expected'            => array_merge( $default_option, array( 'post' => '7' ) ),
			),
			array(
				// admin/admin-main-setting-page.php の veu_main_sanitaize_and_update() は、
				// その設定グループが $_POST に含まれていない場合 $before = null; としてサニタイズ
				// コールバックへ渡す ( 実際に起こる呼び出し経路 )。未保存状態でこれが起きても、
				// null や false ではなく初期値の配列が返る事を検証する.
				// admin/admin-main-setting-page.php's veu_main_sanitaize_and_update() passes
				// $before = null when the setting group is absent from $_POST ( a real call path ).
				// Verify that even when unsaved, this returns the default array, not null or false.
				'test_condition_name' => '入力が null（該当設定が POST に含まれない）かつ未保存の場合、初期値の配列が返る ( null / false が返らない )',
				'existing_option'     => false,
				'input'               => null,
				'expected'            => $default_option,
			),
			array(
				// 上記と同じ呼び出し経路を、保存済み設定がある状態で再現する。null を渡しただけで
				// 既存の設定が消えたり上書きされたりしない事を検証する.
				// Reproduce the same call path with a saved option already present. Verify that
				// passing null alone does not clear or overwrite the existing settings.
				'test_condition_name' => '入力が null（該当設定が POST に含まれない）かつ保存済み設定がある場合、既存の設定がそのまま返る',
				'existing_option'     => array(
					'post' => '3',
					'page' => '4',
				),
				'input'               => null,
				'expected'            => array(
					'post' => '3',
					'page' => '4',
				),
			),
		);

		foreach ( $test_cases as $case ) {
			// 保存済みオプションの有無を再現する.
			// Reproduce the presence/absence of a saved option.
			if ( false === $case['existing_option'] ) {
				delete_option( 'vkExUnit_cta_settings' );
			} else {
				update_option( 'vkExUnit_cta_settings', $case['existing_option'] );
			}

			$actual = Vk_Call_To_Action::sanitize_config( $case['input'] );

			// false のまま返らず、必ず配列で返る事を検証する ( 修正前は未保存時に false が返っていた ).
			// Verify it always returns an array, never false ( before the fix, false was returned when unsaved ).
			$this->assertIsArray( $actual, $case['test_condition_name'] );

			foreach ( $case['expected'] as $key => $value ) {
				$this->assertSame( $value, $actual[ $key ], $case['test_condition_name'] . ' : ' . $key );
			}
		}

		$this->restore_cta_option( $original_option );
	}

	/**
	 * Sanitize_config() を未保存状態から呼び出しても PHP の deprecated 警告
	 * ( Automatic conversion of false to array is deprecated, PHP 8.1+ ) が
	 * 発生しない事を検証する ( issue #1461 ).
	 *
	 * Verify calling sanitize_config() from an unsaved state does not trigger the PHP
	 * deprecated warning ( "Automatic conversion of false to array is deprecated",
	 * PHP 8.1+ ) ( issue #1461 ).
	 */
	public function test_sanitize_config_no_deprecated_warning_when_unset() {
		$original_option = get_option( 'vkExUnit_cta_settings' );
		delete_option( 'vkExUnit_cta_settings' );

		$deprecated_triggered = false;

		// E_DEPRECATED だけを捕捉する一時的なエラーハンドラを設定する。
		// PHPUnit 側の変換設定に左右されず、確実に deprecated の発生有無を判定するため.
		// Install a temporary error handler that catches only E_DEPRECATED, so the
		// assertion does not depend on PHPUnit's own error-to-exception conversion settings.
		set_error_handler(
			function ( $errno ) use ( &$deprecated_triggered ) {
				if ( E_DEPRECATED === $errno ) {
					$deprecated_triggered = true;
				}
				// false を返すと、この呼び出し（sanitize_config() 内で発生したエラー）については
				// PHP 標準のエラー処理（error_reporting / display_errors 等に基づく通常処理）に
				// 委ねられる。ここで false を返しても、直前に登録されていた PHPUnit 側のハンドラに
				// 戻るわけではない.
				// Returning false hands this particular error back to PHP's standard error
				// handling ( governed by error_reporting / display_errors etc. ), not back to
				// whatever handler ( e.g. PHPUnit's ) was registered before this one.
				return false;
			},
			E_DEPRECATED
		);

		try {
			Vk_Call_To_Action::sanitize_config( array( 'post' => '1' ) );
		} finally {
			// sanitize_config() が例外を投げた場合でも、このテスト専用のハンドラが
			// 後続のテストへ漏れないよう、必ず元のハンドラへ戻す.
			// Always restore the previous handler, even if sanitize_config() throws,
			// so this test-local handler never leaks into subsequent tests.
			restore_error_handler();
		}

		$this->assertFalse(
			$deprecated_triggered,
			'未保存状態から sanitize_config() を呼んでも deprecated 警告が発生しない事 / Calling sanitize_config() from an unsaved state must not trigger a deprecated warning.'
		);

		$this->restore_cta_option( $original_option );
	}

	/**
	 * Test get_cta_post()
	 *
	 * @return void
	 */
	function test_get_cta_post() {
		$test_posts       = self::create_cta();
		$password_post_id = wp_insert_post(
			array(
				'post_title'    => 'cta_password',
				'post_type'     => 'cta',
				'post_status'   => 'publish',
				'post_content'  => 'CTA content',
				'post_password' => 'password',
			)
		);
		$test_array       = array(
			// 公開.
			array(
				'post_id' => $test_posts['post_id'],
				'correct' => 'cta_published',
			),
			// パスワード保護は表示しない.
			array(
				'post_id' => $password_post_id,
				'correct' => null,
			),
			// 非公開.
			array(
				'post_id' => $test_posts['post_id_private'],
				'correct' => null,
			),
			// 下書きは表示しない.
			array(
				'post_id' => $test_posts['post_id_draft'],
				'correct' => null,
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_get_cta_post' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		foreach ( $test_array as $key => $test_value ) {
			$return = '';
			$return = Vk_Call_To_Action::get_cta_post( $test_value['post_id'] );
			if ( isset( $return->post_title ) ) {
				$return = $return->post_title;
			}
			// print 'correct ::::' . esc_attr( $test_value['correct'] ) . PHP_EOL;
			// print 'return  ::::' . esc_attr( $return ) . PHP_EOL;
			$this->assertEquals( $test_value['correct'], $return );
		}
	}

	/**
	 * Test veu_cta_block_callback()
	 *
	 * @return void
	 */
	function test_veu_cta_block_callback() {
		$test_posts = array();

		// テスト用のCTAを作成
		$post                      = array(
			'post_title'   => 'cta_published',
			'post_type'    => 'cta',
			'post_status'  => 'publish',
			'post_content' => 'CTA content',
		);
		$test_posts['cta_post_id'] = wp_insert_post( $post );

		// テスト用のページを作成
		$page               = array(
			'post_title'   => 'Page',
			'post_type'    => 'Page',
			'post_status'  => 'publish',
			'post_content' => 'Page',
		);
		$test_posts['page'] = wp_insert_post( $page );

		// テスト配列
		$test_array = array(
			'XSS test'                    => array(
				'target_url' => get_permalink( $test_posts['page'] ),
				'attributes' => array(
					'postId'    => $test_posts['cta_post_id'],
					'className' => '" onmouseover="alert(/XSS/)" style="background:red;"',
				),
				'expected'   => '<div class="veu-cta-block &quot; onmouseover=&quot;alert(/XSS/)&quot; style=&quot;background:red;&quot;">CTA content</div>',
			),
			// 本文を空にして古典スタイルのボタン（メタのアイコン）を描画させ、装飾アイコンに aria-hidden="true" が付く事を検証する。
			// Empty the content so the classic-style button ( icons from meta ) is rendered, and verify the decorative icons get aria-hidden="true".
			'classic button icons'        => array(
				'target_url'        => get_permalink( $test_posts['page'] ),
				'attributes'        => array(
					'postId' => $test_posts['cta_post_id'],
				),
				'cta_content'       => '',
				'post_meta'         => array(
					'vkExUnit_cta_button_text'        => 'Read more',
					'vkExUnit_cta_url'                => 'https://example.com',
					'vkExUnit_cta_button_icon_before' => 'fa-solid fa-star',
					'vkExUnit_cta_button_icon_after'  => 'fa-solid fa-arrow-right',
				),
				'expected_contains' => array(
					'<i class="fa-solid fa-star font_icon" aria-hidden="true"></i>',
					'<i class="fa-solid fa-arrow-right font_icon" aria-hidden="true"></i>',
				),
			),
			'No CTA specified'            => array(
				'attributes' => array(
					'postId' => null,
				),
				'expected'   => '',
				// 未指定の場合は index.jsx の方で表示されるので、コールバック関数としては空を返す
				// 'expected'   => '<div class="veu-cta-block-edit-alert alert alert-warning">Please select CTA from Setting sidebar.</div>',
			),
			'Deleted CTA'                 => array(
				'attributes' => array(
					'postId' => 999999,
				),
				'delete_cta' => true,
				'expected'   => '',
				// Show only current_user_can( 'edit_page' ) user
				// ログインして編集権限のあるユーザーの場合は表示される
				// 'expected'   => '<div class="alert alert-warning"><div class="alert-title">Specified CTA does not exist.</div></div>',
			),
			'random CTA but No CTA Front' => array(
				'attributes' => array(
					'postId' => 'random',
				),
				'delete_cta' => true,
				'expected'   => '',
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_veu_cta_block_callback' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		$content = '';
		foreach ( $test_array as $key => $test_value ) {
			if ( isset( $test_value['target_url'] ) ) {
				$this->go_to( $test_value['target_url'] );
			}
			if ( ! empty( $test_value['delete_cta'] ) ) {
				// 投稿タイプctaの投稿を全て取得
				$args      = array(
					'post_type'      => 'cta',
					'posts_per_page' => -1,
				);
				$cta_posts = get_posts( $args );

				if ( ! empty( $cta_posts ) ) {
					foreach ( $cta_posts as $post ) {
						wp_delete_post( $post->ID, true );
					}
				}
			}
			// 対象 CTA の本文・メタをケースごとに設定（古典スタイルのボタン描画を再現するため）。
			// Set the target CTA's content / meta per case ( to reproduce the classic-style button rendering ).
			if ( array_key_exists( 'cta_content', $test_value ) ) {
				wp_update_post(
					array(
						'ID'           => $test_posts['cta_post_id'],
						'post_content' => $test_value['cta_content'],
					)
				);
			}
			if ( ! empty( $test_value['post_meta'] ) ) {
				foreach ( $test_value['post_meta'] as $meta_key => $meta_value ) {
					update_post_meta( $test_posts['cta_post_id'], $meta_key, $meta_value );
				}
			}

			$actual = '';
			$actual = veu_cta_block_callback( $test_value['attributes'], $content );
			// print 'expected ::' . $test_value['expected'] . PHP_EOL;
			// print 'actual ::::' . $actual . PHP_EOL;

			// expected_contains があれば部分一致で、無ければ完全一致で検証する。
			// If expected_contains is set, assert substrings; otherwise assert full equality.
			if ( isset( $test_value['expected_contains'] ) ) {
				foreach ( (array) $test_value['expected_contains'] as $needle ) {
					$this->assert_html_contains( $needle, $actual, $key );
				}
			} else {
				$this->assert_html_same( $test_value['expected'], $actual, $key );
			}
		}
	}

	/**
	 * is_cta_id() の挙動を複数条件で検証する.
	 */
	public function test_is_cta_id_behaviors() {
		// CTA投稿を作成
		$cta_id = self::factory()->post->create(
			array(
				'post_type'    => Vk_Call_To_Action::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'CTA Primary',
				'post_content' => 'content',
			)
		);
		// CTA表示検証用の投稿を作成
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Target Post',
				'post_content' => 'content',
			)
		);

		$front_page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Front Page',
				'post_content' => 'content',
			)
		);
		$posts_page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Posts Page',
				'post_content' => 'content',
			)
		);

		register_post_type(
			'event',
			array(
				'label'       => 'Event',
				'public'      => true,
				'has_archive' => true,
				'supports'    => array( 'title', 'editor' ),
			)
		);
		$event_post_id = self::factory()->post->create(
			array(
				'post_type'    => 'event',
				'post_status'  => 'publish',
				'post_title'   => 'Event Target',
				'post_content' => 'content',
			)
		);

		$original_option         = get_option( 'vkExUnit_cta_settings' );
		$original_show_onfront   = get_option( 'show_on_front' );
		$original_page_on_front  = get_option( 'page_on_front' );
		$original_page_for_posts = get_option( 'page_for_posts' );

		$test_cases = array(
			array(
				'test_condition_name' => 'フロントページ | フロント:投稿一覧 / メイン設定投稿:非表示 / 個別投稿:表示 -> 非表示',
				'conditions'          => array(
					'post_id'    => $post_id,
					'options'    => array(
						'vkExUnit_cta_settings' => array(
							'post' => '0',
							'page' => '0',
						),
						'show_on_front'         => 'posts',
					),
					'post_meta'  => (string) $cta_id,
					'target_url' => home_url( '/' ),
				),
				'expected'            => null,
			),
			array(
				'test_condition_name' => 'フロントページ | フロント:投稿一覧 / メイン設定投稿:CTA表示 / 個別投稿:"" -> CTA表示',
				'conditions'          => array(
					'options'    => array(
						'vkExUnit_cta_settings' => array(
							'post' => (string) $cta_id,
							'page' => '0',
						),
						'show_on_front'         => 'posts',
					),
					'post_id'    => $post_id,
					'post_meta'  => '',
					'target_url' => home_url( '/' ),
				),
				'expected'            => (string) $cta_id,
			),
			array(
				'test_condition_name' => '個別投稿 | メイン設定投稿:非表示 / 個別投稿:CTA表示 -> CTA表示',
				'conditions'          => array(
					'options'    => array(
						'vkExUnit_cta_settings' => array(
							'post' => '0',
							'page' => '0',
						),
					),
					'post_meta'  => (string) $cta_id,
					'post_id'    => $post_id,
					'target_url' => get_permalink( $post_id ),
				),
				'expected'            => (string) $cta_id,
			),
			array(
				'test_condition_name' => '投稿トップ | メイン設定:非表示 / 個別投稿:表示 -> 非表示',
				'conditions'          => array(
					'post_id'    => $post_id,
					'options'    => array(
						'vkExUnit_cta_settings' => array(
							'post' => '0',
							'page' => '0',
						),
						'show_on_front'         => 'page',
						'page_on_front'         => $front_page_id,
						'page_for_posts'        => $posts_page_id,
					),
					'post_meta'  => (string) $cta_id,
					'target_url' => get_permalink( $posts_page_id ),
				),
				'assert_id'           => $post_id,
				'expected'            => null,
			),
			array(
				'test_condition_name' => 'カスタム投稿アーカイブ | メイン設定:非表示 / 個別投稿:表示 -> 非表示',
				'conditions'          => array(
					'post_id'    => $event_post_id,
					'options'    => array(
						'vkExUnit_cta_settings' => array(
							'post'  => '0',
							'page'  => '0',
							'event' => '0',
						),
					),
					'post_meta'  => (string) $cta_id,
					'target_url' => get_post_type_archive_link( 'event' ),
				),
				'expected'            => null,
			),
		);

		$meta_targets = array();

		try {
			foreach ( $test_cases as $case ) {
				$target_post_id = isset( $case['conditions']['post_id'] ) ? $case['conditions']['post_id'] : $post_id;
				$meta_targets[] = $target_post_id;

				// Reset meta before setting new value.
				delete_post_meta( $target_post_id, 'vkexunit_cta_each_option' );

				if ( array_key_exists( 'post_meta', $case['conditions'] ) ) {
					if ( '' === $case['conditions']['post_meta'] || null === $case['conditions']['post_meta'] ) {
						delete_post_meta( $target_post_id, 'vkexunit_cta_each_option' );
					} else {
						update_post_meta( $target_post_id, 'vkexunit_cta_each_option', $case['conditions']['post_meta'] );
					}
				}

				if ( ! empty( $case['conditions']['options'] ) ) {
					foreach ( $case['conditions']['options'] as $option_name => $option_value ) {
						update_option( $option_name, $option_value );
					}
				}

				if ( ! empty( $case['conditions']['target_url'] ) ) {
					$this->go_to( $case['conditions']['target_url'] );
				}

				$assert_id = isset( $case['assert_id'] ) ? $case['assert_id'] : $target_post_id;
				$actual    = Vk_Call_To_Action::is_cta_id( $assert_id );
				$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
			}
		} finally {
			$this->restore_cta_option( $original_option );
			if ( false === $original_show_onfront ) {
				delete_option( 'show_on_front' );
			} else {
				update_option( 'show_on_front', $original_show_onfront );
			}
			if ( false === $original_page_on_front ) {
				delete_option( 'page_on_front' );
			} else {
				update_option( 'page_on_front', $original_page_on_front );
			}
			if ( false === $original_page_for_posts ) {
				delete_option( 'page_for_posts' );
			} else {
				update_option( 'page_for_posts', $original_page_for_posts );
			}
			foreach ( array_unique( $meta_targets ) as $meta_target_id ) {
				delete_post_meta( $meta_target_id, 'vkexunit_cta_each_option' );
			}
			if ( post_type_exists( 'event' ) ) {
				unregister_post_type( 'event' );
			}
		}
	}

	/**
	 * Test render_cta_content()
	 *
	 * @return void
	 */
	function test_render_cta_content() {
		$test_posts = array();

		// 装飾アイコンの aria-hidden がインライン付与（トグル非依存）である事を確かめるため、
		// アイコンアクセシビリティのフィルターを外した状態で検証する。
		// Verify with the icon accessibility filter removed to confirm the decorative icon's
		// aria-hidden is added inline ( toggle-independent ).
		remove_filter( 'the_content', array( 'VEU_Icon_Accessibility', 'add_aria_hidden_to_fontawesome' ) );
		remove_filter( 'render_block', array( 'VEU_Icon_Accessibility', 'add_aria_hidden_to_fontawesome' ), 10 );

		// テスト用のCTAを作成
		$cta_post                  = array(
			'post_title'   => 'cta_published',
			'post_type'    => 'cta',
			'post_status'  => 'publish',
			'post_content' => 'CTA content',
		);
		$test_posts['cta_post_id'] = wp_insert_post( $cta_post );

		// テスト配列
		$test_array = array(
			'post_content text'        => array(
				'cta_content' => 'cta',
				'expected'    => 'cta',
			),
			'post_content html simple' => array(
				'cta_content' => '<!-- wp:heading --><h2 class="wp-block-heading">テストタイトル</h2><!-- /wp:heading -->',
				'expected'    => '<h2 class="wp-block-heading">テストタイトル</h2>',
			),
			'post_content html middle' => array(
				'cta_content' => '<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"black","layout":{"type":"constrained"}} --><div class="wp-block-group has-black-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"textAlign":"center","className":"vkp-title-short-border\u002d\u002dcenter is-style-vk-heading-plain vk_block-margin-0\u002d\u002dmargin-bottom vk_custom_css","style":{"typography":{"fontSize":"2.2rem","letterSpacing":"2px"}},"textColor":"white"} --><h2 class="wp-block-heading has-text-align-center vkp-title-short-border--center is-style-vk-heading-plain vk_block-margin-0--margin-bottom vk_custom_css has-white-color has-text-color" style="font-size:2.2rem;letter-spacing:2px">テストタイトル</h2><!-- /wp:heading --><!-- wp:vk-blocks/button {"buttonUrl":"https://demo.dev3.biz/architect/recruit/","buttonType":"1","buttonColor":"custom","buttonColorCustom":"white","buttonAlign":"center","blockId":"e6f30732-b8f9-435d-8f9d-27d691e7d303","className":"vkp_button-through-arrow vk_custom_css"} --><div class="wp-block-vk-blocks-button vk_button vk_button-color-custom vk_button-align-center vkp_button-through-arrow vk_custom_css"><a href="https://demo.dev3.biz/architect/recruit/" class="vk_button_link btn has-text-color is-style-outline has-white-color btn-md" role="button" aria-pressed="true" rel="noopener"><div class="vk_button_link_caption"><span class="vk_button_link_txt">ボタン</span></div></a></div><!-- /wp:vk-blocks/button --></div><!-- /wp:group -->',
				'expected'    => '<div class="wp-block-group has-black-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><div class="wp-block-group__inner-container is-layout-constrained wp-block-group-is-layout-constrained"><h2 class="wp-block-heading has-text-align-center vkp-title-short-border--center is-style-vk-heading-plain vk_block-margin-0--margin-bottom vk_custom_css has-white-color has-text-color" style="font-size:2.2rem;letter-spacing:2px">テストタイトル</h2><div class="wp-block-vk-blocks-button vk_button vk_button-color-custom vk_button-align-center vkp_button-through-arrow vk_custom_css"><a href="https://demo.dev3.biz/architect/recruit/" class="vk_button_link btn has-text-color is-style-outline has-white-color btn-md" role="button" rel="noopener"><div class="vk_button_link_caption"><span class="vk_button_link_txt">ボタン</span></div></a></div></div></div>',
			),
			'post_content xss test'    => array(
				// 除去した <script> の中身を残すかは WordPress のバージョンで異なるため、期待値は wp_kses_post() の出力から作る。
				// Whether the text inside the stripped <script> remains differs between WordPress versions, so build the expected value from wp_kses_post().
				'cta_content' => '"><script>alert(0)</script>',
				'expected'    => wp_kses_post( '"><script>alert(0)</script>' ),
			),
			'classic CTA test'         => array(
				'cta_title'   => 'Classic Title',
				'cta_content' => '',
				'post_meta'   => array(
					'vkExUnit_cta_text'        => 'cta',
					'vkExUnit_cta_button_text' => 'Read more',
					'vkExUnit_cta_url'         => 'https://example.com',
				),
				'expected'    => '<section class="veu_cta" id="veu_cta-' . $test_posts['cta_post_id'] . '"><h1 class="cta_title">Classic Title</h1><div class="cta_body"><div class="cta_body_txt image_no">cta</div><div class="cta_body_link"><a href="https://example.com" class="btn btn-primary btn-block btn-lg" target="_blank">Read more</a></div></div><!-- [ /.vkExUnit_cta_body ] --></section>',
			),
			'classic CTA XSS test'     => array(
				'cta_title'   => 'Classic Title',
				'cta_content' => '',
				'post_meta'   => array(
					'vkExUnit_cta_text'        => '"><script>alert(0)</script>',
					'vkExUnit_cta_button_text' => '"><script>alert(0)</script>',
					'vkExUnit_cta_url'         => 'https://example.com',
				),
				'expected'    => '<section class="veu_cta" id="veu_cta-' . $test_posts['cta_post_id'] . '"><h1 class="cta_title">Classic Title</h1><div class="cta_body"><div class="cta_body_txt image_no">' . wp_kses_post( '"><script>alert(0)</script>' ) . '</div><div class="cta_body_link"><a href="https://example.com" class="btn btn-primary btn-block btn-lg" target="_blank">' . wp_kses_post( '"><script>alert(0)</script>' ) . '</a></div></div><!-- [ /.vkExUnit_cta_body ] --></section>',
			),
			// 前後アイコン付きの古典CTA：装飾アイコンの <i> に aria-hidden="true" が付く事を検証する。
			// Classic CTA with before / after icons: verify the decorative icons' <i> get aria-hidden="true".
			'classic CTA icon test'    => array(
				'cta_title'   => 'Classic Title',
				'cta_content' => '',
				'post_meta'   => array(
					'vkExUnit_cta_text'               => 'cta',
					'vkExUnit_cta_button_text'        => 'Read more',
					'vkExUnit_cta_url'                => 'https://example.com',
					'vkExUnit_cta_button_icon_before' => 'fa-solid fa-star',
					'vkExUnit_cta_button_icon_after'  => 'fa-solid fa-arrow-right',
				),
				'expected'    => '<section class="veu_cta" id="veu_cta-' . $test_posts['cta_post_id'] . '"><h1 class="cta_title">Classic Title</h1><div class="cta_body"><div class="cta_body_txt image_no">cta</div><div class="cta_body_link"><a href="https://example.com" class="btn btn-primary btn-block btn-lg" target="_blank"><i class="fa-solid fa-star font_icon" aria-hidden="true"></i> Read more<i class="fa-solid fa-arrow-right font_icon" aria-hidden="true"></i> </a></div></div><!-- [ /.vkExUnit_cta_body ] --></section>',
			),
		);

		print PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		print 'test_render_cta_content' . PHP_EOL;
		print '------------------------------------' . PHP_EOL;
		$content = '';
		foreach ( $test_array as $key => $value ) {
			// $test_posts['cta_post_id'] の投稿の post_content の中身を $value['cta_content'] で上書きする
			$post_args = array(
				'ID'           => $test_posts['cta_post_id'],
				'post_content' => $value['cta_content'],
			);
			if ( ! empty( $value['cta_title'] ) ) {
				$post_args['post_title'] = $value['cta_title'];
			}
			wp_update_post( $post_args );
			if ( ! empty( $value['post_meta'] ) ) {
				foreach ( $value['post_meta'] as $meta_key => $meta_value ) {
					update_post_meta( $test_posts['cta_post_id'], $meta_key, $meta_value );
				}
			}

			$actual = Vk_Call_To_Action::render_cta_content( $test_posts['cta_post_id'] );
			// print 'expected ::' . $value['expected'] . PHP_EOL;
			// print 'actual ::::' . $actual . PHP_EOL;
			// 期待値（wp_kses_post() から作ったもの）自体に <script が残っていない事を確認（期待値の自己検査）。
			// Check the expected value itself ( built from wp_kses_post() ) contains no <script ( self-check of the expected value ).
			$this->assertStringNotContainsString( '<script', $value['expected'], $key );
			$this->assert_html_same( $value['expected'], $actual, $key );
			$this->assertStringNotContainsString( '<script', $actual, $key );
		}
	}

	/**
	 * Test safe_kses_post()
	 *
	 * @return void
	 */
	function test_safe_kses_post() {
		$test_cases = array(
			array(
				'name'     => 'allow google',
				'input'    => '<iframe src="https://www.google.com/maps/embed?pb=!1m18"></iframe>',
				'expected' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18"></iframe>',
			),
			array(
				'name'     => 'allow iframe youtube',
				'input'    => '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
				'expected' => '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
			),
			array(
				'name'     => 'allow iframe openstreetmap',
				'input'    => '<iframe src="https://www.openstreetmap.org/export/embed.html"></iframe>',
				'expected' => '<iframe src="https://www.openstreetmap.org/export/embed.html"></iframe>',
			),
			array(
				'name'     => 'allow iframe vimeo',
				'input'    => '<iframe src="https://player.vimeo.com/video/123456789"></iframe>',
				'expected' => '<iframe src="https://player.vimeo.com/video/123456789"></iframe>',
			),
			array(
				'name'     => 'escape iframe',
				'input'    => '<iframe src="https://www.vektor-inc.co.jp/"></iframe>',
				'expected' => '',
			),
			array(
				'name'     => 'class and style',
				'input'    => '<div class="class-name" style="margin-bottom:3rem; background-image: url(http://localhost:8888/image.jpg);">CTA</div>',
				'expected' => '<div class="class-name" style="margin-bottom:3rem; background-image: url(http://localhost:8888/image.jpg);">CTA</div>',
			),
			array(
				'name'     => 'allow style tag',
				'input'    => '<div>CTA</div><style>.target-class { background-image: url(http://localhost:8888/image.jpg);}</style>',
				'expected' => '<div>CTA</div><style>.target-class { background-image: url(http://localhost:8888/image.jpg);}</style>',
			),
			array(
				'name'     => 'allow style tag with media query',
				'input'    => '<div>CTA</div><style>@media screen and (max-width: 575.98px) {.target-class {
			background-image: url(http://localhost:8888/image.jpg);
			background-position: 50% 50%!important;}}</style>',
				'expected' => '<div>CTA</div><style>@media screen and (max-width: 575.98px) {.target-class {
			background-image: url(http://localhost:8888/image.jpg);
			background-position: 50% 50%!important;}}</style>',
			),
			array(
				'name'     => 'allow mark tag with class and style',
				'input'    => '<mark class="has-inline-color" style="background-color: yellow;">Highlight</mark>',
				'expected' => '<mark class="has-inline-color" style="background-color: yellow;">Highlight</mark>',
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = Vk_Call_To_Action::safe_kses_post( $case['input'] );
			$this->assertEquals( $case['expected'], $actual, $case['name'] );
		}
	}
}
