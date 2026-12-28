# Automatic Eye Catch

記事のアイキャッチ画像を自動的に設定する WordPress プラグインです。

- ユーザーズマニュアル: https://manual.tonkatsutei.com/aec/
- 配布元: https://github.com/tonkatsutei-com/automatic_eye_catch
- 作者: ton活亭（https://twitter.com/tonkatsutei）

## 機能
- 記事を公開したとき、アイキャッチ画像が未設定なら自動的に設定します。
- 設定する画像は、次の優先順位で決まります。
  1. すでにアイキャッチが設定されている場合は、何もしません。
  2. 記事中の最初の画像（`<img>`）をアイキャッチに設定します。
  3. 記事中から画像を特定できない場合は、メディアに登録済みの No Image をアイキャッチに設定します。
  4. 登録済みの No Image が無い場合は、No Image をメディアに登録して設定します。
- アイキャッチが未設定の公開記事は、サイトの動作中（`init`）に新しい順で最大 5 件まで処理されます。

## No Image について
- No Image は同梱の PNG をメディアに 1 件だけ登録し、再利用します。
- 過去に複数登録された No Image は自動では削除しません。不要なものはメディアから手動で削除してください。

## インストール
インストールと設定の手順は、[ユーザーズマニュアル](https://manual.tonkatsutei.com/aec/) を参照してください。

## 更新
- WordPress 管理画面のプラグイン更新から自動更新できます（配布元リポジトリの `master` ブランチから配信されます）。
- 自動更新には Plugin Update Checker を使用しています。

## 変更履歴
変更履歴は `CHANGELOG.md` を参照してください。
