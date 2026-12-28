# Public JSON API (api.php)

[日本語](../api.md) · English · [简体中文](../zh-Hans/api.md) · [繁體中文](../zh-Hant/api.md) · [한국어](../ko/api.md) · [Español](../es/api.md) · [Português](../pt/api.md)

`noreita/api.php` is an API for retrieving public posts from clients such as React.
It cannot create, edit, or delete posts. You can check the API version from `api_version: "v1"` in successful responses.

## How to connect

If the board is installed at `https://bbs.example.com/noreita/`, the API URL is as follows.

```text
https://bbs.example.com/noreita/api.php
```

- The only HTTP method is `GET`. Specify parameters in the query string.
- Normal responses are `application/json; charset=UTF-8`.
- No authentication or API key is needed, and no user session is started.
- The application does not send CORS permission headers. Use from a browser is assumed to be same-origin.

```bash
curl 'https://bbs.example.com/noreita/api.php?mode=threads&per_page=10'
```

## Modes

| `mode` | Contents | Mode-specific required parameters |
| --- | --- | --- |
| `threads` (when omitted) | List of the parent posts of public threads. Does not include replies | None |
| `thread` | The parent post of a public thread and a list of its public replies | `id`: number of the parent post |
| `catalog` | List of public posts with images. Includes replies with images | None |
| `search` | Searches public posts | None |

`threads` is in descending order of `tree`, and `catalog` is in descending order of `age` and `tree`.
Replies in `thread` are in ascending order of `comid`. They are not sorted simply by posting time.

```text
api.php?mode=threads&page=1&per_page=10
api.php?mode=thread&id=123
api.php?mode=catalog&page=2&per_page=20
api.php?mode=search&q=風景&target=comment&image=with
```

If you pass a reply's number to `thread`, it is not converted to the parent thread; the result is 404.
The parameter for retrieval in this API is `id`. It differs from `?resno=123`, which is used for sharing pages.

## Pagination

Available for `threads`, `catalog`, and `search`. `thread` returns all replies together and has no pagination.

| Parameter | Contents | Default |
| --- | --- | --- |
| `page` | Page number, starting from 1 | `1` |
| `per_page` | Number of items per page. Values over 100 are corrected to 100 | `board.page_size` for `threads`, `board.catalog_size` for the others (maximum 100) |

For integer values, `0`, negative numbers, decimals, and strings with leading zeros cannot be used.
A `page` greater than the last page is corrected to the last page.
Even when there are no results, `page` and `total_pages` are `1`, and `items` is an empty array.

## Search parameters

With `mode=search`, you can specify the following conditions in addition to pagination.

| Parameter | Options and contents | Default |
| --- | --- | --- |
| `q` | Search term. Up to 100 characters, excluding leading and trailing whitespace | Empty string |
| `search` | Alternative parameter used when `q` is omitted | Empty string |
| `target` | `author` (author name), `subject` (subject), `comment` (comment), `all` | `author` |
| `match` | `exact` (exact match), `partial` (partial match) | `partial` |
| `post_type` | `all`, `thread`, `reply` | `all` |
| `image` | `any`, `with` (with image), `without` (without image) | `any` |
| `nsfw` | `any`, `safe`, `nsfw` | `any` |
| `sort` | `newest` (descending `age` and `tree`), `oldest` (ascending order of the same) | `newest` |

Values not among the options are replaced with the default for that item.
The length of the search term is measured in UTF-8 characters, and if it exceeds 100 characters excluding leading and trailing whitespace, a 400 `invalid_request` is returned. The same limit applies to `search`.
The conditions actually used are in `criteria` in the response. The key for the search term is `query`, not `q`.

## Responses

This is an example for the list modes (`threads`, `catalog`, and `search`). The URLs and post contents are fictional data for illustration.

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

With `mode=thread`, `thread` (the parent post object) and
`replies` (an array of replies) are returned instead of `items` and `pagination`. The structure of each post is the same as in the list modes.

### Notes on post data

- `id` is the post number, and `thread_id` is the number of the parent post it belongs to. The `url` of a reply is also the URL of the parent thread.
- `author`, `subject`, and `comment` are strings. Links in comments are not converted, and no HTML is generated.
  When displaying them, use React's normal string rendering or `textContent`; do not insert them directly as HTML.
- `created_at` and `modified_at` are date-time strings from the DB. They are not in ISO 8601 format with a time zone offset.
- `image` is `null` when there is no image. `width` and `height` are the pixel dimensions of the original image.
- `thumbnail_url` falls back to the original image URL when no thumbnail is registered.
- `alt` is the image description given by the author. If the description is empty, it still contains a string: alternative text made from the author name and subject. Clients that display the image should pass this value to the `alt` attribute of the `img` element.
- Even for NSFW images, `image.url` contains the URL of the original image. Unlike OGP, the API itself does not hide the full-size URL.
  Clients should check `image.nsfw` and control the display.
- Internal fields such as password hashes, client hosts, and email addresses are not returned.
- A reply is returned only if both the reply itself and its parent thread are public. Replies whose parent does not exist are also excluded.

## Errors

| HTTP status | `error.code` | Main causes |
| --- | --- | --- |
| 400 | `invalid_request` | Invalid `id`, `page`, or `per_page`; search term longer than 100 characters |
| 404 | `invalid_request` | Unsupported `mode`; nonexistent or hidden thread; a reply number was specified |
| 405 | `method_not_allowed` | A method other than GET. An `Allow: GET` header is also returned |
| 500 | `server_error` | Exceptions in initialization, DB processing, and so on |

```json
{
  "error": {
    "code": "invalid_request",
    "message": "Thread not found."
  }
}
```

For 500, `error.id` is returned instead of a detailed exception message.
If the failure occurs before the API's exception handling, such as while loading the configuration, the response is not necessarily in this JSON format.

## Example of retrieval from JavaScript

This example retrieves a thread from a page in the same directory as the board.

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

## Where to find the implementation

- [api.php](../../noreita/api.php): HTTP method check, initialization, JSON responses, and exception handling
- [api.inc.php](../../noreita/api.inc.php): mode dispatch, parameters, and formatting of public fields
- [database.inc.php](../../noreita/database.inc.php): `BoardRepository` and `PublicPostSearch`

This API does not change posts, but even on GET it prepares the storage directories, runs DB migrations,
and sets the permissions of the DB file. Keep in mind that it includes the initialization performed at installation and update time.
