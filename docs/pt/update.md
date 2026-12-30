# Procedimento de atualização

[日本語](../update.md) · [English](../en/update.md) · [简体中文](../zh-Hans/update.md) · [繁體中文](../zh-Hant/update.md) · [한국어](../ko/update.md) · [Español](../es/update.md) · Português

Como atualizar com segurança para uma nova versão

## O que copiar antes de atualizar e o que não deve ser sobrescrito

- `config.local.php`
- Banco de dados SQLite (arquivos *.db)
- Imagens publicadas
- Miniaturas
- Sessões etc.

Desde a v4, o `config.php` contém os valores padrão da distribuição e é sobrescrito na atualização. Escreva as configurações
próprias da sua instalação somente em `config.local.php`. Os novos itens padrão são incorporados automaticamente a partir do
`config.php` atualizado, e apenas os itens presentes no arquivo local os substituem.

Ao atualizar o programa, envie também o `.htaccess`. Se o seu programa de FTP estiver configurado para não transferir
arquivos ocultos, verifique isso separadamente.

## Atualizar para o main mais recente por SFTP ou FTPS

Do seu próprio computador, você pode atualizar o noReita v4 de um servidor para o estado mais recente do branch `main` do GitHub.
O `main` também contém alterações ainda não lançadas. Sempre faça antes um [backup](backup.md).

