# Procedimento de backup e restauração

[日本語](../backup.md) · [English](../en/backup.md) · [简体中文](../zh-Hans/backup.md) · [繁體中文](../zh-Hant/backup.md) · [한국어](../ko/backup.md) · [Español](../es/backup.md) · Português

## Para falhas e exclusões acidentais

Salve juntos, no mínimo, os itens a seguir.

- `config.local.php`
- O arquivo do banco de dados SQLite, como `reita.db`
- Os diretórios `img/` e `thumbnail/`
- Se necessário, os locais em que são salvos as animações de desenho, os PSDs etc.

Se você copiar apenas o arquivo do banco de dados SQLite com o sistema em funcionamento, os dados mais recentes podem não ser incluídos quando o WAL está em uso. Por isso, é necessário copiá-lo com o quadro parado ou usar o recurso de backup do SQLite.

## Backup automático na migração do banco de dados

A partir da v3.5, um backup consistente do SQLite é criado automaticamente no diretório `backup/` antes da atualização do esquema do banco de dados. O nome do arquivo contém a versão do esquema anterior à atualização e a data e hora.

O backup automático abrange somente o banco de dados. Ele não inclui o `config.local.php` nem as imagens publicadas e, portanto, não substitui o backup normal. Para restaurar, pare a operação, mova o banco de dados atual para outro local e coloque o arquivo de backup de volta com o nome de banco de dados definido em `database.name` no `config.local.php`.

## Cópia temporária na exclusão de publicações

Ao excluir uma publicação com imagem, as imagens, animações e miniaturas associadas e um manifesto para restauração são movidos temporariamente para `backup/delete-staging/` antes da atualização do banco de dados. Se a exclusão no banco de dados falhar, os arquivos são restaurados automaticamente ao local original; se for bem-sucedida, os arquivos temporários são excluídos.

Se o processamento for interrompido pelo encerramento forçado do processo PHP ou por uma queda do servidor, a recuperação é automática na próxima inicialização. Se a publicação registrada no manifesto ainda estiver no banco de dados, os arquivos associados voltam para `img/`; se já tiver sido excluída, a exclusão dos arquivos movidos é concluída. Se outra requisição estiver executando a exclusão, o bloqueio é verificado e esses dados ficam fora da recuperação.

Normalmente, não sobram arquivos nesse diretório. Se houver diretórios `delete-*` restantes após uma falha, não os exclua de imediato: verifique antes o estado do banco de dados e de `img/`. Mantenha também o bloqueio de acesso HTTP a todo o `backup/`.

Os dados cuja recuperação não pode ser decidida, por exemplo por manifesto corrompido ou ausente ou por arquivos não listados nele,
não são excluídos, e sim isolados em `backup/delete-quarantine/`. O motivo do isolamento e a data e hora da detecção são registrados no
`quarantine.json` de cada diretório. Por padrão, os dados isolados são mantidos por 30 dias e depois excluídos na inicialização, no máximo
10 por vez. Os que contêm diretórios aninhados ou links simbólicos e os que não seguem a regra de
nomenclatura não são excluídos automaticamente.
