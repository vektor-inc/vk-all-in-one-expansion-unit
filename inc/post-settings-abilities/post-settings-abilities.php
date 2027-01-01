<?php
/**
 * Abilities to read and update the per-post settings of ExUnit.
 * ExUnit の投稿ごとの設定を確認・更新するアビリティ。
 *
 * The Abilities API exists since WordPress 6.9. On older versions the hooks below are never fired.
 * Abilities API は WordPress 6.9 以降。それより前では下記のフックは実行されない。
 *
 * @package vk-all-in-one-expansion-unit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/post-settings-fields.php';

/**
 * Register the ability category.
 * アビリティのカテゴリを登録する。
 *
 * @return void
 */
function veu_register_post_settings_ability_category() {
	if ( ! function_exists( 'wp_register_ability_category' ) ) {
		return;
	}
	wp_register_ability_category(
		'vk-all-in-one-expansion-unit',
		array(
			'label'       => 'VK All in One Expansion Unit',
			'description' => __( 'Abilities provided by VK All in One Expansion Unit.', 'vk-all-in-one-expansion-unit' ),
		)
	);
}
add_action( 'wp_abilities_api_categories_init', 'veu_register_post_settings_ability_category' );

/**
 * Register the abilities.
 * アビリティを登録する。
 *
 * @return void
 */
function veu_register_post_settings_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	// AI が読む項目の説明。有効な機能の項目だけを並べる。
	// Descriptions of the settings read by AI. Only the settings of active features are listed.
	$field_descriptions = array();
	$active_features    = veu_get_active_panel_features();
	foreach ( veu_get_post_setting_fields() as $key => $field ) {
		if ( 'css' === $field['format'] || ! in_array( $field['feature'], $active_features, true ) ) {
			continue;
		}
		$description = '- ' . $key . ': ' . $field['description'];
		if ( $field['page_only'] ) {
			$description .= ' ' . __( 'Pages only.', 'vk-all-in-one-expansion-unit' );
		}
		$field_descriptions[] = $description;
	}

	$post_id_schema = array(
		'type'        => 'integer',
		'minimum'     => 1,
		'description' => __( 'Post ID.', 'vk-all-in-one-expansion-unit' ),
	);

	$output_properties = array(
		'post_id'     => array( 'type' => 'integer' ),
		'post_type'   => array( 'type' => 'string' ),
		'post_status' => array( 'type' => 'string' ),
		'settings'    => array( 'type' => 'object' ),
		'cta_choices' => array(
			'type'  => 'array',
			'items' => array( 'type' => 'object' ),
		),
	);

	wp_register_ability(
		'vk-all-in-one-expansion-unit/get-post-settings',
		array(
			'category'            => 'vk-all-in-one-expansion-unit',
			'label'               => __( 'Get ExUnit post settings', 'vk-all-in-one-expansion-unit' ),
			'description'         => implode(
				' ',
				array(
					__( 'Returns the VK All in One Expansion Unit (ExUnit) settings of one post, such as noindex, the title for social media, the title tag and the CTA.', 'vk-all-in-one-expansion-unit' ),
					__( 'Only the settings which can be used for that post are returned.', 'vk-all-in-one-expansion-unit' ),
					__( 'For the page set as the posts page, only sitemap_hide, _exclude_from_list_pages and _veu_custom_css are returned.', 'vk-all-in-one-expansion-unit' ),
					__( '_veu_custom_css is the custom CSS of the post, and it can only be read.', 'vk-all-in-one-expansion-unit' ),
					__( 'Read-only: it changes nothing.', 'vk-all-in-one-expansion-unit' ),
				)
			),
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'required'             => array( 'post_id' ),
				'properties'           => array(
					'post_id' => $post_id_schema,
				),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => $output_properties,
			),
			'execute_callback'    => 'veu_execute_get_post_settings',
			'permission_callback' => 'veu_can_get_post_settings',
			'meta'                => array(
				'annotations' => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
				'mcp'         => array( 'public' => true ),
			),
		)
	);

	wp_register_ability(
		'vk-all-in-one-expansion-unit/update-post-settings',
		array(
			'category'            => 'vk-all-in-one-expansion-unit',
			'label'               => __( 'Update ExUnit post settings', 'vk-all-in-one-expansion-unit' ),
			'description'         => implode(
				' ',
				array(
					__( 'Updates the VK All in One Expansion Unit (ExUnit) settings of one post.', 'vk-all-in-one-expansion-unit' ),
					__( 'Only the settings you send are changed, and the others are kept.', 'vk-all-in-one-expansion-unit' ),
					__( 'If any value is invalid, nothing is saved and the reason for each is returned.', 'vk-all-in-one-expansion-unit' ),
					__( 'For the page set as the posts page, only sitemap_hide and _exclude_from_list_pages can be changed.', 'vk-all-in-one-expansion-unit' ),
					__( 'If writing to the database fails, the error lists the saved settings and the failed ones.', 'vk-all-in-one-expansion-unit' ),
					__( 'Changes to a published, scheduled or private post appear on the site immediately.', 'vk-all-in-one-expansion-unit' ),
					__( 'Custom CSS cannot be changed, and posts in the trash are refused.', 'vk-all-in-one-expansion-unit' ),
					__( 'Use get-post-settings first to see which settings the post has.', 'vk-all-in-one-expansion-unit' ),
				)
			),
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'required'             => array( 'post_id', 'settings' ),
				'properties'           => array(
					'post_id'  => $post_id_schema,
					// 値の型はここで縛らない。項目ごとの理由をまとめて返すため、実行処理で検証する。
					// Types are not restricted here. They are validated on execution to return the reason for each setting.
					'settings' => array(
						'type'        => 'object',
						'description' => __( 'Settings to change, as setting name and value.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'Send only what you want to change.', 'vk-all-in-one-expansion-unit' ) . "\n" . implode( "\n", $field_descriptions ),
					),
				),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array_merge(
					$output_properties,
					array(
						'updated' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					)
				),
			),
			'execute_callback'    => 'veu_execute_update_post_settings',
			'permission_callback' => 'veu_can_update_post_settings',
			'meta'                => array(
				'annotations' => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
				'mcp'         => array( 'public' => true ),
			),
		)
	);
}
add_action( 'wp_abilities_api_init', 'veu_register_post_settings_abilities' );

