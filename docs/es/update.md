# Procedimiento de actualización / update

[日本語](../update.md) · [English](../en/update.md) · [简体中文](../zh-Hans/update.md) · [繁體中文](../zh-Hant/update.md) · [한국어](../ko/update.md) · Español · [Português](../pt/update.md)

Cómo actualizar a una nueva versión de forma segura

## Qué debe copiar antes de actualizar y qué no debe sobrescribir

- `config.local.php`
- La base de datos SQLite (archivos *.db)
- Las imágenes publicadas
- Las miniaturas
- Las sesiones, etc.

Desde v4, `config.php` contiene los valores predeterminados de la distribución y se sobrescribe al actualizar. Escriba los ajustes propios de su instalación
únicamente en `config.local.php`. Las nuevas opciones predeterminadas se incorporan automáticamente
desde el `config.php` actualizado, y solo se sobrescriben las opciones que figuran en el archivo local.

Cuando actualice el programa, suba también los `.htaccess`. Si su programa de FTP está configurado
para no transferir archivos ocultos, compruébelos uno por uno.

## Actualizar al último main por SFTP o FTPS

Desde su propio ordenador puede actualizar el noReita v4 de un servidor al estado más reciente de la rama `main` de GitHub.
`main` también contiene cambios aún no publicados. Haga siempre antes una [copia de seguridad](backup.md).

