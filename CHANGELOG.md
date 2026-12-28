# CHANGELOG — Automatic Eye Catch

このプロジェクトの変更履歴です。見出しは `[通し番号] - 日付（app 版）`、日付は降順です。

- 通し番号 1〜14 は、git 履歴から遡って移設した過去の記録です。
- 見出しの app 版は `automatic_eye_catch.php` のプラグインヘッダ `Version:` と一致させます。

## [18] - 2026-12-28（0.5.6）

### Fixed
- 外部サイトの画像かどうかの判定（`include/eye_catch.php`）を、http/https のスキーム差で誤判定しないようスキームを揃えて比較するように修正した。`http://` で書かれた自サイトのアップロード画像（例: https 移行前に登録され `guid` が `http://` のまま残っている画像）が「外部画像」と誤判定され、再ダウンロードに失敗して No Image にフォールバックする問題を防ぐ。
- バージョンを 0.5.6 に更新

## [17] - 2026-12-28（0.5.5）

### Changed
- リポジトリを開発用（`tonkatsutei-com/automatic_eye_catch_dev`・非公開）と公開用（`tonkatsutei-com/automatic_eye_catch`・配布）の 2 つに分けた。
- 配布物から `PLAN.md`・開発用 `README.md`・`README.dist.md`・`tools/`・`.gitignore`・`.env.local` を外した（`tools/publish.ps1` が配布物だけを選別して公開リポジトリへ反映する）。
- 配布用 README（利用者向け）を `README.dist.md` として分離した。リポジトリの `README.md` は開発用（Cline 向け）とし、配布物には `README.dist.md` を `README.md` として含める。
- `.gitignore` に `.env.local` を追加し、機密設定を git 追跡外にした。

### Docs
- 開発用 `README.md` にリポジトリの役割・配布手順・機密ファイルを追記した。
- 配布用 README の内容を利用者向け（機能・No Image・インストール・更新・変更履歴）に整理した。

## [16] - 2026-12-28（0.5.5）

### Added
- アイキャッチ設定の優先順位に「3. メディアに登録済みの No Image があればそれを設定し、無ければ 4 へ」を明示した（`include/no_image.php` の `find_registered_id()` / `get_or_register_id()`）。

### Fixed
- No Image がメディアに複数登録される問題を修正。
  - 添付を見分ける目印（postmeta `_automatic_eye_catch_no_image`）を付与し、オプションが失われても既存の No Image を再利用する。
  - 旧版が登録した `no_image*.png` もファイル名から検出して再利用する。
  - 登録処理を MySQL の名前付きロック（`GET_LOCK`）で直列化し、ロック内で再確認してから登録する（並行リクエストによる重複登録を防止）。
  - `get_post(0)` がグローバル `$post` を返すため、`no_image_id` 未保存時に「削除済み」判定をすり抜けていた問題を修正。
  - `media_handle_sideload()` が `WP_Error` を返した時に文字列キャストで致命的エラーとなり、オプションが保存されず再登録されていた問題を修正。
- 未登録画像の探索でファイル名が `AdobeStock_407233108-scaled.jpeg` に固定されていたのを修正（記事中の画像のファイル名を使う）。

### Changed
- 添付 ID の取得結果を `(int)` に統一した。
- 過去に重複登録された No Image は自動削除せず、最も古い 1 件を再利用する（残りは手動で削除する）。

## [15] - 2026-12-28（0.5.4）

### Fixed
- 未設定記事を検索する SQL がテーブル名（`wp_postmeta` / `wp_posts`）を直書きしていたため、テーブルプレフィックス変更環境で動作しなかった問題を修正（`$wpdb->prefix` を使用）。
- 添付 ID 検索の `LIKE` 条件でファイル名をエスケープしていなかった問題を修正（`$wpdb->prepare()`＋`$wpdb->esc_like()`）。
- 未登録画像の探索で `exec('find ...')` に依存していた処理を PHP ネイティブの探索へ置換（`exec` 無効環境でも動作）。
- `wp-image-*` クラスからの添付 ID 抽出が現代の `img` タグ出力と合わず、偶然動作していた状態を修正（正規表現による抽出へ変更）。

### Changed
- プラグインヘッダ `Description` から HTML（`<a>` タグ）を除去。
- 変数名の誤記を修正（`$flug` → `$flag`、`$gaibu_flug` → `$is_external`）。
- 実効性の無い `WP_MEMORY_LIMIT` の定義を削除。
- プラグインヘッダに `Text Domain: automatic_eye_catch` を追加。
- バージョン履歴の埋め込みコメントを廃止し、`CHANGELOG.md` へ一本化。
- 未使用の import（`eye_catch.php` の `_options`、`no_image.php` の `_eye_catch`）を削除。

### Docs
- `README.md`・`PLAN.md`・`CHANGELOG.md` を新規作成。

## [14] - 2025-02-26（0.5.3）

### Fixed
- `insert_attachment_from_url()` で E_ERROR の時は `null` を返すようにした。

## [13] - 2024-06-28（0.5.2）

### Fixed
- アップロードはしているがメディアに登録されていないときは登録するようにした。

## [12] - 2024-06-28（0.5.1）

### Fixed
- img の実体が無くなっている場合も No Image を設定するようにした。

## [11] - 2024-06-28（0.5.0）

### Fixed
- WordPress によって自動リサイズされた画像に URL が差し変わっていても、アイキャッチが設定されるようにした。
- No Image が何枚も登録されないようにした。

## [10] - 2023-10-21（0.4.1）

### Fixed
- 不具合修正。

## [9] - 2023-10-21（0.4.0）

### Changed
- 記事投稿の判定を変更（`publish_post` → `*_to_publish`）。
- `WP_MEMORY_LIMIT` を 256M から 512M へ変更。

## [8] - 2023-01-13（0.3.2）

### Changed
- 説明文にマニュアルのリンクを入れた。

## [7] - 2023-01-13（0.3.1）

### Changed
- 説明文にマニュアルのリンクを入れた。

## [6] - 2023-01-13（0.3.0）

### Changed
- GitHub（tonkatsutei-com）にて公開。

## [5] - 2023-01-10（0.2.2）

### Changed
- `main.php` → `automatic_eye_catch.php` へファイル名変更。

## [4] - 2023-01-10（0.2.1）

### Fixed
- Image Size Manager のコードが一部残っていたのを削除。

## [3] - 2023-01-09（0.2.0）

### Added
- 未設定記事を検索してアイキャッチを設定する機能。`init` 時に新しい方から 5 記事ずつ処理する。

## [2] - 2023-01-09（0.1.0）

### Added
- No Image を追加。
- 更新時も発動するようにした。

## [1] - 2023-01-09（0.0.0）

### Added
- GitHub にて初版公開。
