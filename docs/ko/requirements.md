# 필요 환경 / requirements

[日本語](../requirements.md) · [English](../en/requirements.md) · [简体中文](../zh-Hans/requirements.md) · [繁體中文](../zh-Hant/requirements.md) · 한국어 · [Español](../es/requirements.md) · [Português](../pt/requirements.md)

noReita가 작동하는 서버 조건

## 지원 PHP 버전

- PHP 8.2 이상(PHP 8.1은 지원 대상이 아님)
- PHP 자체에는 제공처의 최신 보안 업데이트를 적용해 주세요. 작동 요건을 충족하는 것만으로는 취약점 대책이 완료되지 않습니다.

## 필수 확장

- curl, gd, mbstring, pdo_sqlite
- `pdo_sqlite`가 사용하는 SQLite는 3.25.0 이상(일반 목록의 답글을 가져오는 데 필요)
- (아마도 대부분의 웹 호스팅 서버에는 설치되어 있습니다)

이미지 업로드에 표시되는 지원 형식은 GD가 실제로 읽을 수 있는 형식으로 제한됩니다.
AVIF를 받으려면 GD의 AVIF 입력 지원(`imagecreatefromavif()`)이 필요합니다.
AVIF를 지원하지 않는 서버에서는 양식의 후보에서 제외되며, 전송되더라도 저장 전에 거부됩니다.

## Composer 의존 라이브러리

Twig v3.32.1 이상과 BladeOne v5.0 이상을 Composer로 관리합니다. 기본 테마인 `eda`는 Twig를 사용하므로 Twig가 포함된 `vendor/`가 필요합니다. `monoreita` 테마는 BladeOne을 사용합니다. 소스 코드로 설치하거나 개발하는 경우에는 먼저 다음 명령을 실행해 주세요.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

`vendor/`가 포함된 배포용 패키지를 이용하는 경우에는 웹 호스팅 서버에서 Composer를 실행할 필요가 없습니다.

Twig 템플릿(`*.twig`)은 PHP로 직접 실행하지 않고, noReita에서 Twig를 통해서만 불러옵니다. 웹 서버에서 템플릿 소스를 직접 가져올 수 없도록, Apache에서는 함께 제공되는 `.htaccess`를 활성화하고 nginx에서는 이 문서의 접근 거부 설정을 적용해 주세요.

## Apache에서 필요한 설정

`.htaccess`가 활성화된 Apache 또는 Apache 호환 서버를 전제로 합니다.

루트의 `.htaccess`는 `config.php`, `config.local.php`를 비롯해 `config.local.php.bak`, `config.php.old`, `config.local.php~` 등 `config`로 시작하는 설정 백업 이름, 테마 설정 PHP, Twig·BladeOne 템플릿, DB, 로그, 메타데이터에 대한 HTTP 접근을 거부합니다. 테마 소스도 `.bak`, `.old` 등 점이 붙은 접미사와 끝의 `~`를 포함하여 거부합니다. `noreita/session/.htaccess`, `noreita/cache/.htaccess`, `noreita/backup/.htaccess`, `noreita/errorlog/.htaccess`, `noreita/auditlog/.htaccess`, `noreita/tmp/.htaccess`는 각 디렉터리 전체를 거부합니다. `tmp/`에 있는 글을 올리기 전의 이미지는 인가를 확인하는 `index.php?mode=temporary_image`를 통해서만 표시됩니다. 모두 Apache 2.4 이상의 `Require all denied`와 Apache 2.2 호환용 `Deny from all`을 함께 수록하고 있습니다.

FTP 프로그램에 따라서는 이름이 `.`으로 시작하는 파일을 표시하거나 전송하지 않을 수 있습니다. 업로드한 후 루트, `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, `tmp/`에 각각 `.htaccess`가 있는지 확인해 주세요. 이 파일들을 삭제하거나, 비공개 파일만 다른 공개 디렉터리로 옮기지 마세요.

`.htaccess`가 금지된 서버에서는 서버 관리 화면 또는 Apache 자체 설정으로 설정 파일, DB, `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, `tmp/`에 대한 접근을 거부해야 합니다. 특히 `tmp/`의 임시 이미지를 직접 공개해서는 안 됩니다.

## 리버스 프록시를 거치는 접속 IP

기본적으로 접속 IP를 판정할 때는 웹 서버가 설정한 `REMOTE_ADDR`만 사용하며, 사용자가 보낼 수 있는 `X-Forwarded-For`와 `Client-IP`는 신뢰하지 않습니다. 일반적인 웹 호스팅 서버에서는 설정을 변경할 필요가 없습니다.

CDN이나 리버스 프록시를 직접 구성하고, 웹 서버에서 본 `REMOTE_ADDR`이 항상 그 프록시가 되는 경우에만 가장 가까운 프록시의 IP 또는 CIDR을 `config.local.php`에 지정합니다. 사용자 측의 IP 범위를 지정해서는 안 됩니다.

```php
'security' => [
  'trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48'],
],
```

