<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VK_Twitter_Widget extends WP_Widget {

	/**
	 * ウィジェット名などを設定
	 */
	function __construct() {
		parent::__construct(
			'vk_twitter_widget', // Base ID
			self::widget_name(), // Name
			array(
				'description'           => self::widget_description(), // Args
				// インスタンス設定を REST API に出力し、ブロックウィジェット編集画面でブロック内に自己完結で保持・編集できるようにする（参照ウィジェット扱いによる非表示を防ぐ）。
				// Expose the instance settings to the REST API so the block-based widgets editor can keep and edit them inline (prevents the widget from being hidden as a reference widget).
				'show_instance_in_rest' => true,
			)
		);
		// widget actual processes
	}

	public static function widget_name() {
		$name  = veu_get_prefix() . __( 'Twitter', 'vk-all-in-one-expansion-unit' );
		$name .= ' ( ' . __( 'Not recommended', 'vk-all-in-one-expansion-unit' ) . ' )';
		return $name;
	}

	public static function widget_description() {
		$description  = __( 'Display Twitter timeline.', 'vk-all-in-one-expansion-unit' );
		$description .= __( 'Note: ', 'vk-all-in-one-expansion-unit' ) . __( 'Due to recent changes in X policies, embedded timelines may not display as expected.', 'vk-all-in-one-expansion-unit' );
		return wp_kses( $description, array( 'br' => array() ) );
	}

	/**
	 * ウィジェットの内容を出力
	 *
	 * @param array $args Display wrappers. / 表示用ラッパー.
	 * @param array $instance Widget settings. / ウィジェット設定.
	 * @return void|string Empty string when no account is set. / アカウント未設定時は空文字.
	 */
	public function widget( $args, $instance ) {
		// outputs the content of the widget
		echo $args['before_widget'];
		echo '<div class="vk-teitter-plugin">';
		if ( isset( $instance['title'] ) && $instance['title'] ) {
			echo $args['before_title'];
			echo wp_kses_post( $instance['title'] );
			echo $args['after_title'];
		}
		if ( isset( $instance['account'] ) && $instance['account'] ) {
			$account = $instance['account'];
			$account = "https://twitter.com/{$account}?ref_src=twsrc%5Etfw";
		} else {
			return $account = '';
		}
		if ( isset( $instance['height'] ) && $instance['height'] ) {
			$height = $instance['height'];
		} else {
			$height = 400;
		}
		?>
	<a class="twitter-timeline" href="<?php echo esc_url( $account ); ?>" data-height="<?php echo esc_attr( $height ); ?>" data-theme="<?php echo esc_attr( $instance['bg_color'] ); ?>" data-link-color="<?php echo sanitize_hex_color( $instance['link_color'] ); ?>" data-chrome="noheader nofooter">
	</a>
		<?php
		echo '</div>'; // .vk-twitter-plugin
		echo $args['after_widget'];

		veu_set_twitter_script();
	}

	/**
	 * 管理用のオプションのフォームを出力
	 *
	 * @param array $instance ウィジェットオプション
	 */
	static function time_line_color() {
		return array(
			'light' => 'Light',
			'dark'  => 'Dark',
		);
	}

	public function form( $instance ) {
		// 管理用のオプションのフォームを出力
		/**
	 * 入力された値とデフォルト値を結合するメソッド
	*/
		$defaults = array(
			'title'      => '',
			'account'    => '',
			'height'     => '',
			'bg_color'   => 'light',
			'link_color' => '#2b7bb9',
		);
		$instance = wp_parse_args( (array) $instance, $defaults );
		?>

		<?php // title ?>
	<p><label for="<?php echo $this->get_field_id( 'title' ); ?>"><?php _e( 'Title:', 'vk-all-in-one-expansion-unit' ); ?></label><br>
	<input type="text" id="<?php echo $this->get_field_id( 'title' ); ?>" class="admin-custom-input" name="<?php echo $this->get_field_name( 'title' ); ?>" value="<?php echo esc_attr( $instance['title'] ); ?>" />
	</p>

		<?php // account ?>
	<p><label for="<?php echo $this->get_field_id( 'account' ); ?>"><?php _e( 'Account:<br>Please enter your Twitter account.', 'vk-all-in-one-expansion-unit' ); ?></label><br>
		<?php _e( '@', 'vk-all-in-one-expansion-unit' ); ?><input type="" id="<?php echo $this->get_field_id( 'account' ); ?>" class="" name="<?php echo $this->get_field_name( 'account' ); ?>" value="<?php echo esc_attr( $instance['account'] ); ?>" />
	</p>

		<?php // height ?>
	<p><label for="<?php echo $this->get_field_id( 'height' ); ?>"><?php _e( 'Height:<br>Please enter an arbitrary number.(Example: 300)', 'vk-all-in-one-expansion-unit' ); ?></label><br>
	<input type="text" id="<?php echo $this->get_field_id( 'height' ); ?>" class="admin-custom-input" name="<?php echo $this->get_field_name( 'height' ); ?>" value="<?php echo esc_attr( $instance['height'] ); ?>" />
	</p>

		<?php // bg color ?>
	<p><label for="<?php echo $this->get_field_id( 'bg_color' ); ?>"><?php _e( 'Background color:', 'vk-all-in-one-expansion-unit' ); ?></label><br>
	<select id="<?php echo $this->get_field_id( 'bg_color' ); ?>" name="<?php echo $this->get_field_name( 'bg_color' ); ?>" class="admin-custom-input">
		<?php
		if ( ! isset( $instance['bg_color'] ) || ! $instance['bg_color'] ) {
			// $default is undefined here; use the hard-coded default to avoid PHP 8.x undefined variable warning.
			$instance['bg_color'] = 'light';
		}
		foreach ( static::time_line_color() as $key => $label ) :
			?>
	<option value="<?php echo $key; ?>"
			<?php
			if ( $instance['bg_color'] == $key ) {
				echo 'selected';
			}
			?>
	>
			<?php _e( $label, 'vk-all-in-one-expansion-unit' ); ?>
	</option>
	<?php endforeach; ?>
	</select>
	</p>

		<?php // link color ?>
	<p class="color_picker_wrap">
	<label for="<?php echo $this->get_field_id( 'link_color' ); ?>"><?php _e( 'Link color:', 'vk-all-in-one-expansion-unit' ); ?></label><br>
	<input type="text" id="<?php echo $this->get_field_id( 'link_color' ); ?>" class="color_picker admin-custom-input" name="<?php echo $this->get_field_name( 'link_color' ); ?>" value="
										<?php
										if ( $instance['link_color'] ) {
											echo esc_attr( $instance['link_color'] ); }
										?>
" />
	</p>

		<?php
	}

	/**
	 * ウィジェットオプションの保存処理
	 *
	 * @param array $new_instance Submitted settings. / 新しいオプション.
	 * @param array $old_instance Previous settings. / 以前のオプション.
	 * @return array Sanitized settings. / サニタイズ済みの設定.
	 */
	public function update( $new_instance, $old_instance ) {
		// ウィジェットオプションの保存処理
		$instance            = $old_instance;
		$instance['title']   = wp_kses_post( $new_instance['title'] );
		$instance['account'] = wp_kses_post( $new_instance['account'] );
		$instance['height']  = absint( mb_convert_kana( $new_instance['height'], 'a' ) );
		// Guard against missing key and fall back to 'light' to avoid PHP 8.x "Undefined array key" warning.
		$bg_color               = isset( $new_instance['bg_color'] ) ? $new_instance['bg_color'] : '';
		$instance['bg_color']   = in_array( $bg_color, array_keys( self::time_line_color() ) ) ? $bg_color : 'light';
		$instance['link_color'] = ( isset( $new_instance['link_color'] ) ) ? sanitize_hex_color( $new_instance['link_color'] ) : false;
		return $instance;
	}
}

add_action( 'widgets_init', 'vkExUnit_widget_set_twitter' );
function vkExUnit_widget_set_twitter() {
	return register_widget( 'VK_Twitter_Widget' );
}
