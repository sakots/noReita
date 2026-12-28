# Requirements

[日本語](../requirements.md) · English · [简体中文](../zh-Hans/requirements.md) · [繁體中文](../zh-Hant/requirements.md) · [한국어](../ko/requirements.md) · [Español](../es/requirements.md) · [Português](../pt/requirements.md)

Server conditions for running noReita

## Supported PHP versions

- PHP 8.2 or later (PHP 8.1 is not supported)
- Apply the latest security updates from the provider to PHP itself. Meeting the operating requirements alone does not fully protect you against vulnerabilities.

## Required extensions

- curl, gd, mbstring, pdo_sqlite
- The SQLite used by `pdo_sqlite` must be 3.25.0 or later (needed to fetch replies in the normal list)
- (Most shared hosting servers probably have these installed)

The supported formats shown for image uploads are limited to those GD can actually read.
Accepting AVIF requires AVIF input support in GD (`imagecreatefromavif()`).
On servers without AVIF support, it is removed from the choices in the form, and any AVIF sent anyway is rejected before it is saved.

## Composer dependencies

Twig v3.32.1 or later and BladeOne v5.0 or later are managed with Composer. The default `eda` theme uses Twig, so a `vendor/` directory containing Twig is required. The `monoreita` theme uses BladeOne. If you install or develop from the source code, run the following first.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

If you use a distribution package that includes `vendor/`, you do not need to run Composer on your hosting server.

Twig templates (`*.twig`) are not executed directly as PHP; noReita loads them only through Twig. To keep template sources from being retrieved directly from the web server, enable the bundled `.htaccess` on Apache, and apply the access-denial settings in this document on nginx.

## Required settings on Apache

An Apache or Apache-compatible server with `.htaccess` enabled is assumed.

The root `.htaccess` denies HTTP access to `config.php` and `config.local.php`, as well as configuration backup names beginning with `config` such as `config.local.php.bak`, `config.php.old`, and `config.local.php~`, theme configuration PHP, Twig and BladeOne templates, databases, logs, and metadata. Theme sources are also denied, including names with dotted suffixes such as `.bak` and `.old` or a trailing `~`. `noreita/session/.htaccess`, `noreita/cache/.htaccess`, `noreita/backup/.htaccess`, `noreita/errorlog/.htaccess`, `noreita/auditlog/.htaccess`, and `noreita/tmp/.htaccess` each deny access to their entire directory. Unposted images in `tmp/` are displayed only through `index.php?mode=temporary_image`, which checks authorization. All of these files contain both `Require all denied` for Apache 2.4 and later and `Deny from all` for Apache 2.2 compatibility.

Some FTP clients do not show or transfer files whose names begin with `.`. After uploading, confirm that `.htaccess` exists in the root, `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, and `tmp/`. Do not delete these files, and do not move private files on their own to another public directory.

On servers where `.htaccess` is prohibited, you must deny access to the configuration files, the DB, `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, and `tmp/` through the server control panel or the main Apache configuration. In particular, the temporary images in `tmp/` must never be made directly public.

## Client IP behind a reverse proxy

By default, only `REMOTE_ADDR`, which is set by the web server, is used to determine the client IP; `X-Forwarded-For` and `Client-IP`, which users can send themselves, are not trusted. No change is needed on ordinary shared hosting.

Only if you run your own CDN or reverse proxy, and `REMOTE_ADDR` as seen by the web server is always that proxy, specify the IP or CIDR of the nearest proxy in `config.local.php`. Never specify an IP range belonging to users.

```php
'security' => [
  'trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48'],
],
```

Only when the connection comes from a trusted proxy is `X-Forwarded-For` checked from right to left, and the first IP in front of the group of trusted proxies treated as the client. If it contains even one invalid value, the entire header is ignored. The nonstandard `Client-IP` is never used, regardless of the settings.

## Protecting the DB, configuration, and theme sources on nginx

nginx does not use `.htaccess`. You must configure nginx to deny access to `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, `tmp/`, the database, and `config.php` and `config.local.php` along with their backup names.

For themes as well, make sure that `theme.php`, `theme_conf.php`, `theme_manifest.php`, `*.twig`,
and `*.blade.php`, as well as their variants with `.bak`, `.old`, a trailing `~`, and so on, cannot be retrieved directly.
For example, place the following rule before the usual `location`
that executes PHP. Limit the target path to suit your installation.

```nginx
location ~* /(?:theme(?:_conf|_manifest)?\.php|[^/]+\.(?:twig|blade\.php))(?:\.[^/]+|~)?$ {
    deny all;
}
```

## Required write permissions

By default, image and animation files served to browsers are set to `0644` and public directories to `0755`. This assumes typical shared hosting where PHP runs with the permissions of the installing user.

On Windows, the numeric values of `chmod()` and `fileperms()` do not accurately represent POSIX permissions, so noReita does not check that numeric modes match. Instead, it checks that the necessary directories and the DB are readable and writable. Manage what is publicly accessible with your web server's access control and Windows ACLs.

`session/`, `cache/`, `backup/`, `errorlog/`, and `auditlog/` are managed with `0700`, and the DB, logs, and DB backups with `0600`. Do not change these to `0777` or `0666`.

PHP session files in `session/` are deleted probabilistically on access once `security.session_file_lifetime` has passed since their last update. The default retention time is 24 hours, and sessions that are currently in use or locked are not deleted.

If writing fails because of the way your server executes PHP, adjust `permissions.public_directory` and related settings within the range specified by your hosting provider. Settings that allow writing by the group or other users are rejected as unsafe during initialization.

You do not need to make the entire noReita root directory writable by PHP. Grant write permission only to the DB and the runtime directories listed above. `chmod()` is attempted only when existing permissions differ from the configured values. Even if your hosting provider prohibits `chmod()`, startup continues as long as the current permissions are stricter than the configured values and PHP can read and write. If permissions not in the configured values are present and safety cannot be ensured, startup is refused.

The `0606` and `0707` values found in `config.php` up to v3.7.0 were dropped because they are not safe defaults. When migrating from v3, use `scripts/migrate-config-v3.php`.

## Guidelines for PHP upload size and memory limits

The drawing save API accepts, by default, PNG images up to 10 MiB, working data such as animations and PSD files up to 20 MiB, and an entire multipart request up to 32 MiB. You can adjust the limits, up to 32 MiB, with the following items in `config.local.php`.

```php
'limits' => [
  'paint_image_kb' => 10240,
  'paint_work_kb' => 20480,
  'paint_request_kb' => 32768,
],
```

The application checks, in stages, `Content-Length`, the actual file sizes parsed by PHP, the total including POST data, and the width and height of the PNG, and returns HTTP 413 if a limit is exceeded. The root `.htaccess` also sets `LimitRequestBody 33554432`, so on Apache, requests over 32 MiB are rejected before PHP expands the multipart data into temporary files.

On the PHP side, aim for at least `upload_max_filesize = 20M` and at least `post_max_size = 32M`. If you set lower values in PHP, those become the effective limits. Because `.htaccess` has no effect on nginx, set `client_max_body_size 32m;` as the equivalent limit.

When setting the server's memory limit, also allow for the memory GD uses to decode PNGs. In addition to enforcing the configured maximum canvas width and height, the save API rejects PNGs of more than 20 million pixels.
