# Instalação do noReita

[日本語](../setup.md) · [English](../en/setup.md) · [简体中文](../zh-Hans/setup.md) · [繁體中文](../zh-Hant/setup.md) · [한국어](../ko/setup.md) · [Español](../es/setup.md) · Português

Este procedimento é para quem vai instalar um quadro novo. Para um quadro já existente, use o [procedimento de atualização](update.md).

1. Nos [requisitos](requirements.md), confira o PHP 8.2 ou superior, as extensões necessárias, a versão do SQLite e as configurações de bloqueio de acesso.
2. Extraia o arquivo de distribuição da [última versão](https://github.com/sakots/noReita/releases/latest) e envie ao servidor a pasta `noreita/` contida nele. Transfira também os arquivos ocultos `.htaccess`. O arquivo de distribuição já inclui as bibliotecas PHP das quais o noReita depende.
3. Copie `noreita/config.local.example.php` para `config.local.php`. Não altere diretamente o `config.php`, que contém os valores padrão da distribuição. Configure, no mínimo, a senha do administrador e a URL pública terminada em `/`.

```php
<?php
return [
  'admin' => ['password' => 'senha de administrador difícil de adivinhar'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. Abra o quadro e confirme que é possível fazer uma publicação de teste, que você consegue entrar na administração e que [os arquivos e diretórios privados não podem ser obtidos por HTTP](requirements.md).

## Configurações de operação

- **Aplicativos de desenho:** por padrão, são carregados os aplicativos hospedados em [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/). Para mudar o local, altere `paths` em `config.local.php`.
- **Envio de imagens e animações de desenho:** ative ou desative com `features.image_upload` e configure a conversão para WebP com `features.upload_webp`. Os limites das imagens comuns são `limits.upload_kb`, `limits.image_width` e `limits.image_height`; os limites das dimensões após a redução são `limits.upload_resize_width` e `limits.upload_resize_height`. Para animações de desenho, PNGs gerados e a requisição inteira, aplicam-se respectivamente `limits.paint_work_kb`, `limits.paint_image_kb` e `limits.paint_request_kb`.
- **Modo diário:** ao ativar `features.diary_mode`, somente o administrador pode criar novas publicações. Com `features.diary_allow_public_replies`, você escolhe se os usuários comuns podem responder.
- **Tema e cores:** o tema é escolhido em `paths.theme`. No eda, é possível salvar as cores em “Cores do tema”, na administração. Com o eda, que é o padrão, `noreita/theme/eda/theme_settings.db` é criado na primeira inicialização; por isso, o PHP precisa de permissão de escrita no diretório do tema. Bloqueie o acesso HTTP a esse banco de dados; a permissão padrão do arquivo é `0600`.

## Experimentar o ShiPainter NEO

O ShiPainter NEO está em fase beta e vem desativado por padrão. Para testá-lo em um quadro, adicione `'shipainter_neo' => true` a `features` em `config.local.php`. Por padrão, são carregados `s-neo.js` e `s-neo.css` de `https://oekakibbs.moe/apps/sneo/`. Para usar outro local, informe em `paths.shipainter_neo` um diretório terminado em `/`.

No quadro, escolha **ShiPainter NEO**, desenhe e use “Enviar” na ferramenta para seguir ao formulário de publicação do quadro. Publique com um texto e confirme que **ShiPainter NEO** aparece como a ferramenta usada na imagem. Também funciona para respostas com desenho e para continuar um desenho a partir de uma imagem estática. As camadas são salvas como `.npch` no mesmo local da imagem e são restauradas em “Continuar o desenho” (ShiPainterNEO 1.0.0α9 ou posterior). O arquivo inclui também as camadas ocultas, que ficam visíveis para quem o obtiver. Se o total exceder `limits.paint_work_kb`, a ferramenta pergunta se você quer publicar somente a imagem. Se você desenhar com “Gravar animação” ativado, as etapas do desenho também são incluídas no `.npch` e podem ser reproduzidas em “Animação”, na publicação. Os traços apagados no meio do caminho também permanecem nas etapas. Se as etapas sozinhas fizerem o limite ser excedido, a ferramenta pergunta se você quer publicar sem elas.

Se “A partir da animação” estiver disponível ao escolher “Continuar o desenho” em uma publicação do ShiPainter NEO, não será possível trocar de ferramenta. “A partir da animação” mantém as camadas e as etapas anteriores. Se a versão atual conseguir ler essas etapas, será possível desfazer as operações anteriores. Escolher “A partir da imagem” na mesma tela inicia o desenho com uma única imagem, sem camadas nem etapas. Se o desenho tiver camadas, mas não etapas, escolha ShiPainter NEO para manter as camadas.

O painel de paletas (DynamicPalette) da tela de desenho funciona da mesma forma que com o PaintBBS NEO (ShiPainterNEO 1.0.0β15 ou posterior). Permite carregar a paleta escolhida no formulário, substituir, salvar e alterar o brilho das 14 cores, e usar matrizes e gradientes. “FIT” amplia a tela de desenho e o painel de paletas até ocupar toda a janela (ShiPainterNEO 1.0.0β16 ou posterior). O zoom é mantido ao voltar à exibição normal. “TOOL”, exclusivo do PaintBBS NEO, não é exibido.

Se você configurar `security.click_count` ou `security.timer` (`security.continue_click_count` ou `security.continue_timer` ao continuar um desenho), desenhos feitos com poucas operações ou pouco tempo não poderão ser enviados, e a página irá para `security.failure_url` (ShiPainterNEO 1.0.0α20 ou posterior). Se houver um rascunho salvo, reabra a mesma tela de desenho no mesmo navegador para recuperá-lo. `send_header_count` e `send_header_timer` do ShiPainterNEO β2 são configurações separadas que acrescentam a contagem de operações e o tempo aos dados de envio; o noReita não as define.

Depois de colocar o quadro em operação, consulte também o [procedimento de backup](backup.md).
