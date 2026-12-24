# noReitaの設置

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

運用開始後は[バックアップ手順](backup.md)も確認してください。
