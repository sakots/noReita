# Unlocking administrator login

[日本語](../admin-login.md) · English · [简体中文](../zh-Hans/admin-login.md) · [繁體中文](../zh-Hant/admin-login.md) · [한국어](../ko/admin-login.md) · [Español](../es/admin-login.md) · [Português](../pt/admin-login.md)

Misskey post authorizations and pending data obtained as an administrator are invalidated when you log out, when the administrator session expires, or when the administrator password is changed. After logging in again, obtain authorization for the post again. Authorizations obtained with the author's password are not invalidated by administrator logout.

In the Misskey integration, the DB is checked on return from external authentication and immediately before the image and note are sent, to verify that the post exists, the authorization, the image name, and the post content at the time of authorization. If, while waiting, the post is deleted, its image is replaced, or its visibility, NSFW setting, comment, or other content is changed, sending is canceled and authorization for the post must be obtained again. Hidden posts can also be shared if they have not changed since the author or an administrator authorized them.

If the administrator password is entered incorrectly a certain number of times, administrator login from the same client IP is temporarily refused. While locked, HTTP 429 and a `Retry-After` header are returned.

## Normal unlocking procedure

Wait for the time shown on the screen, or the number of seconds given in the `Retry-After` header, and then log in with the correct administrator password. The default lockout time is 15 minutes.

The lockout time is set in seconds with `admin.login.lockout` in `config.local.php`. Entering the correct administrator password during a lockout does not release it.

## If you need to unlock immediately

Using an FTP client or your server's file manager, delete only the following files.

```text
noreita/session/admin-login-*.json
```

If you can use SSH, you can run the following in the directory where noReita is installed.

```bash
find noreita/session -maxdepth 1 -type f -name 'admin-login-*.json' -delete
```

The record file names use an HMAC of the client IP, so you cannot tell which IP a file belongs to from its name. This operation clears the failed login records for all client IPs.

Do not delete the following files.

- `noreita/session/.htaccess`
- PHP session files such as `noreita/session/sess_*`
- `config.local.php`

After deleting the files, reopen the administrator login screen and log in with the correct administrator password. The deleted attempt records are created again automatically the next time a login fails.

## If you are locked out repeatedly

- Check whether an old administrator password is saved in your browser or password manager.
- Check `admin.password` in `config.local.php`.
- If you change the administrator password, existing administrator login sessions become invalid.
- If attempts you do not recognize continue, do not disable the attempt limit; check the server's access log as well.

Changing `admin.login.max_failures`, `admin.login.window`, or `admin.login.lockout` to extremely small values weakens resistance to brute-force attacks.
