# API JSON pública (api.php)

[日本語](../api.md) · [English](../en/api.md) · [简体中文](../zh-Hans/api.md) · [繁體中文](../zh-Hant/api.md) · [한국어](../ko/api.md) · [Español](../es/api.md) · Português

`noreita/api.php` é uma API para obter as publicações públicas a partir de clientes como os feitos em React.
Não é possível publicar, editar nem excluir. A versão da API pode ser verificada em `api_version: "v1"`, nas respostas bem-sucedidas.

## Como conectar

Se o quadro estiver instalado em `https://bbs.example.com/noreita/`, a URL da API é a seguinte.

```text
https://bbs.example.com/noreita/api.php
```

- O único método HTTP aceito é `GET`. Os parâmetros são informados na query string.
- A resposta normal é `application/json; charset=UTF-8`.
- Não é necessária autenticação nem chave de API, e nenhuma sessão de usuário é iniciada.
- O aplicativo não envia cabeçalhos de permissão de CORS. Para uso a partir do navegador, pressupõe-se a mesma origem.

```bash
curl 'https://bbs.example.com/noreita/api.php?mode=threads&per_page=10'
```

## Modos

| `mode` | Conteúdo | Parâmetros obrigatórios específicos |
| --- | --- | --- |
| `threads` (quando omitido) | Lista das publicações iniciais dos tópicos públicos. Não inclui respostas | Nenhum |
| `thread` | Publicação inicial de um tópico público e lista das respostas públicas | `id`: número da publicação inicial |
| `catalog` | Lista das publicações públicas com imagem. Inclui respostas com imagem | Nenhum |
| `search` | Pesquisa as publicações públicas | Nenhum |

`threads` é ordenado por `tree` decrescente e `catalog`, por `age` e `tree` decrescentes.
As respostas de `thread` são ordenadas por `comid` crescente. A ordenação não se baseia apenas na data e hora da publicação.

```text
api.php?mode=threads&page=1&per_page=10
api.php?mode=thread&id=123
api.php?mode=catalog&page=2&per_page=20
api.php?mode=search&q=paisagem&target=comment&image=with
```

Se o número de uma resposta for passado a `thread`, ele não é convertido no tópico de origem, e o resultado é 404.
O parâmetro usado por esta API para a consulta é `id`, diferente do `?resno=123` usado para compartilhar a página.

## Paginação

Disponível em `threads`, `catalog` e `search`. `thread` retorna todas as respostas juntas, sem paginação.

| Parâmetro | Conteúdo | Valor padrão |
| --- | --- | --- |
| `page` | Número da página, a partir de 1 | `1` |
| `per_page` | Quantidade por página. Valores acima de 100 são corrigidos para 100 | Em `threads`, `board.page_size`; nos demais, `board.catalog_size` (máximo de 100) |

Nos parâmetros inteiros, não são aceitos `0`, números negativos, decimais nem strings com zeros à esquerda.
Um `page` maior que a última página é corrigido para a última página.
Mesmo quando há 0 resultados, `page` e `total_pages` são `1`, e `items` é um array vazio.

## Parâmetros de pesquisa

Em `mode=search`, além da paginação, é possível definir as seguintes condições.

| Parâmetro | Opções e conteúdo | Valor padrão |
| --- | --- | --- |
| `q` | Termo de pesquisa. Máximo de 100 caracteres, sem contar os espaços no início e no fim | String vazia |
| `search` | Parâmetro alternativo quando `q` é omitido | String vazia |
| `target` | `author` (nome do autor), `subject` (assunto), `comment` (texto), `all` | `author` |
| `match` | `exact` (correspondência exata), `partial` (correspondência parcial) | `partial` |
| `post_type` | `all`, `thread`, `reply` | `all` |
| `image` | `any`, `with` (com imagem), `without` (sem imagem) | `any` |
| `nsfw` | `any`, `safe`, `nsfw` | `any` |
| `sort` | `newest` (`age` e `tree` decrescentes), `oldest` (os mesmos, crescentes) | `newest` |

Valores fora das opções são substituídos pelo valor padrão do respectivo item.
O tamanho do termo de pesquisa é medido em caracteres UTF-8; se ele passar de 100 caracteres, sem contar os espaços no início e no fim, é retornado 400 com `invalid_request`. O mesmo limite se aplica a `search`.
O campo `criteria` da resposta contém as condições realmente usadas. A chave do termo de pesquisa é `query`, e não `q`.

## Resposta

Exemplo dos modos de lista (`threads`, `catalog` e `search`). As URLs e o conteúdo das publicações são dados fictícios para fins de explicação.

