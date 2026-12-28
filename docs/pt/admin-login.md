# Desbloqueio do login do administrador

[日本語](../admin-login.md) · [English](../en/admin-login.md) · [简体中文](../zh-Hans/admin-login.md) · [繁體中文](../zh-Hant/admin-login.md) · [한국어](../ko/admin-login.md) · [Español](../es/admin-login.md) · Português

A autorização para compartilhar publicações no Misskey obtida como administrador e os dados aguardando envio perdem a validade ao sair, quando a sessão de administrador expira ou quando a senha do administrador é alterada. Mesmo depois de entrar novamente, obtenha outra vez a autorização para a publicação. A autorização obtida com a senha do autor não perde a validade quando o administrador sai.

Na integração com o Misskey, ao voltar da autenticação externa e imediatamente antes de enviar a imagem e a nota, são verificados no banco de dados a existência da publicação, a autorização, o nome da imagem e o conteúdo da publicação no momento da autorização. Se durante a espera a publicação for excluída, a imagem for substituída ou houver alterações na visibilidade, no NSFW, no texto etc., o envio é cancelado e é preciso obter novamente a autorização para a publicação. Publicações ocultas também podem ser compartilhadas, desde que não tenham mudado desde a autorização do autor ou do administrador.

Se a senha do administrador for digitada incorretamente certo número de vezes, o login do administrador a partir do mesmo IP de origem é recusado temporariamente. Durante o bloqueio, são retornados HTTP 429 e o cabeçalho `Retry-After`.

## Procedimento normal de desbloqueio

Aguarde o tempo exibido na tela, ou os segundos indicados no cabeçalho `Retry-After`, e entre com a senha correta do administrador. Na configuração inicial, o tempo de recusa é de 15 minutos.

O tempo de recusa é definido em segundos em `admin.login.lockout`, no `config.local.php`. Digitar a senha correta do administrador durante o bloqueio não o remove.

## Se for necessário desbloquear imediatamente

Com um programa de FTP ou o gerenciador de arquivos do servidor, exclua somente os seguintes arquivos.

```text
noreita/session/admin-login-*.json
```

Se você tiver acesso por SSH, pode executar o seguinte no diretório de instalação do noReita.

```bash
find noreita/session -maxdepth 1 -type f -name 'admin-login-*.json' -delete
```

Os nomes dos arquivos de registro usam um HMAC do IP de origem; não é possível identificar o IP pelo nome do arquivo. Essa operação apaga os registros de falha de login de todos os IPs de origem.

Não exclua os seguintes arquivos.

- `noreita/session/.htaccess`
- Arquivos de sessão do PHP, como `noreita/session/sess_*`
- `config.local.php`

Depois da exclusão, reabra a tela de login do administrador e entre com a senha correta. Os registros de tentativas excluídos são recriados automaticamente na próxima falha de login.

## Se o bloqueio se repetir

- Verifique se o navegador ou o gerenciador de senhas não tem salva uma senha antiga do administrador.
- Verifique `admin.password` em `config.local.php`.
- Se a senha do administrador for alterada, as sessões de administrador existentes são invalidadas.
- Se continuarem ocorrendo tentativas que você não reconhece, não desative o limite de tentativas; verifique também o log de acesso do servidor.

Alterar `admin.login.max_failures`, `admin.login.window` e `admin.login.lockout` para valores extremamente pequenos reduz a resistência a ataques de força bruta.
