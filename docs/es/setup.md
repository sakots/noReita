# Instalación de noReita

[日本語](../setup.md) · [English](../en/setup.md) · [简体中文](../zh-Hans/setup.md) · [繁體中文](../zh-Hant/setup.md) · [한국어](../ko/setup.md) · Español · [Português](../pt/setup.md)

Estas instrucciones son para quienes instalan un tablón nuevo. Si ya tiene un tablón en funcionamiento, siga el [procedimiento de actualización](update.md).

1. En los [requisitos](requirements.md), compruebe que dispone de PHP 8.2 o posterior, las extensiones necesarias, la versión de SQLite y la configuración de denegación de acceso.
2. Descomprima el paquete de la [última versión](https://github.com/sakots/noReita/releases/latest) y suba al servidor el directorio `noreita/` que contiene. Transfiera también los archivos ocultos `.htaccess`. El paquete incluye las bibliotecas PHP de las que depende el programa.
3. Copie `noreita/config.local.example.php` como `config.local.php`. No modifique directamente `config.php`, que contiene los valores predeterminados de la distribución. Como mínimo, configure la contraseña de administrador y la URL pública, que debe terminar en `/`.

```php
<?php
return [
  'admin' => ['password' => 'una contraseña de administrador difícil de adivinar'],
  'site' => ['base_url' => 'https://example.com/noreita/'],
];
```

4. Abra el tablón y compruebe que puede hacer una publicación de prueba, que puede iniciar sesión en la pantalla de administración y que [los archivos y directorios no públicos no se pueden obtener por HTTP](requirements.md).

## Ajustes de funcionamiento

- **Aplicaciones de dibujo:** de forma predeterminada se cargan las aplicaciones que se encuentran en [oekakibbs.moe/apps/](https://oekakibbs.moe/apps/). Para usar otra ubicación, cambie `paths` en `config.local.php`.
- **Subida de imágenes y animaciones de dibujo:** se activa o desactiva con `features.image_upload`, y la conversión a WebP, con `features.upload_webp`. Los límites de las imágenes normales son `limits.upload_kb`, `limits.image_width` y `limits.image_height`; los límites de tamaño al reducirlas son `limits.upload_resize_width` y `limits.upload_resize_height`. A las animaciones de dibujo, al PNG generado y a la solicitud completa se les aplican `limits.paint_work_kb`, `limits.paint_image_kb` y `limits.paint_request_kb`, respectivamente.
- **Modo diario:** si activa `features.diary_mode`, solo los administradores podrán crear publicaciones nuevas. Con `features.diary_allow_public_replies` puede elegir si se permiten las respuestas de los usuarios en general.
- **Tema y colores:** el tema se elige con `paths.theme`. En eda puede guardar los colores desde «Colores del tema», en la pantalla de administración. Con eda, el tema predeterminado, `noreita/theme/eda/theme_settings.db` se crea en el primer inicio, por lo que PHP necesita permiso de escritura en el directorio del tema. Prohíba el acceso HTTP a esa base de datos; los permisos predeterminados del archivo son `0600`.

## Probar ShiPainter NEO

ShiPainter NEO está en fase beta y viene desactivado de forma predeterminada. Para probarlo en un tablón, añada `'shipainter_neo' => true` a `features` en `config.local.php`. De forma predeterminada se cargan `s-neo.js` y `s-neo.css` desde `https://oekakibbs.moe/apps/sneo/`. Si usa otra ubicación, indique en `paths.shipainter_neo` un directorio que termine en `/`.

Elija **ShiPainter NEO** en el tablón, dibuje y pulse «Enviar» en la herramienta para pasar al formulario de publicación del tablón. Publique el dibujo con un comentario y compruebe que **ShiPainter NEO** aparece como herramienta usada en la imagen. También puede usarlo para responder con un dibujo y para continuar un dibujo a partir de una imagen fija. Las capas se guardan como `.npch` en el mismo lugar que la imagen y se recuperan con «Continuar el dibujo» (ShiPainterNEO 1.0.0α9 o posterior). Se incluyen también las capas ocultas, por lo que quien obtenga el archivo podrá verlas. Si el total supera `limits.paint_work_kb`, se pregunta si desea publicar solo la imagen. Si dibuja con «Grabar animación» activado, los pasos del dibujo también se guardan en el `.npch` y se pueden reproducir desde «Animación» en la publicación. Lo que haya borrado durante el proceso también permanece en los pasos. Si los pasos por sí solos superan el límite, se pregunta si desea publicar sin ellos.

Si al elegir «Continuar el dibujo» en una publicación de ShiPainter NEO aparece «Desde la animación», no se puede cambiar de herramienta. «Desde la animación» conserva las capas y los pasos anteriores. Si la versión actual puede leer esos pasos, se pueden deshacer las operaciones anteriores. Elegir «Desde la imagen» en esa misma pantalla permite empezar con una sola imagen, sin capas ni pasos. Si el dibujo tiene capas pero no pasos, se conservan las capas al seleccionar ShiPainter NEO.

El panel de paletas (DynamicPalette) de la pantalla de dibujo funciona igual que con PaintBBS NEO (ShiPainterNEO 1.0.0β15 o posterior). Permite cargar la paleta elegida en el formulario, sustituir, guardar y cambiar el brillo de los 14 colores, y usar matrices y degradados. «FIT» amplía la pantalla de dibujo y el panel de paletas hasta ocupar toda la ventana (ShiPainterNEO 1.0.0β16 o posterior). El zoom se conserva al volver a la vista normal. «TOOL», exclusivo de PaintBBS NEO, no se muestra.

Si configura `security.click_count` o `security.timer` (`security.continue_click_count` o `security.continue_timer` al continuar un dibujo), los dibujos hechos con muy pocas operaciones o muy poco tiempo no se pueden enviar y se pasa a `security.failure_url` (ShiPainterNEO 1.0.0α20 o posterior). Si se guardó un borrador, vuelva a abrir la misma pantalla de dibujo en el mismo navegador para recuperarlo. `send_header_count` y `send_header_timer` de ShiPainterNEO β2 son ajustes independientes que añaden el número de operaciones y el tiempo a los datos de envío; noReita no los configura.

Una vez que el tablón esté en funcionamiento, consulte también el [procedimiento de copia de seguridad](backup.md).
