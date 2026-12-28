# Backup and restore procedure

[日本語](../backup.md) · English · [简体中文](../zh-Hans/backup.md) · [繁體中文](../zh-Hant/backup.md) · [한국어](../ko/backup.md) · [Español](../es/backup.md) · [Português](../pt/backup.md)

## In case of failure or accidental deletion

At a minimum, save the following together.

- `config.local.php`
- SQLite database files such as `reita.db`
- The `img/` and `thumbnail/` directories
- If needed, the locations where drawing animations, PSD files, and similar data are stored

If you copy only the DB file while SQLite is in operation, the copy may not include the latest data when WAL is in use. For this reason, you need to either copy it while the board is stopped or use a procedure based on SQLite's backup feature.

## Automatic backup during DB migration

In v3.5 and later, a consistent SQLite backup is created automatically in the `backup/` directory before the DB schema is updated. The file name includes the schema version before the update and the date and time.

The automatic backup covers only the DB. It does not include `config.local.php` or posted images, so it is not a substitute for regular backups. To restore, stop the board, move the current DB to another location, and then put the backup file back under the DB name specified by `database.name` in `config.local.php`.

## Temporary staging when posts are deleted

When a post with an image is deleted, the related images, animations, and thumbnails, along with a manifest for restoration, are temporarily moved to `backup/delete-staging/` before the DB is updated. If deletion from the DB fails, they are automatically restored to their original location; if it succeeds, the staged files are deleted.

If processing is interrupted because the PHP process was killed or the server went down, recovery runs automatically at the next startup. If the post recorded in the manifest still exists in the DB, the related files are returned to `img/`; if the post has already been deleted, deletion of the staged files is completed. If another request is in the middle of a deletion, its lock is detected and it is excluded from recovery.

Normally, no files remain in this directory. If a `delete-*` directory remains after a failure, do not delete it right away; check the state of the DB and `img/` first. Also keep the setting that denies HTTP access to all of `backup/`.

Data for which recovery cannot be decided, because of a corrupted or missing manifest, files not listed in it, or similar reasons,
is not deleted but quarantined in `backup/delete-quarantine/`. The reason for quarantine and the time of detection are recorded in
`quarantine.json` in each directory. By default, quarantined data is kept for 30 days and then deleted at startup, up to 10 items
at a time. Items that contain nested directories or symbolic links, and items that do not match the
naming rules, are not deleted automatically.
