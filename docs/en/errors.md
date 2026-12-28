# Error investigation procedure

[日本語](../errors.md) · English · [简体中文](../zh-Hans/errors.md) · [繁體中文](../zh-Hant/errors.md) · [한국어](../ko/errors.md) · [Español](../es/errors.md) · [Português](../pt/errors.md)

noReita does not show PHP internal paths, exception messages, or stack traces on production screens. When an internal error occurs, users are shown the date it occurred and a reference ID.

```text
An internal error occurred. Date: 20260728 / Please inform the administrator of error ID: 20260728123456-a1b2c3d4
```

## Where the site owner should look

Check the following log using an FTP client, your server's file manager, or SSH.

```text
noreita/errorlog/error-YYYYMMDD.log
```

If you can log in as an administrator, you can also check it from `[Error log]` on the administration screen. You can filter by date, record type, and HTTP 4xx/5xx, and the newest 100 entries for that day are shown. The log files themselves remain inaccessible over HTTP.

Successful state changes made from the administration screen are recorded as `admin-audit` in the following audit log, which is separate from the error log.

```text
noreita/auditlog/audit-YYYYMMDD.log
```

You can also check it from `[Audit log]` on the administration screen. For login and logout, editing, deleting, hiding, and unhiding posts, theme settings, and deleting and cleaning up temporary images, only the type of operation and the number of items are kept. Post numbers, image names, passwords, IP addresses, and theme setting values are not recorded. Existing `admin-audit` entries recorded in `errorlog/` before the update are not moved and can still be viewed on the error log screen.

When a file reaches the default size of 5 MiB, logs are rotated in order starting with `error-YYYYMMDD.1.log`.
By default, up to 5 files are kept per day; once the limit is reached, noReita's logs do not grow further, and a summary is
sent to the hosting server's standard PHP error log.

The log is JSON with one entry per line. Each line records `date` (`YYYYMMDD`) and
`error_id` as separate items so they are easy to search. First narrow down the log file and lines by date,
then search for the `error_id` reported by the user. Entries also include the time of occurrence, PHP version,
request path, exception type, internal file and line number, and stack trace.

```json
{"timestamp":"2026-07-28T12:34:56+09:00","date":"20260728","error_id":"20260728123456-a1b2c3d4"}
```

```bash
grep '20260728123456-a1b2c3d4' noreita/errorlog/error-20260728.log
```

POST data, cookies, and full sessions are not recorded. Secret values known at runtime, such as the administrator password, CSRF tokens, and Misskey tokens, are replaced with `[REDACTED]`. However, information that post content or custom plugins have embedded in exception messages cannot always be fully identified, so do not paste entire logs in public places.

## If no log is created

- Check that PHP can write to `errorlog/`. The default permissions are `0700` for the directory and `0600` for log files.
- Check that `errorlog/.htaccess` has been uploaded.
- For the audit log, likewise check the write permission of `auditlog/` and check `auditlog/.htaccess`.
- If writing fails, a summary is sent to the hosting server's standard PHP error log.
- Syntax errors in `.htaccess` itself, errors that occur before PHP starts, and a missing `error_handler.inc.php` cannot be recorded in the application's log. In these cases, check the error log in your server's control panel.

It is normal to get a 403 when accessing `errorlog/` or `auditlog/` in a browser. Do not remove the access-denial settings in order to view the logs.

## Checking warnings

Warnings and notices that allow processing to continue are recorded in the log without being shown on public screens. No error ID is displayed in this case, so use the time of occurrence and what was being done as clues to check the log for that time.

Errors in the drawing save API and the Misskey callback are also recorded in the same `errorlog/`. For 4xx errors, a short error body that remains compatible with each app is returned; for 5xx errors, internal paths, cURL details, and Misskey API responses are not disclosed, and the same kind of dated reference ID as on normal screens is returned.

Logs are cleaned up probabilistically on access. By default, those more than 30 days past their last update are deleted, up to 20
at a time. The current day's logs, logs being written, and files that do not match the naming rules are not deleted.

You can change the retention period, the size per file, and the number of files per day in `config.local.php`. The audit log is configured separately with `audit_log` and is kept for 365 days by default.

The allowed ranges are the same for `error_log` and `audit_log`: `retention_days` is 1 to 3,650 days,
`max_bytes` is 65,536 to 104,857,600 bytes, and `max_files_per_day` is 1 to 100.
Settings outside these ranges cause a configuration error at startup. Previously, some out-of-range values were corrected automatically when logs were saved.
If you have any such settings, change them to values within the ranges before updating.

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
