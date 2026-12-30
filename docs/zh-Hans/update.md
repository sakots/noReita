# 更新步骤 / update

[日本語](../update.md) · [English](../en/update.md) · 简体中文 · [繁體中文](../zh-Hant/update.md) · [한국어](../ko/update.md) · [Español](../es/update.md) · [Português](../pt/update.md)

安全更新到新版本的方法

## 更新前需要备份的内容与不得覆盖的内容

- `config.local.php`
- SQLite 数据库（*.db 文件）
- 帖子图片
- 缩略图
- 会话等

`config.php` 从 v4 起成为发行默认值，更新时会被覆盖。安装者自己的设置请只写在 `config.local.php` 中。新增的默认项目会从更新后的 `config.php` 自动引入，只有 local 中存在的项目会覆盖默认值。

更新程序本体时，也请上传 `.htaccess`。如果 FTP 软件设置为不传输隐藏文件，请另行确认。

## 通过 SFTP、FTPS 更新到最新的 main

可以从自己的电脑将服务器上的 noReita v4 更新到 GitHub `main` 分支的最新状态。`main` 也包含尚未发布的变更。请务必先进行[备份](backup.md)。

在 Windows 上，只需安装 [Git for Windows](https://gitforwindows.org/)。在 macOS 和 Linux 上，需要 `git` 以及支持所用方式（SFTP 或 FTPS）的 `curl`。不需要 GitHub CLI、PHP 和 Composer。

1. 将 `scripts/.env.example` 复制为 `scripts/.env`，填写连接方式、主机名、用户名、密码，以及服务器上 `index.php` 所在的目录。
2. 在 Windows 上，双击 `scripts/update-remote.bat`。在 macOS 和 Linux 上，执行以下命令。

```bash
bash scripts/update-remote.sh --dry-run  # 仅确认连接和要传输的文件
bash scripts/update-remote.sh            # 对确认提问回答 y 后更新
```

首次通过 SFTP 连接时，会显示服务器的指纹。仅当它与主机服务商公布的值一致时才回答 `y`。

不会更改 `config.local.php`、数据库和投稿图片等。会覆盖 `config.php`、`.htaccess` 和自带主题。不会删除服务器上多余的文件。如果中途停止，请再次执行。PHP 库（`vendor/`）从最新发行版获取。当 `main` 的 `composer.lock` 与最新发行版不同时，不会传输任何内容并中止。不能用于从 v3 更新。

`.env` 中包含密码。请勿公开或上传到服务器。要更新多个留言板时，请分别准备设置文件，并像 `bash scripts/update-remote.sh 设置文件` 这样指定。

## 通过 SSH 上传到多个安装位置

省略参数时，使用仓库内的 `noreita/` 作为传输源。请事先通过 `composer install --working-dir=noreita --no-dev --prefer-dist` 准备好 `vendor/`。
从发行归档传输时，可以用参数指定解压后的 `noReita/noreita/`。
本地和传输目标都需要 `rsync`。请预先创建传输目标的目录，核对 SSH 主机密钥并将其登记到 `known_hosts`。

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

密钥使用 `~/.ssh/deploy_key`。`board2` 也可以指定为 `~/.ssh/config` 中的 `Host` 名称。
起初只会显示变更内容。确认后，要实际传输时，请在 `upload-ssh.sh` 之后紧接着添加 `--apply`。传输目标中多余的文件不会被删除，本地设置、数据库和默认的运行数据目录也不会被传输。发行用的 `.htaccess` 和 `config.php` 会被传输。
由于会比较文件的内容，因此即使大小和更新时间相同，只要内容不同就会更新。

如果要省略参数，请将密钥的文件名和传输目标保存到 `~/.ssh/noreita-upload.txt`。
第一个有效行是密钥的文件名，之后每行一个传输目标。
空行和以 `#` 开头的行会被忽略。
请不要写入私钥的内容。

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

端口按每个传输目标以 1～65535 的数字指定。也可以使用省略端口的 `HOST:/绝对路径/`。此时会使用 `~/.ssh/config` 的端口设置（如果没有则为 22）。

```bash
bash scripts/upload-ssh.sh          # 预览
bash scripts/upload-ssh.sh --apply  # 实际传输
```

如果使用其他设置文件和传输源，请指定 `--config FILE SOURCE_DIR`。

## 更新到 v4.14.2

此版本修复了第三方可以编辑或删除未设置密码的帖子的问题。
现有站点也请更新程序本体。无需更改设置或手动迁移数据库。

更新后，未设置密码的帖子将不能再以发帖者身份编辑或删除。
需要进行操作时，请在管理员登录后从管理页面进行。
已设置密码的帖子的所有者验证，以及管理员的操作，均可照常使用。

本次 3 项修复的内容请参阅[更新历史](../../changelog.md)（日语）。

## 从 v3 的 `config.php` 迁移到 v4

更新前，请将当前 v3 的 `config.php` 备份到留言板目录之外，并在本地或可以使用 CLI 的服务器上运行 v4 的转换工具。

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

如果想先只确认结果，请使用 `--dry-run`。转换源会作为受信任的 PHP 执行。
请检查生成的 `config.local.php`，并与 v4 的 `config.php`、`bootstrap.php`、`config_loader.inc.php` 一起部署。没有 `--force` 时不会覆盖现有文件。

使用 Git 更新时，如果旧版中未被跟踪的 `noreita/config.php` 仍然存在，会与 v4 的跟踪文件冲突。请在转换和备份之后，将旧文件从安装位置移走，然后再更新。

## 需要数据库迁移脚本的版本

从 v2 更新到 v3 系列时，请先运行 `plugins/noreita_db2_to_3.php`。

v3 及以后的数据库中记录了架构版本，noReita 启动时会依次应用所需的更新。如果需要更新，会在处理前自动在 `backup/` 目录中创建 SQLite 数据库的备份。例如，添加用于保存图片说明的 `image_alt` 列也会在启动时自动应用，因此留言板管理员无需执行 SQL。

- 迁移过程中发生错误的处理会被回滚
- 架构版本比当前 noReita 更新的数据库不会被更改
- 即使有自动备份，更新前也请手动备份整个站点

## 更新后的语法检查与冒烟测试

以下测试用脚本包含在源代码仓库中。如果只使用发行归档进行更新，请在更新后确认留言板的显示、发帖、编辑、删除，以及正在使用的绘图功能。

请运行 `scripts/lint-php.sh` 和 `scripts/smoke-test.sh`

请先按照 `composer.lock` 安装 Composer 依赖库。

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

在已部署依赖库的环境中，请同时运行发帖、搜索、删除的 HTTP 集成测试。

```bash
scripts/integration-test.sh
```

此测试使用临时目录和临时 SQLite 数据库，不会更改已安装留言板的 `config.local.php` 或数据库。

更新后，也请用浏览器访问 `noreita/errorlog/`、`noreita/auditlog/`、`noreita/tmp/`，确认返回 403。
PHP 错误的调查方法请参阅[错误调查步骤](errors.md)。

在 GitHub Actions 中，PHP 8.2、8.3、8.4、8.5 的各个作业只部署一次依赖库，并运行 PHP 语法检查、冒烟测试和 HTTP 集成测试。翻译与主题的诊断以及 Composer 依赖关系的审计在 PHP 8.5 的作业中运行。

## 出现问题时恢复到原版本的方法

请从 GitHub 的 Releases 下载旧版本
不得覆盖的内容以上文为准
