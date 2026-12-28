# Troubleshooting

[日本語](../troubleshooting.md) · English · [简体中文](../zh-Hans/troubleshooting.md) · [繁體中文](../zh-Hant/troubleshooting.md) · [한국어](../ko/troubleshooting.md) · [Español](../es/troubleshooting.md) · [Português](../pt/troubleshooting.md)

## For board users

| Symptom | What to check |
| --- | --- |
| A picture you saved is not in the list | Saving in the tool alone does not publish it. Open the post form from "Unposted drawings" and publish it with "Post". |
| You cannot attach a file | Check that uploads are enabled on the board, and check the supported formats and the size and dimension limits shown on the screen. For animations, do not close the page until conversion and posting are finished. |
| The reply form does not appear | Replies may not be accepted, depending on the board's settings and the reply period. |
| You cannot edit or delete a post | Check the post number and the password you set when posting. If you do not know the password, contact the administrator. |
| A reference error ID was displayed | Tell the administrator the error ID, the time it occurred, and what you did just before it. Do not send your password. |

## For people installing or administering a board

- **The board does not open right after installation:** See the [installation steps](setup.md) and [Requirements](requirements.md). Check for files missing from the upload, the PHP extensions, and the permissions of the runtime directories.
- **A configuration error appears:** Check `config.local.php`. If you need details, copy `debug.local.example.php` to `debug.local.php`, enable diagnostics, and allow only the IP you are investigating from. Make sure the diagnostic file cannot be retrieved over HTTP, and disable or delete it after the investigation.
- **Administrator login has been restricted:** See [Unlocking administrator login](admin-login.md).
- **A reference error ID was displayed:** Follow the [error investigation procedure](errors.md) and check the private log entry that corresponds to the ID.
- **The board does not work after an update:** See [Updating and rolling back](update.md). Do not overwrite the settings, post DB, or images with the distribution files.