/**
 * Convert the objects in the input to associative arrays.
 * 入力のオブジェクトを連想配列にする。
 *
 * The input schema accepts objects such as stdClass. Values which are not objects are kept as they are, so that the validation can refuse them.
 * 入力スキーマは stdClass などのオブジェクトも受け付ける。オブジェクトでない値は、検証で拒否できるようにそのまま残す。
 *
 * @param mixed $input Input of the ability.
 * @return array
 */
function veu_normalize_post_settings_input( $input ) {
	$input = rest_is_object( $input ) ? rest_sanitize_object( $input ) : array();
	if ( isset( $input['settings'] ) && rest_is_object( $input['settings'] ) ) {
		$input['settings'] = rest_sanitize_object( $input['settings'] );
		if ( isset( $input['settings']['veu_head_title'] ) && rest_is_object( $input['settings']['veu_head_title'] ) ) {
			$input['settings']['veu_head_title'] = rest_sanitize_object( $input['settings']['veu_head_title'] );
		}
	}
	return $input;
}

/**
 * Check the permission for the settings of a post.
 * 投稿の設定を扱う権限を判定する。
 *
 * Used by both the permission callbacks and the execute callbacks. The post and the user are read again without the cache.
 * 権限コールバックと実行コールバックの両方で使う。投稿と利用者はキャッシュを使わず読み直す。
 *
 * A post which does not exist is also refused, so its existence is not revealed.
 * 存在しない投稿も権限なしになるため、投稿の有無は分からない。
 *
 * @param int  $post_id   Post ID.
 * @param bool $is_update Whether the settings are going to be updated ( 更新する場合は true ).
 * @return bool|WP_Error Only true means allowed. 許可は true のみ。
 */
