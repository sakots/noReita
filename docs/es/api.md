# API JSON pública (api.php)

[日本語](../api.md) · [English](../en/api.md) · [简体中文](../zh-Hans/api.md) · [繁體中文](../zh-Hant/api.md) · [한국어](../ko/api.md) · Español · [Português](../pt/api.md)

`noreita/api.php` es una API para obtener las publicaciones públicas desde clientes como React.
No permite publicar, editar ni eliminar. La versión de la API se puede comprobar en `api_version: "v1"` de las respuestas correctas.

## Cómo conectarse

Si el tablón está instalado en `https://bbs.example.com/noreita/`, la URL de la API es la siguiente.

```text
https://bbs.example.com/noreita/api.php
```

- El único método HTTP es `GET`. Los parámetros se indican en la cadena de consulta.
- La respuesta normal es `application/json; charset=UTF-8`.
- No se necesita autenticación ni clave de API, y tampoco se inicia una sesión de usuario.
- La aplicación no envía cabeceras de autorización CORS. Para el uso desde un navegador se da por supuesto el mismo origen.

```bash
curl 'https://bbs.example.com/noreita/api.php?mode=threads&per_page=10'
```

## Modos

| `mode` | Contenido | Parámetros obligatorios propios |
| --- | --- | --- |
| `threads` (si se omite) | Lista de las publicaciones iniciales de los hilos públicos. No incluye las respuestas | Ninguno |
| `thread` | Publicación inicial de un hilo público y lista de sus respuestas públicas | `id`: número de la publicación inicial |
| `catalog` | Lista de las publicaciones públicas con imagen. Incluye también las respuestas con imagen | Ninguno |
| `search` | Busca en las publicaciones públicas | Ninguno |

`threads` se ordena por `tree` descendente, y `catalog`, por `age` y `tree` descendentes.
Las respuestas de `thread` se ordenan por `comid` ascendente. El orden no depende únicamente de la fecha de publicación.

```text
api.php?mode=threads&page=1&per_page=10
api.php?mode=thread&id=123
api.php?mode=catalog&page=2&per_page=20
api.php?mode=search&q=風景&target=comment&image=with
```

Si pasa a `thread` el número de una respuesta, no se convierte en el del hilo al que pertenece y se devuelve 404.
El parámetro de esta API para obtener un hilo es `id`. Es distinto de `?resno=123`, que se usa para compartir la página.

## Paginación

Se puede usar en `threads`, `catalog` y `search`. `thread` devuelve todas las respuestas juntas y no tiene paginación.

| Parámetro | Contenido | Valor predeterminado |
| --- | --- | --- |
| `page` | Número de página, a partir de 1 | `1` |
| `per_page` | Número de elementos por página. Los valores superiores a 100 se corrigen a 100 | `board.page_size` en `threads`; `board.catalog_size` en los demás (máximo 100) |

En los valores enteros no se admiten `0`, números negativos, decimales ni cadenas con ceros a la izquierda.
Si `page` es mayor que la última página, se corrige a la última página.
Aunque haya 0 elementos, `page` y `total_pages` son `1`, e `items` es un array vacío.

## Parámetros de búsqueda

Con `mode=search`, además de la paginación, puede indicar las siguientes condiciones.

| Parámetro | Opciones y contenido | Valor predeterminado |
| --- | --- | --- |
| `q` | Término de búsqueda. Máximo 100 caracteres sin contar los espacios iniciales y finales | Cadena vacía |
| `search` | Parámetro alternativo cuando se omite `q` | Cadena vacía |
| `target` | `author` (nombre del autor), `subject` (asunto), `comment` (comentario), `all` | `author` |
| `match` | `exact` (coincidencia exacta), `partial` (coincidencia parcial) | `partial` |
| `post_type` | `all`, `thread`, `reply` | `all` |
| `image` | `any`, `with` (con imagen), `without` (sin imagen) | `any` |
| `nsfw` | `any`, `safe`, `nsfw` | `any` |
| `sort` | `newest` (`age` y `tree` descendentes), `oldest` (los mismos, ascendentes) | `newest` |

Los valores que no figuran entre las opciones se sustituyen por el valor predeterminado de ese parámetro.
La longitud del término de búsqueda se mide en caracteres UTF-8; si supera los 100 caracteres sin contar los espacios iniciales y finales, se devuelve `invalid_request` con 400. A `search` se le aplica el mismo límite.
`criteria`, en la respuesta, contiene las condiciones que se usaron realmente. La clave del término de búsqueda no es `q`, sino `query`.

