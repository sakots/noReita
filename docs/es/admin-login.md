# Desbloqueo del acceso de administrador

[日本語](../admin-login.md) · [English](../en/admin-login.md) · [简体中文](../zh-Hans/admin-login.md) · [繁體中文](../zh-Hant/admin-login.md) · [한국어](../ko/admin-login.md) · Español · [Português](../pt/admin-login.md)

Las autorizaciones de publicaciones para Misskey obtenidas como administrador y los datos pendientes de envío dejan de ser válidos al cerrar sesión, al caducar la sesión de administrador o al cambiar la contraseña de administrador. Después de volver a iniciar sesión, obtenga de nuevo la autorización de la publicación. Las autorizaciones obtenidas con la contraseña del autor no se invalidan al cerrar la sesión de administrador.

En la integración con Misskey, al volver de la autenticación externa y justo antes de enviar la imagen o la nota, se comprueban en la base de datos la existencia de la publicación, la autorización, el nombre de la imagen y el contenido que tenía la publicación al autorizarla. Si durante la espera se ha eliminado la publicación, se ha reemplazado la imagen o han cambiado la visibilidad, el ajuste NSFW, el comentario u otros datos, el envío se cancela y debe obtener de nuevo la autorización de la publicación. Las publicaciones ocultas también se pueden compartir si no han cambiado desde que las autorizó el autor o un administrador.

Si se introduce mal la contraseña de administrador un número determinado de veces, se rechazan temporalmente los inicios de sesión de administrador desde la misma IP de origen. Durante el bloqueo se devuelven HTTP 429 y la cabecera `Retry-After`.

## Procedimiento normal de desbloqueo

Espere el tiempo que se muestra en la pantalla o los segundos indicados en la cabecera `Retry-After` y, después, inicie sesión con la contraseña de administrador correcta. En la configuración inicial, el bloqueo dura 15 minutos.

La duración del bloqueo se configura en segundos en `admin.login.lockout` de `config.local.php`. Introducir la contraseña de administrador correcta durante el bloqueo no lo levanta.

## Si necesita desbloquearlo de inmediato

Elimine únicamente los siguientes archivos con un programa de FTP o con el administrador de archivos del servidor.

```text
noreita/session/admin-login-*.json
```

Si puede usar SSH, ejecute lo siguiente en el directorio de instalación de noReita.

```bash
find noreita/session -maxdepth 1 -type f -name 'admin-login-*.json' -delete
```

Los nombres de los archivos de registro usan un HMAC de la IP de origen, por lo que no se puede saber a qué IP corresponden a partir del nombre. Esta operación borra los registros de inicios de sesión fallidos de todas las IP de origen.

No elimine los siguientes archivos.

- `noreita/session/.htaccess`
- Los archivos de sesión de PHP, como `noreita/session/sess_*`
- `config.local.php`

Después de eliminarlos, vuelva a abrir la pantalla de acceso de administrador e inicie sesión con la contraseña correcta. Los registros de intentos eliminados se crean de nuevo automáticamente la próxima vez que falle un inicio de sesión.

## Si se bloquea repetidamente

- Compruebe que el navegador o el gestor de contraseñas no tengan guardada una contraseña de administrador antigua.
- Compruebe `admin.password` en `config.local.php`.
- Si cambia la contraseña de administrador, las sesiones de administrador existentes dejan de ser válidas.
- Si continúan los intentos que no reconoce, no desactive el límite de intentos y revise también los registros de acceso del servidor.

Si cambia `admin.login.max_failures`, `admin.login.window` y `admin.login.lockout` a valores extremadamente pequeños, disminuye la resistencia a los ataques de fuerza bruta.