신뢰할 수 있는 프록시에서 접속한 경우에만 `X-Forwarded-For`를 오른쪽부터 검증하여, 신뢰할 수 있는 프록시들 바로 앞에 있는 첫 번째 IP를 접속 IP로 취급합니다. 잘못된 값이 하나라도 포함되어 있으면 헤더 전체를 무시합니다. 비표준인 `Client-IP`는 설정 여부와 관계없이 사용하지 않습니다.

## nginx를 사용하는 경우의 DB·설정·테마 소스 보호

nginx는 `.htaccess`를 사용하지 않습니다. `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, `tmp/`, 데이터베이스, `config.php`, `config.local.php`와 그 백업 이름에 대한 접근 거부를 nginx 쪽에서 설정해야 합니다.

테마에 대해서도 `theme.php`, `theme_conf.php`, `theme_manifest.php`, `*.twig`,
`*.blade.php`와, 여기에 `.bak`, `.old`, 끝의 `~` 등이 붙은 파일을 직접 가져올 수 없도록 해 주세요.
예를 들어 다음 규칙을 일반적인 PHP 실행용
`location`보다 앞에 배치합니다. 설치 위치에 맞게 대상 경로를 한정해 주세요.

```nginx
location ~* /(?:theme(?:_conf|_manifest)?\.php|[^/]+\.(?:twig|blade\.php))(?:\.[^/]+|~)?$ {
    deny all;
}
```

## 필요한 쓰기 권한

초기 설정에서는 브라우저로 제공하는 이미지·동영상 파일을 `0644`로, 공개 디렉터리를 `0755`로 설정합니다. PHP가 설치 사용자의 권한으로 작동하는 일반적인 웹 호스팅 서버를 전제로 합니다.

Windows에서는 `chmod()`와 `fileperms()`의 수치가 POSIX 권한을 정확하게 나타내지 않으므로, noReita는 수치 모드가 일치하는지 검사하지 않습니다. 대신 필요한 디렉터리와 DB를 읽고 쓸 수 있는지 확인합니다. 공개 범위는 사용하는 웹 서버의 접근 제어와 Windows ACL로 관리해 주세요.

`session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`는 `0700`, DB·로그·DB 백업은 `0600`으로 관리합니다. 이를 `0777`이나 `0666`으로 변경하지 마세요.

`session/` 안의 PHP 세션 파일은 마지막 업데이트 후 `security.session_file_lifetime`이 지나면 접근 시 확률적으로 삭제됩니다. 기본 보관 시간은 24시간이며, 현재 사용 중이거나 잠겨 있는 세션은 삭제 대상에서 제외됩니다.

서버 고유의 실행 방식 때문에 쓸 수 없는 경우에는 서버 사업자가 지정하는 범위에서 `permissions.public_directory` 등을 조정해 주세요. 그룹 또는 기타 사용자에게 쓰기를 허용하는 설정은 초기화 처리에서 안전하지 않은 설정으로 거부합니다.

noReita의 루트 디렉터리 전체를 PHP에서 쓸 수 있게 할 필요는 없습니다. DB와 위의 런타임 디렉터리에만 쓰기 권한을 부여해 주세요. 기존 권한이 설정값과 다른 경우에만 `chmod()`를 시도합니다. 웹 호스팅 서버가 `chmod()`를 금지하더라도, 현재 권한이 설정값보다 좁고 PHP에서 읽고 쓸 수 있으면 시작을 계속합니다. 설정값에 없는 권한이 부여되어 있어 안전성을 확보할 수 없는 경우에는 시작을 거부합니다.

v3.7.0 이전의 `config.php`에 있던 `0606`과 `0707`은 안전한 초깃값이 아니므로 폐지했습니다. v3에서 이전할 때는 `scripts/migrate-config-v3.php`를 사용해 주세요.

## PHP 업로드 용량·메모리 상한 기준

그림 저장 API는 기본적으로 PNG 이미지를 10MiB, 동영상·PSD 등의 작업 데이터를 20MiB, multipart 요청 전체를 32MiB까지 받습니다. 상한은 `config.local.php`의 다음 항목에서 32MiB 이하 범위로 조정할 수 있습니다.

```php
'limits' => [
  'paint_image_kb' => 10240,
  'paint_work_kb' => 20480,
  'paint_request_kb' => 32768,
],
```

애플리케이션은 `Content-Length`, PHP가 해석한 실제 파일 용량, POST 데이터와의 합계, PNG의 너비·높이를 단계적으로 검증하며, 초과하면 HTTP 413을 반환합니다. 루트 `.htaccess`에도 `LimitRequestBody 33554432`를 설정하여, Apache에서는 PHP가 multipart 데이터를 임시 파일로 풀기 전에 32MiB를 초과하는 요청을 거부합니다.

PHP 쪽은 `upload_max_filesize = 20M` 이상, `post_max_size = 32M` 이상을 기준으로 해 주세요. PHP 쪽 값을 작게 설정하면 그 값이 실제 상한이 됩니다. nginx에서는 `.htaccess`가 적용되지 않으므로, 동등한 상한으로 `client_max_body_size 32m;`을 설정해 주세요.

서버의 메모리 상한은 GD가 PNG를 펼치는 영역도 고려하여 설정해 주세요. 저장 API는 설정된 캔버스 최대 너비·높이에 더해, 2,000만 화소를 초과하는 PNG를 거부합니다.
