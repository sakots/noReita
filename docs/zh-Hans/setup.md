# noReita 的安装

[日本語](../setup.md) · [English](../en/setup.md) · 简体中文 · [繁體中文](../zh-Hant/setup.md) · [한국어](../ko/setup.md) · [Español](../es/setup.md) · [Português](../pt/setup.md)

本文是面向新安装留言板者的步骤说明。对于已有的留言板，请使用[更新步骤](update.md)。

1. 在[运行环境要求](requirements.md)中确认 PHP 8.2 或更高版本、必需的扩展、SQLite 的版本以及拒绝访问的设置。
2. 解压[最新版本](https://github.com/sakots/noReita/releases/latest)的发行文件，将其中的 `noreita/` 上传到服务器。隐藏文件 `.htaccess` 也请一并传输。发行文件中包含 PHP 的依赖库。
3. 将 `noreita/config.local.example.php` 复制为 `config.local.php`。不要直接修改作为发行默认值的 `config.php`。至少要设置管理员密码和末尾带有 `/` 的公开 URL。

```php
<?php
return [
  'admin' => ['password' => '不易被猜到的管理员密码'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. 打开留言板，确认可以测试发帖、可以登录管理页面，并且[无法通过 HTTP 获取非公开的文件和目录](requirements.md)。

## 运行设置

- **绘图应用：** 默认加载位于 [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/) 的应用。如需更改存放位置，请修改 `config.local.php` 的 `paths`。
- **图片与绘图动画的上传：** 通过 `features.image_upload` 设置启用或禁用，通过 `features.upload_webp` 设置是否转换为 WebP。普通图片的上限为 `limits.upload_kb`、`limits.image_width`、`limits.image_height`，缩小后的上限为 `limits.upload_resize_width` 和 `limits.upload_resize_height`。绘图动画、生成的 PNG 和整个请求分别适用 `limits.paint_work_kb`、`limits.paint_image_kb`、`limits.paint_request_kb`。
- **日记模式：** 启用 `features.diary_mode` 后，只有管理员可以发布新帖。可以通过 `features.diary_allow_public_replies` 选择是否允许普通用户回复。
- **主题与配色：** 主题通过 `paths.theme` 选择。使用 eda 时，可以在管理页面的“主题配色”中保存配色。默认的 eda 会在首次启动时创建 `noreita/theme/eda/theme_settings.db`，因此主题目录需要 PHP 的写入权限。请禁止通过 HTTP 访问该数据库；文件的默认权限为 `0600`。

## 试用 ShiPainter NEO

ShiPainter NEO 目前为测试版，默认禁用。若要在留言板上试用，请在 `config.local.php` 的 `features` 中添加 `'shipainter_neo' => true`。默认加载 `https://oekakibbs.moe/apps/sneo/` 的 `s-neo.js` 和 `s-neo.css`。如果使用其他部署位置，请在 `paths.shipainter_neo` 中指定末尾为 `/` 的目录。

在留言板中选择 **ShiPainter NEO** 进行绘制，然后通过工具的“投稿”进入留言板的发帖表单。请附上正文并发布，确认图片的使用工具显示为 **ShiPainter NEO**。它也可用于回复绘图，以及从静态图片继续绘制。图层会以 `.npch` 的形式保存在与图片相同的位置，通过“继续绘画”可以恢复（ShiPainterNEO 1.0.0α9 及以后版本）。其中也包含隐藏的图层，因此获取该文件的人可以看到它们。如果总大小超过 `limits.paint_work_kb`，会询问是否只发布图片。启用“录制动画”后绘制时，绘制过程也会存入 `.npch`，可以从帖子的“动画”中播放。中途擦除的画也会留在过程中。如果仅绘制过程就超过上限，会询问是否去除绘制过程后发布。

在 ShiPainter NEO 投稿的“继续绘画”页面中，如果可以选择“从动画继续”，工具就会固定为 ShiPainter NEO。“从动画继续”会保留图层和之前的绘制过程。如果当前版本能读取这些过程，也可以撤销之前的操作。在同一页面选择“从图片继续”，则从一张合并后的图片开始，不保留图层和绘制过程。只有图层而没有绘制过程时，选用 ShiPainter NEO 即可保留图层。

绘画页面的调色板面板（DynamicPalette）与 PaintBBS NEO 的用法相同（需要 ShiPainterNEO 1.0.0β15 或更高版本）。支持载入投稿表单中选择的调色板，替换、保存 14 种颜色及调整亮度，以及矩阵和渐变。还可以用“FIT”将绘画页面和调色板面板扩展到整个浏览器窗口（需要 ShiPainterNEO 1.0.0β16 或更高版本）。恢复普通显示后，缩放倍率保持不变。PaintBBS NEO 专用的“TOOL”不会显示。

设置 `security.click_count`、`security.timer`（继续绘画时为 `security.continue_click_count`、`security.continue_timer`）后，操作次数或时间不足的画无法投稿，并会转到 `security.failure_url`（ShiPainterNEO 1.0.0α20 及以后版本）。如果保存了草稿，可在同一浏览器中重新打开同一绘画页面来恢复。ShiPainterNEO β2 的 `send_header_count` 和 `send_header_timer` 是将操作次数和时间加入投稿数据的独立设置，noReita 不会设置这两项。

开始运行后，也请查看[备份步骤](backup.md)。