En Windows solo hay que instalar [Git for Windows](https://gitforwindows.org/).
En macOS y Linux se necesitan `git` y un `curl` compatible con el método que utilice (SFTP o FTPS).
No se necesitan GitHub CLI, PHP ni Composer.

1. Copie `scripts/.env.example` como `scripts/.env` e indique el protocolo, el nombre del servidor, el usuario, la contraseña y el directorio del servidor que contiene `index.php`.
2. En Windows, haga doble clic en `scripts/update-remote.bat`. En macOS y Linux, ejecute lo siguiente.

```bash
bash scripts/update-remote.sh --dry-run  # solo comprueba la conexión y los archivos que se transferirán
bash scripts/update-remote.sh            # responda y a la pregunta para actualizar
```

La primera vez que se conecte por SFTP se mostrará la huella digital del servidor. Responda `y` solo si coincide
con la publicada por su proveedor de alojamiento.

No se modifican `config.local.php`, la base de datos, las imágenes publicadas ni datos similares. Se sobrescriben `config.php`, `.htaccess` y los temas incluidos.
No se eliminan los archivos sobrantes del servidor. Si la actualización se interrumpe, vuelva a ejecutar el script.
Las bibliotecas de PHP (`vendor/`) se obtienen de la última versión publicada. Mientras el `composer.lock` de `main` difiera del de esa versión,
el script se detiene sin transferir nada. No sirve para actualizar desde v3.

`.env` contiene la contraseña. No lo publique ni lo suba al servidor.
Para actualizar varios tablones, use archivos de configuración distintos e indíquelos así: `bash scripts/update-remote.sh ARCHIVO`.

## Subir por SSH a varias instalaciones

Si omite los argumentos, se usa como origen el directorio `noreita/` del repositorio. Prepare antes
`vendor/` con `composer install --working-dir=noreita --no-dev --prefer-dist`.
Si transfiere desde el archivo de distribución, puede indicar como argumento el `noReita/noreita/` descomprimido.
Se necesita `rsync` tanto en el equipo local como en el destino. Cree de antemano el directorio de destino,
verifique la clave de host SSH y regístrela en `known_hosts`.

```bash
bash scripts/upload-ssh.sh deploy_key /path/to/noReita/noreita \
  user@server1:/var/www/board/ board2:/home/user/public_html/board/
```

Se usa la clave `~/.ssh/deploy_key`. Como `board2` también puede indicar un nombre `Host` de `~/.ssh/config`.
Al principio solo se muestran los cambios. Después de revisarlos, para transferir realmente los archivos añada
`--apply` justo después de `upload-ssh.sh`. No se eliminan los archivos sobrantes del destino, y no se transfieren
la configuración local, la base de datos ni los directorios predeterminados de datos de funcionamiento. Sí se transfieren los `.htaccess` y el `config.php` de la distribución.
Como se compara el contenido de los archivos, se actualizan los que tengan contenido distinto aunque coincidan el tamaño y la fecha de modificación.

Para omitir los argumentos, guarde el nombre del archivo de clave y los destinos en `~/.ssh/noreita-upload.txt`.
La primera línea válida es el nombre del archivo de clave; las siguientes contienen un destino por línea.
Se ignoran las líneas vacías y las que empiezan por `#`.
No escriba el contenido de la clave privada.

```text
deploy_key
user@server1:2222:/var/www/boardpath1/
user@server2:2200:/var/www/boardpath2/
```

Indique el puerto de cada destino con un número del 1 al 65535. También puede usar `HOST:/ruta/absoluta/`,
sin el puerto. En ese caso se usa el puerto configurado en `~/.ssh/config` (o el 22 si no hay ninguno).

```bash
bash scripts/upload-ssh.sh          # vista previa
bash scripts/upload-ssh.sh --apply  # transferencia real
```

Para usar otro archivo de configuración y otro origen, indique `--config FILE SOURCE_DIR`.

## Actualización a v4.14.2

Esta versión incluye la corrección de un problema por el que terceros podían editar o eliminar las publicaciones sin contraseña.
Actualice el programa también en los sitios existentes. No hace falta cambiar la configuración ni migrar manualmente la base de datos.

Después de actualizar, las publicaciones sin contraseña ya no se podrán editar ni eliminar como autor.
Si necesita realizar alguna operación, inicie sesión como administrador y hágalo desde la pantalla de administración.
La autenticación del propietario en las publicaciones con contraseña y las operaciones de los administradores siguen disponibles como hasta ahora.

Para conocer el contenido de las tres correcciones de esta versión, consulte el [historial de cambios](../../changelog.md) (en japonés).

## Migrar el `config.php` de v3 a v4

Antes de actualizar, haga una copia de seguridad del `config.php` actual de v3 fuera del directorio del tablón y ejecute la herramienta de conversión de v4
en su equipo local o en un servidor donde pueda usar la CLI.

```bash
php scripts/migrate-config-v3.php \
  --source=/path/to/backup/config.php \
  --output=/path/to/v4/noreita/config.local.php
```

Si primero desea ver solo el resultado, use `--dry-run`. El archivo de origen se ejecuta como código PHP de confianza.
Revise el `config.local.php` generado y colóquelo junto con los archivos `config.php`, `bootstrap.php` y
`config_loader.inc.php` de v4. Sin `--force` no se sobrescriben los archivos existentes.

Si actualiza con Git y sigue presente `noreita/config.php`, que en la versión antigua no estaba bajo seguimiento, entrará en conflicto
con el archivo de v4, que sí lo está. Después de la conversión y la copia de seguridad, retire el archivo antiguo del lugar de instalación antes de actualizar.

## Versiones que necesitan un script de migración de la base de datos

Para actualizar de v2 a la serie v3, ejecute primero `plugins/noreita_db2_to_3.php`.

Desde v3, la base de datos registra la versión del esquema y las actualizaciones necesarias se aplican en orden al iniciar noReita. Si se necesita alguna actualización, antes de procesarla se crea automáticamente una copia de seguridad de la base de datos SQLite en el directorio `backup/`. Por ejemplo, la adición de la columna `image_alt`, que guarda la descripción de la imagen, también se aplica automáticamente al iniciar, por lo que el administrador del tablón no necesita ejecutar SQL.

- Si se produce un error durante la migración, la operación afectada se revierte
- No se modifican las bases de datos con un esquema más reciente que el del noReita actual
- Aunque exista la copia automática, haga manualmente una copia de seguridad de todo el sitio antes de actualizar

## Comprobación de sintaxis y pruebas de humo tras la actualización

Los siguientes scripts de prueba se incluyen en el repositorio de código fuente. Si actualiza únicamente con el archivo de distribución,
compruebe después de actualizar la visualización, la publicación, la edición y la eliminación en el tablón, así como las funciones de dibujo que utilice.

Ejecute `scripts/lint-php.sh` y `scripts/smoke-test.sh`

Primero instale las bibliotecas dependientes de Composer según `composer.lock`.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

En un entorno con las bibliotecas ya instaladas, ejecute también las pruebas de integración HTTP de publicación, búsqueda y eliminación.

```bash
scripts/integration-test.sh
```

Estas pruebas usan un directorio temporal y una base de datos SQLite temporal, y no modifican el `config.local.php` ni la base de datos del tablón instalado.

Después de actualizar, acceda también con el navegador a `noreita/errorlog/`, `noreita/auditlog/` y `noreita/tmp/`, y compruebe que se devuelva 403.
Para saber cómo investigar los errores de PHP, consulte el [procedimiento de investigación de errores](errors.md).

En GitHub Actions, cada uno de los trabajos de PHP 8.2, 8.3, 8.4 y 8.5 instala las bibliotecas una sola vez y ejecuta la comprobación de sintaxis de PHP, las pruebas de humo y las pruebas de integración HTTP. El diagnóstico de las traducciones y los temas, y la auditoría de las dependencias de Composer, se ejecutan en el trabajo de PHP 8.5.

## Cómo volver a la versión anterior en caso de fallo

Descargue la versión anterior desde las versiones publicadas en GitHub
Lo que no debe sobrescribir es lo mismo que se indica arriba
