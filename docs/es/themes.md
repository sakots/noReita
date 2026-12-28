# Creación de temas para noReita

[日本語](../themes.md) · [English](../en/themes.md) · [简体中文](../zh-Hans/themes.md) · [繁體中文](../zh-Hant/themes.md) · [한국어](../ko/themes.md) · Español · [Português](../pt/themes.md)

Desde noReita v4.2 se recomiendan los temas simples, que indican un tema existente como padre.
El único archivo obligatorio de un tema simple es `theme.php`. Si también desea cambiar los colores, añada
el archivo opcional `theme.css`.

## Tema mínimo

Por ejemplo, para crear `mytheme` con la estructura mínima, coloque únicamente `theme.php` como se muestra a continuación.
Si empieza copiando `noreita/theme/starter/` y no va a cambiar los colores, puede eliminar
el `theme.css` incluido.

```text
noreita/theme/mytheme/
└── theme.php
```

`theme.php` funciona con solo indicar el tema padre. `name` y `version` se pueden omitir;
en ese caso se usan el nombre del directorio y `1.0.0`, respectivamente.

```php
<?php
return [
  'extends' => 'eda',
];
```

Si desea indicarlos de forma explícita, hágalo así. En `extends` indique el nombre del directorio
del tema que se hereda, como `eda` o `monoreita`.

```php
<?php
return [
  'name' => 'My Theme',
  'version' => '1.0.0',
  'extends' => 'eda',
];
```

El tema se activa al cambiar `paths.theme` en `config.local.php` por el nombre del directorio creado.

```php
'paths' => [
  'theme' => 'mytheme',
],
```

## Precauciones de seguridad

`theme.php` no es un conjunto de datos de configuración, sino código PHP que se ejecuta con los mismos permisos que el propio noReita.
Instale únicamente temas cuyo origen y contenido sean de confianza. Un tema puede acceder a la configuración,
la base de datos, los archivos, etc., y también puede modificar las cabeceras HTTP y las cookies.

En `theme.php` escriba solamente el código que devuelve el array y no incluya `echo`, HTML, BOM, espacios en blanco fuera de las etiquetas PHP
ni efectos secundarios como `header()`, `setcookie()` u operaciones de sesión. Si genera alguna salida al cargarse,
las cabeceras de seguridad, las cookies y las redirecciones que noReita envía después
pueden dejar de funcionar debido a `headers already sent`.

## Cambiar también el CSS

Si añade el archivo opcional `theme.css` al directorio del tema, se carga automáticamente después del CSS propio de cada página,
como el del tema padre, la pantalla de administración y las aplicaciones de dibujo.
Escriba solo las reglas que desee cambiar.
El identificador para la caché se genera automáticamente a partir del contenido, así que no hace falta cambiar la versión cada vez que edite el CSS.

```css
body {
  background: #f5f5f5;
}

a {
  color: #004488;
}
```

Los temas simples también pueden heredar unos de otros. Por seguridad, el programa no se inicia si la herencia es circular, si el tema padre no existe
o si hay 9 niveles o más.

## Cambiar solo una parte de las plantillas

Si coloca una plantilla con la misma ruta relativa y el mismo nombre de archivo que en el tema padre, solo ese archivo tiene prioridad.
Las demás plantillas y componentes se cargan del padre.

Por ejemplo, para cambiar solo el componente de hilo de eda, copie
`components/eda_thread.twig` del padre en la siguiente ubicación y edítelo.

```text
noreita/theme/mytheme/components/eda_thread.twig
```

Los temas cuyo padre es eda usan automáticamente Twig, y aquellos cuyo padre es monoreita, BladeOne.
No es necesario volver a indicar en el tema hijo el motor de plantillas ni la lista completa de plantillas.

Para hacer referencia desde una plantilla a imágenes propias u otros archivos del tema hijo, puede usar `theme_active_dir`.
El `theme_dir` de siempre, que sirve para hacer referencia a los recursos estándar del tema padre, es el nombre del directorio del tema padre.

```twig
<img src="theme/{{ theme_active_dir }}/images/logo.png" alt="">
```

## Autodiagnóstico

La comprobación de los temas es de solo lectura. Ejecútela en un entorno local.

```sh
php plugins/check-theme.php --root=noreita --theme=mytheme
php plugins/check-theme.php --root=noreita --theme=mytheme --json
```

Se comprueban el manifiesto del tema padre, las plantillas y los recursos obligatorios, la sintaxis Twig/BladeOne del tema hijo,
las referencias a componentes y el `theme.css`, si existe. En el caso de BladeOne, también se analiza la sintaxis
del PHP compilado. Si hay errores, el código de salida es 1;
si falla el propio diagnóstico, es 2.

## Compatibilidad con el formato anterior

eda y monoreita son temas completos que tienen `theme_conf.php` y `theme_manifest.php`.
Si desarrolla un tema completo nuevo, puede describir en estos archivos el motor de plantillas, los nombres de las plantillas de todas las pantallas,
los recursos obligatorios y las versiones compatibles.

Los temas completos existentes siguen funcionando sin cambios en v4.2. Para los cambios habituales de colores o los cambios parciales de diseño,
no duplique un tema completo: use un tema simple.

El `.htaccess` de la raíz deniega el acceso HTTP directo a `theme.php`, `theme_conf.php`, `theme_manifest.php` y las plantillas
Twig y BladeOne. No es necesario crear un `.htaccess` para cada tema simple.
En nginx, `.htaccess` no funciona, así que siga `docs/es/requirements.md` y añada las mismas reglas de denegación
a la configuración del servidor.
