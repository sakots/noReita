# 系統需求 / requirements

[日本語](../requirements.md) · [English](../en/requirements.md) · [简体中文](../zh-Hans/requirements.md) · 繁體中文 · [한국어](../ko/requirements.md) · [Español](../es/requirements.md) · [Português](../pt/requirements.md)

noReita 運作所需的伺服器條件

## 支援的 PHP 版本

- PHP 8.2 以上（不支援 PHP 8.1）
- 請為 PHP 本體套用提供者發布的最新安全性更新。僅滿足執行需求，並不代表已完成漏洞防護。

## 必要的擴充套件

- curl、gd、mbstring、pdo_sqlite
- `pdo_sqlite` 所使用的 SQLite 須為 3.25.0 以上（一般列表取得回覆時需要）
- （大多數租用主機應該都已安裝）

圖片上傳時顯示的支援格式，僅限於 GD 實際能夠讀取的格式。
要接受 AVIF，GD 必須支援 AVIF 輸入（`imagecreatefromavif()`）。
在不支援 AVIF 的伺服器上，AVIF 會從表單的選項中排除，即使送出也會在儲存前遭到拒絕。

## Composer 相依函式庫

Twig v3.32.1 以後與 BladeOne v5.0 以後的版本由 Composer 管理。預設的 `eda` 佈景主題使用 Twig，因此需要包含 Twig 的 `vendor/`。`monoreita` 佈景主題使用 BladeOne。若要從原始碼安裝或進行開發，請事先執行下列指令。

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

若使用包含 `vendor/` 的發行套件，則不需要在租用主機上執行 Composer。

Twig 範本（`*.twig`）不會直接作為 PHP 執行，只會由 noReita 透過 Twig 載入。為避免範本原始碼被直接從網頁伺服器取得，在 Apache 上請啟用內附的 `.htaccess`，在 nginx 上請套用本文件的拒絕存取設定。

## Apache 所需的設定

本文假設使用 `.htaccess` 有效的 Apache 或與 Apache 相容的伺服器。

根目錄的 `.htaccess` 會拒絕透過 HTTP 存取 `config.php`、`config.local.php`，以及 `config.local.php.bak`、`config.php.old`、`config.local.php~` 等以 `config` 開頭的設定備份檔名、佈景主題設定 PHP、Twig 與 BladeOne 範本、資料庫、日誌和中繼資料。佈景主題原始碼也會一併拒絕存取，包括 `.bak`、`.old` 等以點開頭的後綴，以及結尾的 `~`。`noreita/session/.htaccess`、`noreita/cache/.htaccess`、`noreita/backup/.htaccess`、`noreita/errorlog/.htaccess`、`noreita/auditlog/.htaccess`、`noreita/tmp/.htaccess` 會拒絕存取各自的整個目錄。`tmp/` 中尚未發布的圖片，只會透過會確認授權的 `index.php?mode=temporary_image` 顯示。這些檔案都同時收錄了 Apache 2.4 以後的 `Require all denied`，以及與 Apache 2.2 相容的 `Deny from all`。

有些 FTP 軟體不會顯示或傳送名稱以 `.` 開頭的檔案。上傳後，請確認根目錄、`session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/` 中都有各自的 `.htaccess`。請勿刪除這些檔案，也不要只將非公開檔案移到其他公開目錄。

在禁止使用 `.htaccess` 的伺服器上，必須透過伺服器管理畫面或 Apache 本體的設定，拒絕存取設定檔、資料庫、`session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/`。尤其是 `tmp/`，絕不可直接公開其中的暫存圖片。

## 經由反向代理時的來源 IP

預設情況下，判定來源 IP 時只使用網頁伺服器設定的 `REMOTE_ADDR`，不信任使用者可自行傳送的 `X-Forwarded-For` 與 `Client-IP`。一般的租用主機不需要變更設定。

只有在自行架設 CDN 或反向代理，且從網頁伺服器看到的 `REMOTE_ADDR` 永遠是該代理時，才在 `config.local.php` 指定最靠近伺服器的代理 IP 或 CIDR。請勿指定使用者端的 IP 範圍。

```php
'security' => [
  'trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48'],
],
```