function veu_check_post_settings_permission( $post_id, $is_update ) {
	$user_id = get_current_user_id();
	if ( $post_id <= 0 || $user_id <= 0 ) {
		return false;
	}
	wp_cache_delete( $post_id, 'posts' );
	wp_cache_delete( $post_id, 'post_meta' );
	// current_user_can() はリクエスト内の古い権限を使うため、利用者を取り直して判定する。
	// current_user_can() uses the capabilities held in the request, so read the user again.
	wp_cache_delete( $user_id, 'user_meta' );
	$user = get_userdata( $user_id );
	if ( ! $user || ! user_can( $user, 'edit_post', $post_id ) ) {
		return false;
	}
	return $is_update ? veu_check_post_settings_ai_permission( get_post( $post_id ), $user_id ) : true;
}

/**
 * Permission of get-post-settings.
 * get-post-settings の権限判定。
 *
 * @param mixed $input Input of the ability.
 * @return bool
 */
function veu_can_get_post_settings( $input = null ) {
	$input = veu_normalize_post_settings_input( $input );
	return true === veu_check_post_settings_permission( isset( $input['post_id'] ) ? (int) $input['post_id'] : 0, false );
}

/**
 * Permission of update-post-settings.
 * update-post-settings の権限判定。
 *
 * @param mixed $input Input of the ability.
 * @return bool|WP_Error
 */
function veu_can_update_post_settings( $input = null ) {
	$input = veu_normalize_post_settings_input( $input );
	return veu_check_post_settings_permission( isset( $input['post_id'] ) ? (int) $input['post_id'] : 0, true );
}

/**
 * Check the "operations AI is allowed to do" setting of VK AI Connector.
 * VK AI Connector の「AI に任せる操作」の設定を確かめる。
 *
 * Call this after the WordPress capability check. Without the class, only the capability is used.
 * WordPress の権限判定の後で呼ぶ。判定クラスが無い環境では WordPress の権限だけで判定する。
 *
 * @param WP_Post $post              Post to be updated.
 * @param int     $user_id           User ID.
 * @param string  $permissions_class Class name of the permission API.
 * @return true|WP_Error
 */
function veu_check_post_settings_ai_permission( $post, $user_id, $permissions_class = '\\VektorInc\\AiConnectorCore\\Permissions' ) {
	if ( ! is_callable( array( $permissions_class, 'check' ) ) ) {
		return true;
	}
	$item = in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ? 'draft' : 'live';
	return call_user_func( array( $permissions_class, 'check' ), $user_id, $item );
}

/**
 * Get the post whose settings can be handled.
 * 設定を扱える投稿を返す。
 *
 * Call this after the permission check.
 * 権限判定の後で呼ぶ。
 *
 * @param int $post_id Post ID.
 * @return WP_Post|WP_Error
 */
function veu_get_post_for_settings( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, get_post_types( array( 'public' => true ) ), true ) ) {
		return new WP_Error(
			'veu_unsupported_post',
			__( 'ExUnit settings cannot be used for this post.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => 400 )
		);
	}
	return $post;
}

/**
 * Get the post to be used on execution, after checking the permission again.
 * 権限をもう一度確かめて、実行で使う投稿を返す。
 *
 * WordPress runs other processing between the permission callback and the execute callback.
 * WordPress は権限コールバックと実行コールバックの間に別の処理を挟むため、実行側でも確かめる。
 *
 * @param int  $post_id   Post ID.
 * @param bool $is_update Whether the settings are going to be updated ( 更新する場合は true ).
 * @return WP_Post|WP_Error
 */
