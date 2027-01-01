<?php
/**
 * Shared definitions of the per-post settings.
 * 投稿ごとの設定の共通定義。
 *
 * Used by both the block editor panel (REST) and the Abilities API.
 * ブロックエディタのパネル（REST）と Abilities API の両方で使う。
 *
 * @package vk-all-in-one-expansion-unit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the post meta keys of each feature.
 * 機能ごとの投稿メタキーを返す。
 *
 * 'veu_head_title' is not included because it is an array meta ( see veu_register_head_title_rest_field() ).
 * 'veu_head_title' は配列型メタのため含まない（veu_register_head_title_rest_field() を参照）。
 *
 * @return array Feature name => list of meta definitions ( key, type and optionally post_type ).
 */
function veu_get_feature_meta_map() {
	return array(
		'sns'                          => array(
			array(
				'key'  => 'sns_share_botton_hide',
				'type' => 'string',
			),
			array(
				'key'  => 'vkExUnit_sns_title',
				'type' => 'string',
			),
		),
		'noindex'                      => array(
			array(
				'key'  => '_vk_print_noindex',
				'type' => 'string',
			),
		),
		'sitemap_page'                 => array(
			array(
				'key'  => 'sitemap_hide',
				'type' => 'string',
			),
			array(
				'key'       => 'vkExUnit_sitemap',
				'type'      => 'string',
				'post_type' => 'page',
			),
		),
		'auto_eyecatch'                => array(
			array(
				'key'  => 'vkExUnit_EyeCatch_disable',
				'type' => 'string',
			),
		),
		'css_customize'                => array(
			array(
				'key'  => '_veu_custom_css',
				'type' => 'string',
			),
		),
		'promotion_alert'              => array(
			array(
				'key'  => 'veu_display_promotion_alert',
				'type' => 'string',
			),
		),
		'page_exclude_from_list_pages' => array(
			array(
				'key'       => '_exclude_from_list_pages',
				'type'      => 'string',
				'post_type' => 'page',
			),
		),
		'call_to_action'               => array(
			array(
				'key'  => 'vkexunit_cta_each_option',
				'type' => 'string',
			),
		),
		'childPageIndex'               => array(
			array(
				'key'       => 'vkExUnit_childPageIndex',
				'type'      => 'string',
				'post_type' => 'page',
			),
		),
		'pageList_ancestor'            => array(
			array(
				'key'       => 'vkExUnit_pageList_ancestor',
				'type'      => 'string',
				'post_type' => 'page',
			),
		),
		'contact_section'              => array(
			array(
				'key'       => 'vkExUnit_contact_enable',
				'type'      => 'string',
				'post_type' => 'page',
			),
		),
	);
}

/**
 * Get the sanitize callback of a string post setting.
 * 文字列型の投稿設定の無害化関数を返す。
 *
 * @param string $meta_key Meta key.
 * @return string Function name.
 */
function veu_get_post_meta_sanitize_callback( $meta_key ) {
	return ( '_veu_custom_css' === $meta_key ) ? 'veu_sanitize_custom_css_input' : 'sanitize_text_field';
}

/**
 * Whether the current user can read and write the settings of the post.
 * 現在のユーザーがその投稿の設定を読み書きできるかを返す。
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function veu_current_user_can_edit_post_settings( $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Sanitize the value of veu_head_title.
 * veu_head_title の値を無害化する。
 *
 * @param array $value Array which may have 'title' and 'add_site_title'.
 * @return array Array with 'title' and 'add_site_title'.
 */
function veu_sanitize_head_title( $value ) {
	return array(
		'title'          => isset( $value['title'] ) ? sanitize_text_field( $value['title'] ) : '',
		'add_site_title' => isset( $value['add_site_title'] ) ? sanitize_text_field( $value['add_site_title'] ) : '',
	);
}

/**
 * Get veu_head_title of the post.
 * 投稿の veu_head_title を返す。
 *
 * @param int $post_id Post ID.
 * @return array Array with 'title' and 'add_site_title' strings.
 */
function veu_get_head_title_object( $post_id ) {
	$value = get_post_meta( $post_id, 'veu_head_title', true );
	if ( ! is_array( $value ) ) {
		$value = array();
	}
	return array(
		'title'          => isset( $value['title'] ) ? (string) $value['title'] : '',
		'add_site_title' => isset( $value['add_site_title'] ) ? (string) $value['add_site_title'] : '',
	);
}
