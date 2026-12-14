<?php // phpcs:ignore

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'VK_Post_Type_Manager' ) ) {

	/**
	 * Post Type Manager
	 */
	class VK_Post_Type_Manager {
		/**
		 * Transient key prefix for validation errors.
		 *
		 * @var string
		 */
		private static $validation_error_transient_prefix = 'veu_ptm_validation_errors_';

		/**
		 * Transient key prefix for validation draft values.
		 *
		 * @var string
		 */
		private static $validation_draft_transient_prefix = 'veu_ptm_validation_draft_';

		/**
		 * Get transient key for validation errors.
		 *
		 * @param int $post_id Post ID.
		 * @return string
		 */
		private static function get_validation_error_transient_key( $post_id ) {
			return self::$validation_error_transient_prefix . get_current_user_id() . '_' . intval( $post_id );
		}

		/**
		 * Get transient key for validation draft values.
		 *
		 * @param int $post_id Post ID.
		 * @return string
		 */
		private static function get_validation_draft_transient_key( $post_id ) {
			return self::$validation_draft_transient_prefix . get_current_user_id() . '_' . intval( $post_id );
		}

		/**
		 * Sanitize taxonomy payload from POST for saving/drafting.
		 *
		 * @param mixed $raw            Raw taxonomy payload (usually $_POST['veu_taxonomy']).
		 * @param int   $taxonomy_count Number of taxonomy rows.
		 * @return array Sanitized taxonomy payload.
		 */
		private static function sanitize_taxonomy_payload( $raw, $taxonomy_count ) {
			if ( empty( $raw ) || ! is_array( $raw ) ) {
				return array();
			}

			$taxonomy = $raw;
			for ( $i = 1; $i <= $taxonomy_count; $i++ ) {
				if ( ! isset( $taxonomy[ $i ] ) || ! is_array( $taxonomy[ $i ] ) ) {
					$taxonomy[ $i ] = array();
				}

				$taxonomy[ $i ]['slug']  = ! empty( $taxonomy[ $i ]['slug'] ) ? sanitize_key( wp_strip_all_tags( $taxonomy[ $i ]['slug'] ) ) : '';
				$taxonomy[ $i ]['label'] = ! empty( $taxonomy[ $i ]['label'] ) ? sanitize_text_field( wp_strip_all_tags( $taxonomy[ $i ]['label'] ) ) : '';

				$taxonomy[ $i ]['tag'] = ! empty( $taxonomy[ $i ]['tag'] ) ? sanitize_text_field( $taxonomy[ $i ]['tag'] ) : '';

				$taxonomy[ $i ]['rest_api'] = ! empty( $taxonomy[ $i ]['rest_api'] ) ? sanitize_text_field( $taxonomy[ $i ]['rest_api'] ) : '';
				if ( 'true' !== $taxonomy[ $i ]['rest_api'] && 'false' !== $taxonomy[ $i ]['rest_api'] ) {
					$taxonomy[ $i ]['rest_api'] = '';
				}
			}

			return $taxonomy;
		}

		/**
		 * カスタム投稿タイプ制御用投稿タイプを追加
		 *
		 * @return void
		 */
		public static function add_post_type_post_type_manage() {
			register_post_type(
				'post_type_manage', // カスタム投稿タイプのスラッグ.
				array(
					'labels'          => array(
						'name'          => __( 'Custom Post Type Setting', 'vk-all-in-one-expansion-unit' ),
						'singular_name' => __( 'Custom Post Type Setting', 'vk-all-in-one-expansion-unit' ),
					),
					'public'          => false,
					'show_ui'         => true,
					'show_in_menu'    => true,
					'menu_position'   => 100,
					'capability_type' => array( 'post_type_manage', 'post_type_manages' ),
					'map_meta_cap'    => true,
					'has_archive'     => false,
					'menu_icon'       => 'dashicons-admin-generic',
					'supports'        => array( 'title' ),
					'is_embeddable'   => false,
				)
			);
		}

		/**
		 * 編集権限を追加
		 * post_type_manage の編集権限を追加
		 *
		 * @return void
		 */
		public static function add_cap_post_type_manage() {
			$role           = get_role( 'administrator' );
			$post_type_name = 'post_type_manage';
			// administrator ロールが存在しない環境では get_role() が null を返すため、null に対するメソッド呼び出し（致命的エラー）を防ぐ。
			// get_role() returns null when the administrator role is absent, so guard against a fatal "call to a member function on null".
			if ( ! $role instanceof WP_Role ) {
				return;
			}
			$role->add_cap( 'add_' . $post_type_name );
			$role->add_cap( 'add_' . $post_type_name . 's' );
			$role->add_cap( 'edit_' . $post_type_name );
			$role->add_cap( 'edit_' . $post_type_name . 's' );
			$role->add_cap( 'edit_published_' . $post_type_name . 's' );
			$role->add_cap( 'edit_others_' . $post_type_name . 's' );
			$role->add_cap( 'delete_' . $post_type_name );
			$role->add_cap( 'delete_' . $post_type_name . 's' );
			$role->add_cap( 'delete_private_' . $post_type_name . 's' );
			$role->add_cap( 'delete_others_' . $post_type_name . 's' );
			$role->add_cap( 'delete_published_' . $post_type_name . 's' );
			$role->add_cap( 'publish_' . $post_type_name . 's' );
			$role->add_cap( 'publish_others_' . $post_type_name . 's' );
		}

		/**
		 * ヘルプ通知
		 *
		 * @return string
		 */
		public static function add_post_type_get_help_notice() {

			$dismiss_url = esc_url(
				wp_nonce_url(
					add_query_arg( 'vk-all-in-one-expansion-unit-dismiss', 'dismiss_admin_notice' ),
					'vk-all-in-one-expansion-unit-dismiss-' . get_current_user_id()
				)
			);

			// ヘルプ通知のHTMLを生成して返す.
			return wp_kses_post(
				'<div class="notice notice-info is-dismissible">
					<p style="margin-top: 10px;"><strong>' . __( 'Help and Documentation', 'vk-all-in-one-expansion-unit' ) . ':</strong> ' . __( 'Learn more about custom post type settings by visiting the following resources:', 'vk-all-in-one-expansion-unit' ) . '</p>
					<ul style="list-style-type: disc; margin-top: 0; margin-left: 20px;">
						<li><a href="https://ex-unit.nagoya/ja/about/custom_post_type_manager" target="_blank">' . __( 'ExUnit Site: Custom Post Type Manager', 'vk-all-in-one-expansion-unit' ) . '</a></li>
						<li><a href="https://training.vektor-inc.co.jp/courses/x-t9-custom-post-type/" target="_blank">' . __( 'Vektor Training: X-T9 Setup Guide for Custom Post Types', 'vk-all-in-one-expansion-unit' ) . '</a></li>
						<li><a href="https://training.vektor-inc.co.jp/courses/lightning-basic-settings/lessons/lightning-custom-post-type-lightning/" target="_blank">' . __( 'Vektor Training: Lightning Basic Settings for Custom Post Types', 'vk-all-in-one-expansion-unit' ) . '</a></li>
					</ul>
					<p><a href="' . $dismiss_url . '" target="_parent">' . esc_html__( 'Dismiss this notice', 'vk-all-in-one-expansion-unit' ) . '</a></p>
				</div>'
			);
		}

		/**
		 * Check if the help notice should be displayed on the current page.
		 *
		 * @return bool
		 */
		public static function is_display_help_notice() {
			global $pagenow;

			if ( 'ja' !== get_locale() ) {
				return false;
			}

			// 特定のページのみ通知を表示する.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Viewing screen state only.
			if ( 'edit.php' === $pagenow && isset( $_GET['post_type'] ) && 'post_type_manage' === $_GET['post_type'] ) {
				// ユーザーが通知を無視したフラグが保存されているかどうかを確認.
				if ( ! get_user_meta( get_current_user_id(), 'vk-all-in-one-expansion-unit_dismissed_notice', true ) ) {
					return true;
				}
			}
		}

		/**
		 * Display help notice on specific page
		 *
		 * @return void
		 */
		public static function display_help_notice() {

			if ( self::is_display_help_notice() ) {
				echo wp_kses_post( self::add_post_type_get_help_notice() );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified below.
			if ( isset( $_GET['vk-all-in-one-expansion-unit-dismiss'] ) && 'dismiss_admin_notice' === $_GET['vk-all-in-one-expansion-unit-dismiss'] ) {
				check_admin_referer( 'vk-all-in-one-expansion-unit-dismiss-' . get_current_user_id() );
				update_user_meta( get_current_user_id(), 'vk-all-in-one-expansion-unit_dismissed_notice', true );
			}
		}

		/*******************************************
		 * カスタムフィールドの meta box を作成.
		 */
		public static function add_meta_box() {
			add_meta_box( 'meta_box_post_type_manage', __( 'Custom Post Type Setting', 'vk-all-in-one-expansion-unit' ), array( __CLASS__, 'add_meta_box_action' ), 'post_type_manage', 'normal', 'high', array( '__back_compat_meta_box' => false ) );
		}

		/**
		 * Add meta box action
		 *
		 * @return void
		 */
		public static function add_meta_box_action() {

			global $post;

			// バリデーションエラー時は、入力内容を一時的に復元できるようにする.
			$draft_values = get_transient( self::get_validation_draft_transient_key( $post->ID ) );
			if ( ! is_array( $draft_values ) ) {
				$draft_values = array();
			}

			$get_draft_or_meta = function ( $key, $default_meta_key = '' ) use ( $draft_values, $post ) {
				if ( array_key_exists( $key, $draft_values ) ) {
					return $draft_values[ $key ];
				}
				if ( $default_meta_key ) {
					return get_post_meta( $post->ID, $default_meta_key, true );
				}
				return '';
			};

			// CSRF対策の設定（フォームにhiddenフィールドとして追加するためのnonceを「'noncename__post_type_manager」として設定）.
			// アクション名は save_cf_value() の wp_verify_nonce() と同じ固定文字列にすること.
			// 時刻で変わる値をアクション名にすると、発行から 12 時間の区切りを跨いだ保存が通らなくなる.
			wp_nonce_field( 'vk_post_type_manager', 'noncename__post_type_manager' );

			// 通知メッセージを取得して表示.
			echo wp_kses_post( self::add_post_type_get_help_notice() );

			?>
			<style type="text/css">
			table.table { border-collapse: collapse; border-spacing: 0;width:100%; }
			table.table th,
			table.table td{ padding:0.5em 0.8em; }
			table.table th { background-color: #f5f5f5; }
			table.table-border,
			table.table-border th,
			table.table-border td { border:1px solid #e5e5e5; }
			</style>
			<?php

			/*******************************************
			 * Post Type ID
			 */
			echo '<h4>' . esc_html__( 'Post Type ID(Required)', 'vk-all-in-one-expansion-unit' ) . '</h4>';
			echo '<p>' . esc_html__( 'Please enter a string of up to 20 characters consisting of half-width lowercase alphanumeric characters, half-width hyphens, and half-width underscores.', 'vk-all-in-one-expansion-unit' ) . '</p>';
			$post_type_id_value = $get_draft_or_meta( 'veu_post_type_id', 'veu_post_type_id' );
			echo '<input class="form-control" type="text" id="veu_post_type_id" name="veu_post_type_id" value="' . esc_attr( mb_strimwidth( mb_convert_kana( mb_strtolower( $post_type_id_value ), 'a' ), 0, 20, '', 'UTF-8' ) ) . '" size="30">';
			echo '<hr>';

			$post_type_items_array = array(
				'title'         => __( 'title', 'vk-all-in-one-expansion-unit' ),
				'editor'        => __( 'editor', 'vk-all-in-one-expansion-unit' ),
				'author'        => __( 'author', 'vk-all-in-one-expansion-unit' ),
				'thumbnail'     => __( 'thumbnail', 'vk-all-in-one-expansion-unit' ),
				'excerpt'       => __( 'excerpt', 'vk-all-in-one-expansion-unit' ),
				'comments'      => __( 'comments', 'vk-all-in-one-expansion-unit' ),
				'revisions'     => __( 'revisions', 'vk-all-in-one-expansion-unit' ),
				'custom-fields' => __( 'custom-fields', 'vk-all-in-one-expansion-unit' ),
			);

			/*******************************************
			 * Supports(Required)
			 */
			echo '<h4>' . esc_html__( 'Supports(Required)', 'vk-all-in-one-expansion-unit' ) . '</h4>';
			$post_type_items_value = $get_draft_or_meta( 'veu_post_type_items', 'veu_post_type_items' );
			if ( ! is_array( $post_type_items_value ) ) {
				$post_type_items_value = array();
			}

			echo '<ul>';
			foreach ( $post_type_items_array as $key => $label ) {
				// custom-fields は ExUnit の各種設定（noindex / CSS / CTA 等）保存に必須のため強制有効化する.
				// custom-fields is force-enabled because it is required to save ExUnit settings (noindex / CSS / CTA, etc.).
				// See issue #1322.
				if ( 'custom-fields' === $key ) {
					echo '<li>';
					echo '<span class="dashicons dashicons-yes" aria-hidden="true"></span> ';
					echo esc_html( $label );
					echo ' <small>(' . esc_html__( 'Always enabled', 'vk-all-in-one-expansion-unit' ) . ')</small>';
					// 強制保存用の hidden を併置（保存処理側でも上書きしているが UI からも値が POST されるようにする）.
					// Hidden input ensures the value is POSTed even though the save handler also enforces it.
					echo '<input type="hidden" name="veu_post_type_items[custom-fields]" value="true">';
					echo '</li>';
					continue;
				}

				$checked = ( isset( $post_type_items_value[ $key ] ) && $post_type_items_value[ $key ] ) ? ' checked' : '';
				echo '<li><label><input type="checkbox" id="veu_post_type_items[' . esc_attr( $key ) . ']" name="veu_post_type_items[' . esc_attr( $key ) . ']" value="true"' . esc_attr( $checked ) . '> ' . esc_html( $label ) . '</label></li>';
			}
			echo '</ul>';

			// custom-fields 強制有効化に関する注記.
			// Notice about forced custom-fields support.
			echo '<p class="description">' . esc_html__( '"custom-fields" is always enabled to save ExUnit settings (noindex / CSS / CTA, etc.).', 'vk-all-in-one-expansion-unit' ) . '</p>';

			echo '<hr>';

			/*******************************************
			 * Menu position
			 */
			echo '<h4>' . esc_html__( 'Menu position(optional)', 'vk-all-in-one-expansion-unit' ) . '</h4>';
			echo '<p>' . esc_html__( 'Please enter a number.', 'vk-all-in-one-expansion-unit' ) . '</p>';
			$menu_position_value = $get_draft_or_meta( 'veu_menu_position', 'veu_menu_position' );
			echo '<input class="form-control" type="text" id="veu_menu_position" name="veu_menu_position" value="' . esc_attr( $menu_position_value ) . '" size="30">';

			echo '<hr>';

			/*******************************************
			 * Menu Icon
			 */
			echo '<h4>' . esc_html__( 'Menu Icon(Optional)', 'vk-all-in-one-expansion-unit' ) . '</h4>';
			echo '<p>' . esc_html__( 'Select an icon from the images below, or enter a custom Dashicon class.', 'vk-all-in-one-expansion-unit' ) . '</p>';

			echo '<div style="margin-bottom: 1rem;">';
			$icons = array(
				'dashicons-admin-post',
				'dashicons-admin-site',
				'dashicons-admin-users',
				'dashicons-admin-media',
				'dashicons-admin-comments',
				'dashicons-admin-appearance',
				'dashicons-welcome-write-blog',
				'dashicons-dashboard',
				'dashicons-admin-plugins',
				'dashicons-admin-settings',
				'dashicons-admin-network',
				'dashicons-admin-home',
				'dashicons-admin-generic',
				'dashicons-admin-collapse',
			);

			foreach ( $icons as $icon ) {
				echo '<button type="button" class="button" style="margin-right: 10px; margin-bottom: 10px; width: 40px; height: 40px; padding: 5px;" onclick="updateIconSelection(\'' . esc_attr( $icon ) . '\');">';
				echo '<span class="dashicons ' . esc_attr( $icon ) . '" style="font-size: 20px; vertical-align: sub;"></span>';
				echo '</button>';
			}

			echo '<div>';
			$menu_icon_value = $get_draft_or_meta( 'veu_menu_icon', 'veu_menu_icon' );
			echo '<input type="text" id="veu_menu_icon" name="veu_menu_icon" value="' . esc_attr( $menu_icon_value ) . '" style="margin-right: 10px;" size="30">';
			echo '<a href="https://developer.wordpress.org/resource/dashicons/" class="button" target="_blank">' . esc_html__( 'Dashicons Library', 'vk-all-in-one-expansion-unit' ) . '</a>';
			echo '</div>';

			echo '</div>';

			echo '<hr>';

			// JavaScript to update icon selection and validate input.
			echo '
			<script>
				function updateIconSelection(icon) {
					document.getElementById("veu_menu_icon").value = icon;
				}

				document.addEventListener("DOMContentLoaded", function () {
					var inputField = document.getElementById("veu_menu_icon");
					
					// `change` イベントを使用して、フォーカスが外れたときにチェックする.
					inputField.addEventListener("change", function() {
						// SVGデータURI、\'none\'、または\'dashicons-\'で始まる値を許可.
						if (!this.value.startsWith("dashicons-") && !this.value.startsWith("data:image/svg+xml;base64,") && this.value !== \'none\') {
							alert("' . esc_js( __( 'Please enter a valid input. You can enter a Dashicon class, a base64-encoded SVG, or \'none\' to leave it blank for CSS customization.', 'vk-all-in-one-expansion-unit' ) ) . '");
							this.value = ""; // 不正な入力をクリア
						}
					});
				});
			</script>';

			/*******************************************
			 * Export to Rest api
			 */
			echo '<h4>' . esc_html__( 'Corresponds to the block editor (optional)', 'vk-all-in-one-expansion-unit' ) . '</h4>';

			// 現在保存されているカスタムフィールドの値を取得.
			$export_to_api_value = $get_draft_or_meta( 'veu_post_type_export_to_api', 'veu_post_type_export_to_api' );
			if ( 'false' !== $export_to_api_value && 'true' !== $export_to_api_value ) {
				$export_to_api_value = 'true';
			}

			echo '<label><input type="radio" id="veu_post_type_export_to_api" name="veu_post_type_export_to_api" value="true"' . checked( $export_to_api_value, 'true', false ) . '> ' . esc_html__( 'Corresponds to the block editor ( Export to REST API / optional )', 'vk-all-in-one-expansion-unit' ) . '</label>';
			echo '<br />';
			echo '<label><input type="radio" id="veu_post_type_export_to_api" name="veu_post_type_export_to_api" value="false"' . checked( $export_to_api_value, 'false', false ) . '> ' . esc_html__( 'Does not correspond to the block editor', 'vk-all-in-one-expansion-unit' ) . '</label>';

			echo '<p>' . esc_html__( 'If you want to use the block editor that, you have to use the REST API.', 'vk-all-in-one-expansion-unit' ) . '</p>';
			echo '<hr>';

			/*******************************************
			 * Embed Settings
			 */
			// WordPress 6.8以上の場合のみ表示.
			$wp_version = get_bloginfo( 'version' );
			if ( version_compare( $wp_version, '6.8', '>=' ) ) {
				echo '<h4>' . esc_html__( 'Embed Settings (Optional)', 'vk-all-in-one-expansion-unit' ) . '</h4>';

				$is_embeddable = $get_draft_or_meta( 'veu_is_embeddable', 'veu_is_embeddable' );
				$checked       = ( 'false' === $is_embeddable ) ? ' checked' : '';

				echo '<label><input type="checkbox" id="veu_is_embeddable" name="veu_is_embeddable" value="true"' . esc_attr( $checked ) . '> ' . esc_html( __( 'Disable embedding from external sites (oEmbed)', 'vk-all-in-one-expansion-unit' ) ) . '</label>';
				echo '<p>' . esc_html__( 'When checked, this post type will not be embeddable from external sites. This prevents blog card-like embedding when the URL is shared on other sites. Useful for creating post types that you want to prevent from being visible externally.', 'vk-all-in-one-expansion-unit' ) . '</p>';

				echo '<hr>';
			}

			/**
			 * Enable / Disable Rewrite.
			 * パーマリンクのリライトを有効にするかどうか.
			 */
			echo '<h4>' . esc_html__( 'Rewrite permalink (optional)', 'vk-all-in-one-expansion-unit' ) . '</h4>';

			$post_type_rewrite_value = $get_draft_or_meta( 'veu_post_type_rewrite', 'veu_post_type_rewrite' );
			// post_type_rewrite_value の値が with_front_false だった場合はチェックを入れる.
			$checked = ( 'with_front_false' === $post_type_rewrite_value ) ? ' checked' : '';

			echo '<label><input type="checkbox" id="veu_post_type_rewrite" name="veu_post_type_rewrite" value="with_front_false"' . esc_attr( $checked ) . '> ' . esc_html( __( 'Disable the permalink settings specified in Custom Structure.（ Set with_front to false ）', 'vk-all-in-one-expansion-unit' ) ) . '</label>';

			echo '<p>';
			echo wp_kses_post(
				sprintf(
					/* translators: %1$s: URL to the Permalink Settings screen. */
					__( 'For example, if "news/%%postname%%/" is set in the Custom Structure of the <a href="%1$s" target="_blank">Permalink Settings</a>, the URL for the custom post type "event" will also include "news", resulting in a URL like https://xxxx.xxx/news/event/%%postname%%/.', 'vk-all-in-one-expansion-unit' ),
					esc_url( admin_url( 'options-permalink.php' ) )
				)
			);
			echo '<br>';
			echo esc_html__( 'By setting with_front to false, you can ensure the URL is formatted as https://xxxx.xxx/event/%postname%/ without being affected by the Custom Structure settings.', 'vk-all-in-one-expansion-unit' );
			echo '<br>';
			echo esc_html__( 'It is not affected if you do not add strings like "news" to the Custom Structure.', 'vk-all-in-one-expansion-unit' );
			echo '</p>';
			echo '<hr>';

			/*******************************************
			 * Custom taxonomies
			 */
			echo '<h4>' . esc_html__( 'Custom taxonomies(optional)', 'vk-all-in-one-expansion-unit' ) . '</h4>';

			echo '<p>';
			echo esc_html__( 'Custom taxonomy is like a category in post.', 'vk-all-in-one-expansion-unit' ) . '<br />';
			echo esc_html__( 'However, it refers to the "category" itself, not to the "item" of the category.', 'vk-all-in-one-expansion-unit' ) . '<br />';
			echo esc_html__( 'For example, if you create a post type "construction result", Custom taxonomy will be "construction type", "construction area", etc.', 'vk-all-in-one-expansion-unit' ) . '<br />';
			echo esc_html__( 'You can use a taxonomy used by other post types. However, changing settings like hierarchy or REST API support will affect all.', 'vk-all-in-one-expansion-unit' );
			echo '</p>';

			echo '<table class="table table-border">';

			// カスタム分類の情報は カスタムフィールドの veu_taxonomy に連想配列で格納している.
			$taxonomy = $get_draft_or_meta( 'veu_taxonomy', 'veu_taxonomy' );
			if ( ! is_array( $taxonomy ) ) {
				$taxonomy = array();
			}

			$taxonomy_count = apply_filters( 'veu_post_type_taxonomies', 5 );
			for ( $i = 1; $i <= $taxonomy_count; $i++ ) {
				$slug     = ( isset( $taxonomy[ $i ]['slug'] ) ) ? $taxonomy[ $i ]['slug'] : '';
				$label    = ( isset( $taxonomy[ $i ]['label'] ) ) ? $taxonomy[ $i ]['label'] : '';
				$tag      = ( isset( $taxonomy[ $i ]['tag'] ) ) ? $taxonomy[ $i ]['tag'] : '';
				$rest_api = ( isset( $taxonomy[ $i ]['rest_api'] ) ) ? $taxonomy[ $i ]['rest_api'] : '';

				// グローバル設定があるかチェック.
				if ( ! empty( $slug ) ) {
					$global_settings = self::get_global_taxonomy_settings( $slug );
					if ( $global_settings ) {
						$tag      = $global_settings['tag'];
						$rest_api = $global_settings['rest_api'];
					}
				}

				echo '<tr>';

				echo '<th rowspan="4">' . esc_attr( $i ) . '</th>';

				// slug.
				echo '<td>' . esc_html__( 'Custon taxonomy name (slug)', 'vk-all-in-one-expansion-unit' ) . '</td>';
				echo '<td><input type="text" id="veu_taxonomy[' . esc_attr( $i ) . '][slug]" name="veu_taxonomy[' . esc_attr( $i ) . '][slug]" value="' . esc_attr( $slug ) . '" size="20">';
				echo '<div>' . esc_html__( '* Please enter a string consisting of half-width lowercase alphanumeric characters, half-width hyphens, and half-width underscores.', 'vk-all-in-one-expansion-unit' ) . '</div>';
				if ( ! empty( $slug ) && self::is_taxonomy_shared( $slug, $post->ID ) ) {
					$shared_message = self::get_taxonomy_shared_info( $slug, $post->ID, 'message' );
					echo '<div style="color: #0073aa; font-size: 12px; margin-top: 5px; line-height: 1.4;">' . wp_kses_post( $shared_message ) . '</div>';
				}
				echo '</td>';

				// 表示名.
				echo '<tr>';
				echo '<td>' . esc_html__( 'Custon taxonomy label', 'vk-all-in-one-expansion-unit' ) . '</td>';
				echo '<td><input type="text" id="veu_taxonomy[' . esc_attr( $i ) . '][label]" name="veu_taxonomy[' . esc_attr( $i ) . '][label]" value="' . esc_attr( $label ) . '" size="20"></td>';
				echo '</tr>';

				// tag.
				echo '<tr>';
				$checked = ( isset( $taxonomy[ $i ]['tag'] ) && $taxonomy[ $i ]['tag'] ) ? ' checked' : '';
				echo '<td>' . esc_html__( 'Hierarchy', 'vk-all-in-one-expansion-unit' ) . '</td>';
				echo '<td><label><input type="checkbox" id="veu_taxonomy[' . esc_attr( $i ) . '][tag]" name="veu_taxonomy[' . esc_attr( $i ) . '][tag]" value="true"' . esc_attr( $checked ) . '> ' . esc_html__( 'Make it a tag (do not hierarchize)', 'vk-all-in-one-expansion-unit' ) . '</label></td>';
				echo '</tr>';

				// REST API.
				echo '<tr>';

				// チェックが元々入ってるかどうか.
				// 過去の仕様ではデフォルトで REST API はチェック無しだった.
				// しかし、一般的にブロックエディタ対応にする方が需要が高いため、デフォルトで true になるように変更した。
				// そのため、そのため、設定画面においては true で保存されていない場合は true にして返す.
				if ( isset( $taxonomy[ $i ]['rest_api'] ) ) {
					$checked = $taxonomy[ $i ]['rest_api'];
				}
				if ( 'false' !== $checked && 'true' !== $checked ) {
					$checked = 'true';
				}

				echo '<td>' . esc_html__( 'Corresponds to the block editor', 'vk-all-in-one-expansion-unit' ) . '</td>';
				echo '<td>';
				echo '<label><input type="radio" id="veu_taxonomy[' . esc_attr( $i ) . '][rest_api]" name="veu_taxonomy[' . esc_attr( $i ) . '][rest_api]" value="true"' . checked( $checked, 'true', false ) . '> ' . esc_html__( 'Corresponds to the block editor ( Export to REST API / optional )', 'vk-all-in-one-expansion-unit' ) . '</label>';
				echo '<br />';
				echo '<br />';
				echo '<label><input type="radio" id="veu_taxonomy[' . esc_attr( $i ) . '][rest_api]" name="veu_taxonomy[' . esc_attr( $i ) . '][rest_api]" value="false"' . checked( $checked, 'false', false ) . '> ' . esc_html__( 'Does not correspond to the block editor', 'vk-all-in-one-expansion-unit' ) . '</label>';
				echo '</td>';
				echo '</tr>';
			}
			echo '</table>';

			// カスタム分類の共通設定管理用JavaScript.
			echo '<script>
				// グローバルスコープで関数を定義
				window.importSettings = function(index, settingsAttr) {
					if (!settingsAttr) return;
					
					try {
						var settings = JSON.parse(decodeURIComponent(settingsAttr));
						
						// ラベルを設定
						var labelField = document.getElementById("veu_taxonomy[" + index + "][label]");
						if (labelField) {
							labelField.value = settings.label;
						}

						// タグ設定を更新
						var tagField = document.getElementById("veu_taxonomy[" + index + "][tag]");
						if (tagField) {
							tagField.checked = settings.tag === "true";
						}

						// REST API設定を更新
						var restApiInputs = document.querySelectorAll("input[name=\'veu_taxonomy[" + index + "][rest_api]\']");
						restApiInputs.forEach(function(input) {
							input.checked = input.value === settings.rest_api;
						});
					} catch (e) {
						console.error("設定のインポートに失敗しました:", e);
					}
				};

				document.addEventListener("DOMContentLoaded", function() {
					var globalSettings = ' . wp_json_encode( get_option( 'veu_global_taxonomy_settings', array() ) ) . ';
					var currentPostId = ' . intval( $post->ID ) . ';
					var ajaxUrl = "' . esc_url( admin_url( 'admin-ajax.php' ) ) . '";
					var nonce = "' . esc_js( wp_create_nonce( 'check_taxonomy_shared' ) ) . '";
					
					// スラッグフィールドの処理
					for (var i = 1; i <= ' . intval( $taxonomy_count ) . '; i++) {
						(function(index) {
							var slugField = document.getElementById("veu_taxonomy[" + index + "][slug]");
							if (!slugField) return;
							
							slugField.addEventListener("blur", function() {
								var slug = this.value.trim();
								var container = this.parentNode;
								
								if (!slug) {
									toggleNotice(container, false);
									return;
								}
								
								// AJAX でチェック
								fetch(ajaxUrl, {
									method: "POST",
									headers: {"Content-Type": "application/x-www-form-urlencoded"},
									body: "action=check_taxonomy_shared&taxonomy_slug=" + encodeURIComponent(slug) + 
										  "&current_post_id=" + currentPostId + "&nonce=" + nonce
								})
								.then(response => response.json())
								.then(data => {
									if (data.success && data.data.is_shared) {
										var settings = data.data.existing_settings;
										var settingsAttr = encodeURIComponent(JSON.stringify(settings));
										var importMessage = data.data.message + 
											\'<div style="margin-top: 10px;">\' +
											\'<button type="button" class="button" data-settings="\' + settingsAttr + \'" data-index="\' + index + \'" onclick="importSettings(this.dataset.index, this.dataset.settings)">\' + 
											\'' . esc_js( __( 'Import existing settings', 'vk-all-in-one-expansion-unit' ) ) . '\' +
											\'</button>\' +
											\'</div>\';
										toggleNotice(container, true, importMessage);
									} else {
										toggleNotice(container, false);
									}
								});
							});
						})(i);
					}
				});

				// 通知を表示/削除する関数
				function toggleNotice(container, show, message) {
					var notice = container.querySelector(".taxonomy-shared-notice");
					if (notice) notice.remove();
					
					if (show && message) {
						var newNotice = document.createElement("div");
						newNotice.className = "taxonomy-shared-notice";
						newNotice.style.cssText = "color: #0073aa; font-size: 12px; margin-top: 5px; line-height: 1.4;";
						newNotice.innerHTML = message;
						container.appendChild(newNotice);
					}
				}
			</script>';

			// 復元用の一時データは表示後に削除.
			if ( ! empty( $draft_values ) ) {
				delete_transient( self::get_validation_draft_transient_key( $post->ID ) );
			}
		}

		/***
		 * 入力されたカスタムフィールドの値の保存
		 *
		 * @param string $post_id : post id.
		 */
		public static function save_cf_value( $post_id ) {
			global $post;

			// 対象は post_type_manage のみ.
			if ( get_post_type( $post_id ) !== 'post_type_manage' ) {
				return $post_id;
			}

			// 設定したnonce を取得（CSRF対策）.
			$noncename__post_type_manager = isset( $_POST['noncename__post_type_manager'] ) ? sanitize_text_field( wp_unslash( $_POST['noncename__post_type_manager'] ) ) : '';

			// nonce を確認し、値が書き換えられていれば、何もしない（CSRF対策）.
			if ( ! wp_verify_nonce( $noncename__post_type_manager, 'vk_post_type_manager' ) ) {
				return $post_id;
			}

			// 自動保存ルーチンかどうかチェック。そうだった場合は何もしない（記事の自動保存処理として呼び出された場合の対策）.
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return $post_id;
			}

			// 権限の確認（この投稿を編集できるユーザーだけが保存できる）.
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return $post_id;
			}

			$taxonomy_count = apply_filters( 'veu_post_type_taxonomies', 5 );

			$post_type_id_raw = isset( $_POST['veu_post_type_id'] ) ? wp_unslash( $_POST['veu_post_type_id'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$post_type_id     = substr( sanitize_key( $post_type_id_raw ), 0, 20 );

			$post_type_items_raw = isset( $_POST['veu_post_type_items'] ) ? (array) wp_unslash( $_POST['veu_post_type_items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$post_type_items     = array();
			foreach ( $post_type_items_raw as $key => $value ) {
				$key = sanitize_key( $key );
				if ( '' !== $key ) {
					$post_type_items[ $key ] = 'true';
				}
			}

			// custom-fields は ExUnit の各種設定（noindex / CSS / CTA 等）保存に必須のため強制注入する.
			// Force-enable custom-fields support to ensure ExUnit settings (noindex / CSS / CTA, etc.) can be saved.
			// See issue #1322.
			$post_type_items['custom-fields'] = 'true';

			$menu_posttion = isset( $_POST['veu_menu_position'] ) ? sanitize_text_field( wp_unslash( $_POST['veu_menu_position'] ) ) : '';
			$menu_icon     = isset( $_POST['veu_menu_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['veu_menu_icon'] ) ) : '';

			$post_type_export_to_api = isset( $_POST['veu_post_type_export_to_api'] ) ? sanitize_text_field( wp_unslash( $_POST['veu_post_type_export_to_api'] ) ) : '';
			if ( 'true' !== $post_type_export_to_api && 'false' !== $post_type_export_to_api ) {
				$post_type_export_to_api = '';
			}

			$post_type_rewrite = isset( $_POST['veu_post_type_rewrite'] ) ? sanitize_text_field( wp_unslash( $_POST['veu_post_type_rewrite'] ) ) : '';
			if ( 'with_front_false' !== $post_type_rewrite ) {
				$post_type_rewrite = '';
			}

			$taxonomy_raw = isset( $_POST['veu_taxonomy'] ) ? wp_unslash( $_POST['veu_taxonomy'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			$taxonomy      = array();
			$is_embeddable = isset( $_POST['veu_is_embeddable'] ) ? 'false' : 'true';

			// 必須項目バリデーション.
			// custom-fields は常に強制注入されるため、Supports の空チェックは不要（issue #1322）.
			// custom-fields is always force-injected, so the Supports empty check is unnecessary (issue #1322).
			$validation_errors = array();
			if ( empty( $post_type_id ) ) {
				$validation_errors[] = __( 'Post Type ID (Required): please enter a value.', 'vk-all-in-one-expansion-unit' );
			}

			// 復元用に入力値を一時保存（バリデーションエラー時にフォームへ反映）.
			$draft_to_save                 = array(
				'veu_post_type_id'            => $post_type_id,
				'veu_post_type_items'         => $post_type_items,
				'veu_menu_position'           => $menu_posttion,
				'veu_menu_icon'               => $menu_icon,
				'veu_post_type_export_to_api' => $post_type_export_to_api,
				'veu_post_type_rewrite'       => $post_type_rewrite,
				'veu_is_embeddable'           => $is_embeddable,
			);
			$draft_to_save['veu_taxonomy'] = self::sanitize_taxonomy_payload( $taxonomy_raw, $taxonomy_count );

			// エラー時はメタ更新を行わず、管理画面に通知を表示する.
			if ( ! empty( $validation_errors ) ) {
				set_transient( self::get_validation_error_transient_key( $post_id ), $validation_errors, 30 );
				set_transient( self::get_validation_draft_transient_key( $post_id ), $draft_to_save, 30 );
				return $post_id;
			}

			$taxonomy = self::sanitize_taxonomy_payload( $taxonomy_raw, $taxonomy_count );
			for ( $i = 1; $i <= $taxonomy_count; $i++ ) {
				if ( empty( $taxonomy[ $i ] ) || ! is_array( $taxonomy[ $i ] ) ) {
					continue;
				}

				// カスタム分類の共通設定を更新.
				if ( ! empty( $taxonomy[ $i ]['slug'] ) ) {
					$settings = array(
						'tag'      => $taxonomy[ $i ]['tag'],
						'rest_api' => $taxonomy[ $i ]['rest_api'],
						'label'    => $taxonomy[ $i ]['label'],
					);
					self::update_global_taxonomy_settings( $taxonomy[ $i ]['slug'], $settings );
				}
			}

			// Save is_embeddable option.
			update_post_meta( $post_id, 'veu_is_embeddable', $is_embeddable );

			// 保存しているカスタムフィールド.
			$fields = array(
				'veu_post_type_id'            => $post_type_id,
				'veu_post_type_items'         => $post_type_items,
				'veu_menu_position'           => $menu_posttion,
				'veu_menu_icon'               => $menu_icon,
				'veu_post_type_export_to_api' => $post_type_export_to_api,
				'veu_post_type_rewrite'       => $post_type_rewrite,
				'veu_taxonomy'                => $taxonomy,
			);

			foreach ( $fields as $field_name => $field_value ) {
				if ( ! empty( $field_value ) ) {
					update_post_meta( $post_id, $field_name, $field_value );
				} else {
					delete_post_meta( $post_id, $field_name );
				}
			}

			// リライトルールを更新するように.
			delete_post_meta( $post_id, 'veu_post_type_flush_rewrite_rules' );
		}

		/**
		 * Add query arg to redirect location when validation errors exist.
		 *
		 * @param string $location Redirect location.
		 * @param int    $post_id   Post ID.
		 * @return string
		 */
		public static function add_validation_error_query_arg( $location, $post_id ) {
			if ( 'post_type_manage' !== get_post_type( $post_id ) ) {
				return $location;
			}
			$errors = get_transient( self::get_validation_error_transient_key( $post_id ) );
			if ( ! empty( $errors ) ) {
				$location = add_query_arg( 'veu_ptm_validation_error', '1', $location );
				// WordPress core の成功メッセージ（message=...）を消し、エラー通知のみ表示する.
				$location = remove_query_arg( 'message', $location );
			}
			return $location;
		}

		/**
		 * Display validation error notice on edit screen.
		 *
		 * @return void
		 */
		public static function display_validation_error_notice() {
			if ( empty( $_GET['veu_ptm_validation_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return;
			}

			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( empty( $screen ) || empty( $screen->post_type ) || 'post_type_manage' !== $screen->post_type ) {
				return;
			}

			$post_id = isset( $_GET['post'] ) ? intval( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! $post_id ) {
				return;
			}

			$transient_key = self::get_validation_error_transient_key( $post_id );
			$errors        = get_transient( $transient_key );
			if ( empty( $errors ) || ! is_array( $errors ) ) {
				return;
			}

			// 表示後に削除.
			delete_transient( $transient_key );

			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Could not save because required fields are missing.', 'vk-all-in-one-expansion-unit' );
			echo '</p><ul style="margin-left: 1.2em; list-style: disc;">';
			foreach ( $errors as $error ) {
				echo '<li>' . esc_html( $error ) . '</li>';
			}
			echo '</ul></div>';
		}

		/**
		 * 登録したカスタム投稿タイプを実際に作成
		 */
		public static function add_post_type() {
			$args = array(
				'posts_per_page'   => -1,
				'post_type'        => 'post_type_manage',
				'post_status'      => 'publish',
				'order'            => 'ASC',
				'orderby'          => 'menu_order',
				'suppress_filters' => true,

			);
			$custom_post_types = get_posts( $args );
			if ( $custom_post_types ) {
				$post_type_ids = array();
				foreach ( $custom_post_types as $key => $post ) {

					/*******************************************
					 * メニューアイコンを設定するためのコード
					 */
					$menu_icon = get_post_meta( $post->ID, 'veu_menu_icon', true );
					if ( empty( $menu_icon ) ) {
						$menu_icon = 'dashicons-admin-post';
					} elseif ( 'none' === $menu_icon ) {
						$menu_icon = ''; // CSSでスタイリング可能に.
					} elseif ( 0 !== strpos( $menu_icon, 'dashicons-' ) && 0 !== strpos( $menu_icon, 'data:image/svg+xml;base64,' ) ) {
						$menu_icon = 'dashicons-admin-post';
					}

					/*******************************************
					 * 投稿タイプ追加.
					 */
					$labels = array(
						'name'          => esc_html( $post->post_title ),
						'singular_name' => esc_html( $post->post_title ),
						'menu_name'     => esc_html( $post->post_title ),
					);

					$post_type_items = get_post_meta( $post->ID, 'veu_post_type_items', true );
					if ( ! is_array( $post_type_items ) || empty( $post_type_items ) ) {
						// メタ未保存（旧データ）や、配列以外の値が保存されていた場合は title サポートを既定にする。
						// 直後の array_keys() に配列以外を渡すと PHP 8 系で TypeError になるため、ここで正規化しておく。
						// キーを supports に用いるため、リストではなく連想配列で初期化する（array( 'title' ) だとキーが 0 になり title が付与されない）。
						// Default to title support when the meta is unsaved (legacy data) or is not an array.
						// Normalize here because passing a non-array to the following array_keys() throws a TypeError on PHP 8.
						// Initialize as an associative array (not a list) because array_keys() maps keys to supports; array( 'title' ) would yield key 0 and drop title support.
						$post_type_items = array( 'title' => 'true' );
					}
					// $post_type_items は上のガードで必ず配列になっているため、そのキー一覧をそのまま supports に用いる。
					// $post_type_items is guaranteed to be an array by the guard above, so use its keys directly as supports.
					$supports = array_keys( $post_type_items );

					// 強制サポートする項目（issue #1322）。配列にしておくことで将来の追加要件にも対応しやすくする.
					// Forced supports (issue #1322). Kept as an array for future extensibility.
					$forced_supports = array( 'custom-fields' );
					foreach ( $forced_supports as $forced ) {
						if ( ! in_array( $forced, $supports, true ) ) {
							$supports[] = $forced;
						}
					}

					// カスタム投稿タイプのスラッグ.
					$post_type_id = mb_strimwidth( mb_convert_kana( mb_strtolower( esc_html( get_post_meta( $post->ID, 'veu_post_type_id', true ) ) ), 'a' ), 0, 20, '', 'UTF-8' );

					if ( $post_type_id ) {
						$post_type_ids[] = $post_type_id;
						$menu_position   = intval( mb_convert_kana( get_post_meta( $post->ID, 'veu_menu_position', true ), 'n' ) );
						if ( ! $menu_position ) {
							$menu_position = 5;
						}

						$veu_post_type_rewrite = get_post_meta( $post->ID, 'veu_post_type_rewrite', true );

						if ( 'with_front_false' === $veu_post_type_rewrite ) {
							$rewrite = array(
								'slug'       => $post_type_id,
								'with_front' => false,
								// 'rewrite_slug' => false,
							);
						} elseif ( 'false' === $veu_post_type_rewrite ) {
							// 'false' の設定は旧バージョンのもので、9.96 で廃止したが、
							// 設定しているユーザーがいるかもしれないので、一応残してある
							// この false による指定は 2024年9月以降に削除可
							$rewrite = 'false';
						} else {
							$rewrite = true;
						}

						$args = array(
							'labels'        => $labels,
							'public'        => true,
							'has_archive'   => true,
							'menu_position' => $menu_position,
							'menu_icon'     => $menu_icon,
							'supports'      => $supports,
							'rewrite'       => $rewrite,
						);

						// REST API に出力するかどうかをカスタムフィールドから取得.
						$rest_api   = get_post_meta( $post->ID, 'veu_post_type_export_to_api', true );
						$flush_flag = get_post_meta( $post->ID, 'veu_post_type_flush_rewrite_rules', true );
						// REST APIに出力する場合.
						if ( 'true' === $rest_api || '1' === $rest_api ) {
							$rest_args = array(
								'show_in_rest' => true,
								'rest_base'    => $post_type_id,
							);
							$args      = array_merge( $args, $rest_args );
						}

						// Add is_embeddable option.
						$args['is_embeddable'] = self::is_post_type_embeddable( $post->ID );

						// カスタム投稿タイプを発行.
						register_post_type( $post_type_id, $args );

						// パーマリンク設定を更新するかどうか.
						if ( empty( $flush_flag ) ) {
							flush_rewrite_rules();
							update_post_meta( $post->ID, 'veu_post_type_flush_rewrite_rules', 'true' );
						}

						// Add filter for post embeddable control.
						add_filter( 'is_post_embeddable', array( __CLASS__, 'control_post_embeddable' ), 10, 2 );

						/*******************************************
						 * カスタム分類を追加
						 */

						// カスタムフィールドに連想配列で格納しておいたカスタム分類の情報を取得.
						// Retrieve custom taxonomy info stored as an associative array in custom fields.
						$veu_taxonomies = get_post_meta( $post->ID, 'veu_taxonomy', true );

						// 配列以外（空文字列など）が保存されているレコードに対する PHP 8 系 Warning 対策.
						// Guard against non-array values (e.g. empty string) saved in some legacy records,
						// which would otherwise trigger PHP 8 warnings on the foreach below.
						if ( ! is_array( $veu_taxonomies ) ) {
							$veu_taxonomies = array();
						}

						foreach ( $veu_taxonomies as $key => $taxonomy ) {
							// 行が配列でない、または slug キーを欠く旧データに対する Undefined array key / offset 警告を防ぐ。
							// label は新規登録時のみ必須のため、ここでは要求しない（既存タクソノミーの再アタッチは slug のみで行えるようにする）。
							// Guard against "Undefined array key"/offset warnings for legacy rows that are not arrays or lack the slug key.
							// label is required only for new registration, so it is not required here (existing taxonomies can be reattached with slug alone).
							if ( is_array( $taxonomy ) && ! empty( $taxonomy['slug'] ) ) {

								// 既存のタクソノミーをチェック.
								if ( ! taxonomy_exists( $taxonomy['slug'] ) ) {
									// register_taxonomy() には label が必須のため、label を欠く旧データはスキップする。
									// register_taxonomy() requires a label, so skip legacy rows that lack one.
									if ( empty( $taxonomy['label'] ) ) {
										continue;
									}
									// カスタム分類を階層化するかどうか.
									$hierarchical_true = ( empty( $taxonomy['tag'] ) ) ? true : false;
									// REST API を使用するかどうか.
									if ( isset( $taxonomy['rest_api'] ) ) {
										$rest_api = $taxonomy['rest_api'];
									}

									if ( 'true' === $rest_api || '1' === $rest_api ) {
										$rest_api_true = true;
									} else {
										$rest_api_true = false;
									}

									$labels = array(
										'name' => $taxonomy['label'],
									);

									// リライトルールの設定 //////////////////////////////////////
									// 投稿タイプのリライトルールを反映させる.
									if ( 'with_front_false' === $veu_post_type_rewrite ) {
										$rewrite = array(
											'slug'       => $taxonomy['slug'],
											'with_front' => false,
											// 'rewrite_slug' => false,
										);
									} elseif ( isset( $taxonomy['rewrite'] ) && 'false' === $taxonomy['rewrite'] ) {
										// 旧バージョンではカスタム分類毎でリライト設定があったのでその設定を参照
										// 'false' の設定は旧バージョンのもので、9.96 で廃止したが、
										// 設定しているユーザーがいるかもしれないので、一応残してある
										// この $taxonomy['rewrite'] による指定は 2024年9月以降に削除可.
										$rewrite = 'false';
									} else {
										$rewrite = true;
									}

									$args = array(
										'hierarchical' => $hierarchical_true,
										'update_count_callback' => '_update_post_term_count',
										'labels'       => $labels,
										'public'       => true,
										'show_ui'      => true,
										'show_in_rest' => $rest_api_true,
										'show_admin_column' => true,
										'rewrite'      => $rewrite,
									);

									if ( $rest_api_true ) {
										$args['rest_base'] = $taxonomy['slug'];
									}

									// 特定の投稿タイプにのみタクソノミーを登録.
									register_taxonomy(
										$taxonomy['slug'],
										array( $post_type_id ),
										$args
									);
								} else {
									// 既存のタクソノミーを再利用（slug のみで再アタッチ可能・label 不要）.
									register_taxonomy_for_object_type( $taxonomy['slug'], $post_type_id );
								}
							} // if ( is_array( $taxonomy ) && ! empty( $taxonomy['slug'] ) ){
						} // foreach ($veu_taxonomies as $key => $taxonomy) {
					} // if ( $post_type_id ) {
				} // foreach ($custom_post_types as $key => $post) {
			} // if ( $custom_post_types ) {
		}

		/**
		 * Check if the post type is embeddable based on saved settings.
		 *
		 * @param int $post_id The post ID to check.
		 * @return bool True if embeddable, false otherwise.
		 */
		public static function is_post_type_embeddable( $post_id ) {
			$is_embeddable = get_post_meta( $post_id, 'veu_is_embeddable', true );
			return ( 'false' !== $is_embeddable );
		}

		/**
		 * Control whether a post is embeddable
		 *
		 * @param bool   $is_embeddable Whether the post is embeddable.
		 * @param object $post          Post object.
		 * @return bool
		 */
		public static function control_post_embeddable( $is_embeddable, $post ) {
			// Get post type settings.
			$post_type_settings = get_posts(
				array(
					'post_type'      => 'post_type_manage',
					'posts_per_page' => 1,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Used for settings lookup.
					'meta_key'       => 'veu_post_type_id',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Used for settings lookup.
					'meta_value'     => $post->post_type,
				)
			);

			if ( ! empty( $post_type_settings ) ) {
				$settings = $post_type_settings[0];
				return self::is_post_type_embeddable( $settings->ID );
			}

			return $is_embeddable;
		}

		/**
		 * カスタム分類の共通設定を更新.
		 *
		 * @param string $taxonomy_slug タクソノミーのスラッグ.
		 * @param array  $settings      設定配列（tag, rest_api, label）.
		 */
		public static function update_global_taxonomy_settings( $taxonomy_slug, $settings ) {
			if ( empty( $taxonomy_slug ) ) {
				return;
			}

			// グローバル設定を更新.
			$global_taxonomy_settings                   = get_option( 'veu_global_taxonomy_settings', array() );
			$global_taxonomy_settings[ $taxonomy_slug ] = $settings;
			update_option( 'veu_global_taxonomy_settings', $global_taxonomy_settings );

			// 同じスラッグを使用している全ての投稿タイプを更新.
			$args = array(
				'post_type'      => 'post_type_manage',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
			);

			foreach ( get_posts( $args ) as $post ) {
				$taxonomy_data = get_post_meta( $post->ID, 'veu_taxonomy', true );
				if ( ! is_array( $taxonomy_data ) ) {
					continue;
				}

				$updated = false;
				foreach ( $taxonomy_data as $key => $taxonomy ) {
					if ( isset( $taxonomy['slug'] ) && $taxonomy['slug'] === $taxonomy_slug ) {
						$taxonomy_data[ $key ]['tag']      = $settings['tag'];
						$taxonomy_data[ $key ]['rest_api'] = $settings['rest_api'];
						$taxonomy_data[ $key ]['label']    = $settings['label'];
						$updated                           = true;
					}
				}

				if ( $updated ) {
					update_post_meta( $post->ID, 'veu_taxonomy', $taxonomy_data );
				}
			}
		}

		/**
		 * グローバルなカスタム分類設定を取得.
		 *
		 * @param string $taxonomy_slug タクソノミーのスラッグ.
		 * @return array|null 設定配列またはnull.
		 */
		public static function get_global_taxonomy_settings( $taxonomy_slug ) {
			$global_taxonomy_settings = get_option( 'veu_global_taxonomy_settings', array() );
			return isset( $global_taxonomy_settings[ $taxonomy_slug ] ) ? $global_taxonomy_settings[ $taxonomy_slug ] : null;
		}

		/**
		 * タクソノミーが他の投稿タイプでも使用されているかチェック.
		 *
		 * @param string $taxonomy_slug    タクソノミーのスラッグ.
		 * @param int    $current_post_id  現在の投稿ID（除外用）.
		 * @return bool 他の投稿タイプで使用されている場合true.
		 */
		public static function is_taxonomy_shared( $taxonomy_slug, $current_post_id = 0 ) {
			return self::get_taxonomy_shared_info( $taxonomy_slug, $current_post_id, 'check' );
		}

		/**
		 * Check shared taxonomy settings for authorized users.
		 * AJAX: タクソノミーが共有されているかチェック
		 *
		 * @return void
		 */
		public static function ajax_check_taxonomy_shared() {
			// nonce チェック.
			$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
			if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'check_taxonomy_shared' ) ) {
				wp_die( 'Security check failed' );
			}

			// Match the editing capability used by the settings screen.
			// 投稿タイプ設定の管理画面と同じ編集権限で制限する.
			$post_type = get_post_type_object( 'post_type_manage' );
			if ( ! $post_type || ! current_user_can( $post_type->cap->edit_posts ) ) {
				wp_send_json_error( array( 'message' => 'Permission denied' ), 403 );
			}

			$taxonomy_slug   = isset( $_POST['taxonomy_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_slug'] ) ) : '';
			$current_post_id = isset( $_POST['current_post_id'] ) ? absint( wp_unslash( $_POST['current_post_id'] ) ) : 0;
			if ( '' === $taxonomy_slug ) {
				wp_send_json_error( array( 'message' => 'Invalid taxonomy slug' ) );
			}

			$is_shared = self::get_taxonomy_shared_info( $taxonomy_slug, $current_post_id, 'check' );
			$message   = $is_shared ? self::get_taxonomy_shared_info( $taxonomy_slug, $current_post_id, 'message' ) : '';

			// 既存の設定を取得.
			$existing_settings = array();
			if ( $is_shared ) {
				// グローバル設定があればそれを優先（最も期待通りの値になりやすい）.
				$global_settings = self::get_global_taxonomy_settings( $taxonomy_slug );
				if ( is_array( $global_settings ) ) {
					$existing_settings = array(
						'label'    => isset( $global_settings['label'] ) ? (string) $global_settings['label'] : '',
						'tag'      => isset( $global_settings['tag'] ) ? (string) $global_settings['tag'] : '',
						'rest_api' => isset( $global_settings['rest_api'] ) ? (string) $global_settings['rest_api'] : '',
					);
				}

				// グローバル設定が無い場合は、実際に同じスラッグを持つ投稿タイプから設定を取得.
				$args = array(
					'post_type'              => 'post_type_manage',
					'posts_per_page'         => -1,
					'post_status'            => 'publish',
					'post__not_in'           => array( $current_post_id ),
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					// Performance: this is a lightweight lookup for import settings.
					'update_post_term_cache' => false,
				);

				if ( empty( $existing_settings ) ) {
					$post_ids = get_posts( $args );
					foreach ( $post_ids as $post_id ) {
						$taxonomy_data = get_post_meta( $post_id, 'veu_taxonomy', true );
						if ( ! is_array( $taxonomy_data ) ) {
							continue;
						}

						foreach ( $taxonomy_data as $taxonomy ) {
							if ( ! isset( $taxonomy['slug'] ) || $taxonomy['slug'] !== $taxonomy_slug ) {
								continue;
							}

							$existing_settings = array(
								'label'    => isset( $taxonomy['label'] ) ? (string) $taxonomy['label'] : '',
								'tag'      => isset( $taxonomy['tag'] ) ? (string) $taxonomy['tag'] : '',
								'rest_api' => isset( $taxonomy['rest_api'] ) ? (string) $taxonomy['rest_api'] : '',
							);
							break 2;
						}
					}
				}
			}

			wp_send_json_success(
				array(
					'is_shared'         => $is_shared,
					'message'           => $message,
					'existing_settings' => $existing_settings,
				)
			);
		}

		/**
		 * タクソノミー共有情報を取得（統合メソッド）.
		 *
		 * @param string $taxonomy_slug   タクソノミーのスラッグ.
		 * @param int    $exclude_post_id 除外する投稿ID.
		 * @param string $return_type     戻り値の型 ('check'|'message'|'types').
		 * @return mixed 戻り値.
		 */
		public static function get_taxonomy_shared_info( $taxonomy_slug, $exclude_post_id = 0, $return_type = 'check' ) {
			if ( empty( $taxonomy_slug ) ) {
				return ( 'check' === $return_type ) ? false : '';
			}

			$args = array(
				'post_type'      => 'post_type_manage',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'post__not_in'   => $exclude_post_id ? array( $exclude_post_id ) : array(),
			);

			$post_types  = array();
			$post_titles = array();
			foreach ( get_posts( $args ) as $post ) {
				$taxonomy_data = get_post_meta( $post->ID, 'veu_taxonomy', true );
				if ( ! is_array( $taxonomy_data ) ) {
					continue;
				}

				foreach ( $taxonomy_data as $taxonomy ) {
					if ( isset( $taxonomy['slug'] ) && $taxonomy['slug'] === $taxonomy_slug ) {
						$post_type_id = get_post_meta( $post->ID, 'veu_post_type_id', true );
						if ( $post_type_id ) {
							$post_types[]  = $post_type_id;
							$post_titles[] = get_the_title( $post->ID );
						}
						break;
					}
				}
			}

			$post_types  = array_unique( $post_types );
			$post_titles = array_unique( $post_titles );

			if ( 'check' === $return_type ) {
				return ! empty( $post_types );
			}

			if ( 'types' === $return_type ) {
				return $post_types;
			}

			// message.
			if ( empty( $post_titles ) ) {
				return '';
			}

			return sprintf(
				/* translators: %s: Post type titles list. */
				__( 'This taxonomy is already used by the following post types: %s', 'vk-all-in-one-expansion-unit' ),
				'<strong>' . esc_html( implode( ', ', $post_titles ) ) . '</strong>'
			);
		}

		/**
		 * Constructer
		 */
		public function __construct() {
			add_action( 'init', array( $this, 'add_post_type_post_type_manage' ) );
			add_action( 'admin_init', array( $this, 'add_cap_post_type_manage' ) );
			add_action( 'save_post', array( $this, 'save_cf_value' ) );
			add_action( 'admin_menu', array( $this, 'add_meta_box' ) );
			// after_setup_theme では 6.0 頃から翻訳があたらなくなる .
			// init でも 0 などなど早めのpriority 指定しないと投稿タイプに連動するウィジェットエリアが動作しない .
			add_action( 'init', array( $this, 'add_post_type' ), 0 );

			// AJAX ハンドラーを追加.
			add_action( 'wp_ajax_check_taxonomy_shared', array( __CLASS__, 'ajax_check_taxonomy_shared' ) );

			// バリデーションエラー表示用.
			add_filter( 'redirect_post_location', array( __CLASS__, 'add_validation_error_query_arg' ), 99, 2 );
			add_action( 'admin_notices', array( __CLASS__, 'display_validation_error_notice' ), 5 );
		}
	} // class VK_Post_Type_Manager

	$VK_Post_Type_Manager = new VK_Post_Type_Manager(); // phpcs:ignore

	add_action( 'admin_notices', array( 'VK_Post_Type_Manager', 'display_help_notice' ), 20 );
}
