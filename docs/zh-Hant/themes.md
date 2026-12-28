# 製作 noReita 的佈景主題

[日本語](../themes.md) · [English](../en/themes.md) · [简体中文](../zh-Hans/themes.md) · 繁體中文 · [한국어](../ko/themes.md) · [Español](../es/themes.md) · [Português](../pt/themes.md)

noReita v4.2 以後，建議使用將既有佈景主題指定為父主題的簡易佈景主題。
簡易佈景主題唯一必要的檔案是 `theme.php`。若也要變更配色，請加入選用的 `theme.css`。

## 最小佈景主題

例如，要以最小結構製作 `mytheme` 時，只需如下放置 `theme.php`。
若從複製 `noreita/theme/starter/` 開始，且不變更配色，可以刪除內附的 `theme.css`。

```text
noreita/theme/mytheme/
└── theme.php
```

`theme.php` 只要指定父主題即可運作。`name` 與 `version` 可以省略，省略時分別使用目錄名稱與 `1.0.0`。

```php
<?php
return [
  'extends' => 'eda',
];
```

若要明確指定，請如下撰寫。`extends` 請指定要繼承的佈景主題目錄名稱，例如 `eda` 或 `monoreita`。

```php
<?php
return [
  'name' => 'My Theme',
  'version' => '1.0.0',
  'extends' => 'eda',
];
```

將 `config.local.php` 的 `paths.theme` 改為所建立的目錄名稱後即可生效。

```php
'paths' => [
  'theme' => 'mytheme',
],
```

## 安全注意事項

`theme.php` 不是設定資料，而是以與 noReita 本體相同的權限執行的 PHP 程式碼。
請只安裝發布來源與內容都可信任的佈景主題。佈景主題可以存取設定、資料庫、檔案等，也可以變更 HTTP 標頭與 Cookie。

`theme.php` 請只撰寫傳回陣列的處理，不要包含 `echo`、HTML、BOM、PHP 標籤外的空白、`header()`、`setcookie()`、工作階段操作等副作用。若在載入時產生輸出，noReita 之後傳送的安全性標頭、Cookie 與重新導向，可能會因 `headers already sent` 而失效。

## 同時變更 CSS

在佈景主題的目錄中加入選用的 `theme.css` 後，會在父主題、管理畫面、繪圖應用程式等的頁面專屬 CSS 之後自動載入。
請只撰寫要變更的規則。
快取用的識別碼會根據內容自動產生，因此不需要在每次編輯 CSS 時變更版本。

```css
body {
  background: #f5f5f5;
}

a {
  color: #004488;
}
```

簡易佈景主題之間也可以互相繼承。若繼承形成循環、父主題不存在，或達到 9 層以上，為了安全起見將不會啟動。

## 只變更部分範本

以與父主題相同的相對路徑與檔名放置範本時，只有該檔案會優先採用。
其他範本與元件則從父主題載入。

例如，若只要變更 eda 的討論串元件，請將父主題的 `components/eda_thread.twig` 複製到下列位置再編輯。

```text
noreita/theme/mytheme/components/eda_thread.twig
```

以 eda 為父主題的佈景主題會自動使用 Twig，以 monoreita 為父主題的則會自動使用 BladeOne。
不需要在子主題中重複指定範本引擎或完整的範本清單。

若要從範本參照子主題內的自訂圖片等，可使用 `theme_active_dir`。
用來參照父主題標準資源的既有 `theme_dir`，是父主題的目錄名稱。

```twig
<img src="theme/{{ theme_active_dir }}/images/logo.png" alt="">
```

## 自我診斷

佈景主題的檢查為唯讀。請在本機環境執行。

```sh
php plugins/check-theme.php --root=noreita --theme=mytheme
php plugins/check-theme.php --root=noreita --theme=mytheme --json
```

會檢查父主題的資訊清單、必要的範本與資源、子主題的 Twig／BladeOne 語法、元件參照，以及已放置的 `theme.css`。對於 BladeOne，也會解析編譯後 PHP 的語法。若有錯誤，結束代碼為 1；若診斷本身失敗，結束代碼為 2。

## 與舊格式的相容性

eda 與 monoreita 是具有 `theme_conf.php` 與 `theme_manifest.php` 的完整佈景主題。
若要新開發完整佈景主題，可在這些檔案中記載範本引擎、所有畫面的範本名稱、必要資源與支援的版本。

既有的完整佈景主題在 v4.2 中仍可直接運作。若只是一般的配色變更或局部的版面變更，請使用簡易佈景主題，不要複製完整佈景主題。

根目錄的 `.htaccess` 會拒絕透過 HTTP 直接存取 `theme.php`、`theme_conf.php`、`theme_manifest.php`，以及 Twig 與 BladeOne 範本。不需要為每個簡易佈景主題建立 `.htaccess`。
在 nginx 上 `.htaccess` 不會運作，因此請依照 `docs/zh-Hant/requirements.md`，將相同的拒絕規則加入伺服器設定。
