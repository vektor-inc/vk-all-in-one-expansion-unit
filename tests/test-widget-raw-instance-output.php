<?php
/**
 * Raw widget settings regression tests. / ウィジェット設定値の直接出力を検証する。
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

/**
 * Verify output without calling update(). / update() を経由しない出力を検証する。
 */
class WidgetRawInstanceOutputTest extends WP_UnitTestCase {

	/**
	 * Supply widgets and HTML-capable title fields. / HTML を許可するタイトルを列挙する。
	 *
	 * @return array Widget cases. / ウィジェットの条件.
	 */
	public function title_widgets() {
		return array(
			array(
				'VK_Twitter_Widget',
				'title',
				array(
					'account'    => 'WordPress',
					'bg_color'   => 'light',
					'link_color' => '#123456',
				),
			),
			array( 'WP_Widget_vkExUnit_post_list', 'title', array() ),
			array( 'WP_Widget_vkExUnit_post_list', 'label', array( 'title' => '' ) ),
			array( 'WP_Widget_VK_taxonomy_list', 'label', array( 'hide_empty' => false ) ),
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'label', array() ),
			array( 'WP_Widget_VK_archive_list', 'label', array() ),
			array( 'WP_Widget_Button', 'title', array( 'linkurl' => 'https://example.org/' ) ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'label_1', array() ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'label_1', array() ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'summary_1', array( 'label_1' => 'Title' ) ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'summary_1', array( 'label_1' => 'Title' ) ),
			array( 'WP_Widget_vkExUnit_profile', 'profile', array() ),
			array( 'WP_Widget_vkExUnit_post_list', 'more_text', array( 'more_url' => 'https://example.org/' ) ),
			array( 'WP_Widget_vkExUnit_profile', 'label', array() ),
			array( 'WP_Widget_vkExUnit_widget_page', 'title', array( 'set_title' => 'title-widget' ) ),
		);
	}

	/**
	 * Check title safety and permitted markup. / タイトルの安全性と許可済みタグを検証する。
	 *
	 * @dataProvider title_widgets
	 * @param string $widget_class Widget class. / ウィジェットクラス.
	 * @param string $field Title field. / タイトル項目.
	 * @param array  $instance Settings. / 設定値.
	 */
	public function test_widget( $widget_class, $field, $instance ) {
		// Prepare content so conditional widgets render. / 条件付き表示用の投稿を作成する.
		$instance['page_id'] = self::factory()->post->create( array( 'post_type' => 'page' ) );
		self::factory()->post->create();
		$widget = new $widget_class();
		$cases  = array(
			'通常の文字列を保持'         => array( 'Plain Title', 'Plain Title' ),
			'許可済みタグを保持'         => array( '<strong>Title</strong>', '<strong>Title</strong>' ),
			'エンティティを保持'         => array( 'Title &amp; Text', 'Title &amp; Text' ),
			'iframe とイベント属性を除去' => array( '<iframe src="https://example.org/"></iframe><em onclick="x">Title</em>', '<em>Title</em>' ),
			'危険なタグと属性を除去'       => array( '<script>alert(1)</script><strong onmouseover="alert(1)">Title</strong>', '<strong>Title</strong>' ),
		);
		foreach ( $cases as $message => $case ) {
			$instance[ $field ] = $case[0];
			$output             = $this->render( $widget, 'widget', $instance );
			$this->assertStringContainsString( $case[1], $output, $message );
			$this->assert_safe_output( $output, $message );
		}
	}

	/**
	 * Supply editable attribute fields. / 属性値の入力項目を列挙する。
	 *
	 * @return array Form cases. / フォームの条件.
	 */
	public function form_fields() {
		return array(
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'label' ),
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'page_url' ),
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'height' ),
			array( 'WP_Widget_Button', 'title' ),
			array( 'WP_Widget_Button', 'subtext' ),
			array( 'WP_Widget_Button', 'icon_before' ),
			array( 'WP_Widget_Button', 'icon_after' ),
			array( 'WP_Widget_Button', 'linkurl' ),
			array( 'VK_Twitter_Widget', 'title' ),
			array( 'VK_Twitter_Widget', 'account' ),
			array( 'VK_Twitter_Widget', 'height' ),
			array( 'VK_Twitter_Widget', 'link_color' ),
			array( 'WP_Widget_vkExUnit_post_list', 'title' ),
			array( 'WP_Widget_vkExUnit_post_list', 'count' ),
			array( 'WP_Widget_vkExUnit_post_list', 'terms' ),
			array( 'WP_Widget_vkExUnit_post_list', 'more_text' ),
			array( 'WP_Widget_vkExUnit_post_list', 'more_url' ),
			array( 'WP_Widget_vkExUnit_post_list', 'media_id' ),
			array( 'WP_Widget_vkExUnit_post_list', 'media_url' ),
			array( 'WP_Widget_vkExUnit_post_list', 'media_alt' ),
			array( 'WP_Widget_VK_taxonomy_list', 'label' ),
			array( 'WP_Widget_VK_archive_list', 'label' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'label_1' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'summary_1' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'linkurl_1' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'media_3pr_image_1' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'media_3pr_alt_1' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'media_3pr_image_sp_1' ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'media_3pr_alt_sp_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'label_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'summary_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'linkurl_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'iconFont_class_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'iconFont_bgColor_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'media_image_1' ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'media_alt_1' ),
			array( 'WP_Widget_vkExUnit_profile', 'label' ),
			array( 'WP_Widget_vkExUnit_profile', 'profile' ),
			array( 'WP_Widget_vkExUnit_profile', 'mediaFile' ),
			array( 'WP_Widget_vkExUnit_profile', 'mediaAlt' ),
			array( 'WP_Widget_vkExUnit_profile', 'mediaSize' ),
			array( 'WP_Widget_vkExUnit_profile', 'facebook' ),
			array( 'WP_Widget_vkExUnit_profile', 'twitter' ),
			array( 'WP_Widget_vkExUnit_profile', 'mail' ),
			array( 'WP_Widget_vkExUnit_profile', 'youtube' ),
			array( 'WP_Widget_vkExUnit_profile', 'instagram' ),
			array( 'WP_Widget_vkExUnit_profile', 'linkedin' ),
			array( 'WP_Widget_vkExUnit_profile', 'icon_color' ),
			array( 'WidgetBanner', 'title' ),
			array( 'WidgetBanner', 'id' ),
			array( 'WidgetBanner', 'href' ),
			array( 'WP_Widget_vkExUnit_widget_page', 'title' ),
		);
	}

	/**
	 * Verify form values survive within their field. / フォーム値が入力欄の中に留まることを検証する。
	 *
	 * @dataProvider form_fields
	 * @param string $widget_class Widget class. / ウィジェットクラス.
	 * @param string $field Input field. / 入力項目.
	 */
	public function test_form( $widget_class, $field ) {
		$widget = new $widget_class();
		$cases  = array(
			'通常の文字列を保持'     => 'Plain Title',
			'URL を保持'       => 'https://example.org/?a=1&b=2',
			'数値を保持'         => '320',
			'引用符を入力欄に保持'    => 'a" data-x="y',
			'タグを文字列として保持'   => '<strong>Title</strong>',
			'禁止タグを入力欄に保持'   => '<em onclick="x">Title</em><iframe src="https://example.org/"></iframe>',
			'属性とタグによる脱出を防止' => '" onmouseover="alert(1)" x="></textarea><script>alert(1)</script>',
		);
		foreach ( $cases as $message => $value ) {
			$output = $this->render( $widget, 'form', array( $field => $value ) );
			$this->assert_safe_output( $output, $message );
			$xpath = $this->xpath( $output );
			$nodes = $xpath->query( '//*[@name="' . $widget->get_field_name( $field ) . '"]' );
			$this->assertSame( 1, $nodes->length, $message );
			$node   = $nodes->item( 0 );
			$actual = 'textarea' === $node->nodeName ? $node->textContent : $node->getAttribute( 'value' );
			$this->assertSame( $value, 'link_color' === $field ? trim( $actual ) : $actual, $message );
		}
	}

	/**
	 * Verify button classes are escaped. / ボタンのクラス属性を検証する。
	 */
	public function test_widget_button_attributes() {
		$widget = new WP_Widget_Button();
		foreach ( array( 'primary', 'success', 'primary" onmouseover="alert(1)" x="' ) as $color ) {
			$output = $this->render(
				$widget,
				'widget',
				array(
					'title'   => 'Title',
					'linkurl' => 'https://example.org/',
					'color'   => $color,
				)
			);
			$this->assert_safe_output( $output, 'ボタンの色から属性を追加しない' );
			$this->assertSame( 'btn btn-block btn-' . $color, $this->xpath( $output )->query( '//a' )->item( 0 )->getAttribute( 'class' ) );
		}
	}


	/**
	 * Exercise direct frontend attributes and URLs. / フロントの属性値と URL を直接検証する。
	 */
	public function test_widget_attributes() {
		// Keep payloads inside their original attributes. / 入力値が元の属性内に留まることを確かめる.
		$cases = array(
			array(
				'VK_Twitter_Widget',
				'height',
				'//a/@data-height',
				array(
					'account'    => 'WordPress',
					'bg_color'   => 'light',
					'link_color' => '#123456',
				),
			),
			array(
				'VK_Twitter_Widget',
				'bg_color',
				'//a/@data-theme',
				array(
					'account'    => 'WordPress',
					'link_color' => '#123456',
				),
			),
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'height', '//*[@class="fb-page"]/@data-height', array() ),
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'showFaces', '//*[@class="fb-page"]/@data-show-facepile', array() ),
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'hideCover', '//*[@class="fb-page"]/@data-hide-cover', array() ),
			array( 'WP_Widget_vkExUnit_post_list', 'format', '//*[@class]/@class', array() ),
			array(
				'WP_Widget_Button',
				'icon_before',
				'//i/@class',
				array(
					'title'   => 'Title',
					'linkurl' => 'https://example.org/',
				),
			),
			array(
				'WP_Widget_Button',
				'icon_after',
				'//i/@class',
				array(
					'title'   => 'Title',
					'linkurl' => 'https://example.org/',
				),
			),
			array(
				'WP_Widget_vkExUnit_3PR_area',
				'media_3pr_alt_1',
				'//img/@alt',
				array(
					'label_1'           => 'Title',
					'media_3pr_image_1' => 'https://example.org/image.png',
				),
			),
			array(
				'WP_Widget_vkExUnit_PR_Blocks',
				'media_alt_1',
				'//img/@alt',
				array(
					'label_1'       => 'Title',
					'media_image_1' => 'https://example.org/image.png',
				),
			),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'iconFont_class_1', '//i/@class', array( 'label_1' => 'Title' ) ),
			array( 'WP_Widget_vkExUnit_profile', 'mediaAlt', '//img/@alt', array( 'mediaFile' => 'https://example.org/image.png' ) ),
			array(
				'WP_Widget_vkExUnit_profile',
				'mediaSize',
				'//*[contains(@class,"media_outer")]/@style',
				array(
					'mediaFile' => 'https://example.org/image.png',
					'mediaAlt'  => '',
				),
			),
		);
		foreach ( $cases as $case ) {
			foreach ( array( '320', 'a" data-x="y' ) as $value ) {
				$instance             = $case[3];
				$instance[ $case[1] ] = $value;
				$output               = $this->render( new $case[0](), 'widget', $instance );
				$this->assert_safe_output( $output, $case[0] . ':' . $case[1] );
				$nodes = $this->xpath( $output )->query( $case[2] );
				$this->assertGreaterThan( 0, $nodes->length );
				$this->assertStringContainsString( $value, $nodes->item( 0 )->nodeValue );
			}
		}
	}


	/**
	 * Validate stored profile colors. / 保存済みのプロフィールの色を検証する。
	 */
	public function test_widget_icon_color() {
		$widget   = new WP_Widget_vkExUnit_profile();
		$instance = array(
			'facebook'        => 'https://example.org/',
			'iconFont_bgType' => 'no_paint',
		);
		$default  = $this->render( $widget, 'widget', $instance );
		$cases    = array(
			array( '#1e73be', true ),
			array( 'red', true ),
			array( 'red;display:none', false ),
		);
		foreach ( $cases as $case ) {
			// Check the rendered widget. / ウィジェットの出力を確認する.
			$instance['icon_color'] = $case[0];
			$output                 = $this->render( $widget, 'widget', $instance );
			$this->assert_safe_output( $output, $case[0] );
			if ( $case[1] ) {
				$this->assertStringContainsString( 'style="color:' . $case[0] . ';"', $output );
			} else {
				$this->assertSame( $default, $output );
			}
		}
	}

	/**
	 * Preserve valid links and reject executable URLs. / 正常な URL を保持し実行可能な URL を除去する。
	 */
	public function test_widget_urls() {
		$cases = array(
			array( 'WP_Widget_vkExUnit_fbPagePlugin', 'page_url', '//*[@class="fb-page"]/@data-href', array() ),
			array( 'WP_Widget_Button', 'linkurl', '//a/@href', array( 'title' => 'Title' ) ),
			array( 'WP_Widget_vkExUnit_post_list', 'more_url', '//*[@class="postList_more"]/a/@href', array( 'more_text' => 'More' ) ),
			array( 'WP_Widget_vkExUnit_3PR_area', 'linkurl_1', '//a/@href', array( 'label_1' => 'Title' ) ),
			array( 'WP_Widget_vkExUnit_PR_Blocks', 'linkurl_1', '//a/@href', array( 'label_1' => 'Title' ) ),
			array( 'WP_Widget_vkExUnit_profile', 'facebook', '//a/@href', array() ),
		);
		foreach ( $cases as $case ) {
			foreach ( array(
				'https://example.org/?a=1&b=2' => 'https://example.org/?a=1&b=2',
				'javascript:alert(1)'          => '',
			) as $value => $expected ) {
				$instance             = $case[3];
				$instance[ $case[1] ] = $value;
				$output               = $this->render( new $case[0](), 'widget', $instance );
				$this->assert_safe_output( $output, $case[0] );
				$nodes = $this->xpath( $output )->query( $case[2] );
				$this->assertGreaterThan( 0, $nodes->length );
				$this->assertSame( $expected, $nodes->item( 0 )->nodeValue );
			}
		}
	}


	/**
	 * Escape resolved banner URLs and titles. / バナーの解決済み URL と代替テキストを検証する。
	 */
	public function test_widget_banner() {
		$attachment_id = self::factory()->attachment->create( array( 'post_mime_type' => 'image/png' ) );
		foreach ( array( 'https://example.org/image.png', 'https://example.org/a" data-x="y', 'javascript:alert(1)' ) as $url ) {
			$image_filter = static function () use ( $url ) {
				return array( $url, 100, 100, false );
			};
			add_filter( 'wp_get_attachment_image_src', $image_filter );
			try {
				$instance = array(
					'id'    => $attachment_id,
					'title' => 'a" data-x="y',
					'href'  => 'https://example.org/?a=1&b=2',
				);
				$output   = $this->render( new WidgetBanner(), 'widget', $instance );
				$this->assert_safe_output( $output, 'バナー画像と代替テキスト' );
				$xpath = $this->xpath( $output );
				$this->assertSame( html_entity_decode( esc_url( $url ), ENT_QUOTES, 'UTF-8' ), $xpath->query( '//img/@src' )->item( 0 )->nodeValue );
				$this->assertSame( $instance['title'], $xpath->query( '//img/@alt' )->item( 0 )->nodeValue );
				$this->assertSame( $instance['href'], $xpath->query( '//a/@href' )->item( 0 )->nodeValue );
			} finally {
				remove_filter( 'wp_get_attachment_image_src', $image_filter );
			}
		}
	}

	/**
	 * Keep button captions as plain text. / ボタンの補足をプレーンテキストで表示する。
	 */
	public function test_widget_button_subtext() {
		foreach ( array( 'Plain text', '<strong>Caption</strong>', 'a" data-x="y' ) as $value ) {
			$output = $this->render(
				new WP_Widget_Button(),
				'widget',
				array(
					'title'   => 'Title',
					'linkurl' => 'https://example.org/',
					'subtext' => $value,
				)
			);
			$node   = $this->xpath( $output )->query( '//*[@class="veu_caption button_subText"]' )->item( 0 );
			$this->assertSame( $value, $node->textContent );
			$this->assertSame( 0, $node->getElementsByTagName( 'strong' )->length );
			$this->assert_safe_output( $output, 'ボタンの補足テキスト' );
		}
	}

	/**
	 * Check widgets that only use settings to select content. / 設定が表示条件にだけ使われるウィジェットを検証する。
	 */
	public function test_widget_selection_settings() {
		$instance = array(
			'id'       => 'a" data-x="y',
			'vertical' => 'a" data-x="y',
		);
		foreach ( array( 'WP_Widget_vkExUnit_ChildPageList', 'WP_Widget_VkExUnit_Contact_Button', 'WP_Widget_VkExUnit_Contact_Section', 'Widget_CTA' ) as $widget_class ) {
			foreach ( array( 'widget', 'form' ) as $method ) {
				$output = $this->render( new $widget_class(), $method, $instance );
				$this->assert_safe_output( $output, $widget_class . ':' . $method );
				$this->assertStringNotContainsString( $instance['id'], $output );
			}
		}
	}

	/**
	 * Verify page IDs cannot add attributes. / ページ ID からの属性追加を検証する。
	 */
	public function test_widget_page_id() {
		$widget  = new WP_Widget_vkExUnit_widget_page();
		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		foreach ( array( $page_id, (string) $page_id, $page_id . '" onmouseover="alert(1)" x="' ) as $value ) {
			$output = $this->render(
				$widget,
				'widget',
				array(
					'page_id'   => $value,
					'set_title' => 'title-hidden',
				)
			);
			$this->assert_safe_output( $output, 'ページ ID から属性を追加しない' );
			if ( is_numeric( $value ) ) {
				$this->assertStringContainsString( 'id="widget-page-' . $page_id . '"', $output );
			} else {
				$this->assertSame( '', $output );
			}
		}
	}

	/**
	 * Capture output. / 出力を取得する。
	 *
	 * @param WP_Widget $widget Widget. / ウィジェット.
	 * @param string    $method Method. / メソッド.
	 * @param array     $instance Settings. / 設定値.
	 * @return string HTML. / 出力 HTML.
	 */
	private function render( $widget, $method, $instance ) {
		$widget_globals = array();
		foreach ( array( 'is_pagewidget', 'widget_pageid' ) as $key ) {
			if ( array_key_exists( $key, $GLOBALS ) ) {
				$widget_globals[ $key ] = $GLOBALS[ $key ];
			}
		}
		ob_start();
		try {
			if ( 'form' === $method ) {
				$widget->form( $instance );
			} else {
				$widget->widget(
					array(
						'before_widget' => '',
						'after_widget'  => '',
						'before_title'  => '<h2>',
						'after_title'   => '</h2>',
					),
					$instance
				);
			}
			return ob_get_contents();
		} finally {
			ob_end_clean();
			foreach ( array( 'is_pagewidget', 'widget_pageid' ) as $key ) {
				if ( array_key_exists( $key, $widget_globals ) ) {
					$GLOBALS[ $key ] = $widget_globals[ $key ];
				} else {
					unset( $GLOBALS[ $key ] );
				}
			}
		}
	}

	/**
	 * Parse HTML. / HTML を解析する。
	 *
	 * @param string $output HTML. / 出力 HTML.
	 * @return DOMXPath XPath. / XPath.
	 */
	private function xpath( $output ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="UTF-8"><div></div>' . $output, LIBXML_NOERROR | LIBXML_NOWARNING );
		return new DOMXPath( $document );
	}

	/**
	 * Reject injected executable markup. / 実行可能なタグと属性の混入を検出する。
	 *
	 * @param string $output HTML. / 出力 HTML.
	 * @param string $message Case description. / 条件の説明.
	 */
	private function assert_safe_output( $output, $message ) {
		$this->assertSame( 0, $this->xpath( $output )->query( '//script[contains(., "alert(1)")] | //iframe | //@onclick[.="x"] | //@data-x | //@onmouseover | //@onerror' )->length, $message );
	}
}
