# Installing noReita

[日本語](../setup.md) · English · [简体中文](../zh-Hans/setup.md) · [繁體中文](../zh-Hant/setup.md) · [한국어](../ko/setup.md) · [Español](../es/setup.md) · [Português](../pt/setup.md)

These steps are for installing a new board. For an existing board, use the [update procedure](update.md).

1. In [Requirements](requirements.md), check the requirement for PHP 8.2 or later, the necessary extensions, the SQLite version, and the access-denial settings.
2. Extract the distribution files of the [latest release](https://github.com/sakots/noReita/releases/latest) and upload the `noreita/` directory inside to your server. Be sure to transfer the hidden `.htaccess` files too. The distribution files include the PHP dependency libraries.
3. Copy `noreita/config.local.example.php` to `config.local.php`. Do not edit `config.php`, which holds the distributed defaults. At a minimum, set the administrator password and the public URL, ending with `/`.

```php
<?php
return [
  'admin' => ['password' => 'a hard-to-guess administrator password'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. Open the board and confirm that you can make a test post, that you can log in to the administration screen, and that [private files and directories cannot be retrieved over HTTP](requirements.md).

## Operational settings

- **Drawing apps:** By default, the board loads the apps at [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/). To use a different location, change `paths` in `config.local.php`.
- **Image and drawing animation uploads:** Enable or disable uploads with `features.image_upload`, and conversion to WebP with `features.upload_webp`. The limits for regular images are `limits.upload_kb`, `limits.image_width`, and `limits.image_height`; the maximum dimensions after downscaling are `limits.upload_resize_width` and `limits.upload_resize_height`. Drawing animations, generated PNGs, and the entire request are subject to `limits.paint_work_kb`, `limits.paint_image_kb`, and `limits.paint_request_kb`, respectively.
- **Diary mode:** Enabling `features.diary_mode` restricts new posts to administrators. Use `features.diary_allow_public_replies` to choose whether general users may reply.
- **Theme and colors:** Select the theme with `paths.theme`. With eda, you can save a color scheme under "Theme colors" on the administration screen. With the default eda theme, `noreita/theme/eda/theme_settings.db` is created on first launch, so PHP needs write permission for the theme directory. HTTP access to the DB is denied, and the file's default permissions are `0600`.

## Trying ShiPainter NEO

ShiPainter NEO is currently in beta and is disabled by default. To try it on a board, add `'shipainter_neo' => true` to `features` in `config.local.php`. By default, `s-neo.js` and `s-neo.css` are loaded from `https://oekakibbs.moe/apps/sneo/`. To use a different deployment, set `paths.shipainter_neo` to a directory ending with `/`.

Select **ShiPainter NEO** on the board, draw, and use the tool's "Upload" button to go to the board's post form. Add a comment and post, then confirm that **ShiPainter NEO** is shown as the tool used for the image. It can also be used for drawing replies and for continuing from a still image. Layers are saved as an `.npch` file in the same place as the image, and are restored with "Continue drawing" (ShiPainterNEO 1.0.0α9 or later). The file includes hidden layers, so anyone who obtains it can see them. If the total exceeds `limits.paint_work_kb`, you are asked whether to post only the image. If you draw with "Record animation" enabled, the drawing steps are also stored in the `.npch` file and can be played back from "Animation" on the post. Anything you erased along the way also remains in the steps. If the steps alone push the file over the limit, you are asked whether to post without them.

If "From the animation" is available when you choose "Continue drawing" on a ShiPainter NEO post, the tool is fixed to ShiPainter NEO. "From the animation" carries over the layers and earlier steps. If the current version can read those steps, you can undo earlier operations. Choosing "From the image" on the same screen starts from a single flat image, without layers or steps. For drawings with layers but no steps, you can carry over the layers by selecting ShiPainter NEO.

The palette panel (DynamicPalette) on the drawing screen works the same way as with PaintBBS NEO (ShiPainterNEO 1.0.0β15 or later). It supports loading the palette chosen in the posting form, replacing, saving, and changing the brightness of the 14 colors, matrices, and gradations. "FIT" expands the drawing screen and the palette panel to fill the browser window (ShiPainterNEO 1.0.0β16 or later). The zoom level is kept when you return to the normal view. "TOOL", which is only for PaintBBS NEO, is not shown.

If you set `security.click_count` or `security.timer` (`security.continue_click_count` or `security.continue_timer` when continuing a drawing), pictures drawn with too few operations or too little time cannot be submitted, and the page moves to `security.failure_url` (ShiPainterNEO 1.0.0α20 or later). If a draft was saved, reopen the same drawing screen in the same browser to recover it. ShiPainterNEO β2's `send_header_count` and `send_header_timer` are separate settings that add the count and time to the submission data; noReita does not set them.

Once the board is in operation, also see the [backup procedure](backup.md).
