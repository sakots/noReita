# Requisitos / requirements

[日本語](../requirements.md) · [English](../en/requirements.md) · [简体中文](../zh-Hans/requirements.md) · [繁體中文](../zh-Hant/requirements.md) · [한국어](../ko/requirements.md) · Español · [Português](../pt/requirements.md)

Condiciones que debe cumplir el servidor para que noReita funcione

## Versiones de PHP compatibles

- PHP 8.2 o posterior (PHP 8.1 no es compatible)
- Aplique a PHP las últimas actualizaciones de seguridad de su proveedor. Cumplir los requisitos de funcionamiento no basta para estar protegido frente a vulnerabilidades.

## Extensiones obligatorias

- curl, gd, mbstring y pdo_sqlite
- El SQLite que usa `pdo_sqlite` debe ser 3.25.0 o posterior (necesario para obtener las respuestas en la lista normal)
- (Probablemente estén instaladas en la mayoría de los servicios de alojamiento compartido)

Los formatos compatibles que se muestran al subir imágenes se limitan a los que GD puede leer realmente.
Para aceptar AVIF, GD debe admitir la lectura de AVIF (`imagecreatefromavif()`).
En los servidores que no admiten AVIF, este formato no aparece entre las opciones del formulario y, aunque se envíe, se rechaza antes de guardarlo.

## Bibliotecas dependientes de Composer

Twig v3.32.1 o posterior y BladeOne v5.0 o posterior se gestionan con Composer. El tema predeterminado, `eda`, usa Twig, por lo que se necesita el directorio `vendor/` con Twig incluido. El tema `monoreita` usa BladeOne. Si va a instalar o desarrollar a partir del código fuente, ejecute antes lo siguiente.

```bash
composer install --working-dir=noreita --no-dev --prefer-dist
```

Si usa un paquete de distribución que incluye `vendor/`, no es necesario ejecutar Composer en el servidor de alojamiento.

Las plantillas Twig (`*.twig`) no se ejecutan directamente como PHP: noReita solo las carga a través de Twig. Para que el código fuente de las plantillas no se pueda obtener directamente del servidor web, active en Apache los `.htaccess` incluidos y, en nginx, aplique la configuración de denegación de acceso de este documento.

## Configuración necesaria en Apache

Se da por supuesto un servidor Apache, o compatible con Apache, en el que `.htaccess` esté habilitado.

El `.htaccess` de la raíz deniega el acceso HTTP a `config.php` y `config.local.php`, así como a los nombres de copias de seguridad de la configuración que empiezan por `config`, como `config.local.php.bak`, `config.php.old` o `config.local.php~`, a los PHP de configuración de los temas, a las plantillas Twig y BladeOne, a las bases de datos, a los registros y a los metadatos. También deniega el acceso al código fuente de los temas, incluidos los sufijos con punto como `.bak` y `.old` y el `~` final. `noreita/session/.htaccess`, `noreita/cache/.htaccess`, `noreita/backup/.htaccess`, `noreita/errorlog/.htaccess`, `noreita/auditlog/.htaccess` y `noreita/tmp/.htaccess` deniegan el acceso a la totalidad de sus respectivos directorios. Las imágenes sin publicar de `tmp/` solo se muestran a través de `index.php?mode=temporary_image`, que comprueba la autorización. Todos ellos contienen tanto `Require all denied`, para Apache 2.4 y posteriores, como `Deny from all`, compatible con Apache 2.2.

Algunos programas de FTP no muestran ni transfieren los archivos cuyo nombre empieza por `.`. Después de subir los archivos, compruebe que existan los `.htaccess` de la raíz, `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/` y `tmp/`. No los elimine ni mueva solamente los archivos no públicos a otro directorio público.

En los servidores que no permiten `.htaccess`, es necesario denegar el acceso a los archivos de configuración, a la base de datos y a `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/` y `tmp/` desde el panel de administración del servidor o en la configuración del propio Apache. En particular, las imágenes temporales de `tmp/` no deben publicarse directamente.

## IP de origen a través de un proxy inverso

De forma predeterminada, para determinar la IP de origen solo se usa el `REMOTE_ADDR` que establece el servidor web, y no se confía en `X-Forwarded-For` ni en `Client-IP`, que los usuarios pueden enviar. En un alojamiento compartido normal no hace falta cambiar la configuración.

Solo si usted mismo ha configurado una CDN o un proxy inverso y el `REMOTE_ADDR` que ve el servidor web es siempre ese proxy, indique en `config.local.php` la IP o el CIDR del proxy más cercano. No indique rangos de IP de los usuarios.

```php
'security' => [
  'trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48'],
],
```

Solo cuando la conexión procede de un proxy de confianza se examina `X-Forwarded-For` de derecha a izquierda, y se considera como origen la primera IP situada antes del grupo de proxies de confianza. Si contiene un solo valor no válido, se ignora toda la cabecera. La cabecera no estándar `Client-IP` no se usa nunca, sea cual sea la configuración.

