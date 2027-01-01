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
					__( 'If any one of them cannot be saved, nothing is saved and the reason for each is returned.', 'vk-all-in-one-expansion-unit' ),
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
 * Permission of get-post-settings.
 * get-post-settings の権限判定。
 *
 * A post which does not exist is also refused, so its existence is not revealed.
 * 存在しない投稿も権限なしになるため、投稿の有無は分からない。
 *
 * @param array|null $input Input of the ability.
 * @return bool
 */
function veu_can_get_post_settings( $input = null ) {
	$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
	return $post_id > 0 && veu_current_user_can_edit_post_settings( $post_id );
}

/**
 * Permission of update-post-settings.
 * update-post-settings の権限判定。
 *
 * @param array|null $input Input of the ability.
 * @return bool|WP_Error
 */
function veu_can_update_post_settings( $input = null ) {
	if ( ! veu_can_get_post_settings( $input ) ) {
		return false;
	}
	return veu_check_post_settings_ai_permission( get_post( (int) $input['post_id'] ) );
}

/**
 * Check the "operations AI is allowed to do" setting of VK AI Connector.
 * VK AI Connector の「AI に任せる操作」の設定を確かめる。
 *
 * Call this after the WordPress capability check. Without the class, only the capability is used.
 * WordPress の権限判定の後で呼ぶ。判定クラスが無い環境では WordPress の権限だけで判定する。
 *
 * @param WP_Post $post              Post to be updated.
 * @param string  $permissions_class Class name of the permission API.
 * @return true|WP_Error
 */
function veu_check_post_settings_ai_permission( $post, $permissions_class = '\\VektorInc\\AiConnectorCore\\Permissions' ) {
	if ( ! is_callable( array( $permissions_class, 'check' ) ) ) {
		return true;
	}
	$item = in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ? 'draft' : 'live';
	return call_user_func( array( $permissions_class, 'check' ), get_current_user_id(), $item );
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
 * @param array $input Input of the ability.
 * @return array|WP_Error
 */
function veu_execute_get_post_settings( $input ) {
	$post = veu_get_post_for_settings( (int) $input['post_id'] );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	return veu_get_post_settings_result( $post );
}

/**
 * Run update-post-settings.
 * update-post-settings を実行する。
 *
 * All values are validated before anything is saved.
 * すべての値を検証してから保存する。
 *
 * @param array $input Input of the ability.
 * @return array|WP_Error
 */
function veu_execute_update_post_settings( $input ) {
	$post = veu_get_post_for_settings( (int) $input['post_id'] );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	if ( 'trash' === $post->post_status ) {
		return new WP_Error(
			'veu_post_in_trash',
			__( 'This post is in the trash, so its settings cannot be changed.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => 400 )
		);
	}

	$settings = (array) $input['settings'];
	if ( ! $settings ) {
		return new WP_Error(
			'veu_no_settings',
			__( 'No settings were sent.', 'vk-all-in-one-expansion-unit' ),
			array( 'status' => 400 )
		);
	}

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

	// すべて問題なければ保存する。
	// Save only when all of them are valid.
	foreach ( $settings as $key => $value ) {
		veu_save_post_setting( $key, $fields[ $key ], $post->ID, $value );
	}

	$result            = veu_get_post_settings_result( $post );
	$result['updated'] = array_keys( $settings );
	return $result;
}
