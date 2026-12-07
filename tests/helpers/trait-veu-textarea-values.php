<?php
/**
 * Helper that reads the values of textarea fields from HTML the way a browser does.
 * HTML から入力欄（textarea）の値を、ブラウザと同じ読み方で取り出すヘルパー。
 *
 * Used to check that a field shows the saved value as-is, and that saving the shown value again does not change it.
 * 入力欄に保存値がそのまま表示され、表示された値を保存し直しても変わらない事を確かめるために使う。
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * Trait VEU_Test_Textarea_Values
 * 入力欄（textarea）の値をブラウザと同じ読み方で取り出す。
 */
trait VEU_Test_Textarea_Values {

	/**
	 * Read the values of the textarea fields with the given name attribute, in document order, the way a browser does.
	 * 指定した name 属性の入力欄（textarea）の値を、HTML の中の並び順に、ブラウザと同じ読み方で取り出す。
	 *
	 * Per the HTML spec, the content ends at the first </textarea>, one newline right after the start tag is dropped, and character references are decoded.
	 * HTML の仕様どおり、中身は最初の </textarea> までで、開始タグ直後の改行 1 つは捨て、文字参照は文字に戻す。
	 *
	 * @param string $html HTML / The HTML.
	 * @param string $name 入力欄の name 属性の値 / The name attribute of the fields.
	 * @return string[] 見つかった入力欄の値の配列 / The values of the fields found.
	 */
	private function get_textarea_values( $html, $name ) {
		$values = array();
		preg_match_all( '/<textarea\b[^>]*\bname="' . preg_quote( $name, '/' ) . '"[^>]*>(.*?)<\/textarea[\s\/>]/is', $html, $matches );
		foreach ( $matches[1] as $content ) {
			$content  = preg_replace( '/^\r?\n/', '', $content );
			$values[] = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		return $values;
	}
}