## Protección de la base de datos, la configuración y el código de los temas con nginx

nginx no usa `.htaccess`. Debe configurar en nginx la denegación de acceso a `session/`, `cache/`, `backup/`, `errorlog/`, `auditlog/`, `tmp/`, la base de datos, `config.php`, `config.local.php` y los nombres de sus copias de seguridad.

En cuanto a los temas, impida también que se puedan obtener directamente `theme.php`, `theme_conf.php`, `theme_manifest.php`, `*.twig`,
`*.blade.php` y sus variantes con `.bak`, `.old`, `~` final, etc.
Por ejemplo, coloque la siguiente regla antes de la
`location` habitual para ejecutar PHP. Limite las rutas afectadas según el lugar de instalación.

```nginx
location ~* /(?:theme(?:_conf|_manifest)?\.php|[^/]+\.(?:twig|blade\.php))(?:\.[^/]+|~)?$ {
    deny all;
}
```

## Permisos de escritura necesarios

En la configuración inicial, los archivos de imagen y animación que se sirven al navegador se establecen en `0644`, y los directorios públicos, en `0755`. Se da por supuesto un alojamiento compartido habitual en el que PHP se ejecuta con los permisos del usuario que hizo la instalación.

En Windows, los valores numéricos de `chmod()` y `fileperms()` no representan con exactitud los permisos POSIX, por lo que noReita no comprueba que el modo numérico coincida. En su lugar, comprueba que se pueda leer y escribir en los directorios y la base de datos necesarios. Gestione el alcance de la publicación con el control de acceso del servidor web que utilice y las ACL de Windows.

`session/`, `cache/`, `backup/`, `errorlog/` y `auditlog/` se gestionan con `0700`, y la base de datos, los registros y las copias de seguridad de la base de datos, con `0600`. No los cambie a `0777` ni a `0666`.

Los archivos de sesión PHP de `session/` se eliminan de forma probabilística, al recibir accesos, cuando ha pasado `security.session_file_lifetime` desde su última actualización. El tiempo de conservación predeterminado es de 24 horas, y las sesiones en uso o bloqueadas no se eliminan.

Si no se puede escribir debido al modo de ejecución propio del servidor, ajuste `permissions.public_directory` y los demás permisos dentro de los límites que indique su proveedor. El proceso de inicialización rechaza por inseguros los ajustes que permiten escribir al grupo o a otros usuarios.

No es necesario que PHP pueda escribir en todo el directorio raíz de noReita. Conceda permiso de escritura únicamente a la base de datos y a los directorios de ejecución mencionados arriba. Solo se intenta ejecutar `chmod()` cuando los permisos existentes difieren de los configurados. Aunque el alojamiento prohíba `chmod()`, el programa sigue iniciándose si los permisos actuales son más restrictivos que los configurados y PHP puede leer y escribir. Si hay permisos que no figuran en la configuración y no se puede garantizar la seguridad, el programa se niega a iniciarse.

Los valores `0606` y `0707`, presentes en el `config.php` de v3.7.0 y anteriores, se retiraron porque no son valores iniciales seguros. Al migrar desde v3, use `scripts/migrate-config-v3.php`.

## Valores orientativos de los límites de subida y memoria de PHP

La API de guardado de dibujos acepta, de forma predeterminada, imágenes PNG de hasta 10 MiB, datos de trabajo como animaciones y PSD de hasta 20 MiB, y solicitudes multipart de hasta 32 MiB en total. Puede ajustar los límites, sin pasar de 32 MiB, con las siguientes opciones de `config.local.php`.

```php
'limits' => [
  'paint_image_kb' => 10240,
  'paint_work_kb' => 20480,
  'paint_request_kb' => 32768,
],
```

La aplicación comprueba por etapas `Content-Length`, el tamaño real de los archivos analizados por PHP, el total junto con los datos POST, y el ancho y el alto del PNG; si se supera algún límite, devuelve HTTP 413. El `.htaccess` de la raíz también establece `LimitRequestBody 33554432`, de modo que Apache rechaza las solicitudes de más de 32 MiB antes de que PHP extraiga los datos multipart en archivos temporales.

En PHP, tome como orientación `upload_max_filesize = 20M` o más y `post_max_size = 32M` o más. Si reduce los valores de PHP, esos valores serán los límites reales. En nginx, `.htaccess` no tiene efecto, así que configure `client_max_body_size 32m;` como límite equivalente.

Al establecer el límite de memoria del servidor, tenga en cuenta también el espacio que GD necesita para descomprimir el PNG. Además de aplicar el ancho y el alto máximos configurados para el lienzo, la API de guardado rechaza los PNG de más de 20 millones de píxeles.
