# 更新手順 / update

日本語 · [English](en/update.md) · [简体中文](zh-Hans/update.md) · [繁體中文](zh-Hant/update.md) · [한국어](ko/update.md) · [Español](es/update.md) · [Português](pt/update.md)

新しいリリースへ安全に更新する方法です

## 更新前にバックアップするもの・上書きしてはいけないもの

- `config.local.php`
- SQLiteデータベース（*.dbファイル）
- 投稿画像
- サムネイル
- セッションなど

`config.php`はv4から配布既定値となり、更新時に上書きします。設置者固有の設定は
`config.local.php`だけに記述してください。新しい既定項目は更新された`config.php`から
自動的に取り込まれ、localにある項目だけが上書きされます。

プログラム本体を更新するときは`.htaccess`もアップロードしてください。FTPソフトで
隠しファイルを転送しない設定になっている場合は個別に確認してください。

## SFTP・FTPSで最新のmainに更新

手元のパソコンから、サーバー上のnoReita v4をGitHubの `main` ブランチの最新に更新できます。
`main` にはリリース前の変更も含まれます。必ず先に[バックアップ](backup.md)を取ってください。

Windowsでは[Git for Windows](https://gitforwindows.org/)だけをインストールします。
macOS・Linuxでは `git` と、利用する方式（SFTPまたはFTPS）に対応した `curl` が必要です。
GitHub CLI、PHP、Composerは不要です。

1. `scripts/.env.example` を `scripts/.env` にコピーし、接続方式、ホスト名、ユーザー名、パスワード、サーバー上で `index.php` があるディレクトリを書きます。
2. Windowsでは `scripts/update-remote.bat` をダブルクリックします。macOS・Linuxでは次を実行します。

```bash
bash scripts/update-remote.sh --dry-run  # 接続と転送するファイルの確認だけ
bash scripts/update-remote.sh            # 確認の質問に y と答えると更新
```

SFTPで初めて接続するときは、サーバーのフィンガープリントが表示されます。レンタルサーバーが公開している値と
一致する場合だけ `y` と答えてください。

`config.local.php`、DB、投稿画像などは変更しません。`config.php`、`.htaccess`、同梱テーマは上書きします。
サーバー上の余分なファイルは削除しません。途中で止まった場合は、もう一度実行してください。
PHPライブラリ（`vendor/`）は最新リリースから取得します。`main` の `composer.lock` が最新リリースと異なる間は、
何も転送せずに中止します。v3からの更新には使えません。

`.env` にはパスワードが入ります。公開したり、サーバーへアップロードしたりしないでください。
複数の掲示板を更新する場合は、設定ファイルを分けて `bash scripts/update-remote.sh 設定ファイル` のように指定します。

## SSHで複数の設置先へアップロード

引数を省略すると、リポジトリ内の `noreita/` を転送元に使います。事前に
`composer install --working-dir=noreita --no-dev --prefer-dist` で `vendor/` を用意してください。
配布アーカイブから転送する場合は、展開した `noReita/noreita/` を引数で指定できます。
ローカルと転送先に `rsync` が必要です。転送先のディレクトリはあらかじめ作成し、
SSHホスト鍵を確認して `known_hosts` に登録してください。

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

鍵は `~/.ssh/deploy_key` を使用します。`board2` は `~/.ssh/config` の `Host` 名も指定できます。
最初は変更内容を表示するだけです。確認後、実際に転送するには `upload-ssh.sh` の直後に
`--apply` を追加します。転送先の余分なファイルは削除せず、ローカル設定、DB、既定の
運用データ用ディレクトリは転送しません。配布用の `.htaccess` と `config.php` は転送します。
ファイルの内容を比較するため、サイズと更新日時が同じでも内容が異なれば更新します。

引数を省略する場合は `~/.ssh/noreita-upload.txt` に鍵のファイル名と転送先を保存します。
最初の有効行は鍵のファイル名、以降は1行に1つの転送先です。
空行と `#` で始まる行は無視します。
秘密鍵の中身は書かないでください。

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

ポートは転送先ごとに1～65535の数字で指定します。ポートを省略した `HOST:/絶対パス/`
も使えます。その場合は `~/.ssh/config` のポート設定（なければ22）が使われます。

```bash
bash scripts/upload-ssh.sh          # プレビュー
bash scripts/upload-ssh.sh --apply  # 実際に転送
```

別の設定ファイルと転送元を使う場合は `--config FILE SOURCE_DIR` を指定します。

## v4.14.2への更新

この版には、パスワード未設定の投稿を第三者が編集・削除できる問題の修正が含まれます。
既存サイトもプログラム本体を更新してください。設定変更や手動のDB移行は不要です。

更新後、パスワード未設定の投稿は、投稿者として編集・削除できなくなります。
必要な操作は、管理者ログイン後に管理画面から行ってください。
パスワードが設定されている投稿の所有者認証と、管理者の操作は従来どおり利用できます。

今回の3件の修正内容は[更新履歴](../changelog.md)を参照してください。

## v3の`config.php`からv4へ移行

更新前に現在のv3 `config.php`を掲示板ディレクトリ外へバックアップし、v4の変換ツールを
ローカルまたはCLIが使えるサーバーで実行します。

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

先に結果だけ確認する場合は`--dry-run`を使用します。変換元は信頼済みPHPとして実行されます。
生成された`config.local.php`を確認し、v4の`config.php`、`bootstrap.php`、
`config_loader.inc.php`と一緒に配置してください。既存ファイルは`--force`なしでは上書きしません。

Gitで更新する場合、旧版で未追跡だった`noreita/config.php`が残っているとv4の追跡ファイルと
衝突します。変換・バックアップ後に旧ファイルを設置場所から退避してから更新してください。

## DB移行スクリプトが必要なバージョン

v2からv3系統への更新では、先に`plugins/noreita_db2_to_3.php`を実行してください。

v3以降のデータベースにはスキーマバージョンが記録され、noReita起動時に必要な更新が順番に適用されます。更新が必要な場合は、処理前に`backup/`ディレクトリへSQLiteデータベースのバックアップが自動作成されます。たとえば、画像の説明を保存する`image_alt`列の追加も起動時に自動適用されるため、掲示板管理者がSQLを実行する必要はありません。

- 移行中にエラーが発生した処理はロールバックされます
- 現在のnoReitaより新しいスキーマのDBは変更されません
- 自動バックアップがあっても、更新前にはサイト全体を手動でバックアップしてください

## 更新後の構文チェックとスモークテスト

以下のテスト用スクリプトはソースリポジトリに含まれます。配布アーカイブのみで更新する
場合は、更新後に掲示板の表示・投稿・編集・削除と、利用中のお絵かき機能を確認してください。

`scripts/lint-php.sh`、`scripts/smoke-test.sh`を実行してください

最初に`composer.lock`に従ってComposer依存ライブラリをインストールしてください。

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

依存ライブラリを配置した環境では、投稿・検索・削除のHTTP結合テストも実行してください。

```bash
scripts/integration-test.sh
```

このテストは一時ディレクトリと一時SQLite DBを使用し、設置済み掲示板の`config.local.php`やDBは変更しません。

更新後に`noreita/errorlog/`、`noreita/auditlog/`、`noreita/tmp/`へブラウザーでアクセスし、403になることも確認してください。
PHPエラーの調査方法は[エラー調査手順](errors.md)を参照してください。

GitHub Actionsでは、PHP 8.2、8.3、8.4、8.5の各ジョブで依存ライブラリを一度だけ配置し、PHP構文チェック・スモークテスト・HTTP結合テストを実行します。翻訳とテーマの診断、およびComposer依存関係の監査はPHP 8.5のジョブで実行します。

## 不具合時の元バージョンへの戻し方

githubのリリースより旧バージョンをダウンロードしてください
上書きしてはいけないものは上記に準じます
