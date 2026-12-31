<?php
declare(strict_types=1);

const PTIME_D = '日';
const PTIME_H = '時間';
const PTIME_M = '分';
const PTIME_S = '秒';

require_once dirname(__DIR__) . '/noreita/config_loader.inc.php';
require_once dirname(__DIR__) . '/noreita/bootstrap.php';
require_once dirname(__DIR__) . '/noreita/vendor/autoload.php';
$config_defaults = require dirname(__DIR__) . '/noreita/config.php';
Config::initializeForTesting($config_defaults, [
  'admin' => ['password' => 'smoke-test-admin'],
  'site' => ['base_url' => 'https://smoke.example/'],
  'identity' => ['cycle' => 0, 'seed' => 'smoke-test-seed'],
]);

require_once dirname(__DIR__) . '/noreita/functions.php';
require_once dirname(__DIR__) . '/noreita/error_handler.inc.php';
require_once dirname(__DIR__) . '/noreita/request_security.inc.php';
require_once dirname(__DIR__) . '/noreita/request_info.inc.php';
require_once dirname(__DIR__) . '/noreita/save.inc.php';
require_once dirname(__DIR__) . '/noreita/thumbnail.inc.php';
require_once dirname(__DIR__) . '/noreita/external_image.inc.php';
require_once dirname(__DIR__) . '/noreita/database.inc.php';
require_once dirname(__DIR__) . '/noreita/api.inc.php';
require_once dirname(__DIR__) . '/noreita/initialization.inc.php';
require_once dirname(__DIR__) . '/noreita/theme/eda/theme_settings.php';
require_once dirname(__DIR__) . '/noreita/image.inc.php';
require_once dirname(__DIR__) . '/noreita/post.inc.php';
require_once dirname(__DIR__) . '/noreita/share.inc.php';
require_once dirname(__DIR__) . '/noreita/misskey_security.inc.php';
require_once dirname(__DIR__) . '/noreita/template_engine.inc.php';
require_once dirname(__DIR__) . '/noreita/theme_manifest.inc.php';
require_once dirname(__DIR__) . '/plugins/check-image-consistency.php';
require_once dirname(__DIR__) . '/scripts/migrate-config-v3.php';

$passed = 0;
$failed = 0;

function smoke_test(string $name, callable $test): void {
  global $passed, $failed;

  try {
    if ($test() !== true) {
      throw new RuntimeException('test returned false');
    }
    echo "PASS: {$name}\n";
    $passed++;
  } catch (Throwable $e) {
    echo "FAIL: {$name} ({$e->getMessage()})\n";
    $failed++;
  }
}

smoke_test('minimum PHP version is 8.2', static function (): bool {
  return NOREITA_MIN_PHP_VERSION === '8.2.0'
    && NOREITA_MIN_PHP_VERSION_ID === 80200
    && PHP_VERSION_ID >= NOREITA_MIN_PHP_VERSION_ID;
});

smoke_test('BladeOne and Twig render through the template engine abstraction', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_templates_' . bin2hex(random_bytes(8));
  $views = $root . DIRECTORY_SEPARATOR . 'views';
  $overrides = $root . DIRECTORY_SEPARATOR . 'overrides';
  $cache = $root . DIRECTORY_SEPARATOR . 'cache';
  if (!mkdir($views, 0700, true) || !mkdir($overrides, 0700, true) || !mkdir($cache, 0700, true)) return false;
  try {
    if (file_put_contents($views . DIRECTORY_SEPARATOR . 'sample.blade.php', 'Hello {{ $name }}') === false
      || file_put_contents($views . DIRECTORY_SEPARATOR . 'sample.twig', 'Hello {{ name }}') === false
      || file_put_contents($views . DIRECTORY_SEPARATOR . 'fallback.blade.php', 'Fallback {{ $name }}') === false
      || file_put_contents($overrides . DIRECTORY_SEPARATOR . 'sample.twig', 'Override {{ name }}') === false) return false;
    $blade = TemplateEngineFactory::create('blade', [$overrides, $views], $cache);
    $twig = TemplateEngineFactory::create('twig', [$overrides, $views], $cache);
    try {
      TemplateEngineFactory::create('unknown', $views, $cache);
      return false;
    } catch (InvalidArgumentException $e) {
      // Expected: only configured engines may be selected.
    }
    return $blade->render('sample', ['name' => 'BladeOne']) === 'Hello BladeOne'
      && $twig->render('sample', ['name' => 'Twig']) === 'Override Twig'
      && $twig->render('fallback', ['name' => 'BladeOne']) === 'Fallback BladeOne';
  } finally {
    if (is_dir($root)) {
      $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
      );
      foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
      }
      rmdir($root);
    }
  }
});

smoke_test('both themes limit animation links to supported tool names', static function (): bool {
  $cache = sys_get_temp_dir() . '/noreita_animation_links_' . bin2hex(random_bytes(8));
  mkdir($cache, 0700, true);
  try {
    foreach (['eda' => 'twig', 'monoreita' => 'blade'] as $theme => $type) {
      mkdir($cache . '/' . $theme, 0700);
      $engine = TemplateEngineFactory::create($type, dirname(__DIR__) . '/noreita/theme/' . $theme . '/components', $cache . '/' . $theme);
      foreach (['Oya' => 'bbsline', 'Rep' => 'res'] as $component => $key) {
        foreach (['neo', 'PaintBBS NEO', 'ShiPainter NEO', 'Tegaki', 'Tegaki.js', 'litaChix', 'Klecks', 'Upload', ''] as $tool) {
          foreach (['new', 'img'] as $ctype) {
            foreach (['record.pch', ''] as $animation) {
              $post = ['tool' => $tool, 'img_w' => 4, 'img_h' => 3, 'psec' => 0, 'utime' => '',
                'nsfw' => 0, 'picfile' => 'record.png', 'thumb' => '', 'pchfile' => $animation, 'ctype' => $ctype];
              $html = $engine->render($theme . '_thread' . $component . 'Picfile', [
                $key => $post, 'display_painttime' => false, 'path' => 'img/', 'self' => 'index.php', 'use_continue' => false,
                'use_misskey_note' => false,
              ]);
              $expected = in_array($tool, ['neo', 'PaintBBS NEO', 'ShiPainter NEO', 'Tegaki', 'Tegaki.js'], true)
                && $ctype !== 'img' && $animation !== '';
              if (str_contains($html, '?mode=anime') !== $expected) {
                throw new RuntimeException($theme . '/' . $component . ': unexpected animation link for ' . $tool);
              }
            }
          }
        }
      }
    }
    return true;
  } finally {
    $iterator = new RecursiveIteratorIterator(
      new RecursiveDirectoryIterator($cache, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
      $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($cache);
  }
});

smoke_test('both themes preserve zero image alt and escape descriptions', static function (): bool {
  $ui = (new BoardTranslation('ja'))->ui();
  $cache = sys_get_temp_dir() . '/noreita_image_alt_' . bin2hex(random_bytes(8));
  mkdir($cache, 0700, true);
  try {
    foreach (['eda' => 'twig', 'monoreita' => 'blade'] as $theme => $type) {
      mkdir($cache . '/' . $theme, 0700);
      $engine = TemplateEngineFactory::create($type, dirname(__DIR__) . '/noreita/theme/' . $theme . '/components', $cache . '/' . $theme);
      foreach (['Oya' => 'bbsline', 'Rep' => 'res'] as $component => $key) {
        foreach (['0', '<説明 "画像">', ''] as $description) {
          foreach ([[0, 'record.png', ''], [0, 'record.png', 'thumb.png'],
            [1, 'record.png', 'thumb.png'], [1, 'record.avif', '']] as [$nsfw, $image, $thumbnail]) {
            $post = ['tool' => '', 'img_w' => 4, 'img_h' => 3, 'psec' => 0, 'utime' => '',
              'nsfw' => $nsfw, 'picfile' => $image, 'thumb' => $thumbnail, 'pchfile' => '',
              'a_name' => '作者', 'sub' => '件名', 'image_alt' => $description];
            $html = $engine->render($theme . '_thread' . $component . 'Picfile', [
              $key => $post, 'display_painttime' => false, 'path' => 'img/', 'self' => 'index.php',
              'use_continue' => false, 'use_misskey_note' => false, 'ui' => $ui,
            ]);
            $expected = $description !== '' ? $description : '投稿画像（作者）: 件名';
            if (!str_contains($html, 'alt="' . htmlspecialchars($expected, ENT_QUOTES, 'UTF-8') . '"')) {
              throw new RuntimeException($theme . '/' . $component . ': unexpected image alt');
            }
          }
        }
      }
    }
    return true;
  } finally {
    $iterator = new RecursiveIteratorIterator(
      new RecursiveDirectoryIterator($cache, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
      $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($cache);
  }
});

smoke_test('eda Twig theme templates compile', static function (): bool {
  $views = dirname(__DIR__) . '/noreita/theme/eda';
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_eda_twig_' . bin2hex(random_bytes(8));
  $cache = $root . DIRECTORY_SEPARATOR . 'cache';
  if (!is_dir($views) || !mkdir($cache, 0700, true)) return false;
  try {
    $engine = TemplateEngineFactory::create('twig', $views, $cache);
    if (!$engine instanceof TwigTemplateEngine) return false;
    $count = 0;
    $prefix = strlen($views) + 1;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views, FilesystemIterator::SKIP_DOTS)) as $file) {
      $path = $file->getPathname();
      if (!$file->isFile() || !str_ends_with($path, '.twig')) continue;
      $engine->validate(substr($path, $prefix, -5));
      $count++;
    }
    return $count > 0;
  } finally {
    if (is_dir($root)) {
      $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
      );
      foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
      }
      rmdir($root);
    }
  }
});

smoke_test('monoreita templates compile to valid PHP with pipes enabled', static function (): bool {
  $theme = dirname(__DIR__) . '/noreita/theme/monoreita';
  $blade = new \eftec\bladeone\BladeOne($theme, sys_get_temp_dir(), \eftec\bladeone\BladeOne::MODE_AUTO);
  $blade->pipeEnable = true;
  foreach ([...glob($theme . '/*.blade.php'), ...glob($theme . '/components/*.blade.php')] as $template) {
    token_get_all($blade->compileString((string)file_get_contents($template)), TOKEN_PARSE);
  }
  return true;
});

smoke_test('asynchronous paint replacements display the returned edit form', static function (): bool {
  $root = dirname(__DIR__) . '/noreita/theme';
  $templates = [
    'eda/components/eda_paintKlecks.twig',
    'eda/components/eda_paintTegaki.twig',
    'eda/components/eda_paintAxnos.twig',
    'monoreita/components/monoreita_paintKlecks.blade.php',
    'monoreita/components/monoreita_paintTegaki.blade.php',
    'monoreita/components/monoreita_paintAxnos.blade.php',
  ];
  foreach ($templates as $template) {
    $source = file_get_contents($root . DIRECTORY_SEPARATOR . $template);
    if (!is_string($source)
      || !str_contains($source, 'formData.append("mode", "picrep")')
      || !str_contains($source, "new DOMParser().parseFromString(text, 'text/html')")
      || !str_contains($source, 'document.head.replaceWith(nextDocument.head)')
      || !str_contains($source, 'document.body.replaceWith(nextDocument.body)')
      || str_contains($source, 'document.write(')) {
      return false;
    }
  }
  return true;
});

smoke_test('main templates render trusted configured head scripts', static function (): bool {
  $root = dirname(__DIR__) . '/noreita/theme';
  $templates = ['eda/eda_main.twig', 'monoreita/monoreita_main.blade.php'];
  foreach ($templates as $template) {
    $source = file_get_contents($root . DIRECTORY_SEPARATOR . $template);
    if (!is_string($source) || !str_contains($source, 'head_scripts')) return false;
  }
  $config = require dirname(__DIR__) . '/noreita/config.php';
  return $config['site']['head_scripts'] === [];
});

smoke_test('post image templates provide a clipboard copy link', static function (): bool {
  $root = dirname(__DIR__) . '/noreita/theme';
  $templates = [
    'eda/components/eda_threadOyaPicfile.twig',
    'eda/components/eda_threadRepPicfile.twig',
    'monoreita/components/monoreita_threadOyaPicfile.blade.php',
    'monoreita/components/monoreita_threadRepPicfile.blade.php',
  ];
  foreach ($templates as $template) {
    $source = file_get_contents($root . DIRECTORY_SEPARATOR . $template);
    if (!is_string($source) || !str_contains($source, 'class="copy-image"')
      || !str_contains($source, 'data-image-url')
      || !str_contains($source, 'class="copy-image-label"')) return false;
  }
  $script = file_get_contents(dirname(__DIR__) . '/noreita/assets/js/imageClipboard.js');
  if (!is_string($script) || !str_contains($script, 'ClipboardItem')
    || !str_contains($script, "'image/png'")
    || !str_contains($script, "querySelector('.copy-image-label')")) return false;
  return true;
});

smoke_test('simple theme stylesheets load after page-specific styles', static function (): bool {
  $themes = [
    [
      'directory' => dirname(__DIR__) . '/noreita/theme/eda',
      'pattern' => '*.twig',
      'head' => 'components/eda_headCss.twig',
      'custom' => 'components/eda_customCss.twig',
    ],
    [
      'directory' => dirname(__DIR__) . '/noreita/theme/monoreita',
      'pattern' => '*.blade.php',
      'head' => 'components.monoreita_headCss',
      'custom' => 'components.monoreita_customCss',
    ],
  ];
  $checked = 0;
  foreach ($themes as $theme) {
    foreach (glob($theme['directory'] . DIRECTORY_SEPARATOR . $theme['pattern']) ?: [] as $template) {
      $source = file_get_contents($template);
      if (!is_string($source) || !str_contains($source, $theme['head'])) continue;
      $head_end = stripos($source, '</head>');
      $custom_position = strpos($source, $theme['custom']);
      if ($head_end === false || $custom_position === false || $custom_position >= $head_end) return false;
      $head = substr($source, 0, $head_end);
      $last_link = strripos($head, '<link rel="stylesheet"');
      $last_style = strripos($head, '<style');
      $last_page_style = max($last_link === false ? -1 : $last_link, $last_style === false ? -1 : $last_style);
      if ($custom_position <= $last_page_style || $custom_position <= strpos($source, $theme['head'])) return false;
      $checked++;
    }
  }
  return $checked === 28;
});

smoke_test('React theme assets use content-addressed cache versions', static function (): bool {
  $root = dirname(__DIR__) . '/noreita';
  $index = file_get_contents($root . '/index.php');
  $template = file_get_contents($root . '/theme/react/monoreita_main.blade.php');
  if (!is_string($index) || !is_string($template)) return false;
  return str_contains($index, "hash_file('sha256', \$active_theme_script)")
    && str_contains($template, "@include('components.monoreita_customCss')")
    && str_contains($template, 'react-board.js?v={{$theme_active_asset_version}}')
    && !str_contains($template, '?v=1.0.0');
});

smoke_test('theme manifests and diagnostics detect theme integrity problems', static function (): bool {
  $eda = dirname(__DIR__) . '/noreita/theme/eda';
  $manifest = ThemeManifest::load($eda);
  $runtime = [
    'id' => $manifest['id'], 'version' => $manifest['version'], 'engine' => $manifest['engine'],
    'templates' => $manifest['templates'],
  ];
  $report = ThemeDiagnostics::inspect($eda, $manifest, $runtime);
  if ($report['summary']['errors'] !== 0 || $report['summary']['templates_checked'] !== 15) return false;
  $invalid = $manifest;
  $invalid['assets']['css'][] = 'css/missing-theme-asset.css';
  $invalid_report = ThemeDiagnostics::inspect($eda, $invalid, $runtime);
  return $invalid_report['summary']['errors'] > 0
    && in_array('missing_asset', array_column($invalid_report['issues'], 'code'), true);
});

smoke_test('Blade diagnostics reject syntax errors and double-quoted missing includes', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_blade_diagnostic_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700, true)) return false;
  try {
    $template = <<<'BLADE'
@include("components.missing")
@if (true)
<p>missing endif</p>
BLADE;
    if (file_put_contents($directory . DIRECTORY_SEPARATOR . 'main.blade.php', $template) === false) return false;
    $manifest = [
      'format' => 1,
      'id' => 'invalid-blade',
      'name' => 'Invalid Blade',
      'version' => '1.0.0',
      'engine' => 'blade',
      'requires' => ['php' => '8.1.0', 'noreita' => '4.2.0'],
      'templates' => ['main' => 'main'],
      'assets' => ['css' => [], 'javascript' => []],
      'legacy' => false,
    ];
    $runtime = [
      'id' => 'invalid-blade',
      'version' => '1.0.0',
      'engine' => 'blade',
      'templates' => ['main' => 'main'],
    ];
    $report = ThemeDiagnostics::inspect($directory, $manifest, $runtime);
    $codes = array_column($report['issues'], 'code');
    $base_errors_detected = in_array('missing_component', $codes, true)
      && in_array('blade_syntax', $codes, true);

    $base_directory = $directory . DIRECTORY_SEPARATOR . 'base';
    $override_directory = $directory . DIRECTORY_SEPARATOR . 'override';
    if (!mkdir($base_directory, 0700) || !mkdir($override_directory, 0700)
      || file_put_contents($base_directory . DIRECTORY_SEPARATOR . 'main.blade.php', '<p>valid</p>') === false
      || file_put_contents($override_directory . DIRECTORY_SEPARATOR . 'main.blade.php', $template) === false) {
      return false;
    }
    $override_report = ThemeDiagnostics::inspectRuntime([
      'base_directory' => $base_directory,
      'manifest' => $manifest,
      'base_metadata' => $runtime,
      'simple' => true,
      'engine' => 'blade',
      'view_directories' => [$override_directory, $base_directory],
      'stylesheet_themes' => [],
    ]);
    $override_codes = array_column($override_report['issues'], 'code');
    return $base_errors_detected
      && in_array('missing_component', $override_codes, true)
      && in_array('blade_syntax', $override_codes, true);
  } finally {
    if (is_dir($directory)) {
      $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
      );
      foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
      }
      rmdir($directory);
    }
  }
});

smoke_test('simple themes inherit templates, engine, assets, and diagnostics from a parent', static function (): bool {
  $themes = dirname(__DIR__) . '/noreita/theme';
  $runtime = ThemeRuntime::load($themes, 'starter');
  $report = ThemeDiagnostics::inspectRuntime($runtime);
  return $runtime['id'] === 'starter'
    && $runtime['name'] === 'starter'
    && $runtime['version'] === '1.0.0'
    && $runtime['base_id'] === 'eda'
    && $runtime['engine'] === 'twig'
    && count($runtime['view_directories']) === 2
    && $runtime['view_directories'][0] === $themes . '/starter'
    && $runtime['view_directories'][1] === $themes . '/eda'
    && count($runtime['stylesheet_themes']) === 1
    && $runtime['stylesheet_themes'][0]['id'] === 'starter'
    && str_starts_with($runtime['stylesheet_themes'][0]['version'], '1.0.0-')
    && $report['summary']['errors'] === 0;
});

