# noReita

[日本語](../../README.md) · [English](../en/README.md) · 简体中文 · [繁體中文](../zh-Hant/README.md) · [한국어](../ko/README.md) · [Español](../es/README.md) · [Português](../pt/README.md)

![php](https://img.shields.io/badge/php-%3E%3D8.2-green.svg)

![Last commit](https://img.shields.io/github/last-commit/sakots/noReita)
![version](https://img.shields.io/github/v/release/sakots/noReita)
![Downloads](https://img.shields.io/github/downloads/sakots/noReita/total)
![License](https://img.shields.io/github/license/sakots/noReita)

## 概述

noReita 是一个绘图留言板，可以发布在浏览器中绘制的作品或图片，并以主题的形式进行回复。
支持 [PaintBBS NEO](https://github.com/funige/neo/)、[LitaChix](https://github.com/satopian/ChickenPaint_Be)、Tegaki.js 和 AxnosPaint。

[示例与支持（SABRINA NO REITA）](https://oekakibbs.moe) · [最新版本](https://github.com/sakots/noReita/releases/latest)

## 所需环境

安装需要 PHP 8.2 或更高版本、SQLite 3.25.0 或更高版本，以及 `curl`、`gd`、`mbstring`、`pdo_sqlite`。Web 服务器的配置请参阅[运行环境要求](requirements.md)。

## 文档

| 适用对象 | 文档 | 内容 |
| --- | --- | --- |
| 留言板的使用者 | [使用方法](usage.md) | 浏览、搜索、绘图、发帖、回复、编辑 |
| 留言板的安装者 | [准备与安装](setup.md) | 安装步骤、公开前的检查、运行设置 |
| 留言板的管理者 | [更新](update.md)、[备份](backup.md) | 保留现有数据的更新与迁移、备份与恢复 |
| 在操作或安装中遇到困难的人 | [疑难解答](troubleshooting.md) | 发帖和安装时出现的问题、应查看的日志 |
| 主题制作者 | [主题开发](themes.md) | 简易主题、继承、自我诊断 |
| 开发者 | [内部结构](../architecture.md)（日语）、[开发](../development.md)（日语）、[公开 JSON API](api.md) | 内部构成、本地开发与测试、API 规范 |

## 关于附带的调色板

`p_PCCS.txt`（PCCS：日本色研配色体系调色板）参考[色彩与意象信息网站 IROUE](https://tee-room.info/color/database.html) 制作，
`p_munsellHVC.txt`（孟塞尔 HV/C 调色板）参照[孟塞尔颜色系统与 RGB 值](http://k-ichikawa.blog.enjoy.jp/etc/HP/js/Munsell/MSL2RGB0.html) 制作。

您可以自由地进行再分发等。它们只是字符串，因此我不主张著作权，但编写时也花了不少功夫，所以再分发时如果能在某处写上我的名字，我会很高兴。

## 更新历史

完整的更新历史请参阅 [changelog.md](../../changelog.md)（日语）。
