# 관리자 로그인 잠금 해제

[日本語](../admin-login.md) · [English](../en/admin-login.md) · [简体中文](../zh-Hans/admin-login.md) · [繁體中文](../zh-Hant/admin-login.md) · 한국어 · [Español](../es/admin-login.md) · [Português](../pt/admin-login.md)

관리자로서 얻은 Misskey 글 인가와 전송 대기 데이터는 로그아웃, 관리자 세션 만료, 관리자 비밀번호 변경 시 무효화됩니다. 다시 로그인한 후에도 글의 인가를 다시 받아 주세요. 작성자 비밀번호로 얻은 인가는 관리자가 로그아웃해도 무효화되지 않습니다.

Misskey 연동에서는 외부 인증에서 돌아왔을 때와 이미지·노트를 전송하기 직전에, 글의 존재 여부, 인가, 이미지 이름과 인가 당시의 글 내용을 DB에서 확인합니다. 대기 중에 글 삭제, 이미지 교체, 표시 상태·NSFW·본문 등의 변경이 있으면 전송을 중지하고 글의 인가를 다시 받습니다. 숨긴 글도 작성자 또는 관리자가 인가한 시점부터 변경이 없으면 공유할 수 있습니다.

관리자 비밀번호를 일정 횟수 틀리면 같은 접속 IP에서의 관리자 로그인을 일시적으로 거부합니다. 잠금 중에는 HTTP 429와 `Retry-After` 헤더가 반환됩니다.

## 일반적인 해제 절차

화면에 표시된 시간 또는 `Retry-After` 헤더에 표시된 초만큼 기다린 다음, 올바른 관리자 비밀번호로 로그인해 주세요. 초기 설정의 거부 시간은 15분입니다.

거부 시간은 `config.local.php`의 `admin.login.lockout`에 초 단위로 설정되어 있습니다. 잠금 중에는 올바른 관리자 비밀번호를 입력해도 해제되지 않습니다.

## 바로 해제해야 하는 경우

FTP 프로그램 또는 서버의 파일 관리자에서 다음 파일만 삭제해 주세요.

```text
noreita/session/admin-login-*.json
```

SSH를 이용할 수 있는 경우에는 noReita 설치 디렉터리에서 다음을 실행할 수 있습니다.

```bash
find noreita/session -maxdepth 1 -type f -name 'admin-login-*.json' -delete
```

기록의 파일 이름에는 접속 IP의 HMAC이 사용되므로, 파일 이름으로 대상 IP를 판별할 수 없습니다. 이 작업은 모든 접속 IP에 대한 로그인 실패 기록을 해제합니다.

다음 파일은 삭제하지 마세요.

- `noreita/session/.htaccess`
- `noreita/session/sess_*` 등의 PHP 세션 파일
- `config.local.php`

삭제한 후 관리자 로그인 화면을 다시 열고 올바른 관리자 비밀번호로 로그인해 주세요. 삭제한 시도 기록은 다음에 로그인에 실패했을 때 자동으로 생성됩니다.

## 반복해서 잠기는 경우

- 브라우저나 비밀번호 관리 프로그램에 예전 관리자 비밀번호가 저장되어 있지 않은지 확인해 주세요.
- `config.local.php`의 `admin.password`를 확인해 주세요.
- 관리자 비밀번호를 변경하면 기존의 관리자 로그인 세션은 무효화됩니다.
- 짐작 가는 바가 없는 시도가 계속되는 경우에는 시도 횟수 제한을 비활성화하지 말고, 서버의 접근 로그도 확인해 주세요.

`admin.login.max_failures`, `admin.login.window`, `admin.login.lockout`을 지나치게 작은 값으로 변경하면 무차별 대입 공격에 대한 내성이 낮아집니다.
