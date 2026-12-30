# 更新步驟 / update

[日本語](../update.md) · [English](../en/update.md) · [简体中文](../zh-Hans/update.md) · 繁體中文 · [한국어](../ko/update.md) · [Español](../es/update.md) · [Português](../pt/update.md)

安全更新至新版本的方法

## 更新前應備份的項目與不可覆寫的項目

- `config.local.php`
- SQLite 資料庫（*.db 檔案）
- 文章圖片
- 縮圖
- 工作階段等

`config.php` 自 v4 起成為發行預設值，更新時會被覆寫。安裝者專屬的設定請只寫在 `config.local.php`。新的預設項目會自動從更新後的 `config.php` 帶入，只有 local 中存在的項目會被覆寫。

更新程式本體時，也請上傳 `.htaccess`。若 FTP 軟體設定為不傳送隱藏檔案，請個別確認。

## 透過 SFTP、FTPS 更新至最新的 main

可以從自己的電腦將伺服器上的 noReita v4 更新至 GitHub `main` 分支的最新狀態。`main` 也包含尚未發行的變更。請務必先進行[備份](backup.md)。

在 Windows 上，只需安裝 [Git for Windows](https://gitforwindows.org/)。在 macOS 與 Linux 上，需要 `git` 以及支援所用方式（SFTP 或 FTPS）的 `curl`。不需要 GitHub CLI、PHP 與 Composer。

1. 將 `scripts/.env.example` 複製為 `scripts/.env`，填寫連線方式、主機名稱、使用者名稱、密碼，以及伺服器上 `index.php` 所在的目錄。
2. 在 Windows 上，按兩下 `scripts/update-remote.bat`。在 macOS 與 Linux 上，執行以下命令。

```bash
bash scripts/update-remote.sh --dry-run  # 僅確認連線與要傳送的檔案
bash scripts/update-remote.sh            # 對確認提問回答 y 後更新
```

首次透過 SFTP 連線時，會顯示伺服器的指紋。僅在與主機服務商公布的值一致時才回答 `y`。

不會變更 `config.local.php`、資料庫與投稿圖片等。會覆寫 `config.php`、`.htaccess` 與內附主題。不會刪除伺服器上多出的檔案。如果中途停止，請再次執行。PHP 函式庫（`vendor/`）取自最新發行版。當 `main` 的 `composer.lock` 與最新發行版不同時，不會傳送任何內容並中止。無法用於從 v3 更新。

`.env` 中包含密碼。請勿公開或上傳至伺服器。要更新多個留言板時，請分別準備設定檔，並像 `bash scripts/update-remote.sh 設定檔` 這樣指定。

## 透過 SSH 上傳到多個安裝位置

省略引數時，會使用儲存庫內的 `noreita/` 作為傳送來源。請事先以 `composer install --working-dir=noreita --no-dev --prefer-dist` 準備好 `vendor/`。
若要從發行壓縮檔傳送，可用引數指定解壓縮後的 `noReita/noreita/`。
本機與傳送目的地都需要 `rsync`。請預先建立傳送目的地的目錄，並在確認 SSH 主機金鑰後將其登錄到 `known_hosts`。

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

金鑰使用 `~/.ssh/deploy_key`。`board2` 也可以指定 `~/.ssh/config` 的 `Host` 名稱。
一開始只會顯示變更內容。確認後若要實際傳送，請在 `upload-ssh.sh` 之後緊接著加上 `--apply`。不會刪除傳送目的地多出的檔案，也不會傳送本機設定、資料庫與預設的營運資料目錄。會傳送發行用的 `.htaccess` 與 `config.php`。
由於會比較檔案內容，即使大小與更新日期時間相同，只要內容不同就會更新。

若要省略引數，請在 `~/.ssh/noreita-upload.txt` 中儲存金鑰檔名與傳送目的地。
第一個有效行是金鑰檔名，之後每行一個傳送目的地。
空行與以 `#` 開頭的行會被忽略。
請勿寫入私密金鑰的內容。

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

連接埠請針對每個傳送目的地，以 1～65535 的數字指定。也可以使用省略連接埠的 `HOST:/絕對路徑/`。此時會使用 `~/.ssh/config` 的連接埠設定（若無則為 22）。

```bash
bash scripts/upload-ssh.sh          # 預覽
bash scripts/upload-ssh.sh --apply  # 實際傳送
```

若要使用其他設定檔與傳送來源，請指定 `--config FILE SOURCE_DIR`。

## 更新至 v4.14.2

此版本修正了第三者可以編輯或刪除未設定密碼之文章的問題。
既有網站也請更新程式本體。不需要變更設定或手動遷移資料庫。

更新後，未設定密碼的文章將無法再以投稿者身分編輯或刪除。
必要的操作請在管理員登入後，從管理畫面進行。
已設定密碼之文章的擁有者驗證與管理員的操作，仍可照常使用。

這次 3 項修正的內容請參閱[更新紀錄（日文）](../../changelog.md)。

## 從 v3 的 `config.php` 移轉至 v4

更新前，請將目前的 v3 `config.php` 備份到留言板目錄之外，並在本機或可使用 CLI 的伺服器上執行 v4 的轉換工具。

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

若要先只確認結果，請使用 `--dry-run`。轉換來源會被當作受信任的 PHP 執行。
請檢查產生的 `config.local.php`，並與 v4 的 `config.php`、`bootstrap.php`、`config_loader.inc.php` 一起部署。沒有 `--force` 時，不會覆寫既有檔案。

使用 Git 更新時，若舊版中未追蹤的 `noreita/config.php` 仍然存在，會與 v4 的追蹤檔案衝突。請在轉換與備份之後，先將舊檔案移出安裝位置，再進行更新。

## 需要資料庫移轉指令稿的版本

從 v2 更新至 v3 系列時，請先執行 `plugins/noreita_db2_to_3.php`。

v3 以後的資料庫會記錄結構描述版本，noReita 啟動時會依序套用必要的更新。若需要更新，會在處理前自動於 `backup/` 目錄建立 SQLite 資料庫的備份。例如，新增用來儲存圖片說明的 `image_alt` 欄位，也會在啟動時自動套用，因此留言板管理員不需要執行 SQL。

- 移轉期間發生錯誤的處理會被回復
- 結構描述比目前的 noReita 更新的資料庫不會被變更
- 即使有自動備份，更新前仍請手動備份整個網站

## 更新後的語法檢查與冒煙測試

下列測試用指令稿包含在原始碼儲存庫中。若只使用發行壓縮檔更新，請在更新後確認留言板的顯示、發文、編輯、刪除，以及使用中的繪圖功能。

請執行 `scripts/lint-php.sh`、`scripts/smoke-test.sh`

請先依照 `composer.lock` 安裝 Composer 相依函式庫。

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

在已部署相依函式庫的環境中，也請執行發文、搜尋、刪除的 HTTP 整合測試。

```bash
scripts/integration-test.sh
```

此測試使用暫存目錄與暫存 SQLite 資料庫，不會變更已安裝留言板的 `config.local.php` 與資料庫。

更新後，也請以瀏覽器存取 `noreita/errorlog/`、`noreita/auditlog/`、`noreita/tmp/`，確認結果為 403。
PHP 錯誤的調查方法請參閱[錯誤調查步驟](errors.md)。

在 GitHub Actions 中，PHP 8.2、8.3、8.4、8.5 的各個工作只會部署一次相依函式庫，並執行 PHP 語法檢查、冒煙測試與 HTTP 整合測試。翻譯與佈景主題的診斷，以及 Composer 相依套件的稽核，會在 PHP 8.5 的工作中執行。

## 發生問題時還原至原版本的方法

請從 GitHub 的發行頁面下載舊版本
不可覆寫的項目與上述相同
