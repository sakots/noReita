# Solução de problemas

[日本語](../troubleshooting.md) · [English](../en/troubleshooting.md) · [简体中文](../zh-Hans/troubleshooting.md) · [繁體中文](../zh-Hant/troubleshooting.md) · [한국어](../ko/troubleshooting.md) · [Español](../es/troubleshooting.md) · Português

## Para quem usa o quadro

| Sintoma | O que verificar |
| --- | --- |
| O desenho salvo não aparece na lista | Salvar na ferramenta não basta para publicar. Abra o formulário de publicação em “Desenhos não publicados” e clique em “Publicar”. |
| Não é possível anexar | Verifique se o envio está ativado no quadro e quais são os formatos aceitos e os limites de tamanho e dimensões exibidos na tela. No caso de animações, não feche a página até que a conversão e a publicação terminem. |
| O formulário de resposta não aparece | Dependendo das configurações do quadro e do prazo para respostas, elas podem não ser aceitas. |
| Não é possível editar ou excluir | Verifique o número da publicação e a senha definida ao publicar. Se não souber a senha, fale com o administrador. |
| Foi exibido um ID do erro para consulta | Informe ao administrador o ID do erro, o horário em que ocorreu e o que você fez imediatamente antes. Não envie a senha. |

## Para quem instala e administra o quadro

- **O quadro não abre logo após a instalação:** consulte o [procedimento de instalação](setup.md) e os [requisitos](requirements.md). Verifique se faltou enviar algum arquivo, as extensões do PHP e as permissões dos diretórios de execução.
- **Aparece um erro de configuração:** verifique o `config.local.php`. Se precisar de detalhes, copie `debug.local.example.php` para `debug.local.php`, ative o diagnóstico e permita somente o IP de onde você fará a investigação. Impeça que o arquivo de diagnóstico seja obtido por HTTP e desative-o ou exclua-o após a investigação.
- **O login do administrador foi limitado:** consulte o [procedimento de desbloqueio do login do administrador](admin-login.md).
- **Foi exibido um ID do erro para consulta:** siga o [procedimento de investigação de erros](errors.md) para verificar, no log privado, o registro correspondente ao ID.
- **Não funciona após a atualização:** consulte [atualização e retorno à versão anterior](update.md). Não sobrescreva as configurações, o banco de dados de publicações nem as imagens com os arquivos da distribuição.
