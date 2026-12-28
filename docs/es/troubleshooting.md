# Solución de problemas

[日本語](../troubleshooting.md) · [English](../en/troubleshooting.md) · [简体中文](../zh-Hans/troubleshooting.md) · [繁體中文](../zh-Hant/troubleshooting.md) · [한국어](../ko/troubleshooting.md) · Español · [Português](../pt/troubleshooting.md)

## Usuarios del tablón

| Síntoma | Qué comprobar |
| --- | --- |
| El dibujo guardado no aparece en la lista | Guardarlo en la herramienta no basta para publicarlo. Abra el formulario de publicación desde «Dibujos sin publicar» y pulse «Publicar». |
| No se puede adjuntar un archivo | Compruebe que la subida esté activada en el tablón, así como los formatos compatibles y los límites de tamaño y dimensiones que se muestran en la pantalla. Si se trata de una animación, no cierre la página hasta que terminen la conversión y la publicación. |
| No aparece el formulario de respuesta | Según la configuración del tablón y el plazo de respuesta, es posible que no se acepten respuestas. |
| No se puede editar o eliminar | Compruebe el número de publicación y la contraseña establecida al publicar. Si no recuerda la contraseña, consulte al administrador. |
| Se muestra un ID de error de referencia | Comunique al administrador el ID de error, la hora en que se produjo y la operación que acababa de realizar. No envíe su contraseña. |

## Quienes instalan o administran el tablón

- **No se abre justo después de instalarlo:** consulte el [procedimiento de instalación](setup.md) y los [requisitos](requirements.md). Compruebe si falta algún archivo por subir, las extensiones de PHP y los permisos de los directorios de ejecución.
- **Aparece un error de configuración:** revise `config.local.php`. Si necesita más detalles, copie `debug.local.example.php` como `debug.local.php`, active el diagnóstico y permita únicamente la IP desde la que investiga. Asegúrese de que el archivo de diagnóstico no se pueda obtener por HTTP, y desactívelo o elimínelo después de la investigación.
- **Se restringió el acceso de administrador:** consulte el [procedimiento para desbloquear el acceso de administrador](admin-login.md).
- **Se muestra un ID de error de referencia:** siga el [procedimiento de investigación de errores](errors.md) y consulte el registro no público correspondiente al ID.
- **No funciona después de una actualización:** consulte [Actualización y vuelta a la versión anterior](update.md). No sobrescriba la configuración, la base de datos de publicaciones ni las imágenes con los archivos de la distribución.
