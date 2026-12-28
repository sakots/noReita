# 公開 JSON API（api.php）

[日本語](../api.md) · [English](../en/api.md) · [简体中文](../zh-Hans/api.md) · 繁體中文 · [한국어](../ko/api.md) · [Español](../es/api.md) · [Português](../pt/api.md)

`noreita/api.php` 是供 React 等用戶端取得公開文章的 API。
無法發文、編輯或刪除。API 的版本可由成功回應中的 `api_version: "v1"` 確認。

## 連線方式

若留言板安裝在 `https://bbs.example.com/noreita/`，API 的網址如下。

```text
https://bbs.example.com/noreita/api.php
```

- HTTP 方法僅支援 `GET`。參數以查詢字串指定。
- 一般回應為 `application/json; charset=UTF-8`。
- 不需要驗證或 API 金鑰，也不會啟動使用者工作階段。
- 應用程式端不會輸出 CORS 許可標頭。從瀏覽器使用時，以同源為前提。

```bash
curl 'https://bbs.example.com/noreita/api.php?mode=threads&per_page=10'
```

## 模式

| `mode` | 內容 | 專屬的必要參數 |
| --- | --- | --- |
| `threads`（省略時） | 公開討論串的主文列表，不含回覆 | 無 |
| `thread` | 公開討論串的主文與公開回覆列表 | `id`：主文的編號 |
| `catalog` | 公開圖片文章的列表，也包含附有圖片的回覆 | 無 |
| `search` | 搜尋公開文章 | 無 |

`threads` 依 `tree` 遞減排序，`catalog` 依 `age`、`tree` 遞減排序。
`thread` 的回覆依 `comid` 遞增排序，並非僅依發文日期時間排列。

```text
api.php?mode=threads&page=1&per_page=10
api.php?mode=thread&id=123
api.php?mode=catalog&page=2&per_page=20
api.php?mode=search&q=風景&target=comment&image=with
```

即使將回覆的編號傳給 `thread`，也不會轉換為所屬的討論串，而是傳回 404。
此 API 的取得參數為 `id`，與畫面分享用的 `?resno=123` 不同。

## 分頁

可用於 `threads`、`catalog`、`search`。`thread` 會一次傳回所有回覆，沒有分頁。

| 參數 | 內容 | 預設值 |
| --- | --- | --- |
| `page` | 從 1 開始的頁碼 | `1` |
| `per_page` | 每頁筆數。指定超過 100 時會修正為 100 | `threads` 為 `board.page_size`，其他為 `board.catalog_size`（上限 100） |

整數參數不可使用 `0`、負數、小數或帶有前導零的字串。
大於最後一頁的 `page` 會修正為最後一頁。
即使為 0 筆，`page` 與 `total_pages` 仍為 `1`，`items` 為空陣列。

## 搜尋參數

使用 `mode=search` 時，除了分頁之外，還可以指定下列條件。

| 參數 | 選項與內容 | 預設值 |
| --- | --- | --- |
| `q` | 搜尋詞。去除前後空白後最多 100 字 | 空字串 |
| `search` | 省略 `q` 時的替代參數 | 空字串 |
| `target` | `author`（作者暱稱）、`subject`（標題）、`comment`（內文）、`all` | `author` |
| `match` | `exact`（完全符合）、`partial`（部分符合） | `partial` |
| `post_type` | `all`、`thread`、`reply` | `all` |
| `image` | `any`、`with`（有圖片）、`without`（無圖片） | `any` |
| `nsfw` | `any`、`safe`、`nsfw` | `any` |
| `sort` | `newest`（依 `age`、`tree` 遞減）、`oldest`（同前，遞增） | `newest` |

不在選項中的值，會替換為該項目的預設值。
搜尋詞以 UTF-8 的字元數判定，去除前後空白後若超過 100 字，會傳回 400 的 `invalid_request`。`search` 也套用相同的限制。
回應的 `criteria` 包含實際使用的條件。搜尋詞的鍵不是 `q`，而是 `query`。

## 回應

以下是列表類（`threads`、`catalog`、`search`）的範例。網址與文章內容為說明用的虛構資料。

