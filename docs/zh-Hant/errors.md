# 錯誤調查步驟

[日本語](../errors.md) · [English](../en/errors.md) · [简体中文](../zh-Hans/errors.md) · 繁體中文 · [한국어](../ko/errors.md) · [Español](../es/errors.md) · [Português](../pt/errors.md)

noReita 不會在正式環境的畫面上顯示 PHP 的內部路徑、例外訊息或堆疊追蹤。發生內部錯誤時，會向使用者顯示發生日期與供查詢用的編號。

```text
發生了內部錯誤。日期：20260728 / 請將錯誤編號 20260728123456-a1b2c3d4 告知管理員。
```

## 安裝者應查看的位置

請使用 FTP 軟體、伺服器的檔案管理員或 SSH 查看下列日誌。

```text
noreita/errorlog/error-YYYYMMDD.log
```

若能以管理員身分登入，也可以從管理畫面的 `[錯誤日誌]` 查看。可依日期、記錄類型與 HTTP 4xx/5xx 篩選，並顯示該日最新的 100 則。日誌檔案本身仍不會透過 HTTP 公開。

從管理畫面成功執行的狀態變更，會以 `admin-audit` 記錄到下列獨立於錯誤日誌的稽核日誌。

```text
noreita/auditlog/audit-YYYYMMDD.log
```

也可以從管理畫面的 `[稽核日誌]` 查看。對於登入與登出，文章的編輯、刪除、隱藏與重新顯示，佈景主題設定，以及暫存圖片的刪除與清理，只會留下操作類型與筆數。不會記錄文章編號、圖片名稱、密碼、IP 位址或佈景主題設定值。更新前記錄在 `errorlog/` 的既有 `admin-audit` 不會移動，可從原本的錯誤日誌畫面查看。

單一檔案達到預設的 5 MiB 時，會從 `error-YYYYMMDD.1.log` 開始依序輪替。預設每天最多 5 個檔案，達到上限後不再增加 noReita 的日誌，而是將摘要送往租用主機標準的 PHP 錯誤日誌。

日誌為每行一筆的 JSON。每行都將便於搜尋的 `date`（`YYYYMMDD`）與 `error_id` 記錄為獨立的項目。請先依日期縮小日誌檔案或行的範圍，再搜尋使用者告知的 `error_id`。此外還包含發生日期時間、PHP 版本、請求路徑、例外類型、內部檔案與行號，以及堆疊追蹤。

```json
{"timestamp":"2026-07-28T12:34:56+09:00","date":"20260728","error_id":"20260728123456-a1b2c3d4"}
```

```bash
grep '20260728123456-a1b2c3d4' noreita/errorlog/error-20260728.log
```

不會記錄 POST 資料、Cookie 與整個工作階段。管理員密碼、CSRF 權杖、Misskey 權杖等執行時可得知的機密值，會替換為 `[REDACTED]`。但是，未必能完全辨識文章內文或自訂外掛嵌入例外訊息中的資訊，因此請勿將整份日誌貼到公開的地方。

## 未建立日誌時

- 請確認 PHP 是否可寫入 `errorlog/`。初始設定的權限為目錄 `0700`、日誌檔案 `0600`。
- 請確認是否已上傳 `errorlog/.htaccess`。
- 若為稽核日誌，請同樣確認 `auditlog/` 的寫入權限與 `auditlog/.htaccess`。
- 若寫入失敗，摘要會送往租用主機標準的 PHP 錯誤日誌。
- `.htaccess` 本身的語法錯誤、PHP 啟動前的錯誤，以及缺少 `error_handler.inc.php` 的情況，無法記錄到應用程式的日誌。此時請查看伺服器管理畫面的錯誤日誌。

從瀏覽器存取 `errorlog/` 或 `auditlog/` 時，出現 403 才是正常的。請勿為了查看日誌而解除拒絕存取的設定。

## 查看 Warning

可以繼續處理的 Warning 與 Notice 不會顯示在公開畫面上，而是記錄到日誌。此時畫面不會顯示錯誤編號，請以發生日期時間與操作內容為線索，查看對應時間的日誌。

繪圖儲存 API 與 Misskey 回呼的錯誤也會記錄到同一個 `errorlog/`。4xx 會傳回與各應用程式保持相容的簡短錯誤內容；5xx 不會公開內部路徑、cURL 的詳細資訊與 Misskey API 的回應內容，而是傳回與一般畫面相同、附有日期的查詢編號。

日誌會在有存取時以一定機率進行清理，預設每次最多刪除 20 個自更新起超過 30 天的檔案。不會刪除當天的日誌、寫入中的日誌，以及不符合命名規則的檔案。

保留期間、單一檔案的大小與每天的檔案數，可在 `config.local.php` 變更。稽核日誌以 `audit_log` 另行設定，預設保留 365 天。

`error_log` 與 `audit_log` 的允許範圍相同。`retention_days` 為 1～3,650 天，`max_bytes` 為 65,536～104,857,600 位元組，`max_files_per_day` 為 1～100。
超出範圍的設定會在啟動時成為設定錯誤。以前，部分超出範圍的值會在儲存時自動修正。
若有這類設定，請在更新前改為範圍內的值。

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
