# Criação de temas do noReita

[日本語](../themes.md) · [English](../en/themes.md) · [简体中文](../zh-Hans/themes.md) · [繁體中文](../zh-Hant/themes.md) · [한국어](../ko/themes.md) · [Español](../es/themes.md) · Português

A partir do noReita v4.2, recomendamos os temas simples, que indicam um tema existente como pai.
O único arquivo obrigatório em um tema simples é o `theme.php`. Para mudar também as cores, adicione o arquivo opcional
`theme.css`.

## Tema mínimo

Por exemplo, para criar `mytheme` com a estrutura mínima, coloque somente o `theme.php`, como a seguir.
Se você começar copiando `noreita/theme/starter/` e não for mudar as cores, pode excluir o
`theme.css` incluído.

```text
noreita/theme/mytheme/
└── theme.php
```

O `theme.php` funciona apenas com a indicação do tema pai. `name` e `version` podem ser omitidos;
nesse caso, são usados respectivamente o nome do diretório e `1.0.0`.

```php
<?php
return [
  'extends' => 'eda',
];
```

Para defini-los explicitamente, faça como a seguir. Em `extends`, informe o nome do diretório do tema
a ser herdado, como `eda` ou `monoreita`.

```php
<?php
return [
  'name' => 'My Theme',
  'version' => '1.0.0',
  'extends' => 'eda',
];
```

O tema é ativado quando você altera `paths.theme` em `config.local.php` para o nome do diretório criado.

```php
'paths' => [
  'theme' => 'mytheme',
],
```

## Cuidados de segurança

O `theme.php` não é um arquivo de dados de configuração, e sim código PHP executado com as mesmas permissões do próprio noReita.
Instale somente temas cuja origem e cujo conteúdo sejam confiáveis. Um tema pode acessar as configurações,
o banco de dados, os arquivos etc. e também alterar cabeçalhos HTTP e cookies.

Escreva no `theme.php` somente o código que retorna o array, sem efeitos colaterais como `echo`, HTML, BOM, espaços fora das tags PHP,
`header()`, `setcookie()` ou operações de sessão. Se houver saída durante o carregamento,
os cabeçalhos de segurança, os cookies e os redirecionamentos que o noReita envia depois
podem deixar de funcionar devido a `headers already sent`.

## Alterar também o CSS

Se você adicionar o arquivo opcional `theme.css` ao diretório do tema, ele será carregado automaticamente depois do CSS do tema pai
e do CSS específico de páginas como a administração e os aplicativos de desenho.
Escreva somente as regras que deseja alterar.
Um identificador de cache é gerado automaticamente a partir do conteúdo; não é preciso mudar a versão a cada edição do CSS.

```css
body {
  background: #f5f5f5;
}

a {
  color: #004488;
}
```

Temas simples também podem herdar uns dos outros. Se a herança for circular, se o pai não existir
ou se houver 9 níveis ou mais, o noReita não é iniciado, por segurança.

## Alterar somente parte dos templates

Se você colocar um template com o mesmo caminho relativo e o mesmo nome de arquivo do tema pai, somente esse arquivo terá prioridade.
Os demais templates e componentes são carregados do pai.

Por exemplo, para alterar somente o componente de tópico do eda, copie o
`components/eda_thread.twig` do pai para o local a seguir e edite-o.

```text
noreita/theme/mytheme/components/eda_thread.twig
```

Temas que têm o eda como pai usam automaticamente o Twig; os que têm o monoreita como pai, o BladeOne.
Não é necessário repetir no tema filho o mecanismo de templates nem a lista de todos os templates.

Para referenciar em um template imagens próprias do tema filho, entre outros arquivos, use `theme_active_dir`.
O `theme_dir` tradicional, que referencia os assets padrão do tema pai, é o nome do diretório do tema pai.

```twig
<img src="theme/{{ theme_active_dir }}/images/logo.png" alt="">
```

## Autodiagnóstico

A verificação de temas é somente leitura. Execute-a no ambiente local.

```sh
php plugins/check-theme.php --root=noreita --theme=mytheme
php plugins/check-theme.php --root=noreita --theme=mytheme --json
```

São verificados o manifesto do tema pai, os templates e assets obrigatórios, a sintaxe Twig/BladeOne do tema filho,
as referências a componentes e o `theme.css`, se houver. No caso do BladeOne, também é analisada a sintaxe do PHP
compilado. O código de saída é 1 se houver erros e
2 se o próprio diagnóstico falhar.

## Compatibilidade com o formato tradicional

O eda e o monoreita são temas completos, com `theme_conf.php` e `theme_manifest.php`.
Ao desenvolver um novo tema completo, você pode descrever nesses arquivos o mecanismo de templates, os nomes dos templates de todas as telas,
os assets obrigatórios e as versões compatíveis.

Os temas completos existentes continuam funcionando na v4.2 sem alterações. Para mudanças comuns de cores ou alterações parciais de layout,
use um tema simples em vez de duplicar um tema completo.

O `.htaccess` da raiz bloqueia o acesso HTTP direto a `theme.php`, `theme_conf.php`, `theme_manifest.php` e aos templates
Twig e BladeOne. Não é preciso criar um `.htaccess` para cada tema simples.
O `.htaccess` não funciona no nginx; por isso, siga o documento `requirements.md` e adicione as mesmas regras de bloqueio
à configuração do servidor.
