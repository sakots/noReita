# 制作 noReita 主题

[日本語](../themes.md) · [English](../en/themes.md) · 简体中文 · [繁體中文](../zh-Hant/themes.md) · [한국어](../ko/themes.md) · [Español](../es/themes.md) · [Português](../pt/themes.md)

在 noReita v4.2 及以后版本中，推荐使用以现有主题为父主题的简易主题。
简易主题唯一必需的文件是 `theme.php`。如果还要更改配色，可以添加可选的 `theme.css`。

## 最小主题

例如，以最小构成制作 `mytheme` 时，只需如下放置 `theme.php`。
如果从复制 `noreita/theme/starter/` 开始，在不更改配色的情况下，可以删除附带的 `theme.css`。

```text
noreita/theme/mytheme/
└── theme.php
```

`theme.php` 只需指定父主题即可运行。`name` 和 `version` 可以省略，此时分别使用目录名称和 `1.0.0`。

```php
<?php
return [
  'extends' => 'eda',
];
```

如需明确指定，请按以下方式编写。在 `extends` 中指定要继承的主题的目录名称，例如 `eda` 或 `monoreita`。

```php
<?php
return [
  'name' => 'My Theme',
  'version' => '1.0.0',
  'extends' => 'eda',
];
```

将 `config.local.php` 的 `paths.theme` 改为所创建的目录名称后即可生效。

```php
'paths' => [
  'theme' => 'mytheme',
],
```

## 安全注意事项

`theme.php` 不是设置数据，而是以与 noReita 本体相同的权限执行的 PHP 代码。
请只安装发布来源和内容均可信赖的主题。主题可以访问设置、数据库、文件等，也可以更改 HTTP 标头和 Cookie。

`theme.php` 中请只编写返回数组的处理，不要包含 `echo`、HTML、BOM、PHP 标签外的空白、`header()`、`setcookie()`、会话操作等副作用。如果在加载时产生输出，noReita 之后发送的安全标头、Cookie 和重定向可能会因 `headers already sent` 而失效。

## 同时更改 CSS

在主题的目录中添加可选的 `theme.css` 后，它会在父主题、管理页面、绘图应用等页面专用的 CSS 之后自动加载。
只需编写想要更改的规则。
缓存用的标识符会根据内容自动生成，因此无需在每次编辑 CSS 时更改版本。

```css
body {
  background: #f5f5f5;
}

a {
  color: #004488;
}
```

简易主题之间也可以继承。如果继承关系存在循环、父主题不存在，或者层级达到 9 层以上，为安全起见将不会启动。

## 只更改部分模板

如果以与父主题相同的相对路径和文件名放置模板，则只有该文件会优先使用。
其他模板和组件会从父主题加载。

例如，如果只更改 eda 的主题帖部件，请将父主题的 `components/eda_thread.twig` 复制到以下位置并进行编辑。

```text
noreita/theme/mytheme/components/eda_thread.twig
```

以 eda 为父主题的主题会自动使用 Twig，以 monoreita 为父主题的主题会自动使用 BladeOne。
无需在子主题一侧重复指定模板引擎或全部模板的列表。

如需从模板引用子主题中的自定义图片等，可以使用 `theme_active_dir`。
用于引用父主题标准资源的原有 `theme_dir`，是父主题的目录名称。

```twig
<img src="theme/{{ theme_active_dir }}/images/logo.png" alt="">
```

## 自我诊断

主题检查是只读的。请在本地环境中运行。

```sh
php plugins/check-theme.php --root=noreita --theme=mytheme
php plugins/check-theme.php --root=noreita --theme=mytheme --json
```

它会检查父主题的清单、必需的模板和资源、子主题的 Twig／BladeOne 语法、组件引用，以及已放置的 `theme.css`。对于 BladeOne，还会对编译后的 PHP 进行语法分析。如果存在错误，退出代码为 1；如果诊断本身失败，退出代码为 2。

## 与旧格式的兼容性

eda 和 monoreita 是带有 `theme_conf.php` 和 `theme_manifest.php` 的完整主题。
新开发完整主题时，可以在这些文件中写入模板引擎、所有页面的模板名称、必需的资源和支持的版本。

现有的完整主题在 v4.2 中仍可照常运行。对于一般的配色更改或局部的布局更改，请使用简易主题，而不要复制完整主题。

根目录的 `.htaccess` 会拒绝通过 HTTP 直接访问 `theme.php`、`theme_conf.php`、`theme_manifest.php` 以及 Twig 和 BladeOne 的模板。无需为每个简易主题创建 `.htaccess`。
在 nginx 中 `.htaccess` 不起作用，因此请按照 `docs/zh-Hans/requirements.md` 将相同的拒绝规则添加到服务器设置中。
