# 错误调查步骤

[日本語](../errors.md) · [English](../en/errors.md) · 简体中文 · [繁體中文](../zh-Hant/errors.md) · [한국어](../ko/errors.md) · [Español](../es/errors.md) · [Português](../pt/errors.md)

noReita 不会在生产环境的页面上显示 PHP 的内部路径、异常消息和堆栈跟踪。发生内部错误时，会向用户显示发生日期和用于查询的编号。

```text
发生了内部错误。日期：20260728 / 请将错误编号 20260728123456-a1b2c3d4 告知管理员。
```

## 安装者需要查看的位置

请使用 FTP 软件、服务器的文件管理器或 SSH 查看以下日志。

```text
noreita/errorlog/error-YYYYMMDD.log
```

如果可以以管理员身份登录，也可以从管理页面的`[错误日志]`中查看。可以按日期、记录类型、HTTP 4xx/5xx 进行筛选，显示该日最新的 100 条。日志文件本身仍不会通过 HTTP 公开。

在管理页面中成功进行的状态变更，会作为 `admin-audit` 记录到以下独立于错误日志的审计日志中。

```text
noreita/auditlog/audit-YYYYMMDD.log
```

也可以从管理页面的`[审计日志]`中查看。对于登录和注销，帖子的编辑、删除、隐藏和重新显示，主题设置，以及临时图片的删除和清理，只保留操作类型和件数。不记录帖子编号、图片名称、密码、IP 地址和主题设置值。更新前记录在 `errorlog/` 中的既有 `admin-audit` 不会被移动，可以从原来的错误日志页面查看。

单个文件达到默认的 5 MiB 时，会从 `error-YYYYMMDD.1.log` 开始依次轮转。默认每天最多 5 个文件，达到上限后不再增加 noReita 的日志，而是将摘要发送到虚拟主机标准的 PHP 错误日志。

日志为每行一条的 JSON。每行中都将便于搜索的 `date`（`YYYYMMDD`）和 `error_id` 记录为独立的项目。请先按日期筛选日志文件或行，然后搜索用户告知的 `error_id`。此外还包含发生时间、PHP 版本、请求路径、异常的类型、内部文件与行号以及堆栈跟踪。

```json
{"timestamp":"2026-07-28T12:34:56+09:00","date":"20260728","error_id":"20260728123456-a1b2c3d4"}
```

```bash
grep '20260728123456-a1b2c3d4' noreita/errorlog/error-20260728.log
```

不会记录 POST 数据、Cookie 和整个会话。管理员密码、CSRF 令牌、Misskey 令牌等在运行时能够识别的机密值会替换为 `[REDACTED]`。但是，对于帖子正文或自制插件嵌入到异常消息中的信息，不一定能完全识别，因此请不要将整个日志贴到公开的场所。

## 没有生成日志时

- 请确认 PHP 是否可以写入 `errorlog/`。初始设置的权限为目录 `0700`、日志文件 `0600`。
- 请确认是否已上传 `errorlog/.htaccess`。
- 如果是审计日志，请同样确认 `auditlog/` 的写入权限和 `auditlog/.htaccess`。
- 写入失败时，摘要会发送到虚拟主机标准的 PHP 错误日志。
- `.htaccess` 本身的语法错误、PHP 启动之前的错误，以及缺少 `error_handler.inc.php` 的情况，无法记录到应用的日志中。此时请查看服务器管理页面的错误日志。

从浏览器访问 `errorlog/` 或 `auditlog/` 时，返回 403 是正常的。请不要为了查看日志而解除拒绝访问的设置。

## 查看 Warning

可以继续处理的 Warning 和 Notice 不会显示在公开页面上，而是记录到日志中。此时页面上不会显示错误编号，因此请以发生时间和操作内容为线索，查看对应时刻的日志。

绘图保存 API 和 Misskey 回调的错误也会记录到同一个 `errorlog/` 中。4xx 会返回与各应用保持兼容的简短错误正文；5xx 不会公开内部路径、cURL 的详细信息和 Misskey API 的响应内容，而是返回与普通页面相同的带日期的查询编号。

日志会在有访问时按概率清理，默认情况下，距离更新超过 30 天的日志每次最多删除 20 件。当天的日志、正在写入的日志以及不符合命名规则的文件不会被删除。

保留期限、单个文件的容量和每天的文件数可以在 `config.local.php` 中更改。审计日志通过 `audit_log` 单独设置，默认保留 365 天。

`error_log` 和 `audit_log` 的允许范围相同。`retention_days` 为 1～3,650 天，`max_bytes` 为 65,536～104,857,600 字节，`max_files_per_day` 为 1～100。
超出范围的设置会在启动时导致设置错误。以前，部分超出范围的值会在保存时自动修正。
如果存在这样的设置，请在更新前将其改为范围内的值。

```php
<?php
return [
  'error_log' => [
    'retention_days' => 30,
    'max_bytes' => 5242880,
    'max_files_per_day' => 5,
  ],
];
```

```php
<?php
return [
  'audit_log' => [
    'retention_days' => 365,
    'max_bytes' => 5242880,
    'max_files_per_day' => 5,
  ],
];
```
