<?php
/**
 * Fields of the per-post settings handled by the Abilities API.
 * Abilities API で扱う投稿ごとの設定の項目。
 *
 * @package vk-all-in-one-expansion-unit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the fields handled by the abilities.
 * アビリティで扱う項目を返す。
 *
 * The keys and features come from veu_get_feature_meta_map().
 * キーと機能の対応は veu_get_feature_meta_map() を使う。
 *
 * 'format' is one of boolean / text / select / cta / head_title / css.
 * 'format' は boolean / text / select / cta / head_title / css のいずれか。
 *
 * @return array Meta key => field definition ( feature, page_only, format, description ).
 */
function veu_get_post_setting_fields() {
	$details = array(
		'sns_share_botton_hide'       => array( 'boolean', __( 'true hides the share buttons on this post.', 'vk-all-in-one-expansion-unit' ) ),
		'vkExUnit_sns_title'          => array( 'text', __( 'Title used for OGP and Twitter Card instead of the post title.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'An empty string uses the default title: the post title followed by the site name, or only the post title if the site is set so.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'It is not used on the page set as the static front page; the title set in the ExUnit title tag setting for the front page, or the site name, is used there.', 'vk-all-in-one-expansion-unit' ) ),
		'_vk_print_noindex'           => array( 'boolean', __( 'true prints the noindex tag so that this post is not shown in search results.', 'vk-all-in-one-expansion-unit' ) ),
		'sitemap_hide'                => array( 'boolean', __( 'true hides this page from the HTML sitemap.', 'vk-all-in-one-expansion-unit' ) ),
		'vkExUnit_sitemap'            => array( 'boolean', __( 'true displays the HTML sitemap in this page.', 'vk-all-in-one-expansion-unit' ) ),
		'vkExUnit_EyeCatch_disable'   => array( 'boolean', __( 'true stops the featured image from being inserted into the content automatically.', 'vk-all-in-one-expansion-unit' ) ),
		'_veu_custom_css'             => array( 'css', __( 'Custom CSS of this post.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'It is read-only and cannot be changed.', 'vk-all-in-one-expansion-unit' ) ),
		'veu_display_promotion_alert' => array( 'select', __( 'Promotion disclosure.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( '"common" follows the site setting, "display" shows it and "hide" hides it.', 'vk-all-in-one-expansion-unit' ) ),
		'_exclude_from_list_pages'    => array( 'boolean', __( 'true excludes this page from page lists made by wp_list_pages.', 'vk-all-in-one-expansion-unit' ) ),
		'vkexunit_cta_each_option'    => array( 'cta', __( 'CTA shown on this post, as a string.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( '"0" follows the site setting, "disable" shows no CTA, "random" picks one at random, and a CTA post ID shows that CTA.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'See cta_choices in the result of get-post-settings.', 'vk-all-in-one-expansion-unit' ) ),
		'vkExUnit_childPageIndex'     => array( 'boolean', __( 'true displays the child page index in this page.', 'vk-all-in-one-expansion-unit' ) ),
		'vkExUnit_pageList_ancestor'  => array( 'boolean', __( 'true displays the page list from the ancestor page in this page.', 'vk-all-in-one-expansion-unit' ) ),
		'vkExUnit_contact_enable'     => array( 'boolean', __( 'true displays the contact section in this page.', 'vk-all-in-one-expansion-unit' ) ),
		'veu_head_title'              => array( 'head_title', __( 'Text of the title tag.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'An object with "title" (string, empty for the default) and "add_site_title" (boolean, true appends the separator and the site title).', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'You can send only one of the two, and the other is kept.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( '"add_site_title" works only when "title" is not empty; otherwise the default title is used.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'It is false until it is set.', 'vk-all-in-one-expansion-unit' ) ),
	);

	$meta_map = veu_get_feature_meta_map();
	// veu_head_title は配列型メタで共通の対応表に無いため足す。
	// veu_head_title is an array meta which is not in the shared map, so add it.
	$meta_map['wpTitle'] = array( array( 'key' => 'veu_head_title' ) );

	$fields = array();
	foreach ( $meta_map as $feature => $metas ) {
		foreach ( $metas as $meta ) {
			$key = $meta['key'];
			if ( ! isset( $details[ $key ] ) ) {
				continue;
			}
			$fields[ $key ] = array(
				'feature'     => $feature,
				// sitemap_hide は REST では全投稿タイプに登録しているが、サイトマップが固定ページしか見ないため固定ページに限る.
				// sitemap_hide is registered for all post types in REST, but the sitemap only looks at pages.
				'page_only'   => ( isset( $meta['post_type'] ) && 'page' === $meta['post_type'] ) || 'sitemap_hide' === $key,
				'format'      => $details[ $key ][0],
				'description' => $details[ $key ][1],
			);
		}
	}
	return $fields;
}

/**
 * Get why the field cannot be used for the post.
 * その投稿で項目を使えない理由を返す。
 *
 * @param array   $field Field definition.
 * @param WP_Post $post  Post.
 * @return string Reason, or an empty string if the field can be used. 使えない理由。使える場合は空文字。
 */
function veu_get_post_setting_unavailable_reason( $field, $post ) {
	if ( ! in_array( $field['feature'], veu_get_active_panel_features(), true ) ) {
		return __( 'The feature of this setting is turned off in ExUnit.', 'vk-all-in-one-expansion-unit' );
	}
	if ( $field['page_only'] && 'page' !== $post->post_type ) {
		return __( 'This setting is only for pages.', 'vk-all-in-one-expansion-unit' );
	}
	if ( 'cta' === $field['format'] && ( 'cta' === $post->post_type || ! class_exists( 'Vk_Call_To_Action' ) ) ) {
		return __( 'CTA cannot be selected for this post.', 'vk-all-in-one-expansion-unit' );
	}
	return '';
}

/**
 * Get the values which can be selected for the CTA.
 * CTA の選択肢を返す。
 *
 * @return array List of value and label. value と label の一覧。
 */
function veu_get_post_setting_cta_choices() {
	$choices = array(
		array(
			'value' => '0',
			'label' => __( 'Follow common setting', 'vk-all-in-one-expansion-unit' ),
		),
		array(
			'value' => 'disable',
			'label' => __( 'Disable display', 'vk-all-in-one-expansion-unit' ),
		),
		array(
			'value' => 'random',
			'label' => __( 'Random', 'vk-all-in-one-expansion-unit' ),
		),
	);
	// get_ctas() は表示できない CTA も返すため、表示側の get_cta_post() と同じ条件（公開・パスワードなし）で取る。
	// get_ctas() also returns CTAs which cannot be displayed, so use the same conditions as get_cta_post() ( published, no password ).
	$ctas = get_posts(
		array(
			'post_type'        => Vk_Call_To_Action::POST_TYPE,
			'post_status'      => 'publish',
			'has_password'     => false,
			'nopaging'         => true,
			'suppress_filters' => false,
		)
	);
	foreach ( $ctas as $cta ) {
		if ( ! current_user_can( 'read_post', $cta->ID ) ) {
			continue;
		}
		$choices[] = array(
			'value' => (string) $cta->ID,
			'label' => $cta->post_title,
		);
	}
	return $choices;
}

/**
 * Read one setting of the post in the format given to AI.
 * 投稿の設定を1項目、AI に渡す形で読む。
 *
 * @param string $key   Meta key.
 * @param array  $field Field definition.
 * @param int    $post_id Post ID.
 * @return mixed Boolean, string, or array for veu_head_title.
 */
function veu_read_post_setting( $key, $field, $post_id ) {
	if ( 'head_title' === $field['format'] ) {
		$head_title = veu_get_head_title_object( $post_id );
		return array(
			'title'          => $head_title['title'],
			'add_site_title' => ! empty( $head_title['add_site_title'] ),
		);
	}

	$value = get_post_meta( $post_id, $key, true );

	if ( 'boolean' === $field['format'] ) {
		// 表示側の判定に合わせる。この2つは 'true' だけを有効とし、ほかは空でなければ有効（旧処理の '1' を含む）.
		// Match the front end: these two only accept 'true', the others accept any non-empty value.
		if ( in_array( $key, array( 'sitemap_hide', '_exclude_from_list_pages' ), true ) ) {
			return 'true' === $value;
		}
		return ! empty( $value );
	}
	if ( 'select' === $field['format'] ) {
		return empty( $value ) ? 'common' : (string) $value;
	}
	if ( 'cta' === $field['format'] ) {
		return empty( $value ) ? '0' : (string) $value;
	}
	return (string) $value;
}

/**
 * Get why the value cannot be saved.
 * 値を保存できない理由を返す。
 *
 * @param array $field Field definition.
 * @param mixed $value Value given by AI.
 * @return string Reason, or an empty string if the value is valid. 保存できない理由。問題なければ空文字。
 */
function veu_get_post_setting_invalid_reason( $field, $value ) {
	switch ( $field['format'] ) {
		case 'boolean':
			return is_bool( $value ) ? '' : __( 'The value must be true or false.', 'vk-all-in-one-expansion-unit' );
		case 'text':
			return is_string( $value ) ? '' : __( 'The value must be a string.', 'vk-all-in-one-expansion-unit' );
		case 'select':
			return in_array( $value, array( 'common', 'display', 'hide' ), true ) ? '' : __( 'The value must be "common", "display" or "hide".', 'vk-all-in-one-expansion-unit' );
		case 'cta':
			return in_array( $value, wp_list_pluck( veu_get_post_setting_cta_choices(), 'value' ), true ) ? '' : __( 'The value must be one of the strings in cta_choices.', 'vk-all-in-one-expansion-unit' );
		case 'head_title':
			$is_valid = is_array( $value )
				&& ! empty( $value )
				&& ! array_diff( array_keys( $value ), array( 'title', 'add_site_title' ) )
				&& ( ! array_key_exists( 'title', $value ) || is_string( $value['title'] ) )
				&& ( ! array_key_exists( 'add_site_title', $value ) || is_bool( $value['add_site_title'] ) );
			return $is_valid ? '' : __( 'The value must be an object with "title" (string) and/or "add_site_title" (boolean).', 'vk-all-in-one-expansion-unit' );
	}
	return __( 'This setting cannot be changed.', 'vk-all-in-one-expansion-unit' );
}

/**
 * Save one setting. The value must be validated in advance.
 * 設定を1項目保存する。値は事前に検証しておくこと。
 *
 * The values are stored in the same form as the block editor panel.
 * 保存する形はブロックエディタのパネルと同じ。
 *
 * Post types without 'custom-fields' support have no registered sanitize_callback, so always sanitize here.
 * 'custom-fields' 非対応の投稿タイプには sanitize_callback が登録されないため、ここで必ず無害化する。
 *
 * @param string $key   Meta key.
 * @param array  $field Field definition.
 * @param int    $post_id Post ID.
 * @param mixed  $value Value given by AI.
 * @return bool Whether the value is saved. 保存できたら true。
 */
function veu_save_post_setting( $key, $field, $post_id, $value ) {
	if ( 'head_title' === $field['format'] ) {
		return veu_save_head_title_setting( $post_id, $value );
	}
	if ( 'boolean' === $field['format'] ) {
		$value = $value ? 'true' : '';
	}
	$stored = call_user_func( veu_get_post_meta_sanitize_callback( $key ), $value );

	// update_post_meta() は内部で unslash するため、「\」が消えないように wp_slash() する。
	// update_post_meta() unslashes the value, so wp_slash() it to keep backslashes.
	if ( false !== update_post_meta( $post_id, $key, wp_slash( $stored ) ) ) {
		return true;
	}

	// false は「同じ値のため変更なし」でも返るため、保存されている値で判別する。
	// false is also returned when the value is unchanged, so check the stored value.
	wp_cache_delete( $post_id, 'post_meta' );
	return metadata_exists( 'post', $post_id, $key ) && get_post_meta( $post_id, $key, true ) === $stored;
}

/**
 * Get the name of the database lock used to save veu_head_title of a post.
 * 投稿の veu_head_title の保存に使うデータベースのロック名を返す。
 *
 * Lock names are shared in the whole database server and limited to 64 characters.
 * ロック名はデータベースサーバー全体で共有され、64文字までのため、サイトと投稿ごとのハッシュにする。
 *
 * @param int $post_id Post ID.
 * @return string
 */
function veu_get_head_title_lock_name( $post_id ) {
	global $wpdb;
	return 'veu_head_title_' . md5( DB_NAME . '|' . $wpdb->prefix . '|' . $post_id );
}

/**
 * Save the sent parts of veu_head_title, keeping the others as they are stored.
 * veu_head_title の渡された要素だけを保存し、ほかは保存されているまま残す。
 *
 * Reading, merging and writing are done while holding a lock of the post, so two saves by the abilities do not overlap.
 * 読み取り・合わせ込み・書き込みは投稿ごとのロックを取って行い、アビリティの保存どうしが重ならないようにする。
 *
 * @param int   $post_id Post ID.
 * @param array $value   Array which has 'title' and/or 'add_site_title'.
 * @return bool Whether the value is saved. 保存できたら true。
 */
function veu_save_head_title_setting( $post_id, $value ) {
	global $wpdb;

	// 渡された要素だけを無害化する。
	// Sanitize only the sent parts.
	if ( array_key_exists( 'add_site_title', $value ) ) {
		$value['add_site_title'] = $value['add_site_title'] ? 'checked' : '';
	}
	$changes = array_intersect_key( veu_sanitize_head_title( $value ), $value );

	// 3秒で取れない場合や GET_LOCK が使えない場合（NULL）は、重なりを防げないため保存しない。
	// Do not save when the lock is not taken in 3 seconds or GET_LOCK is not available ( NULL ), because the overlap cannot be prevented.
	$lock = veu_get_head_title_lock_name( $post_id );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A named lock has no API in WordPress and must not be cached.
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 3 )', $lock ) ) ) {
		return false;
	}

	try {
		wp_cache_delete( $post_id, 'post_meta' );
		$current = get_post_meta( $post_id, 'veu_head_title', true );
		$stored  = array_merge(
			array(
				'title'          => '',
				'add_site_title' => '',
			),
			is_array( $current ) ? $current : array(),
			$changes
		);

		// update_post_meta() は同じ値だと false を返す。
		// update_post_meta() returns false for the same value.
		if ( metadata_exists( 'post', $post_id, 'veu_head_title' ) && $current === $stored ) {
			return true;
		}
		return false !== update_post_meta( $post_id, 'veu_head_title', wp_slash( $stored ) );
	} finally {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A named lock has no API in WordPress and must not be cached.
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) );
	}
}
