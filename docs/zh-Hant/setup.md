# 安裝 noReita

[日本語](../setup.md) · [English](../en/setup.md) · [简体中文](../zh-Hans/setup.md) · 繁體中文 · [한국어](../ko/setup.md) · [Español](../es/setup.md) · [Português](../pt/setup.md)

本文是為要全新安裝留言板的人所寫的步驟。既有的留言板請使用[更新步驟](update.md)。

1. 在[系統需求](requirements.md)中確認 PHP 8.2 以上、必要的擴充套件、SQLite 版本，以及拒絕存取的設定。
2. 解壓縮[最新版本](https://github.com/sakots/noReita/releases/latest)的發行檔案，將其中的 `noreita/` 上傳到伺服器。隱藏檔案 `.htaccess` 也請一併傳送。發行檔案已包含 PHP 的相依函式庫。
3. 將 `noreita/config.local.example.php` 複製為 `config.local.php`。請勿直接修改作為發行預設值的 `config.php`。至少要設定管理員密碼，以及結尾加上 `/` 的公開網址。

```php
<?php
return [
  'admin' => ['password' => '不易猜測的管理員密碼'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. 開啟留言板，確認可以測試發文、可以登入管理畫面，並且[無法透過 HTTP 取得非公開的檔案與目錄](requirements.md)。

## 營運設定

- **繪圖應用程式：** 預設會載入位於 [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/) 的應用程式。若要變更存放位置，請修改 `config.local.php` 的 `paths`。
- **上傳圖片與繪圖動畫：** 以 `features.image_upload` 設定啟用或停用，以 `features.upload_webp` 設定是否轉換為 WebP。一般圖片的上限為 `limits.upload_kb`、`limits.image_width`、`limits.image_height`，縮小後尺寸的上限為 `limits.upload_resize_width` 與 `limits.upload_resize_height`。繪圖動畫、產生的 PNG 與整個請求，則分別套用 `limits.paint_work_kb`、`limits.paint_image_kb`、`limits.paint_request_kb`。
- **日記模式：** 啟用 `features.diary_mode` 後，只有管理員可以發表新主題。可用 `features.diary_allow_public_replies` 選擇是否允許一般使用者回覆。
- **佈景主題與配色：** 以 `paths.theme` 選擇佈景主題。使用 eda 時，可從管理畫面的「佈景主題配色」儲存配色。使用預設的 eda 時，`noreita/theme/eda/theme_settings.db` 會在初次啟動時建立，因此 PHP 需要對佈景主題目錄具有寫入權限。請禁止透過 HTTP 存取此資料庫；檔案的預設權限為 `0600`。

## 試用 ShiPainter NEO

ShiPainter NEO 目前為測試版，預設停用。若要在留言板上試用，請在 `config.local.php` 的 `features` 加入 `'shipainter_neo' => true`。預設會載入 `https://oekakibbs.moe/apps/sneo/` 的 `s-neo.js` 與 `s-neo.css`。若要使用其他部署位置，請在 `paths.shipainter_neo` 指定結尾為 `/` 的目錄。

在留言板選擇 **ShiPainter NEO** 進行繪圖，再從工具的「投稿」前往留言板的發文表單。請附上內文發文，並確認圖片的使用工具顯示為 **ShiPainter NEO**。也可用於回覆中的繪圖，以及從靜態圖片繼續繪畫。圖層會以 `.npch` 儲存在與圖片相同的位置，並可透過「繼續繪畫」還原（ShiPainterNEO 1.0.0α9 以後）。由於其中也包含隱藏的圖層，取得檔案的人可以看到這些圖層。若合計超過 `limits.paint_work_kb`，會詢問是否只發布圖片。啟用「錄製動畫」後繪圖，繪製過程也會存入 `.npch`，並可從文章的「動畫」播放。中途擦掉的圖畫也會留在過程中。若僅繪製過程就超過上限，會詢問是否排除過程後發布。

在 ShiPainter NEO 投稿的「繼續繪畫」頁面中，如果可以選擇「從動畫繼續」，工具就會固定為 ShiPainter NEO。「從動畫繼續」會保留圖層和先前的繪製過程。如果目前版本能讀取這些過程，也可以復原先前的操作。在同一頁面選擇「從圖片繼續」，則從一張合併後的圖片開始，不保留圖層和繪製過程。只有圖層而沒有繪製過程時，選用 ShiPainter NEO 即可保留圖層。

繪圖頁面的調色盤面板（DynamicPalette）與 PaintBBS NEO 的用法相同（需要 ShiPainterNEO 1.0.0β15 以上版本）。支援載入投稿表單中選擇的調色盤，替換、儲存 14 種顏色及調整亮度，以及矩陣和漸層。還可以用「FIT」將繪圖頁面和調色盤面板擴展到整個瀏覽器視窗（需要 ShiPainterNEO 1.0.0β16 以上版本）。恢復一般顯示後，縮放倍率維持不變。PaintBBS NEO 專用的「TOOL」不會顯示。

設定 `security.click_count`、`security.timer`（繼續繪畫時為 `security.continue_click_count`、`security.continue_timer`）後，操作次數或時間不足的畫無法投稿，並會前往 `security.failure_url`（ShiPainterNEO 1.0.0α20 以後）。如果已儲存草稿，可以在同一瀏覽器中重新開啟同一繪圖頁面來還原。ShiPainterNEO β2 的 `send_header_count` 和 `send_header_timer` 是將操作次數和時間加入投稿資料的獨立設定，noReita 不會設定這兩項。

開始營運後，也請查看[備份步驟](backup.md)。
