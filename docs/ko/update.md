# 업데이트 절차 / update

[日本語](../update.md) · [English](../en/update.md) · [简体中文](../zh-Hans/update.md) · [繁體中文](../zh-Hant/update.md) · 한국어 · [Español](../es/update.md) · [Português](../pt/update.md)

새 릴리스로 안전하게 업데이트하는 방법입니다.

## 업데이트 전에 백업할 것·덮어쓰면 안 되는 것

- `config.local.php`
- SQLite 데이터베이스(*.db 파일)
- 올린 이미지
- 섬네일
- 세션 등

`config.php`는 v4부터 배포 기본값이 되었으며, 업데이트할 때 덮어씁니다. 설치자 고유의 설정은
`config.local.php`에만 작성해 주세요. 새로운 기본 항목은 업데이트된 `config.php`에서
자동으로 반영되며, local에 있는 항목만 기본값을 덮어씁니다.

프로그램 본체를 업데이트할 때는 `.htaccess`도 업로드해 주세요. FTP 프로그램이
숨김 파일을 전송하지 않도록 설정되어 있는 경우에는 개별적으로 확인해 주세요.

## SFTP·FTPS로 최신 main으로 업데이트

자신의 컴퓨터에서 서버의 noReita v4를 GitHub `main` 브랜치의 최신 상태로 업데이트할 수 있습니다.
`main`에는 릴리스 전의 변경도 포함됩니다. 반드시 먼저 [백업](backup.md)하세요.

