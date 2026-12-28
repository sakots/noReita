# noReita

[日本語](../../README.md) · [English](../en/README.md) · [简体中文](../zh-Hans/README.md) · 繁體中文 · [한국어](../ko/README.md) · [Español](../es/README.md) · [Português](../pt/README.md)

![php](https://img.shields.io/badge/php-%3E%3D8.2-green.svg)

![Last commit](https://img.shields.io/github/last-commit/sakots/noReita)
![version](https://img.shields.io/github/v/release/sakots/noReita)
![Downloads](https://img.shields.io/github/downloads/sakots/noReita/total)
![License](https://img.shields.io/github/license/sakots/noReita)

## 概要

noReita 是一套繪圖留言板，可以發布在瀏覽器中繪製的圖畫或圖片，並以討論串的形式回覆。
支援 [PaintBBS NEO](https://github.com/funige/neo/)、[LitaChix](https://github.com/satopian/ChickenPaint_Be)、Tegaki.js 與 AxnosPaint。

[示範與支援（SABRINA NO REITA）](https://oekakibbs.moe) · [最新版本](https://github.com/sakots/noReita/releases/latest)

## 必要條件

安裝需要 PHP 8.2 以上、SQLite 3.25.0 以上，以及 `curl`、`gd`、`mbstring`、`pdo_sqlite`。網頁伺服器的設定請參閱[系統需求](requirements.md)。

## 文件

| 對象 | 文件 | 內容 |
| --- | --- | --- |
| 留言板使用者 | [使用方式](usage.md) | 瀏覽、搜尋、繪圖、發文、回覆、編輯 |
| 要安裝留言板的人 | [準備與安裝](setup.md) | 安裝步驟、公開前的確認事項、營運設定 |
| 留言板管理員 | [更新](update.md)、[備份](backup.md) | 保留既有資料的更新與移轉、備份與復原 |
| 操作或安裝時遇到困難的人 | [疑難排解](troubleshooting.md) | 發文或安裝時發生的問題、應查看的日誌 |
| 佈景主題製作者 | [佈景主題開發](themes.md) | 簡易佈景主題、繼承、自我診斷 |
| 開發者 | [運作原理（日文）](../architecture.md)、[開發（日文）](../development.md)、[公開 JSON API](api.md) | 內部架構、本機開發與測試、API 規格 |

## 關於內附的調色盤

`p_PCCS.txt`（PCCS：日本色研配色體系調色盤）參考[色彩とイメージの情報サイト IROUE](https://tee-room.info/color/database.html)（色彩與意象資訊網站，日文）製作，
`p_munsellHVC.txt`（曼塞爾 HV/C 調色盤）則參照[マンセル表色系とRGB値](http://k-ichikawa.blog.enjoy.jp/etc/HP/js/Munsell/MSL2RGB0.html)（曼塞爾表色系與 RGB 值，日文）製作。

您可以自由地再散布這些檔案。它們只是單純的字串，因此我不主張著作權；不過撰寫時確實花了不少工夫，再散布時若能在某處寫上我的名字，我會很感謝。

## 更新紀錄

完整的更新紀錄請參閱 [changelog.md（日文）](../../changelog.md)。
