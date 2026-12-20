# AGENTS.md

## プロジェクト概要

noReita は PHP 8.2 以上で動作する、お絵かき掲示板です。SQLite、GD、Twig または
BladeOne のテーマ、PaintBBS NEO・Klecks・Tegaki.js などの描画アプリを扱います。

- アプリケーション本体: `noreita/`
- 入口: `noreita/index.php`
- 既定設定: `noreita/config.php`
- 設置者固有設定: `noreita/config.local.php`（Git 管理・更新上書きの対象外）
- テーマ: `noreita/theme/eda/`（Twig）と `noreita/theme/monoreita/`（BladeOne）

## 実装方針

- PHP 8.2 との互換性を維持する。PHP 8.3以降専用の構文や関数は導入しない。
- 新しい処理は、可能な限り `ApplicationContext`、サービス、コントローラーへ分離する。新規の `global`、`$GLOBALS`、静的なリクエスト状態は追加しない。
- HTML はテーマテンプレートで生成し、表示用データは `ApplicationContext->data` 経由で渡す。
- テーマを変更する場合は eda と monoreita の両方を同等に更新する。Twig は `.twig`、BladeOne は `.blade.php` を使う。
- ユーザー入力・ファイル名・URL・パスは信頼しない。既存の検証、エスケープ、`ImageService`、`RequestSecurity` を再利用する。
- `config.php` は配布既定値である。運用固有の値を追加・変更する際は`config.local.example.php` も更新し、設定ローダーで型・範囲・構造を検証する。

## 画像・共有・OGP

- 投稿画像と関連ファイル（サムネイル、PCH、PSD など）は `ImageService` でまとめて扱う。削除・置換時に関連ファイルを取りこぼさない。
- 共有用のスレッド URL は `?resno=<投稿番号>` を正規形式とする。旧来の`?mode=res&res=<投稿番号>` も受け付ける。
- SNS/OGP を変更する場合は、画像なし・通常画像・NSFW画像を考慮する。NSFW では原寸画像を OGP に出さず、ぼかし済みサムネイルを使う。
- ブラウザーコードで `document.write()` を新規に使わない。

## 開発のサイクル

開発は以下のサイクルで行うこと。

1. 資料を更新する。常に開発は資料ファーストで先に資料を更新して矛盾や古い情報が無いことを確認する
2. テストを書く。TDDで進める。
3. 最小実装する。
4. 不要コード、資料矛盾がないか最終確認する。

また、以下に注意して下さい。

- 後方互換やデータ移行コードを不必要に書かない。
- 不要になったコードやドキュメントは消す。
- 不必要にテストやコードを書き込まないように。
- 一度の指示での修正や機能追加は1つにする。

## コミット

- 変更や修正1つにつき1回コミットを行う。mainブランチで作業しないこと。
- コミットのフォーマットは、`<Type>: <Emoji> #<Issue Number> <Title>`。
- `<Type>`のプレフィックスは以下である。

```text
feat: 新しい機能
fix: バグの修正
docs: ドキュメントのみの変更
style: 空白、フォーマット、セミコロン追加など
refactor: 仕様に影響がないコード改善(リファクタ)
perf: パフォーマンス向上関連
test: テスト関連
chore: ビルド、補助ツール、ライブラリ関連
```

- `<Emoji>`はカラフルにするためにつける。[gitmoji](https://gitmoji.dev/)から選ぶと良い。
- `#<Issue Number>`はGithubにあるissueに関連する場合つける。
- `<Title>`がコミットの内容である。必ずコミットの理由を書くこと。（例：〇〇なため、△△を追加）

## テストと診断

変更内容に応じて、少なくとも次を実行する。

```bash
php tests/smoke.php
php plugins/check-theme.php --root=noreita --theme=eda
php plugins/check-theme.php --root=noreita --theme=monoreita
git diff --check
```

- HTTP 経路・投稿・データベースに変更がある場合は、可能なら`bash scripts/integration-test.sh` も実行する。
- PHP ファイルを変更した場合は `php -l <file>`、または`bash scripts/lint-php.sh` を実行する。
- テーマ変更後は両テーマの診断を実行する。テンプレート内の条件式を属性値へ直接埋め込むと BladeOne の構文解析に失敗することがあるため、事前に表示用の値を作る。

## リリース

- リリース前にテスト・テーマ診断・差分チェックを通す。
- バージョンを更新する際は、少なくとも以下を同じ版へそろえる。
  - `noreita/index.php` の `REITA_VER`
  - `noreita/bootstrap.php` の `NOREITA_VERSION`
  - `README.md` と `changelog.md` の履歴
- テーマ側の互換性要件を変更した場合は、各テーマの `theme_manifest.php` と`theme_conf.php` も確認する。テーマのlot番号(`THEME_VER`)もYYMMDD.xに更新すること。

## 公開

- 「リリースして」と依頼があった場合にのみ、Githubのreleaseページに公開する。
- 対象ブランチはmain。タグは、`vx.x.x`。
- 公開形式は正式公開とする。
- リリースノートの元資料は`changelog.md`の該当バージョンとする。
- 同名タグ・添付ファイルがあれば上書きせず停止する。

## リリースノート作成時の注意

- 以下のテンプレートに沿って作成する

```txt
(リリースタイトル) noReita vx.x.x lot.YYMMDD.x

## 変更点

- (更新履歴から箇条書きで写す)

## 変更のあるファイル

- (ファイルが少ない場合は羅列する、多い場合は「各`*.php`,`*.js`ファイル」などと書く)
- (テーマに変更がある場合は明記する)
```

- Assetsに、`noReita_vx.x.x`の`7z`,`tar.gz`,`.zip`を作成して添付する。

## 作業上の注意

- 作業ツリーにあるユーザーの未コミット変更を消したり、無関係な形式変更をしない。
- `README.md`、`changelog.md`に限り、更新履歴の追加を行う。
- `config.local.php`、データベース、投稿画像、実運用データをテスト目的で変更・削除しない。テストには一時ディレクトリを使う。
- 既存のエラー処理・セッション・CSRF・管理者認証の経路を迂回しない。

## 更新履歴加筆の際の注意

- `README.md`と`changelog.md`に更新履歴を記入する。
- 更新履歴の形式は、`### [YYYY/MM/DD] vx.x.x`のあとに箇条書き。
- ～～を修正、～～の機能を追加、のような形式で書くこと。
