# Procedimiento de investigación de errores

[日本語](../errors.md) · [English](../en/errors.md) · [简体中文](../zh-Hans/errors.md) · [繁體中文](../zh-Hant/errors.md) · [한국어](../ko/errors.md) · Español · [Português](../pt/errors.md)

noReita no muestra en las pantallas de producción las rutas internas de PHP, los mensajes de las excepciones ni los seguimientos de pila. Cuando se produce un error interno, muestra al usuario la fecha y un ID de referencia.

```text
Se produjo un error interno. Fecha: 20260728 / Comunique al administrador el siguiente ID de error: 20260728123456-a1b2c3d4
```

## Dónde debe mirar el responsable de la instalación

Consulte el siguiente registro con un programa de FTP, el administrador de archivos del servidor o SSH.

```text
noreita/errorlog/error-YYYYMMDD.log
```

Si puede iniciar sesión como administrador, también puede consultarlo en `[Registro de errores]`, en la pantalla de administración. Puede filtrar por fecha, tipo de registro y HTTP 4xx/5xx, y se muestran las 100 entradas más recientes del día elegido. Los archivos de registro en sí siguen sin publicarse por HTTP.

Los cambios de estado realizados con éxito desde la pantalla de administración se registran como `admin-audit` en el siguiente registro de auditoría, independiente del registro de errores.

```text
noreita/auditlog/audit-YYYYMMDD.log
```

También puede consultarlo en `[Registro de auditoría]`, en la pantalla de administración. Solo se conservan el tipo de operación y el número de elementos en los inicios y cierres de sesión, la edición, eliminación, ocultación y nueva visualización de publicaciones, la configuración del tema y la eliminación y limpieza de imágenes temporales. No se registran los números de publicación, los nombres de las imágenes, las contraseñas, las direcciones IP ni los valores de configuración del tema. Las entradas `admin-audit` que ya se habían registrado en `errorlog/` antes de la actualización no se trasladan y se pueden consultar en la pantalla del registro de errores, como hasta ahora.

Cuando un archivo alcanza el valor predeterminado de 5 MiB, se rota en orden a partir de `error-YYYYMMDD.1.log`.
De forma predeterminada se admiten hasta 5 archivos al día; una vez alcanzado el límite, los registros de noReita no aumentan más y se envía un resumen
al registro de errores de PHP estándar del servicio de alojamiento.

Cada línea del registro es un JSON correspondiente a una entrada. En cada línea, `date` (`YYYYMMDD`) y
`error_id` se registran como campos independientes para facilitar la búsqueda. Primero acote los archivos de registro o las líneas por fecha
y después busque el `error_id` que le haya comunicado el usuario. También se incluyen la fecha y hora del error, la versión de PHP,
la ruta de la solicitud, el tipo de excepción, el archivo interno y el número de línea, y el seguimiento de pila.

```json
{"timestamp":"2026-07-28T12:34:56+09:00","date":"20260728","error_id":"20260728123456-a1b2c3d4"}
```

```bash
grep '20260728123456-a1b2c3d4' noreita/errorlog/error-20260728.log
```

No se registran los datos POST, las cookies ni la sesión completa. Los valores secretos que se pueden conocer durante la ejecución, como la contraseña de administrador, los tokens CSRF y los tokens de Misskey, se sustituyen por `[REDACTED]`. Sin embargo, no siempre se puede identificar por completo la información que el texto de una publicación o un plugin propio haya insertado en el mensaje de una excepción, así que no pegue el registro completo en un lugar público.

## Si no se crea el registro

- Compruebe que PHP pueda escribir en `errorlog/`. Los permisos de la configuración inicial son `0700` para el directorio y `0600` para los archivos de registro.
- Compruebe que se haya subido `errorlog/.htaccess`.
- En el caso del registro de auditoría, compruebe del mismo modo los permisos de escritura de `auditlog/` y el archivo `auditlog/.htaccess`.
- Si falla la escritura, se envía un resumen al registro de errores de PHP estándar del servicio de alojamiento.
- Los errores de sintaxis del propio `.htaccess`, los errores anteriores al inicio de PHP y la ausencia de `error_handler.inc.php` no se pueden registrar en los registros de la aplicación. En esos casos, consulte el registro de errores en el panel de administración del servidor.

Es normal que se devuelva 403 al acceder a `errorlog/` o `auditlog/` desde el navegador. No retire la configuración de denegación de acceso para consultar los registros.

## Consultar los Warning

Los Warning y Notice que permiten continuar el proceso no se muestran en las pantallas públicas, sino que se escriben en el registro. En estos casos no aparece ningún ID de error en la pantalla, así que guíese por la fecha y hora y por la operación realizada para consultar el registro de ese momento.

Los errores de la API de guardado de dibujos y del callback de Misskey también se registran en el mismo `errorlog/`. Los 4xx devuelven un texto de error breve que mantiene la compatibilidad con cada aplicación, y los 5xx devuelven el mismo ID de referencia con fecha que las pantallas normales, sin revelar las rutas internas, los detalles de cURL ni el contenido de las respuestas de la API de Misskey.

Los registros se limpian de forma probabilística al recibir accesos: de forma predeterminada, se eliminan hasta 20 cada vez
de los que llevan más de 30 días sin actualizarse. No se eliminan los del día en curso, los que se están escribiendo ni los archivos que no siguen la convención de nombres.

Puede cambiar en `config.local.php` el período de conservación, el tamaño de cada archivo y el número de archivos por día. El registro de auditoría se configura por separado en `audit_log` y, de forma predeterminada, se conserva 365 días.

Los rangos admitidos son los mismos para `error_log` y `audit_log`. `retention_days` admite de 1 a 3650 días,
`max_bytes`, de 65 536 a 104 857 600 bytes, y `max_files_per_day`, de 1 a 100.
Los valores fuera de rango provocan un error de configuración al iniciar. Antes, algunos valores fuera de rango se corregían automáticamente al guardar.
Si tiene algún ajuste en esa situación, cámbielo por un valor dentro del rango antes de actualizar.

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
