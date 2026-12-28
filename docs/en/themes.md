# Creating noReita themes

[日本語](../themes.md) · English · [简体中文](../zh-Hans/themes.md) · [繁體中文](../zh-Hant/themes.md) · [한국어](../ko/themes.md) · [Español](../es/themes.md) · [Português](../pt/themes.md)

For noReita v4.2 and later, we recommend simple themes, which specify an existing theme as their parent.
The only file a simple theme requires is `theme.php`. To change the colors as well, add an optional
`theme.css`.

## Minimal theme

For example, to create `mytheme` with the minimum configuration, place only `theme.php` as shown below.
If you start by copying `noreita/theme/starter/` and do not change the colors, you can delete the bundled
`theme.css`.

```text
noreita/theme/mytheme/
└── theme.php
```

`theme.php` works if you specify only the parent theme. `name` and `version` can be omitted,
in which case the directory name and `1.0.0` are used, respectively.

```php
<?php
return [
  'extends' => 'eda',
];
```

To specify them explicitly, write the following. For `extends`, give the directory name of the theme to inherit from,
such as `eda` or `monoreita`.

```php
<?php
return [
  'name' => 'My Theme',
  'version' => '1.0.0',
  'extends' => 'eda',
];
```

To enable the theme, change `paths.theme` in `config.local.php` to the name of the directory you created.

```php
'paths' => [
  'theme' => 'mytheme',
],
```

## Safety precautions

`theme.php` is not configuration data but PHP code that runs with the same permissions as noReita itself.
Install a theme only if you can trust both its source and its contents. A theme can access the settings,
database, files, and more, and can also change HTTP headers and cookies.

In `theme.php`, write only code that returns an array, and do not include `echo`, HTML, a BOM, whitespace outside the PHP tags,
or side effects such as `header()`, `setcookie()`, or session operations. If it produces output when loaded,
the security headers, cookies, and redirects that noReita sends later may stop working because of
`headers already sent`.

## Changing the CSS as well

If you add an optional `theme.css` to the theme directory, it is loaded automatically after the CSS of the parent theme
and page-specific CSS such as that of the administration screen and drawing apps.
Write only the rules you want to change.
A cache identifier is generated automatically from the contents, so you do not need to change the version every time you edit the CSS.

```css
body {
  background: #f5f5f5;
}

a {
  color: #004488;
}
```

Simple themes can also inherit from each other. For safety, the board does not start if the inheritance is circular, if a parent does not exist,
or if there are nine or more levels.

## Changing only some of the templates

If you place a template with the same relative path and file name as in the parent theme, only that file takes precedence.
All other templates and components are loaded from the parent.

For example, to change only the thread component of eda, copy the parent's
`components/eda_thread.twig` to the following location and edit it.

```text
noreita/theme/mytheme/components/eda_thread.twig
```

Themes whose parent is eda automatically use Twig, and themes whose parent is monoreita automatically use BladeOne.
You do not need to specify the template engine or the full list of templates again in the child theme.

To refer to the child theme's own images and other files from a template, use `theme_active_dir`.
The existing `theme_dir`, which refers to the parent theme's standard assets, is the directory name of the parent theme.

```twig
<img src="theme/{{ theme_active_dir }}/images/logo.png" alt="">
```

## Self-diagnosis

The theme check is read-only. Run it in your local environment.

```sh
php plugins/check-theme.php --root=noreita --theme=mytheme
php plugins/check-theme.php --root=noreita --theme=mytheme --json
```

It checks the parent theme's manifest, the required templates and assets, the child theme's Twig/BladeOne syntax,
component references, and `theme.css` if present. For BladeOne, the compiled PHP is also
parsed for syntax. The exit code is 1 if there are errors,
and 2 if the diagnosis itself fails.

## Compatibility with the earlier format

eda and monoreita are full themes that have `theme_conf.php` and `theme_manifest.php`.
When developing a new full theme, you can describe the template engine, the template names for all screens,
the required assets, and the supported version in these files.

Existing full themes work as they are in v4.2. For ordinary color changes and partial layout changes,
use a simple theme instead of duplicating a full theme.

The root `.htaccess` denies direct HTTP access to `theme.php`, `theme_conf.php`, `theme_manifest.php`, and Twig and BladeOne
templates. You do not need to create an `.htaccess` for each simple theme.
Because `.htaccess` does not work on nginx, add the same denial rules to the
server configuration as described in `docs/en/requirements.md`.
