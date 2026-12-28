# 공개 JSON API(api.php)

[日本語](../api.md) · [English](../en/api.md) · [简体中文](../zh-Hans/api.md) · [繁體中文](../zh-Hant/api.md) · 한국어 · [Español](../es/api.md) · [Português](../pt/api.md)

`noreita/api.php`는 React 등의 클라이언트에서 공개된 글을 가져오기 위한 API입니다.
글을 올리거나 수정·삭제할 수는 없습니다. API 버전은 성공 응답의 `api_version: "v1"`로 확인할 수 있습니다.

## 접속 방법

게시판을 `https://bbs.example.com/noreita/`에 설치한 경우 API의 URL은 다음과 같습니다.

```text
https://bbs.example.com/noreita/api.php
```

- HTTP 메서드는 `GET`만 지원합니다. 매개변수는 쿼리 문자열로 지정합니다.
- 일반적인 응답은 `application/json; charset=UTF-8`입니다.
- 인증·API 키가 필요 없으며, 사용자 세션도 시작하지 않습니다.
- 애플리케이션 쪽에서는 CORS 허용 헤더를 보내지 않습니다. 브라우저에서 이용할 때는 동일 출처를 전제로 합니다.

```bash
curl 'https://bbs.example.com/noreita/api.php?mode=threads&per_page=10'
```

## 모드

| `mode` | 내용 | 고유한 필수 매개변수 |
| --- | --- | --- |
| `threads`(생략 시) | 공개 스레드의 원글 목록. 답글은 포함하지 않음 | 없음 |
| `thread` | 공개 스레드의 원글과 공개 답글 목록 | `id`: 원글의 번호 |
| `catalog` | 공개 이미지 글 목록. 이미지가 있는 답글도 포함 | 없음 |
| `search` | 공개된 글을 검색 | 없음 |

`threads`는 `tree`의 내림차순, `catalog`는 `age`·`tree`의 내림차순입니다.
`thread`의 답글은 `comid`의 오름차순입니다. 작성 일시만으로 정렬하는 것은 아닙니다.

```text
api.php?mode=threads&page=1&per_page=10
api.php?mode=thread&id=123
api.php?mode=catalog&page=2&per_page=20
api.php?mode=search&q=風景&target=comment&image=with
```

`thread`에 답글의 번호를 전달해도 부모 스레드로 변환되지 않으며, 404가 됩니다.
이 API에서 글을 가져올 때 쓰는 매개변수는 `id`입니다. 화면 공유용인 `?resno=123`과는 다릅니다.

## 페이지 나누기

`threads`·`catalog`·`search`에서 사용할 수 있습니다. `thread`는 답글을 한꺼번에 반환하며 페이지를 나누지 않습니다.

| 매개변수 | 내용 | 기본값 |
| --- | --- | --- |
| `page` | 1부터 시작하는 페이지 번호 | `1` |
| `per_page` | 한 페이지의 건수. 100을 초과하여 지정하면 100으로 보정 | `threads`는 `board.page_size`, 그 외는 `board.catalog_size`(상한 100) |

정수를 지정하는 곳에 `0`·음수·소수·앞에 0이 붙은 문자열은 사용할 수 없습니다.
마지막 페이지보다 큰 `page`는 마지막 페이지로 보정됩니다.
0건인 경우에도 `page`와 `total_pages`는 `1`이며, `items`는 빈 배열입니다.

## 검색 매개변수

`mode=search`에서는 페이지 나누기와 더불어 다음 조건을 지정할 수 있습니다.

| 매개변수 | 선택지·내용 | 기본값 |
| --- | --- | --- |
| `q` | 검색어. 앞뒤 공백을 제외하고 최대 100자 | 빈 문자열 |
| `search` | `q`를 생략한 경우의 대체 매개변수 | 빈 문자열 |
| `target` | `author`(작성자), `subject`(제목), `comment`(내용), `all` | `author` |
| `match` | `exact`(완전 일치), `partial`(부분 일치) | `partial` |
| `post_type` | `all`, `thread`, `reply` | `all` |
| `image` | `any`, `with`(이미지 있음), `without`(이미지 없음) | `any` |
| `nsfw` | `any`, `safe`, `nsfw` | `any` |
| `sort` | `newest`(`age`·`tree` 내림차순), `oldest`(같은 항목의 오름차순) | `newest` |

