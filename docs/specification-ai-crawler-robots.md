# AI クローラーの robots.txt 設定

## 仕様

機能名 `ai_crawler_robots`。SEO グループで初期状態は有効。チェックは拒否を意味し、初期値は全解除。無効化すると出力への追記が止まる。
サイト別 option `vkExUnit_ai_crawler_robots` に拒否したキーのみ `['gptbot' => true]` の形で保存する。保存・読み出し両方で検証し、受け付ける値は true / 1 / '1' のみ。null は全解除。削除設定が有効な場合のアンインストール対象。

`robots_txt` 優先度99で末尾に `User-agent: 名前` と `Disallow: /` を追加する。既存内容は削除・編集しない。拒否が空ならバイト単位で変更しない。同名 User-agent は大文字小文字を区別せず既存指定を優先。コメントと空行を除いた最終行が User-agent の場合は全追記を止める。検索エンジン非表示設定でも追記する。

## 初期一覧

| キー / User-agent | 用途 |
| --- | --- |
| gptbot / GPTBot | 学習 |
| claudebot / ClaudeBot | 学習 |
| google-extended / Google-Extended | Google 検索以外の AI 学習と回答 |
| ccbot / CCBot | 公開データ集と学習 |
| applebot-extended / Applebot-Extended | 学習 |
| meta-externalagent / Meta-ExternalAgent | 学習と製品改善 |
| oai-searchbot / OAI-SearchBot | 検索 |
| claude-searchbot / Claude-SearchBot | 検索 |
| perplexitybot / PerplexityBot | 検索 |
| meta-webindexer / Meta-WebIndexer | 回答の引用とリンク |

学習用6件と検索用4件の2グループ。用途の影響説明はグループごとに1回表示する。ユーザー操作によるアクセス用のクローラーは初期一覧に含めない。

## 拡張

`veu_ai_crawler_robots_agents` はキーごとの `user_agent` / `label` / `description` / `purpose` 配列を受け取る。キーと user_agent は英字・ハイフン・アンダースコアのみ。label と description は文字列必須。user_agent の重複は最初を優先。purpose は training / search、それ以外と省略は other に表示。不正な項目は捨て、出力時はエスケープする。フィルターで追加された新項目も拒否未選択から始まる。

## 画面と警告

機能全体（説明・警告・保存）、学習用、検索用、条件付きその他、反映の確認、表示設定との関係の順。各情報のまとまりを form-table の独立した行に配置する。robots.txt と表示設定へのリンクを設ける。英語原文を文単位で翻訳可能にする。

実ファイルを get_home_path() で検出し、`notice notice-warning inline` で警告する。警告時もチェックボックスは有効。

> A robots.txt file was found on your server. That file takes priority, so the settings below have no effect. Add the crawlers you want to block directly to the robots.txt file on your server.

公開URLが下位階層、または基本パーマリンクの場合も同位置に案内する。

> WordPress cannot serve robots.txt at the domain root with this site URL or plain permalinks. Add the crawlers you want to block directly to the robots.txt file on your server.

コード確認: WordPress の WP_Rewrite::rewrite_rules() は permalink_structure が空なら空配列を返し、公開 home URL の path がルートでなければ robots.txt のルールを生成しない。WP::parse_request() はその rewrite ルールで robots クエリを設定するため、通常の /robots.txt では本フィルターが呼ばれない。サーバー独自の転送や CDN 配信は検出対象外。実ファイルは編集しない。

## 確認範囲

PHPUnit: 初期一覧、値の検証、全解除、既存内容の保持、同名・未完グループ、非公開設定、フィルター経由の不正値と画面エスケープ。E2E: `tests/e2e/ai-crawler-robots.spec.ts` で画面保存→拒否出力→全解除→元の出力を確認。E2E 実行はディレクターへ引き継ぐ。
