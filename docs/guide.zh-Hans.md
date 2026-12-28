# noReita 使用与安装指南

[日本語](../README.md) · [English](guide.en.md) · [繁體中文](guide.zh-Hant.md)

noReita 是一个使用 SQLite 的绘图留言板，支持上传图片、搜索、话题标签和浏览器内绘图。随程序提供的 eda 和 monoreita 主题在公开页面和管理界面支持日语、英语、简体中文、繁体中文、韩语、西班牙语和葡萄牙语。

## 安装

1. 准备 PHP 8.2 或更高版本，并启用 `curl`、`gd`、`mbstring` 和 `pdo_sqlite` 扩展。下载[发行包](https://github.com/sakots/noReita/releases/latest)。如果使用源代码，请运行 `composer install --working-dir=noreita --no-dev --prefer-dist`。
2. 将 `noreita/config.local.example.php` 复制为 `noreita/config.local.php`。为 `admin.password` 设置独有的强密码，将 `site.base_url` 设为留言板的完整公开 URL，末尾保留 `/`。站点专用配置应写入 `config.local.php`，不要修改 `config.php`。
3. 上传 `noreita/` 中的内容，包括隐藏的 `.htaccess` 文件。确认不能通过 HTTP 直接访问配置文件及其备份、数据库、模板，以及 `session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/` 目录。使用 nginx 或服务器不读取 `.htaccess` 时，请另行设置访问限制，参见[服务器要求](requirements.md)（日语）。
4. 打开留言板，通过管理入口登录。

## 选择语言

显示语言依次取决于已保存的选择、浏览器的语言偏好和 `site.default_locale`。可在 `config.local.php` 中将 `site.default_locale` 设为 `ja`、`en`（默认）、`zh-Hans`、`zh-Hant`、`ko`、`es` 或 `pt`。公开页面和管理界面共用语言设置，帖子内容不会被翻译。如果已启用 `features.japanese_filter`，要接受不含日文的帖子，请关闭该选项。

## 更新

先备份数据库、帖子图片、缩略图、会话数据和 `config.local.php`。更新发行包中的程序文件（包括 `config.php` 和 `.htaccess`），但不要覆盖或删除本地配置和数据。部署详情见[更新指南](update.md)（日语）。
