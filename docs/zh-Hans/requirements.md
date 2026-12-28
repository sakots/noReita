# 运行环境要求 / requirements

[日本語](../requirements.md) · [English](../en/requirements.md) · 简体中文 · [繁體中文](../zh-Hant/requirements.md) · [한국어](../ko/requirements.md) · [Español](../es/requirements.md) · [Português](../pt/requirements.md)

noReita 运行所需的服务器条件

## 支持的 PHP 版本

- PHP 8.2 或更高版本（不支持 PHP 8.1）
- 请为 PHP 本身应用提供方发布的最新安全更新。仅满足运行要求并不意味着漏洞防护已经完成。

## 必需的扩展

- curl、gd、mbstring、pdo_sqlite
- `pdo_sqlite` 使用的 SQLite 须为 3.25.0 或更高版本（在普通列表中获取回复时需要）
- （大多数虚拟主机应该都已安装）

上传图片时显示的支持格式，仅限于 GD 实际能够读取的格式。
要接受 AVIF，需要 GD 支持 AVIF 输入（`imagecreatefromavif()`）。
在不支持 AVIF 的服务器上，它会从表单的候选项中排除，即使被发送也会在保存前拒绝。

## Composer 依赖库

使用 Composer 管理 Twig v3.32.1 及以后版本和 BladeOne v5.0 及以后版本。默认的 `eda` 主题使用 Twig，因此需要包含 Twig 的 `vendor/`。`monoreita` 主题使用 BladeOne。从源代码安装或进行开发时，请事先执行以下命令。

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

如果使用包含 `vendor/` 的发行包，则无需在虚拟主机上运行 Composer。

Twig 模板（`*.twig`）不会作为 PHP 直接执行，只由 noReita 通过 Twig 加载。为防止从 Web 服务器直接获取模板源代码，在 Apache 中请启用附带的 `.htaccess`，在 nginx 中请应用本文档中的拒绝访问设置。

## Apache 所需的设置

本程序以启用了 `.htaccess` 的 Apache 或 Apache 兼容服务器为前提。

根目录的 `.htaccess` 除 `config.php`、`config.local.php` 外，还会拒绝通过 HTTP 访问 `config.local.php.bak`、`config.php.old`、`config.local.php~` 等以 `config` 开头的配置备份名称，以及主题设置 PHP、Twig 和 BladeOne 模板、数据库、日志和元数据。主题源代码也会被拒绝，包括带有 `.bak`、`.old` 等点号后缀以及末尾为 `~` 的文件。`noreita/session/.htaccess`、`noreita/cache/.htaccess`、`noreita/backup/.htaccess`、`noreita/errorlog/.htaccess`、`noreita/auditlog/.htaccess`、`noreita/tmp/.htaccess` 会拒绝对各自整个目录的访问。`tmp/` 中发布前的图片，只能通过会检查授权的 `index.php?mode=temporary_image` 显示。这些文件均同时收录了 Apache 2.4 及以后版本的 `Require all denied` 和兼容 Apache 2.2 的 `Deny from all`。

有些 FTP 软件可能不会显示或传输名称以 `.` 开头的文件。上传后，请确认根目录、`session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/` 中的各个 `.htaccess` 均存在。请不要删除它们，也不要只将非公开文件移动到其他公开目录。

在禁止使用 `.htaccess` 的服务器上，需要通过服务器管理页面或 Apache 本身的设置，拒绝对配置文件、数据库、`session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/` 的访问。尤其是 `tmp/`，绝不能直接公开其中的临时图片。

## 经由反向代理时的来源 IP

默认情况下，判断来源 IP 时只使用由 Web 服务器设置的 `REMOTE_ADDR`，不信任用户可以自行发送的 `X-Forwarded-For` 和 `Client-IP`。在普通的虚拟主机上无需更改设置。

只有在您自行配置了 CDN 或反向代理，并且从 Web 服务器看到的 `REMOTE_ADDR` 始终是该代理时，才需要在 `config.local.php` 中指定最近一级代理的 IP 或 CIDR。不得指定用户一侧的 IP 范围。

```php
'security' => [
  'trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48'],
],
```