No Windows, basta instalar o [Git for Windows](https://gitforwindows.org/).
No macOS e no Linux, são necessários o `git` e um `curl` compatível com o método utilizado (SFTP ou FTPS).
GitHub CLI, PHP e Composer não são necessários.

1. Copie `scripts/.env.example` para `scripts/.env` e informe o protocolo, o nome do servidor, o usuário, a senha e o diretório do servidor que contém o `index.php`.
2. No Windows, dê um duplo clique em `scripts/update-remote.bat`. No macOS e no Linux, execute o seguinte.

```bash
bash scripts/update-remote.sh --dry-run  # apenas verifica a conexão e os arquivos a transferir
bash scripts/update-remote.sh            # responda y à pergunta para atualizar
```

Na primeira conexão por SFTP, a impressão digital do servidor é exibida. Responda `y` somente se ela coincidir
com a publicada pelo seu provedor de hospedagem.

O `config.local.php`, o banco de dados, as imagens publicadas e dados semelhantes não são alterados. O `config.php`, o `.htaccess` e os temas incluídos são sobrescritos.
Arquivos excedentes no servidor não são excluídos. Se a atualização parar no meio, execute o script novamente.
As bibliotecas PHP (`vendor/`) são obtidas da versão mais recente. Enquanto o `composer.lock` do `main` for diferente do dessa versão,
o script para sem transferir nada. Ele não serve para atualizar a partir da v3.

O `.env` contém a senha. Não o publique nem o envie ao servidor.
Para atualizar vários fóruns, use arquivos de configuração separados e indique-os assim: `bash scripts/update-remote.sh ARQUIVO`.

## Envio por SSH para várias instalações

Se os argumentos forem omitidos, a pasta `noreita/` do repositório será usada como origem. Prepare antes o `vendor/` com
`composer install --working-dir=noreita --no-dev --prefer-dist`.
Para transferir a partir do arquivo de distribuição, você pode informar como argumento a pasta `noReita/noreita/` extraída.
O `rsync` é necessário na máquina local e no destino. Crie antes o diretório de destino e
verifique a chave de host SSH, registrando-a em `known_hosts`.

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

A chave usada é `~/.ssh/deploy_key`. Em `board2`, também é possível informar um nome de `Host` de `~/.ssh/config`.
Na primeira execução, o script apenas mostra as alterações. Depois de conferi-las, para transferir de fato, acrescente
`--apply` logo após `upload-ssh.sh`. Arquivos excedentes no destino não são excluídos, e as configurações locais, o banco de dados
e os diretórios padrão de dados de operação não são transferidos. O `.htaccess` e o `config.php` da distribuição são transferidos.
O conteúdo dos arquivos é comparado; portanto, mesmo com tamanho e data de modificação iguais, o arquivo é atualizado se o conteúdo for diferente.

Para omitir os argumentos, salve em `~/.ssh/noreita-upload.txt` o nome do arquivo da chave e os destinos.
A primeira linha válida é o nome do arquivo da chave; as seguintes são os destinos, um por linha.
Linhas vazias e linhas que começam com `#` são ignoradas.
Não escreva o conteúdo da chave privada.

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

A porta é informada para cada destino, com um número de 1 a 65535. Também é possível usar `HOST:/caminho/absoluto/`,
sem a porta. Nesse caso, é usada a porta configurada em `~/.ssh/config` (ou 22, se não houver).

```bash
bash scripts/upload-ssh.sh          # prévia
bash scripts/upload-ssh.sh --apply  # transferência de fato
```

Para usar outro arquivo de configuração e outra origem, informe `--config FILE SOURCE_DIR`.

## Atualização para a v4.14.2

Esta versão corrige um problema que permitia a terceiros editar e excluir publicações sem senha definida.
Atualize o programa também nos sites já existentes. Não é preciso alterar configurações nem migrar o banco de dados manualmente.

Após a atualização, as publicações sem senha não podem mais ser editadas nem excluídas na condição de autor.
Se for necessário, faça essas operações pela administração, depois de entrar como administrador.
A autenticação do autor em publicações com senha e as operações do administrador continuam disponíveis como antes.

Para os detalhes das três correções desta versão, consulte o [histórico de alterações (em japonês)](../../changelog.md).

## Migrar do `config.php` da v3 para a v4

Antes de atualizar, faça backup do `config.php` atual da v3 fora do diretório do quadro e execute a ferramenta de conversão da v4
na máquina local ou em um servidor com linha de comando.

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

Para apenas conferir o resultado antes, use `--dry-run`. O arquivo de origem é executado como PHP confiável.
Confira o `config.local.php` gerado e instale-o junto com `config.php`, `bootstrap.php` e
`config_loader.inc.php` da v4. Arquivos existentes não são sobrescritos sem `--force`.

Ao atualizar pelo Git, se ainda houver o `noreita/config.php` da versão antiga, que não era rastreado, ele entrará em conflito
com o arquivo rastreado da v4. Depois da conversão e do backup, retire o arquivo antigo do local da instalação e só então atualize.

## Versões que exigem script de migração do banco de dados

Para atualizar da v2 para a linha v3, execute antes `plugins/noreita_db2_to_3.php`.

A partir da v3, o banco de dados registra a versão do esquema, e as atualizações necessárias são aplicadas em ordem quando o noReita é iniciado. Quando há atualizações a aplicar, um backup do banco de dados SQLite é criado automaticamente no diretório `backup/` antes do processamento. Por exemplo, a coluna `image_alt`, que guarda a descrição das imagens, também é adicionada automaticamente na inicialização; o administrador do quadro não precisa executar SQL.

- As operações em que ocorrer erro durante a migração são revertidas
- Bancos de dados com esquema mais novo que o do noReita atual não são alterados
- Mesmo com o backup automático, faça um backup manual do site inteiro antes de atualizar

## Verificação de sintaxe e teste de fumaça após a atualização

Os scripts de teste abaixo estão incluídos no repositório do código-fonte. Se você atualizar somente com o arquivo de
distribuição, verifique após a atualização a exibição, a publicação, a edição e a exclusão no quadro, além dos recursos de desenho em uso.

Execute `scripts/lint-php.sh` e `scripts/smoke-test.sh`.

Primeiro, instale as bibliotecas dependentes do Composer de acordo com o `composer.lock`.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

No ambiente com as bibliotecas dependentes instaladas, execute também o teste de integração HTTP de publicação, pesquisa e exclusão.

```bash
scripts/integration-test.sh
```

Esse teste usa um diretório temporário e um banco de dados SQLite temporário e não altera o `config.local.php` nem o banco de dados do quadro instalado.

Após a atualização, acesse também `noreita/errorlog/`, `noreita/auditlog/` e `noreita/tmp/` pelo navegador e confirme que o resultado é 403.
Para investigar erros do PHP, consulte o [procedimento de investigação de erros](errors.md).

No GitHub Actions, cada job do PHP 8.2, 8.3, 8.4 e 8.5 instala as bibliotecas dependentes uma única vez e executa a verificação de sintaxe do PHP, o teste de fumaça e o teste de integração HTTP. O diagnóstico das traduções e dos temas e a auditoria das dependências do Composer são executados no job do PHP 8.5.

## Como voltar à versão anterior em caso de problemas

Baixe a versão antiga nas versões publicadas no GitHub.
O que não deve ser sobrescrito é o mesmo que foi indicado acima.