```json
{
  "api_version": "v1",
  "mode": "threads",
  "items": [
    {
      "id": 123,
      "thread_id": 123,
      "post_type": "thread",
      "author": "Autor",
      "subject": "Paisagem",
      "comment": "Fiz este desenho.",
      "url": "https://bbs.example.com/noreita/index.php?resno=123",
      "created_at": "2026-09-06 12:00:00",
      "modified_at": "2026-09-06 12:00:00",
      "sodane": 0,
      "image": {
        "url": "https://bbs.example.com/noreita/img/example.png",
        "thumbnail_url": "https://bbs.example.com/noreita/img/example_thumb.webp",
        "alt": "Ilustração do mar ao entardecer",
        "width": 640,
        "height": 480,
        "nsfw": false
      }
    }
  ],
  "pagination": {
    "page": 1,
    "per_page": 10,
    "total": 1,
    "total_pages": 1
  }
}
```

Em `mode=thread`, no lugar de `items` e `pagination`, são retornados `thread` (objeto da publicação inicial) e
`replies` (array de respostas). A estrutura de cada publicação é a mesma dos modos de lista.

### Observações sobre os dados das publicações

- `id` é o número da publicação e `thread_id`, o número da publicação inicial à qual ela pertence. A `url` das respostas também é a URL do tópico de origem.
- `author`, `subject` e `comment` são strings. O texto não é convertido em links nem em HTML.
  Ao exibi-los, use a renderização normal de strings do React ou `textContent`; não os insira diretamente como HTML.
- `created_at` e `modified_at` são strings de data e hora do banco de dados. Não estão no formato ISO 8601 com deslocamento de fuso horário.
- `image` é `null` quando não há imagem. `width` e `height` são as dimensões da imagem original em pixels.
- `thumbnail_url` recorre à URL da imagem original quando não há miniatura registrada.
- `alt` é a descrição da imagem informada pelo autor. Mesmo quando a descrição está vazia, o campo traz como string um texto alternativo criado a partir do nome do autor e do assunto. Clientes que exibem a imagem devem passar esse valor ao atributo `alt` do elemento `img`.
- Mesmo em imagens NSFW, `image.url` contém a URL da imagem original. Diferentemente do OGP, a API em si não oculta a URL em tamanho original.
  O cliente deve verificar `image.nsfw` e controlar a exibição.
- Campos internos, como o hash da senha, o host de origem e o endereço de e-mail, não são retornados.
- As respostas só são retornadas quando tanto a própria resposta quanto o tópico de origem são públicos. Respostas cuja publicação inicial não existe também são excluídas.

## Erros

| Status HTTP | `error.code` | Principais causas |
| --- | --- | --- |
| 400 | `invalid_request` | `id`, `page` ou `per_page` inválido; termo de pesquisa com mais de 100 caracteres |
| 404 | `invalid_request` | `mode` não reconhecido; tópico inexistente ou oculto; número de uma resposta informado |
| 405 | `method_not_allowed` | Método diferente de GET. O cabeçalho `Allow: GET` também é retornado |
| 500 | `server_error` | Exceções na inicialização, no processamento do banco de dados etc. |

```json
{
  "error": {
    "code": "invalid_request",
    "message": "Thread not found."
  }
}
```

No erro 500, é retornado `error.id` em vez da mensagem detalhada da exceção.
Se a falha ocorrer antes do tratamento de exceções da API, como na leitura das configurações, a resposta pode não ter esse formato JSON.

## Exemplo de consulta com JavaScript

Exemplo de consulta de um tópico a partir de uma página no mesmo diretório do quadro.

```js
async function fetchThread(id) {
  const query = new URLSearchParams({ mode: 'thread', id: String(id) });
  const response = await fetch(`./api.php?${query}`);
  if (!response.ok) {
    throw new Error(`Falha ao obter a publicação (HTTP ${response.status})`);
  }
  return response.json();
}

const { thread, replies } = await fetchThread(123);
document.querySelector('#subject').textContent = thread.subject;
```

## Onde consultar a implementação

- [api.php](../../noreita/api.php): verificação do método HTTP, inicialização, resposta JSON e tratamento de exceções
- [api.inc.php](../../noreita/api.inc.php): distribuição por modo, parâmetros e formatação dos campos públicos
- [database.inc.php](../../noreita/database.inc.php): `BoardRepository` e `PublicPostSearch`

Embora esta não seja uma API que altera publicações, mesmo nas requisições GET são executadas a preparação dos diretórios de armazenamento, a migração do banco de dados
e a configuração das permissões do arquivo do banco de dados. Tenha em mente que isso inclui a inicialização feita na instalação e na atualização.
