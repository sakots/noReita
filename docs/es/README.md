# noReita

[日本語](../../README.md) · [English](../en/README.md) · [简体中文](../zh-Hans/README.md) · [繁體中文](../zh-Hant/README.md) · [한국어](../ko/README.md) · Español · [Português](../pt/README.md)

![php](https://img.shields.io/badge/php-%3E%3D8.2-green.svg)

![Last commit](https://img.shields.io/github/last-commit/sakots/noReita)
![version](https://img.shields.io/github/v/release/sakots/noReita)
![Downloads](https://img.shields.io/github/downloads/sakots/noReita/total)
![License](https://img.shields.io/github/license/sakots/noReita)

## Descripción general

noReita es un tablón de dibujo en el que se pueden publicar dibujos hechos en el navegador e imágenes, y responder en hilos.
Es compatible con [PaintBBS NEO](https://github.com/funige/neo/), [LitaChix](https://github.com/satopian/ChickenPaint_Be), Tegaki.js y AxnosPaint.

[Demostración y soporte (SABRINA NO REITA)](https://oekakibbs.moe) · [Última versión](https://github.com/sakots/noReita/releases/latest)

## Requisitos

Para la instalación se necesitan PHP 8.2 o posterior, SQLite 3.25.0 o posterior y las extensiones `curl`, `gd`, `mbstring` y `pdo_sqlite`. Para la configuración del servidor web, consulte los [requisitos](requirements.md).

## Documentación

| Destinatarios | Documento | Contenido |
| --- | --- | --- |
| Usuarios del tablón | [Guía de uso](usage.md) | Ver, buscar, dibujar, publicar, responder y editar |
| Quienes instalan el tablón | [Preparación e instalación](setup.md) | Pasos de instalación, comprobaciones antes de abrir el sitio y ajustes de funcionamiento |
| Quienes administran el tablón | [Actualización](update.md) y [copias de seguridad](backup.md) | Actualización y migración conservando los datos existentes, copias de seguridad y recuperación |
| Quienes tienen problemas de uso o instalación | [Solución de problemas](troubleshooting.md) | Problemas al publicar o instalar y qué registros consultar |
| Creadores de temas | [Desarrollo de temas](themes.md) | Temas simples, herencia y autodiagnóstico |
| Desarrolladores | [Arquitectura](../architecture.md) (en japonés), [desarrollo](../development.md) (en japonés) y [API JSON pública](api.md) | Estructura interna, desarrollo local y pruebas, especificación de la API |

## Acerca de las paletas incluidas

`p_PCCS.txt` (PCCS: paleta del sistema de armonía cromática del Japan Color Research Institute) se creó tomando como referencia [IROUE, sitio de información sobre el color y la imagen](https://tee-room.info/color/database.html), y
`p_munsellHVC.txt` (paleta Munsell HV/C) se creó consultando [El sistema de color de Munsell y los valores RGB](http://k-ichikawa.blog.enjoy.jp/etc/HP/js/Munsell/MSL2RGB0.html).

Puede redistribuirlas y usarlas libremente. Como son simples cadenas de texto, no reclamo derechos de autor sobre ellas, pero escribirlas me costó cierto trabajo, así que le agradecería que, si las redistribuye, mencione mi nombre en algún lugar.

## Historial

El historial completo de cambios está en [changelog.md](../../changelog.md) (en japonés).
