# noReita 테마 만들기

[日本語](../themes.md) · [English](../en/themes.md) · [简体中文](../zh-Hans/themes.md) · [繁體中文](../zh-Hant/themes.md) · 한국어 · [Español](../es/themes.md) · [Português](../pt/themes.md)

noReita v4.2 이후에서는 기존 테마를 부모로 지정하는 간이 테마를 권장합니다.
간이 테마에서 필수 파일은 `theme.php`뿐입니다. 배색도 변경하려면 선택 사항인
`theme.css`를 추가합니다.

## 최소 테마

예를 들어 `mytheme`을 최소 구성으로 만들려면 다음과 같이 `theme.php`만 배치합니다.
`noreita/theme/starter/`를 복사하여 시작하는 경우, 배색을 변경하지 않는다면 함께 제공되는
`theme.css`는 삭제해도 됩니다.

```text
noreita/theme/mytheme/
└── theme.php
```

`theme.php`는 부모 테마만 지정하면 작동합니다. `name`과 `version`은 생략할 수 있으며,
각각 디렉터리 이름과 `1.0.0`이 사용됩니다.

```php
<?php
return [
  'extends' => 'eda',
];
```

명시하려면 다음과 같이 합니다. `extends`에는 `eda` 또는 `monoreita` 등
상속할 테마의 디렉터리 이름을 지정합니다.

```php
<?php
return [
  'name' => 'My Theme',
  'version' => '1.0.0',
  'extends' => 'eda',
];
```

`config.local.php`의 `paths.theme`을 만든 디렉터리 이름으로 변경하면 활성화됩니다.

```php
'paths' => [
  'theme' => 'mytheme',
],
```

## 안전상의 주의

`theme.php`는 설정 데이터가 아니라 noReita 본체와 같은 권한으로 실행되는 PHP 코드입니다.
테마 일체는 배포처와 내용을 신뢰할 수 있는 것만 설치해 주세요. 테마에서는 설정,
데이터베이스, 파일 등에 접근할 수 있으며, HTTP 헤더나 쿠키를 변경할 수도 있습니다.

`theme.php`에는 배열을 반환하는 처리만 작성하고, `echo`, HTML, BOM, PHP 태그 밖의 공백,
`header()`, `setcookie()`, 세션 조작 등의 부작용을 포함하지 마세요. 불러올 때 출력이 발생하면
noReita가 나중에 보내는 보안 헤더, 쿠키, 리디렉션이
`headers already sent` 때문에 작동하지 않을 수 있습니다.

## CSS도 변경하기

테마 디렉터리에 선택 사항인 `theme.css`를 추가하면 부모 테마, 관리 화면, 그리기 앱 등의
페이지 고유 CSS보다 나중에 자동으로 불러옵니다.
변경하려는 규칙만 작성합니다.
내용을 바탕으로 캐시용 식별자를 자동으로 생성하므로, CSS를 편집할 때마다 버전을 변경할 필요는 없습니다.

```css
body {
  background: #f5f5f5;
}

a {
  color: #004488;
}
```

간이 테마끼리도 상속할 수 있습니다. 상속이 순환하는 경우, 부모가 존재하지 않는 경우,
또는 9단계 이상인 경우에는 안전을 위해 시작하지 않습니다.

## 템플릿의 일부만 변경하기

부모 테마와 같은 상대 경로·파일 이름으로 템플릿을 두면 그 파일만 우선 적용됩니다.
다른 템플릿과 컴포넌트는 부모에서 불러옵니다.

예를 들어 eda의 스레드 부품만 변경하려면 부모의
`components/eda_thread.twig`를 다음 위치에 복사하여 편집합니다.

```text
noreita/theme/mytheme/components/eda_thread.twig
```

eda를 부모로 하는 테마는 Twig를, monoreita를 부모로 하는 테마는 BladeOne을 자동으로 사용합니다.
자식 테마 쪽에서 템플릿 엔진이나 전체 템플릿 목록을 중복하여 지정할 필요는 없습니다.

템플릿에서 자식 테마 안의 독자적인 이미지 등을 참조하려면 `theme_active_dir`을 사용할 수 있습니다.
부모 테마의 표준 에셋을 참조하는 기존의 `theme_dir`은 부모 테마의 디렉터리 이름입니다.

```twig
<img src="theme/{{ theme_active_dir }}/images/logo.png" alt="">
```

## 자체 진단

테마 검사는 읽기 전용입니다. 로컬 환경에서 실행합니다.

```sh
php plugins/check-theme.php --root=noreita --theme=mytheme
php plugins/check-theme.php --root=noreita --theme=mytheme --json
```

부모 테마의 매니페스트, 필수 템플릿과 에셋, 자식 테마의 Twig/BladeOne 구문,
컴포넌트 참조, 배치된 `theme.css`를 검사합니다. BladeOne은 컴파일된 PHP도
구문을 분석합니다. 오류가 있는 경우에는 종료 코드 1,
진단 자체에 실패한 경우에는 종료 코드 2입니다.

## 기존 형식과의 호환성

eda와 monoreita는 `theme_conf.php`와 `theme_manifest.php`를 갖춘 완전 테마입니다.
완전 테마를 새로 개발하는 경우에는 템플릿 엔진, 모든 화면의 템플릿 이름,
필수 에셋, 지원 버전을 이 파일들에 작성할 수 있습니다.

기존의 완전 테마는 v4.2에서도 그대로 작동합니다. 일반적인 배색 변경이나 부분적인 레이아웃 변경에는
완전 테마를 복제하지 말고 간이 테마를 사용해 주세요.

루트의 `.htaccess`가 `theme.php`, `theme_conf.php`, `theme_manifest.php`, Twig, BladeOne
템플릿에 대한 직접 HTTP 접근을 거부합니다. 간이 테마마다 `.htaccess`를 만들 필요는 없습니다.
nginx에서는 `.htaccess`가 작동하지 않으므로, `docs/ko/requirements.md`에 따라 같은 거부 규칙을
서버 설정에 추가해 주세요.
