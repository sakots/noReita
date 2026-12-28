# noReita 使用與安裝指南

[日本語](../README.md) · [English](guide.en.md) · [简体中文](guide.zh-Hans.md)

noReita 是一套使用 SQLite 的繪圖留言板，支援上傳圖片、搜尋、主題標籤與瀏覽器內繪圖。內附的 eda 和 monoreita 佈景主題在公開頁面與管理介面支援日文、英文、簡體中文、繁體中文、韓文、西班牙文與葡萄牙文。

## 安裝

1. 使用 PHP 8.2 或更新版本，並啟用 `curl`、`gd`、`mbstring` 和 `pdo_sqlite` 擴充套件。下載[發行套件](https://github.com/sakots/noReita/releases/latest)。若從原始碼安裝，請執行 `composer install --working-dir=noreita --no-dev --prefer-dist`。
2. 將 `noreita/config.local.example.php` 複製為 `noreita/config.local.php`。為 `admin.password` 設定獨立的高強度密碼，並將 `site.base_url` 設為留言板的完整公開網址，結尾須有 `/`。站台專用設定請寫入 `config.local.php`，不要修改 `config.php`。
3. 上傳 `noreita/` 內的內容，包括隱藏的 `.htaccess` 檔案。確認無法透過 HTTP 直接存取設定檔及其備份、資料庫、範本，以及 `session/`、`cache/`、`backup/`、`errorlog/`、`auditlog/`、`tmp/` 目錄。若使用 nginx 或主機不讀取 `.htaccess`，請另行設定存取限制，參閱[伺服器需求](requirements.md)（日文）。
4. 開啟留言板，從管理連結登入。

## 選擇語言

顯示語言依序使用已儲存的選擇、瀏覽器偏好的語言、`site.default_locale`。在 `config.local.php` 中可將 `site.default_locale` 設為 `ja`、`en`（預設）、`zh-Hans`、`zh-Hant`、`ko`、`es` 或 `pt`。公開頁面與管理介面共用語言設定；文章內容不會翻譯。若站台已啟用 `features.japanese_filter`，請關閉該選項，才能接受不含日文的文章。

## 更新

請先備份資料庫、文章圖片、縮圖、工作階段資料與 `config.local.php`。更新發行套件內的程式檔案（包括 `config.php` 和 `.htaccess`），但不要覆寫或刪除本機設定與資料。部署細節請參閱[更新指南](update.md)（日文）。
