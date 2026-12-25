<?php
/**
 * Packages
 *
 * @package VK All in One Expansion Unit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get packages
 *
 * @param bool $is_block_theme Block Theme or not.
 */
function veu_get_packages( $is_block_theme = null ) {
	$required_packages = array();
	if ( null === $is_block_theme ) {
		// テーマプレビュー画面では wp_is_block_theme を使うとの中の処理でエラーになる (6.3現在)。
		// とはいえ wp_is_block_theme は初期段階で有効化するパッケージの設定で使用しているだけで、
		// テーマプレビュー画面においては wp_is_block_theme が trueでもfalseでも特にどうでも良いため、
		// テーマプレビュー画面じゃない場合のみ判定させている。.
		if ( empty( $_GET['wp_theme_preview'] ) ) {
			$is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
		}
	}

	/*
	Example :
	$required_packages[] = array(
	'name'        => 'auto_eyecatch',
	'title'       => __('Automatic Eye Catch insert', 'vk-all-in-one-expansion-unit' ),
	'description' => __('Display Eye Catch image at before content.', 'vk-all-in-one-expansion-unit' ),
	'attr'        => array(
	array(
		'name'        =>__('Setting', 'vk-all-in-one-expansion-unit' ),
		'url'         => admin_url().'admin.php?page=vkExUnit_css_customize',
		'enable_only' => 1,
	)
	),
	'default'     => false,
	'include'     => '/auto_eyecatch.php',
	);

	*/

	$deprecated = ' ( ' . __( 'Deprecated', 'vk-all-in-one-expansion-unit' ) . ' )';

	/*
		SEO functions
	*/
	$required_packages[] = array(
		'name'          => 'seo_functions',
		'section_title' => __( 'SEO', 'vk-all-in-one-expansion-unit' ),
	);

	/*
		WP Title

	*/
	$required_packages[] = array(
		'name'        => 'wpTitle',
		'title'       => __( 'Rewrite the title tag', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Print is rewritten by its own rules to html head.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url( 'admin.php?page=vkExUnit_main_setting#vkExUnit_wp_title' ),
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'wp-title/config.php',
	);

	/*
		Meta Description
	*/
	$required_packages[] = array(
		'name'        => 'metaDescription',
		'title'       => __( 'Print meta description', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Print meta description to html head.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'meta-description.php',
	);

	/*
		No Index
	*/
	$required_packages[] = array(
		'name'        => 'noindex',
		'title'       => __( 'Noindex additional function', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Outputs the noindex tag to the html head of the specified page.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'If you want to add the noindex tag to specific page that, move to that post edit screen and set from VK All in One Expansion Unit metabox in lower part of content editing field.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'If you want add to the other page such as archive page that, you can set to ExUnit Main Setting Page.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_noindex',
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'noindex/noindex.php',
	);

	$required_packages[] = array(
		'name'        => 'ai_crawler_robots',
		'title'       => __( 'AI crawler blocking', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Choose which AI crawlers to block.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'The rules are added to robots.txt.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'ai-crawler-robots/ai-crawler-robots.php',
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url( 'admin.php?page=vkExUnit_main_setting#vkExUnit_ai_crawler_robots' ),
				'enable_only' => 1,
			),
		),
	);

	/**
	 * Structured data - WebSite
	 */
	$required_packages[] = array(
		'name'        => 'website_structure_data',
		'title'       => __( 'Structured data - WebSite', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Output the Structured data of the WebSite to the html header.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'website-structure-data/class-vk-website-structure-data.php',
	);

	/**
	 * Structured data - Article
	 */
	$required_packages[] = array(
		'name'        => 'article_structure_data',
		'title'       => __( 'Structured data - Article', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Output the Structured data of the Article to the html header.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'Product pages (product) are excluded by default.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'You can choose post types to exclude on the settings page.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_article_structure_data',
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'article-structure-data/class-vk-article-structure-data.php',
	);

	/**
	 * Structured data - Breadcrumb
	 */
	$required_packages[] = array(
		'name'        => 'breadcrumb',
		'title'       => __( 'Structured data - Breadcrumb', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Output the Structured data of the Breadcrumb to the html header.', 'vk-all-in-one-expansion-unit' ) . '<br />' . __( 'It is important to accurately convey the hierarchy of the site to search engines such as Google.', 'vk-all-in-one-expansion-unit' ) . __( 'However not required if you are viewing a breadcrumb with schema data on the page.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'vk-breadcrumb/config.php',
	);

	/*
		External Integration
	*/
	$required_packages[] = array(
		'name'          => 'External_Integration',
		'section_title' => __( 'External integration', 'vk-all-in-one-expansion-unit' ),
	);

	/*
		Google Analytics
	*/
	$required_packages[] = array(
		'name'        => 'ga',
		'title'       => 'Google Analytics',
		'description' => __( 'Print Google Analytics tracking code.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_ga_options',
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'google_analytics/google_analytics.php',
	);

	/*
		Google Tag Manager
	*/
	$required_packages[] = array(
		'name'        => 'google-tag-manager',
		'title'       => __( 'Google Tag Manager', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Setting of Google Tag Manager', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'vk-google-tag-manager/config.php',
	);

	/*
		SNS
	*/
	$deskSns     = array();
	$settingPage = '<a href="' . admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_sns_options">' . __( 'Main setting page', 'vk-all-in-one-expansion-unit' ) . '</a>';
	$deskSns[]   = '<ul>';
	$deskSns[]   = '<li>' . __( 'Print og tags to html head.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$deskSns[]   = '<li>' . __( 'Print X card tags to html head.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$deskSns[]   = '<li>' . __( 'Print social bookmark buttons.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$deskSns[]   = '<li>' . __( 'VK_FB Page Plugin - display the Facebook Page Plugin widget.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$deskSns[]   = '<li>' . __( 'Print Follow me box to content bottom.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$deskSns[]   = '</ul>';
	// translators: %s: Setting page link.
	$deskSns[] = '<p>' . sprintf( __( '* You can stop the function separately from the %s.', 'vk-all-in-one-expansion-unit' ), $settingPage ) . '</p>';

	$required_packages[] = array(
		'name'          => 'sns',
		'title'         => __( 'Social media cooperation', 'vk-all-in-one-expansion-unit' ),
		'description'   => $deskSns,
		'attr'          => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_sns_options',
				'enable_only' => 1,
			),
		),
		'default'       => true,
		'use_ex_blocks' => true,
		'include'       => 'sns/sns.php',
	);

	/*
		Admin Page features
	*/
	$required_packages[] = array(
		'name'          => 'admin_page',
		'section_title' => __( 'Admin page features', 'vk-all-in-one-expansion-unit' ),
	);

	/*
		Add Plugin Link to admin bar
	*/
	$required_packages[] = array(
		'name'        => 'add_plugin_link_to_admin_menu',
		'title'       => __( 'Add Plugin link to admin bar', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add Plugin setting page link to admin bar.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'add_plugin_link_to_adminbar.php',
	);

	$required_packages[] = array(
		'name'        => 'admin_bar',
		'title'       => __( 'Admin bar manu', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add ExUnit menu to admin bar.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => '../admin/admin_bar.php',
	);

	/*
		Add Reusable block menu
	*/
	$required_packages[] = array(
		'name'        => 'addReusableBlockMenu',
		'title'       => __( 'Add Patterns menu', 'vk-all-in-one-expansion-unit' ) . $deprecated,
		'description' => __( 'Add Patterns menu to admin menu.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'add_menu_to_block_reuse.php',
	);

	/*
		Insert Item functions
	*/
	$required_packages[] = array(
		'name'          => 'add_visible_element',
		'section_title' => __( 'Add visible elements', 'vk-all-in-one-expansion-unit' ),
	);

	$insert_item_description = '<br />' . __( 'You can insert by metabox of bottom of content edit area at post edit screen, or from by the block or widget and so on.', 'vk-all-in-one-expansion-unit' );

	/*
		Child Page Index
	*/

	$required_packages[] = array(
		'name'          => 'childPageIndex',
		'title'         => __( 'Child page index', 'vk-all-in-one-expansion-unit' ),
		'description'   => __( 'It displays a list of the child page.', 'vk-all-in-one-expansion-unit' ) . $insert_item_description,
		'default'       => true,
		'include'       => 'child-page-index/child-page-index.php',
		'use_ex_blocks' => true,
	);

	/*
		Page List from Ancestor
	*/
	$required_packages[] = array(
		'name'          => 'pageList_ancestor',
		'title'         => __( 'Page list from ancestor', 'vk-all-in-one-expansion-unit' ),
		'description'   => __( 'It displays a page list from ancestor.', 'vk-all-in-one-expansion-unit' ) . $insert_item_description,
		'default'       => true,
		'include'       => 'page-list-ancestor/page-list-ancestor.php',
		'use_ex_blocks' => true,
	);

	/*
		Contact Section
	*/
	$required_packages[] = array(
		'name'          => 'contact_section',
		'title'         => __( 'Contact Section', 'vk-all-in-one-expansion-unit' ),
		'description'   => __( 'It displays a contact information.', 'vk-all-in-one-expansion-unit' ) . $insert_item_description,
		'attr'          => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_contact',
				'enable_only' => 1,
			),
		),
		'default'       => $is_block_theme ? false : true,
		'include'       => 'contact-section/contact-section.php',
		'use_ex_blocks' => true,
	);

	/*
		Sitemap_page
	*/
	$required_packages[] = array(
		'name'        => 'sitemap_page',
		'title'       => __( 'Display HTML Site Map', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'It displays a HTML Site Map.', 'vk-all-in-one-expansion-unit' ) . $insert_item_description,
		'default'     => true,
		'include'     => 'sitemap-page/sitemap-page.php',
	);

	/*
		Call To Action
	*/
	$cta_description  = __( 'Display the CTA at the end of the post content.', 'vk-all-in-one-expansion-unit' );
	$cta_description .= '<br>';
	$cta_description .= __( 'The CTA stands for "Call to action" and this is the area that prompts the user behavior.', 'vk-all-in-one-expansion-unit' );
	$cta_description .= '<br>';
	$cta_description .= __( 'As an example, text message and a link button for induction to the free sample download page.', 'vk-all-in-one-expansion-unit' );

	$required_packages[] = array(
		'name'        => 'call_to_action',
		'title'       => __( 'Call To Action', 'vk-all-in-one-expansion-unit' ),
		'description' => $cta_description,
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_cta_settings',
				'enable_only' => 1,
			),
			array(
				'name'        => __( 'Contents setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'edit.php?post_type=cta',
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'call-to-action/call-to-action-config.php',
	);

	/*
		Insert Ads
	*/
	$required_packages[] = array(
		'name'        => 'insert_ads',
		'title'       => __( 'Insert ads', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Insert ads to content.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_Ads',
				'enable_only' => 1,
			),
		),
		'default'     => $is_block_theme ? false : true,
		'include'     => 'insert-ads.php',
	);

	/*
		Promotion Disclosure
	*/
	$required_packages[] = array(
		'name'        => 'promotion_alert',
		'title'       => __( 'Promotion Disclosure', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'If the article contains advertisements, it\'s essential to have a disclosure that general consumers can recognize.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'Using this feature, you can automatically insert the content set in ExUnit > Main Settings into the post.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_PA',
				'enable_only' => 1,
			),
		),
		'default'     => $is_block_theme ? true : true,
		'include'     => 'promotion-alert/config.php',
	);

	/*
		Related Posts
	*/
	$required_packages[] = array(
		'name'        => 'relatedPosts',
		'title'       => __( 'Related posts', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Print Related posts lists to post content bottom.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'Related posts are displayed based on tags, so please set tags for posts.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'related_posts/related_posts.php',
	);

	/*
		Auto Eye Catch
	*/
	$required_packages[] = array(
		'name'        => 'auto_eyecatch',
		'title'       => __( 'Automatic Eye Catch insert', 'vk-all-in-one-expansion-unit' ) . $deprecated,
		'description' => __( 'Display Eye Catch image at before content.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'auto-eyecatch/auto-eyecatch.php',
	);

	/**
	 * Defualt Thumbnail
	 */
	$required_packages[] = array(
		'name'        => 'default_thumbnail',
		'title'       => __( 'Default Thumbnail', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'You can set Default Thumbnail.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_default_thumbnail',
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'default-thumbnail/default-thumbnail.php',
	);

	/*
		Page Top Button
	*/
	$required_packages[] = array(
		'name'        => 'pagetop_button',
		'title'       => __( 'Page Top Button', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'The page top button is displayed in the lower right corner of the screen.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'pagetop-btn/pagetop-btn.php',
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_pagetop',
				'enable_only' => true,
			),
		),
	);

	/*
		Widget functions
	*/
	$required_packages[] = array(
		'name'          => 'Widget_plugins',
		'section_title' => __( 'Widget features', 'vk-all-in-one-expansion-unit' ),
	);

	/*
		Other Widgets
	*/
	$desk   = array();
	$desk[] = '<p>' . __( 'You can use various widgets.', 'vk-all-in-one-expansion-unit' ) . '</p>';
	$desk[] = '<ul>';
	$desk[] = '<li>' . __( 'VK_Recent Posts - display the link text and the date of the latest article title.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$desk[] = '<li>' . __( 'VK_Page content to widget - display the contents of the page to the widgets.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$desk[] = '<li>' . __( 'VK_Profile - display the profile entered in the widget.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$desk[] = '<li>' . __( 'VK_3PR area - display the 3PR area.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$desk[] = '<li>VK_' . __( 'categories/tags list', 'vk-all-in-one-expansion-unit' ) . __( 'Displays a categories, tags or format list.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$desk[] = '<li>VK_' . __( 'archive list', 'vk-all-in-one-expansion-unit' ) . __( 'Displays a list of archives. You can choose the post type and also to display archives by month or by year.', 'vk-all-in-one-expansion-unit' ) . '</li>';
	$desk[] = '</ul>';

	$required_packages[] = array(
		'name'        => 'otherWidgets',
		'title'       => __( 'Widgets', 'vk-all-in-one-expansion-unit' ),
		'description' => $desk,
		'attr'        => array(
			array(
				'name'        => __( 'Enable Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_setting_page#widget_enablation',
				'enable_only' => 1,
			),
			array(
				'name'        => __( 'Widget Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'widgets.php',
				'enable_only' => 1,
			),
		),
		'default'     => $is_block_theme ? false : true,
		'include'     => 'other-widget/other-widget.php',
	);

	/*
		Before loop widget area
	*/
	$required_packages[] = array(
		'name'        => 'archive_loop_before_widget_area',
		'title'       => __( 'Before loop widget area', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add widget area before loop at published post type archive page', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(

			/*
			No ATTR
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'edit.php?post_type=post_type_manage',
				'enable_only' => 1,
			),
			 */
		),
		'default'     => false,
		'include'     => 'add_archive_loop_before_widget_area.php',
	);

	/*
		Deactive functions
	*/
	$required_packages[] = array(
		'name'          => 'Deactive_plugins',
		'section_title' => __( 'Deactive features', 'vk-all-in-one-expansion-unit' ),
	);

	/**
	 * Disable Emoji.
	 */
	$required_packages[] = array(
		'name'        => 'disable_emoji',
		'title'       => __( 'Disable Emojis', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'You can disable emojis.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'If you do not using Emojis that I recommend to enable this function.', 'vk-all-in-one-expansion-unit' ) . __( 'If disable emoji that you can stop print emoji codes on html head and it bring to small effect of speeding up.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'disable-emojis.php',
	);

	/**
	 * Disable Core XML Sitemap.
	 */
	$required_packages[] = array(
		'name'        => 'disable_xml_sitemap',
		'title'       => __( 'Disable XML Sitemap', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Stop the XML Sitemap feature added from WordPress 5.5.', 'vk-all-in-one-expansion-unit' ) . '<br>' . __( 'If you already creating XML Sitemap by another Plugin that you can stop  native WordPress Sitemap function by this function.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'disable-xml-sitemap.php',
	);

	/**
	 * Disable Random Redirect.
	 *
	 * 転送機能があるときだけ出す。version_compare で '7.2' と比較すると 7.2-beta が対象外になる。
	 * Show the option only when the redirect exists. Comparing the version to '7.2' excludes 7.2 betas.
	 */
	if ( function_exists( 'wp_is_random_content_redirect_enabled' ) ) {
		$required_packages[] = array(
			'name'        => 'disable_random_redirect',
			'title'       => __( 'Disable Random Redirect', 'vk-all-in-one-expansion-unit' ),
			'description' => __( 'Stop the feature added from WordPress 7.2 that redirects /random/ to a randomly chosen published post.', 'vk-all-in-one-expansion-unit' ) . '<br>' . sprintf(
				/* translators: %s: link to the Permalink Settings screen. */
				__( 'After changing this setting, save the %s screen once without changing anything to apply it.', 'vk-all-in-one-expansion-unit' ),
				'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . __( 'Permalink Settings', 'vk-all-in-one-expansion-unit' ) . '</a>'
			),
			'default'     => false,
			'include'     => 'disable-random-redirect.php',
		);
	}

	/*
		Related to other plugins
	*/
	$required_packages[] = array(
		'name'          => 'other_plugins',
		'section_title' => __( 'Related to other plugins', 'vk-all-in-one-expansion-unit' ),
	);

	/*
		Contactform7AssetOptimize
	*/
	$required_packages[] = array(
		'name'        => 'Contactform7AssetOptimize',
		'title'       => __( 'Contactform7 Asset Optimize', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'unqueue Contact Form 7 assets at page of unuse form.', 'vk-all-in-one-expansion-unit' ) . '<br/>* ' . __( 'Do not activate if you using css/js optimize plugin like "Autoptimize".', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(),
		'default'     => false,
		'include'     => '/contactform7-asset-optimize.php',
	);

	/* Others */
	$required_packages[] = array(
		'name'          => 'others',
		'section_title' => __( 'Others', 'vk-all-in-one-expansion-unit' ),
	);

	/*
		Post Type Manager
	*/
	$required_packages[] = array(
		'name'        => 'post_type_manager',
		'title'       => __( 'Post Type Manager', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add custom post types and custom taxonomies.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'edit.php?post_type=post_type_manage',
				'enable_only' => 1,
			),
			( get_locale() === 'ja' ) ? array(
				'name'        => __( 'Learn more', 'vk-all-in-one-expansion-unit' ),
				'url'         => 'https://ex-unit.nagoya/ja/about/custom_post_type_manager',
				'target'      => '_blank',
				'enable_only' => false,
			) : null,
		),
		'default'     => true,
		'include'     => 'post-type-manager/post-type-manager-config.php',
	);

	/*
		Page exclude from wp_list_pages()
	*/
	$required_packages[] = array(
		'name'        => 'page_exclude_from_list_pages',
		'title'       => __( 'Exclude Page from Page List', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'You can exclude pages specified from the edit screen from the fixed page list (wp_list_pages).', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'page-exclude-from-list-pages/page-exclude-from-list-pages.php',
	);

	/*
		Smooth Scroll
	*/
	$required_packages[] = array(
		'name'        => 'smooth_scroll',
		'title'       => __( 'Smooth scroll', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add smooth scroll at anchor link in same page.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'smooth-scroll/smooth-scroll.php',
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_main_setting#vkExUnit_smooth',
				'enable_only' => true,
			),
		),
	);

	/*
		Icon Accessibility
	*/
	$required_packages[] = array(
		'name'        => 'icon_accessibility',
		'title'       => __( 'Font Awesome Icon Accessibility', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add aria-hidden="true" to Font Awesome icons to hide them from screen readers, improving accessibility', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'icon-accessibility/icon-accessibility.php',
	);

	/*
		Add Body Class
	*/
	$required_packages[] = array(
		'name'        => 'add_body_class',
		'title'       => __( 'Add body class', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Add "Post type", "Page slug" etc class name to the body class.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'add-body-class.php',
	);

	/*
		Nav Menu Class Custom
	*/
	$required_packages[] = array(
		'name'        => 'nav_menu_class_custom',
		'title'       => __( 'Navi menu class custom', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Current class tuning of navi menu.', 'vk-all-in-one-expansion-unit' ),
		'default'     => true,
		'include'     => 'nav-menu-class-custom/nav-menu-class-custom.php',
	);

	/*
		CSS customize
	*/
	$required_packages[] = array(
		'name'        => 'css_customize',
		'title'       => __( 'CSS customize', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'You can set Customize CSS.', 'vk-all-in-one-expansion-unit' ),
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'admin.php?page=vkExUnit_css_customize',
				'enable_only' => 1,
			),
		),
		'default'     => true,
		'include'     => 'css-customize/css-customize.php',
	);

	/*
		CSS Optimize
	*/
	$required_packages[] = array(
		'name'        => 'css_optimize',
		'title'       => __( 'CSS Optimize', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Optimize the CSS to speeding display.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'vk-css-optimize/vk-css-optimize-config.php',
		'attr'        => array(
			array(
				'name'        => __( 'Setting', 'vk-all-in-one-expansion-unit' ),
				'url'         => admin_url() . 'customize.php',
				'enable_only' => true,
			),
		),
	);

	/*
		Font Awesome
	*/
	$required_packages[] = array(
		'name'        => 'fontawesome',
		'title'       => __( 'Print link Font Awesome', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Print Font Awesome link tag to html head.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'font-awesome/font-awesome-config.php',
	);

	/*
		To be abolished in the coming days
	*/
	$required_packages[] = array(
		'name'        => 'disable_ping-back',
		'title'       => __( 'Disable ping back', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Disable xmlrpc ping back.', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'disable_ping-back.php',
		'hidden'      => true,
	);

	$required_packages[] = array(
		'name'        => 'disable_dashbord',
		'title'       => __( 'Disable dashbord', 'vk-all-in-one-expansion-unit' ),
		'description' => __( 'Disable dashbord', 'vk-all-in-one-expansion-unit' ),
		'default'     => false,
		'include'     => 'disable-dashbord.php',
		'hidden'      => true,
	);

	return $required_packages;
} // function veu_get_packages(){


$required_packages = veu_get_packages();

/**
 * Get all packages.
 */
function vkExUnit_get_packages() {
	return veu_get_packages();
}
