# noReita

[日本語](../../README.md) · [English](../en/README.md) · [简体中文](../zh-Hans/README.md) · [繁體中文](../zh-Hant/README.md) · 한국어 · [Español](../es/README.md) · [Português](../pt/README.md)

![php](https://img.shields.io/badge/php-%3E%3D8.2-green.svg)

![Last commit](https://img.shields.io/github/last-commit/sakots/noReita)
![version](https://img.shields.io/github/v/release/sakots/noReita)
![Downloads](https://img.shields.io/github/downloads/sakots/noReita/total)
![License](https://img.shields.io/github/license/sakots/noReita)

## 개요

noReita는 브라우저에서 그린 그림이나 이미지를 올리고 스레드에 답글을 달 수 있는 그림 게시판입니다.
[PaintBBS NEO](https://github.com/funige/neo/), [LitaChix](https://github.com/satopian/ChickenPaint_Be), Tegaki.js, AxnosPaint를 지원합니다.

[샘플 및 지원 게시판(SABRINA NO REITA)](https://oekakibbs.moe) · [최신 릴리스](https://github.com/sakots/noReita/releases/latest)

## 필요한 것

설치하려면 PHP 8.2 이상, SQLite 3.25.0 이상과 `curl`, `gd`, `mbstring`, `pdo_sqlite`가 필요합니다. 웹 서버 설정은 [필요 환경](requirements.md)을 참조해 주세요.

## 문서

| 대상 | 문서 | 내용 |
| --- | --- | --- |
| 게시판을 이용하는 분 | [사용법](usage.md) | 열람·검색·그림 그리기·글 올리기·답글·수정 |
| 게시판을 설치하는 분 | [준비 및 설치](setup.md) | 설치 절차, 공개 전 확인, 운영 설정 |
| 게시판을 관리하는 분 | [업데이트](update.md)·[백업](backup.md) | 기존 데이터를 유지하는 업데이트와 이전, 백업과 복구 |
| 조작이나 설치에 어려움을 겪는 분 | [문제 해결](troubleshooting.md) | 글을 올리거나 설치할 때 생기는 문제, 확인할 로그의 위치 |
| 테마를 만드는 분 | [테마 개발](themes.md) | 간이 테마·상속·자체 진단 |
| 개발하는 분 | [구조(일본어)](../architecture.md)·[개발(일본어)](../development.md)·[공개 JSON API](api.md) | 내부 구성, 로컬 개발과 테스트, API 사양 |

## 함께 제공되는 팔레트

`p_PCCS.txt`(PCCS: 일본색연 배색 체계 팔레트)는 [색채와 이미지 정보 사이트 IROUE](https://tee-room.info/color/database.html)를 참고하여,
`p_munsellHVC.txt`(먼셀 HV/C 팔레트)는 [먼셀 표색계와 RGB 값](http://k-ichikawa.blog.enjoy.jp/etc/HP/js/Munsell/MSL2RGB0.html)을 참조하여 만들었습니다.

재배포 등은 자유롭게 하셔도 됩니다. 단순한 문자열이므로 저작권을 주장하지는 않지만, 작성하는 데 나름대로 수고가 들었으므로 재배포하실 때는 어딘가에 제 이름을 적어 주시면 감사하겠습니다.

## 변경 이력

전체 변경 이력은 [changelog.md(일본어)](../../changelog.md)에 있습니다.