Windows에서는 [Git for Windows](https://gitforwindows.org/)만 설치하면 됩니다.
macOS·Linux에서는 `git`과, 사용할 방식(SFTP 또는 FTPS)을 지원하는 `curl`이 필요합니다.
GitHub CLI, PHP, Composer는 필요하지 않습니다.

1. `scripts/.env.example`을 `scripts/.env`로 복사하고 접속 방식, 호스트 이름, 사용자 이름, 비밀번호, 서버에서 `index.php`가 있는 디렉터리를 적습니다.
2. Windows에서는 `scripts/update-remote.bat`을 더블 클릭합니다. macOS·Linux에서는 다음을 실행합니다.

```bash
bash scripts/update-remote.sh --dry-run  # 접속과 전송할 파일만 확인
bash scripts/update-remote.sh            # 확인 질문에 y로 답하면 업데이트
```

SFTP로 처음 접속할 때는 서버의 핑거프린트가 표시됩니다. 호스팅 업체가 공개한 값과 일치할 때만 `y`로 답하세요.

`config.local.php`, DB, 게시 이미지 등은 변경하지 않습니다. `config.php`, `.htaccess`, 포함된 테마는 덮어씁니다.
서버에 남아 있는 불필요한 파일은 삭제하지 않습니다. 도중에 멈춘 경우에는 다시 실행하세요.
PHP 라이브러리(`vendor/`)는 최신 릴리스에서 가져옵니다. `main`의 `composer.lock`이 최신 릴리스와 다른 동안에는
아무것도 전송하지 않고 중지합니다. v3에서의 업데이트에는 사용할 수 없습니다.

`.env`에는 비밀번호가 들어 있습니다. 공개하거나 서버에 업로드하지 마세요.
여러 게시판을 업데이트하려면 설정 파일을 나누고 `bash scripts/update-remote.sh 설정파일`처럼 지정합니다.

## SSH로 여러 설치 위치에 업로드

인수를 생략하면 저장소 안의 `noreita/`를 전송 원본으로 사용합니다. 미리
`composer install --working-dir=noreita --no-dev --prefer-dist`로 `vendor/`를 준비해 주세요.
배포 아카이브에서 전송하는 경우에는 압축을 푼 `noReita/noreita/`를 인수로 지정할 수 있습니다.
로컬과 전송 대상에 `rsync`가 필요합니다. 전송 대상 디렉터리는 미리 만들어 두고,
SSH 호스트 키를 확인하여 `known_hosts`에 등록해 주세요.

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

키는 `~/.ssh/deploy_key`를 사용합니다. `board2`에는 `~/.ssh/config`의 `Host` 이름도 지정할 수 있습니다.
처음에는 변경 내용만 표시합니다. 확인한 후 실제로 전송하려면 `upload-ssh.sh` 바로 뒤에
`--apply`를 추가합니다. 전송 대상에 있는 여분의 파일은 삭제하지 않으며, 로컬 설정, DB, 기본
운영 데이터용 디렉터리는 전송하지 않습니다. 배포용 `.htaccess`와 `config.php`는 전송합니다.
파일의 내용을 비교하므로, 크기와 수정 일시가 같아도 내용이 다르면 업데이트합니다.

인수를 생략하는 경우에는 `~/.ssh/noreita-upload.txt`에 키의 파일 이름과 전송 대상을 저장합니다.
첫 번째 유효한 행은 키의 파일 이름이고, 그 이후는 한 행에 전송 대상 하나씩입니다.
빈 행과 `#`으로 시작하는 행은 무시합니다.
비밀 키의 내용은 적지 마세요.

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

포트는 전송 대상마다 1~65535의 숫자로 지정합니다. 포트를 생략한 `HOST:/절대 경로/`도
사용할 수 있습니다. 이 경우 `~/.ssh/config`의 포트 설정(없으면 22)이 사용됩니다.

```bash
bash scripts/upload-ssh.sh          # 미리보기
bash scripts/upload-ssh.sh --apply  # 실제로 전송
```

다른 설정 파일과 전송 원본을 사용하려면 `--config FILE SOURCE_DIR`을 지정합니다.

## v4.14.2로 업데이트

이 버전에는 비밀번호가 설정되지 않은 글을 제삼자가 수정·삭제할 수 있는 문제의 수정이 포함되어 있습니다.
기존 사이트도 프로그램 본체를 업데이트해 주세요. 설정 변경이나 수동 DB 마이그레이션은 필요하지 않습니다.

업데이트한 후에는 비밀번호가 설정되지 않은 글을 작성자로서 수정·삭제할 수 없게 됩니다.
필요한 작업은 관리자로 로그인한 후 관리 화면에서 해 주세요.
비밀번호가 설정된 글의 소유자 인증과 관리자의 작업은 종전대로 이용할 수 있습니다.

이번 수정 3건의 내용은 [변경 이력(일본어)](../../changelog.md)을 참조해 주세요.

## v3의 `config.php`에서 v4로 이전

업데이트하기 전에 현재의 v3 `config.php`를 게시판 디렉터리 밖에 백업하고, v4의 변환 도구를
로컬 또는 CLI를 사용할 수 있는 서버에서 실행합니다.

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

먼저 결과만 확인하려면 `--dry-run`을 사용합니다. 변환 원본은 신뢰할 수 있는 PHP로 실행됩니다.
생성된 `config.local.php`를 확인하고, v4의 `config.php`, `bootstrap.php`,
`config_loader.inc.php`와 함께 배치해 주세요. 기존 파일은 `--force` 없이는 덮어쓰지 않습니다.

Git으로 업데이트하는 경우, 이전 버전에서 추적되지 않던 `noreita/config.php`가 남아 있으면 v4의 추적 파일과
충돌합니다. 변환과 백업을 마친 후 이전 파일을 설치 위치에서 다른 곳으로 옮긴 다음 업데이트해 주세요.

## DB 마이그레이션 스크립트가 필요한 버전

v2에서 v3 계열로 업데이트할 때는 먼저 `plugins/noreita_db2_to_3.php`를 실행해 주세요.

v3 이후의 데이터베이스에는 스키마 버전이 기록되며, noReita를 시작할 때 필요한 업데이트가 순서대로 적용됩니다. 업데이트가 필요한 경우에는 처리 전에 `backup/` 디렉터리에 SQLite 데이터베이스의 백업이 자동으로 생성됩니다. 예를 들어 이미지 설명을 저장하는 `image_alt` 열의 추가도 시작할 때 자동으로 적용되므로, 게시판 관리자가 SQL을 실행할 필요는 없습니다.

- 마이그레이션 중에 오류가 발생한 처리는 롤백됩니다
- 현재 noReita보다 새로운 스키마의 DB는 변경되지 않습니다
- 자동 백업이 있더라도 업데이트 전에는 사이트 전체를 수동으로 백업해 주세요

## 업데이트 후 구문 검사와 스모크 테스트

아래의 테스트용 스크립트는 소스 저장소에 포함되어 있습니다. 배포 아카이브만으로 업데이트하는
경우에는 업데이트 후 게시판의 표시, 글 올리기·수정·삭제와 사용 중인 그림 그리기 기능을 확인해 주세요.

`scripts/lint-php.sh`, `scripts/smoke-test.sh`를 실행해 주세요

먼저 `composer.lock`에 따라 Composer 의존 라이브러리를 설치해 주세요.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

의존 라이브러리를 배치한 환경에서는 글 올리기·검색·삭제의 HTTP 통합 테스트도 실행해 주세요.

```bash
scripts/integration-test.sh
```

이 테스트는 임시 디렉터리와 임시 SQLite DB를 사용하며, 설치된 게시판의 `config.local.php`나 DB는 변경하지 않습니다.

업데이트 후 브라우저로 `noreita/errorlog/`, `noreita/auditlog/`, `noreita/tmp/`에 접근하여 403이 되는지도 확인해 주세요.
PHP 오류의 조사 방법은 [오류 조사 절차](errors.md)를 참조해 주세요.

GitHub Actions에서는 PHP 8.2, 8.3, 8.4, 8.5의 각 작업에서 의존 라이브러리를 한 번만 배치하고, PHP 구문 검사·스모크 테스트·HTTP 통합 테스트를 실행합니다. 번역과 테마 진단, 그리고 Composer 의존성 감사는 PHP 8.5 작업에서 실행합니다.

## 문제가 생겼을 때 이전 버전으로 되돌리는 방법

GitHub 릴리스에서 이전 버전을 다운로드해 주세요
덮어쓰면 안 되는 것은 위의 내용에 준합니다