```json
{
  "api_version": "v1",
  "mode": "threads",
  "items": [
    {
      "id": 123,
      "thread_id": 123,
      "post_type": "thread",
      "author": "作者",
      "subject": "風景",
      "comment": "描いてみました。",
      "url": "https://bbs.example.com/noreita/index.php?resno=123",
      "created_at": "2026-09-06 12:00:00",
      "modified_at": "2026-09-06 12:00:00",
      "sodane": 0,
      "image": {
        "url": "https://bbs.example.com/noreita/img/example.png",
        "thumbnail_url": "https://bbs.example.com/noreita/img/example_thumb.webp",
        "alt": "夕暮れの海を描いたイラスト",
        "width": 640,
        "height": 480,
        "nsfw": false
      }
    }
  ],
  "pagination": {
    "page": 1,
    "per_page": 10,
    "total": 1,
    "total_pages": 1
  }
}
```

`mode=thread` 時，會以 `thread`（主文物件）與 `replies`（回覆陣列）取代 `items`、`pagination`。各篇文章的結構與列表類相同。

### 文章資料的注意事項

- `id` 是文章編號，`thread_id` 是所屬主文的編號。回覆的 `url` 也是所屬討論串的網址。
- `author`、`subject`、`comment` 為字串。不會將內文轉換為連結或產生 HTML。
  顯示時請使用 React 的一般字串繪製或 `textContent`，請勿直接作為 HTML 插入。
- `created_at`、`modified_at` 是資料庫的日期時間字串，不是附有時區偏移的 ISO 8601 格式。
- 沒有圖片時，`image` 為 `null`。`width`、`height` 是原圖的像素尺寸。
- 未登錄縮圖時，`thumbnail_url` 會改用原圖網址。
- `alt` 是投稿者指定的圖片說明。即使說明為空，也會以字串形式放入由投稿者名稱與標題組成的替代文字。顯示圖片的用戶端請將此值傳給 `img` 元素的 `alt` 屬性。
- 即使是 NSFW 圖片，`image.url` 仍包含原圖網址。與 OGP 不同，API 本身不會隱藏原尺寸網址。
  用戶端請檢查 `image.nsfw` 以控制顯示。
- 不會傳回密碼雜湊、來源主機、電子郵件地址等內部欄位。
- 只有在回覆本身與所屬討論串都公開時，才會傳回該回覆。主文不存在的回覆也會被排除。

## 錯誤

| HTTP 狀態 | `error.code` | 主要原因 |
| --- | --- | --- |
| 400 | `invalid_request` | `id`、`page`、`per_page` 無效，或搜尋詞超過 100 字 |
| 404 | `invalid_request` | 不支援的 `mode`、不存在或隱藏的討論串、指定了回覆編號 |
| 405 | `method_not_allowed` | GET 以外的方法。也會傳回 `Allow: GET` 標頭 |
| 500 | `server_error` | 初始化或資料庫處理等發生例外 |

```json
{
  "error": {
    "code": "invalid_request",
    "message": "Thread not found."
  }
}
```

發生 500 時，會傳回 `error.id`，而不是詳細的例外訊息。
若在載入設定等 API 例外處理之前的階段失敗，則未必是此 JSON 格式。

## 從 JavaScript 取得資料的範例

以下範例從與留言板位於相同目錄的頁面取得討論串。

```js
async function fetchThread(id) {
  const query = new URLSearchParams({ mode: 'thread', id: String(id) });
  const response = await fetch(`./api.php?${query}`);
  if (!response.ok) {
    throw new Error(`投稿の取得に失敗しました（HTTP ${response.status}）`);
  }
  return response.json();
}

const { thread, replies } = await fetchThread(123);
document.querySelector('#subject').textContent = thread.subject;
```

## 實作的參照位置

- [api.php](../../noreita/api.php)：HTTP 方法判定、初始化、JSON 回應、例外處理
- [api.inc.php](../../noreita/api.inc.php)：模式分派、參數、公開欄位的整理
- [database.inc.php](../../noreita/database.inc.php)：`BoardRepository` 與 `PublicPostSearch`

雖然這不是會變更文章的 API，但 GET 時也會執行儲存目錄的準備、資料庫遷移與資料庫檔案的權限設定。請留意其中包含安裝與更新時的初始化。
