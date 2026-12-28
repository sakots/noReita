# noReita

[日本語](../../README.md) · [English](../en/README.md) · [简体中文](../zh-Hans/README.md) · [繁體中文](../zh-Hant/README.md) · [한국어](../ko/README.md) · [Español](../es/README.md) · Português

![php](https://img.shields.io/badge/php-%3E%3D8.2-green.svg)

![Last commit](https://img.shields.io/github/last-commit/sakots/noReita)
![version](https://img.shields.io/github/v/release/sakots/noReita)
![Downloads](https://img.shields.io/github/downloads/sakots/noReita/total)
![License](https://img.shields.io/github/license/sakots/noReita)

## Visão geral

O noReita é um quadro de desenhos (oekaki) em que você publica desenhos feitos no navegador ou imagens e responde em tópicos.
É compatível com [PaintBBS NEO](https://github.com/funige/neo/), [LitaChix](https://github.com/satopian/ChickenPaint_Be), Tegaki.js e AxnosPaint.

[Demonstração e suporte (SABRINA NO REITA)](https://oekakibbs.moe) · [Última versão](https://github.com/sakots/noReita/releases/latest)

## O que é necessário

A instalação requer PHP 8.2 ou superior, SQLite 3.25.0 ou superior e as extensões `curl`, `gd`, `mbstring` e `pdo_sqlite`. Para a configuração do servidor web, consulte os [requisitos](requirements.md).

## Documentação

| Para quem | Documento | Conteúdo |
| --- | --- | --- |
| Quem usa o quadro | [Como usar](usage.md) | Navegação, pesquisa, desenho, publicação, respostas e edição |
| Quem instala o quadro | [Preparação e instalação](setup.md) | Etapas de instalação, verificações antes de abrir ao público e configurações de operação |
| Quem administra o quadro | [Atualização](update.md) · [Backup](backup.md) | Atualização e migração com preservação dos dados existentes, backup e recuperação |
| Quem teve dificuldades no uso ou na instalação | [Solução de problemas](troubleshooting.md) | Problemas de publicação e instalação e onde consultar os logs |
| Quem cria temas | [Desenvolvimento de temas](themes.md) | Temas simples, herança e autodiagnóstico |
| Quem desenvolve | [Funcionamento interno (em japonês)](../architecture.md) · [Desenvolvimento (em japonês)](../development.md) · [API JSON pública](api.md) | Estrutura interna, desenvolvimento local e testes, especificação da API |

## Sobre as paletas incluídas

`p_PCCS.txt` (PCCS: paleta do sistema de cores do Japan Color Research Institute) foi criada com base no [IROUE, site de informações sobre cores e imagens (em japonês)](https://tee-room.info/color/database.html), e
`p_munsellHVC.txt` (paleta Munsell HV/C) foi criada consultando [Sistema de cores Munsell e valores RGB (em japonês)](http://k-ichikawa.blog.enjoy.jp/etc/HP/js/Munsell/MSL2RGB0.html).

Você pode redistribuí-las e usá-las livremente. Como são apenas sequências de texto, não reivindico direitos autorais, mas escrevê-las deu um certo trabalho; por isso, ao redistribuí-las, agradeço se você incluir meu nome em algum lugar.

## Histórico

O histórico completo de alterações está em [changelog.md (em japonês)](../../changelog.md).
