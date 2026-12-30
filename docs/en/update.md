# Update procedure

[日本語](../update.md) · English · [简体中文](../zh-Hans/update.md) · [繁體中文](../zh-Hant/update.md) · [한국어](../ko/update.md) · [Español](../es/update.md) · [Português](../pt/update.md)

How to update safely to a new release

## What to back up before updating and must not overwrite

- `config.local.php`
- The SQLite database (*.db files)
- Posted images
- Thumbnails
- Sessions and similar data

Since v4, `config.php` holds the distributed defaults and is overwritten when you update. Write settings specific to your site
only in `config.local.php`. New default items are picked up automatically from the updated `config.php`,
and only the items present in the local file are overridden.

When you update the program files, upload the `.htaccess` files too. If your FTP client is set not to transfer
hidden files, check them individually.

## Updating to the latest main over SFTP or FTPS

From your own computer, you can update noReita v4 on a server to the latest `main` branch on GitHub.
`main` also contains changes that have not been released yet. Always make a [backup](backup.md) first.

On Windows, you only need to install [Git for Windows](https://gitforwindows.org/).
On macOS and Linux, you need `git` and a `curl` that supports the method you use (SFTP or FTPS).
GitHub CLI, PHP, and Composer are not required.

1. Copy `scripts/.env.example` to `scripts/.env`, and enter the protocol, host name, user name, password, and the directory on the server that contains `index.php`.
2. On Windows, double-click `scripts/update-remote.bat`. On macOS and Linux, run the following.

```bash
bash scripts/update-remote.sh --dry-run  # Only check the connection and the files to transfer
bash scripts/update-remote.sh            # Answer y to the question to update
```

The first time you connect over SFTP, the server's fingerprint is displayed. Answer `y` only if it matches
the value published by your hosting provider.

`config.local.php`, the DB, posted images, and similar data are not changed. `config.php`, `.htaccess`, and the bundled themes are overwritten.
Extra files on the server are not deleted. If the update stops partway, run the script again.
The PHP libraries (`vendor/`) are taken from the latest release. While `composer.lock` on `main` differs from the latest release,
the script stops without transferring anything. It cannot be used to update from v3.

`.env` contains your password. Do not publish it or upload it to the server.
To update several boards, use separate settings files and specify one, as in `bash scripts/update-remote.sh SETTINGS_FILE`.

## Uploading to multiple installations over SSH

If you omit the arguments, `noreita/` in the repository is used as the source. Prepare `vendor/` beforehand with
`composer install --working-dir=noreita --no-dev --prefer-dist`.
To transfer from a distribution archive, you can pass the extracted `noReita/noreita/` as an argument.
`rsync` is required both locally and at the destination. Create the destination directories in advance,
and verify the SSH host keys and register them in `known_hosts`.

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

The key used is `~/.ssh/deploy_key`. `board2` can also be a `Host` name from `~/.ssh/config`.
At first, the script only displays the changes. After checking them, add `--apply` immediately after `upload-ssh.sh`
to actually transfer the files. Extra files at the destination are not deleted, and the local settings, DB, and default
operational data directories are not transferred. The distributed `.htaccess` and `config.php` files are transferred.
File contents are compared, so a file is updated if its contents differ even when its size and modification time are the same.

To omit the arguments, save the key's file name and the destinations in `~/.ssh/noreita-upload.txt`.
The first effective line is the key's file name, and each line after that is one destination.
Blank lines and lines beginning with `#` are ignored.
Do not write the contents of the private key.

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

Specify the port for each destination as a number from 1 to 65535. You can also use `HOST:/absolute/path/`
without a port. In that case, the port set in `~/.ssh/config` is used (or 22 if there is none).

```bash
bash scripts/upload-ssh.sh          # Preview
bash scripts/upload-ssh.sh --apply  # Actually transfer
```

To use a different configuration file and source, specify `--config FILE SOURCE_DIR`.

## Updating to v4.14.2

This version includes a fix for a problem that allowed third parties to edit or delete posts with no password set.
Update the program files on existing sites too. No configuration changes or manual DB migration are needed.

After the update, posts with no password set can no longer be edited or deleted as their author.
Perform any necessary operations from the administration screen after logging in as an administrator.
Owner authentication for posts that have a password, and administrator operations, continue to work as before.

For details of the three fixes in this release, see the [changelog](../../changelog.md) (Japanese).

## Migrating from a v3 `config.php` to v4

Before updating, back up your current v3 `config.php` outside the board directory, and run the v4 conversion tool
locally or on a server where the CLI is available.

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

To check only the result first, use `--dry-run`. The source file is executed as trusted PHP.
Check the generated `config.local.php` and deploy it together with the v4 `config.php`, `bootstrap.php`, and
`config_loader.inc.php`. Existing files are not overwritten without `--force`.

When updating with Git, a leftover `noreita/config.php`, which was untracked in older versions, conflicts with the file
tracked in v4. After converting and backing up, move the old file out of the installation before updating.

## Versions that require a DB migration script

When updating from v2 to the v3 series, run `plugins/noreita_db2_to_3.php` first.

Databases from v3 onward record a schema version, and the necessary updates are applied in order when noReita starts. If an update is needed, a backup of the SQLite database is created automatically in the `backup/` directory before processing. For example, the addition of the `image_alt` column, which stores image descriptions, is also applied automatically at startup, so board administrators do not need to run any SQL.

- Processing that fails with an error during migration is rolled back
- A DB with a newer schema than the current noReita is not changed
- Even though automatic backups exist, back up the entire site manually before updating

## Syntax check and smoke test after updating

The test scripts below are included in the source repository. If you update using only a distribution archive,
check after updating that you can view the board, post, edit, and delete, and that the drawing features you use work.

Run `scripts/lint-php.sh` and `scripts/smoke-test.sh`

First, install the Composer dependencies according to `composer.lock`.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

In an environment with the dependencies in place, also run the HTTP integration test for posting, searching, and deleting.

```bash
scripts/integration-test.sh
```

This test uses a temporary directory and a temporary SQLite DB, and does not change the `config.local.php` or DB of an installed board.

After updating, also access `noreita/errorlog/`, `noreita/auditlog/`, and `noreita/tmp/` in a browser and confirm that each returns 403.
For how to investigate PHP errors, see the [error investigation procedure](errors.md).

In GitHub Actions, each job for PHP 8.2, 8.3, 8.4, and 8.5 installs the dependencies once and runs the PHP syntax check, smoke test, and HTTP integration test. Translation and theme diagnostics and the audit of Composer dependencies run in the PHP 8.5 job.

## Returning to the previous version if something goes wrong

Download the older version from the GitHub releases
The files you must not overwrite are the same as those listed above
