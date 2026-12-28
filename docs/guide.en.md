# noReita user and installation guide

[日本語](../README.md) · [简体中文](guide.zh-Hans.md) · [繁體中文](guide.zh-Hant.md)

noReita is a drawing message board with SQLite, image uploads, search, hashtags, and browser-based drawing tools. The bundled eda and monoreita themes support Japanese, English, Simplified Chinese, Traditional Chinese, Korean, Spanish, and Portuguese on public and administration pages.

## Install

1. Prepare PHP 8.2 or later with `curl`, `gd`, `mbstring`, and `pdo_sqlite`. Download a [release package](https://github.com/sakots/noReita/releases/latest). For a source checkout instead, run `composer install --working-dir=noreita --no-dev --prefer-dist`.
2. Copy `noreita/config.local.example.php` to `noreita/config.local.php`. Set `admin.password` to a strong, unique password and `site.base_url` to the board's absolute public URL, including the trailing `/`. Keep site-specific values in `config.local.php`, not `config.php`.
3. Upload the contents of `noreita/`, including hidden `.htaccess` files. Verify your server blocks direct HTTP access to configuration files and their backups, databases, templates, and the `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, and `tmp/` directories. On nginx or hosts that ignore `.htaccess`, configure these restrictions explicitly; see the [server requirements](requirements.md) (Japanese).
4. Open the board URL and use the Administration link to sign in.

## Choose a language

The board uses your saved selection first, then your browser preferences, then `site.default_locale`. In `config.local.php`, set `site.default_locale` to `ja`, `en` (the default), `zh-Hans`, `zh-Hant`, `ko`, `es`, or `pt`. Public pages and administration share the same preference. Post content is not translated. If your installation enables `features.japanese_filter`, disable it to accept posts without Japanese text.

## Update

Back up your database, posted images, thumbnails, session data, and `config.local.php`. Replace the distributed application files, including `config.php` and `.htaccess`, without overwriting or deleting local settings or data. See the [update guide](update.md) (Japanese) for deployment details.
