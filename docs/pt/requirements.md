# Requisitos

[日本語](../requirements.md) · [English](../en/requirements.md) · [简体中文](../zh-Hans/requirements.md) · [繁體中文](../zh-Hant/requirements.md) · [한국어](../ko/requirements.md) · [Español](../es/requirements.md) · Português

Condições do servidor para o funcionamento do noReita

## Versões do PHP compatíveis

- PHP 8.2 ou superior (o PHP 8.1 não é compatível)
- Aplique ao próprio PHP as atualizações de segurança mais recentes do fornecedor. Atender aos requisitos de funcionamento não basta para estar protegido contra vulnerabilidades.

## Extensões obrigatórias

- curl, gd, mbstring, pdo_sqlite
- O SQLite usado pelo `pdo_sqlite` deve ser 3.25.0 ou superior (necessário para obter as respostas na lista normal)
- (Provavelmente já estão instaladas em muitas hospedagens compartilhadas)

Os formatos exibidos no envio de imagens se limitam aos que a GD realmente consegue ler.
Para aceitar AVIF, a GD precisa ter suporte à leitura de AVIF (`imagecreatefromavif()`).
Em servidores sem suporte a AVIF, o formato é removido das opções do formulário e, mesmo que seja enviado, é recusado antes de ser salvo.

## Bibliotecas dependentes do Composer

O Twig v3.32.1 ou posterior e o BladeOne v5.0 ou posterior são gerenciados pelo Composer. O tema padrão `eda` usa o Twig; por isso, é necessário o `vendor/` com o Twig. O tema `monoreita` usa o BladeOne. Para instalar ou desenvolver a partir do código-fonte, execute antes:

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

Se você usar o pacote de distribuição que já inclui `vendor/`, não é preciso executar o Composer na hospedagem.

Os templates Twig (`*.twig`) não são executados diretamente como PHP; o noReita os carrega somente por meio do Twig. Para que o código-fonte dos templates não possa ser obtido diretamente pelo servidor web, mantenha ativo o `.htaccess` incluído, no Apache, ou aplique as configurações de bloqueio de acesso deste documento, no nginx.

## Configurações necessárias no Apache

Pressupõe-se um servidor Apache, ou compatível com Apache, em que o `.htaccess` esteja habilitado.

O `.htaccess` da raiz bloqueia o acesso HTTP a `config.php` e `config.local.php`, bem como a nomes de backup de configuração que começam com `config`, como `config.local.php.bak`, `config.php.old` e `config.local.php~`, aos arquivos PHP de configuração de temas, aos templates Twig e BladeOne, ao banco de dados, aos logs e aos metadados. Os códigos-fonte dos temas também são bloqueados, inclusive com sufixos precedidos de ponto, como `.bak` e `.old`, e com `~` no final. `noreita/session/.htaccess`, `noreita/cache/.htaccess`, `noreita/backup/.htaccess`, `noreita/errorlog/.htaccess`, `noreita/auditlog/.htaccess` e `noreita/tmp/.htaccess` bloqueiam por completo seus respectivos diretórios. As imagens ainda não publicadas em `tmp/` são exibidas somente por meio de `index.php?mode=temporary_image`, que verifica a autorização. Todos esses arquivos contêm tanto `Require all denied`, do Apache 2.4 ou posterior, quanto `Deny from all`, compatível com o Apache 2.2.

Alguns programas de FTP não exibem nem transferem arquivos cujo nome começa com `.`. Depois do envio, confirme que existe um `.htaccess` na raiz e em cada um destes diretórios: `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/` e `tmp/`. Não os exclua nem mova apenas os arquivos privados para outro diretório público.

Em servidores que proíbem o `.htaccess`, é necessário bloquear o acesso aos arquivos de configuração, ao banco de dados, a `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/` e `tmp/` pelo painel do servidor ou pela configuração do próprio Apache. Em especial, as imagens temporárias de `tmp/` não podem ser expostas diretamente ao público.

## IP de origem por meio de proxy reverso

Por padrão, somente o `REMOTE_ADDR` definido pelo servidor web é usado para determinar o IP de origem; `X-Forwarded-For` e `Client-IP`, que podem ser enviados pelo usuário, não são considerados confiáveis. Em hospedagens compartilhadas comuns, não é preciso alterar essa configuração.

Somente se você mesmo configurar uma CDN ou um proxy reverso, de modo que o `REMOTE_ADDR` visto pelo servidor web seja sempre esse proxy, informe em `config.local.php` o IP ou o CIDR do proxy mais próximo. Não informe intervalos de IP dos usuários.

```php
'security' => [
  'trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48'],
],
```

