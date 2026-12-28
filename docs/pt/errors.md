# Procedimento de investigação de erros

[日本語](../errors.md) · [English](../en/errors.md) · [简体中文](../zh-Hans/errors.md) · [繁體中文](../zh-Hant/errors.md) · [한국어](../ko/errors.md) · [Español](../es/errors.md) · Português

O noReita não exibe nas telas de produção os caminhos internos do PHP, as mensagens de exceção nem os rastreamentos de pilha. Quando ocorre um erro interno, o usuário vê a data da ocorrência e um ID para consulta.

```text
Ocorreu um erro interno. Data: 20260728 / Informe ao administrador o ID do erro: 20260728123456-a1b2c3d4
```

## Onde o responsável pela instalação deve verificar

Verifique o log a seguir com um programa de FTP, o gerenciador de arquivos do servidor ou SSH.

```text
noreita/errorlog/error-YYYYMMDD.log
```

Se você puder entrar como administrador, também é possível consultá-lo em `[Log de erros]`, na administração. É possível filtrar por data, tipo de registro e HTTP 4xx/5xx, e são exibidos os 100 registros mais recentes do dia. Os arquivos de log em si continuam sem exposição por HTTP.

As mudanças de estado concluídas com sucesso na administração são registradas como `admin-audit` no seguinte log de auditoria, independente do log de erros.

```text
noreita/auditlog/audit-YYYYMMDD.log
```

Também é possível consultá-lo em `[Log de auditoria]`, na administração. São registrados apenas o tipo de operação e a quantidade, para login e logout, edição, exclusão, ocultação e reexibição de publicações, configurações do tema e exclusão e limpeza de imagens temporárias. Não são registrados números de publicação, nomes de imagem, senhas, endereços IP nem valores das configurações do tema. Os registros `admin-audit` gravados em `errorlog/` antes da atualização não são movidos e podem ser consultados na tela do log de erros, como antes.

Quando um arquivo atinge 5 MiB, o valor padrão, ocorre a rotação em ordem a partir de `error-YYYYMMDD.1.log`.
Por padrão, há no máximo 5 arquivos por dia; atingido o limite, o log do noReita não cresce mais e um resumo é enviado
ao log de erros padrão do PHP da hospedagem.

O log contém um JSON por linha, um para cada registro. Em cada linha, `date` (`YYYYMMDD`), fácil de pesquisar, e
`error_id` são gravados como itens separados. Primeiro, restrinja os arquivos ou as linhas do log pela data e
depois procure o `error_id` informado pelo usuário. O registro contém ainda a data e hora da ocorrência, a versão do PHP,
o caminho da requisição, o tipo da exceção, o arquivo interno e o número da linha e o rastreamento de pilha.

```json
{"timestamp":"2026-07-28T12:34:56+09:00","date":"20260728","error_id":"20260728123456-a1b2c3d4"}
```

```bash
grep '20260728123456-a1b2c3d4' noreita/errorlog/error-20260728.log
```

Os dados POST, os cookies e a sessão inteira não são registrados. Valores secretos que podem ser identificados durante a execução, como a senha do administrador, o token CSRF e o token do Misskey, são substituídos por `[REDACTED]`. No entanto, nem sempre é possível identificar por completo informações que o texto de uma publicação ou um plugin próprio tenha inserido em mensagens de exceção; por isso, não cole o log inteiro em locais públicos.

## Se o log não for criado

- Verifique se o PHP pode gravar em `errorlog/`. As permissões da configuração inicial são `0700` para o diretório e `0600` para os arquivos de log.
- Verifique se `errorlog/.htaccess` foi enviado.
- No caso do log de auditoria, verifique da mesma forma a permissão de escrita de `auditlog/` e o `auditlog/.htaccess`.
- Se a gravação falhar, um resumo é enviado ao log de erros padrão do PHP da hospedagem.
- Erros de sintaxe no próprio `.htaccess`, erros anteriores à inicialização do PHP e a ausência de `error_handler.inc.php` não podem ser registrados no log do aplicativo. Nesses casos, verifique o log de erros no painel do servidor.

O normal é receber 403 ao acessar `errorlog/` ou `auditlog/` pelo navegador. Não remova o bloqueio de acesso para consultar os logs.

## Verificação de Warnings

Warnings e Notices que não impedem a continuação do processamento não são exibidos nas telas públicas, e sim registrados no log. Nesse caso, a tela não mostra um ID do erro; use a data e hora da ocorrência e a operação realizada como pistas para procurar no log do horário correspondente.

Os erros da API de salvamento de desenhos e do callback do Misskey também são registrados no mesmo `errorlog/`. As respostas 4xx trazem um texto de erro curto que mantém a compatibilidade com cada aplicativo; as 5xx não expõem caminhos internos, detalhes do cURL nem o conteúdo das respostas da API do Misskey e retornam o mesmo ID para consulta com data usado nas telas normais.

Os logs são limpos de forma probabilística durante os acessos; por padrão, os que têm mais de 30 dias desde a última atualização são excluídos,
no máximo 20 por vez. Os logs do dia, os que estão sendo gravados e os arquivos que não seguem a regra de nomenclatura não são excluídos.

O período de retenção, o tamanho de cada arquivo e o número de arquivos por dia podem ser alterados em `config.local.php`. O log de auditoria é configurado separadamente em `audit_log` e, por padrão, é mantido por 365 dias.

Os intervalos permitidos são os mesmos para `error_log` e `audit_log`: `retention_days` vai de 1 a 3.650 dias,
`max_bytes`, de 65.536 a 104.857.600 bytes, e `max_files_per_day`, de 1 a 100.
Valores fora do intervalo causam erro de configuração na inicialização. Antes, alguns valores fora do intervalo eram corrigidos automaticamente ao gravar.
Se você tiver configurações nessa situação, altere-as para valores dentro do intervalo antes de atualizar.

```php
<?php
return [
  'error_log' => [
    'retention_days' => 30,
    'max_bytes' => 5242880,
    'max_files_per_day' => 5,
  ],
];
```

```php
<?php
return [
  'audit_log' => [
    'retention_days' => 365,
    'max_bytes' => 5242880,
    'max_files_per_day' => 5,
  ],
];
```