僅當連線來自受信任的代理時，才會從右側開始驗證 `X-Forwarded-For`，並將受信任代理群之前的第一個 IP 視為連線來源。只要包含任何一個無效的值，就會忽略整個標頭。無論是否設定，都不會使用非標準的 `Client-IP`。

## 使用 nginx 時對資料庫、設定與佈景主題原始碼的保護

nginx 不使用 `.htaccess`。必須在 nginx 端設定拒絕存取 `session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/`、資料庫、`config.php`、`config.local.php` 及其備份檔名。

佈景主題方面，也請讓 `theme.php`、`theme_conf.php`、`theme_manifest.php`、`*.twig`、`*.blade.php`，以及它們加上 `.bak`、`.old`、結尾 `~` 等的檔案無法被直接取得。
例如，將下列規則放在一般用於執行 PHP 的 `location` 之前。請依安裝位置限定適用的路徑。

```nginx
location ~* /(?:theme(?:_conf|_manifest)?\.php|[^/]+\.(?:twig|blade\.php))(?:\.[^/]+|~)?$ {
    deny all;
}
```

## 必要的寫入權限

初始設定會將由瀏覽器取得的圖片與動畫檔案設為 `0644`，公開目錄設為 `0755`。這是以 PHP 用安裝使用者的權限執行的一般租用主機為前提。

在 Windows 上，`chmod()` 與 `fileperms()` 的數值無法正確表示 POSIX 權限，因此 noReita 不會檢查數值模式是否一致，而是確認必要的目錄與資料庫是否可讀寫。公開範圍請以所用網頁伺服器的存取控制與 Windows ACL 管理。

`session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/` 以 `0700` 管理，資料庫、日誌與資料庫備份以 `0600` 管理。請勿將它們改為 `0777` 或 `0666`。

`session/` 內的 PHP 工作階段檔案，自最後更新起超過 `security.session_file_lifetime` 後，會在有存取時以一定機率刪除。預設保留時間為 24 小時，目前使用中或已鎖定的工作階段不在刪除範圍內。

若因伺服器特有的執行方式而無法寫入，請在伺服器業者指定的範圍內調整 `permissions.public_directory` 等設定。允許群組或其他使用者寫入的設定，會在初始化時被視為不安全的設定而拒絕。

不需要讓 PHP 能夠寫入 noReita 的整個根目錄。請只對資料庫與上述執行時目錄授予寫入權限。只有在既有權限與設定值不同時，才會嘗試執行 `chmod()`。即使租用主機禁止 `chmod()`，只要目前的權限比設定值更嚴格，且 PHP 可以讀寫，就會繼續啟動。若帶有設定值中沒有的權限而無法確保安全，則會拒絕啟動。

v3.7.0 以前的 `config.php` 中的 `0606` 與 `0707` 並非安全的初始值，因此已廢除。從 v3 移轉時，請使用 `scripts/migrate-config-v3.php`。

## PHP 上傳容量與記憶體上限的參考值

繪圖儲存 API 預設接受最大 10 MiB 的 PNG 圖片、最大 20 MiB 的動畫或 PSD 等工作資料，以及最大 32 MiB 的整個 multipart 請求。上限可透過 `config.local.php` 的下列項目，在 32 MiB 以下的範圍內調整。

```php
'limits' => [
  'paint_image_kb' => 10240,
  'paint_work_kb' => 20480,
  'paint_request_kb' => 32768,
],
```

應用程式會依序驗證 `Content-Length`、PHP 解析出的實際檔案大小、與 POST 資料的合計，以及 PNG 的寬度與高度，超過時傳回 HTTP 413。根目錄的 `.htaccess` 也設定了 `LimitRequestBody 33554432`，因此在 Apache 上，會在 PHP 將 multipart 資料展開為暫存檔之前，拒絕超過 32 MiB 的請求。

PHP 端請以 `upload_max_filesize = 20M` 以上、`post_max_size = 32M` 以上為參考值。若將 PHP 端的值設得較小，該值就會成為實際的上限。nginx 上 `.htaccess` 不會生效，因此請設定 `client_max_body_size 32m;` 作為同等的上限。

設定伺服器的記憶體上限時，也請將 GD 解碼 PNG 所需的空間納入考量。除了所設定的畫布最大寬度與高度之外，儲存 API 還會拒絕超過 2,000 萬像素的 PNG。
