# 解除管理员登录锁定

[日本語](../admin-login.md) · [English](../en/admin-login.md) · 简体中文 · [繁體中文](../zh-Hant/admin-login.md) · [한국어](../ko/admin-login.md) · [Español](../es/admin-login.md) · [Português](../pt/admin-login.md)

以管理员身份取得的 Misskey 帖子授权和待发送数据，会在注销、管理员会话过期或更改管理员密码时失效。重新登录后，也请重新取得帖子的授权。通过发帖者密码取得的授权，不会因管理员注销而失效。

在 Misskey 联动中，从外部认证返回时以及即将发送图片和帖文（Note）之前，会在数据库中确认帖子是否存在、授权、图片名称以及授权时的帖子内容。如果在等待期间帖子被删除、图片被替换，或者显示状态、NSFW、正文等发生变更，则会中止发送，并需要重新取得帖子的授权。隐藏的帖子，只要自发帖者或管理员授权时起没有变更，也可以分享。

如果管理员密码输错达到一定次数，会暂时拒绝来自同一来源 IP 的管理员登录。锁定期间会返回 HTTP 429 和 `Retry-After` 标头。

## 通常的解锁步骤

请等待页面上显示的时间，或 `Retry-After` 标头所示的秒数，然后使用正确的管理员密码登录。初始设置的拒绝时间为 15 分钟。

拒绝时间在 `config.local.php` 的 `admin.login.lockout` 中以秒为单位设置。锁定期间即使输入正确的管理员密码也不会解除。

## 需要立即解锁时

请使用 FTP 软件或服务器的文件管理器，只删除以下文件。

```text
noreita/session/admin-login-*.json
```

如果可以使用 SSH，可以在 noReita 的安装目录中执行以下命令。

```bash
find noreita/session -maxdepth 1 -type f -name 'admin-login-*.json' -delete
```

记录的文件名中使用了来源 IP 的 HMAC，无法从文件名判断对应的 IP。此操作会清除所有来源 IP 的登录失败记录。

请不要删除以下文件。

- `noreita/session/.htaccess`
- `noreita/session/sess_*` 等 PHP 会话文件
- `config.local.php`

删除后，请重新打开管理员登录页面，使用正确的管理员密码登录。已删除的尝试记录会在下次登录失败时自动创建。

## 反复被锁定时

- 请确认浏览器或密码管理软件中是否保存了旧的管理员密码。
- 请检查 `config.local.php` 的 `admin.password`。
- 更改管理员密码后，现有的管理员登录会话会失效。
- 如果持续出现来历不明的登录尝试，请不要禁用尝试次数限制，并同时检查服务器的访问日志。

如果将 `admin.login.max_failures`、`admin.login.window`、`admin.login.lockout` 改为极小的值，对暴力破解攻击的抵御能力会下降。
