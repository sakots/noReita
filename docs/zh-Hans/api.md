# 公开 JSON API（api.php）

[日本語](../api.md) · [English](../en/api.md) · 简体中文 · [繁體中文](../zh-Hant/api.md) · [한국어](../ko/api.md) · [Español](../es/api.md) · [Português](../pt/api.md)

`noreita/api.php` 是供 React 等客户端获取公开帖子的 API。
不能发帖、编辑或删除。API 的版本可以通过成功响应中的 `api_version: "v1"` 确认。

## 连接方法

如果留言板安装在 `https://bbs.example.com/noreita/`，则 API 的 URL 如下。

```text
https://bbs.example.com/noreita/api.php
```

- HTTP 方法仅限 `GET`。参数通过查询字符串指定。
- 通常的响应为 `application/json; charset=UTF-8`。
- 不需要认证或 API 密钥，也不会启动用户会话。
- 应用一侧不输出 CORS 许可标头。从浏览器使用时，以同源为前提。

```bash
curl 'https://bbs.example.com/noreita/api.php?mode=threads&per_page=10'
```

## 模式

| `mode` | 内容 | 特有的必需参数 |
| --- | --- | --- |
| `threads`（省略时） | 公开主题的主题帖列表。不包含回复 | 无 |
| `thread` | 公开主题的主题帖和公开回复列表 | `id`：主题帖的编号 |
| `catalog` | 公开的图片帖子列表。也包含带图片的回复 | 无 |
| `search` | 搜索公开帖子 | 无 |

`threads` 按 `tree` 降序排列，`catalog` 按 `age`、`tree` 降序排列。
`thread` 的回复按 `comid` 升序排列。并非仅按发帖时间排序。

```text
api.php?mode=threads&page=1&per_page=10
api.php?mode=thread&id=123
api.php?mode=catalog&page=2&per_page=20
api.php?mode=search&q=風景&target=comment&image=with
```

即使向 `thread` 传入回复的编号，也不会转换为所属的主题，而是返回 404。
此 API 的获取参数是 `id`。它与用于分享页面的 `?resno=123` 不同。

## 分页

可用于 `threads`、`catalog`、`search`。`thread` 会一并返回所有回复，没有分页。

| 参数 | 内容 | 默认值 |
| --- | --- | --- |
| `page` | 从 1 开始的页码 | `1` |
| `per_page` | 每页的件数。指定超过 100 时会修正为 100 | `threads` 为 `board.page_size`，其他为 `board.catalog_size`（上限 100） |

指定整数时，不能使用 `0`、负数、小数和带前导零的字符串。
大于最后一页的 `page` 会修正为最后一页。
即使为 0 件，`page` 和 `total_pages` 也为 `1`，`items` 为空数组。

## 搜索参数

在 `mode=search` 中，除分页外还可以指定以下条件。

| 参数 | 选项与内容 | 默认值 |
| --- | --- | --- |
| `q` | 搜索词。除去前后空白后最多 100 个字符 | 空字符串 |
| `search` | 省略 `q` 时的替代参数 | 空字符串 |
| `target` | `author`（作者名）、`subject`（标题）、`comment`（正文）、`all` | `author` |
| `match` | `exact`（完全匹配）、`partial`（部分匹配） | `partial` |
| `post_type` | `all`、`thread`、`reply` | `all` |
| `image` | `any`、`with`（有图片）、`without`（无图片） | `any` |
| `nsfw` | `any`、`safe`、`nsfw` | `any` |
| `sort` | `newest`（`age`、`tree` 降序）、`oldest`（同样的键按升序） | `newest` |

选项中不存在的值会替换为该项目的默认值。
搜索词按 UTF-8 的字符数判断，除去前后空白后超过 100 个字符时，返回 400 的 `invalid_request`。对 `search` 也适用相同的限制。
响应的 `criteria` 中包含实际使用的条件。搜索词的键不是 `q`，而是 `query`。

## 响应

以下是列表类（`threads`、`catalog`、`search`）的示例。URL 和帖子内容是用于说明的虚构数据。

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

在 `mode=thread` 中，返回 `thread`（主题帖对象）和 `replies`（回复数组），而不是 `items` 和 `pagination`。各帖子的结构与列表类相同。

### 帖子数据的注意事项

- `id` 是帖子编号，`thread_id` 是所属主题帖的编号。回复的 `url` 也是所属主题的 URL。
- `author`、`subject`、`comment` 是字符串。不会将正文转换为链接或生成 HTML。
  显示时请使用 React 通常的字符串渲染或 `textContent`，不要作为 HTML 直接插入。
- `created_at`、`modified_at` 是数据库中的日期时间字符串。不是带有时区偏移的 ISO 8601 格式。
- 没有图片时，`image` 为 `null`。`width`、`height` 是原图的像素尺寸。
- 未登记缩略图时，`thumbnail_url` 会回退为原图的 URL。
- `alt` 是发帖者指定的图片说明。即使说明为空，也会以字符串形式包含由发帖者名称和标题生成的替代文本。显示图片的客户端请将此值传给 `img` 元素的 `alt` 属性。
- 即使是 NSFW 图片，`image.url` 中也包含原图的 URL。与 OGP 不同，API 本身不会隐藏原尺寸图片的 URL。
  客户端请检查 `image.nsfw` 并控制显示。
- 不会返回密码哈希、来源主机、邮箱地址等内部字段。
- 只有当回复自身和所属主题都处于公开状态时，才会返回该回复。所属主题帖不存在的回复也会被排除。

## 错误

| HTTP 状态 | `error.code` | 主要原因 |
| --- | --- | --- |
| 400 | `invalid_request` | `id`、`page`、`per_page` 无效，搜索词超过 100 个字符 |
| 404 | `invalid_request` | 不支持的 `mode`、主题不存在或已隐藏、指定了回复的编号 |
| 405 | `method_not_allowed` | GET 以外的方法。同时返回 `Allow: GET` 标头 |
| 500 | `server_error` | 初始化或数据库处理等的异常 |

```json
{
  "error": {
    "code": "invalid_request",
    "message": "Thread not found."
  }
}
```

500 时返回 `error.id`，而不是详细的异常消息。
如果在加载设置等早于 API 异常处理的阶段失败，则不一定是此 JSON 格式。

## 从 JavaScript 获取的示例

以下是从与留言板位于同一目录的页面获取主题的示例。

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

## 实现的参考位置

- [api.php](../../noreita/api.php)：HTTP 方法判断、初始化、JSON 响应、异常处理
- [api.inc.php](../../noreita/api.inc.php)：模式分派、参数、公开字段的整理
- [database.inc.php](../../noreita/database.inc.php)：`BoardRepository` 和 `PublicPostSearch`

虽然这不是更改帖子的 API，但在 GET 时也会执行保存目录的准备、数据库迁移和数据库文件的权限设置。请注意，其中包含安装和更新时的初始化处理。