smoke_test('simple themes reject cycles, unsafe parents, and unknown settings', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_theme_inheritance_' . bin2hex(random_bytes(8));
  $a = $root . DIRECTORY_SEPARATOR . 'a';
  $b = $root . DIRECTORY_SEPARATOR . 'b';
  if (!mkdir($a, 0700, true) || !mkdir($b, 0700, true)) return false;
  try {
    file_put_contents($a . DIRECTORY_SEPARATOR . 'theme.php', "<?php return ['extends' => 'b'];\n");
    file_put_contents($b . DIRECTORY_SEPARATOR . 'theme.php', "<?php return ['extends' => 'a'];\n");
    try {
      ThemeRuntime::load($root, 'a');
      return false;
    } catch (ThemeManifestException $e) {
      if (!str_contains($e->getMessage(), 'cycle')) return false;
    }
    file_put_contents($a . DIRECTORY_SEPARATOR . 'theme.php', "<?php return ['extends' => '../eda'];\n");
    try {
      ThemeRuntime::load($root, 'a');
      return false;
    } catch (ThemeManifestException $e) {
      // Expected.
    }
    file_put_contents($a . DIRECTORY_SEPARATOR . 'theme.php', "<?php return ['extends' => 'b', 'engine' => 'twig'];\n");
    try {
      ThemeRuntime::load($root, 'a');
      return false;
    } catch (ThemeManifestException $e) {
      return str_contains($e->getMessage(), 'unknown setting');
    }
  } finally {
    foreach ([$a, $b] as $directory) {
      $definition = $directory . DIRECTORY_SEPARATOR . 'theme.php';
      if (is_file($definition)) unlink($definition);
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('required PHP extensions', static function (): bool {
  foreach (['curl', 'gd', 'mbstring', 'pdo_sqlite'] as $extension) {
    if (!extension_loaded($extension)) {
      throw new RuntimeException("missing extension: {$extension}");
    }
  }
  return true;
});

smoke_test('configuration overrides defaults and replaces list values', static function (): bool {
  $defaults = require dirname(__DIR__) . '/noreita/config.php';
  $resolved = Config::resolve($defaults, [
    'admin' => ['password' => 'configured-admin', 'login' => ['max_failures' => 9]],
    'site' => [
      'base_url' => 'https://configured.example/',
      'head_scripts' => ['<script src="https://analytics.example/script.js"></script>'],
    ],
    'features' => [
      'nsfw' => false,
      'image_upload' => false,
      'diary_mode' => true,
      'diary_allow_public_replies' => false,
    ],
    'social' => ['servers' => [['Local', 'https://social.example']]],
    'security' => ['trusted_proxies' => ['192.0.2.10', '2001:db8:1234::/48']],
  ]);
  return $resolved['admin']['name'] === '管理人'
    && $resolved['admin']['login']['max_failures'] === 9
    && $resolved['features']['nsfw'] === false
    && $resolved['features']['image_upload'] === false
    && $resolved['features']['diary_mode'] === true
    && $resolved['features']['diary_allow_public_replies'] === false
    && $resolved['debug']['enabled'] === false && $resolved['debug']['allowed_ips'] === []
    && $resolved['security']['trusted_proxies'] === ['192.0.2.10', '2001:db8:1234::/48']
    && $resolved['site']['head_scripts'] === ['<script src="https://analytics.example/script.js"></script>']
    && $resolved['social']['servers'] === [['Local', 'https://social.example']];
});

smoke_test('configuration parser preserves PHP numeric literal values and types', static function (): bool {
  $cases = [
    ['0', 0], ['42', 42], ['0644', 0644], ['0o644', 0644], ['0O644', 0644],
    ['0xFF', 255], ['0Xff', 255], ['0b1010', 10], ['0B1010', 10],
    ['1_000', 1000], ['0_644', 0644], ['0o6_44', 0644],
    ['0xF_F', 255], ['0b10_10', 10],
    ['1_234.5_6e+2', 123456.0], ['.5', 0.5], ['1.', 1.0], ['1e-3', 0.001],
    ['-0644', -0644], ['+0xFF', 255], ['-1_234.5_6e+2', -123456.0],
    [(string)PHP_INT_MAX, PHP_INT_MAX], ['0x' . dechex(PHP_INT_MAX), PHP_INT_MAX],
    ['18446744073709551616', 18446744073709551616.0],
    ['0x1_0000_0000_0000_0000', 18446744073709551616.0],
    ['02000000000000000000000', 18446744073709551616.0],
    ['0b1' . str_repeat('0', 64), 18446744073709551616.0],
  ];
  foreach ($cases as [$literal, $expected]) {
    $actual = (new ConfigArrayParser("return ['value' => {$literal}];"))->parse()['value'];
    if ($actual !== $expected) {
      throw new RuntimeException("{$literal}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
  }
  $keys = (new ConfigArrayParser("return ['values' => [0x10 => 'hex', 0b10 => 'binary', 010 => 'octal']];"))->parse();
  return $keys['values'] === [16 => 'hex', 2 => 'binary', 8 => 'octal'];
});

smoke_test('configuration parser rejects invalid numeric literals and executable expressions', static function (): bool {
  foreach (['09', '0o8', '0b102', '0xG', '1__000', '1_', '1_.0', '1e_2', '1 + 2', 'phpinfo()'] as $literal) {
    try {
      (new ConfigArrayParser("return ['value' => {$literal}];"))->parse();
      throw new RuntimeException("Invalid literal accepted: {$literal}");
    } catch (InvalidArgumentException $e) {
      // Expected: submitted configuration must not be executed or silently coerced.
    }
  }
  return true;
});

smoke_test('administrator configuration editor writes validated local overrides only', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_config_editor_' . bin2hex(random_bytes(8));
  if (!mkdir($root, 0700)) return false;
  try {
    $source = dirname(__DIR__) . '/noreita/config.php';
    if (!copy($source, $root . DIRECTORY_SEPARATOR . 'config.php')) return false;
    $defaults = ConfigEditor::defaults($root);
    $source = <<<'PHP'
<?php

return [
  'admin' => ['password' => 'configured-admin'],
  'site' => ['base_url' => 'https://configured.example/', 'title' => '設定済み掲示板'],
  'board' => ['max_threads' => 2_000, 'page_size' => 0x14, 'catalog_size' => 0b110],
  'permissions' => ['public_file' => 0640, 'private_file' => 0o400],
];
PHP;
    ConfigEditor::save($root, $source);
    $local_file = $root . DIRECTORY_SEPARATOR . 'config.local.php';
    if (!is_file($local_file) || (fileperms($local_file) & 0777) !== 0600) return false;
    $overrides = require $local_file;
    $resolved = Config::resolve($defaults, $overrides);
    $invalid_rejected = false;
    try {
      ConfigEditor::save($root, "<?php return ['unknown' => true];");
    } catch (ConfigException $e) {
      $invalid_rejected = true;
    }
    $editable = ConfigEditor::editablePhp();
    return str_starts_with($editable, "<?php\n\nreturn [") && $overrides === [
      'admin' => ['password' => 'configured-admin'],
      'site' => ['base_url' => 'https://configured.example/', 'title' => '設定済み掲示板'],
      'board' => ['max_threads' => 2000, 'page_size' => 20, 'catalog_size' => 6],
      'permissions' => ['public_file' => 416, 'private_file' => 256],
    ] && $resolved['site']['title'] === '設定済み掲示板' && $invalid_rejected;
  } finally {
    foreach (['config.local.php', 'config.php'] as $file) {
      $path = $root . DIRECTORY_SEPARATOR . $file;
      if (is_file($path)) unlink($path);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('diary posting policy restricts new posts and can allow public replies', static function (): bool {
  return DiaryPostPolicy::allows(false, false, false, false)
    && !DiaryPostPolicy::allows(true, true, false, false)
    && DiaryPostPolicy::allows(true, true, false, true)
    && !DiaryPostPolicy::allows(true, false, false, true)
    && DiaryPostPolicy::allows(true, false, true, false);
});

smoke_test('eda theme settings database initializes separately and validates saved colors', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_theme_settings_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $settings = new EdaThemeSettings($directory);
    $defaults = EdaThemeSettings::defaults();
    $presets = EdaThemeSettings::colorPresets();
    $initial_template_data = $settings->templateData();
    $colors = $defaults;
    $colors['pageBackground'] = '#123456';
    $settings->saveColors($colors);
    $stored = $settings->colors();
    $database = new PDO('sqlite:' . $settings->databaseFile());
    $version = (int)$database->query('PRAGMA user_version')->fetchColumn();
    $table_exists = $database->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='theme_settings'")->fetchColumn() !== false;
    $invalid_rejected = false;
    try {
      $settings->saveColors(['pageBackground' => 'invalid']);
    } catch (InvalidArgumentException $e) {
      $invalid_rejected = true;
    }
    $settings->resetColors();
    $result = $stored['pageBackground'] === '#123456'
      && $settings->colors() === [] && $version === 1 && $table_exists && $invalid_rejected
      && $defaults['pageBackground'] === '#cccccc' && $defaults['threadBackground'] === '#99ccff'
      && $defaults['buttonBorder'] === '#3366ff' && $defaults['buttonBorderInset'] === '#003366'
      && array_keys($presets) === ['mono', 'dark', 'deep', 'dev', 'mayo', 'pop', 'red', 'reita', 'sql']
      && $presets['dark']['pageBackground'] === '#111111' && $presets['dark']['threadText'] === '#eeeecc'
      && $presets['sql']['pageBackground'] === '#ffffef' && $presets['pop']['pageBackgroundEnd'] === '#3cb359'
      && $initial_template_data['theme_colors']['pageBackground'] === '#cccccc'
      && (fileperms($settings->databaseFile()) & 0777) === 0600;
    $database = null;
    unset($settings);
    return $result;
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . 'theme_settings.db*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('configuration rejects unknown keys, invalid types, and unsafe ranges', static function (): bool {
  $defaults = require dirname(__DIR__) . '/noreita/config.php';
  $invalid = [
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'unknown' => true],
    ['admin' => ['password' => 'configured-admin', 'threads_per_page' => '50'], 'site' => ['base_url' => 'https://configured.example/']],
    ['admin' => ['password' => 'configured-admin', 'threads_per_page' => 101], 'site' => ['base_url' => 'https://configured.example/']],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'board' => ['catalog_size' => 0]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'board' => ['catalog_size' => 201]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'board' => ['page_size' => 0]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'board' => ['page_size' => -1]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'board' => ['max_threads' => 0]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'board' => ['max_threads' => -1]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'limits' => ['paint_request_kb' => 32769]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'limits' => ['paint_image_kb' => 2048, 'paint_work_kb' => 4096, 'paint_request_kb' => 1024]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'security' => ['trusted_proxies' => ['not-an-ip']]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'security' => ['trusted_proxies' => ['0.0.0.0/0']]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'security' => ['trusted_proxies' => ['2001:db8::/129']]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'debug' => ['allowed_ips' => ['not-an-ip']]],
    ['admin' => ['password' => 'admin_pass'], 'site' => ['base_url' => 'https://configured.example/']],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://example.com/noreita/']],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'spam' => ['comment_score_threshold' => -1]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'spam' => ['comment_score_rules' => [['valid', 0]]]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/'], 'spam' => ['comment_score_rules' => [['[', 1]]]],
    ['admin' => ['password' => 'configured-admin'], 'site' => ['base_url' => 'https://configured.example/', 'head_scripts' => [false]]],
  ];
  foreach ($invalid as $override) {
    try {
      Config::resolve($defaults, $override);
      return false;
    } catch (ConfigException $e) {
      if (str_contains($e->getMessage(), 'configured-admin')) return false;
    }
  }
  $minimum = Config::resolve($defaults, [
    'admin' => ['password' => 'configured-admin'],
    'site' => ['base_url' => 'https://configured.example/'],
    'board' => ['catalog_size' => 1, 'page_size' => 1, 'max_threads' => 1],
  ]);
  $maximum = Config::resolve($defaults, [
    'admin' => ['password' => 'configured-admin'],
    'site' => ['base_url' => 'https://configured.example/'],
    'board' => ['catalog_size' => 200],
  ]);
  return $minimum['board']['catalog_size'] === 1 && $maximum['board']['catalog_size'] === 200
    && $minimum['board']['page_size'] === 1 && $maximum['board']['page_size'] === 10
    && $minimum['board']['max_threads'] === 1 && $maximum['board']['max_threads'] === 1000;
});

smoke_test('log settings reject values outside the effective retention and rotation limits', static function (): bool {
  $defaults = Config::all();
  foreach (['error_log', 'audit_log'] as $group) {
    foreach (['retention_days' => [1, 3650], 'max_bytes' => [65536, 104857600], 'max_files_per_day' => [1, 100]] as $key => [$min, $max]) {
      foreach ([$min - 1, $min, $max, $max + 1] as $value) {
        $valid = $min <= $value && $value <= $max;
        try {
          $resolved = Config::resolve($defaults, [$group => [$key => $value]]);
          if (!$valid || $resolved[$group][$key] !== $value) return false;
        } catch (ConfigException $e) {
          if ($valid || !str_contains($e->getMessage(), "{$group}.{$key}")) return false;
        }
      }
    }
  }
  return true;
});

smoke_test('upload input limits may be smaller than resize dimensions', static function (): bool {
  $defaults = require dirname(__DIR__) . '/noreita/config.php';
  foreach ([false, true] as $enabled) {
    foreach ([['image_width' => 1000], ['image_height' => 1000], ['image_width' => 1000, 'image_height' => 1000]] as $limits) {
      $resolved = Config::resolve($defaults, [
        'admin' => ['password' => 'configured-admin'],
        'site' => ['base_url' => 'https://configured.example/'],
        'features' => ['image_upload' => $enabled],
        'limits' => $limits,
      ]);
      foreach ($limits as $key => $value) {
        if ($resolved['limits'][$key] !== $value) return false;
      }
      if ($resolved['limits']['upload_resize_width'] !== $defaults['limits']['upload_resize_width']
        || $resolved['limits']['upload_resize_height'] !== $defaults['limits']['upload_resize_height']) return false;
    }
  }
  return true;
});

smoke_test('v3 configuration is converted to a validated local override', static function (): bool {
  $file = tempnam(sys_get_temp_dir(), 'noreita_v3_config_');
  if ($file === false) return false;
  $source = <<<'PHP'
<?php
$admin_pass = 'migrated-admin';
$admin_name = '旧管理人';
$servers = [['移行先', 'https://social.example']];
const BASE = 'https://board.example/';
const ID_SEED = 'migrated-id-seed';
const CRYPT_PASS = 'migrated-paint-key';
const USE_NSFW = 0;
const SNS_WINDOW_WIDTH = '720';
PHP;
  try {
    if (file_put_contents($file, $source) === false) return false;
    $defaults = require dirname(__DIR__) . '/noreita/config.php';
    $overrides = migration_convert(migration_read_legacy($file), $defaults);
    $resolved = Config::resolve($defaults, $overrides);
    return $resolved['admin']['password'] === 'migrated-admin'
      && $resolved['admin']['name'] === '旧管理人'
      && $resolved['site']['base_url'] === 'https://board.example/'
      && $resolved['features']['nsfw'] === false
      && $resolved['social']['window_width'] === 720
      && $resolved['social']['servers'] === [['移行先', 'https://social.example']];
  } finally {
    if (is_file($file)) unlink($file);
  }
});

smoke_test('error logs rotate at capacity and expired files are cleaned safely', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_error_logs_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $locked_handle = null;
  try {
    if (!ErrorLogStorage::append($directory, '20260805', "first\n", 10, 2)
      || !ErrorLogStorage::append($directory, '20260805', "second\n", 10, 2)
      || ErrorLogStorage::append($directory, '20260805', "third\n", 10, 2)) {
      return false;
    }
    if ((string)file_get_contents($directory . '/error-20260805.log') !== "first\n"
      || (string)file_get_contents($directory . '/error-20260805.1.log') !== "second\n") {
      return false;
    }

    $now = 1700000000;
    $today = date('Ymd', $now);
    $files = [
      'error-20200101.log' => 100,
      'error-20200101.1.log' => 100,
      'error-20200101.2.log' => 100,
      'error-20200102.log' => $now,
      'error-' . $today . '.log' => 100,
      'unrelated.log' => 100,
    ];
    foreach ($files as $name => $modified) {
      file_put_contents($directory . DIRECTORY_SEPARATOR . $name, $name);
      touch($directory . DIRECTORY_SEPARATOR . $name, $modified);
    }
    $locked_path = $directory . '/error-20200101.2.log';
    $locked_handle = fopen($locked_path, 'r');
    if ($locked_handle === false || !flock($locked_handle, LOCK_EX | LOCK_NB)) return false;

    $removed = ErrorLogStorage::cleanup($directory, 30, 20, $now);
    return $removed === 2
      && !is_file($directory . '/error-20200101.log')
      && !is_file($directory . '/error-20200101.1.log')
      && is_file($locked_path)
      && is_file($directory . '/error-20200102.log')
      && is_file($directory . '/error-' . $today . '.log')
      && is_file($directory . '/unrelated.log');
  } finally {
    if (is_resource($locked_handle)) {
      flock($locked_handle, LOCK_UN);
      fclose($locked_handle);
    }
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('administrator error log reader only reads valid records from named log files', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_error_reader_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $client = json_encode([
      'timestamp' => '2026-08-11T10:00:00+09:00', 'error_id' => '20260811100000-client',
      'type' => 'http-client-error', 'http_status' => 403, 'request_method' => 'GET',
      'request_path' => '/noreita/', 'message' => 'Forbidden',
    ], JSON_UNESCAPED_SLASHES);
    $server = json_encode([
      'timestamp' => '2026-08-11T10:01:00+09:00', 'error_id' => '20260811100100-server',
      'type' => 'http-server-error', 'http_status' => 500, 'request_method' => 'POST',
      'request_path' => '/noreita/', 'message' => 'Internal error',
    ], JSON_UNESCAPED_SLASHES);
    if (!is_string($client) || !is_string($server)
      || file_put_contents($directory . '/error-20260811.log', "not json\n" . $client . "\n") === false
      || file_put_contents($directory . '/error-20260811.1.log', $server . "\n") === false
      || file_put_contents($directory . '/unrelated.log', $server . "\n") === false) {
      return false;
    }
    $all = ErrorLogReader::read($directory, '20260811');
    $client_only = ErrorLogReader::read($directory, '20260811', 'all', '4xx');
    return ErrorLogReader::availableDates($directory) === ['20260811']
      && $all['total'] === 2
      && count($all['records']) === 2
      && $all['records'][0]['error_id'] === '20260811100100-server'
      && $all['types'] === ['http-client-error', 'http-server-error']
      && $client_only['total'] === 1
      && $client_only['records'][0]['http_status'] === 403
      && ErrorLogReader::read($directory, '../20260811')['total'] === 0;
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('legacy administrator audits remain readable from error logs', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_audit_logs_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $record = [
      'timestamp' => '2026-08-11T10:02:00+09:00', 'error_id' => '20260811100200-audit',
      'type' => 'admin-audit', 'audit_action' => 'temporary-images-delete',
      'files' => 3, 'images' => 1, 'message' => 'Administrator action: temporary-images-delete files=3 images=1',
    ];
    $line = json_encode($record, JSON_UNESCAPED_SLASHES);
    if (!is_string($line) || file_put_contents($directory . '/error-20260811.log', $line . "\n") === false) return false;
    $result = ErrorLogReader::read($directory, '20260811', 'admin-audit');
    return $result['total'] === 1 && count($result['records']) === 1
      && $result['records'][0]['type'] === 'admin-audit'
      && str_contains((string)$result['records'][0]['message'], 'temporary-images-delete')
      && !str_contains((string)$result['records'][0]['message'], 'password=');
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('administrator audits have independent storage and capacity', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_split_logs_' . bin2hex(random_bytes(8));
  $error_directory = $root . DIRECTORY_SEPARATOR . 'errorlog';
  $audit_directory = $root . DIRECTORY_SEPARATOR . 'auditlog';
  if (!mkdir($error_directory, 0700, true) || !mkdir($audit_directory, 0700, true)) return false;
  try {
    $audit_record = json_encode([
      'timestamp' => '2026-08-11T10:03:00+09:00', 'error_id' => '20260811100300-audit',
      'type' => 'admin-audit', 'audit_action' => 'login',
      'message' => 'Administrator action: login',
    ], JSON_UNESCAPED_SLASHES);
    if (!is_string($audit_record)
      || !ErrorLogStorage::append($error_directory, '20260811', "12345\n", 6, 1)
      || ErrorLogStorage::append($error_directory, '20260811', "full\n", 6, 1)
      || !ErrorLogStorage::append($audit_directory, '20260811', $audit_record . "\n", 2048, 1, 'audit')) {
      return false;
    }
    $audit = AuditLogReader::read($audit_directory, '20260811');
    return is_file($error_directory . '/error-20260811.log')
      && is_file($audit_directory . '/audit-20260811.log')
      && !is_file($error_directory . '/audit-20260811.log')
      && !is_file($audit_directory . '/error-20260811.log')
      && AuditLogReader::availableDates($audit_directory) === ['20260811']
      && $audit['total'] === 1
      && $audit['records'][0]['type'] === 'admin-audit'
      && str_contains((string)$audit['records'][0]['message'], 'login');
  } finally {
    foreach ([$error_directory, $audit_directory] as $directory) {
      foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) unlink($file);
      }
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('private files and directories ship Apache access denial rules', static function (): bool {
  $root_rule = file_get_contents(dirname(__DIR__) . '/noreita/.htaccess');
  if (!is_string($root_rule)
    || !str_contains($root_rule, 'mod_authz_core.c')
    || !str_contains($root_rule, 'Require all denied')
    || !str_contains($root_rule, 'Deny from all')
    || !str_contains($root_rule, 'LimitRequestBody 33554432')
    || substr_count(strtolower($root_rule), '<filesmatch') !== substr_count(strtolower($root_rule), '</filesmatch>')
    || preg_match('/<\\/files>/i', $root_rule) === 1
    || preg_match('/<files\\s+~/i', $root_rule) === 1) {
    return false;
  }
  if (preg_match_all('/<FilesMatch "([^"]+)">/i', $root_rule, $file_matches) < 1) return false;
  $private_file_pattern = end($file_matches[1]);
  if (!is_string($private_file_pattern)) return false;
  $private_file_regex = '#' . str_replace('#', '\\#', $private_file_pattern) . '#';
  foreach ([
    'config.local.php~',
    'debug.local.php',
    'theme.php.bak',
    'theme_conf.php.old',
    'theme_manifest.php~',
    'main.twig.bak',
    'main.twig~',
    'main.blade.php.bak',
    'database.db-wal',
  ] as $private_file) {
    if (preg_match($private_file_regex, $private_file) !== 1) return false;
  }
  foreach (['theme.css', 'thumbnail.png', 'readme.txt'] as $public_file) {
    if (preg_match($private_file_regex, $public_file) === 1) return false;
  }
  $ignore = file_get_contents(dirname(__DIR__) . '/.gitignore');
  if (!is_string($ignore) || !str_contains($ignore, 'config.local.php') || !str_contains($ignore, 'debug.local.php')
    || preg_match('/^config\.php$/m', $ignore) === 1) return false;
  foreach (['session', 'cache', 'backup', 'errorlog', 'auditlog', 'tmp'] as $directory) {
    $rule = file_get_contents(dirname(__DIR__) . "/noreita/{$directory}/.htaccess");
    if (!is_string($rule)
      || !str_contains($rule, 'Require all denied')
      || !str_contains($rule, 'Deny from all')) {
      return false;
    }
  }
  return true;
});

smoke_test('drawing save requests enforce file and aggregate capacity limits', static function (): bool {
  PaintSaveRequestGuard::assertWithinLimits(
    ['CONTENT_LENGTH' => '1800'],
    ['tool' => 'neo', 'header' => 'stime=1'],
    ['picture' => ['error' => UPLOAD_ERR_OK, 'size' => 900, 'tmp_name' => '']],
    'neo',
    1000,
    2000,
    3000
  );

  $rejected = static function (callable $request, int $expected_status): bool {
    try {
      $request();
      return false;
    } catch (PaintSaveCapacityException $e) {
      return $e->getCode() === $expected_status;
    }
  };

  return $rejected(static fn () => PaintSaveRequestGuard::assertWithinLimits(
      ['CONTENT_LENGTH' => '3001'], [], [], 'neo', 1000, 2000, 3000
    ), 413)
    && $rejected(static fn () => PaintSaveRequestGuard::assertWithinLimits(
      [], [], ['picture' => ['error' => UPLOAD_ERR_OK, 'size' => 1001, 'tmp_name' => '']],
      'neo', 1000, 2000, 3000
    ), 413)
    && $rejected(static fn () => PaintSaveRequestGuard::assertWithinLimits(
      [], [], [
        'picture' => ['error' => UPLOAD_ERR_OK, 'size' => 900, 'tmp_name' => ''],
        'pch' => ['error' => UPLOAD_ERR_OK, 'size' => 1500, 'tmp_name' => ''],
      ], 'neo', 1000, 2000, 2000
    ), 413)
    && $rejected(static fn () => PaintSaveRequestGuard::assertWithinLimits(
      [], [], ['picture' => ['error' => UPLOAD_ERR_INI_SIZE, 'size' => 0, 'tmp_name' => '']],
      'neo', 1000, 2000, 3000
    ), 413)
    && $rejected(static fn () => PaintSaveRequestGuard::assertWithinLimits(
      [], [], ['psd' => ['error' => UPLOAD_ERR_OK, 'size' => 1, 'tmp_name' => '']],
      'neo', 1000, 2000, 3000
    ), 400)
    && (static function (): bool {
      PaintSaveRequestGuard::assertWithinLimits(
        [], [], [
          'picture' => ['error' => UPLOAD_ERR_OK, 'size' => 900, 'tmp_name' => ''],
          'chibifile' => ['error' => UPLOAD_ERR_OK, 'size' => 1500, 'tmp_name' => ''],
          'swatches' => ['error' => UPLOAD_ERR_OK, 'size' => 100, 'tmp_name' => ''],
        ], 'chi', 1000, 2000, 3000
      );
      return true;
    })()
    && $rejected(static fn () => PaintSaveRequestGuard::assertWithinLimits(
      ['CONTENT_LENGTH' => '100'], [], [], 'neo', 1000, 2000, 3000
    ), 413)
    && $rejected(static fn () => PaintSaveRequestGuard::assertImageDimensions(
      801, 600, 800, 800
    ), 413)
    && $rejected(static fn () => PaintSaveRequestGuard::assertImageDimensions(
      5000, 5000, 10000, 10000
    ), 413);
});

smoke_test('request client IP only trusts forwarding headers from configured proxies', static function (): bool {
  return RequestInfo::clientIp(['REMOTE_ADDR' => '203.0.113.10']) === '203.0.113.10'
    && RequestInfo::clientIp([
      'HTTP_CLIENT_IP' => '198.51.100.10',
      'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
      'REMOTE_ADDR' => '192.0.2.10',
    ]) === '192.0.2.10'
    && RequestInfo::clientIp([
      'HTTP_CLIENT_IP' => '198.51.100.10',
      'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
      'REMOTE_ADDR' => '192.0.2.10',
    ], ['192.0.2.10']) === '198.51.100.20'
    && RequestInfo::clientIp([
      'HTTP_X_FORWARDED_FOR' => '198.51.100.20, 10.20.30.40, 192.0.2.20',
      'REMOTE_ADDR' => '192.0.2.10',
    ], ['192.0.2.0/24', '10.0.0.0/8']) === '198.51.100.20'
    && RequestInfo::clientIp([
      'HTTP_X_FORWARDED_FOR' => '198.51.100.99, 203.0.113.20',
      'REMOTE_ADDR' => '192.0.2.10',
    ], ['192.0.2.10']) === '203.0.113.20'
    && RequestInfo::clientIp([
      'HTTP_X_FORWARDED_FOR' => 'invalid, 198.51.100.20',
      'REMOTE_ADDR' => '192.0.2.10',
    ], ['192.0.2.10']) === '192.0.2.10'
    && RequestInfo::clientIp([
      'HTTP_CLIENT_IP' => '198.51.100.10',
      'REMOTE_ADDR' => '192.0.2.10',
    ], ['192.0.2.10']) === '192.0.2.10'
    && RequestInfo::clientIp([
      'HTTP_X_FORWARDED_FOR' => '2001:db8:ffff::20',
      'REMOTE_ADDR' => '2001:db8:1234::10',
    ], ['2001:db8:1234::/48']) === '2001:db8:ffff::20'
    && RequestInfo::clientIp([
      'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
      'REMOTE_ADDR' => 'invalid',
    ], ['0.0.0.0/0']) === '';
});

smoke_test('request language uses the first accepted language consistently', static function (): bool {
  return RequestInfo::prefersEnglish([]) === true
    && RequestInfo::prefersEnglish(['HTTP_ACCEPT_LANGUAGE' => 'en-US,en;q=0.9']) === true
    && RequestInfo::prefersEnglish(['HTTP_ACCEPT_LANGUAGE' => 'ja-JP,en;q=0.9']) === false
    && RequestInfo::prefersEnglish(['HTTP_ACCEPT_LANGUAGE' => 'en-US,ja;q=0.9']) === true
    && RequestInfo::prefersEnglish(['HTTP_ACCEPT_LANGUAGE' => ['ja']]) === true;
});

smoke_test('same-origin requests compare scheme, host, and port', static function (): bool {
  $server = $_SERVER;
  try {
    unset($_SERVER['HTTPS']);
    $http = RequestSecurity::isSameOrigin('http://127.0.0.1:8080', '127.0.0.1:8080')
      && !RequestSecurity::isSameOrigin('http://127.0.0.1:8081', '127.0.0.1:8080')
      && !RequestSecurity::isSameOrigin('https://127.0.0.1:8080', '127.0.0.1:8080');
    $_SERVER['HTTPS'] = 'on';
    $https = RequestSecurity::isSameOrigin('https://example.test', 'example.test')
      && !RequestSecurity::isSameOrigin('http://example.test', 'example.test');
    return $http && $https;
  } finally {
    $_SERVER = $server;
  }
});

smoke_test('administrator session validates password changes and idle timeout', static function (): bool {
  $now = 1_700_000_000;
  $session = [
    'admin_auth_fingerprint' => AdminAuth::sessionFingerprint('admin-secret'),
    'admin_auth_last_activity' => $now - 60,
  ];
  return AdminAuth::hasValidSession($session, 'admin-secret', 1800, $now)
    && !AdminAuth::hasValidSession($session, 'changed-secret', 1800, $now)
    && !AdminAuth::hasValidSession($session, 'admin-secret', 30, $now)
    && !AdminAuth::hasValidSession($session, 'admin-secret', 1800, $now - 120);
});

smoke_test('legacy administrator session secrets use constant-time comparison', static function (): bool {
  return AdminAuth::secondaryPasswordMatches('smoke-secondary-admin-secret', 'smoke-secondary-admin-secret')
    && !AdminAuth::secondaryPasswordMatches('not-the-secondary-admin-secret', 'smoke-secondary-admin-secret')
    && !AdminAuth::secondaryPasswordMatches('', 'smoke-secondary-admin-secret')
    && !AdminAuth::secondaryPasswordMatches('smoke-secondary-admin-secret', '');
});

smoke_test('trip preview limit persists across instances, isolates IPs, and expires', static function (): bool {
  $directory = sys_get_temp_dir() . '/noreita_trip_limit_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $limiter = new TripPreviewRateLimiter($directory, 'test-secret');
    for ($i = 0; $i < 60; $i++) {
      if ($limiter->consume('192.0.2.10', 100) !== 0) return false;
    }
    $another = new TripPreviewRateLimiter($directory, 'test-secret');
    return $another->consume('192.0.2.10', 101) === 59
      && $another->consume('192.0.2.11', 101) === 0
      && $another->consume('192.0.2.10', 160) === 0
      && !str_contains((string)file_get_contents($directory . '/trip-preview-limits.json'), '192.0.2.10');
  } finally {
    foreach (glob($directory . '/*') ?: [] as $file) unlink($file);
    rmdir($directory);
  }
});

smoke_test('administrator login rate limit locks by IP, clears after success, and removes expired records', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_admin_limit_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $limiter = new AdminLoginRateLimiter($directory, 'admin-secret', 3, 60, 120);
    if ($limiter->recordFailure('192.0.2.10', 100) !== 0
      || $limiter->recordFailure('192.0.2.10', 101) !== 0
      || $limiter->recordFailure('192.0.2.10', 102) !== 120
      || $limiter->retryAfter('192.0.2.10', 103) !== 119
      || $limiter->retryAfter('192.0.2.11', 103) !== 0) {
      return false;
    }
    $records = glob($directory . DIRECTORY_SEPARATOR . 'admin-login-*.json') ?: [];
    if (count($records) !== 1) return false;
    $stored = file_get_contents($records[0]);
    if (!is_string($stored) || str_contains($stored, '192.0.2.10') || str_contains($stored, 'admin-secret')) {
      return false;
    }
    $limiter->clear('192.0.2.10');
    if ($limiter->retryAfter('192.0.2.10', 103) !== 0) return false;

    $limiter->recordFailure('192.0.2.20', 200);
    if ($limiter->recordFailure('192.0.2.20', 261) !== 0) return false;

    $before = glob($directory . DIRECTORY_SEPARATOR . 'admin-login-*.json') ?: [];
    $limiter->recordFailure('192.0.2.30', 300);
    $after = glob($directory . DIRECTORY_SEPARATOR . 'admin-login-*.json') ?: [];
    $expired_records = array_values(array_diff($after, $before));
    if (count($expired_records) !== 1 || !touch($expired_records[0], 100)) return false;

    $before = $after;
    $limiter->recordFailure('192.0.2.31', 300);
    $after = glob($directory . DIRECTORY_SEPARATOR . 'admin-login-*.json') ?: [];
    $fresh_records = array_values(array_diff($after, $before));
    if (count($fresh_records) !== 1 || !touch($fresh_records[0], 400)) return false;

    clearstatcache();
    return $limiter->cleanupExpired(500) === 1
      && !is_file($expired_records[0])
      && is_file($fresh_records[0]);
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('expired PHP session files are cleaned with active and unrelated files preserved', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_sessions_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $files = [
    'sess_expiredA' => 100,
    'sess_expiredB' => 100,
    'sess_current' => 100,
    'sess_locked' => 100,
    'sess_fresh' => 450,
    'sess_bad.name' => 100,
    'admin-login-test.json' => 100,
    '.htaccess' => 100,
  ];
  $locked_handle = null;
  try {
    foreach ($files as $name => $modified) {
      $path = $directory . DIRECTORY_SEPARATOR . $name;
      file_put_contents($path, $name);
      touch($path, $modified);
    }
    $locked_handle = fopen($directory . DIRECTORY_SEPARATOR . 'sess_locked', 'r+');
    if ($locked_handle === false || !flock($locked_handle, LOCK_EX | LOCK_NB)) return false;

    $first_removed = SessionFileCleaner::cleanup($directory, 100, 'current', 1, 500);
    $expired_remaining = array_filter(
      ['sess_expiredA', 'sess_expiredB'],
      static fn(string $name): bool => is_file($directory . DIRECTORY_SEPARATOR . $name)
    );
    if ($first_removed !== 1
      || count($expired_remaining) !== 1
      || !is_file($directory . DIRECTORY_SEPARATOR . 'sess_locked')) {
      return false;
    }

    flock($locked_handle, LOCK_UN);
    fclose($locked_handle);
    $locked_handle = null;
    $second_removed = SessionFileCleaner::cleanup($directory, 100, 'current', 100, 500);
    return $second_removed === 2
      && !is_file($directory . DIRECTORY_SEPARATOR . 'sess_expiredA')
      && !is_file($directory . DIRECTORY_SEPARATOR . 'sess_expiredB')
      && !is_file($directory . DIRECTORY_SEPARATOR . 'sess_locked')
      && is_file($directory . DIRECTORY_SEPARATOR . 'sess_current')
      && is_file($directory . DIRECTORY_SEPARATOR . 'sess_fresh')
      && is_file($directory . DIRECTORY_SEPARATOR . 'sess_bad.name')
      && is_file($directory . DIRECTORY_SEPARATOR . 'admin-login-test.json')
      && is_file($directory . DIRECTORY_SEPARATOR . '.htaccess');
  } finally {
    if (is_resource($locked_handle)) {
      flock($locked_handle, LOCK_UN);
      fclose($locked_handle);
    }
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    $hidden_rule = $directory . DIRECTORY_SEPARATOR . '.htaccess';
    if (is_file($hidden_rule)) unlink($hidden_rule);
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('Blade include names match template filename case', static function (): bool {
  $theme = dirname(__DIR__) . '/noreita/theme/monoreita';
  $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($theme));
  foreach ($iterator as $file) {
    if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) continue;
    $source = file_get_contents($file->getPathname());
    if (!is_string($source)) return false;
    preg_match_all("/@include\\(['\"]([^'\"]+)['\"]/", $source, $matches);
    foreach ($matches[1] as $include) {
      $path = $theme . DIRECTORY_SEPARATOR . str_replace('.', DIRECTORY_SEPARATOR, $include) . '.blade.php';
      if (!is_file($path)) {
        throw new RuntimeException("missing template {$include} referenced by {$file->getFilename()}");
      }
    }
  }
  return true;
});

smoke_test('SQLite read and write', static function (): bool {
  $db = new PDO('sqlite::memory:');
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->exec('CREATE TABLE smoke (id INTEGER PRIMARY KEY, value TEXT NOT NULL)');
  $statement = $db->prepare('INSERT INTO smoke (value) VALUES (:value)');
  $statement->execute(['value' => 'noReita']);
  return $db->query('SELECT value FROM smoke')->fetchColumn() === 'noReita';
});

smoke_test('superseded internal helpers are removed', static function (): bool {
  $repository = new ReflectionClass(BoardRepository::class);
  return !$repository->hasMethod('searchComments')
    && !$repository->hasMethod('searchAuthors')
    && !$repository->hasMethod('hidePost')
    && !$repository->hasMethod('oldestPost')
    && !(new ReflectionClass(RequestSecurity::class))->hasMethod('sessionValue')
    && !(new ReflectionClass(Config::class))->hasMethod('resetForTesting')
    && !(new ReflectionClass(Thumbnail::class))->hasMethod('getOutputUrl')
    && !function_exists('error2')
    && !function_exists('set_page_context_to_session')
    && !function_exists('is_neo')
    && !function_exists('get_pch_size')
    && !function_exists('user_del_valid');
});

smoke_test('themes do not retain the removed err2 mode', static function (): bool {
  $root = dirname(__DIR__) . '/noreita/theme';
  $eda = file_get_contents($root . '/eda/eda_other.twig');
  $monoreita = file_get_contents($root . '/monoreita/monoreita_other.blade.php');
  return is_string($eda)
    && is_string($monoreita)
    && !str_contains($eda, "othermode == 'err2'")
    && !str_contains($eda, 'eda_err2.twig')
    && !str_contains($monoreita, "othermode == 'err2'")
    && !str_contains($monoreita, 'monoreita_err2');
});

smoke_test('public API exposes only visible React-safe post data', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $thread_id = $repository->insertPost([
    'thread' => 1, 'parent' => null, 'comid' => null, 'tree' => 2,
    'a_name' => 'API author', 'sub' => 'API subject', 'com' => 'API searchable comment',
    'picfile' => 'api-image.png', 'image_alt' => 'API image description', 'img_w' => 640, 'img_h' => 480,
    'pwd' => 'private-password-hash', 'host' => 'private.example', 'invz' => 0, 'nsfw' => 0,
  ]);
  $reply_id = $repository->insertPost([
    'thread' => 0, 'parent' => $thread_id, 'comid' => 1, 'tree' => 1,
    'a_name' => 'API reply', 'sub' => '', 'com' => 'API reply comment',
    'pwd' => 'private-reply-password', 'host' => 'private-reply.example', 'invz' => 0, 'nsfw' => 0,
  ]);
  $repository->insertPost([
    'thread' => 0, 'parent' => $thread_id, 'comid' => 2, 'tree' => 1,
    'a_name' => 'Hidden API reply', 'sub' => '', 'com' => 'This must stay private.',
    'pwd' => 'private-hidden-reply-password', 'host' => 'private-hidden-reply.example', 'invz' => 1, 'nsfw' => 0,
  ]);
  $threads = PublicApi::dispatch($repository, ['mode' => 'threads', 'per_page' => '1']);
  $thread = PublicApi::dispatch($repository, ['mode' => 'thread', 'id' => (string)$thread_id]);
  $catalog = PublicApi::dispatch($repository, ['mode' => 'catalog']);
  $search = PublicApi::dispatch($repository, ['mode' => 'search', 'q' => 'searchable', 'target' => 'comment']);
  $item = $threads['items'][0] ?? [];
  return $threads['api_version'] === 'v1' && $threads['pagination']['total'] === 1
    && ($item['id'] ?? 0) === $thread_id && !array_key_exists('pwd', $item) && !array_key_exists('host', $item)
    && ($item['image']['url'] ?? '') === 'https://smoke.example/img/api-image.png'
    && ($item['image']['alt'] ?? '') === 'API image description'
    && ($item['replies'][0]['id'] ?? 0) === $reply_id && count($item['replies'] ?? []) === 1
    && !array_key_exists('pwd', $item['replies'][0] ?? []) && !array_key_exists('host', $item['replies'][0] ?? [])
    && ($thread['thread']['id'] ?? 0) === $thread_id && ($thread['replies'][0]['id'] ?? 0) === $reply_id
    && count($catalog['items']) === 1 && count($search['items']) === 1;
});

smoke_test('public API search reports long queries as input errors without hiding database failures', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  foreach (['q' => 'a', 'search' => 'あ'] as $parameter => $character) {
    $query = str_repeat($character, 100);
    $response = PublicApi::dispatch($repository, ['mode' => 'search', $parameter => ' ' . $query . ' ']);
    if (($response['criteria']['query'] ?? '') !== $query) return false;
    try {
      PublicApi::dispatch($repository, ['mode' => 'search', $parameter => $query . $character]);
      return false;
    } catch (PublicApiException $e) {
      if ($e->status() !== 400 || $e->getMessage() !== 'Search query must not exceed 100 characters.') return false;
    }
  }
  try {
    PublicApi::dispatch(new BoardRepository(new PDO('sqlite::memory:')), ['mode' => 'search', 'q' => 'valid']);
    return false;
  } catch (PDOException $e) {
    return true;
  }
});

smoke_test('public API visibility follows the parent without changing reply visibility', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $parent = $repository->insertPost(['thread' => 1, 'invz' => 0, 'picfile' => 'parent.png', 'com' => 'visibility-fixture']);
  $reply = $repository->insertPost(['thread' => 0, 'parent' => $parent, 'invz' => 0, 'picfile' => 'reply.png', 'com' => 'visibility-fixture']);
  $repository->insertPost(['thread' => 0, 'parent' => $parent, 'invz' => 1, 'picfile' => 'hidden.png', 'com' => 'visibility-fixture']);
  $repository->insertPost(['thread' => 0, 'parent' => 999999, 'invz' => 0, 'picfile' => 'orphan.png', 'com' => 'visibility-fixture']);
  foreach ([0, 1, 0] as $hidden) {
    $repository->setPostsVisibility([$parent], (bool)$hidden);
    $expected = $hidden ? [] : [$parent, $reply];
    if (($repository->findPublicPost($reply) !== false) !== !$hidden
      || count($repository->findPostsByImage('reply.png')) !== ($hidden ? 0 : 1)
      || $repository->findPublicPost(999999) !== false
      || $repository->findPostsByImage('orphan.png') !== []) return false;
    foreach (['catalog', 'search'] as $mode) {
      $response = PublicApi::dispatch($repository, ['mode' => $mode, 'q' => 'visibility-fixture', 'target' => 'comment', 'per_page' => '1']);
      if ($response['pagination']['total'] !== count($expected)
        || count($response['items']) !== ($hidden ? 0 : 1)) return false;
      if (!$hidden) {
        $response = PublicApi::dispatch($repository, ['mode' => $mode, 'q' => 'visibility-fixture', 'target' => 'comment']);
        $ids = array_column($response['items'], 'id');
        sort($ids);
        if ($ids !== $expected) return false;
      }
    }
    if (array_column($repository->findReplies($parent), 'tid') !== ($hidden ? [] : [$reply])
      || array_column($repository->findRepliesForThreads([$parent]), 'tid') !== ($hidden ? [] : [$reply])) return false;
    if ((int)$repository->findPost($reply)['invz'] !== 0 || count($repository->findRepliesForAdmin($parent)) !== 2) return false;
  }
  return true;
});

smoke_test('SQLite connections wait for a temporary write lock', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_busy_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $database_file = $directory . DIRECTORY_SEPARATOR . 'busy.db';
  $ready_file = $directory . DIRECTORY_SEPARATOR . 'ready';
  $process = null;
  $pipes = [];

  try {
    $database = Database::connect('sqlite:' . $database_file, 1500);
    $database->exec('CREATE TABLE busy_test (value TEXT NOT NULL)');
    if ((int)$database->query('PRAGMA busy_timeout')->fetchColumn() !== 1500) return false;
    $database = null;

    $lock_script = <<<'PHP'
$db = new PDO('sqlite:' . $argv[1]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA journal_mode=WAL');
$db->exec('BEGIN IMMEDIATE');
file_put_contents($argv[2], 'ready');
usleep(350000);
$db->exec('COMMIT');
PHP;
    $process = proc_open(
      [PHP_BINARY, '-r', $lock_script, $database_file, $ready_file],
      [STDIN, ['pipe', 'w'], ['pipe', 'w']],
      $pipes
    );
    if (!is_resource($process)) return false;

    $deadline = microtime(true) + 3;
    while (!is_file($ready_file) && microtime(true) < $deadline) usleep(10000);
    if (!is_file($ready_file)) return false;

    $started = microtime(true);
    $waiting_database = Database::connect('sqlite:' . $database_file, 1500);
    $waiting_database->exec("INSERT INTO busy_test VALUES ('written-after-lock')");
    $elapsed = microtime(true) - $started;
    $stored = $waiting_database->query('SELECT value FROM busy_test')->fetchColumn();
    $waiting_database = null;

    foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
    $pipes = [];
    $exit_code = proc_close($process);
    $process = null;

    $invalid_timeout_rejected = false;
    try {
      Database::connect('sqlite:' . $database_file, -1);
    } catch (InvalidArgumentException $e) {
      $invalid_timeout_rejected = true;
    }
    return $exit_code === 0
      && $stored === 'written-after-lock'
      && $elapsed >= 0.2
      && $invalid_timeout_rejected;
  } finally {
    foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
    if (is_resource($process)) {
      proc_terminate($process);
      proc_close($process);
    }
    foreach ([$ready_file, $database_file, $database_file . '-wal', $database_file . '-shm'] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('database migration and backup', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_db_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) {
    throw new RuntimeException('could not create temporary directory');
  }
  $database_file = $directory . DIRECTORY_SEPARATOR . 'smoke.db';
  $backup_dir = $directory . DIRECTORY_SEPARATOR . 'backup';

  try {
    $db = new PDO('sqlite:' . $database_file);
    $migrator = new DatabaseMigrator($db, $database_file, $backup_dir);
    if ($migrator->migrate() !== null || $migrator->schemaVersion() !== DatabaseMigrator::SCHEMA_VERSION) {
      return false;
    }

    $db->exec("INSERT INTO board_log (com) VALUES ('preserved')");
    $db->exec('PRAGMA user_version = 0');
    $backup = $migrator->migrate();
    if ($backup === null || !is_file($backup) || $migrator->schemaVersion() !== DatabaseMigrator::SCHEMA_VERSION) {
      return false;
    }

    $backup_db = new PDO('sqlite:' . $backup);
    return $backup_db->query('SELECT com FROM board_log')->fetchColumn() === 'preserved'
      && (fileperms($backup) & 0777) === 0600;
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . '*.db') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_file($database_file)) unlink($database_file);
    if (is_dir($backup_dir)) rmdir($backup_dir);
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('database migration adds image alt to version 1 databases', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_image_alt_db_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $database_file = $directory . DIRECTORY_SEPARATOR . 'version-1.db';
  $backup_dir = $directory . DIRECTORY_SEPARATOR . 'backup';

  try {
    $db = new PDO('sqlite:' . $database_file);
    $migrator = new DatabaseMigrator($db, $database_file, $backup_dir);
    $migrator->migrate();
    $db->exec("INSERT INTO board_log (com) VALUES ('legacy image post')");

    $columns = $db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1);
    $version_one_columns = array_values(array_filter($columns, static fn (string $column): bool => $column !== 'image_alt'));
    $db->exec('CREATE TABLE board_log_v1 AS SELECT ' . implode(', ', $version_one_columns) . ' FROM board_log');
    $db->exec('DROP TABLE board_log');
    $db->exec('ALTER TABLE board_log_v1 RENAME TO board_log');
    $db->exec('PRAGMA user_version = 1');

    $backup = $migrator->migrate();
    $migrated_columns = $db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1);
    return $backup !== null && is_file($backup)
      && $migrator->schemaVersion() === DatabaseMigrator::SCHEMA_VERSION
      && in_array('image_alt', $migrated_columns, true)
      && $db->query("SELECT image_alt FROM board_log WHERE com = 'legacy image post'")->fetchColumn() === '';
  } finally {
    foreach (glob($backup_dir . DIRECTORY_SEPARATOR . '*.db') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    foreach ([$database_file, $database_file . '-wal', $database_file . '-shm'] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($backup_dir)) rmdir($backup_dir);
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('legacy SQLite database backup', static function (): bool {
  if (!class_exists('SQLite3')) return true;

  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_legacy_db_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $database_file = $directory . DIRECTORY_SEPARATOR . 'source.db';
  $backup_file = $directory . DIRECTORY_SEPARATOR . 'backup.db';

  try {
    $db = new PDO('sqlite:' . $database_file);
    $db->exec('CREATE TABLE backup_test (value TEXT NOT NULL)');
    $db->exec("INSERT INTO backup_test VALUES ('preserved')");
    $migrator = new DatabaseMigrator($db, $database_file, $directory);
    $method = new ReflectionMethod($migrator, 'createLegacyBackup');
    $method->invoke($migrator, $backup_file);

    $backup = new PDO('sqlite:' . $backup_file);
    return $backup->query('SELECT value FROM backup_test')->fetchColumn() === 'preserved';
  } finally {
    foreach ([$database_file, $database_file . '-wal', $database_file . '-shm', $backup_file] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('application initialization prepares runtime state', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_init_' . bin2hex(random_bytes(8));
  if (!mkdir($root, 0700)) return false;
  $database_file = $root . DIRECTORY_SEPARATOR . 'board.db';
  $backup_dir = $root . DIRECTORY_SEPARATOR . 'backup';
  $public_image = $root . DIRECTORY_SEPARATOR . 'img';
  $public_temp = $root . DIRECTORY_SEPARATOR . 'temp';
  $private_session = $root . DIRECTORY_SEPARATOR . 'nested' . DIRECTORY_SEPARATOR . 'session';
  $directories = [
    $public_image => 0755,
    $public_temp => 0755,
    $private_session => 0700,
  ];
  try {
    $initializer = new ApplicationInitializer(
      'sqlite:' . $database_file, $database_file, $backup_dir, $root, $directories, 0600, $public_temp
    );
    $initializer->prepareDirectories();
    $temporary_rule = $public_temp . DIRECTORY_SEPARATOR . '.htaccess';
    $temporary_rule_contents = file_get_contents($temporary_rule);
    if (!is_string($temporary_rule_contents)
      || file_put_contents($temporary_rule, str_replace("\n", "\r\n", $temporary_rule_contents)) === false) {
      return false;
    }
    // Windowsで転送・生成されたCRLFの規則も、同じ安全な内容として受け入れる。
    $initializer->prepareDirectories();
    $initializer->migrateDatabase();
    $initializer->secureDatabaseFile();
    $database = new PDO('sqlite:' . $database_file);
    $schema_version = (int)$database->query('PRAGMA user_version')->fetchColumn();
    $database = null;
    $unsafe_permission_rejected = false;
    try {
      (new ApplicationInitializer(
        'sqlite:' . $database_file, $database_file, $backup_dir, $root, [$public_image => 0777]
      ))->prepareDirectories();
    } catch (RuntimeException $e) {
      $unsafe_permission_rejected = $e->getMessage() === 'Invalid directory permission configuration.';
    }
    $read_only_root_supported = chmod($root, 0555);
    if ($read_only_root_supported) {
      clearstatcache(true, $root);
      $read_only_root_supported = (fileperms($root) & 0777) === 0555;
      $initializer->prepareDirectories();
      chmod($root, 0700);
    }
    $security_headers = ApplicationInitializer::securityHeaders();
    return !in_array('X-XSS-Protection: 1; mode=block', $security_headers, true)
      && in_array('X-Content-Type-Options: nosniff', $security_headers, true)
      && in_array('X-Frame-Options: DENY', $security_headers, true)
      && $schema_version === DatabaseMigrator::SCHEMA_VERSION
      && $unsafe_permission_rejected
      && $read_only_root_supported
      && !array_filter(array_keys($directories), static fn(string $directory): bool => !is_dir($directory))
      && (fileperms($public_image) & 0777) === 0755
      && (fileperms($public_temp) & 0777) === 0755
      && str_contains((string)file_get_contents($temporary_rule), 'Require all denied')
      && (fileperms($private_session) & 0777) === 0700
      && (fileperms($database_file) & 0777) === 0600;
  } finally {
    if (is_dir($root)) chmod($root, 0700);
    foreach ([$database_file, $database_file . '-wal', $database_file . '-shm'] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($backup_dir)) rmdir($backup_dir);
    if (is_dir($private_session)) rmdir($private_session);
    if (is_dir($root . DIRECTORY_SEPARATOR . 'nested')) rmdir($root . DIRECTORY_SEPARATOR . 'nested');
    foreach ([$public_image, $public_temp] as $directory) {
      $rule = $directory . DIRECTORY_SEPARATOR . '.htaccess';
      if (is_file($rule)) unlink($rule);
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('configured initialization prepares every runtime path', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_configured_init_' . bin2hex(random_bytes(8));
  if (!mkdir($root, 0700)) return false;
  $database_file = $root . DIRECTORY_SEPARATOR . 'board.db';
  $configuration = Config::all();
  $unused_thumbnail_path = $root . DIRECTORY_SEPARATOR . 'unused-thumbnails';
  $public_directories = [
    $root . DIRECTORY_SEPARATOR . Config::string('paths.images'),
    $root . DIRECTORY_SEPARATOR . Config::string('paths.temporary'),
    $root . DIRECTORY_SEPARATOR . 'thumbnail',
  ];
  $private_directories = array_map(
    static fn(string $directory): string => $root . DIRECTORY_SEPARATOR . $directory,
    ['session', 'cache', 'backup', 'errorlog', 'auditlog']
  );
  try {
    Config::initializeForTesting($configuration, ['paths' => ['thumbnails' => 'unused-thumbnails/']]);
    if (file_put_contents($unused_thumbnail_path, 'leave untouched') === false) return false;
    $initializer = ApplicationInitializer::fromConfig($root, 'sqlite:' . $database_file, $database_file);
    $initializer->prepareDirectories();
    $initializer->migrateDatabase();
    $initializer->secureDatabaseFile();
    $mode_checks = !FilesystemPermissions::modeChecksAreReliable(PHP_OS_FAMILY)
      || ((fileperms($database_file) & 0777) === 0600
        && !array_filter($public_directories, static fn(string $directory): bool =>
          (fileperms($directory) & 0777) !== Config::int('permissions.public_directory'))
        && !array_filter($private_directories, static fn(string $directory): bool =>
          (fileperms($directory) & 0777) !== Config::int('permissions.private_directory')));
    return $mode_checks
      && file_get_contents($unused_thumbnail_path) === 'leave untouched'
      && !array_filter([...$public_directories, ...$private_directories], static fn(string $directory): bool => !is_dir($directory))
      && is_file($root . DIRECTORY_SEPARATOR . Config::string('paths.temporary') . '.htaccess');
  } finally {
    Config::initializeForTesting($configuration);
    $iterator = new RecursiveIteratorIterator(
      new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
      RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
      $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($root);
  }
});

smoke_test('Windows does not enforce unsupported POSIX permission modes', static function (): bool {
  return !FilesystemPermissions::modeChecksAreReliable('Windows')
    && !FilesystemPermissions::modeChecksAreReliable('WINDOWS')
    && FilesystemPermissions::modeChecksAreReliable('Linux')
    && FilesystemPermissions::modeChecksAreReliable('Darwin');
});

smoke_test('version 2 database is not modified automatically', static function (): bool {
  $database_file = tempnam(sys_get_temp_dir(), 'noreita_v2_');
  if ($database_file === false) {
    throw new RuntimeException('could not create temporary database');
  }
  $backup_dir = $database_file . '_backup';

  try {
    $db = new PDO('sqlite:' . $database_file);
    $db->exec('CREATE TABLE tlog (tid INTEGER PRIMARY KEY)');
    $migrator = new DatabaseMigrator($db, $database_file, $backup_dir);
    try {
      $migrator->migrate();
    } catch (RuntimeException $e) {
      return str_contains($e->getMessage(), 'Version 2')
        && (int)$db->query('SELECT COUNT(*) FROM tlog')->fetchColumn() === 0
        && !is_dir($backup_dir);
    }
    return false;
  } finally {
    if (is_file($database_file)) unlink($database_file);
    if (is_dir($backup_dir)) rmdir($backup_dir);
  }
});

smoke_test('reply targets must be parent threads', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $parent = $repository->insertPost(['thread' => 1, 'age' => 0, 'tree' => 123, 'invz' => 0]);
  $post = array_fill_keys(['name', 'sub', 'com', 'mail', 'url', 'picfile', 'pwdh', 'host'], '');
  $post += ['resto' => (string)$parent, 'sodane' => 0, 'invz' => 0, 'admins' => 0];
  $image = ['pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0,
    'utime' => '', 'tool' => '', 'nsfw' => false, 'ctype' => 'new', 'thumbnail' => ''];
  $service = new PostService($repository, sys_get_temp_dir());
  $reply = $service->createPreparedPost($post, $image);
  $before = $repository->findPost($reply);
  $post['resto'] = (string)$reply;
  try {
    $service->createPreparedPost($post, $image);
    return false;
  } catch (PostNotFoundException $e) {
  }
  if ($repository->findPost($reply) !== $before || $db->inTransaction()
    || count($repository->findReplies($parent)) !== 1
    || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== 2) return false;
  $repository->deletePost($parent, true);
  return (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() === 0;
});

smoke_test('reply saving rejects a parent hidden after preparation and permits republishing', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $parent = $repository->insertPost(['thread' => 1, 'age' => 0, 'tree' => 123, 'invz' => 0]);
  $post = array_fill_keys(['name', 'sub', 'com', 'mail', 'url', 'picfile', 'pwdh', 'host'], '');
  $post += ['resto' => (string)$parent, 'sodane' => 0, 'invz' => 0, 'admins' => 0];
  $image = ['pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0,
    'utime' => '', 'tool' => '', 'nsfw' => false, 'ctype' => 'new', 'thumbnail' => ''];
  $service = new PostService($repository, sys_get_temp_dir());
  $repository->setPostsVisibility([$parent], true);
  $before = $repository->findPost($parent);
  try {
    $service->createPreparedPost($post, $image);
    return false;
  } catch (PostNotFoundException $e) {
  }
  if ($repository->findPost($parent) !== $before || $db->inTransaction()
    || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== 1) return false;
  $repository->setPostsVisibility([$parent], false);
  $reply = $service->createPreparedPost($post, $image);
  return (int)$repository->findPost($reply)['parent'] === $parent
    && (int)$repository->findPost($parent)['age'] === 1;
});

smoke_test('reply deadlines use server-local creation time regardless of PHP timezone', static function (): bool {
  $configuration = Config::all();
  $original_timezone = date_default_timezone_get();
  try {
    foreach (['UTC', 'Asia/Tokyo', 'Pacific/Honolulu'] as $timezone) {
      foreach ([[1, 86400, false], [1, 172800, false], [1, 57600, true], [1, 82800, true], [0, 172800, true]] as [$days, $age, $allowed]) {
        Config::initializeForTesting($configuration, [
          'board' => ['elapsed_reply_days' => $days], 'site' => ['timezone' => $timezone],
        ]);
        date_default_timezone_set(Config::string('site.timezone'));
        $db = new PDO('sqlite::memory:');
        (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
        $repository = new BoardRepository($db);
        $parent = $repository->insertPost(['thread' => 1, 'age' => 0, 'tree' => 123, 'invz' => 0]);
        $db->prepare("UPDATE board_log SET created=datetime(?, 'unixepoch', 'localtime') WHERE tid=?")
          ->execute([time() - $age, $parent]);
        $before = $repository->findPost($parent);
        $post = array_fill_keys(['name', 'sub', 'com', 'mail', 'url', 'picfile', 'pwdh', 'host'], '');
        $post += ['resto' => (string)$parent, 'sodane' => 0, 'invz' => 0, 'admins' => 0];
        $image = ['pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0,
          'utime' => '', 'tool' => '', 'nsfw' => false, 'ctype' => 'new', 'thumbnail' => ''];
        try {
          $reply = (new PostService($repository, sys_get_temp_dir()))->createPreparedPost($post, $image);
          if (!$allowed || (int)$repository->findPost($reply)['parent'] !== $parent
            || (int)$repository->findPost($parent)['age'] !== 1) return false;
        } catch (PostReplyExpiredException $e) {
          if ($allowed || $repository->findPost($parent) !== $before
            || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== 1) return false;
        }
        if ($db->inTransaction()) return false;
      }
    }
    return true;
  } finally {
    date_default_timezone_set($original_timezone);
    Config::initializeForTesting($configuration, []);
  }
});

smoke_test('failed reply insertion restores parent ordering', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $parent = $repository->insertPost(['thread' => 1, 'age' => 0, 'tree' => 123, 'sub' => 'parent', 'invz' => 0]);
  $before = $repository->findPost($parent);
  $db->exec("CREATE TRIGGER reject_reply BEFORE INSERT ON board_log BEGIN SELECT RAISE(ABORT, 'simulated reply failure'); END");
  $post = array_fill_keys(['name', 'sub', 'com', 'mail', 'url', 'picfile', 'pwdh', 'host'], '');
  $post += ['resto' => (string)$parent, 'sodane' => 0, 'invz' => 0, 'admins' => 0];
  $image = ['pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0,
    'utime' => '', 'tool' => '', 'nsfw' => false, 'ctype' => 'new', 'thumbnail' => ''];
  $service = new PostService($repository, sys_get_temp_dir());
  try {
    $service->createPreparedPost($post, $image);
    return false;
  } catch (PDOException $e) {
    if (!str_contains($e->getMessage(), 'simulated reply failure')) throw $e;
  }
  if ($repository->findPost($parent) !== $before || $db->inTransaction()
    || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== 1) return false;
  $db->exec('DROP TRIGGER reject_reply');
  $reply = $service->createPreparedPost($post, $image);
  return $reply > $parent && !$db->inTransaction()
    && (int)$repository->findPost($parent)['age'] === 1
    && (int)$repository->findPost($reply)['parent'] === $parent;
});

smoke_test('image descriptions are saved only with an image', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $service = new PostService($repository, sys_get_temp_dir());
  $post = [
    'name' => 'name', 'sub' => 'subject', 'com' => 'comment', 'mail' => '', 'url' => '',
    'picfile' => '', 'image_alt' => '画像のない投稿の説明', 'pwdh' => '', 'host' => 'localhost',
    'resto' => '', 'sodane' => 0, 'invz' => 0, 'admins' => 0,
  ];
  $image = ['pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0,
    'utime' => '', 'tool' => '', 'nsfw' => false, 'ctype' => 'new', 'thumbnail' => ''];
  $without_image = $service->createPreparedPost($post, $image);
  $post['picfile'] = 'image.png';
  $post['image_alt'] = '画像の説明';
  $with_image = $service->createPreparedPost($post, $image);
  return ($repository->findPost($without_image)['image_alt'] ?? null) === ''
    && ($repository->findPost($with_image)['image_alt'] ?? null) === '画像の説明';
});

smoke_test('failed database operation is rolled back', static function (): bool {
  $db = new PDO('sqlite::memory:');
  $migrator = new DatabaseMigrator($db, ':memory:', sys_get_temp_dir());
  $transaction = new ReflectionMethod($migrator, 'transaction');

  try {
    $transaction->invoke($migrator, static function () use ($db): void {
      $db->exec('CREATE TABLE should_rollback (id INTEGER)');
      throw new RuntimeException('expected failure');
    });
  } catch (RuntimeException $e) {
    $exists = (int)$db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'should_rollback'")->fetchColumn();
    return $e->getMessage() === 'expected failure' && $exists === 0 && !$db->inTransaction();
  }
  return false;
});

smoke_test('administrator pagination keeps replies with their parent thread', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $insert = static function (int $thread, ?int $parent, int $tree, string $subject) use ($repository): int {
    return $repository->insertPost([
      'thread' => $thread, 'parent' => $parent, 'tree' => $tree,
      'sub' => $subject, 'com' => '本文', 'a_name' => '名前',
      'pwd' => password_hash('pass', PASSWORD_DEFAULT), 'picfile' => '',
      'invz' => 0, 'age' => $tree,
    ]);
  };
  $old = $insert(1, null, 100, '古い親');
  $middle = $insert(1, null, 200, '中間の親');
  $new = $insert(1, null, 300, '新しい親');
  $reply_one = $insert(0, $middle, 201, '中間のレス1');
  $reply_two = $insert(0, $middle, 202, '中間のレス2');
  $db->exec("UPDATE board_log SET picfile='reply.png', nsfw=1, invz=1, admins=1 WHERE tid={$reply_two}");

  $page = $repository->listAdminThreads(1, 1);
  $replies = $repository->listAdminReplies(array_column($page, 'tid'));
  $page_ids = array_map(static fn(array $row): int => (int)$row['tid'], $page);
  $reply_filter = AdminPostFilter::normalize(['q' => 'レス1', 'type' => 'reply']);
  $filtered_page = $repository->listAdminThreads(0, 10, $reply_filter);
  $filtered_replies = $repository->listAdminReplies(array_column($filtered_page, 'tid'), $reply_filter);
  $filter_valid = $repository->countAdminPosts($reply_filter) === 1
    && $repository->countAdminThreads($reply_filter) === 1
    && count($filtered_page) === 1 && (int)$filtered_page[0]['tid'] === $middle
    && !(bool)$filtered_page[0]['_admin_matched']
    && array_map(static fn(array $row): int => (int)$row['tid'], $filtered_replies) === [$reply_one, $reply_two]
    && array_map('boolval', array_column($filtered_replies, '_admin_matched')) === [true, false]
    && str_contains(AdminPostFilter::query($reply_filter), 'q=%E3%83%AC%E3%82%B91');
  try {
    AdminPostFilter::normalize(['date_from' => '2026-02-30']);
    return false;
  } catch (InvalidArgumentException $e) {
  }

  $stats = $repository->adminDashboardStats();
  return $filter_valid && $repository->countAdminPosts() === 5
    && $repository->countAdminThreads() === 3
    && $stats['total'] === 5 && $stats['threads'] === 3 && $stats['replies'] === 2
    && $stats['images'] === 1 && $stats['nsfw'] === 1 && $stats['hidden'] === 1
    && $stats['administrators'] === 1 && $stats['today'] === 5
    && $stats['last_7_days'] === 5 && $stats['last_30_days'] === 5
    && count($page) === 1 && (int)$page[0]['tid'] === $middle
    && array_map(static fn(array $row): int => (int)$row['tid'], $replies) === [$reply_one, $reply_two]
    && !in_array($old, $page_ids, true)
    && !in_array($new, $page_ids, true);
});

smoke_test('UUIDv7 format and uniqueness', static function (): bool {
  $first = generate_uuid();
  $second = generate_uuid();
  $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
  return $first !== $second && preg_match($pattern, $first) === 1 && preg_match($pattern, $second) === 1;
});

smoke_test('escaping and NG-word helpers', static function (): bool {
  return h('<script>') === '&lt;script&gt;'
    && t("a\tb") === 'ab'
    && s('<b>text</b>') === 'text'
    && is_ngword(['spam'], ['safe', 'contains spam'])
    && !is_ngword(['spam'], 'safe');
});

foreach ([
  'query fragment' => 'https://example.org/page?#section',
  'escaped query' => 'https://example.org/page?x=1&next=#section',
  'image URL' => 'https://example.org/picture.png?next=#section',
] as $case => $url) {
  smoke_test('hashtags preserve URLs and existing links: ' . $case, static function () use ($url): bool {
    $escaped = h($url);
    $linked = auto_link($escaped);
    return hashtag_link($escaped) === $escaped && hashtag_link($linked) === $linked;
  });
}

smoke_test('hashtags outside links preserve link cards and HTML attributes', static function (): bool {
  $card = '<a href="https://example.org/?q=#section"><strong>#title</strong>'
    . '<span>説明 #description</span></a>';
  $html = '<aside class="external-link-card">' . $card . '</aside>'
    . '<span title="#attribute">#outside</span>';
  $result = hashtag_link($html);
  return str_contains($result, $card)
    && str_contains($result, 'title="#attribute"')
    && str_contains($result, '?mode=search&amp;tag=tag&amp;search=outside')
    && substr_count($result, '<a ') === 2;
});

smoke_test('ordinary hashtags remain searchable next to protected links', static function (): bool {
  $link = auto_link(h('https://example.org/page?#section'));
  $result = hashtag_link("#猫\n＃全角タグ " . $link . ' #tag_2 #123');
  foreach (['猫', '全角タグ', 'tag_2'] as $tag) {
    if (!str_contains($result, '?mode=search&amp;tag=tag&amp;search=' . $tag)) return false;
  }
  return str_contains($result, $link)
    && !str_contains($result, 'search=123')
    && substr_count($result, '<a ') === 4;
});

smoke_test('post validation is independent from HTTP rendering', static function (): bool {
  $input = [
    'sub' => '題名', 'name' => '名前', 'mail' => '', 'url' => '', 'com' => '本文です',
    'pwd' => 'secret', 'resto' => '',
  ];
  $rules = [
    'en' => false, 'request_method' => 'POST', 'host' => 'client.example.com',
    'blocked_hosts' => [], 'require_name' => true, 'require_comment' => true,
    'require_subject' => true, 'max_comment' => 100, 'max_name' => 100,
    'max_email' => 100, 'max_subject' => 100, 'max_url' => 100,
    'japanese_filter' => true, 'deny_comment_urls' => true, 'is_admin' => false,
    'bad_strings' => ['禁止語'], 'bad_names' => ['使用禁止名'],
    'bad_strings_a' => ['激安'], 'bad_strings_b' => ['ブランド'],
  ];
  PostValidator::validate($input, $rules);

  $invalid_cases = [
    [array_merge($input, ['com' => '']), $rules, '本文は必須です。'],
    [array_merge($input, ['com' => 'https://example.com']), array_merge($rules, ['japanese_filter' => false]), 'コメントにはURLを含めることはできません。'],
    [array_merge($input, ['name' => '使用禁止名']), $rules, '無効な名前が使用されています。'],
    [$input, array_merge($rules, ['host' => 'blocked.example.com', 'blocked_hosts' => ['blocked\\.example\\.com']]), 'あなたのホストは拒絶されています。'],
  ];
  foreach ($invalid_cases as [$invalid_input, $invalid_rules, $expected]) {
    try {
      PostValidator::validate($invalid_input, $invalid_rules);
      return false;
    } catch (PostValidationException $e) {
      if ($e->getMessage() !== $expected) return false;
    }
  }
  try {
    PostValidator::validate(
      array_merge($input, ['com' => 'https://example.com', 'pwd' => 'admin']),
      array_merge($rules, ['japanese_filter' => false])
    );
    return false;
  } catch (PostValidationException $e) {
    if ($e->getMessage() !== 'コメントにはURLを含めることはできません。') return false;
  }
  PostValidator::validate(
    array_merge($input, ['com' => 'https://example.com']),
    array_merge($rules, ['japanese_filter' => false, 'is_admin' => true])
  );
  try {
    PostValidator::validate(
      array_merge($input, ['com' => 'promo cheap']),
      array_merge($rules, [
        'japanese_filter' => false,
        'comment_score_rules' => [['promo', 1], ['cheap', 2]],
        'comment_score_threshold' => 3,
      ])
    );
    return false;
  } catch (PostValidationException $e) {
    if ($e->getMessage() !== 'コメントはスパムとして拒否されました。') return false;
  }
  return true;
});

smoke_test('spam scoring skips disabled rules and avoids integer overflow', static function (): bool {
  $rules = ['request_method' => 'POST', 'comment_score_threshold' => 0,
    'comment_score_rules' => [['test', PHP_INT_MAX], ['test', 1]]];
  PostValidator::validate(['com' => 'test'], $rules);
  $rules['comment_score_threshold'] = 3;
  foreach ([
    [[['test', PHP_INT_MAX], ['test', 1]], true],
    [[['test', 1], ['test', PHP_INT_MAX]], true],
    [[['test', 1], ['test', 2]], true],
    [[['test', 1], ['test', 1]], false],
    [[['unmatched', PHP_INT_MAX]], false],
  ] as [$patterns, $should_reject]) {
    $rules['comment_score_rules'] = $patterns;
    try {
      PostValidator::validate(['com' => 'test'], $rules);
      if ($should_reject) return false;
    } catch (PostValidationException $e) {
      if (!$should_reject || $e->getMessage() !== 'コメントはスパムとして拒否されました。') return false;
    }
  }
  return true;
});

smoke_test('post validation rejects invalid UTF-8 before spam matching', static function (): bool {
  $input = ['com' => '日本語と絵文字🎨', 'name' => '名前', 'sub' => '題名', 'mail' => '', 'url' => ''];
  $rules = ['request_method' => 'POST', 'japanese_filter' => false,
    'bad_strings' => ['禁止語'], 'bad_names' => ['禁止語'],
    'comment_score_rules' => [['禁止語', 3]], 'comment_score_threshold' => 3];
  PostValidator::validate($input, $rules);
  foreach (['com', 'name', 'sub', 'mail', 'url'] as $field) {
    foreach (["\xFF", "\xE3\x81", "\xC0\xAF"] as $invalid_bytes) {
      try {
        PostValidator::validate(array_replace($input, [$field => '禁止語' . $invalid_bytes]), $rules);
        return false;
      } catch (PostValidationException $e) {
        if ($e->getMessage() !== '入力に不正な文字コードが含まれています。') return false;
      }
    }
  }
  return true;
});

smoke_test('ctype input sources are resolved in priority order', static function (): bool {
  return PostInput::resolveCtype([
      'direct' => 'img', 'usercode' => 'ctype=pch', 'http_usercode' => 'ctype=spch',
    ]) === 'img'
    && PostInput::resolveCtype(['usercode' => 'foo=bar&ctype=pch']) === 'pch'
    && PostInput::resolveCtype(['send_header' => 'usercode=' . rawurlencode('foo=bar&ctype=spch')]) === 'spch'
    && PostInput::resolveCtype(['http_usercode' => 'ctype=img']) === 'img'
    && PostInput::resolveCtype(['session_usercode' => 'ctype=pch']) === 'pch'
    && PostInput::resolveCtype(['direct' => '../invalid', 'usercode' => 'ctype=invalid']) === 'new';
});

smoke_test('new posts and replies always start with zero sodane', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $service = new PostService($repository, sys_get_temp_dir());
  $parent = $repository->insertPost(['thread' => 1, 'invz' => 0, 'age' => 0, 'sodane' => 7]);
  $image = ['pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0,
    'utime' => '', 'tool' => '', 'nsfw' => false, 'ctype' => 'new', 'thumbnail' => ''];
  foreach (['', (string)$parent] as $resto) {
    foreach ([999999, -42, null] as $value) {
      $post = array_fill_keys(['name', 'sub', 'com', 'mail', 'url', 'picfile', 'pwdh', 'host'], '');
      $post += ['resto' => $resto, 'invz' => 0, 'admins' => 0];
      if ($value !== null) $post['sodane'] = $value;
      $id = $service->createPreparedPost($post, $image);
      if ((int)$repository->findPost($id)['sodane'] !== 0) return false;
    }
  }
  return (int)$repository->findPost($parent)['sodane'] === 7;
});

smoke_test('sodane increments only publicly visible posts', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $parent = $repository->insertPost(['thread' => 1, 'invz' => 0, 'sodane' => 7]);
  $reply = $repository->insertPost(['thread' => 0, 'parent' => $parent, 'invz' => 0, 'sodane' => 7]);
  $hidden = $repository->insertPost(['thread' => 0, 'parent' => $parent, 'invz' => 1, 'sodane' => 7]);
  $orphan = $repository->insertPost(['thread' => 0, 'parent' => 999999, 'invz' => 0, 'sodane' => 7]);
  foreach ([$parent, $reply] as $id) if ($repository->incrementSodane($id) !== 8) return false;
  foreach ([$hidden, $orphan, 999999] as $id) if ($repository->incrementSodane($id) !== null) return false;
  $repository->setPostsVisibility([$parent], true);
  foreach ([$parent, $reply] as $id) {
    if ($repository->incrementSodane($id) !== null || (int)$repository->findPost($id)['sodane'] !== 8) return false;
  }
  $repository->setPostsVisibility([$parent], false);
  return $repository->incrementSodane($reply) === 9
    && (int)$repository->findPost($hidden)['sodane'] === 7
    && (int)$repository->findPost($orphan)['sodane'] === 7 && !$db->inTransaction();
});

foreach (['visible thread', 'visible reply', 'hidden post', 'hidden parent', 'deleted parent'] as $replacement_state) {
  smoke_test('image replacement rechecks visibility when updating: ' . $replacement_state, static function () use ($replacement_state): bool {
    $db = new PDO('sqlite::memory:');
    (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
    $repository = new BoardRepository($db);
    $parent = $repository->insertPost(['thread' => 1, 'invz' => 0, 'picfile' => 'parent.png']);
    $reply = $repository->insertPost(['thread' => 0, 'parent' => $parent, 'invz' => 0, 'picfile' => 'reply.png']);
    $id = $replacement_state === 'visible thread' ? $parent : $reply;
    $snapshot = $repository->findPublicPost($id);
    if ($snapshot === false) return false;
    // 保存処理での取得後、更新SQLの実行前に別操作が公開状態を変更する状況を再現する。
    if ($replacement_state === 'hidden post') $repository->setPostsVisibility([$id], true);
    if ($replacement_state === 'hidden parent') $repository->setPostsVisibility([$parent], true);
    if ($replacement_state === 'deleted parent') $repository->deletePost($parent);
    $before = $db->query('SELECT * FROM board_log ORDER BY tid')->fetchAll(PDO::FETCH_ASSOC);
    $visible = str_starts_with($replacement_state, 'visible');
    try {
      $repository->updateImage($id, [
        'host' => 'localhost', 'picfile' => 'replacement.png', 'pchfile' => '', 'author_id' => 'artist',
        'psec' => 42, 'utime' => '42秒', 'nsfw' => 0, 'thumbnail' => '',
        'expected_picfile' => $snapshot['picfile'], 'img_w' => 300, 'img_h' => 400, 'tool' => 'Klecks',
      ]);
      $updated = $repository->findPost($id);
      return $visible && $updated['picfile'] === 'replacement.png'
        && (int)$updated['img_w'] === 300 && (int)$updated['img_h'] === 400;
    } catch (RuntimeException $e) {
      return !$visible && $db->query('SELECT * FROM board_log ORDER BY tid')->fetchAll(PDO::FETCH_ASSOC) === $before;
    }
  });
}

smoke_test('content editing preserves sodane increments after the post was read', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $id = $repository->insertPost([
    'thread' => 1, 'sub' => 'Before', 'com' => 'Comment', 'a_name' => 'Author',
    'pwd' => password_hash('owner', PASSWORD_DEFAULT), 'picfile' => '', 'invz' => 0,
    'sodane' => 7, 'nsfw' => 0, 'thumbnail' => '',
  ]);
  $snapshot = $repository->findPost($id);
  $repository->incrementSodane($id);
  $repository->updateContent($id, [
    'name' => 'Author', 'mail' => '', 'sub' => 'After', 'com' => 'Edited', 'url' => '', 'host' => 'localhost',
    'sodane' => $snapshot['sodane'], 'pwdh' => $snapshot['pwd'], 'nsfw' => 0, 'thumbnail' => '',
  ], $snapshot);
  $updated = $repository->findPost($id);
  return (int)$updated['sodane'] === 8 && $updated['sub'] === 'After' && $updated['com'] === 'Edited';
});

smoke_test('content updates fail when the target was deleted before saving', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $id = $repository->insertPost(['thread' => 1, 'sub' => 'Before', 'com' => 'Comment', 'a_name' => 'Author']);
  $snapshot = $repository->findPost($id);
  $db->exec('DELETE FROM board_log WHERE tid = ' . $id);
  try {
    $repository->updateContent($id, [
      'name' => $snapshot['a_name'], 'mail' => '', 'sub' => 'After', 'com' => 'Edited',
      'url' => '', 'host' => 'localhost', 'pwdh' => '', 'nsfw' => 0, 'thumbnail' => '',
    ], $snapshot);
    return false;
  } catch (RuntimeException $e) {
    return $repository->findPost($id) === false;
  }
});

foreach ([
  'image replacement' => ['picfile' => 'new.png', 'nsfw' => 1, 'thumbnail' => 'new-blurred.png'],
  'NSFW enabled without replacement' => ['nsfw' => 1],
  'thumbnail refreshed without replacement' => ['thumbnail' => 'new-thumb.png'],
] as $case => $changes) {
  smoke_test('content edit rejects stale image state: ' . $case, static function () use ($changes): bool {
    $db = new PDO('sqlite::memory:');
    (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
    $repository = new BoardRepository($db);
    $id = $repository->insertPost(['thread' => 1, 'a_name' => 'Owner', 'sub' => 'Before',
      'com' => 'Before', 'picfile' => 'old.png', 'nsfw' => 0, 'thumbnail' => 'old-thumb.png']);
    $snapshot = $repository->findPost($id);
    foreach ($changes as $column => $value) {
      $db->prepare('UPDATE board_log SET ' . $column . ' = ? WHERE tid = ?')->execute([$value, $id]);
    }
    $before = $repository->findPost($id);
    try {
      $repository->updateContent($id, ['name' => 'Owner', 'mail' => '', 'sub' => 'Edited',
        'com' => 'Edited', 'url' => '', 'host' => 'localhost', 'pwdh' => '',
        'nsfw' => 0, 'thumbnail' => $snapshot['thumbnail']], $snapshot);
      return false;
    } catch (PostContentConflictException $e) {
      return $repository->findPost($id) === $before;
    }
  });
}

smoke_test('NSFW edit rolls back generated thumbnails after an image conflict', static function (): bool {
  $directory = sys_get_temp_dir() . '/noreita_edit_conflict_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $db = new PDO('sqlite::memory:');
    (new DatabaseMigrator($db, ':memory:', $directory))->migrate();
    $repository = new BoardRepository($db);
    $id = $repository->insertPost(['thread' => 1, 'a_name' => 'Owner', 'com' => 'Before',
      'picfile' => 'old.png', 'nsfw' => 0, 'thumbnail' => 'old-thumb.png']);
    $snapshot = $repository->findPost($id);
    $image = imagecreatetruecolor(4, 4);
    if (!imagepng($image, $directory . '/old.png') || !imagepng($image, $directory . '/new.png')) return false;
    file_put_contents($directory . '/old-thumb.png', 'old thumbnail');
    file_put_contents($directory . '/winner-thumb.png', 'winning thumbnail');
    $files_before = glob($directory . '/*');
    $winner = null;
    try {
      ImageService::updateNsfwThumbnail($directory, 'old.png', 'old-thumb.png', true, 2, 0600,
        static function (string $thumbnail) use ($db, $repository, $id, $snapshot, &$winner): void {
          $db->prepare('UPDATE board_log SET picfile = ?, nsfw = 1, thumbnail = ? WHERE tid = ?')
            ->execute(['new.png', 'winner-thumb.png', $id]);
          $winner = $repository->findPost($id);
          $repository->updateContent($id, ['name' => 'Owner', 'mail' => '', 'sub' => 'Edited',
            'com' => 'Edited', 'url' => '', 'host' => 'localhost', 'pwdh' => '',
            'nsfw' => 1, 'thumbnail' => $thumbnail], $snapshot);
        });
      return false;
    } catch (PostContentConflictException $e) {
      return $repository->findPost($id) === $winner && glob($directory . '/*') === $files_before
        && file_get_contents($directory . '/winner-thumb.png') === 'winning thumbnail';
    }
  } finally {
    foreach (glob($directory . '/*') ?: [] as $path) unlink($path);
    rmdir($directory);
  }
});

foreach (['stale', 'missing', 'invalid'] as $case) {
  smoke_test('old edit form cannot clear replacement NSFW: ' . $case, static function () use ($case): bool {
    $db = new PDO('sqlite::memory:');
    (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
    $repository = new BoardRepository($db);
    $id = $repository->insertPost(['thread' => 1, 'a_name' => 'Owner', 'pwd' => password_hash('owner', PASSWORD_DEFAULT),
      'picfile' => 'old.png', 'nsfw' => 0, 'thumbnail' => '', 'com' => 'Before']);
    $form_state = PostService::imageStateForEdit($repository->findPost($id));
    $db->exec("UPDATE board_log SET picfile='new.png', nsfw=1, thumbnail='new-blurred.png'");
    $before = $repository->findPost($id);
    $values = ['name' => 'Owner', 'mail' => '', 'sub' => 'Edited', 'com' => 'Edited',
      'url' => '', 'host' => 'localhost', 'edit_nsfw' => false];
    if ($case !== 'missing') $values['edit_image_state'] = $case === 'stale' ? $form_state : ['invalid'];
    try {
      (new PostService($repository, sys_get_temp_dir()))->edit($id, 'owner', $values);
      return false;
    } catch (PostContentConflictException $e) {
      return $repository->findPost($id) === $before;
    }
  });
}

smoke_test('reply previews count only public replies and return the ordered tail for each parent', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $db->exec("INSERT INTO board_log (tid, thread, parent, comid, invz) VALUES
    (1, 1, NULL, NULL, 0), (2, 1, NULL, NULL, 0), (3, 1, NULL, NULL, 1),
    (4, 1, NULL, NULL, 0), (5, 1, NULL, NULL, 0),
    (10, 0, 1, 3, 0), (11, 0, 1, 1, 0), (12, 0, 1, 2, 0),
    (13, 0, 1, 4, 1), (14, 0, 2, 1, 0), (15, 0, 3, 1, 0),
    (16, 0, 5, 1, 0), (17, 0, 1, 3, 0)");
  $repository = new BoardRepository($db);
  $parents = [1, 2, 3, 4];
  $preview = $repository->listReplyPreviews($parents, 2);
  return array_keys($preview) === [1, 2]
    && $preview[1]['total'] === 4 && array_column($preview[1]['replies'], 'tid') === [10, 17]
    && $preview[2]['total'] === 1 && array_column($preview[2]['replies'], 'tid') === [14]
    && $repository->listReplyPreviews($parents, 0) === [
      1 => ['total' => 4, 'replies' => []],
      2 => ['total' => 1, 'replies' => []],
    ]
    && $repository->listReplyPreviews([], 2) === [];
});

smoke_test('old thread warnings are recalculated instead of accumulating', static function (): bool {
  $db = new PDO('sqlite::memory:');
  $db->exec('CREATE TABLE board_log (tid INTEGER PRIMARY KEY, thread INTEGER, shd TEXT)');
  $db->exec("INSERT INTO board_log VALUES (1,1,'0'),(2,0,NULL),(3,1,'0'),(4,1,NULL)");
  $repository = new BoardRepository($db);
  foreach ([
    [1, [1], 2], [1, [1], 0], [2, [1, 3], 1], [1, [1], 1], [0, [], 1], [9, [1, 3, 4], 3], [-1, [], 3],
  ] as [$count, $expected, $expected_writes]) {
    $repository->markOldThreads($count);
    $writes = (int)$db->query('SELECT changes()')->fetchColumn();
    $actual = array_map('intval', $db->query("SELECT tid FROM board_log WHERE shd='1' ORDER BY tid")->fetchAll(PDO::FETCH_COLUMN));
    if ($actual !== $expected || $writes !== $expected_writes) return false;
  }
  return true;
});

smoke_test('empty post passwords cannot authorize owners but administrators retain access', static function (): bool {
  $db = new PDO('sqlite::memory:');
  (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
  $repository = new BoardRepository($db);
  $id = $repository->insertPost([
    'thread' => 1, 'pwd' => password_hash('', PASSWORD_DEFAULT),
  ]);
  $service = new PostService($repository, sys_get_temp_dir());
  try {
    $service->authorize($id, '');
    return false;
  } catch (PostAuthorizationException $e) {
  }
  $admin = $service->authorize($id, '', true);
  if ($admin['role'] !== 'admin' || (int)$admin['post']['tid'] !== $id) return false;

  // "0" is a nonempty password, not a missing credential.
  $zero_id = $repository->insertPost([
    'thread' => 1, 'pwd' => password_hash('0', PASSWORD_DEFAULT),
  ]);
  $owner = $service->authorize($zero_id, '0');
  return $owner['role'] === 'owner' && (int)$owner['post']['tid'] === $zero_id;
});

smoke_test('owner edits distinguish administrator names without changing administrator status', static function (): bool {
  $configuration = Config::all();
  try {
    Config::initializeForTesting($configuration, [
      'admin' => ['name' => '運営', 'cap' => '（一般投稿）'],
    ]);
    $db = new PDO('sqlite::memory:');
    (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
    $repository = new BoardRepository($db);
    $service = new PostService($repository, sys_get_temp_dir());
    foreach ([
      'owner changes name' => ['投稿者', 0, '運営', false, '運営（一般投稿）'],
      'unchanged spoofed name' => ['運営', 0, '運営', false, '運営（一般投稿）'],
      'already distinguished name' => ['運営（一般投稿）', 0, '運営（一般投稿）', false, '運営（一般投稿）'],
      'administrator post owner' => ['運営', 1, '運営', false, '運営'],
      'administrator session' => ['投稿者', 0, '運営', true, '運営'],
    ] as $case => [$stored_name, $admins, $submitted_name, $as_admin, $expected_name]) {
      $id = $repository->insertPost([
        'thread' => 1, 'a_name' => $stored_name, 'admins' => $admins,
        'pwd' => password_hash('owner-pass', PASSWORD_DEFAULT),
        'picfile' => '', 'nsfw' => 0, 'thumbnail' => '', 'invz' => 0,
      ]);
      $role = $service->edit($id, $as_admin ? '' : 'owner-pass', [
        'name' => $submitted_name, 'mail' => '', 'sub' => '名前編集', 'com' => '本文',
        'url' => '', 'host' => 'localhost',
        'edit_image_state' => PostService::imageStateForEdit($repository->findPost($id)),
      ], $as_admin);
      $edited = $repository->findPost($id);
      if ($edited['a_name'] !== $expected_name || (int)$edited['admins'] !== $admins
        || $role !== ($as_admin ? 'admin' : 'owner')) {
        throw new RuntimeException($case . ': name=' . $edited['a_name'] . ', admins=' . $edited['admins']);
      }
    }
    return true;
  } finally {
    Config::initializeForTesting($configuration, []);
  }
});

smoke_test('post service centralizes edit and delete authorization', static function (): bool {
  $image_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_post_service_' . bin2hex(random_bytes(8));
  if (!mkdir($image_dir, 0700)) return false;
  try {
    $db = new PDO('sqlite::memory:');
    (new DatabaseMigrator($db, ':memory:', sys_get_temp_dir()))->migrate();
    $repository = new BoardRepository($db);
    $insert = static function (string $subject, string $password, string $image = '') use ($repository): int {
      return $repository->insertPost([
        'thread' => 1, 'sub' => $subject, 'com' => '本文', 'a_name' => '名前',
        'pwd' => password_hash($password, PASSWORD_DEFAULT), 'picfile' => $image,
        'invz' => 0, 'sodane' => 7, 'age' => 0, 'tree' => time(),
      ]);
    };
    $edit_id = $insert('編集前', 'owner-pass');
    $hide_id = $insert('非表示対象', 'another-pass');
    $delete_id = $insert('削除対象', 'delete-pass', 'owner.png');
    file_put_contents($image_dir . DIRECTORY_SEPARATOR . 'owner.png', 'image');
    $service = new PostService($repository, $image_dir);

    try {
      $service->edit($edit_id, 'wrong-pass', []);
      return false;
    } catch (PostAuthorizationException $e) {
    }
    try {
      $service->edit($edit_id, 'admin-pass', []);
      return false;
    } catch (PostAuthorizationException $e) {
    }
    $service->edit($edit_id, 'owner-pass', [
      'name' => '編集者', 'mail' => '', 'sub' => '編集後', 'com' => '編集本文',
      'url' => '', 'host' => 'localhost', 'sodane' => 0,
      'edit_image_state' => PostService::imageStateForEdit($repository->findPost($edit_id)),
    ]);
    $edited_post = $repository->findPost($edit_id);
    if (($edited_post['sub'] ?? '') !== '編集後' || (int)($edited_post['sodane'] ?? 0) !== 7) return false;

    try {
      $service->delete($hide_id, 'admin-pass', false);
      return false;
    } catch (PostAuthorizationException $e) {
    }
    if ($service->setVisibilityManyAsAdmin([$hide_id], false) !== 1
      || (int)($repository->findPost($hide_id)['invz'] ?? 1) !== 0
      || $service->setVisibilityManyAsAdmin([$hide_id, $hide_id], true) !== 1
      || (int)($repository->findPost($hide_id)['invz'] ?? 0) !== 1) return false;
    if ($service->delete($delete_id, 'delete-pass', false) !== 'deleted'
      || $repository->findPost($delete_id) !== false
      || is_file($image_dir . DIRECTORY_SEPARATOR . 'owner.png')) return false;

    $batch_parent = $insert('一括削除親', 'parent-pass', 'batch-parent.png');
    $batch_reply = $repository->insertPost([
      'thread' => 0, 'parent' => $batch_parent, 'sub' => '一括削除レス', 'com' => '本文',
      'a_name' => '名前', 'pwd' => password_hash('reply-pass', PASSWORD_DEFAULT),
      'picfile' => 'batch-reply.png', 'invz' => 0, 'age' => 0, 'tree' => time(),
    ]);
    $batch_other = $insert('一括削除別記事', 'other-pass', 'batch-other.png');
    $missing_parent = $batch_other + 1000;
    $orphan = $repository->insertPost(['thread' => 0, 'parent' => $missing_parent, 'picfile' => 'orphan.png']);
    $orphan_path = $image_dir . DIRECTORY_SEPARATOR . 'orphan.png';
    file_put_contents($orphan_path, 'orphan image');
    try {
      $service->deleteManyAsAdmin([$missing_parent]);
      return false;
    } catch (PostNotFoundException) {
      // A reply whose parent is missing is not a match for the selected ID.
    }
    foreach (['batch-parent.png', 'batch-reply.png', 'batch-other.png'] as $image) {
      file_put_contents($image_dir . DIRECTORY_SEPARATOR . $image, 'image');
    }
    if ($service->deleteManyAsAdmin([$missing_parent, $batch_parent, $batch_reply, $batch_other, $batch_other, 'invalid']) !== 3
      || $repository->findPost($orphan) === false || !is_file($orphan_path)
      || $repository->findPost($batch_parent) !== false
      || $repository->findPost($batch_reply) !== false
      || $repository->findPost($batch_other) !== false) return false;
    foreach (['batch-parent.png', 'batch-reply.png', 'batch-other.png'] as $image) {
      if (is_file($image_dir . DIRECTORY_SEPARATOR . $image)) return false;
    }

    $owner_parent = $insert('所有者削除親', 'owner-thread-pass', 'owner-thread-parent.png');
    $owner_reply = $repository->insertPost([
      'thread' => 0, 'parent' => $owner_parent, 'sub' => '所有者削除レス', 'com' => '本文',
      'a_name' => '返信者', 'pwd' => password_hash('owner-reply-pass', PASSWORD_DEFAULT),
      'picfile' => 'owner-thread-reply.webp', 'invz' => 0, 'age' => 0, 'tree' => time(),
    ]);
    $owner_thread_files = [
      'owner-thread-parent.png', 'owner-thread-parent.pch',
      'owner-thread-reply.webp', 'owner-thread-reply.psd', 'owner-thread-reply_thumb_nsfw_test.webp',
    ];
    foreach ($owner_thread_files as $image) file_put_contents($image_dir . DIRECTORY_SEPARATOR . $image, 'image');
    if ($service->delete($owner_parent, 'owner-thread-pass', false) !== 'deleted'
      || $repository->findPost($owner_parent) !== false || $repository->findPost($owner_reply) !== false) return false;
    foreach ($owner_thread_files as $image) {
      if (is_file($image_dir . DIRECTORY_SEPARATOR . $image)) return false;
    }

    $new_input = [
      'name' => '投稿者#trip-secret', 'sub' => '新規題名', 'com' => '新規本文', 'mail' => 'mail@example.test#mail-trip-secret', 'url' => '',
      'picfile' => null, 'pwd' => 'new-pass', 'sodane' => 0, 'invz' => 0,
      'resto' => '', 'modid' => '',
    ];
    $settings = [
      'default_name' => '名無し', 'default_comment' => '本文なし', 'default_subject' => '無題',
      'admin_name' => '管理者', 'admin_cap' => '(ではない)', 'is_admin' => false,
    ];
    $spoofed_admin = $service->prepareNewPost(array_merge($new_input, [
      'name' => '管理者', 'com' => '管理者名の試行', 'pwd' => 'admin-pass',
    ]), 'new.example.com', $settings);
    if ($spoofed_admin['name'] !== '管理者(ではない)' || (int)$spoofed_admin['admins'] !== 0) return false;
    $session_admin = $service->prepareNewPost(array_merge($new_input, [
      'name' => '管理者', 'com' => '管理者セッションの投稿', 'pwd' => 'unrelated-post-pass',
    ]), 'new.example.com', array_merge($settings, ['is_admin' => true]));
    if ($session_admin['name'] !== '管理者' || (int)$session_admin['admins'] !== 1) return false;
    $prepared = $service->prepareNewPost($new_input, 'new.example.com', $settings);
    $new_id = $service->createPreparedPost($prepared, [
      'pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0, 'utime' => '',
      'tool' => '', 'nsfw' => false, 'ctype' => null, 'thumbnail' => '',
    ]);
    $new_post = $repository->findPost($new_id);
    $trip_name = generate_trip('投稿者#trip-secret');
    $trip_mail = generate_trip('mail@example.test#mail-trip-secret');
    if (($new_post['sub'] ?? '') !== '新規題名'
      || ($new_post['a_name'] ?? '') !== $trip_name
      || ($new_post['mail'] ?? '') !== $trip_mail
      || PostService::nameForEdit($trip_name, '投稿者#trip-secret', true) !== '投稿者#trip-secret'
      || PostService::nameForEdit($trip_name, '別人#trip-secret', true) !== $trip_name
      || PostService::nameForEdit($trip_name, '投稿者#trip-secret', false) !== $trip_name
      || PostService::mailForEdit($trip_mail, 'mail@example.test#mail-trip-secret', true) !== 'mail@example.test#mail-trip-secret'
      || PostService::mailForEdit($trip_mail, 'other@example.test#mail-trip-secret', true) !== $trip_mail
      || PostService::mailForEdit($trip_mail, 'mail@example.test#mail-trip-secret', false) !== $trip_mail) {
      return false;
    }
    try {
      $service->prepareNewPost($new_input, 'new.example.com', $settings);
      return false;
    } catch (DuplicatePostException $e) {
    }
    $reply_input = array_merge($new_input, [
      'sub' => '返信題名', 'com' => '返信本文', 'resto' => (string)$new_id,
    ]);
    $reply = $service->prepareNewPost($reply_input, 'reply.example.com', $settings);
    $reply_id = $service->createPreparedPost($reply, [
      'pchfile' => '', 'img_w' => 0, 'img_h' => 0, 'psec' => 0, 'utime' => '',
      'tool' => '', 'nsfw' => false, 'ctype' => null, 'thumbnail' => '',
    ]);
    $reply_row = $repository->findPost($reply_id);
    $parent_row = $repository->findPost($new_id);
    if ((int)($reply_row['thread'] ?? 1) !== 0 || (int)($reply_row['parent'] ?? 0) !== $new_id
      || (int)($parent_row['age'] ?? 0) !== 1) return false;
    return true;
  } finally {
    foreach (glob($image_dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($image_dir)) rmdir($image_dir);
  }
});

smoke_test('share service builds validated destination URLs', static function (): bool {
  $servers = ShareService::servers();
  if (end($servers) !== ['直接入力', 'direct']) return false;
  if (ShareService::buildShareUrl('https://x.com', '', '題名', 'https://example.com/post')
    !== 'https://twitter.com/intent/tweet?text=' . rawurlencode('題名 https://example.com/post')) return false;
  if (ShareService::buildShareUrl('direct', 'https://social.example/', 'title', 'https://example.com')
    !== 'https://social.example/share?text=' . rawurlencode('title https://example.com')) return false;
  foreach (['javascript:alert(1)', 'https://user:pass@example.com', 'https://example.com/?redirect=evil'] as $invalid) {
    try {
      ShareService::buildShareUrl('direct', $invalid, 'title', 'url');
      return false;
    } catch (InvalidArgumentException $e) {
    }
  }
  return true;
});

smoke_test('image MIME mapping', static function (): bool {
  return get_image_type('image/jpeg') === '.jpg'
    && get_image_type('image/png') === '.png'
    && get_image_type('image/webp') === '.webp'
    && get_image_type('image/avif') === '.avif';
});

smoke_test('direct image re-encoding removes JPEG metadata', static function (): bool {
  $source = tempnam(sys_get_temp_dir(), 'noreita_exif_source_');
  $destination = tempnam(sys_get_temp_dir(), 'noreita_exif_destination_');
  if ($source === false || $destination === false) return false;
  $marker = 'noreita-exif-' . bin2hex(random_bytes(8));
  try {
    $canvas = imagecreatetruecolor(2, 2);
    if ($canvas === false || !imagejpeg($canvas, $source, 100)) return false;
    unset($canvas);
    $jpeg = file_get_contents($source);
    $metadata = "Exif\x00\x00" . $marker;
    if (!is_string($jpeg) || strlen($jpeg) < 2
      || file_put_contents($source, substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', strlen($metadata) + 2) . $metadata . substr($jpeg, 2)) === false) {
      return false;
    }
    $method = new ReflectionMethod(ImageService::class, 'reencodeUploadedImage');
    $method->invoke(null, $source, $destination, 'image/jpeg');
    $saved = file_get_contents($destination);
    return is_string($saved) && !str_contains($saved, $marker) && @getimagesize($destination) !== false;
  } finally {
    if (is_file($source)) unlink($source);
    if (is_file($destination)) unlink($destination);
  }
});

smoke_test('JPEG orientation is applied before resizing and metadata removal', static function (): bool {
  $source = tempnam(sys_get_temp_dir(), 'noreita_orientation_source_');
  $destination = tempnam(sys_get_temp_dir(), 'noreita_orientation_destination_');
  if ($source === false || $destination === false) return false;
  try {
    $canvas = imagecreatetruecolor(80, 40);
    $colors = [0xff0000, 0x00ff00, 0x0000ff, 0xffff00];
    foreach ($colors as $index => $color) {
      $x = ($index % 2) * 40;
      $y = intdiv($index, 2) * 20;
      imagefilledrectangle($canvas, $x, $y, $x + 39, $y + 19, $color);
    }
    if (!imagejpeg($canvas, $source, 100)) return false;
    $jpeg = file_get_contents($source);
    if (!is_string($jpeg)) return false;
    $corners = [1 => [0, 1, 2, 3], 2 => [1, 0, 3, 2], 3 => [3, 2, 1, 0], 4 => [2, 3, 0, 1],
      5 => [0, 2, 1, 3], 6 => [2, 0, 3, 1], 7 => [3, 1, 2, 0], 8 => [1, 3, 0, 2]];
    $formats = function_exists('imagewebp') ? ['image/jpeg', 'image/webp'] : ['image/jpeg'];
    $method = new ReflectionMethod(ImageService::class, 'reencodeUploadedImage');
    foreach (['II', 'MM'] as $order) {
      foreach ($corners as $orientation => $expected_corners) {
        $exif = "Exif\0\0" . $order . ($order === 'II'
          ? pack('vVv', 42, 8, 1) . pack('vvVv', 0x112, 3, 1, $orientation)
          : pack('nNn', 42, 8, 1) . pack('nnNn', 0x112, 3, 1, $orientation)) . "\0\0\0\0\0\0";
        file_put_contents($source, substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', strlen($exif) + 2)
          . $exif . substr($jpeg, 2));
        foreach ($formats as $format) {
          $result = $method->invoke(null, $source, $destination, 'image/jpeg', $format, 40, 50);
          $width = $orientation >= 5 ? 25 : 40;
          $height = $orientation >= 5 ? 50 : 20;
          if ($result !== ['width' => $width, 'height' => $height]) {
            throw new RuntimeException("Wrong dimensions: {$order}/{$orientation}/{$format}");
          }
          $bytes = file_get_contents($destination);
          if (!is_string($bytes) || str_contains($bytes, "Exif\0\0")) return false;
          $saved = imagecreatefromstring($bytes);
          if ($saved === false || imagesx($saved) !== $width || imagesy($saved) !== $height) return false;
          foreach ($expected_corners as $index => $expected_color) {
            $pixel = imagecolorat($saved, (int)(($index % 2 + 0.5) * $width / 2), (int)((intdiv($index, 2) + 0.5) * $height / 2));
            foreach ([16, 8, 0] as $shift) {
              if (abs((($pixel >> $shift) & 255) - (($colors[$expected_color] >> $shift) & 255)) > 60) {
                throw new RuntimeException("Wrong corner {$index}: {$order}/{$orientation}/{$format}");
              }
            }
          }
        }
      }
    }
    return true;
  } finally {
    if (is_file($source)) unlink($source);
    if (is_file($destination)) unlink($destination);
  }
});

smoke_test('invalid JPEG orientation metadata is ignored safely', static function (): bool {
  $source = tempnam(sys_get_temp_dir(), 'noreita_invalid_exif_source_');
  $destination = tempnam(sys_get_temp_dir(), 'noreita_invalid_exif_destination_');
  if ($source === false || $destination === false) return false;
  try {
    $canvas = imagecreatetruecolor(8, 4);
    if (!imagejpeg($canvas, $source)) return false;
    $jpeg = file_get_contents($source);
    $method = new ReflectionMethod(ImageService::class, 'reencodeUploadedImage');
    foreach (['', "Exif\0\0", "Exif\0\0II" . pack('vV', 42, 0xffffffff),
      "Exif\0\0MM" . pack('nNn', 42, 8, 1) . pack('nnNn', 0x112, 3, 1, 9) . "\0\0\0\0\0\0"] as $exif) {
      file_put_contents($source, substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));
      if ($method->invoke(null, $source, $destination, 'image/jpeg') !== ['width' => 8, 'height' => 4]) return false;
    }
    return true;
  } finally {
    if (is_file($source)) unlink($source);
    if (is_file($destination)) unlink($destination);
  }
});

foreach (['gif', 'png'] as $palette_format) {
  smoke_test('small palette ' . $palette_format . ' converts to WebP with transparency', static function () use ($palette_format): bool {
    if (!function_exists('imagewebp') || !function_exists('imagecreatefromwebp')) return true;
    $source = tempnam(sys_get_temp_dir(), 'noreita_palette_source_');
    $destination = tempnam(sys_get_temp_dir(), 'noreita_palette_destination_');
    if ($source === false || $destination === false) return false;
    try {
      $canvas = imagecreate(4, 2);
      if ($canvas === false) return false;
      $transparent = imagecolorallocate($canvas, 0, 0, 0);
      imagecolortransparent($canvas, $transparent);
      $red = imagecolorallocate($canvas, 255, 0, 0);
      imagesetpixel($canvas, 3, 1, $red);
      $encoder = $palette_format === 'gif' ? 'imagegif' : 'imagepng';
      if (!$encoder($canvas, $source)) return false;
      $method = new ReflectionMethod(ImageService::class, 'reencodeUploadedImage');
      $result = $method->invoke(null, $source, $destination, 'image/' . $palette_format, 'image/webp', 1600, 1600);
      $info = getimagesize($destination);
      $saved = imagecreatefromwebp($destination);
      if ($saved === false) return false;
      $clear_pixel = imagecolorsforindex($saved, imagecolorat($saved, 0, 0));
      $opaque_pixel = imagecolorsforindex($saved, imagecolorat($saved, 3, 1));
      return $result === ['width' => 4, 'height' => 2]
        && is_array($info) && $info['mime'] === 'image/webp' && $info[0] === 4 && $info[1] === 2
        && $clear_pixel['alpha'] === 127 && $opaque_pixel['alpha'] === 0;
    } finally {
      if (is_file($source)) unlink($source);
      if (is_file($destination)) unlink($destination);
    }
  });
}

smoke_test('animated WebP is accepted without GD frame decoding and remains intact for NSFW', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_animated_webp_' . bin2hex(random_bytes(8));
  $temp = $root . DIRECTORY_SEPARATOR . 'tmp';
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  if (!mkdir($temp, 0700, true) || !mkdir($images, 0700, true)) return false;
  $webp = base64_decode('UklGRsAAAABXRUJQVlA4WAoAAAACAAAABwAABwAAQU5JTQYAAAD/////AABBTk1GSAAAAAAAAAAAAAcAAAcAAGQAAAJWUDggMAAAANABAJ0BKggACAACADQloAJ0ugH4AAOwAP7wxAv/ILlhdcjX/yA/5Af8gP/48gAAAEFOTUZEAAAAAAAAAAAABwAABwAAyAAAAFZQOCAsAAAAlAEAnQEqCAAIAAAANCWgAnS6AAOYAP75k2//kB//kB//kB//ID/iF3sgMAA=', true);
  try {
    if ($webp === false || file_put_contents($temp . DIRECTORY_SEPARATOR . 'animated.webp', $webp) !== strlen($webp)) return false;
    $source_hash = hash_file('sha256', $temp . DIRECTORY_SEPARATOR . 'animated.webp');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'animated.dat', "ip\thost\tagent\t.webp\tcode\trep\t100\t160\t\tneo");
    $result = ImageService::finalizeNewPost($temp, $images, 'animated.webp', 'code', 'new', true, 100, true, 0600);
    $thumbnail = $images . DIRECTORY_SEPARATOR . (string)$result['thumbnail'];
    $thumbnail_image = is_file($thumbnail) ? @imagecreatefromstring((string)file_get_contents($thumbnail)) : false;
    $thumbnail_color = $thumbnail_image === false ? 0 : imagecolorat($thumbnail_image, 0, 0);
    unset($thumbnail_image);
    return hash_file('sha256', $images . DIRECTORY_SEPARATOR . 'animated.webp') === $source_hash
      && str_starts_with((string)$result['thumbnail'], 'animated_thumb_nsfw_')
      && is_file($thumbnail)
      && (($thumbnail_color >> 16) & 0xff) > 0;
  } finally {
    foreach ([$temp, $images] as $directory) {
      foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) if (is_file($file)) unlink($file);
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('animated WebP without a decodable ANMF frame is rejected', static function (): bool {
  $file = tempnam(sys_get_temp_dir(), 'noreita_invalid_animated_webp_');
  if ($file === false) return false;
  // VP8X with the animation flag, ANIM, and an ANMF header but no nested VP8/VP8L image chunk.
  $webp = 'RIFF' . pack('V', 60) . 'WEBP'
    . 'VP8X' . pack('V', 10) . "\x02\x00\x00\x00\x07\x00\x00\x07\x00\x00"
    . 'ANIM' . pack('V', 6) . "\x00\x00\x00\x00\x00\x00"
    . 'ANMF' . pack('V', 16) . str_repeat("\x00", 16);
  try {
    if (file_put_contents($file, $webp) !== strlen($webp)) return false;
    $method = new ReflectionMethod(ImageService::class, 'isDecodableImage');
    return $method->invoke(null, $file, 'image/webp') === false;
  } finally {
    if (is_file($file)) unlink($file);
  }
});

smoke_test('animated WebP frame dimensions and offsets must fit the canvas before decoding', static function (): bool {
  if (!function_exists('imagewebp')) return true;
  $file = tempnam(sys_get_temp_dir(), 'noreita_webp_dimensions_');
  if ($file === false) return false;
  try {
    $image = imagecreatetruecolor(4, 3);
    imagewebp($image, $file, IMG_WEBP_LOSSLESS);
    unset($image);
    $chunks = substr((string)file_get_contents($file), 12);
    $u24 = static fn (int $value): string => substr(pack('V', $value), 0, 3);
    $chunk = static fn (string $type, string $data): string =>
      $type . pack('V', strlen($data)) . $data . (strlen($data) % 2 ? "\0" : '');
    $frame = static fn (int $width, int $height, int $x = 0, int $y = 0): string =>
      $chunk('ANMF', $u24($x) . $u24($y) . $u24($width - 1) . $u24($height - 1)
        . str_repeat("\0", 4) . $chunks);
    foreach ([
      [8, 6, $frame(4, 3, 1, 1), true],
      [8, 6, $frame(1, 1), false],
      [3, 6, $frame(4, 3), false],
      [8, 2, $frame(4, 3), false],
      [4, 3, $frame(4, 3, 1), false],
      [8, 6, $frame(4, 3) . $frame(1, 1), false],
    ] as [$width, $height, $frames, $expected]) {
      $body = 'WEBP' . $chunk('VP8X', "\x02\0\0\0" . $u24($width - 1) . $u24($height - 1))
        . $chunk('ANIM', str_repeat("\0", 6)) . $frames;
      file_put_contents($file, 'RIFF' . pack('V', strlen($body)) . $body);
      clearstatcache(true, $file);
      if (ImageService::validateUpload($file, ['image/webp']) !== $expected) return false;
    }
    return true;
  } finally {
    unlink($file);
  }
});

smoke_test('animated AVIF NSFW thumbnails use the largest declared frame dimensions', static function (): bool {
  $file = tempnam(sys_get_temp_dir(), 'noreita_animated_avif_');
  if ($file === false) return false;
  $avif = base64_decode('AAAAHGZ0eXBhdmlmAAAAAG1pZjFhdmlmbWlhZgAAARdtZXRhAAAAAAAAACFoZGxyAAAAAAAAAABwaWN0AAAAAAAAAAAAAAAAAAAAAA5waXRtAAAAAAABAAAANGlsb2MAAAAAREAAAgABAAAAAAE7AAEAAAAAAAAAIAACAAAAAAFbAAEAAAAAAAAAIQAAADhpaW5mAAAAAAACAAAAFWluZmUCAAAAAAEAAGF2MDEAAAAAFWluZmUCAAAAAAIAAGF2MDEAAAAAcGlwcnAAAABMaXBjbwAAAAxhdjFDgUBsAAAAABRpc3BlAAAAAAAAAAgAAAAIAAAAEHBpeGkAAAAAAwwMDAAAABRpc3BlAAAAAAAAABAAAAAMAAAAHGlwbWEAAAAAAAAAAgABA4ECAwACA4EEAwAAAEltZGF0EgAKCVgIv2NAQ0G4QDIRGAAOOOOEAACwE1TtMKTrDPwSAAoJWAz+2NAQ0G4QMhIYAA4444QAAKmOWC/DBU5Nq4A=', true);
  try {
    if ($avif === false || file_put_contents($file, $avif) !== strlen($avif)) return false;
    $method = new ReflectionMethod(ImageService::class, 'animatedAvifDimensions');
    $dimensions = $method->invoke(null, $file, 8, 8);
    return $dimensions === ['width' => 16, 'height' => 12];
  } finally {
    if (is_file($file)) unlink($file);
  }
});

smoke_test('animated AVIF ignores ispe-like bytes outside its property container', static function (): bool {
  $file = tempnam(sys_get_temp_dir(), 'noreita_animated_avif_ispe_');
  if ($file === false) return false;
  $avif = base64_decode('AAAAHGZ0eXBhdmlmAAAAAG1pZjFhdmlmbWlhZgAAARdtZXRhAAAAAAAAACFoZGxyAAAAAAAAAABwaWN0AAAAAAAAAAAAAAAAAAAAAA5waXRtAAAAAAABAAAANGlsb2MAAAAAREAAAgABAAAAAAE7AAEAAAAAAAAAIAACAAAAAAFbAAEAAAAAAAAAIQAAADhpaW5mAAAAAAACAAAAFWluZmUCAAAAAAEAAGF2MDEAAAAAFWluZmUCAAAAAAIAAGF2MDEAAAAAcGlwcnAAAABMaXBjbwAAAAxhdjFDgUBsAAAAABRpc3BlAAAAAAAAAAgAAAAIAAAAEHBpeGkAAAAAAwwMDAAAABRpc3BlAAAAAAAAABAAAAAMAAAAHGlwbWEAAAAAAAAAAgABA4ECAwACA4EEAwAAAEltZGF0EgAKCVgIv2NAQ0G4QDIRGAAOOOOEAACwE1TtMKTrDPwSAAoJWAz+2NAQ0G4QMhIYAA4444QAAKmOWC/DBU5Nq4A=', true);
  try {
    if ($avif === false) return false;
    // A forged top-level ispe must not be interpreted as a property inside meta/iprp/ipco.
    $avif .= pack('N', 20) . 'ispe' . "\x00\x00\x00\x00" . pack('N', 1000000) . pack('N', 1000000);
    if (file_put_contents($file, $avif) !== strlen($avif)) return false;
    $method = new ReflectionMethod(ImageService::class, 'animatedAvifDimensions');
    return $method->invoke(null, $file, 8, 8) === ['width' => 16, 'height' => 12];
  } finally {
    if (is_file($file)) unlink($file);
  }
});

smoke_test('image upload formats require matching GD decoders and encoders', static function (): bool {
  $without_avif = static fn(string $function): bool => $function !== 'imagecreatefromavif';
  $without_webp_encoder = static fn(string $function): bool => $function !== 'imagewebp';
  $with_everything = static fn(string $function): bool => true;
  $limited = ImageService::supportedUploadFormats($without_avif);
  $without_webp = ImageService::supportedUploadFormats($without_webp_encoder);
  $complete = ImageService::supportedUploadFormats($with_everything);
  return !isset($limited['image/avif'])
    && isset($limited['image/png'], $limited['image/jpeg'], $limited['image/gif'], $limited['image/webp'])
    && !isset($without_webp['image/webp'])
    && isset($complete['image/avif'])
    && ImageService::uploadAccept($without_avif) === 'image/png,image/jpeg,image/gif,image/webp'
    && ImageService::uploadFormatLabel($without_avif) === 'PNG / JPEG / GIF / WebP'
    && str_ends_with(ImageService::uploadFormatLabel($with_everything), ' / AVIF');
});

smoke_test('image directory usage is counted and formatted', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_usage_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'one.png', str_repeat('a', 1024));
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'two.pch', str_repeat('b', 512));
    mkdir($directory . DIRECTORY_SEPARATOR . 'nested', 0700);
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'nested' . DIRECTORY_SEPARATOR . 'ignored.png', 'ignored');
    $usage = ImageService::directoryUsage($directory);
    return $usage === ['files' => 2, 'bytes' => 1536]
      && ImageService::formatBytes($usage['bytes']) === '1.5 KiB'
      && ImageService::formatBytes(0) === '0 B';
  } finally {
    safe_unlink($directory . DIRECTORY_SEPARATOR . 'one.png');
    safe_unlink($directory . DIRECTORY_SEPARATOR . 'two.pch');
    safe_unlink($directory . DIRECTORY_SEPARATOR . 'nested' . DIRECTORY_SEPARATOR . 'ignored.png');
    if (is_dir($directory . DIRECTORY_SEPARATOR . 'nested')) rmdir($directory . DIRECTORY_SEPARATOR . 'nested');
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('animation filenames reject path traversal', static function (): bool {
  return ImageService::isSafeAnimationFilename('1712345678901234.pch')
    && ImageService::isSafeAnimationFilename('legacy-name_01.spch')
    && ImageService::isSafeAnimationFilename('drawing.tgkr')
    && !ImageService::isSafeAnimationFilename('../secret.pch')
    && !ImageService::isSafeAnimationFilename('subdir/secret.pch')
    && !ImageService::isSafeAnimationFilename('drawing.php')
    && !ImageService::isSafeAnimationFilename('drawing.chi')
    && !ImageService::isSafeAnimationFilename('.pch');
});

smoke_test('uploaded animation headers distinguish NEO PCH and Tegaki TGKR', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_animation_header_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $pch = $directory . DIRECTORY_SEPARATOR . 'sample.pch';
  $tgkr = $directory . DIRECTORY_SEPARATOR . 'sample.tgkr';
  $invalid = $directory . DIRECTORY_SEPARATOR . 'invalid.pch';
  try {
    file_put_contents($pch, "NEO\0" . pack('v', 640) . pack('v', 480) . "\0\0\0\0");
    file_put_contents($tgkr, 'TGK' . chr(1) . pack('N', 1024) . "\1\2\3\1");
    file_put_contents($invalid, 'OLD' . str_repeat("\0", 9));
    $neo = ImageService::animationUploadInfo($pch, 'client.PCH');
    $tegaki = ImageService::animationUploadInfo($tgkr, 'client.tgkr');
    if ($neo !== ['extension' => 'pch', 'tool' => 'neo', 'width' => 640, 'height' => 480]
      || $tegaki !== ['extension' => 'tgkr', 'tool' => 'tegaki', 'width' => 0, 'height' => 0]) {
      return false;
    }
    try {
      ImageService::animationUploadInfo($invalid, 'invalid.pch');
      return false;
    } catch (ImageUploadException $e) {
      return $e->getCode() === 422;
    }
  } finally {
    safe_unlink($pch);
    safe_unlink($tgkr);
    safe_unlink($invalid);
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('posted image filenames reject invalid continuation targets', static function (): bool {
  return ImageService::isSafePostedImageFilename('1784.png')
    && ImageService::isSafePostedImageFilename('drawing-name.webp')
    && !ImageService::isSafePostedImageFilename('1784')
    && !ImageService::isSafePostedImageFilename('../1784.png')
    && !ImageService::isSafePostedImageFilename('drawing.php');
});

smoke_test('temporary images with long User-Agents are listed, authorized, found, and cleaned up', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_temp_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $now = 1700000000;
  try {
    file_put_contents($directory . DIRECTORY_SEPARATOR . '100.png', 'image');
    $long_agent = str_repeat('A', 4096);
    $metadata = "127.0.0.1\thost\t{$long_agent}\t.png\tuser-a\treplace-a\t100\t160\t0\tneo";
    file_put_contents($directory . DIRECTORY_SEPARATOR . '100.dat', $metadata);
    file_put_contents($directory . DIRECTORY_SEPARATOR . '200.png', 'image');
    file_put_contents($directory . DIRECTORY_SEPARATOR . '200.dat', "127.0.0.2\thost\tagent\t.png\tuser-b\treplace-b\t200\t230\t0\tklecks");
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'orphan.dat', "127.0.0.3\thost\tagent\t.png\tuser-c\treplace-c\t0\t0\t0\tneo");

    $images = ImageService::listTemporaryImages($directory);
    $found = ImageService::findTemporaryImageByReplacementCode($directory, 'replace-b');
    if (count($images) !== 2 || $images[0]['filename'] !== '100.png'
      || $images[0]['paint_seconds'] !== 60 || $images[0]['tool'] !== 'neo'
      || $images[0]['user_agent'] !== $long_agent || $images[0]['user_code'] !== 'user-a'
      || (ImageService::findTemporaryImageByReplacementCode($directory, 'replace-a')['filename'] ?? '') !== '100.png'
      || $found === null || $found['base_name'] !== '200'
      || ImageService::findTemporaryImageByReplacementCode($directory, 'missing') !== null) {
      return false;
    }

    file_put_contents($directory . DIRECTORY_SEPARATOR . '100.pch', 'animation');
    file_put_contents($directory . DIRECTORY_SEPARATOR . '100.psd', 'working data');
    file_put_contents($directory . DIRECTORY_SEPARATOR . '100.npch', 'working data');
    touch($directory . DIRECTORY_SEPARATOR . '100.png', $now - 86401);
    $entries = ImageService::temporaryImageEntries($directory, 1, $now);
    $entries_by_filename = [];
    foreach ($entries as $entry) $entries_by_filename[$entry['filename']] = $entry;
    $storage = ImageService::temporaryImageStorage($directory, '100.png');
    $owner_image = ImageService::authorizedTemporaryImage($directory, '100.png', 'user-a', false);
    $other_user_image = ImageService::authorizedTemporaryImage($directory, '100.png', 'user-b', false);
    $admin_image = ImageService::authorizedTemporaryImage($directory, '100.png', '', true);
    $work_file = ImageService::authorizedTemporaryImage($directory, '100.pch', 'user-a', false);
    $deleted = ImageService::deleteTemporaryImages($directory, ['100.png', '../invalid.png']);
    if (count($entries) !== 2 || !isset($entries_by_filename['100.png']) || !$entries_by_filename['100.png']['expired']
      || $storage['related_files'] !== 5
      || $storage['related_bytes'] !== strlen($metadata) + strlen('imageanimationworking dataworking data')
      || $deleted['images'] !== 1 || $deleted['files'] !== 5
      || $deleted['skipped'] !== 0 || is_file($directory . DIRECTORY_SEPARATOR . '100.png')
      || is_file($directory . DIRECTORY_SEPARATOR . '100.dat') || is_file($directory . DIRECTORY_SEPARATOR . '100.pch')
      || is_file($directory . DIRECTORY_SEPARATOR . '100.psd')
      || is_file($directory . DIRECTORY_SEPARATOR . '100.npch')
      || !is_array($owner_image) || $owner_image['mime_type'] !== 'image/png'
      || $other_user_image !== null || !is_array($admin_image) || $work_file !== null) {
      return false;
    }

    file_put_contents($directory . DIRECTORY_SEPARATOR . 'expired.tmp', 'old');
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'pchup-test-tmp.pch', 'old upload');
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'recent.tmp', 'recent');
    touch($directory . DIRECTORY_SEPARATOR . 'expired.tmp', $now - 86401);
    touch($directory . DIRECTORY_SEPARATOR . 'pchup-test-tmp.pch', $now - 301);
    touch($directory . DIRECTORY_SEPARATOR . 'recent.tmp', $now - 60);
    $access_rule = $directory . DIRECTORY_SEPARATOR . '.htaccess';
    file_put_contents($access_rule, 'Require all denied');
    touch($access_rule, $now - 86401);

    return ImageService::cleanupTemporaryFiles($directory, 1, $now) === 2
      && !is_file($directory . DIRECTORY_SEPARATOR . 'expired.tmp')
      && !is_file($directory . DIRECTORY_SEPARATOR . 'pchup-test-tmp.pch')
      && is_file($directory . DIRECTORY_SEPARATOR . 'recent.tmp')
      && is_file($access_rule);
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '{,.ht}*', GLOB_BRACE) ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('animation playback data is built by the image service', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_playback_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $image = imagecreatetruecolor(120, 80);
    imagepng($image, $directory . DIRECTORY_SEPARATOR . 'drawing.png');
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'drawing.pch', 'NEO animation');

    $data = ImageService::animationPlaybackData($directory, 'drawing.pch', 12);
    return $data['tool'] === 'neo' && $data['template_type'] === 'standard'
      && $data['picw'] === 120 && $data['pich'] === 80
      && $data['w'] === 300 && $data['h'] === 326
      && $data['pchfile'] === './drawing.pch'
      && $data['datasize'] === strlen('NEO animation') && $data['speed'] === 12;
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('external URL security boundaries', static function (): bool {
  return ExternalImageService::resolvePublicIp('127.0.0.1') === false
    && ExternalImageService::resolvePublicIp('192.168.1.1') === false
    && ExternalImageService::resolvePublicIp('169.254.169.254') === false
    && ExternalImageService::resolvePublicIp('::1') === false
    && ExternalImageService::resolveRedirectUrl('https://example.com/a/b.png', '../c.png') === 'https://example.com/c.png'
    && ExternalImageService::resolveRedirectUrl('https://example.com/a/b.png', "https://example.com/x\nInjected: yes") === false;
});

smoke_test('external link previews parse cached OGP metadata without fetching in the browser', static function (): bool {
  $html = '<html><head><meta property="og:title" content="Example title"><meta property="og:description" content="Example description"><meta property="og:image" content="/card.png"></head></html>';
  $metadata = ExternalLinkPreviewService::metadataFromHtml($html, 'https://example.com/page');
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_link_preview_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $cache = $directory . DIRECTORY_SEPARATOR . '.external-link-previews';
    if (!mkdir($cache, 0700)) return false;
    $url = 'https://93.184.216.34/example';
    $payload = json_encode(['stored_at' => time(), 'preview' => ['title' => 'Cached title', 'description' => 'Cached description', 'image' => '']]);
    if (!is_string($payload) || file_put_contents($cache . DIRECTORY_SEPARATOR . hash('sha256', $url) . '.json', $payload) === false) return false;
    $service = new ExternalLinkPreviewService($directory, 0600, 0700);
    $card = $service->addCards('<a href="' . $url . '">' . $url . '</a>');
    return $metadata === ['title' => 'Example title', 'description' => 'Example description', 'image' => 'https://example.com/card.png']
      && str_contains($card, 'external-link-card') && str_contains($card, 'Cached title')
      && !str_contains($service->addCards('<a href="https://93.184.216.34/image.png">image</a>'), 'external-link-card');
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '.external-link-previews' . DIRECTORY_SEPARATOR . '*') ?: [] as $file) unlink($file);
    if (is_dir($directory . DIRECTORY_SEPARATOR . '.external-link-previews')) rmdir($directory . DIRECTORY_SEPARATOR . '.external-link-previews');
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('X post links use the official embed API for author and text', static function (): bool {
  $api = 'https://publish.x.com/oembed?omit_script=1&dnt=true&url=https%3A%2F%2Fx.com%2Fi%2Fstatus%2F20';
  foreach (['https://x.com/jack/status/20', 'https://twitter.com/jack/status/20?s=20', 'https://mobile.twitter.com/i/web/status/20/photo/1', 'https://x.com/i/status/20#m'] as $url) {
    if (ExternalLinkPreviewService::xPostApiUrl($url) !== $api) return false;
  }
  foreach (['https://x.com/jack', 'https://x.com.example.com/jack/status/20', 'https://example.com/x.com/jack/status/20', 'https://x.com/jack/status/20abc'] as $url) {
    if (ExternalLinkPreviewService::xPostApiUrl($url) !== null) return false;
  }
  $json = json_encode([
    'author_name' => 'A <3 & B', 'author_url' => 'https://x.com/jack',
    'html' => '<blockquote class="twitter-tweet"><p lang="ja" dir="ltr">one &amp; two<br>three <a href="https://t.co/x">#tag</a></p>&mdash; A</blockquote>',
  ], JSON_THROW_ON_ERROR);
  return ExternalLinkPreviewService::metadataFromXPost($json)
      === ['title' => 'A <3 & B (@jack)', 'description' => 'one & two three #tag', 'image' => '']
    && ExternalLinkPreviewService::metadataFromXPost('{"error":"not found"}') === null
    && ExternalLinkPreviewService::metadataFromXPost('<html>') === null;
});

foreach ([
  'valid account' => [200, '{"id":"account-id","username":"test"}', true],
  'unauthorized' => [401, '{"error":{"code":"AUTHENTICATION_FAILED"}}', false],
  'missing permission' => [403, '{"error":{"code":"PERMISSION_DENIED"}}', false],
  'server error' => [500, '{"id":"account-id"}', false],
  'transport error' => [0, false, false],
  'empty response' => [204, '', false],
  'invalid JSON' => [200, '<html>error</html>', false],
  'API error' => [200, '{"error":{"code":"ERROR"}}', false],
  'empty account ID' => [200, '{"id":""}', false],
  'invalid account ID' => [200, '{"id":[]}', false],
] as $case => [$status, $response, $expected]) {
  smoke_test('Misskey cached token response: ' . $case, static fn (): bool =>
    MisskeyTokenVerifier::isValidResponse($status, $response) === $expected);
}

smoke_test('Misskey token verification rejects unsafe servers and empty tokens', static function (): bool {
  return !MisskeyTokenVerifier::isValid('https://127.0.0.1', 'test-token')
    && !MisskeyTokenVerifier::isValid('https://localhost', 'test-token')
    && !MisskeyTokenVerifier::isValid('https://example.com', '');
});

smoke_test('Misskey server URLs reject SSRF destinations', static function (): bool {
  return MisskeyServerSecurity::resolvePublicIp('127.0.0.1') === false
    && MisskeyServerSecurity::resolvePublicIp('169.254.169.254') === false
    && MisskeyServerSecurity::resolvePublicIp('93.184.216.34') === '93.184.216.34'
    && MisskeyServerSecurity::normalizeBaseUrl('https://127.0.0.1') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://169.254.169.254') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://localhost') === false
    && MisskeyServerSecurity::normalizeBaseUrl('http://misskey.io') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://user:pass@misskey.io') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://misskey.io:8443') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://misskey.io/api') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://misskey.io/?query=1') === false
    && MisskeyServerSecurity::normalizeBaseUrl('https://misskey.io/#fragment') === false
    && MisskeyServerSecurity::curlOptions('https://127.0.0.1') === false;
});

smoke_test('cached external image thumbnail link', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_external_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $url = 'https://example.com/picture.png';
  $thumbnail = $directory . DIRECTORY_SEPARATOR . md5($url) . '_thumb.jpg';
  try {
    file_put_contents($thumbnail, 'cached thumbnail');
    $service = new ExternalImageService($directory, 'thumbnail/', 200, 0600, 0700);
    $html = $service->addThumbnailLinks('image: ' . $url);
    return str_contains($html, 'href="' . $url . '"')
      && str_contains($html, 'src="thumbnail/' . basename($thumbnail) . '"');
  } finally {
    if (is_file($thumbnail)) unlink($thumbnail);
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('queried image URLs do not consume following normal URLs during autolinking', static function (): bool {
  $image = 'https://example.test/picture.png?size=large&v=2';
  $first = 'https://example.test/page?a=1&b=2';
  $second = 'http://example.test/other';
  $input = htmlspecialchars($image . ' ' . $first . "\t" . $second, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $html = auto_link($input);
  preg_match_all('/href="([^"]+)"/', $html, $matches);
  $links = array_map(static fn (string $url): string => html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $matches[1]);
  return $links === [$first, $second]
    && str_contains($html, htmlspecialchars($image, ENT_QUOTES | ENT_HTML5, 'UTF-8'))
    && html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8') === $image . ' ' . $first . "\t" . $second;
});

smoke_test('external image URLs decode HTML once for cache lookup and escape links once', static function (): bool {
  $directory = sys_get_temp_dir() . '/noreita_external_query_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $service = new ExternalImageService($directory, 'thumbnail/', 200, 0600, 0700, 0600, 2, 0);
    foreach (['?a=1&b=2', '?token=a%26b%3Dc&size=200', '?value=&amp;&size=200', '?value="\'<> &size=200'] as $query) {
      $url = 'https://example.com/picture.png' . str_replace(' ', '%20', $query);
      $escaped = htmlspecialchars($url, ENT_QUOTES | ENT_HTML5);
      $thumbnail = md5($url) . '_thumb.jpg';
      if (file_put_contents($directory . '/' . $thumbnail, 'cached thumbnail') === false) return false;
      $html = $service->addThumbnailLinks(auto_link('image: ' . $escaped));
      if (!str_contains($html, 'src="thumbnail/' . $thumbnail . '"')
        || substr_count($html, 'href="' . $escaped . '"') !== 2
        || $service->thumbnailUrlFor($url) !== 'thumbnail/' . $thumbnail) return false;
      preg_match_all('/href="([^"]+)"/', $html, $links);
      foreach ($links[1] as $link) {
        if (html_entity_decode($link, ENT_QUOTES | ENT_HTML5) !== $url) return false;
      }
    }
    return true;
  } finally {
    foreach (glob($directory . '/*') ?: [] as $file) unlink($file);
    rmdir($directory);
  }
});

foreach (['short first', 'long first', 'URL limit', 'short cached only'] as $case) {
  smoke_test('external image URLs with a shared prefix stay independent: ' . $case, static function () use ($case): bool {
    $directory = sys_get_temp_dir() . '/noreita_external_prefix_' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) return false;
    $short = 'https://example.com/picture.png';
    $long = $short . '?a=1&amp;b=2';
    $urls = $case === 'long first' ? [$long, $short, $short] : [$short, $long, $short];
    $unchanged = $short . '.txt';
    $selected = $case === 'URL limit' || $case === 'short cached only' ? [$short] : [$short, $long];
    try {
      foreach ($case === 'short cached only' ? [$short] : [$short, $long] as $url) {
        $filename = md5(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) . '_thumb.jpg';
        if (file_put_contents($directory . '/' . $filename, 'cached thumbnail') === false) return false;
      }
      $service = new ExternalImageService($directory, 'thumbnail/', 200, 0600, 0700, 0600,
        $case === 'URL limit' ? 1 : 2, 0);
      $html = $service->addThumbnailLinks(implode(' ', $urls) . ' ' . $unchanged);
      $expected_links = [];
      foreach ($urls as $url) {
        if (in_array($url, $selected, true)) {
          array_push($expected_links, $url, $url);
        } elseif (!str_contains($html, $url)) {
          return false;
        }
      }
      preg_match_all('/href="([^"]+)"/', $html, $links);
      return $links[1] === $expected_links
        && substr_count($html, '<img ') === count($expected_links) / 2
        && str_contains($html, $unchanged)
        && !str_contains($html, '</a>?a=1');
    } finally {
      foreach (glob($directory . '/*') ?: [] as $file) unlink($file);
      rmdir($directory);
    }
  });
}

smoke_test('external image thumbnails use a stable cache filename and remove legacy or expired files', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_external_cache_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  $input = $directory . DIRECTORY_SEPARATOR . 'source.png';
  $output = null;
  $legacy = $directory . DIRECTORY_SEPARATOR . 'noreita_thumb_legacy.avif';
  try {
    $image = imagecreatetruecolor(4, 4);
    if ($image === false || !imagepng($image, $input)) return false;
    $thumbnail = new Thumbnail($input, $directory, 20, false, 'cached_thumb');
    if (!$thumbnail->createThumbnail()) return false;
    $output = $thumbnail->getOutputPath();
    $cached = $directory . DIRECTORY_SEPARATOR . 'cached_thumb.' . pathinfo((string)$output, PATHINFO_EXTENSION);
    if ($output !== $cached || !is_file($cached)) return false;
    $expired = $directory . DIRECTORY_SEPARATOR . 'expired_thumb.webp';
    $unrelated = $directory . DIRECTORY_SEPARATOR . 'unrelated.webp';
    $old = time() - 2 * 86400;
    if (file_put_contents($legacy, 'legacy') === false || !touch($expired, $old) || !touch($unrelated, $old)) return false;

    ExternalImageService::cleanupThumbnails($directory, 0);
    if (is_file($legacy) || !is_file($expired)) return false;

    if (!touch($legacy)) return false;
    ExternalImageService::cleanupThumbnails($directory, 1);
    return !is_file($legacy) && !is_file($expired) && is_file($cached) && is_file($unrelated);
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('external image thumbnails limit URLs and cache failures briefly', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_external_limits_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $cached_urls = [
      'https://example.com/one.png',
      'https://example.com/two.jpg',
      'https://example.com/three.webp',
    ];
    foreach ($cached_urls as $url) {
      file_put_contents($directory . DIRECTORY_SEPARATOR . md5($url) . '_thumb.jpg', 'cached');
    }
    $service = new ExternalImageService($directory, 'thumbnail/', 200, 0600, 0700, 0600, 2, 3, 300);
    $html = $service->addThumbnailLinks(implode(' ', $cached_urls));
    if (substr_count($html, 'src="thumbnail/') !== 2
      || !str_contains($html, md5($cached_urls[0]) . '_thumb.jpg')
      || !str_contains($html, md5($cached_urls[1]) . '_thumb.jpg')
      || str_contains($html, md5($cached_urls[2]) . '_thumb.jpg')) return false;

    $failed_urls = [
      'http://127.0.0.1/blocked-one.png?a=1&b=2',
      'http://127.0.0.1/blocked-two.png',
      'http://127.0.0.1/blocked-three.png',
    ];
    $limited = new ExternalImageService($directory, 'thumbnail/', 200, 0600, 0700, 0600, 2, 1, 300);
    $limited->addThumbnailLinks(htmlspecialchars($failed_urls[0] . ' ' . $failed_urls[1], ENT_QUOTES | ENT_HTML5));
    $failure_directory = $directory . DIRECTORY_SEPARATOR . '.external-image-failures';
    if (count(glob($failure_directory . DIRECTORY_SEPARATOR . '*.failure.dat') ?: []) !== 1
      || !is_file($failure_directory . DIRECTORY_SEPARATOR . hash('sha256', $failed_urls[0]) . '.failure.dat')) return false;

    // 既知の失敗は取得枠を消費せず、同一リクエスト内の次のURLを1件だけ試行できる。
    $with_negative_cache = new ExternalImageService($directory, 'thumbnail/', 200, 0600, 0700, 0600, 2, 1, 300);
    $with_negative_cache->addThumbnailLinks(htmlspecialchars($failed_urls[0] . ' ' . $failed_urls[2], ENT_QUOTES | ENT_HTML5));
    return count(glob($failure_directory . DIRECTORY_SEPARATOR . '*.failure.dat') ?: []) === 2;
  } finally {
    $failure_directory = $directory . DIRECTORY_SEPARATOR . '.external-image-failures';
    foreach (glob($failure_directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($failure_directory)) rmdir($failure_directory);
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('GD thumbnail generation', static function (): bool {
  $input = tempnam(sys_get_temp_dir(), 'noreita_smoke_');
  if ($input === false) {
    throw new RuntimeException('could not create temporary file');
  }

  $output = null;
  try {
    $image = imagecreatetruecolor(4, 4);
    if ($image === false) {
      throw new RuntimeException('could not create source image');
    }
    imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 220));
    if (!imagepng($image, $input)) {
      throw new RuntimeException('could not save source image');
    }

    $thumbnail = new Thumbnail($input, sys_get_temp_dir(), 20);
    $created = $thumbnail->createThumbnail();
    $output = $thumbnail->getOutputPath();
    return $created && $output !== null && is_file($output) && filesize($output) > 0;
  } finally {
    if (is_file($input)) unlink($input);
    if ($output !== null && is_file($output)) unlink($output);
  }
});

foreach ([
  'wide image' => [1000, 1, 300, false, 300, 1],
  'NSFW wide image' => [1000, 10, 300, true, 300, 3],
  'NSFW small width' => [4, 4, 5, true, 4, 4],
  'small image is not enlarged' => [1, 10, 20, false, 1, 10],
  'portrait fits both dimensions' => [50, 100, 20, false, 10, 20],
  'NSFW portrait fits both dimensions' => [50, 100, 20, true, 10, 20],
  'extremely tall image' => [1, 10000, 2, false, 1, 2],
] as $case => [$source_width, $source_height, $width, $nsfw, $expected_width, $expected_height]) {
  smoke_test('GD thumbnails support positive dimensions: ' . $case, static function () use (
    $source_width, $source_height, $width, $nsfw, $expected_width, $expected_height
  ): bool {
    $directory = sys_get_temp_dir() . '/noreita_thin_thumbnail_' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) return false;
    try {
      $image = imagecreatetruecolor($source_width, $source_height);
      imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 220));
      if (!imagepng($image, $directory . '/input.png')) return false;
      $thumbnail = new Thumbnail($directory . '/input.png', $directory, $width, $nsfw, 'output');
      if (!$thumbnail->createThumbnail()) return false;
      $output = $thumbnail->getOutputPath();
      // PHP 8.1のgetimagesize()はAVIFの寸法を0として返すため、
      // 生成した画像を実際にデコードして寸法を検証する。
      $bytes = $output !== null ? file_get_contents($output) : false;
      $decoded = is_string($bytes) ? imagecreatefromstring($bytes) : false;
      return $decoded !== false && imagesx($decoded) === $expected_width && imagesy($decoded) === $expected_height;
    } finally {
      foreach (glob($directory . '/*') ?: [] as $path) unlink($path);
      rmdir($directory);
    }
  });
}

smoke_test('thumbnail dimension calculation caps oversized requests without allocating a canvas', static function (): bool {
  return Thumbnail::fitDimensions(10000, 10000, PHP_INT_MAX) === [2048, 2048]
    && Thumbnail::fitDimensions(1, 16384, 200) === [1, 200]
    && Thumbnail::fitDimensions(400, 200, 200) === [200, 100];
});

smoke_test('animated AVIF intermediate canvases also fit the size limit', static function (): bool {
  if (!function_exists('imageavif') || !function_exists('imagecreatefromavif')) return true;
  $directory = sys_get_temp_dir() . '/noreita_avif_canvas_size_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $image = imagecreatetruecolor(2, 2);
    if (!imageavif($image, $directory . '/input.avif')) return false;
    $method = new ReflectionMethod(ImageService::class, 'animatedAvifThumbnailSource');
    $path = $method->invoke(null, $directory . '/input.avif', $directory, 2, 1, 10000);
    $decoded = $path !== '' ? imagecreatefromstring((string)file_get_contents($path)) : false;
    return $decoded !== false && imagesx($decoded) === 1 && imagesy($decoded) === 2;
  } finally {
    foreach (glob($directory . '/*') ?: [] as $path) unlink($path);
    rmdir($directory);
  }
});

smoke_test('NSFW placeholder thumbnails also fit the size limit', static function (): bool {
  $directory = sys_get_temp_dir() . '/noreita_placeholder_size_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    $method = new ReflectionMethod(ImageService::class, 'createNsfwPlaceholderThumbnail');
    $name = $method->invoke(null, $directory, 20, 1, 10);
    $decoded = $name !== '' ? imagecreatefromstring((string)file_get_contents($directory . '/' . $name)) : false;
    return $decoded !== false && imagesx($decoded) === 1 && imagesy($decoded) === 10;
  } finally {
    foreach (glob($directory . '/*') ?: [] as $path) unlink($path);
    rmdir($directory);
  }
});

smoke_test('GD thumbnails preserve transparent pixels for supported input formats', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_transparent_thumbnail_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    if (!function_exists('imageavif') && !function_exists('imagewebp')) return true;
    $formats = ['png' => 'imagepng', 'gif' => 'imagegif'];
    if (function_exists('imagewebp') && function_exists('imagecreatefromwebp')) $formats['webp'] = 'imagewebp';
    if (function_exists('imageavif') && function_exists('imagecreatefromavif')) $formats['avif'] = 'imageavif';
    foreach ($formats as $extension => $writer) {
      $input = $directory . DIRECTORY_SEPARATOR . 'source.' . $extension;
      if ($extension === 'gif') {
        $image = imagecreate(4, 4);
        if ($image === false) return false;
        $transparent = imagecolorallocate($image, 0, 0, 0);
        imagecolortransparent($image, $transparent);
        imagefill($image, 0, 0, $transparent);
        imagesetpixel($image, 2, 2, imagecolorallocate($image, 220, 20, 20));
      } else {
        $image = imagecreatetruecolor(4, 4);
        if ($image === false) return false;
        imagealphablending($image, false);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagesavealpha($image, true);
        imagesetpixel($image, 2, 2, imagecolorallocatealpha($image, 220, 20, 20, 0));
      }
      if (!$writer($image, $input)) return false;
      $input_size = @getimagesize($input);
      // PHP/GDの対応状況によっては、エンコーダ関数だけ存在しても
      // 有効なAVIFを生成できないことがある。その形式はこの環境では対象外とする。
      if ($input_size === false || (int)$input_size[0] <= 0 || (int)$input_size[1] <= 0) continue;

      $thumbnail = new Thumbnail($input, $directory, 20, false, 'thumbnail-' . $extension);
      if (!$thumbnail->createThumbnail()) return false;
      $output = $thumbnail->getOutputPath();
      if ($output === null || !is_file($output)) return false;
      $output_image = match (mime_content_type($output)) {
        'image/avif' => function_exists('imagecreatefromavif') ? imagecreatefromavif($output) : false,
        'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($output) : false,
        default => false,
      };
      if ($output_image === false || ((imagecolorat($output_image, 0, 0) >> 24) & 0x7f) === 0) return false;
    }
    return true;
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('related image files are deleted together', static function (): bool {
  $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_images_' . bin2hex(random_bytes(8));
  if (!mkdir($directory, 0700)) return false;
  try {
    foreach (['png', 'webp', 'pch', 'psd', 'dat'] as $extension) {
      file_put_contents($directory . DIRECTORY_SEPARATOR . 'post.' . $extension, 'test');
    }
    ImageService::deleteRelatedFiles($directory, 'post.png');
    return count(glob($directory . DIRECTORY_SEPARATOR . 'post.*') ?: []) === 0;
  } finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) unlink($file);
    }
    if (is_dir($directory)) rmdir($directory);
  }
});

smoke_test('post deletion restores every related file when the database transaction fails', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_delete_' . bin2hex(random_bytes(8));
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  $staging = $root . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . 'delete-staging';
  if (!mkdir($images, 0700, true)) return false;
  $files = [
    'parent.png', 'parent.pch', 'parent_thumb_safe_test.webp',
    'reply.webp', 'reply.chi', 'reply_thumb_nsfw_test.webp',
  ];
  try {
    foreach ($files as $file) file_put_contents($images . DIRECTORY_SEPARATOR . $file, $file);

    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE board_log (
      tid INTEGER PRIMARY KEY, parent INTEGER NOT NULL, thread INTEGER NOT NULL,
      picfile TEXT NOT NULL, pwd TEXT NOT NULL
    )');
    $insert = $db->prepare('INSERT INTO board_log VALUES (?, ?, ?, ?, ?)');
    $password = password_hash('post-password', PASSWORD_DEFAULT);
    $insert->execute([1, 0, 1, 'parent.png', $password]);
    $insert->execute([2, 1, 0, 'reply.webp', $password]);
    $db->exec("CREATE TRIGGER reject_reply_deletion BEFORE DELETE ON board_log
      WHEN OLD.tid = 2 BEGIN SELECT RAISE(ABORT, 'forced deletion failure'); END");

    $service = new PostService(
      new BoardRepository($db), $images, 100, 0600, $staging
    );
    $failed = false;
    try {
      $service->deleteManyAsAdmin(['1']);
    } catch (PDOException $e) {
      $failed = str_contains($e->getMessage(), 'forced deletion failure');
    }
    if (!$failed
      || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== 2
      || array_filter($files, static fn(string $file): bool => !is_file($images . DIRECTORY_SEPARATOR . $file))
      || (glob($staging . DIRECTORY_SEPARATOR . 'delete-*') ?: []) !== []) {
      return false;
    }

    $db->exec('DROP TRIGGER reject_reply_deletion');
    $deleted = $service->deleteManyAsAdmin(['1']);
    return $deleted === 2
      && (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() === 0
      && array_filter($files, static fn(string $file): bool => is_file($images . DIRECTORY_SEPARATOR . $file)) === []
      && (glob($staging . DIRECTORY_SEPARATOR . 'delete-*') ?: []) === [];
  } finally {
    foreach ([$images, $staging] as $directory) {
      foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) unlink($file);
        if (is_dir($file)) {
          foreach (glob($file . DIRECTORY_SEPARATOR . '*') ?: [] as $nested) if (is_file($nested)) unlink($nested);
          rmdir($file);
        }
      }
      if (is_dir($directory)) rmdir($directory);
    }
    $backup = $root . DIRECTORY_SEPARATOR . 'backup';
    if (is_dir($backup)) rmdir($backup);
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('interrupted post deletions recover from manifests without touching active operations', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_recover_delete_' . bin2hex(random_bytes(8));
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  $staging = $root . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . 'delete-staging';
  if (!mkdir($images, 0700, true)) return false;
  try {
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE board_log (tid INTEGER PRIMARY KEY, picfile TEXT NOT NULL)');
    $insert = $db->prepare('INSERT INTO board_log VALUES (?, ?)');
    $service = new PostService(
      new BoardRepository($db), $images, 100, 0600, $staging
    );

    foreach (['restore.png', 'restore.pch', 'restore_thumb_safe_test.webp'] as $file) {
      file_put_contents($images . DIRECTORY_SEPARATOR . $file, $file);
    }
    $insert->execute([1, 'restore.png']);
    $restore_stage = ImageService::stageRelatedFilesForDeletion(
      $images, $staging, ['restore.png'], [['tid' => 1, 'picfile' => 'restore.png']]
    );
    flock($restore_stage['lock_handle'], LOCK_UN);
    fclose($restore_stage['lock_handle']);
    $restored = $service->recoverInterruptedDeletions();
    if ($restored['restored'] !== 1
      || !is_file($images . DIRECTORY_SEPARATOR . 'restore.png')
      || !is_file($images . DIRECTORY_SEPARATOR . 'restore.pch')
      || !is_file($images . DIRECTORY_SEPARATOR . 'restore_thumb_safe_test.webp')) {
      return false;
    }

    foreach (['complete.webp', 'complete.chi', 'complete_thumb_nsfw_test.webp'] as $file) {
      file_put_contents($images . DIRECTORY_SEPARATOR . $file, $file);
    }
    $insert->execute([2, 'complete.webp']);
    $complete_stage = ImageService::stageRelatedFilesForDeletion(
      $images, $staging, ['complete.webp'], [['tid' => 2, 'picfile' => 'complete.webp']]
    );
    $db->exec('DELETE FROM board_log WHERE tid = 2');
    flock($complete_stage['lock_handle'], LOCK_UN);
    fclose($complete_stage['lock_handle']);
    $completed = $service->recoverInterruptedDeletions();
    if ($completed['completed'] !== 1
      || is_file($images . DIRECTORY_SEPARATOR . 'complete.webp')
      || is_file($images . DIRECTORY_SEPARATOR . 'complete.chi')
      || is_file($images . DIRECTORY_SEPARATOR . 'complete_thumb_nsfw_test.webp')) {
      return false;
    }

    file_put_contents($images . DIRECTORY_SEPARATOR . 'active.png', 'active');
    $insert->execute([3, 'active.png']);
    $active_stage = ImageService::stageRelatedFilesForDeletion(
      $images, $staging, ['active.png'], [['tid' => 3, 'picfile' => 'active.png']]
    );
    $active = $service->recoverInterruptedDeletions();
    $active_was_skipped = $active['skipped'] === 1
      && !is_file($images . DIRECTORY_SEPARATOR . 'active.png')
      && is_file($active_stage['directory'] . DIRECTORY_SEPARATOR . 'active.png');
    ImageService::rollbackStagedDeletion($active_stage);

    return $active_was_skipped
      && is_file($images . DIRECTORY_SEPARATOR . 'active.png')
      && (glob($staging . DIRECTORY_SEPARATOR . 'delete-*') ?: []) === [];
  } finally {
    $iterator = is_dir($root)
      ? new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
      )
      : null;
    if ($iterator !== null) {
      foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
      }
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('large deletion manifests restore or complete every related file', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_large_delete_' . bin2hex(random_bytes(8));
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  $staging = $root . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . 'delete-staging';
  if (!mkdir($images, 0700, true)) return false;
  try {
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE board_log (tid INTEGER PRIMARY KEY, picfile TEXT NOT NULL)');
    $insert = $db->prepare('INSERT INTO board_log VALUES (?, ?)');
    $posts = [];
    $image_names = [];
    for ($id = 1; $id <= 1200; $id++) {
      $filename = sprintf('%016d.png', $id);
      $posts[] = ['tid' => $id, 'picfile' => $filename];
      $image_names[] = $filename;
    }
    $last_post = $posts[count($posts) - 1];
    $last_base = pathinfo($last_post['picfile'], PATHINFO_FILENAME);
    $files = array_merge($image_names, [$last_base . '.pch', $last_base . '_thumb_safe_test.webp']);
    $service = new PostService(new BoardRepository($db), $images, 100, 0600, $staging);

    foreach ([true, false] as $restore) {
      // Only the final manifest entry matches the DB, so recovery must read all posts.
      if ($restore) $insert->execute([$last_post['tid'], $last_post['picfile']]);
      else $db->exec('DELETE FROM board_log');
      foreach ($files as $file) file_put_contents($images . DIRECTORY_SEPARATOR . $file, $file);
      $stage = ImageService::stageRelatedFilesForDeletion($images, $staging, $image_names, $posts);
      flock($stage['lock_handle'], LOCK_UN);
      fclose($stage['lock_handle']);
      if (filesize($stage['directory'] . DIRECTORY_SEPARATOR . 'manifest.json') <= 65536) return false;

      $result = $service->recoverInterruptedDeletions();
      if ($result !== [
        'restored' => $restore ? 1 : 0, 'completed' => $restore ? 0 : 1,
        'skipped' => 0, 'invalid' => 0, 'quarantined' => 0, 'purged' => 0,
      ] || is_dir($stage['directory'])
        || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== ($restore ? 1 : 0)) {
        return false;
      }
      foreach ($files as $file) {
        $path = $images . DIRECTORY_SEPARATOR . $file;
        if ($restore ? !is_file($path) || file_get_contents($path) !== $file : is_file($path)) return false;
      }
    }
    return true;
  } finally {
    $iterator = new RecursiveIteratorIterator(
      new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
      RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
      $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($root);
  }
});

smoke_test('invalid deletion recovery data is quarantined and expires safely', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_delete_quarantine_' . bin2hex(random_bytes(8));
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  $staging = $root . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . 'delete-staging';
  $quarantine = $root . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . 'delete-quarantine';
  if (!mkdir($staging, 0700, true) || !mkdir($images, 0700, true)) return false;
  try {
    $operation = $staging . DIRECTORY_SEPARATOR . 'delete-' . str_repeat('a', 24);
    mkdir($operation, 0700);
    file_put_contents($operation . '/.lock', '');
    file_put_contents($operation . '/manifest.json', '{broken');
    file_put_contents($operation . '/orphan.png', 'image');

    $now = 1700000000;
    $result = ImageService::recoverStagedDeletions(
      $images, $staging, static fn(array $posts): bool => false, $quarantine, 30, $now
    );
    $quarantined = glob($quarantine . DIRECTORY_SEPARATOR . 'quarantine-delete-*') ?: [];
    if ($result['invalid'] !== 1 || $result['quarantined'] !== 1 || count($quarantined) !== 1
      || is_dir($operation) || !is_file($quarantined[0] . '/quarantine.json')
      || !is_file($quarantined[0] . '/orphan.png')) {
      return false;
    }

    touch($quarantined[0], 100);
    $unsafe = $quarantine . DIRECTORY_SEPARATOR . 'quarantine-delete-' . str_repeat('b', 24)
      . '-20200101000000-' . str_repeat('c', 8);
    mkdir($unsafe, 0700);
    mkdir($unsafe . '/nested', 0700);
    touch($unsafe, 100);
    $unrelated = $quarantine . DIRECTORY_SEPARATOR . 'keep-this-directory';
    mkdir($unrelated, 0700);
    touch($unrelated, 100);

    return ImageService::cleanupDeletionQuarantine($quarantine, 30, 10, $now) === 1
      && !is_dir($quarantined[0])
      && is_dir($unsafe)
      && is_dir($unrelated);
  } finally {
    $iterator = is_dir($root)
      ? new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
      )
      : null;
    if ($iterator !== null) {
      foreach ($iterator as $item) {
        if ($item->isLink() || $item->isFile()) unlink($item->getPathname());
        elseif ($item->isDir()) rmdir($item->getPathname());
      }
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('posted image replacement can roll back or complete atomically', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_replace_' . bin2hex(random_bytes(8));
  $temp = $root . DIRECTORY_SEPARATOR . 'tmp';
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  mkdir($temp, 0700, true);
  mkdir($images, 0700, true);
  $write_source = static function () use ($temp): void {
    $image = imagecreatetruecolor(4, 3);
    imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 220));
    imagepng($image, $temp . DIRECTORY_SEPARATOR . 'new.png');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'new.dat', 'metadata');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'new.pch', 'new animation');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'new.psd', 'new layers');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'new.npch', 'NPCH new');
  };

  try {
    $old_image = imagecreatetruecolor(4, 3);
    imagefill($old_image, 0, 0, imagecolorallocate($old_image, 220, 20, 20));
    imagepng($old_image, $images . DIRECTORY_SEPARATOR . 'old.png');
    file_put_contents($images . DIRECTORY_SEPARATOR . 'old.pch', 'old animation');
    file_put_contents($images . DIRECTORY_SEPARATOR . 'old.psd', 'old layers');
    file_put_contents($images . DIRECTORY_SEPARATOR . 'old.npch', 'NPCH old');
    $write_source();

    // An existing PSD must not be overwritten, nor may a partial replacement survive.
    file_put_contents($images . DIRECTORY_SEPARATOR . 'new.psd', 'unrelated layers');
    try {
      ImageService::replacePostedFiles($temp, $images, 'new', '.png', 'old.png', 'old.pch', 0600);
      return false;
    } catch (RuntimeException $e) {
      if (file_get_contents($images . DIRECTORY_SEPARATOR . 'new.psd') !== 'unrelated layers'
        || is_file($images . DIRECTORY_SEPARATOR . 'new.png')
        || is_file($images . DIRECTORY_SEPARATOR . 'new.pch')
        || file_get_contents($temp . DIRECTORY_SEPARATOR . 'new.psd') !== 'new layers') return false;
    }
    unlink($images . DIRECTORY_SEPARATOR . 'new.psd');

    $replacement = ImageService::replacePostedFiles(
      $temp, $images, 'new', '.png', 'old.png', 'old.pch', 0600
    );
    if (!is_file($images . DIRECTORY_SEPARATOR . 'old.png')
      || !is_file($images . DIRECTORY_SEPARATOR . 'old.pch')
      || !is_file($images . DIRECTORY_SEPARATOR . 'new.png')
      || !is_file($temp . DIRECTORY_SEPARATOR . 'new.png')) return false;

    ImageService::rollbackPostedReplacement($replacement);
    if (!is_file($images . DIRECTORY_SEPARATOR . 'old.png')
      || file_get_contents($images . DIRECTORY_SEPARATOR . 'old.psd') !== 'old layers'
      || file_get_contents($temp . DIRECTORY_SEPARATOR . 'new.psd') !== 'new layers'
      || is_file($images . DIRECTORY_SEPARATOR . 'new.psd')
      || !is_file($images . DIRECTORY_SEPARATOR . 'old.pch')
      || is_file($images . DIRECTORY_SEPARATOR . 'new.png')
      || is_file($images . DIRECTORY_SEPARATOR . 'new.pch')
      || !is_file($temp . DIRECTORY_SEPARATOR . 'new.png')) return false;

    $replacement = ImageService::replacePostedFiles(
      $temp, $images, 'new', '.png', 'old.png', 'old.pch', 0600
    );
    ImageService::completePostedReplacement($replacement);
    return $replacement['img_w'] === 4 && $replacement['img_h'] === 3
      && !is_file($images . DIRECTORY_SEPARATOR . 'old.png')
      && !is_file($images . DIRECTORY_SEPARATOR . 'old.psd')
      && file_get_contents($images . DIRECTORY_SEPARATOR . 'new.psd') === 'new layers'
      && !is_file($images . DIRECTORY_SEPARATOR . 'old.npch')
      && file_get_contents($images . DIRECTORY_SEPARATOR . 'new.npch') === 'NPCH new'
      && !is_file($temp . DIRECTORY_SEPARATOR . 'new.npch')
      && !is_file($temp . DIRECTORY_SEPARATOR . 'new.psd')
      && !is_file($images . DIRECTORY_SEPARATOR . 'old.pch')
      && is_file($images . DIRECTORY_SEPARATOR . 'new.png')
      && is_file($images . DIRECTORY_SEPARATOR . 'new.pch')
      && !is_file($temp . DIRECTORY_SEPARATOR . 'new.png')
      && !is_file($temp . DIRECTORY_SEPARATOR . 'new.pch')
      && !is_file($temp . DIRECTORY_SEPARATOR . 'new.dat');
  } finally {
    foreach ([$temp, $images] as $directory) {
      foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) unlink($file);
      }
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('saved drawing tools share display names for new posts and replacements', static function (): bool {
  foreach ([
    'neo' => 'PaintBBS NEO', 'shi' => 'Shi Painter', 'chicken' => 'litaChix', 'chi' => 'litaChix',
    'klecks' => 'Klecks', 'tegaki' => 'Tegaki.js', 'axnos' => 'AxnosPaint', 'sneo' => 'ShiPainter NEO', '' => '???', 'unknown' => '???',
  ] as $tool => $expected) {
    if (ImageService::toolDisplayName($tool) !== $expected) return false;
  }
  return true;
});

smoke_test('drawing validation honors configured file size including the exact limit', static function (): bool {
  $configuration = Config::all();
  $directory = sys_get_temp_dir() . '/noreita_image_limit_' . bin2hex(random_bytes(8));
  mkdir($directory, 0700);
  $path = $directory . '/drawing.png';
  try {
    $image = imagecreatetruecolor(1, 1);
    imagepng($image, $path);
    unset($image);
    $png = file_get_contents($path);
    // A large ancillary chunk keeps decoded image memory small while testing >10 MiB files.
    $limit_kb = 11264;
    $chunk_size = $limit_kb * 1024 - strlen($png) - 12;
    $chunk = 'tEXt' . "Comment\0" . str_repeat('x', $chunk_size - 8);
    file_put_contents($path, substr($png, 0, -12) . pack('N', $chunk_size) . $chunk
      . pack('N', crc32($chunk)) . substr($png, -12));
    unset($chunk);
    clearstatcache(true, $path);
    if (filesize($path) !== $limit_kb * 1024) return false;
    foreach ([$limit_kb => true, $limit_kb - 1 => false, 10240 => false] as $limit => $expected) {
      Config::initializeForTesting($configuration, ['limits' => ['paint_image_kb' => $limit]]);
      if (ImageService::validateUpload($path, ['image/png']) !== $expected) return false;
    }
    return true;
  } finally {
    Config::initializeForTesting($configuration);
    if (is_file($path)) unlink($path);
    rmdir($directory);
  }
});

smoke_test('NSFW thumbnail rollback preserves old and pre-existing thumbnails', static function (): bool {
  $directory = sys_get_temp_dir() . '/noreita_nsfw_rollback_' . bin2hex(random_bytes(8));
  mkdir($directory, 0700);
  try {
    $image = imagecreatetruecolor(8, 4);
    imagepng($image, $directory . '/post.png');
    unset($image);
    $old = ImageService::refreshNsfwThumbnail($directory, 'post.png', '', false, 2, 0600);
    $hash = hash_file('sha256', $directory . '/' . $old);
    $existing = ImageService::refreshNsfwThumbnail($directory, 'post.png', $old, true, 2, 0600, false, false);
    foreach ([true, false] as $pre_existing) {
      if (!$pre_existing) unlink($directory . '/' . $existing);
      try {
        ImageService::updateNsfwThumbnail($directory, 'post.png', $old, true, 2, 0600,
          static function (string $thumbnail) use ($directory, $old): void {
            if (!is_file($directory . '/' . $old) || !is_file($directory . '/' . $thumbnail)) {
              throw new RuntimeException('Missing thumbnail before database commit');
            }
            throw new PDOException('forced thumbnail rollback');
          }
        );
        return false;
      } catch (PDOException $e) {
        if (hash_file('sha256', $directory . '/' . $old) !== $hash
          || is_file($directory . '/' . $existing) !== $pre_existing) return false;
      }
    }
    ImageService::updateNsfwThumbnail($directory, 'post.png', $old, true, 2, 0600,
      static function (string $thumbnail): void {}
    );
    return !is_file($directory . '/' . $old) && is_file($directory . '/' . $existing);
  } finally {
    foreach (glob($directory . '/*') ?: [] as $file) if (is_file($file)) unlink($file);
    rmdir($directory);
  }
});

smoke_test('ShiPainter NEO files are playable only when they contain drawing steps', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_npch_' . bin2hex(random_bytes(8));
  $temp = $root . DIRECTORY_SEPARATOR . 'tmp';
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  mkdir($temp, 0700, true);
  mkdir($images, 0700, true);
  $npch = static fn(array $header): string => 'NPCH' . pack('V', strlen($json = (string)json_encode($header))) . $json;
  try {
    foreach ([
      'movie' => [$npch(['animation' => ['steps' => 2]]), 'new', true],
      'layers' => [$npch(['layers' => []]), 'new', false],
      'broken' => ["NPCH\xff\xff\xff\xff{}", 'new', false],
      'short' => ['NPCH', 'new', false],
      'image' => [$npch(['animation' => ['steps' => 2]]), 'img', false],
    ] as $name => [$content, $ctype, $playable]) {
      $image = imagecreatetruecolor(4, 3);
      imagepng($image, $temp . DIRECTORY_SEPARATOR . $name . '.png');
      file_put_contents($temp . DIRECTORY_SEPARATOR . $name . '.dat', "ip\thost\tagent\t.png\tcode\trep\t100\t160\t\tsneo");
      file_put_contents($temp . DIRECTORY_SEPARATOR . $name . '.npch', $content);
      $posted = ImageService::finalizeNewPost($temp, $images, $name . '.png', 'code', $ctype, true, 100, false, 0600);
      if ($posted['pchfile'] !== ($playable ? $name . '.npch' : '')
        || !is_file($images . DIRECTORY_SEPARATOR . $name . '.npch')) return false;
    }
    $data = ImageService::animationPlaybackData($images, 'movie.npch', 0);
    if ($data['tool'] !== 'sneo' || $data['template_type'] !== 'standard' || $data['pchfile'] !== './movie.npch') return false;

    imagepng(imagecreatetruecolor(4, 3), $temp . DIRECTORY_SEPARATOR . 'next.png');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'next.npch', $npch(['animation' => ['steps' => 3]]));
    $replacement = ImageService::replacePostedFiles($temp, $images, 'next', '.png', 'movie.png', 'movie.npch', 0600);
    ImageService::completePostedReplacement($replacement);
    return $replacement['pchfile'] === 'next.npch'
      && is_file($images . DIRECTORY_SEPARATOR . 'next.npch')
      && !is_file($images . DIRECTORY_SEPARATOR . 'movie.npch');
  } finally {
    foreach ([$temp, $images] as $directory) {
      foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) if (is_file($file)) unlink($file);
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('new post finalization retains drawing metadata after a long User-Agent', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_finalize_' . bin2hex(random_bytes(8));
  $temp = $root . DIRECTORY_SEPARATOR . 'tmp';
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  mkdir($temp, 0700, true);
  mkdir($images, 0700, true);
  try {
    $source = imagecreatetruecolor(4, 3);
    imagefill($source, 0, 0, imagecolorallocate($source, 20, 120, 220));
    imagepng($source, $temp . DIRECTORY_SEPARATOR . 'post.png');
    $source_hash = hash_file('sha256', $temp . DIRECTORY_SEPARATOR . 'post.png');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'post.dat', "ip\thost\tagent\t.png\tcode\trep\t100\t160\t\tneo");
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'post.pch', 'NEO');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'post.psd', 'PSD');
    file_put_contents($temp . DIRECTORY_SEPARATOR . 'post.npch', 'NPCH');

    foreach ([['other-user', 'code'], ['', 'code'], ['code', '']] as [$request_code, $metadata_code]) {
      file_put_contents($temp . '/post.dat', "ip\thost\tagent\t.png\t{$metadata_code}\trep\t100\t160\t\tneo");
      $originals = [];
      foreach (glob($temp . '/*') ?: [] as $path) $originals[$path] = hash_file('sha256', $path);
      try {
        ImageService::finalizeNewPost($temp, $images, 'post.png', $request_code, 'new', true, 100, true, 0600);
        return false;
      } catch (ImageUploadException $e) {
        if ($e->getCode() !== 403 || (glob($images . '/*') ?: []) !== []) return false;
      }
      foreach ($originals as $path => $hash) {
        if (!is_file($path) || hash_file('sha256', $path) !== $hash) return false;
      }
    }
    $long_agent = str_repeat('A', 4096);
    file_put_contents($temp . '/post.dat', "ip\thost\t{$long_agent}\t.png\tcode\trep\t100\t160\t\tneo");

    $result = ImageService::finalizeNewPost($temp, $images, 'post.png', 'code', 'new', true, 100, true, 0600);
    return $result['img_w'] === 4 && $result['img_h'] === 3
      && $result['psec'] === 60 && $result['tool'] === 'PaintBBS NEO'
      && $result['pchfile'] === 'post.pch'
      && is_file($images . DIRECTORY_SEPARATOR . 'post.png')
      && hash_file('sha256', $images . DIRECTORY_SEPARATOR . 'post.png') === $source_hash
      && str_starts_with((string)$result['thumbnail'], 'post_thumb_nsfw_')
      && is_file($images . DIRECTORY_SEPARATOR . $result['thumbnail'])
      && is_file($images . DIRECTORY_SEPARATOR . 'post.pch')
      && is_file($images . DIRECTORY_SEPARATOR . 'post.psd')
      && is_file($images . DIRECTORY_SEPARATOR . 'post.npch')
      && !is_file($temp . DIRECTORY_SEPARATOR . 'post.psd')
      && !is_file($temp . DIRECTORY_SEPARATOR . 'post.dat');
  } finally {
    foreach ([$temp, $images] as $directory) {
      foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) if (is_file($file)) unlink($file);
      if (is_dir($directory)) rmdir($directory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('failed drawing finalization preserves temporary files and supports retry', static function (): bool {
  $root = sys_get_temp_dir() . '/noreita_finalize_retry_' . bin2hex(random_bytes(8));
  $temp = $root . '/tmp';
  $images = $root . '/img';
  mkdir($temp, 0700, true);
  mkdir($images, 0700, true);
  try {
    $source = imagecreatetruecolor(4, 3);
    imagepng($source, $temp . '/post.png');
    file_put_contents($temp . '/post.dat', "ip\thost\tagent\t.png\tcode\trep\t100\t160\t\tneo");
    file_put_contents($temp . '/post.pch', 'NEO');
    file_put_contents($temp . '/post.psd', 'PSD');
    $originals = [];
    foreach (glob($temp . '/*') as $path) $originals[$path] = hash_file('sha256', $path);

    // A failure after image/thumbnail/animation publication must leave every source intact.
    try {
      ImageService::finalizeNewPost($temp, $images, 'post.png', 'code', 'new', true, 2, true, 0600,
        static function (array $result) use ($images): void {
          if (!is_file($images . '/' . $result['thumbnail']) || !is_file($images . '/post.psd')) {
            throw new RuntimeException('Files were not published before database save.');
          }
          throw new PDOException('Simulated database failure');
        }
      );
      return false;
    } catch (PDOException $e) {
      if ($e->getMessage() !== 'Simulated database failure') return false;
    }
    if ((glob($images . '/*') ?: []) !== []) return false;
    foreach ($originals as $path => $hash) {
      if (!is_file($path) || hash_file('sha256', $path) !== $hash) return false;
    }

    // A later working-file collision also rolls back, without deleting an existing file.
    file_put_contents($images . '/post.psd', 'existing PSD');
    try {
      ImageService::finalizeNewPost($temp, $images, 'post.png', 'code', 'new', true, 2, true, 0600);
      return false;
    } catch (RuntimeException $e) {
      if (file_get_contents($images . '/post.psd') !== 'existing PSD'
        || count(glob($images . '/*') ?: []) !== 1) return false;
    }
    foreach ($originals as $path => $hash) {
      if (!is_file($path) || hash_file('sha256', $path) !== $hash) return false;
    }
    unlink($images . '/post.psd');
    $saved = 0;
    $result = ImageService::finalizeNewPost($temp, $images, 'post.png', 'code', 'new', true, 2, true, 0600,
      static function (array $result) use (&$saved): void { ++$saved; }
    );
    return $saved === 1 && (glob($temp . '/*') ?: []) === []
      && hash_file('sha256', $images . '/post.png') === $originals[$temp . '/post.png']
      && file_get_contents($images . '/post.pch') === 'NEO'
      && file_get_contents($images . '/post.psd') === 'PSD'
      && is_file($images . '/' . $result['thumbnail']);
  } finally {
    foreach ([$temp, $images] as $directory) {
      foreach (glob($directory . '/*') ?: [] as $file) if (is_file($file)) unlink($file);
      rmdir($directory);
    }
    rmdir($root);
  }
});

smoke_test('image consistency repair backs up data and fixes recoverable issues', static function (): bool {
  $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_consistency_' . bin2hex(random_bytes(8));
  $images = $root . DIRECTORY_SEPARATOR . 'img';
  mkdir($images, 0700, true);
  $database = $root . DIRECTORY_SEPARATOR . 'reita.db';
  try {
    $db = new PDO('sqlite:' . $database);
    $db->exec('CREATE TABLE board_log (
      tid INTEGER PRIMARY KEY, picfile TEXT, pchfile TEXT, thumbnail TEXT,
      img_w INTEGER, img_h INTEGER, nsfw INTEGER
    )');
    $image = imagecreatetruecolor(4, 3);
    imagepng($image, $images . DIRECTORY_SEPARATOR . 'valid.png');
    imagepng($image, $images . DIRECTORY_SEPARATOR . 'orphan.png');
    $insert = $db->prepare('INSERT INTO board_log VALUES (?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([1, 'valid.png', 'valid.pch', '', 40, 30, 1]);
    $insert->execute([2, 'missing.png', '', '', 8, 6, 0]);
    unset($db);

    $report = checker_scan($database, $images);
    $types = array_column($report['issues'], 'type');
    $repair = checker_repair([
      'root' => $root,
      'database' => $database,
      'image_dir' => $images,
      'thumbnail_file' => dirname(__DIR__) . '/noreita/thumbnail.inc.php',
      'thumbnail_width' => 20,
      'file_permission' => 0600,
    ], $report);
    $after = checker_scan($database, $images);
    $repaired = (new PDO('sqlite:' . $database))->query(
      'SELECT pchfile, thumbnail, img_w, img_h FROM board_log WHERE tid = 1'
    )->fetch(PDO::FETCH_ASSOC);
    $action_types = array_column($repair['actions'], 'type');
    $ok = $report['summary']['posts_checked'] === 2
      && $report['summary']['errors'] === 1
      && $report['summary']['warnings'] === 4
      && in_array('missing_image', $types, true)
      && in_array('orphan_file', $types, true)
      && $repair['failed'] === 0 && is_file($repair['backup'])
      && in_array('update_dimensions', $action_types, true)
      && in_array('clear_missing_pch', $action_types, true)
      && in_array('regenerate_thumbnail', $action_types, true)
      && in_array('quarantine_file', $action_types, true)
      && is_array($repaired) && $repaired['pchfile'] === ''
      && (int)$repaired['img_w'] === 4 && (int)$repaired['img_h'] === 3
      && is_file($images . DIRECTORY_SEPARATOR . $repaired['thumbnail'])
      && !is_file($images . DIRECTORY_SEPARATOR . 'orphan.png')
      && $after['summary']['errors'] === 1 && $after['summary']['warnings'] === 0;
    if (!$ok) {
      throw new RuntimeException(json_encode([
        'before' => $report, 'repair' => $repair, 'after' => $after, 'row' => $repaired,
      ], JSON_UNESCAPED_SLASHES));
    }
    return true;
  } finally {
    foreach (glob($images . DIRECTORY_SEPARATOR . '*') ?: [] as $file) if (is_file($file)) unlink($file);
    if (is_dir($images)) rmdir($images);
    if (is_file($database)) unlink($database);
    foreach (['backup', 'orphan'] as $subdirectory) {
      foreach (glob($root . DIRECTORY_SEPARATOR . $subdirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $entry) {
        if (is_file($entry)) unlink($entry);
        if (is_dir($entry)) {
          foreach (glob($entry . DIRECTORY_SEPARATOR . '*') ?: [] as $file) if (is_file($file)) unlink($file);
          rmdir($entry);
        }
      }
      if (is_dir($root . DIRECTORY_SEPARATOR . $subdirectory)) rmdir($root . DIRECTORY_SEPARATOR . $subdirectory);
    }
    if (is_dir($root)) rmdir($root);
  }
});

smoke_test('post autocomplete avoids browser-wide profile suggestions', static function (): bool {
  $root = dirname(__DIR__) . '/noreita';
  $templates = [
    '/theme/eda/eda_picpost.twig',
    '/theme/eda/components/eda_resForm.twig',
    '/theme/eda/components/eda_editMode.twig',
    '/theme/monoreita/monoreita_picpost.blade.php',
    '/theme/monoreita/components/monoreita_resForm.blade.php',
    '/theme/monoreita/components/monoreita_editMode.blade.php',
  ];
  foreach ($templates as $template) {
    $contents = file_get_contents($root . $template);
    if ($contents === false
      || str_contains($contents, 'username')
      || str_contains($contents, 'autocomplete="email"')
      || str_contains($contents, 'autocomplete="url"')
      || str_contains($contents, 'current-password')) {
      return false;
    }
  }
  return true;
});

echo "\nSmoke tests: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
