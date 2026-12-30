# noReitaの設置

日本語 · [English](en/setup.md) · [简体中文](zh-Hans/setup.md) · [繁體中文](zh-Hant/setup.md) · [한국어](ko/setup.md) · [Español](es/setup.md) · [Português](pt/setup.md)

掲示板を新規に設置する方向けの手順です。既存の掲示板には[更新手順](update.md)を使ってください。

1. [必要環境](requirements.md)で、PHP 8.2以上、必要な拡張、SQLiteのバージョン、アクセス拒否設定を確認します。
2. [最新リリース](https://github.com/sakots/noReita/releases/latest)の配布ファイルを展開し、その中の `noreita/` をサーバーへアップロードします。隠しファイルの `.htaccess` も転送してください。配布ファイルにはPHPの依存ライブラリが含まれます。
3. `noreita/config.local.example.php` を `config.local.php` にコピーします。配布既定値の `config.php` は直接変更しません。最低限、管理者パスワードと末尾に `/` を付けた公開URLを設定します。

```php
<?php
return [
  'admin' => ['password' => '推測されにくい管理者パスワード'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. 掲示板を開き、テスト投稿ができること、管理画面にログインできること、[非公開ファイルやディレクトリがHTTPで取得できないこと](requirements.md)を確認します。

## 運用設定

- **お絵かきアプリ:** 既定では [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/) にあるアプリを読み込みます。設置場所を変える場合は `config.local.php` の `paths` を変更します。
- **画像・描画動画のアップロード:** 有効・無効は `features.image_upload`、WebPへの変換は `features.upload_webp` で設定します。通常画像の上限は `limits.upload_kb`、`limits.image_width`、`limits.image_height`、縮小先の上限は `limits.upload_resize_width` と `limits.upload_resize_height` です。描画動画・生成PNG・リクエスト全体にはそれぞれ `limits.paint_work_kb`、`limits.paint_image_kb`、`limits.paint_request_kb` が適用されます。
- **日記モード:** `features.diary_mode` を有効にすると新規投稿が管理者限定になります。`features.diary_allow_public_replies` で一般利用者の返信を許可するか選べます。
- **テーマと配色:** テーマは `paths.theme` で選びます。edaでは管理画面の「テーマカラー」から配色を保存できます。既定のedaでは `noreita/theme/eda/theme_settings.db` が初回起動時に作成されるため、テーマディレクトリにPHPの書き込み権限が必要です。DBのHTTPアクセスは禁止し、ファイルの既定権限は `0600` です。

## ShiPainter NEOを試す

ShiPainter NEOは現在ベータ版で、既定では無効です。試す掲示板では `config.local.php` の `features` に `'shipainter_neo' => true` を追加します。既定では `https://oekakibbs.moe/apps/sneo/` の `s-neo.js` と `s-neo.css` を読み込みます。別の配備先を使う場合は `paths.shipainter_neo` に末尾が `/` のディレクトリを指定してください。

掲示板で **ShiPainter NEO** を選んで描画し、ツールの「投稿」から掲示板の投稿フォームへ進みます。本文を添えて投稿し、画像の使用ツールに **ShiPainter NEO** と表示されることを確認してください。返信のお絵かきと、静止画からの続き描きにも使えます。レイヤーは画像と同じ場所に `.npch` として保存され、「続きを描く」で元に戻ります（ShiPainterNEO 1.0.0α9以降）。非表示のレイヤーも含むため、ファイルを取得した人には見えます。合計が `limits.paint_work_kb` を超える場合は、画像だけを投稿するか確認します。「アニメーション記録」を有効にして描くと、描いた手順も `.npch` に入り、投稿の「動画」から再生できます。途中で消した絵も手順に残ります。手順だけで上限を超える場合は、手順を除いて投稿するか確認します。

ShiPainter NEOで投稿した絵の「続きを描く」で「動画から」を選べる場合、ツールはShiPainter NEOに固定されます。「動画から」はレイヤーと前回までの手順を引き継ぎます。今の版で読める手順なら、「戻る」で以前の操作も取り消せます。同じ画面で「画像から」を選ぶと、レイヤーや手順を引き継がず、1枚の画像から始めます。手順が無くレイヤーだけがある絵は、ツールにShiPainter NEOを選ぶとレイヤーを引き継ぎます。

描画画面のパレット欄（動的パレット）は、PaintBBS NEOと同じように使えます（ShiPainterNEO 1.0.0β15以降）。投稿フォームで選んだパレットの読み込み、14色の入れ替え・保存・明るさの変更、マトリクス、グラデーションに対応します。「FIT」で描画画面とパレット欄を画面いっぱいに広げることもできます（ShiPainterNEO 1.0.0β16以降）。拡大の倍率は、元の表示に戻してもそのままです。PaintBBS NEO専用の「TOOL」は表示しません。

`security.click_count`・`security.timer`（続きを描くときは `security.continue_click_count`・`security.continue_timer`）を設定すると、手数や時間の足りない絵は投稿できず、`security.failure_url` に移ります（ShiPainterNEO 1.0.0α20以降）。保存した下書きがあれば、同じブラウザーで同じ描画画面を開き直すと復元できます。ShiPainterNEO β2の `send_header_count`・`send_header_timer` は手数・時間を投稿データに載せる別の設定で、noReitaは指定しません。

運用開始後は[バックアップ手順](backup.md)も確認してください。