只有当连接来自受信任的代理时，才会从右向左验证 `X-Forwarded-For`，并将受信任代理群之前的第一个 IP 视为来源 IP。只要包含一个无效值，就会忽略整个标头。无论是否设置，都不会使用非标准的 `Client-IP`。

## 使用 nginx 时对数据库、配置和主题源代码的保护

nginx 不使用 `.htaccess`。需要在 nginx 一侧设置，拒绝对 `session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/`、数据库、`config.php`、`config.local.php` 及其备份名称的访问。

对于主题，也请确保无法直接获取 `theme.php`、`theme_conf.php`、`theme_manifest.php`、`*.twig`、`*.blade.php`，以及它们的 `.bak`、`.old`、末尾为 `~` 等的文件。
例如，将以下规则放在通常用于执行 PHP 的 `location` 之前。请根据安装位置限定目标路径。

```nginx
location ~* /(?:theme(?:_conf|_manifest)?\.php|[^/]+\.(?:twig|blade\.php))(?:\.[^/]+|~)?$ {
    deny all;
}
```

## 所需的写入权限

在初始设置中，由浏览器获取的图片和动画文件设为 `0644`，公开目录设为 `0755`。这是以 PHP 使用安装用户权限运行的常见虚拟主机为前提的。

在 Windows 上，`chmod()` 和 `fileperms()` 的数值不能准确表示 POSIX 权限，因此 noReita 不会检查数值模式是否一致，而是确认所需的目录和数据库是否可读写。请通过所用 Web 服务器的访问控制和 Windows ACL 管理公开范围。

`session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/` 以 `0700` 管理，数据库、日志和数据库备份以 `0600` 管理。请不要将它们改为 `0777` 或 `0666`。

`session/` 中的 PHP 会话文件，在距离最后更新超过 `security.session_file_lifetime` 后，会在有访问时按概率删除。默认的保留时间为 24 小时，当前正在使用或已锁定的会话不在删除范围内。

如果因服务器特有的运行方式而无法写入，请在服务器运营商指定的范围内调整 `permissions.public_directory` 等。允许组或其他用户写入的设置，会被初始化处理视为不安全的设置而拒绝。

无需让 PHP 能够写入 noReita 的整个根目录。请只为数据库和上述运行时目录授予写入权限。只有当现有权限与设置值不同时，才会尝试 `chmod()`。即使虚拟主机禁止 `chmod()`，只要当前权限比设置值更严格，且 PHP 可以读写，就会继续启动。如果带有设置值中没有的权限而无法确保安全，则拒绝启动。

v3.7.0 及以前版本的 `config.php` 中的 `0606` 和 `0707` 不是安全的初始值，因此已废除。从 v3 迁移时，请使用 `scripts/migrate-config-v3.php`。

## PHP 上传容量与内存上限的参考值

绘图保存 API 默认接受最大 10MiB 的 PNG 图片、最大 20MiB 的动画和 PSD 等工作数据，以及总计最大 32MiB 的 multipart 请求。可以通过 `config.local.php` 的以下项目，在不超过 32MiB 的范围内调整上限。

```php
'limits' => [
  'paint_image_kb' => 10240,
  'paint_work_kb' => 20480,
  'paint_request_kb' => 32768,
],
```

应用会分阶段验证 `Content-Length`、PHP 解析出的实际文件大小、其与 POST 数据的合计大小，以及 PNG 的宽度和高度，超出时返回 HTTP 413。根目录的 `.htaccess` 中也设置了 `LimitRequestBody 33554432`，在 Apache 中，会在 PHP 将 multipart 数据展开到临时文件之前拒绝超过 32MiB 的请求。

PHP 一侧请以 `upload_max_filesize = 20M` 以上、`post_max_size = 32M` 以上为参考。如果将 PHP 一侧的值设得更小，则该值会成为实际的上限。在 nginx 中 `.htaccess` 不起作用，因此请设置 `client_max_body_size 32m;` 作为同等的上限。

设置服务器的内存上限时，请同时考虑 GD 展开 PNG 所需的空间。除设置的画布最大宽度和高度外，保存 API 还会拒绝超过 2,000 万像素的 PNG。
