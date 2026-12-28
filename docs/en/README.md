# noReita

[日本語](../../README.md) · English · [简体中文](../zh-Hans/README.md) · [繁體中文](../zh-Hant/README.md) · [한국어](../ko/README.md) · [Español](../es/README.md) · [Português](../pt/README.md)

![php](https://img.shields.io/badge/php-%3E%3D8.2-green.svg)

![Last commit](https://img.shields.io/github/last-commit/sakots/noReita)
![version](https://img.shields.io/github/v/release/sakots/noReita)
![Downloads](https://img.shields.io/github/downloads/sakots/noReita/total)
![License](https://img.shields.io/github/license/sakots/noReita)

## Overview

noReita is a drawing board where people can post images and pictures drawn in the browser, and reply to them in threads.
It supports [PaintBBS NEO](https://github.com/funige/neo/), [LitaChix](https://github.com/satopian/ChickenPaint_Be), Tegaki.js, and AxnosPaint.

[Sample and support board (SABRINA NO REITA)](https://oekakibbs.moe) · [Latest release](https://github.com/sakots/noReita/releases/latest)

## What you need

Installation requires PHP 8.2 or later, SQLite 3.25.0 or later, and the `curl`, `gd`, `mbstring`, and `pdo_sqlite` extensions. For web server configuration, see [Requirements](requirements.md).

## Documentation

| For | Document | Contents |
| --- | --- | --- |
| Board users | [Usage](usage.md) | Browsing, searching, drawing, posting, replying, and editing |
| People installing a board | [Preparation and installation](setup.md) | Installation steps, checks before going public, and operational settings |
| Board administrators | [Updating](update.md) and [Backup](backup.md) | Updating and migrating while keeping existing data, backup, and recovery |
| Anyone having trouble with use or installation | [Troubleshooting](troubleshooting.md) | Problems with posting and installation, and which logs to check |
| Theme authors | [Theme development](themes.md) | Simple themes, inheritance, and self-diagnosis |
| Developers | [Architecture](../architecture.md) (Japanese), [Development](../development.md) (Japanese), and [Public JSON API](api.md) | Internal structure, local development and testing, and API specification |

## About the bundled palettes

`p_PCCS.txt` (PCCS: Practical Color Co-ordinate System palette) was created with reference to [IROUE, an information site on color and image](https://tee-room.info/color/database.html) (Japanese), and
`p_munsellHVC.txt` (Munsell HV/C palette) was created with reference to [The Munsell color system and RGB values](http://k-ichikawa.blog.enjoy.jp/etc/HP/js/Munsell/MSL2RGB0.html) (Japanese).

You are free to redistribute them or use them in other ways. They are just strings of text, so I claim no copyright, but writing them did take a fair amount of work, so I would appreciate it if you mentioned my name somewhere when you redistribute them.

## History

The full history is in [changelog.md](../../changelog.md) (Japanese).
