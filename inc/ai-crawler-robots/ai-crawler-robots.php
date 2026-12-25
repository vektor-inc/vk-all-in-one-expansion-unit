<?php
/**
 * AI crawler robots.txt settings.
 * AI クローラーの robots.txt 設定.
 *
 * @package Vk_All_In_One_Expansion_Unit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get validated crawler definitions.
 * 検証済みのクローラー一覧を取得する.
 *
 * @return array Crawler definitions. / クローラー一覧.
 */
function veu_ai_crawler_robots_agents() {
	$agents   = array(
		'gptbot'             => array(
			'user_agent'  => 'GPTBot',
			'label'       => 'GPTBot',
			'description' => __( 'OpenAI collects content to train AI models such as those behind ChatGPT.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'training',
		),
		'claudebot'          => array(
			'user_agent'  => 'ClaudeBot',
			'label'       => 'ClaudeBot',
			'description' => __( 'Anthropic collects content to train AI models such as Claude.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'training',
		),
		'google-extended'    => array(
			'user_agent'  => 'Google-Extended',
			'label'       => 'Google-Extended',
			'description' => __( 'The name used to opt out of training and answers in Google AI outside Google Search, such as Gemini.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'Blocking it does not affect how your site appears or ranks in Google Search.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'AI Overviews in Search are not covered; manage them in Search Console.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'training',
		),
		'ccbot'              => array(
			'user_agent'  => 'CCBot',
			'label'       => 'CCBot',
			'description' => __( 'Common Crawl collects content to build a web dataset that anyone can use.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'The dataset is also used to train AI.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'training',
		),
		'applebot-extended'  => array(
			'user_agent'  => 'Applebot-Extended',
			'label'       => 'Applebot-Extended',
			'description' => __( 'The name used to opt out of training Apple\'s AI models.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'Even if you block it, your site may still appear in Apple\'s search results.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'training',
		),
		'meta-externalagent' => array(
			'user_agent'  => 'Meta-ExternalAgent',
			'label'       => 'Meta-ExternalAgent',
			'description' => __( 'Meta collects content to train AI and improve its products.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'training',
		),
		'oai-searchbot'      => array(
			'user_agent'  => 'OAI-SearchBot',
			'label'       => 'OAI-SearchBot',
			'description' => __( 'OpenAI visits your site to find pages to present in ChatGPT search.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'search',
		),
		'claude-searchbot'   => array(
			'user_agent'  => 'Claude-SearchBot',
			'label'       => 'Claude-SearchBot',
			'description' => __( 'Anthropic visits your site to find pages to present in Claude\'s search.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'search',
		),
		'perplexitybot'      => array(
			'user_agent'  => 'PerplexityBot',
			'label'       => 'PerplexityBot',
			'description' => __( 'The AI search service Perplexity visits your site to find pages to present in its answers.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'search',
		),
		'meta-webindexer'    => array(
			'user_agent'  => 'Meta-WebIndexer',
			'label'       => 'Meta-WebIndexer',
			'description' => __( 'Meta visits your site to find pages to cite or link to in Meta\'s AI answers.', 'vk-all-in-one-expansion-unit' ),
			'purpose'     => 'search',
		),
	);
	$filtered = apply_filters( 'veu_ai_crawler_robots_agents', $agents );
	$valid    = array();
	$names    = array();
	// Reject injected lines and duplicate agents from filters.
	// フィルター経由でも行の挿入や重複を許可しない.
	foreach ( (array) $filtered as $key => $agent ) {
		if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/D', (string) $key ) || ! is_array( $agent ) || ! isset( $agent['user_agent'], $agent['label'], $agent['description'] ) ) {
			continue;
		}
		if ( ! is_string( $agent['user_agent'] ) || ! preg_match( '/^[a-zA-Z_-]+$/D', $agent['user_agent'] ) || ! is_string( $agent['label'] ) || ! is_string( $agent['description'] ) ) {
			continue;
		}
		$name = strtolower( $agent['user_agent'] );
		if ( isset( $names[ $name ] ) ) {
			continue; }
		$names[ $name ]   = true;
		$agent['purpose'] = isset( $agent['purpose'] ) && in_array( $agent['purpose'], array( 'training', 'search' ), true ) ? $agent['purpose'] : 'other';
		// Only the built-in description receives the trusted Search Console link.
		// フィルターで変更した説明はプレーンテキストのまま扱う.
		$agent['search_console_link'] = isset( $agents[ $key ] ) && 'google-extended' === $key && $agent['description'] === $agents[ $key ]['description'];
		$valid[ $key ]                = $agent;
	}
	return $valid;
}

/**
 * Validate stored and submitted values; null clears all selections.
 * 保存値と取得値を検証する.全解除の null は空配列にする.
 *
 * @param mixed $input Input value. / 入力値.
 * @return array Blocked crawlers. / 拒否した項目.
 */
function veu_ai_crawler_robots_sanitize( $input ) {
	$output = array();
	foreach ( veu_ai_crawler_robots_agents() as $key => $agent ) {
		if ( is_array( $input ) && isset( $input[ $key ] ) && in_array( $input[ $key ], array( true, 1, '1' ), true ) ) {
			$output[ $key ] = true;
		}
	}
	return $output;
}

/**
 * Append selected blocking rules while preserving existing directives.
 * 既存の指定を保ち、選択した拒否指定を追記する.
 *
 * @param string $output Existing robots.txt. / 既存の robots.txt.
 * @return string Filtered robots.txt. / 加工した robots.txt.
 */
function veu_ai_crawler_robots_output( $output ) {
	$options = veu_ai_crawler_robots_sanitize( get_option( 'vkExUnit_ai_crawler_robots', array() ) );
	if ( ! $options ) {
		return $output; }
	// Avoid joining blocking rules to an unfinished group.
	// 未完のグループに拒否指定が連結されることを防ぐ.
	$lines      = preg_split( '/\r\n|\r|\n/', $output );
	$unfinished = false;
	$existing   = array();
	foreach ( $lines as $line ) {
		$line = trim( preg_replace( '/#.*$/', '', $line ) );
		if ( '' === $line ) {
			continue; }
		// Only Allow / Disallow ends a group; Sitemap and Crawl-delay do not.
		// Sitemap や Crawl-delay で未完グループを完了扱いにしない.
		if ( preg_match( '/^User-agent\s*:/i', $line ) ) {
			$unfinished = true;
		} elseif ( preg_match( '/^(Allow|Disallow)\s*:/i', $line ) ) {
			$unfinished = false;
		}
		if ( preg_match( '/^User-agent\s*:\s*(\S+)\s*$/i', $line, $match ) ) {
			$existing[] = strtolower( $match[1] );
		}
	}
	if ( $unfinished ) {
		return $output; }
	$rules = '';
	foreach ( veu_ai_crawler_robots_agents() as $key => $agent ) {
		if ( isset( $options[ $key ] ) && ! in_array( strtolower( $agent['user_agent'] ), $existing, true ) ) {
			$rules .= 'User-agent: ' . $agent['user_agent'] . "\nDisallow: /\n\n";
		}
	}
	return '' === $rules ? $output : $output . "\n\n" . $rules;
}
add_filter( 'robots_txt', 'veu_ai_crawler_robots_output', 99 );

/**
 * Register the shared settings form.
 * 共通設定フォームに登録する.
 *
 * @return void
 */
function veu_ai_crawler_robots_register() {
	vkExUnit_register_setting( __( 'AI crawlers', 'vk-all-in-one-expansion-unit' ), 'vkExUnit_ai_crawler_robots', 'veu_ai_crawler_robots_sanitize', 'veu_ai_crawler_robots_admin' );
}
add_action( 'veu_package_init', 'veu_ai_crawler_robots_register' );

/**
 * Render the settings screen.
 * 設定画面を表示する.
 *
 * @return void
 */
function veu_ai_crawler_robots_admin() {
	$options = veu_ai_crawler_robots_sanitize( get_option( 'vkExUnit_ai_crawler_robots', array() ) );
	echo '<div class="sectionBox"><h3>' . esc_html__( 'AI crawlers', 'vk-all-in-one-expansion-unit' ) . '</h3>';
	echo '<p>' . esc_html( __( 'You can block programs that collect your site\'s content for AI (crawlers) one by one.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'Check the ones you want to block, then save.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'No blocking rule is added for unchecked crawlers.', 'vk-all-in-one-expansion-unit' ) ) . '</p><p>' . esc_html( __( 'Blocking uses robots.txt to ask that your entire site be excluded.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'It is up to each crawler to honor this request.', 'vk-all-in-one-expansion-unit' ) ) . '</p>';
	$warnings = array();
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( file_exists( get_home_path() . 'robots.txt' ) ) {
		$warnings[] = __( 'A robots.txt file was found on your server.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'That file takes priority, so the settings below have no effect.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'Add the crawlers you want to block directly to the robots.txt file on your server.', 'vk-all-in-one-expansion-unit' );
	}
	if ( trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' ) !== '' ) {
		$warnings[] = __( 'Your public site URL is in a subdirectory, so these settings cannot be applied to robots.txt at the domain root.', 'vk-all-in-one-expansion-unit' ) . ' ' . __( 'Add the crawlers you want to block directly to the robots.txt file on your server.', 'vk-all-in-one-expansion-unit' );
	}
	// A physical file takes priority even after changing permalinks.
	// 実ファイルがある場合はパーマリンク変更で解決すると案内しない.
	if ( ! $warnings && ! get_option( 'permalink_structure' ) ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'With plain permalinks, WordPress cannot serve robots.txt.', 'vk-all-in-one-expansion-unit' ) . ' ' . esc_html__( 'Change the permalink structure in Settings > Permalinks to apply these settings.', 'vk-all-in-one-expansion-unit' ) . ' <a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Open Settings > Permalinks', 'vk-all-in-one-expansion-unit' ) . '</a></p></div>';
	}
	foreach ( $warnings as $warning ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html( $warning ) . '</p></div>'; }
	$groups = array(
		'training' => __( 'For AI training', 'vk-all-in-one-expansion-unit' ),
		'search'   => __( 'For AI search', 'vk-all-in-one-expansion-unit' ),
		'other'    => __( 'Other', 'vk-all-in-one-expansion-unit' ),
	);
	$agents = veu_ai_crawler_robots_agents();
	echo '<table class="form-table veu-ai-crawler-table" role="presentation">';
	foreach ( $groups as $purpose => $label ) {
		$members = array_filter(
			$agents,
			function ( $agent ) use ( $purpose ) {
				return $agent['purpose'] === $purpose;
			}
		);
		if ( ! $members ) {
			continue; }
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
		foreach ( $members as $key => $agent ) {
			echo '<p><label><input type="checkbox" name="vkExUnit_ai_crawler_robots[' . esc_attr( $key ) . ']" value="1" ' . checked( isset( $options[ $key ] ), true, false ) . ' aria-describedby="ai-crawler-' . esc_attr( $key ) . '"> ';
			$description = esc_html( $agent['description'] );
			if ( $agent['search_console_link'] ) {
				$description = str_replace( 'Search Console', '<a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer">Search Console</a>', $description );
			}
			/* translators: %s: Crawler name. */
			echo esc_html( sprintf( __( 'Block %s', 'vk-all-in-one-expansion-unit' ), $agent['label'] ) ) . '</label><br><span class="description" id="ai-crawler-' . esc_attr( $key ) . '">' . wp_kses(
				$description,
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			) . '</span></p>';
		}
		if ( 'training' === $purpose ) {
			echo '<p>' . esc_html( __( 'Blocking asks that your site\'s content not be used for AI training from now on.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'Content already collected cannot be withdrawn.', 'vk-all-in-one-expansion-unit' ) ) . '</p>'; }
		if ( 'search' === $purpose ) {
			echo '<p>' . esc_html( __( 'Blocking makes your site less likely to appear in AI answers.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'Leave these unchecked if you want visitors from AI answers.', 'vk-all-in-one-expansion-unit' ) ) . '</p>'; }
		echo '</fieldset></td></tr>';
	}
	echo '<tr><th scope="row">' . esc_html( __( 'Check the result', 'vk-all-in-one-expansion-unit' ) ) . '</th><td><p>' . esc_html( __( 'After saving, open robots.txt and check that the crawlers you blocked are listed.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'If there is a robots.txt file on your server, that file takes priority and these settings have no effect.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'Add the rules directly to that file.', 'vk-all-in-one-expansion-unit' ) ) . '</p><p>' . esc_html( __( 'If robots.txt already has rules for the same crawler name, those rules take priority and ExUnit does not add its own.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'To change them, edit the original rules.', 'vk-all-in-one-expansion-unit' ) ) . '</p>';
	echo '<a href="' . esc_url( preg_replace( '#^(https?://[^/]+).*$#', '$1/robots.txt', home_url( '/' ) ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( __( 'Open robots.txt (new tab)', 'vk-all-in-one-expansion-unit' ) ) . '</a></td></tr>';
	echo '<tr><th scope="row">' . esc_html( __( 'Relation to Reading Settings', 'vk-all-in-one-expansion-unit' ) ) . '</th><td><p>' . esc_html( __( 'Turning on "Discourage search engines from indexing this site" does not block AI crawlers.', 'vk-all-in-one-expansion-unit' ) ) . ' ' . esc_html( __( 'Check the crawlers you want to block on this screen as well.', 'vk-all-in-one-expansion-unit' ) ) . '</p>';
	echo '<a href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">' . esc_html( __( 'Open Settings > Reading', 'vk-all-in-one-expansion-unit' ) ) . '</a></td></tr>';
	echo '</table>';
	submit_button();
	echo '</div>';
}