function veu_get_permitted_post_for_settings( $post_id, $is_update ) {
	$allowed = veu_check_post_settings_permission( $post_id, $is_update );
	if ( is_wp_error( $allowed ) ) {
		return $allowed;
	}
	if ( true !== $allowed ) {
		return new WP_Error(
			'veu_post_settings_forbidden',
			__( 'You are not allowed to use the settings of this post.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
	$post = veu_get_post_for_settings( $post_id );
	if ( ! is_wp_error( $post ) && $is_update && 'trash' === $post->post_status ) {
		return new WP_Error(
			'veu_post_in_trash',
			__( 'This post is in the trash, so its settings cannot be changed.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => 400 )
		);
	}
	return $post;
}

/**
 * Make the result of the abilities.
 * アビリティの戻り値を作る。
 *
 * @param WP_Post $post Post.
 * @return array
 */
function veu_get_post_settings_result( $post ) {
	$settings    = array();
	$cta_choices = null;
	foreach ( veu_get_post_setting_fields() as $key => $field ) {
		if ( '' !== veu_get_post_setting_unavailable_reason( $field, $post ) ) {
			continue;
		}
		$settings[ $key ] = veu_read_post_setting( $key, $field, $post->ID );
		if ( 'cta' === $field['format'] ) {
			$cta_choices = veu_get_post_setting_cta_choices();
		}
	}

	$result = array(
		'post_id'     => $post->ID,
		'post_type'   => $post->post_type,
		'post_status' => $post->post_status,
		// 空の配列は JSON で [] になるため、その場合はオブジェクトにする。
		// An empty array becomes [] in JSON, so use an object in that case.
		'settings'    => $settings ? $settings : new stdClass(),
	);
	if ( null !== $cta_choices ) {
		$result['cta_choices'] = $cta_choices;
	}
	return $result;
}

/**
 * Run get-post-settings.
 * get-post-settings を実行する。
 *
 * @param mixed $input Input of the ability.
 * @return array|WP_Error
 */
function veu_execute_get_post_settings( $input ) {
	$input = veu_normalize_post_settings_input( $input );
	$post  = veu_get_permitted_post_for_settings( (int) $input['post_id'], false );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	return veu_get_post_settings_result( $post );
}

/**
 * Run update-post-settings.
 * update-post-settings を実行する。
 *
 * With veu_head_title, the lock of the post is taken first, and the check, the validation and the saving are done after that.
 * veu_head_title を含む場合は先に投稿のロックを取り、その後で確認・検証・保存を行う。
 *
 * @param mixed $input Input of the ability.
 * @return array|WP_Error
 */
function veu_execute_update_post_settings( $input ) {
	$input = veu_normalize_post_settings_input( $input );
	// 権限の無い利用者にロックを取らせないため、先に確かめる。
	// Check first, so that users without the permission cannot take the lock.
	$post = veu_get_permitted_post_for_settings( (int) $input['post_id'], true );
	if ( is_wp_error( $post ) ) {
		return $post;
	}

	$settings = $input['settings'];
	if ( ! $settings ) {
		return new WP_Error(
			'veu_no_settings',
			__( 'No settings were sent.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => 400 )
		);
	}

	// veu_head_title を含まない更新はロックが要らないので、そのまま進める。
	// Without veu_head_title no lock is needed.
	if ( ! array_key_exists( 'veu_head_title', $settings ) ) {
		return veu_validate_and_save_post_settings( $post, $settings );
	}

	$post_id = $post->ID;
	if ( ! veu_acquire_head_title_lock( $post_id ) ) {
		return new WP_Error(
			'veu_post_settings_busy',
			implode(
				' ',
				array(
					__( 'Nothing was saved.', 'vk-all-in-one-expansion-unit' ),
					__( 'Another update of this post may be in progress, so wait a moment and try again.', 'vk-all-in-one-expansion-unit' ),
					__( 'If it keeps failing, the other settings can be saved by sending them without veu_head_title.', 'vk-all-in-one-expansion-unit' ),
				)
			),
			array( 'status' => 409 )
		);
	}
	try {
		// ロックを取った後の権限と投稿で検証する。
		// Validate with the permission and the post after the lock is taken.
		$post = veu_get_permitted_post_for_settings( $post_id, true );
		return is_wp_error( $post ) ? $post : veu_validate_and_save_post_settings( $post, $settings );
	} finally {
		veu_release_head_title_lock( $post_id );
	}
}

/**
 * Validate all settings, and save them only when all of them are valid.
 * すべての項目を検証し、すべて問題ない場合だけ保存する。
 *
 * The permission is checked again just before saving. Nothing is saved if the post type has changed since the validation.
 * 保存の直前にも権限を確かめる。検証の後で投稿タイプが変わった場合は何も保存しない。
 *
 * Call this after the permission check, and with the lock of the post when veu_head_title is included.
 * 権限判定の後で呼ぶ。veu_head_title を含む場合は投稿のロックを取って呼ぶ。
 *
 * @param WP_Post $post     Post.
 * @param array   $settings Setting name => value.
 * @return array|WP_Error
 */
function veu_validate_and_save_post_settings( $post, $settings ) {
	// すべての項目を検証する。
	// Validate all settings.
	$fields = veu_get_post_setting_fields();
	$errors = array();
	foreach ( $settings as $key => $value ) {
		if ( ! isset( $fields[ $key ] ) ) {
			$errors[ $key ] = __( 'Unknown setting.', 'vk-all-in-one-expansion-unit' );
			continue;
		}
		if ( 'css' === $fields[ $key ]['format'] ) {
			$errors[ $key ] = __( 'Custom CSS cannot be changed by AI.', 'vk-all-in-one-expansion-unit' );
			continue;
		}
		$reason = veu_get_post_setting_unavailable_reason( $fields[ $key ], $post );
		if ( '' === $reason ) {
			$reason = veu_get_post_setting_invalid_reason( $fields[ $key ], $value );
		}
		if ( '' !== $reason ) {
			$errors[ $key ] = $reason;
		}
	}
	if ( $errors ) {
		$messages = array();
		foreach ( $errors as $key => $reason ) {
			$messages[] = $key . ': ' . $reason;
		}
		return new WP_Error(
			'veu_invalid_post_settings',
			__( 'Nothing was saved.', 'vk-all-in-one-expansion-unit' ) . ' ' . implode( ' ', $messages ),
			array(
				'status' => 400,
				'errors' => $errors,
			)
		);
	}

	// 最初の書き込みの直前に、最新の投稿の状態で権限を確かめ直す。
	// Check the permission again with the latest post just before the first write.
	$post_type = $post->post_type;
	$post      = veu_get_permitted_post_for_settings( $post->ID, true );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	// 使える項目は投稿タイプで変わるため、検証した内容のままでは保存しない。
	// The settings which can be used depend on the post type, so do not save what was validated for another type.
	if ( $post->post_type !== $post_type ) {
		return new WP_Error(
			'veu_post_type_changed',
			__( 'Nothing was saved.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'The post type of this post was changed during the update, so try again.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => 409 )
		);
	}

	// すべて問題なければ保存する。
	// Save only when all of them are valid.
	$updated = array();
	$failed  = array();
	foreach ( $settings as $key => $value ) {
		if ( veu_save_post_setting( $key, $fields[ $key ], $post->ID, $value ) ) {
			$updated[] = $key;
		} else {
			$failed[] = $key;
		}
	}
	if ( $failed ) {
		$messages = array(
			__( 'Some settings could not be saved.', 'vk-all-in-one-expansion-unit' ),
			/* translators: %s: setting names. */
			sprintf( __( 'Saved: %s', 'vk-all-in-one-expansion-unit' ), $updated ? implode( ', ', $updated ) : '-' ),
			/* translators: %s: setting names. */
			sprintf( __( 'Failed: %s', 'vk-all-in-one-expansion-unit' ), implode( ', ', $failed ) ),
		);
		return new WP_Error(
			'veu_post_settings_save_failed',
			implode( ' / ', $messages ),
			array(
				'status'  => 500,
				'updated' => $updated,
				'failed'  => $failed,
			)
		);
	}

	$result            = veu_get_post_settings_result( $post );
	$result['updated'] = $updated;
	return $result;
}