## Respuestas

Este es un ejemplo de las respuestas de lista (`threads`, `catalog` y `search`). Las URL y el contenido de las publicaciones son datos ficticios con fines explicativos.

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
      "subject": "Paisaje",
      "comment": "Hice este dibujo.",
      "url": "https://bbs.example.com/noreita/index.php?resno=123",
      "created_at": "2026-09-06 12:00:00",
      "modified_at": "2026-09-06 12:00:00",
      "sodane": 0,
      "image": {
        "url": "https://bbs.example.com/noreita/img/example.png",
        "thumbnail_url": "https://bbs.example.com/noreita/img/example_thumb.webp",
        "alt": "Ilustración del mar al atardecer",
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

Con `mode=thread`, en lugar de `items` y `pagination` se devuelven `thread` (objeto de la publicación inicial) y
`replies` (array de respuestas). La estructura de cada publicación es la misma que en las listas.

### Notas sobre los datos de las publicaciones

- `id` es el número de la publicación y `thread_id`, el de la publicación inicial a la que pertenece. La `url` de una respuesta también es la URL del hilo.
- `author`, `subject` y `comment` son cadenas de texto. No se convierten en enlaces las URL del comentario ni se genera HTML.
  Al mostrarlos, use la representación normal de cadenas de React o `textContent`, y no los inserte directamente como HTML.
- `created_at` y `modified_at` son las cadenas de fecha y hora de la base de datos. No están en formato ISO 8601 con desplazamiento de zona horaria.
- `image` es `null` cuando no hay imagen. `width` y `height` son las dimensiones en píxeles de la imagen original.
- Si no hay una miniatura registrada, `thumbnail_url` recurre a la URL de la imagen original.
- `alt` es la descripción de la imagen que indicó el autor. Aunque la descripción esté vacía, contiene como cadena un texto alternativo formado a partir del nombre del autor y el asunto. Los clientes que muestren la imagen deben pasar este valor al atributo `alt` del elemento `img`.
- Incluso en las imágenes NSFW, `image.url` contiene la URL de la imagen original. A diferencia de OGP, la API no oculta la URL a tamaño completo.
  El cliente debe comprobar `image.nsfw` y controlar la visualización.
- No se devuelven campos internos como el hash de la contraseña, el host de origen o la dirección de correo.
- Las respuestas solo se devuelven cuando tanto la propia respuesta como el hilo al que pertenecen son públicos. También se excluyen las respuestas cuya publicación inicial no existe.

## Errores

| Estado HTTP | `error.code` | Causas principales |
| --- | --- | --- |
| 400 | `invalid_request` | `id`, `page` o `per_page` no válidos; término de búsqueda de más de 100 caracteres |
| 404 | `invalid_request` | `mode` no compatible, hilo inexistente u oculto, o uso del número de una respuesta |
| 405 | `method_not_allowed` | Método distinto de GET. También se devuelve la cabecera `Allow: GET` |
| 500 | `server_error` | Excepciones durante la inicialización, el acceso a la base de datos, etc. |

```json
{
  "error": {
    "code": "invalid_request",
    "message": "Thread not found."
  }
}
```

En los errores 500 se devuelve `error.id` en lugar del mensaje detallado de la excepción.
Si el fallo se produce antes del tratamiento de excepciones de la API, por ejemplo al cargar la configuración, la respuesta no siempre tiene este formato JSON.

## Ejemplo de obtención con JavaScript

Este ejemplo obtiene un hilo desde una página situada en el mismo directorio que el tablón.

```js
async function fetchThread(id) {
  const query = new URLSearchParams({ mode: 'thread', id: String(id) });
  const response = await fetch(`./api.php?${query}`);
  if (!response.ok) {
    throw new Error(`No se pudo obtener la publicación (HTTP ${response.status})`);
  }
  return response.json();
}

const { thread, replies } = await fetchThread(123);
document.querySelector('#subject').textContent = thread.subject;
```

## Referencias de la implementación

- [api.php](../../noreita/api.php): determinación del método HTTP, inicialización, respuestas JSON y tratamiento de excepciones
- [api.inc.php](../../noreita/api.inc.php): distribución por modos, parámetros y formato de los campos públicos
- [database.inc.php](../../noreita/database.inc.php): `BoardRepository` y `PublicPostSearch`

Aunque esta API no modifica las publicaciones, también con GET se preparan los directorios de almacenamiento, se realizan las migraciones de la base de datos
y se configuran los permisos de su archivo. Tenga en cuenta que incluye la inicialización propia de la instalación y la actualización.
