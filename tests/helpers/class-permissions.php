<?php
/**
 * Stub of the permission API of VK AI Connector.
 * VK AI Connector の権限判定 API のスタブ。
 *
 * All operations are allowed by default, so it does not affect other tests.
 * 既定ではすべて許可するため、ほかのテストに影響しない。
 *
 * @package vk-all-in-one-expansion-unit
 */

namespace VektorInc\AiConnectorCore;

/**
 * Permission API stub.
 */
class Permissions {

	/**
	 * Allowed operation keys.
	 * 許可する操作キー。
	 *
	 * @var string[]
	 */
	public static $allowed = array( 'draft', 'live' );

	/**
	 * When not null, check() returns this value as it is.
	 * null でなければ、check() はこの値をそのまま返す。
	 *
	 * @var mixed
	 */
	public static $result = null;

	/**
	 * Check whether the user is allowed to do the operation.
	 * ユーザーが操作を任せているかを返す。
	 *
	 * @param int    $user_id User ID.
	 * @param string $key     Operation key.
	 * @return true|\WP_Error
	 */
	public static function check( $user_id, $key ) {
		if ( null !== self::$result ) {
			return self::$result;
		}
		// 実物と同じく、利用者に保存された設定があればそれを読む。
		// Read the setting saved for the user if any, the same as the real class.
		$meta_key = 'vk_ai_connector_core_ai_permissions_' . get_current_blog_id();
		$allowed  = self::$allowed;
		if ( metadata_exists( 'user', $user_id, $meta_key ) ) {
			$allowed = get_user_meta( $user_id, $meta_key, true )['allowed'];
		}
		if ( $user_id > 0 && in_array( $key, $allowed, true ) ) {
			return true;
		}
		return new \WP_Error( 'stub_denied_' . $key, 'Denied: ' . $key );
	}
}
