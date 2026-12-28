# 解除管理員登入鎖定

[日本語](../admin-login.md) · [English](../en/admin-login.md) · [简体中文](../zh-Hans/admin-login.md) · 繁體中文 · [한국어](../ko/admin-login.md) · [Español](../es/admin-login.md) · [Português](../pt/admin-login.md)

以管理員身分取得的 Misskey 文章授權與等待傳送的資料，會在登出、管理員工作階段逾期或變更管理員密碼時失效。重新登入後，也請重新取得文章的授權。以投稿者密碼取得的授權，不會因管理員登出而失效。

在 Misskey 整合功能中，從外部驗證返回時，以及即將傳送圖片與貼文（Note）之前，都會在資料庫中確認文章是否存在、授權、圖片名稱，以及取得授權時的文章內容。若等待期間文章遭刪除、圖片被替換，或顯示狀態、NSFW、內文等有所變更，則會中止傳送，並須重新取得文章的授權。即使是隱藏的文章，只要自投稿者或管理員取得授權後沒有變更，就可以分享。

管理員密碼輸入錯誤達到一定次數後，會暫時拒絕來自同一來源 IP 的管理員登入。鎖定期間會傳回 HTTP 429 與 `Retry-After` 標頭。

## 一般解除步驟

請等待畫面上顯示的時間，或 `Retry-After` 標頭所示的秒數後，再以正確的管理員密碼登入。初始設定的拒絕時間為 15 分鐘。

拒絕時間在 `config.local.php` 的 `admin.login.lockout` 中以秒為單位設定。鎖定期間即使輸入正確的管理員密碼，也不會解除。

## 需要立即解除時

請使用 FTP 軟體或伺服器的檔案管理員，只刪除下列檔案。

```text
noreita/session/admin-login-*.json
```

若可使用 SSH，可在 noReita 的安裝目錄執行下列指令。

```bash
find noreita/session -maxdepth 1 -type f -name 'admin-login-*.json' -delete
```

記錄的檔名使用來源 IP 的 HMAC，因此無法從檔名判別對應的 IP。此操作會解除所有來源 IP 的登入失敗記錄。

請勿刪除下列檔案。

- `noreita/session/.htaccess`
- `noreita/session/sess_*` 等 PHP 工作階段檔案
- `config.local.php`

刪除後，請重新開啟管理員登入畫面，並以正確的管理員密碼登入。已刪除的嘗試記錄會在下次登入失敗時自動建立。

## 反覆遭到鎖定時

- 請確認瀏覽器或密碼管理軟體中是否儲存了舊的管理員密碼。
- 請確認 `config.local.php` 的 `admin.password`。
- 變更管理員密碼後，既有的管理員登入工作階段會失效。
- 若持續出現不明的登入嘗試，請勿停用嘗試次數限制，並請一併查看伺服器的存取日誌。

若將 `admin.login.max_failures`、`admin.login.window`、`admin.login.lockout` 改為極小的值，抵禦暴力破解攻擊的能力會降低。