O `X-Forwarded-For` é verificado da direita para a esquerda somente quando a conexão vem de um proxy confiável, e o primeiro IP situado antes do grupo de proxies confiáveis é tratado como a origem. Se houver um único valor inválido, o cabeçalho inteiro é ignorado. O `Client-IP`, que não é padronizado, nunca é usado, independentemente da configuração.

## Proteção do banco de dados, das configurações e dos códigos-fonte de temas no nginx

O nginx não usa o `.htaccess`. É necessário configurar no próprio nginx o bloqueio de acesso a `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, `tmp/`, ao banco de dados, a `config.php`, a `config.local.php` e aos nomes de backup deste.

Quanto aos temas, impeça também que `theme.php`, `theme_conf.php`, `theme_manifest.php`, `*.twig`,
`*.blade.php` e suas variantes com `.bak`, `.old`, `~` no final etc. sejam obtidos diretamente.
Por exemplo, coloque a regra a seguir antes da
`location` usada normalmente para executar PHP. Restrinja os caminhos de acordo com o local da instalação.

```nginx
location ~* /(?:theme(?:_conf|_manifest)?\.php|[^/]+\.(?:twig|blade\.php))(?:\.[^/]+|~)?$ {
    deny all;
}
```

## Permissões de escrita necessárias

Na configuração inicial, os arquivos de imagem e animação entregues ao navegador recebem `0644` e os diretórios públicos, `0755`. Pressupõe-se uma hospedagem compartilhada comum, em que o PHP é executado com as permissões do usuário que fez a instalação.

No Windows, os valores numéricos de `chmod()` e `fileperms()` não representam com exatidão as permissões POSIX; por isso, o noReita não verifica se os modos numéricos coincidem. Em vez disso, verifica se os diretórios necessários e o banco de dados podem ser lidos e gravados. Controle a exposição com o controle de acesso do servidor web utilizado e com as ACLs do Windows.

`session/`, `cache/`, `backup/`, `errorlog/` e `auditlog/` são mantidos com `0700`; o banco de dados, os logs e os backups do banco de dados, com `0600`. Não os altere para `0777` ou `0666`.

Os arquivos de sessão do PHP em `session/` são excluídos de forma probabilística durante os acessos quando passa o tempo de `security.session_file_lifetime` desde a última atualização. O tempo de retenção padrão é de 24 horas, e sessões em uso ou bloqueadas não são excluídas.

Se não for possível gravar devido ao modo de execução específico do servidor, ajuste `permissions.public_directory` e outras opções dentro do que o provedor indicar. Configurações que permitam a escrita pelo grupo ou por outros usuários são recusadas pela inicialização como inseguras.

Não é necessário permitir que o PHP grave em todo o diretório raiz do noReita. Conceda permissão de escrita somente ao banco de dados e aos diretórios de execução citados acima. O `chmod()` só é tentado quando as permissões existentes diferem do valor configurado. Mesmo que a hospedagem proíba o `chmod()`, a inicialização prossegue se as permissões atuais forem mais restritas que o valor configurado e o PHP puder ler e gravar. Se houver permissões que não constam do valor configurado e não for possível garantir a segurança, a inicialização é recusada.

Os valores `0606` e `0707` que existiam no `config.php` da v3.7.0 e anteriores foram abolidos, por não serem valores iniciais seguros. Ao migrar da v3, use `scripts/migrate-config-v3.php`.

## Referência para os limites de envio e de memória do PHP

A API de salvamento de desenhos aceita, por padrão, imagens PNG de até 10 MiB, dados de trabalho como animações e PSD de até 20 MiB e requisições multipart de até 32 MiB no total. Os limites podem ser ajustados, até o máximo de 32 MiB, nos seguintes itens de `config.local.php`.

```php
'limits' => [
  'paint_image_kb' => 10240,
  'paint_work_kb' => 20480,
  'paint_request_kb' => 32768,
],
```

O aplicativo verifica em etapas o `Content-Length`, o tamanho real dos arquivos interpretados pelo PHP, o total somado aos dados POST e a largura e a altura do PNG; se algum limite for excedido, retorna HTTP 413. O `.htaccess` da raiz também define `LimitRequestBody 33554432`; assim, no Apache, requisições acima de 32 MiB são recusadas antes que o PHP extraia os dados multipart para arquivos temporários.

No PHP, use como referência `upload_max_filesize = 20M` ou mais e `post_max_size = 32M` ou mais. Se os valores do PHP forem menores, eles serão os limites efetivos. No nginx, o `.htaccess` não tem efeito; por isso, configure `client_max_body_size 32m;` como limite equivalente.

Defina o limite de memória do servidor considerando também o espaço que a GD usa para descompactar o PNG. Além da largura e da altura máximas configuradas para a tela de desenho, a API de salvamento recusa PNGs com mais de 20 milhões de pixels.
