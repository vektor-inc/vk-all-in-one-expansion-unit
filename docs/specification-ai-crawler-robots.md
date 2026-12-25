# AI クローラーの robots.txt 設定

## 仕様

機能名 `ai_crawler_robots`。SEO グループで初期状態は有効。チェックは拒否を意味し、初期値は全解除。無効化すると出力への追記が止まる。
サイト別 option `vkExUnit_ai_crawler_robots` に拒否したキーのみ `['gptbot' => true]` の形で保存する。保存・読み出し両方で検証し、受け付ける値は true / 1 / '1' のみ。null は全解除。削除設定が有効な場合のアンインストール対象。

`robots_txt` 優先度99で末尾に `User-agent: 名前` と `Disallow: /` を追加する。既存内容は削除・編集しない。拒否が空ならバイト単位で変更しない。同名 User-agent は大文字小文字を区別せず既存指定を優先。最後の User-agent より後に Allow または Disallow が無い未完グループでは全追記を止め、元の内容をバイト単位で返す。User-agent 行で未完、Allow / Disallow 行（値が空でも可）で完了とし、コメント・空行・Crawl-delay・Sitemap などは状態を変えない。ディレクティブ名の大文字小文字とコロン前後の空白を許容し、LF / CRLF / CR を区切りとして扱う。検索エンジン非表示設定でも追記する。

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

`veu_ai_crawler_robots_agents` はキーごとの `user_agent` / `label` / `description` / `purpose` 配列を受け取る。キーは英数字・ハイフン・アンダースコア（数字だけのキーも可）。user_agent は英字・ハイフン・アンダースコアのみ。label と description は文字列必須。user_agent の重複は最初を優先。purpose は training / search、それ以外と省略は other に表示。不正な項目は捨て、出力時はエスケープする。フィルターで追加された新項目も拒否未選択から始まる。

## 画面と警告

機能全体（説明・警告・保存）、学習用、検索用、条件付きその他、反映の確認、表示設定との関係の順。各情報のまとまりを form-table の独立した行に配置する。専用クラス `veu-ai-crawler-table` を設け、782px 以下では全行の見出しの上 padding を 20px にして情報グループ間の余白を確保する。robots.txt と表示設定へのリンクを設ける。英語原文を文単位で翻訳可能にする。

実ファイルを get_home_path() で検出し、`notice notice-warning inline` で警告する。警告時もチェックボックスは有効。

> A robots.txt file was found on your server. That file takes priority, so the settings below have no effect. Add the crawlers you want to block directly to the robots.txt file on your server.

公開URLが下位階層なら、ドメイン直下の robots.txt に直接追記するよう案内する。

> Your public site URL is in a subdirectory, so these settings cannot be applied to robots.txt at the domain root. Add the crawlers you want to block directly to the robots.txt file on your server.

実ファイルも下位階層もない場合に限り、基本パーマリンクなら設定変更を案内する。実ファイルや下位階層との併発時は、パーマリンク変更で解決すると誤解されないよう直接追記の案内を優先する。

> With plain permalinks, WordPress cannot serve robots.txt. Change the permalink structure in Settings > Permalinks to apply these settings.

リンクは `Open Settings > Permalinks`（パーマリンク設定）、`Open robots.txt (new tab)`（ドメイン直下、新しいタブ、noopener noreferrer）、`Open Settings > Reading`（表示設定）。冒頭説明は「選択・保存」と「robots.txt による依頼・従うかはクローラー次第」の2段落。Check the result は「確認・実ファイル」と「同名指定の優先」の2段落。Google-Extended の標準説明の Search Console は https://search.google.com/search-console へのリンク（`target="_blank" rel="noopener noreferrer"` で新しいタブ）にする。翻訳の原文は変更せず、許可するリンク属性は href / target / rel に限定する。フィルターで変更した説明は任意の HTML を許可せず、プレーンテキストで表示する。

コード確認: WordPress の WP_Rewrite::rewrite_rules() は permalink_structure が空なら空配列を返し、公開 home URL の path がルートでなければ robots.txt のルールを生成しない。WP::parse_request() はその rewrite ルールで robots クエリを設定するため、通常の /robots.txt では本フィルターが呼ばれない。サーバー独自の転送や CDN 配信は検出対象外。実ファイルは編集しない。

## 確認範囲

PHPUnit: 初期一覧、値の検証、全解除、既存内容の保持、同名グループ、下表の未完判定（追記しない場合のバイト単位一致）、非公開設定、フィルター経由の不正値・数字入りキーと画面エスケープ、条件別警告・リンク（Search Console の target / rel を含む）・段落。E2E: `tests/e2e/ai-crawler-robots.spec.ts` で画面保存→拒否出力と既存内容の完全保持→全解除→元の出力を確認。E2E 実行はディレクターへ引き継ぐ。

### 既存グループの追記判定

GPTBot のみ拒否選択した場合。表の `\n` は LF を表す。追記する場合も既存内容はバイト単位で保持する。

| 既存の robots.txt | 追記 |
| --- | --- |
| 空文字 | する |
| `User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n`（WordPress 標準） | する |
| `User-agent: *` | しない |
| `User-agent: *\nCrawl-delay: 10` | しない |
| `User-agent: *\nSitemap: https://example.org/sitemap.xml` | しない |
| `User-agent: *\nDisallow: /private/\nUser-agent: bingbot\nCrawl-delay: 10` | しない |
| `User-agent: *\nUser-agent: bingbot\nDisallow: /private/` | する |
| `User-agent: *\nDisallow:` | する |
| `User-agent: *\nAllow: /` | する |
| `User-agent: *\nDisallow: /private/\nSitemap: https://example.org/sitemap.xml` | する |
| `User-agent: *\n# comment\n\nCrawl-delay: 10 # comment\n` | しない |
| `User-agent: *\n# comment\n\nDisallow: # comment\n` | する |
| `uSeR-aGeNt: *\ncRaWl-DeLaY: 10` | しない |
| `uSeR-aGeNt: *\ndIsAlLoW: /` | する |
| ` User-agent \t: * \n Crawl-delay : 10 ` | しない |
| ` User-agent \t: * \n Allow \t: / ` | する |
| `User-agent: *\r\nSitemap: https://example.org/sitemap.xml\r\n` | しない |
| `User-agent: *\r\nDisallow:\r\n` | する |
| `User-agent: *\rCrawl-delay: 10\r` | しない |
| `User-agent: *\rAllow: /\r` | する |
| `# User-agent: *\n\n` | する |
| `User-agent: *\nNot-Allow: /\nDisallow-other: /` | しない |
| `User-agent: gPtBoT\nAllow: /` | しない（同名の既存指定を優先） |