선택지에 없는 값은 해당 항목의 기본값으로 바뀝니다.
검색어는 UTF-8 문자 수로 판정하며, 앞뒤 공백을 제외하고 100자를 초과하면 400의 `invalid_request`를 반환합니다. `search`에도 같은 제한을 적용합니다.
응답의 `criteria`에는 실제로 사용한 조건이 들어갑니다. 검색어의 키는 `q`가 아니라 `query`입니다.

## 응답

목록 계열(`threads`·`catalog`·`search`)의 예입니다. URL과 글 내용은 설명용 가상 데이터입니다.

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

`mode=thread`에서는 `items`·`pagination` 대신 `thread`(원글 객체)와
`replies`(답글 배열)를 반환합니다. 각 글의 구조는 목록 계열과 같습니다.

### 글 데이터의 주의점

- `id`는 글 번호, `thread_id`는 소속된 원글의 번호입니다. 답글의 `url`도 부모 스레드의 URL입니다.
- `author`·`subject`·`comment`는 문자열입니다. 본문의 링크 변환이나 HTML 생성은 하지 않습니다.
  표시할 때는 React의 일반적인 문자열 렌더링이나 `textContent`를 사용하고, HTML로 직접 삽입하지 마세요.
- `created_at`·`modified_at`은 DB의 일시 문자열입니다. 시간대 오프셋이 붙은 ISO 8601 형식이 아닙니다.
- `image`는 이미지가 없는 경우 `null`입니다. `width`·`height`는 원본 이미지의 픽셀 크기입니다.
- `thumbnail_url`은 섬네일이 등록되지 않은 경우 원본 이미지 URL로 대체됩니다.
- `alt`는 작성자가 지정한 이미지 설명입니다. 설명이 비어 있는 경우에도 작성자 이름과 제목으로 만든 대체 텍스트가 문자열로 들어갑니다. 이미지를 표시하는 클라이언트는 이 값을 `img` 요소의 `alt` 속성에 전달해 주세요.
- NSFW 이미지라도 `image.url`에 원본 이미지 URL이 포함됩니다. OGP와 달리 API 자체는 원본 크기의 URL을 숨기지 않습니다.
  클라이언트는 `image.nsfw`를 확인하여 표시를 제어해 주세요.
- 비밀번호 해시, 접속 호스트, 이메일 주소 등의 내부 필드는 반환하지 않습니다.
- 답글은 답글 자체와 부모 스레드가 모두 공개된 경우에만 반환합니다. 원글이 존재하지 않는 답글도 제외합니다.

## 오류

| HTTP 상태 | `error.code` | 주요 원인 |
| --- | --- | --- |
| 400 | `invalid_request` | `id`·`page`·`per_page`가 잘못됨, 검색어가 100자를 초과함 |
| 404 | `invalid_request` | 지원하지 않는 `mode`, 존재하지 않거나 숨겨진 스레드, 답글 번호 지정 |
| 405 | `method_not_allowed` | GET 이외의 메서드. `Allow: GET` 헤더도 반환 |
| 500 | `server_error` | 초기화나 DB 처리 등의 예외 |

```json
{
  "error": {
    "code": "invalid_request",
    "message": "Thread not found."
  }
}
```

500에서는 자세한 예외 메시지 대신 `error.id`를 반환합니다.
설정 불러오기 등 API의 예외 처리보다 앞에서 실패한 경우에는 이 JSON 형식이 아닐 수 있습니다.

## JavaScript에서 가져오는 예

게시판과 같은 디렉터리에 있는 페이지에서 스레드를 가져오는 예입니다.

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

## 구현 참조 위치

- [api.php](../../noreita/api.php): HTTP 메서드 판정, 초기화, JSON 응답, 예외 처리
- [api.inc.php](../../noreita/api.inc.php): 모드 분기, 매개변수, 공개 필드 정리
- [database.inc.php](../../noreita/database.inc.php): `BoardRepository`와 `PublicPostSearch`

글을 변경하는 API는 아니지만, GET 요청 시에도 저장 디렉터리 준비, DB 마이그레이션,
DB 파일의 권한 설정을 실행합니다. 설치·업데이트 시의 초기화가 포함된다는 점에 유의해 주세요.
