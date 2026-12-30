# noReita 설치

[日本語](../setup.md) · [English](../en/setup.md) · [简体中文](../zh-Hans/setup.md) · [繁體中文](../zh-Hant/setup.md) · 한국어 · [Español](../es/setup.md) · [Português](../pt/setup.md)

게시판을 새로 설치하는 분을 위한 절차입니다. 기존 게시판에는 [업데이트 절차](update.md)를 사용해 주세요.

1. [필요 환경](requirements.md)에서 PHP 8.2 이상, 필요한 확장, SQLite 버전, 접근 거부 설정을 확인합니다.
2. [최신 릴리스](https://github.com/sakots/noReita/releases/latest)의 배포 파일을 압축 해제하고, 그 안의 `noreita/`를 서버에 업로드합니다. 숨김 파일인 `.htaccess`도 전송해 주세요. 배포 파일에는 PHP 의존 라이브러리가 포함되어 있습니다.
3. `noreita/config.local.example.php`를 `config.local.php`로 복사합니다. 배포 기본값인 `config.php`는 직접 변경하지 않습니다. 최소한 관리자 비밀번호와, 끝에 `/`를 붙인 공개 URL을 설정합니다.

```php
<?php
return [
  'admin' => ['password' => '추측하기 어려운 관리자 비밀번호'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. 게시판을 열어 테스트 글을 올릴 수 있는지, 관리 화면에 로그인할 수 있는지, [비공개 파일과 디렉터리를 HTTP로 가져올 수 없는지](requirements.md) 확인합니다.

## 운영 설정

- **그리기 앱:** 기본적으로 [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/)에 있는 앱을 불러옵니다. 설치 위치를 바꾸려면 `config.local.php`의 `paths`를 변경합니다.
- **이미지·그리기 동영상 업로드:** 활성화 여부는 `features.image_upload`로, WebP 변환은 `features.upload_webp`로 설정합니다. 일반 이미지의 상한은 `limits.upload_kb`, `limits.image_width`, `limits.image_height`이며, 축소 후 크기의 상한은 `limits.upload_resize_width`와 `limits.upload_resize_height`입니다. 그리기 동영상, 생성된 PNG, 요청 전체에는 각각 `limits.paint_work_kb`, `limits.paint_image_kb`, `limits.paint_request_kb`가 적용됩니다.
- **일기 모드:** `features.diary_mode`를 활성화하면 관리자만 새 글을 올릴 수 있습니다. 일반 사용자의 답글을 허용할지는 `features.diary_allow_public_replies`로 선택할 수 있습니다.
- **테마와 배색:** 테마는 `paths.theme`으로 선택합니다. eda에서는 관리 화면의 “테마 색상”에서 배색을 저장할 수 있습니다. 기본 테마인 eda에서는 처음 실행할 때 `noreita/theme/eda/theme_settings.db`가 생성되므로, 테마 디렉터리에 PHP의 쓰기 권한이 필요합니다. DB에 대한 HTTP 접근은 금지하며, 파일의 기본 권한은 `0600`입니다.

## ShiPainter NEO 사용해 보기

ShiPainter NEO는 현재 베타 버전이며 기본적으로 비활성화되어 있습니다. 게시판에서 시험해 보려면 `config.local.php`의 `features`에 `'shipainter_neo' => true`를 추가합니다. 기본적으로 `https://oekakibbs.moe/apps/sneo/`의 `s-neo.js`와 `s-neo.css`를 불러옵니다. 다른 배포 위치를 사용하려면 `paths.shipainter_neo`에 `/`로 끝나는 디렉터리를 지정해 주세요.

게시판에서 **ShiPainter NEO**를 선택하여 그림을 그리고, 도구의 「投稿」(올리기)에서 게시판의 글쓰기 양식으로 이동합니다. 본문을 덧붙여 글을 올린 다음, 이미지의 사용 도구에 **ShiPainter NEO**라고 표시되는지 확인해 주세요. 답글의 그림 그리기와, 정지 이미지에서 이어 그리기에도 사용할 수 있습니다. 레이어는 이미지와 같은 위치에 `.npch`로 저장되며, “이어 그리기”에서 원래대로 복원됩니다(ShiPainterNEO 1.0.0α9 이상). 숨긴 레이어도 포함되므로 파일을 입수한 사람은 볼 수 있습니다. 합계가 `limits.paint_work_kb`를 초과하면 이미지만 올릴지 확인합니다. “동영상 기록”을 활성화하고 그리면 그린 과정도 `.npch`에 들어가며, 글의 “동영상”에서 재생할 수 있습니다. 도중에 지운 그림도 과정에 남습니다. 과정만으로 상한을 초과하면 과정을 제외하고 올릴지 확인합니다.

ShiPainter NEO로 올린 그림의 “이어 그리기”에서 “동영상에서”를 선택할 수 있으면 도구는 ShiPainter NEO로 고정됩니다. “동영상에서”는 레이어와 이전 작업 과정을 이어받습니다. 현재 버전에서 그 과정을 읽을 수 있다면 이전 작업도 취소할 수 있습니다. 같은 화면에서 “이미지에서”를 고르면 레이어나 과정 없이 한 장의 그림으로 시작합니다. 과정 없이 레이어만 있는 그림은 ShiPainter NEO를 도구로 선택하면 레이어를 이어받습니다.

그리기 화면의 팔레트 패널(DynamicPalette)은 PaintBBS NEO와 똑같이 사용할 수 있습니다(ShiPainterNEO 1.0.0β15 이상). 게시 양식에서 고른 팔레트 불러오기, 14색의 교체·저장·밝기 변경, 매트릭스, 그러데이션을 지원합니다. "FIT"으로 그리기 화면과 팔레트 패널을 화면 가득 넓힐 수도 있습니다(ShiPainterNEO 1.0.0β16 이상). 확대 배율은 원래 표시로 돌아가도 유지됩니다. PaintBBS NEO 전용인 "TOOL"은 표시하지 않습니다.

`security.click_count`·`security.timer`(이어 그릴 때는 `security.continue_click_count`·`security.continue_timer`)를 설정하면 조작 횟수나 시간이 부족한 그림은 올릴 수 없고 `security.failure_url`로 이동합니다(ShiPainterNEO 1.0.0α20 이후). 임시 저장본이 있으면 같은 브라우저에서 같은 그리기 화면을 다시 열어 복원할 수 있습니다. ShiPainterNEO β2의 `send_header_count`와 `send_header_timer`는 전송 데이터에 작업 횟수와 시간을 추가하는 별도 설정이며, noReita는 이를 지정하지 않습니다.

운영을 시작한 후에는 [백업 절차](backup.md)도 확인해 주세요.
