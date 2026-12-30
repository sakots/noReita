<?php
declare(strict_types=1);

if (!extension_loaded('curl') || !extension_loaded('pdo_sqlite')) {
  fwrite(STDERR, "curl and pdo_sqlite extensions are required.\n");
  exit(1);
}

$source = dirname(__DIR__) . '/noreita';
if (!is_file($source . '/vendor/autoload.php')) {
  fwrite(STDERR, "Composer dependencies are not installed. Run composer install --working-dir=noreita.\n");
  exit(1);
}

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noreita_integration_' . bin2hex(random_bytes(8));
$webroot = $root . DIRECTORY_SEPARATOR . 'noreita';
$cookie_jar = $root . DIRECTORY_SEPARATOR . 'cookies.txt';
$server_log = $root . DIRECTORY_SEPARATOR . 'server.log';
$process = null;
$passed = 0;
$failed = 0;

require_once dirname(__DIR__) . '/noreita/board_locale.inc.php';

function integration_test(string $name, callable $test): void {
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

function copy_tree(string $source, string $destination): void {
  if (!is_dir($destination) && !mkdir($destination, 0700, true) && !is_dir($destination)) {
    throw new RuntimeException("Could not create {$destination}");
  }
  $skip = ['auditlog', 'backup', 'cache', 'errorlog', 'img', 'session', 'temp', 'thumb', 'thumbnail', 'tmp'];
  foreach (new DirectoryIterator($source) as $item) {
    if ($item->isDot() || in_array($item->getFilename(), $skip, true) || $item->getFilename() === 'config.local.php') {
      continue;
    }
    $target = $destination . DIRECTORY_SEPARATOR . $item->getFilename();
    if ($item->isDir()) {
      copy_tree($item->getPathname(), $target);
    } elseif (!copy($item->getPathname(), $target)) {
      throw new RuntimeException("Could not copy {$item->getPathname()}");
    }
  }
}

function remove_tree(string $path): void {
  if (!is_dir($path)) return;
  $iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
  );
  foreach ($iterator as $item) {
    $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
  }
  rmdir($path);
}

function http_request(string $url, string $cookie_jar, ?array $post = null, string $forwarded_for = '127.0.0.1', string $origin = 'http://localhost', bool $ajax = false, string $accept_language = ''): array {
  $curl = curl_init($url);
  $response_headers = [];
  curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_COOKIEJAR => $cookie_jar,
    CURLOPT_COOKIEFILE => $cookie_jar,
    CURLOPT_HTTPHEADER => [
      'Host: localhost', 'Origin: ' . $origin,
      'X-Forwarded-For: ' . $forwarded_for,
      ...($ajax ? ['X-Requested-With: XMLHttpRequest'] : []),
      ...($accept_language !== '' ? ['Accept-Language: ' . $accept_language] : []),
    ],
    CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$response_headers): int {
      $length = strlen($header);
      $separator = strpos($header, ':');
      if ($separator !== false) {
        $name = strtolower(trim(substr($header, 0, $separator)));
        $response_headers[$name] = trim(substr($header, $separator + 1));
      }
      return $length;
    },
  ]);
  if ($post !== null) {
    curl_setopt($curl, CURLOPT_POST, true);
    $is_multipart = false;
    foreach ($post as $value) {
      if ($value instanceof CURLFile) {
        $is_multipart = true;
        break;
      }
    }
    curl_setopt($curl, CURLOPT_POSTFIELDS, $is_multipart ? $post : http_build_query($post));
  }
  $body = curl_exec($curl);
  $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
  $redirect_url = (string)curl_getinfo($curl, CURLINFO_REDIRECT_URL);
  $error = curl_error($curl);
  if ($body === false) {
    throw new RuntimeException("HTTP request failed: {$error}");
  }
  return [$status, $body, $redirect_url, $response_headers];
}

function edit_image_state(string $form): string {
  if (preg_match('/name="edit_image_state" value="([a-f0-9]{64})"/', $form, $match) !== 1) {
    throw new RuntimeException('Edit form image state is missing.');
  }
  return $match[1];
}

function cookie_value(string $cookie_jar, string $name): ?string {
  foreach (file($cookie_jar, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (str_starts_with($line, '#HttpOnly_')) {
      $line = substr($line, strlen('#HttpOnly_'));
    } elseif ($line[0] === '#') {
      continue;
    }
    $fields = explode("\t", $line);
    if (count($fields) >= 7 && $fields[5] === $name) return $fields[6];
  }
  return null;
}

function replace_cookie_value(string $cookie_jar, string $name, string $value): bool {
  $lines = file($cookie_jar, FILE_IGNORE_NEW_LINES) ?: [];
  $replaced = false;
  foreach ($lines as &$line) {
    $prefix = str_starts_with($line, '#HttpOnly_') ? '#HttpOnly_' : '';
    $record = $prefix !== '' ? substr($line, strlen($prefix)) : $line;
    if ($record === '' || ($record[0] ?? '') === '#') continue;
    $fields = explode("\t", $record);
    if (count($fields) < 7 || $fields[5] !== $name) continue;
    $fields[6] = $value;
    $line = $prefix . implode("\t", $fields);
    $replaced = true;
  }
  unset($line);
  return $replaced && file_put_contents($cookie_jar, implode(PHP_EOL, $lines) . PHP_EOL) !== false;
}

try {
  copy_tree($source, $webroot);
  $config_local = <<<'PHP'
<?php
return [
  'admin' => [
    'password' => 'integration-admin-pass',
    'threads_per_page' => 1,
    'temporary_images_per_page' => 1,
    'login' => ['max_failures' => 3],
  ],
  'site' => ['base_url' => 'http://localhost/', 'default_locale' => 'ja'],
  'paths' => ['theme' => 'starter'],
  'features' => [
    'image_upload' => true,
    'external_image_thumbnail' => false,
    'misskey_note' => false,
  ],
  'debug' => [
    'enabled' => true,
    'allowed_ips' => ['198.51.100.99'],
  ],
  // The local HTTP server is the explicitly trusted reverse proxy for forwarded-IP tests.
  'security' => ['trusted_proxies' => ['127.0.0.1']],
  'limits' => [
    'paint_image_kb' => 1,
    'paint_work_kb' => 1,
    'paint_request_kb' => 2,
    'upload_resize_width' => 2,
    'upload_resize_height' => 2,
  ],
];
PHP;
  if (file_put_contents($webroot . '/config.local.php', $config_local) === false) {
    throw new RuntimeException('Could not create test config.local.php');
  }
  $diagnostic_config = <<<'PHP'
<?php
return [
  'enabled' => true,
  'allowed_ips' => ['198.51.100.99'],
  'trusted_proxies' => ['127.0.0.1'],
];
PHP;
  if (file_put_contents($webroot . '/debug.local.php', $diagnostic_config) === false) {
    throw new RuntimeException('Could not create diagnostic config.');
  }
  // HTTPサーバー起動時に、実際のv1→v2移行を通す。新規作成した現行スキーマから
  // image_altだけを取り除くことで、過去のboard_log定義を維持したフィクスチャにする。
  require_once $webroot . '/database.inc.php';
  $legacy_database_file = $webroot . '/reita.db';
  $legacy_db = new PDO('sqlite:' . $legacy_database_file);
  $legacy_migrator = new DatabaseMigrator($legacy_db, $legacy_database_file, $webroot . '/backup');
  $legacy_migrator->migrate();
  $current_schema = $legacy_db->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'board_log'")->fetchColumn();
  if (!is_string($current_schema)) throw new RuntimeException('Could not read the board_log schema');
  $version_one_schema = str_replace(",\n      image_alt TEXT NOT NULL DEFAULT ''", '', $current_schema);
  if ($version_one_schema === $current_schema) throw new RuntimeException('Could not create a version 1 database fixture');
  $legacy_db->exec(str_replace('CREATE TABLE board_log', 'CREATE TABLE board_log_v1', $version_one_schema));
  $columns = $legacy_db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1);
  $version_one_columns = array_values(array_filter($columns, static fn (string $column): bool => $column !== 'image_alt'));
  $legacy_db->exec('INSERT INTO board_log_v1 (' . implode(', ', $version_one_columns) . ') SELECT '
    . implode(', ', $version_one_columns) . ' FROM board_log');
  $legacy_db->exec('DROP TABLE board_log');
  $legacy_db->exec('ALTER TABLE board_log_v1 RENAME TO board_log');
  $legacy_db->exec('PRAGMA user_version = 1');
  $legacy_db = null;

  $theme_config_file = $webroot . '/theme/eda/theme_conf.php';
  $theme_config = file_get_contents($theme_config_file);
  if (!is_string($theme_config) || !str_contains($theme_config, "const THEME_TEMPLATE_ENGINE = 'twig';")) {
    throw new RuntimeException('The integration-test theme must select Twig.');
  }
  $error_probe = <<<'PHP'
<?php
require_once __DIR__ . '/error_handler.inc.php';
$admin_pass = 'error-probe-secret';
ApplicationErrorHandler::install(__DIR__ . '/errorlog');
trigger_error('Warning password=error-probe-secret at ' . __FILE__, E_USER_WARNING);
throw new RuntimeException('Failure token=error-probe-secret at ' . __FILE__);
PHP;
  if (file_put_contents($webroot . '/error-probe.php', $error_probe) === false) {
    throw new RuntimeException('Could not create error handling probe.');
  }
$debug_error_probe = <<<'PHP'
<?php
require_once __DIR__ . '/bootstrap.php';
ApplicationBootstrap::boot(__DIR__);
throw new RuntimeException('debug-detail-must-appear');
PHP;
  if (file_put_contents($webroot . '/debug-error-probe.php', $debug_error_probe) === false) {
    throw new RuntimeException('Could not create debug error handling probe.');
  }
  $plain_error_probe = <<<'PHP'
<?php
require_once __DIR__ . '/bootstrap.php';
ApplicationBootstrap::boot(__DIR__);
ApplicationErrorHandler::respondPlainError(
  502,
  'public-detail-must-not-appear',
  'Error: ',
  'Misskey API: upstream failed token=plain-api-secret'
);
PHP;
  if (file_put_contents($webroot . '/plain-error-probe.php', $plain_error_probe) === false) {
    throw new RuntimeException('Could not create plain error response probe.');
  }
  $misskey_missing_image_probe = <<<'PHP'
<?php
define('DB_FILE', __DIR__ . '/misskey-missing-image-probe.db');
require_once __DIR__ . '/connect_misskey_api.php';
RequestSecurity::startSession();
$db = Database::connect();
(new DatabaseMigrator($db, DB_FILE, __DIR__ . '/backup'))->migrate();
$db->exec("DELETE FROM board_log");
$db->prepare('INSERT INTO board_log (tid, picfile, pwd, invz, nsfw) VALUES (1, ?, ?, 0, 0)')
  ->execute(['missing-probe.png', password_hash('probe-owner-pass', PASSWORD_DEFAULT)]);
$_SESSION['usercode'] = 'probe-usercode';
MisskeyPostAuthorization::remember(MisskeyPostAuthorization::authorize(1, 'probe-owner-pass'), 'probe-usercode');
$_SESSION['accessToken'] = 'misskey-probe-token';
$_SESSION['sns_api_val'] = ['', 'missing-probe.png', '', 0, false, 1, false, ''];
$context = new MisskeyApiContext(new BoardTranslation('en'), 'https://misskey.io');
connect_misskey_api::create_misskey_note($context);
PHP;
  if (file_put_contents($webroot . '/misskey-missing-image-probe.php', $misskey_missing_image_probe) === false) {
    throw new RuntimeException('Could not create Misskey missing-image probe.');
  }

  $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error_message);
  if ($socket === false) throw new RuntimeException("Could not reserve port: {$error_message}");
  $address = stream_socket_get_name($socket, false);
  fclose($socket);
  $port = (int)substr(strrchr((string)$address, ':'), 1);
  $origin_url = "http://127.0.0.1:{$port}";
  $base_url = "http://127.0.0.1:{$port}/index.php";

  $log = fopen($server_log, 'ab');
  if ($log === false) throw new RuntimeException('Could not create server log');
  $process = proc_open(
    // 設定の切り替えを即時反映するため、cli-serverでもOPcacheを無効にする。
    [PHP_BINARY, '-d', 'opcache.enable=0',
      '-S', "127.0.0.1:{$port}", '-t', $webroot, dirname(__DIR__) . '/scripts/dev-router.php'],
    [STDIN, $log, $log],
    $pipes,
    $webroot
  );
  if (!is_resource($process)) throw new RuntimeException('Could not start PHP server');

  $ready = false;
  $startup_body = '';
  for ($attempt = 0; $attempt < 50; $attempt++) {
    usleep(100000);
    try {
      [$status, $startup_body] = http_request($base_url, $cookie_jar);
      if ($status === 200) {
        $ready = true;
        break;
      }
    } catch (Throwable $ignored) {
    }
  }
  if (!$ready) throw new RuntimeException('PHP server did not become ready');
  if (str_contains($startup_body, 'Please update') || str_contains($startup_body, '最新版に更新してください')) {
    throw new RuntimeException('Application startup failed: ' . trim(strip_tags($startup_body)));
  }

  $check_public_pages = static function (string $label, string $url, string $jar) use ($webroot): void {
    $paging_db = new PDO('sqlite:' . $webroot . '/reita.db');
    $defaults = require $webroot . '/config.php';
    $local = require $webroot . '/config.local.php';
    $per_page = $local['board']['page_size'] ?? $defaults['board']['page_size'];
    $total = (int)$paging_db->query('SELECT COUNT(*) FROM board_log WHERE thread=1 AND invz=0')->fetchColumn();
    $last = max(1, (int)ceil($total / $per_page));
    integration_test('public list validates and clamps page numbers: ' . $label,
      static function () use ($url, $jar, $last): bool {
        foreach (['' => 1, '?page=1' => 1, '?page=2' => min(2, $last),
          '?page=' . PHP_INT_MAX => $last, '?page=' . PHP_INT_MAX . '0' => 1,
          '?page=1e309' => 1, '?page=1.5' => 1, '?page=0' => 1,
          '?page=-1' => 1, '?page=invalid' => 1, '?page%5B%5D=1' => 1] as $query => $expected) {
          [$status, $body] = http_request($url . $query, $jar);
          if ($status !== 200 || !str_contains($body, '<em class="thispage">[' . $expected . ']</em>')) return false;
        }
        return true;
      });
  };
  $check_public_pages('eda / empty board', $base_url, $cookie_jar);

  integration_test('React top skips server previews but retains thread cleanup and API posts', static function () use (
    $webroot, $base_url, $origin_url, $cookie_jar, $config_local
  ): bool {
    $config_path = $webroot . '/config.local.php';
    $config = require $config_path;
    $config['database']['name'] = 'react_top';
    $config['board']['max_threads'] = 1;
    $config['features']['external_image_thumbnail'] = true;
    $config['paths']['theme'] = 'react';
    $db_file = $webroot . '/react_top.db';
    $db = new PDO('sqlite:' . $db_file);
    (new DatabaseMigrator($db, $db_file, $webroot . '/backup'))->migrate();
    $repository = new BoardRepository($db);
    // A numeric loopback URL is rejected locally, so no DNS or network service is needed.
    $image_url = 'https://127.0.0.1/react-unused-list.png';
    $failure_file = $webroot . '/thumbnail/.external-image-failures/' . hash('sha256', $image_url) . '.failure.dat';
    $post = ['thread' => 1, 'invz' => 0, 'a_url' => '', 'picfile' => '', 'pchfile' => '', 'com' => $image_url];
    $old_id = $repository->insertPost(['age' => 1, 'tree' => 1, 'sub' => 'Expired thread'] + $post);
    $new_id = $repository->insertPost(['age' => 2, 'tree' => 2, 'sub' => 'React list entry'] + $post);
    $child = $webroot . '/theme/react-child';
    mkdir($child);
    file_put_contents($child . '/theme.php', "<?php return ['extends' => 'react'];");
    try {
      foreach (['react', 'react-child'] as $theme) {
        $config['paths']['theme'] = $theme;
        file_put_contents($config_path, "<?php return " . var_export($config, true) . ";\n");
        [$status, $body] = http_request($base_url, $cookie_jar);
        if ($status !== 200 || !str_contains($body, 'id="react-board"') || is_file($failure_file)) return false;
      }
      [$status, $body] = http_request($base_url, $cookie_jar, accept_language: 'es');
      $ui = (new BoardTranslation('es'))->ui();
      if ($status !== 200 || !str_contains($body, '<html lang="es">') || !str_contains($body, 'value="select_locale"')
        || preg_match('/data-labels="([^"]+)"/', $body, $match) !== 1
        || json_decode(html_entity_decode($match[1]), true)['threadCount'] !== $ui['react_thread_count']) return false;
      [$status, $body] = http_request($base_url . '?mode=catalog', $cookie_jar, accept_language: 'es');
      if ($status !== 200 || !str_contains($body, '<html lang="es">')) return false;
      [$api_status, $api_body] = http_request($origin_url . '/api.php?mode=threads', $cookie_jar);
      $items = json_decode($api_body, true)['items'] ?? [];
      if ($api_status !== 200 || array_column($items, 'id') !== [$new_id]
        || $items[0]['comment'] !== $image_url || $repository->findPost($old_id) !== false) return false;

      file_put_contents($child . '/monoreita_main.blade.php', '<main>{{$oya[0]["sub"]}}</main>');
      [$status, $body] = http_request($base_url, $cookie_jar);
      return $status === 200 && str_contains($body, '<main>React list entry</main>') && is_file($failure_file);
    } finally {
      file_put_contents($config_path, $config_local);
      if (is_file($failure_file)) unlink($failure_file);
    }
  });

  integration_test('public list formats only the displayed replies', static function () use (
    $webroot, $base_url, $cookie_jar, $config_local
  ): bool {
    $config_path = $webroot . '/config.local.php';
    $config = require $config_path;
    $config['database']['name'] = 'reply_preview';
    $config['features']['external_image_thumbnail'] = true;
    $db_file = $webroot . '/reply_preview.db';
    $db = new PDO('sqlite:' . $db_file);
    (new DatabaseMigrator($db, $db_file, $webroot . '/backup'))->migrate();
    $repository = new BoardRepository($db);
    // Loopback is rejected locally without a network request.
    $image_url = 'https://127.0.0.1/omitted-reply.png';
    $failure_file = $webroot . '/thumbnail/.external-image-failures/' . hash('sha256', $image_url) . '.failure.dat';
    $post = ['invz' => 0, 'a_name' => 'Tester', 'a_url' => '', 'picfile' => '', 'pchfile' => '', 'sub' => 'Replies'];
    $parent = $repository->insertPost(['thread' => 1, 'age' => 1, 'tree' => 1, 'com' => 'Parent post'] + $post);
    foreach ([$image_url, 'Visible earlier reply', "Visible latest reply\n>quoted line\n2 > 1"] as $index => $comment) {
      $repository->insertPost(['thread' => 0, 'parent' => $parent, 'comid' => $index + 1, 'com' => $comment] + $post);
    }
    try {
      foreach (['eda', 'monoreita'] as $theme) {
        $config['paths']['theme'] = $theme;
        foreach ([2, 0] as $limit) {
          $config['board']['replies_shown'] = $limit;
          file_put_contents($config_path, "<?php return " . var_export($config, true) . ";\n");
          [$status, $body] = http_request($base_url, $cookie_jar);
          clearstatcache(true, $failure_file);
          $earlier = strpos($body, 'Visible earlier reply');
          $latest = strpos($body, 'Visible latest reply');
          if ($status !== 200 || !str_contains($body, 'レス' . (3 - $limit) . '件省略')
            || str_contains($body, $image_url) || is_file($failure_file)
            || ($limit !== 0 && (!str_contains($body, '<span class="resma">&gt;quoted line</span>')
              || substr_count($body, 'class="resma"') !== 1))
            || ($limit === 0 ? ($earlier !== false || $latest !== false)
              : ($earlier === false || $latest === false || $earlier >= $latest))) {
            throw new RuntimeException("Unexpected reply preview for {$theme} with limit {$limit}");
          }
        }
      }
      return true;
    } finally {
      file_put_contents($config_path, $config_local);
      if (is_file($failure_file)) unlink($failure_file);
    }
  });

  $shared_assets = [
    'assets/js/appFit.js',
    'assets/js/dynamicPalette.js',
    'assets/js/imageClipboard.js',
    'assets/js/neoLoader.js',
    'assets/js/sodane.js',
    'assets/luminous/luminous-basic.min.css',
    'assets/luminous/luminous.min.js',
    'assets/luminous/luminous.min.js.map',
    'assets/luminous/noreita-luminous.css',
  ];
  $shared_assets_served = true;
  foreach ($shared_assets as $asset) {
    [$asset_status, $asset_body] = http_request($origin_url . '/' . $asset, $cookie_jar);
    $expected_asset = file_get_contents($webroot . '/' . $asset);
    if ($asset_status !== 200 || !is_string($expected_asset) || $asset_body !== $expected_asset) {
      $shared_assets_served = false;
      break;
    }
  }
  integration_test('shared theme assets are publicly served from one directory',
    static fn (): bool => $shared_assets_served);

  // 機能を無効にした設置では、表示ボタンだけでなくMisskeyの各入口を直接指定しても使えない。
  [$misskey_disabled_before_status] = http_request($base_url . '?mode=before_misskey_note&no=1', $cookie_jar);
  [$misskey_disabled_session_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $cookie_jar, [
    'mode' => 'create_misskey_note_sessiondata',
  ]);
  integration_test('disabled Misskey routes reject direct requests', static function () use (
    $misskey_disabled_before_status, $misskey_disabled_session_status
  ): bool {
    return $misskey_disabled_before_status === 404 && $misskey_disabled_session_status === 404;
  });

  $protected_probes = [
    'config.php' => 'admin_pass',
    'config.local.php' => 'integration-admin-pass',
    'debug.local.php' => '198.51.100.99',
    'config.local.php.bak' => 'config-backup-secret',
    'config.php.old' => 'old-config-secret',
    'config.local.php~' => 'editor-config-backup-secret',
    'reita.db' => 'SQLite format',
    'http-access-probe.db-wal' => 'sqlite-wal-secret',
    'http-access-probe.db-shm' => 'sqlite-shm-secret',
    'http-access-probe.db-journal' => 'sqlite-journal-secret',
    'theme/starter/theme_settings.db' => 'SQLite format',
    'theme/starter/theme.php' => 'extends',
    'theme/starter/theme.php.bak' => 'theme-backup-secret',
    'theme/eda/theme_conf.php.old' => 'theme-config-backup-secret',
    'theme/eda/theme_manifest.php~' => 'theme-manifest-backup-secret',
    'theme/eda/eda_main.twig' => 'DOCTYPE',
    'theme/eda/eda_main.twig.bak' => 'twig-backup-secret',
    'theme/eda/eda_main.twig~' => 'twig-editor-backup-secret',
    'theme/monoreita/monoreita_main.blade.php' => 'DOCTYPE',
    'theme/monoreita/monoreita_main.blade.php.bak' => 'blade-backup-secret',
    'thumbnail/.external-image-failures/http-access-probe.failure.dat' => 'external-failure-secret',
    'session/http-access-probe' => 'session-secret',
    'backup/http-access-probe.db' => 'backup-secret',
    'cache/http-access-probe.bladec' => 'blade-cache-secret',
    'errorlog/http-access-probe.log' => 'error-log-secret',
    'auditlog/http-access-probe.log' => 'audit-log-secret',
  ];
  foreach ($protected_probes as $relative_path => $secret) {
    $probe_path = $webroot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative_path);
    $probe_directory = dirname($probe_path);
    if (!is_dir($probe_directory)
      && !mkdir($probe_directory, 0700, true)
      && !is_dir($probe_directory)) {
      throw new RuntimeException("Could not create protected HTTP probe directory: {$relative_path}");
    }
    if (!is_file($probe_path) && file_put_contents($probe_path, $secret) === false) {
      throw new RuntimeException("Could not create protected HTTP probe: {$relative_path}");
    }
  }
  $protected_results = [];
  foreach ($protected_probes as $relative_path => $secret) {
    $encoded_path = implode('/', array_map('rawurlencode', explode('/', $relative_path)));
    [$probe_status, $probe_body] = http_request($origin_url . '/' . $encoded_path, $cookie_jar);
    $protected_results[$relative_path] = $probe_status === 403 && !str_contains($probe_body, $secret);
  }
  integration_test('private files and runtime directories reject HTTP access', static function () use ($protected_results): bool {
    return !in_array(false, $protected_results, true);
  });
  integration_test('development router protects custom temporary paths and aliases without blocking public files',
    static function () use ($webroot, $origin_url, $base_url, $cookie_jar, $config_local): bool {
      $temporary = 'draft uploads/未投稿';
      $public = 'draft uploads/未投稿-public';
      $private_body = 'custom-temporary-secret';
      $public_body = 'public-image-probe';
      mkdir($webroot . '/' . $temporary, 0700, true);
      mkdir($webroot . '/' . $public, 0700, true);
      file_put_contents($webroot . '/' . $temporary . '/pending.png', $private_body);
      file_put_contents($webroot . '/' . $public . '/posted.png', $public_body);
      symlink($webroot . '/' . $temporary, $webroot . '/temporary-alias');
      symlink($webroot . '/' . $temporary . '/pending.png', $webroot . '/temporary-alias.png');
      $override = require $webroot . '/config.local.php';
      $override['paths']['temporary'] = './' . $temporary . '/';
      file_put_contents($webroot . '/config.local.php', "<?php\nreturn " . var_export($override, true) . ";\n");
      try {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $temporary)));
        foreach ([
          '/' . $encoded . '/pending.png',
          '/' . $encoded . '/pending.png?download=1',
          '//' . $encoded . '/pending.png',
          '/' . $encoded . '%2fpending.png',
          '/temporary-alias/pending.png',
          '/temporary-alias.png',
          '/theme/%2e%2e/' . $encoded . '/pending.png',
          '/%2ehtaccess',
          '/tmp',
        ] as $path) {
          [$status, $body] = http_request($origin_url . $path, $cookie_jar);
          if ($status !== 403 || str_contains($body, $private_body)) return false;
        }
        $encoded_public = implode('/', array_map('rawurlencode', explode('/', $public)));
        [$image_status, $image_body] = http_request($origin_url . '/' . $encoded_public . '/posted.png', $cookie_jar);
        [$css_status, $css_body] = http_request($origin_url . '/theme/eda/css/eda_index.min.css', $cookie_jar);
        [$page_status] = http_request($base_url, $cookie_jar);
        if ($image_status !== 200 || $image_body !== $public_body || $css_status !== 200
          || !str_contains($css_body, 'body') || $page_status !== 200) return false;

        $override['paths']['temporary'] = './';
        file_put_contents($webroot . '/config.local.php', "<?php\nreturn " . var_export($override, true) . ";\n");
        [$root_status, $root_body] = http_request($origin_url . '/' . $encoded_public . '/posted.png', $cookie_jar);
        if ($root_status !== 403 || str_contains($root_body, $public_body)) return false;

        // Invalid configuration must not expose a configured private PNG.
        file_put_contents($webroot . '/config.local.php', "<?php\nreturn ['paths' => ['temporary' => '../unsafe/']];\n");
        [$invalid_status, $invalid_body] = http_request($origin_url . '/' . $encoded . '/pending.png', $cookie_jar);
        return $invalid_status === 503 && !str_contains($invalid_body, $private_body);
      } finally {
        file_put_contents($webroot . '/config.local.php', $config_local);
        unlink($webroot . '/temporary-alias');
        unlink($webroot . '/temporary-alias.png');
        remove_tree($webroot . '/draft uploads');
      }
    }
  );

  integration_test('version 1 board database is migrated before HTTP requests', static function () use ($webroot): bool {
    $db = new PDO('sqlite:' . $webroot . '/reita.db');
    $columns = $db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1);
    return (int)$db->query('PRAGMA user_version')->fetchColumn() === 2
      && (int)$db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='board_log'")->fetchColumn() === 1
      && in_array('image_alt', $columns, true);
  });

  integration_test('application startup does not redefine database constants', static function () use ($startup_body): bool {
    return !str_contains($startup_body, 'Constant DB_FILE already defined')
      && !str_contains($startup_body, 'Constant DB_PDO already defined');
  });

  [$error_probe_status, $error_probe_body] = http_request($origin_url . '/error-probe.php', $cookie_jar);
  preg_match('/\\b\\d{14}-[a-f0-9]{8}\\b/', $error_probe_body, $error_id_match);
  $error_probe_id = (string)($error_id_match[0] ?? '');
  $error_log_contents = '';
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $error_log_contents .= (string)file_get_contents($error_log_file);
  }
  integration_test('PHP errors expose only an ID while private logs retain redacted diagnostics', static function () use (
    $error_probe_status, $error_probe_body, $error_probe_id, $error_log_contents, $webroot
  ): bool {
    return $error_probe_status === 500
      && $error_probe_id !== ''
      && str_contains($error_probe_body, $error_probe_id)
      && str_contains($error_probe_body, '発生日: ' . substr($error_probe_id, 0, 8))
      && !str_contains($error_probe_body, 'error-probe-secret')
      && !str_contains($error_probe_body, $webroot)
      && !str_contains($error_probe_body, 'RuntimeException')
      && str_contains($error_log_contents, $error_probe_id)
      && str_contains($error_log_contents, '"date":"' . substr($error_probe_id, 0, 8) . '"')
      && str_contains($error_log_contents, '[REDACTED]')
      && str_contains($error_log_contents, 'RuntimeException')
      && str_contains($error_log_contents, 'error-probe.php')
      && !str_contains($error_log_contents, 'error-probe-secret');
  });

  [$korean_error_status, $korean_error_body] = http_request(
    $origin_url . '/error-probe.php', $cookie_jar, null, '127.0.0.1', 'http://localhost', false, 'ko-KR,en;q=0.9'
  );
  integration_test('error pages use the shared request language detection', static function () use (
    $error_probe_body, $korean_error_status, $korean_error_body
  ): bool {
    return str_contains($error_probe_body, '<html lang="ja"')
      && str_contains($error_probe_body, '内部エラー')
      && $korean_error_status === 500
      && str_contains($korean_error_body, '<html lang="ko"')
      && str_contains($korean_error_body, '다음 오류 ID');
  });

  [$debug_error_status, $debug_error_body] = http_request(
    $origin_url . '/debug-error-probe.php', $cookie_jar, null, '198.51.100.99'
  );
  integration_test('debug mode exposes exception details on the error page', static function () use (
    $debug_error_status, $debug_error_body, $webroot
  ): bool {
    return $debug_error_status === 500
      && str_contains($debug_error_body, 'Debug error')
      && str_contains($debug_error_body, 'debug-detail-must-appear')
      && str_contains($debug_error_body, 'RuntimeException')
      && str_contains($debug_error_body, $webroot . '/debug-error-probe.php');
  });

  $broken_config = "<?php\nreturn ['limits' => ['upload_resize_width' => 'invalid']];\n";
  if (file_put_contents($webroot . '/config.local.php', $broken_config) === false) {
    throw new RuntimeException('Could not create invalid test configuration.');
  }
  [$configuration_debug_status, $configuration_debug_body] = http_request(
    $base_url, $cookie_jar, null, '198.51.100.99'
  );
  [$configuration_public_status, $configuration_public_body] = http_request($base_url, $cookie_jar);
  integration_test('configuration error uses the requested locale without exposing settings', static function () use ($base_url, $cookie_jar): bool {
    [$status, $body] = http_request($base_url, $cookie_jar, accept_language: 'zh-TW');
    return $status === 500 && str_contains($body, '<html lang="zh-Hant"')
      && str_contains($body, '伺服器內部錯誤')
      && !str_contains($body, 'limits.upload_resize_width');
  });
  $mapped_diagnostic_config = <<<'PHP'
<?php
return [
  'enabled' => true,
  'allowed_ips' => ['office' => '198.51.100.99'],
  'trusted_proxies' => ['127.0.0.1'],
];
PHP;
  if (file_put_contents($webroot . '/debug.local.php', $mapped_diagnostic_config) === false) {
    throw new RuntimeException('Could not create mapped diagnostic configuration.');
  }
  [$configuration_mapped_status, $configuration_mapped_body] = http_request(
    $base_url, $cookie_jar, null, '198.51.100.99'
  );
  if (file_put_contents($webroot . '/debug.local.php', $diagnostic_config) === false) {
    throw new RuntimeException('Could not restore diagnostic configuration.');
  }
  if (file_put_contents($webroot . '/config.local.php', "<?php\nthrow new RuntimeException('private-config-probe');\n") === false) {
    throw new RuntimeException('Could not create throwing configuration.');
  }
  integration_test('unexpected configuration failures use the safe configuration error page', static function () use ($base_url, $cookie_jar): bool {
    [$status, $body] = http_request($base_url, $cookie_jar, accept_language: 'en');
    return $status === 500 && str_contains($body, '<h1>Internal Server Error</h1>')
      && str_contains($body, '<meta name="robots" content="noindex">')
      && !str_contains($body, 'private-config-probe');
  });
  if (file_put_contents($webroot . '/config.local.php', $config_local) === false) {
    throw new RuntimeException('Could not restore integration configuration.');
  }
  integration_test('broken configuration details require list-shaped diagnostic IPs', static function () use (
    $configuration_debug_status, $configuration_debug_body, $configuration_public_status, $configuration_public_body,
    $configuration_mapped_status, $configuration_mapped_body, $webroot
  ): bool {
    return $configuration_debug_status === 500 && $configuration_public_status === 500
      && $configuration_mapped_status === 500
      && str_contains($configuration_debug_body, 'Configuration error')
      && str_contains($configuration_debug_body, 'Invalid type for configuration key: limits.upload_resize_width')
      && str_contains($configuration_debug_body, $webroot . '/config_loader.inc.php')
      && !str_contains($configuration_public_body, 'Configuration error')
      && !str_contains($configuration_public_body, 'limits.upload_resize_width')
      && !str_contains($configuration_public_body, $webroot)
      && !str_contains($configuration_mapped_body, 'Configuration error')
      && !str_contains($configuration_mapped_body, 'limits.upload_resize_width')
      && !str_contains($configuration_mapped_body, $webroot);
  });

  [$plain_error_status, $plain_error_body] = http_request($origin_url . '/plain-error-probe.php', $cookie_jar);
  preg_match('/\\b\\d{14}-[a-f0-9]{8}\\b/', $plain_error_body, $plain_error_id_match);
  $plain_error_id = (string)($plain_error_id_match[0] ?? '');
  $plain_error_log_contents = '';
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $plain_error_log_contents .= (string)file_get_contents($error_log_file);
  }
  integration_test('plain API 5xx responses hide details and log redacted diagnostics', static function () use (
    $plain_error_status, $plain_error_body, $plain_error_id, $plain_error_log_contents
  ): bool {
    return $plain_error_status === 502
      && $plain_error_id !== ''
      && str_contains($plain_error_body, $plain_error_id)
      && str_contains($plain_error_body, '発生日: ' . substr($plain_error_id, 0, 8))
      && !str_contains($plain_error_body, 'public-detail-must-not-appear')
      && !str_contains($plain_error_body, 'plain-api-secret')
      && !str_contains($plain_error_body, 'Misskey API')
      && str_contains($plain_error_log_contents, $plain_error_id)
      && str_contains($plain_error_log_contents, 'Misskey API: upstream failed token=[REDACTED]')
      && !str_contains($plain_error_log_contents, 'plain-api-secret');
  });

  $misskey_probe_cookie_jar = $root . DIRECTORY_SEPARATOR . 'misskey-probe-cookies.txt';
  [$misskey_image_status, $misskey_image_body] = http_request(
    $origin_url . '/misskey-missing-image-probe.php', $misskey_probe_cookie_jar
  );
  $misskey_image_log_safe = false;
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    foreach (file($error_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $log_line) {
      if (!str_contains($log_line, 'Misskey upload source image was missing.')) continue;
      $misskey_image_log_safe = !str_contains($log_line, $webroot)
        && !str_contains($log_line, 'missing-probe.png');
    }
  }
  integration_test('Misskey missing-image errors do not expose an absolute server path', static function () use (
    $misskey_image_status, $misskey_image_body, $misskey_image_log_safe, $webroot
  ): bool {
    return $misskey_image_status === 404
      && $misskey_image_body === 'Error: The image does not exist.'
      && !str_contains($misskey_image_body, $webroot)
      && !str_contains($misskey_image_body, 'missing-probe.png')
      && $misskey_image_log_safe;
  });

  [$misskey_callback_status, $misskey_callback_body] = http_request(
    $origin_url . '/connect_misskey_api.php', $cookie_jar
  );
  $misskey_callback_logged = false;
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $contents = (string)file_get_contents($error_log_file);
    if (str_contains($contents, '"http_status":404')
      && str_contains($contents, 'Misskey API: Misskey callback was requested while the feature was disabled.')) {
      $misskey_callback_logged = true;
      break;
    }
  }
  integration_test('disabled Misskey callback rejects direct access without exposing internals', static function () use (
    $misskey_callback_status, $misskey_callback_body, $misskey_callback_logged
  ): bool {
    return $misskey_callback_status === 404
      && str_contains($misskey_callback_body, 'Misskey連携は無効です')
      && $misskey_callback_logged
      && !str_contains($misskey_callback_body, 'Fatal error')
      && !str_contains($misskey_callback_body, 'Class &quot;Database&quot; not found')
      && !str_contains($misskey_callback_body, 'Class &quot;RequestSecurity&quot; not found');
  });

  [$missing_continue_status, $missing_continue_body] = http_request($base_url . '?mode=continue&no=1784', $cookie_jar);
  integration_test('missing continuation image shows a normal error page', static function () use ($missing_continue_status, $missing_continue_body): bool {
    return $missing_continue_status === 404
      && str_contains($missing_continue_body, '画像が存在しません。')
      && !str_contains($missing_continue_body, 'Undefined variable')
      && !str_contains($missing_continue_body, 'foreach() argument must be of type');
  });

  // pictmp initializes the CSRF token in the same session used for posting.
  [$status, $pictmp_body] = http_request($base_url . '?mode=pictmp', $cookie_jar);
  [$new_paint_status, $new_paint_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'paint', 'picw' => '320', 'pich' => '330', 'tools' => 'neo',
  ]);
  integration_test('new drawing uses submitted dimensions without generic request state', static function () use (
    $new_paint_status, $new_paint_body
  ): bool {
    return $new_paint_status === 200
      && str_contains($new_paint_body, 'data-width="470"')
      && str_contains($new_paint_body, 'data-height="560"')
      && str_contains($new_paint_body, 'image_width:320')
      && str_contains($new_paint_body, 'image_height:330');
  });
  integration_test('ShiPainter NEO is opt-in and hands off saved PNGs to the post form', static function () use (
    $root, $webroot, $base_url
  ): bool {
    $config_file = $webroot . '/config.local.php';
    $config_source = (string)file_get_contents($config_file);
    $settings = require $config_file;
    $cookies = $root . '/shipainter-neo-cookies.txt';
    $picture = $root . '/shipainter-neo.png';
    imagepng(imagecreatetruecolor(2, 2), $picture);
    $start = ['mode' => 'paint', 'tools' => 'sneo', 'picw' => '320', 'pich' => '330'];
    $save_url = $base_url . '?mode=saveimage&tool=sneo';
    $save = ['header' => 'stime=' . time(), 'picture' => new CURLFile($picture, 'image/png')];
    $write_settings = static function (array $values) use ($config_file): void {
      if (file_put_contents($config_file, '<?php return ' . var_export($values, true) . ';') === false) {
        throw new RuntimeException('Could not update the ShiPainter NEO test configuration.');
      }
    };
    try {
      [$disabled_start] = http_request($base_url, $cookies, $start);
      [$disabled_save] = http_request($save_url, $cookies, $save);
      if ($disabled_start !== 403 || $disabled_save !== 403) return false;

      $settings['features']['shipainter_neo'] = true;
      $settings['paths']['temporary'] = 'shipainter-test-tmp/';
      foreach (['eda', 'monoreita'] as $theme) {
        $settings['paths']['theme'] = $theme;
        $write_settings($settings);
        [$index_status, $index_body] = http_request($base_url, $cookies);
        [$paint_status, $paint_body] = http_request($base_url, $cookies, $start);
        if ($index_status !== 200 || !str_contains($index_body, '>ShiPainter NEO</option>')
          || $paint_status !== 200
          || preg_match('~"https://oekakibbs\.moe/apps/sneo/s-neo\.js\?\d+"~', $paint_body) !== 1
          || preg_match('~"https://oekakibbs\.moe/apps/sneo/s-neo\.css\?\d+"~', $paint_body) !== 1
          || !str_contains($paint_body, 'name="image_width" value="320"')
          || !str_contains($paint_body, 'name="thumbnail_type" value="animation"')
          || !str_contains($paint_body, 'name="neo_max_pch" value="0.0009765625"')
          || !str_contains($paint_body, 'name="neo_record_steps" value="false"')
          || !str_contains(http_request($base_url, $cookies, $start, accept_language: 'zh-TW')[1], 'name="neo_language" value="zh-Hant"')
          || !str_contains(http_request($base_url, $cookies, $start + ['anime' => 'true'])[1], 'name="neo_record_steps" value="true"')
          || str_contains($paint_body, 'neo_emulate_security_error')
          || str_contains($paint_body, 'neoLoader.js')
          || !str_contains($paint_body, 'dynamicPalette.js')
          || substr_count($paint_body, '<form name="Palette">') !== 1
          || !str_contains($paint_body, 'data-fit-start')
          || !str_contains($paint_body, 'appFit.js')
          || str_contains($paint_body, 'Neo.setToolSide')) return false;
        $palette_file = $settings['drawing']['palettes'][0][1] ?? (require $webroot . '/config.php')['drawing']['palettes'][0][1];
        $first_palette = explode(',', (string)file($webroot . '/' . $palette_file)[0]);
        [, $palette_body] = http_request($base_url, $cookies, $start + ['palettes' => $palette_file]);
        if (!str_contains($palette_body, 'Palettes[1] = "#' . trim($first_palette[2]) . '\\n#')) return false;
      }
      $settings['security']['click_count'] = '12';
      $settings['security']['timer'] = '34';
      $write_settings($settings);
      [, $limited_body] = http_request($base_url, $cookies, $start);
      foreach (['neo_emulate_security_error' => 'true', 'security_click' => '12', 'security_timer' => '34', 'security_url' => './security_c.html'] as $name => $value) {
        if (!str_contains($limited_body, 'name="' . $name . '" value="' . $value . '"')) return false;
      }
      [$extra_file_status] = http_request($save_url, $cookies, $save + ['psd' => new CURLFile($picture)]);
      [$invalid_layers_status] = http_request($save_url, $cookies, $save + ['pch' => new CURLFile($picture)], ajax: true);
      foreach (glob($webroot . '/shipainter-test-tmp/*') ?: [] as $file) if (is_file($file)) unlink($file);
      $layers = $root . '/shipainter-neo.npch';
      file_put_contents($layers, "NPCH\x02\0\0\0{}");
      [$save_status, $save_body] = http_request($save_url, $cookies, $save + ['pch' => new CURLFile($layers)], ajax: true);
      [$form_status, $form_body] = http_request($base_url . '?mode=piccom', $cookies);
      $metadata = '';
      foreach (glob($webroot . '/shipainter-test-tmp/*.dat') ?: [] as $file) {
        if (str_contains((string)file_get_contents($file), "\tsneo\t")) {
          $metadata = basename($file, '.dat');
          break;
        }
      }
      return $extra_file_status === 400 && $invalid_layers_status === 415
        && file_get_contents($webroot . '/shipainter-test-tmp/' . $metadata . '.npch') === file_get_contents($layers)
        && $save_status === 200 && $save_body === 'ok'
        && $form_status === 200 && $metadata !== ''
        && str_contains($form_body, 'name="picfile" value="' . $metadata . '.png"');
    } finally {
      file_put_contents($config_file, $config_source);
    }
  });
  $session_id = cookie_value($cookie_jar, 'noreita_session');
  $token = $session_id === null ? '' : hash('sha256', $session_id);
  [$trip_get_status] = http_request($base_url . '?mode=trip_preview', $cookie_jar);
  [$trip_missing_status] = http_request($base_url . '?mode=trip_preview', $cookie_jar, ['value' => 'name#secret']);
  [$trip_wrong_status] = http_request($base_url . '?mode=trip_preview', $cookie_jar, ['value' => 'name#secret', 'token' => 'wrong']);
  [$trip_origin_status] = http_request($base_url . '?mode=trip_preview', $cookie_jar,
    ['value' => 'name#secret', 'token' => $token], '192.0.2.55', 'https://example.org');
  [$trip_ok_status, $trip_ok_body, , $trip_headers] = http_request($base_url . '?mode=trip_preview', $cookie_jar,
    ['value' => 'name#secret', 'token' => $token], '192.0.2.55');
  for ($i = 1; $i < 60; $i++) {
    http_request($base_url . '?mode=trip_preview', $cookie_jar, ['value' => 'name#secret', 'token' => $token], '192.0.2.55');
  }
  [$trip_limit_status, $trip_limit_body, , $trip_limit_headers] = http_request($base_url . '?mode=trip_preview', $cookie_jar,
    ['value' => 'name#secret', 'token' => $token], '192.0.2.55');
  $trip_new_cookies = $root . '/trip-new-cookies.txt';
  http_request($base_url . '?mode=pictmp', $trip_new_cookies);
  $trip_new_token = hash('sha256', (string)cookie_value($trip_new_cookies, 'noreita_session'));
  [$trip_new_session_status] = http_request($base_url . '?mode=trip_preview', $trip_new_cookies,
    ['value' => 'name#secret', 'token' => $trip_new_token], '192.0.2.55');
  integration_test('trip preview requires CSRF and limits repeated calculations by IP', static function () use (
    $trip_get_status, $trip_missing_status, $trip_wrong_status, $trip_origin_status, $trip_ok_status, $trip_ok_body,
    $trip_headers, $trip_limit_status, $trip_limit_body, $trip_limit_headers, $trip_new_session_status
  ): bool {
    return $trip_get_status === 405 && $trip_missing_status === 403 && $trip_wrong_status === 403 && $trip_origin_status === 403
      && $trip_ok_status === 200 && is_string(json_decode($trip_ok_body, true)['preview'] ?? null)
      && str_contains($trip_headers['cache-control'] ?? '', 'no-store')
      && $trip_limit_status === 429 && isset(json_decode($trip_limit_body, true)['error'])
      && $trip_new_session_status === 429
      && (int)($trip_limit_headers['retry-after'] ?? 0) > 0;
  });
  $trip_no_csrf_config = str_replace("    'image_upload' => true,", "    'image_upload' => true,\n    'csrf' => false,", $config_local);
  if (file_put_contents($webroot . '/config.local.php', $trip_no_csrf_config) === false) {
    throw new RuntimeException('Could not disable posting CSRF for preview tests.');
  }
  [$trip_form_status, $trip_form_body] = http_request($base_url . '?mode=pictmp', $cookie_jar);
  [$trip_no_csrf_missing_status] = http_request($base_url . '?mode=trip_preview', $cookie_jar, ['value' => 'name#secret']);
  [$trip_no_csrf_valid_status] = http_request($base_url . '?mode=trip_preview', $cookie_jar,
    ['value' => 'name#secret', 'token' => $token], '192.0.2.56');
  if (file_put_contents($webroot . '/config.local.php', $config_local) === false) {
    throw new RuntimeException('Could not restore posting CSRF configuration.');
  }
  integration_test('trip preview stays protected and usable when posting CSRF is disabled', static function () use (
    $trip_form_status, $trip_form_body, $token, $trip_no_csrf_missing_status, $trip_no_csrf_valid_status
  ): bool {
    return $trip_form_status === 200 && str_contains($trip_form_body, 'name="token" value="' . $token . '"')
      && $trip_no_csrf_missing_status === 403 && $trip_no_csrf_valid_status === 200;
  });
  $upload_mimes = [];
  $upload_labels = [];
  foreach ([
    'image/png' => ['PNG', 'imagecreatefrompng'],
    'image/jpeg' => ['JPEG', 'imagecreatefromjpeg'],
    'image/gif' => ['GIF', 'imagecreatefromgif'],
    'image/webp' => ['WebP', 'imagecreatefromwebp'],
    'image/avif' => ['AVIF', 'imagecreatefromavif'],
  ] as $mime => [$label, $decoder]) {
    if (!function_exists($decoder)) continue;
    $upload_mimes[] = $mime;
    $upload_labels[] = $label;
  }
  integration_test('image upload form lists supported formats and conversion guidance', static function () use (
    $status, $pictmp_body, $upload_mimes, $upload_labels
  ): bool {
    return $status === 200
      && str_contains($pictmp_body, 'name="image_upload"')
      && str_contains($pictmp_body, 'accept="' . implode(',', $upload_mimes) . '"')
      && str_contains($pictmp_body, implode(' / ', $upload_labels))
      && str_contains($pictmp_body, 'data-image-upload-file')
      && str_contains($pictmp_body, 'data-image-upload-cancel')
      && str_contains($pictmp_body, 'data-animation-upload-cancel')
      && str_contains($pictmp_body, '保存時: 最大2 × 2px')
      && str_contains($pictmp_body, 'アニメーション画像は最初のフレームだけを静止画として保存します。')
      && str_contains($pictmp_body, 'data-upload-resize-width="2"')
      && str_contains($pictmp_body, 'data-upload-output-format=')
      && str_contains($pictmp_body, 'data-post-preview-row')
      && str_contains($pictmp_body, 'data-post-preview-content')
      && str_contains($pictmp_body, 'data-animation-upload-preview')
      && str_contains($pictmp_body, 'post-preview.js?');
  });

  integration_test('animation upload uses the normal post submit action', static function () use (
    $status, $pictmp_body
  ): bool {
    return $status === 200
      && str_contains($pictmp_body, 'data-animation-upload-file')
      && str_contains($pictmp_body, 'name="animation_upload"')
      && str_contains($pictmp_body, 'accept=".pch,.tgkr"')
      && str_contains($pictmp_body, '選択するとプレビューを生成します')
      && !str_contains($pictmp_body, 'data-animation-upload-button')
      && str_contains($pictmp_body, 'animation-upload.js?');
  });

  $oversized_paint = $root . DIRECTORY_SEPARATOR . 'oversized-paint.png';
  if (file_put_contents($oversized_paint, str_repeat('x', 1536)) !== 1536) {
    throw new RuntimeException('Could not create oversized drawing upload probe.');
  }
  $temporary_before_capacity_test = glob($webroot . '/tmp/*') ?: [];
  [$paint_capacity_status, $paint_capacity_body] = http_request(
    $base_url . '?mode=saveimage&tool=neo',
    $cookie_jar,
    [
      'header' => 'stime=1',
      'picture' => new CURLFile($oversized_paint, 'image/png', 'oversized-paint.png'),
    ]
  );
  $temporary_after_capacity_test = glob($webroot . '/tmp/*') ?: [];
  $paint_capacity_logged = false;
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $contents = (string)file_get_contents($error_log_file);
    if (str_contains($contents, '"http_status":413')
      && str_contains($contents, 'drawing upload is too large')) {
      $paint_capacity_logged = true;
      break;
    }
  }
  integration_test('drawing save API rejects oversized uploads without creating temporary files', static function () use (
    $paint_capacity_status, $paint_capacity_body, $temporary_before_capacity_test,
    $temporary_after_capacity_test, $paint_capacity_logged
  ): bool {
    return $paint_capacity_status === 413
      && str_contains($paint_capacity_body, 'お絵描き保存データの容量が大きすぎます。')
      && $temporary_after_capacity_test === $temporary_before_capacity_test
      && $paint_capacity_logged;
  });

  $invalid_paint = $root . DIRECTORY_SEPARATOR . 'invalid-paint.png';
  if (file_put_contents($invalid_paint, 'not-a-png') !== 9) {
    throw new RuntimeException('Could not create invalid drawing upload probe.');
  }
  $temporary_before_invalid_paint = glob($webroot . '/tmp/*') ?: [];
  [$invalid_paint_status, $invalid_paint_body] = http_request(
    $base_url . '?mode=saveimage&tool=neo',
    $cookie_jar,
    [
      'header' => 'stime=1',
      'picture' => new CURLFile($invalid_paint, 'image/png', 'invalid-paint.png'),
    ]
  );
  $temporary_after_invalid_paint = glob($webroot . '/tmp/*') ?: [];
  $invalid_paint_logged = false;
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $contents = (string)file_get_contents($error_log_file);
    if (str_contains($contents, '"http_status":415')
      && str_contains($contents, 'Drawing save API: Your picture upload failed!')) {
      $invalid_paint_logged = true;
      break;
    }
  }
  integration_test('drawing save API records non-capacity errors and preserves its response protocol', static function () use (
    $invalid_paint_status, $invalid_paint_body, $temporary_before_invalid_paint,
    $temporary_after_invalid_paint, $invalid_paint_logged
  ): bool {
    return $invalid_paint_status === 415
      && str_starts_with($invalid_paint_body, "error\n投稿に失敗。")
      && $temporary_after_invalid_paint === $temporary_before_invalid_paint
      && $invalid_paint_logged;
  });

  [$litachix_error_status, $litachix_error_body, , $litachix_error_headers] = http_request(
    $base_url . '?mode=saveimage&tool=chi&stime=1', $cookie_jar, ['header' => 'stime=1']
  );
  preg_match('/\b\d{14}-[a-f0-9]{8}\b/', $litachix_error_body, $litachix_error_id_match);
  $litachix_error_id = (string)($litachix_error_id_match[0] ?? '');
  $litachix_error_logged = false;
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $contents = (string)file_get_contents($error_log_file);
    if (str_contains($contents, $litachix_error_id) && str_contains($contents, '"http_status":400')) {
      $litachix_error_logged = true;
      break;
    }
  }
  integration_test('LitaChix displays a logged drawing error reference despite its non-2xx response limitation', static function () use (
    $litachix_error_status, $litachix_error_body, $litachix_error_headers,
    $litachix_error_id, $litachix_error_logged
  ): bool {
    return $litachix_error_status === 200
      && ($litachix_error_headers['x-noreita-error-status'] ?? '') === '400'
      && str_starts_with($litachix_error_body, 'CHIBIERROR ')
      && $litachix_error_id !== ''
      && str_contains($litachix_error_body, $litachix_error_id)
      && $litachix_error_logged;
  });

  $animation_png = $root . DIRECTORY_SEPARATOR . 'animation-upload.png';
  $animation_png_data = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
  if ($animation_png_data === false || file_put_contents($animation_png, $animation_png_data) === false) {
    throw new RuntimeException('Could not create animation upload PNG.');
  }
  $litachix_chi = $root . DIRECTORY_SEPARATOR . 'litachix-work.chi';
  $litachix_swatches = $root . DIRECTORY_SEPARATOR . 'litachix-swatches.aco';
  if (file_put_contents($litachix_chi, "CHIBI\0") === false
    || file_put_contents($litachix_swatches, "ACO\0") === false) {
    throw new RuntimeException('Could not create LitaChix upload probes.');
  }
  $litachix_temporary_before = glob($webroot . '/tmp/*') ?: [];
  [$litachix_three_file_status, $litachix_three_file_body] = http_request(
    $base_url . '?mode=saveimage&tool=chi&stime=1',
    $cookie_jar,
    [
      'picture' => new CURLFile($animation_png, 'image/png', 'drawing.png'),
      'chibifile' => new CURLFile($litachix_chi, 'application/octet-stream', 'drawing.chi'),
      'swatches' => new CURLFile($litachix_swatches, 'application/octet-stream', 'palette.aco'),
    ]
  );
  $litachix_temporary_after = glob($webroot . '/tmp/*') ?: [];
  $litachix_created_files = array_values(array_diff($litachix_temporary_after, $litachix_temporary_before));
  foreach ($litachix_created_files as $created_file) @unlink($created_file);
  integration_test('LitaChix accepts its PNG, CHI, and swatches upload fields', static function () use (
    $litachix_three_file_status, $litachix_three_file_body, $litachix_created_files
  ): bool {
    return $litachix_three_file_status === 200
      && $litachix_three_file_body === "CHIBIOK\n"
      && count($litachix_created_files) >= 2;
  });
  $mismatched_pch = $root . DIRECTORY_SEPARATOR . 'mismatched.pch';
  $valid_pch = $root . DIRECTORY_SEPARATOR . 'valid.pch';
  file_put_contents($mismatched_pch, "NEO\0" . pack('v', 2) . pack('v', 1) . "\0\0\0\0x");
  file_put_contents($valid_pch, "NEO\0" . pack('v', 1) . pack('v', 1) . "\0\0\0\0x");
  [$unconverted_animation_status, $unconverted_animation_body] = http_request(
    $base_url . '?mode=regist',
    $cookie_jar,
    [
      'mode' => 'regist', 'send' => '1', 'name' => 'Animation fallback', 'mail' => '', 'url' => '',
      'sub' => 'Unconverted animation', 'com' => '未変換動画の結合テストです。', 'pwd' => 'animation-pass',
      'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
      'animation_upload' => new CURLFile($valid_pch, 'application/octet-stream', 'valid.pch'),
    ],
    accept_language: 'en'
  );
  integration_test('normal posting rejects an animation when browser conversion did not run', static function () use (
    $unconverted_animation_status, $unconverted_animation_body
  ): bool {
    return $unconverted_animation_status === 422
      && str_contains($unconverted_animation_body, 'animation could not be checked');
  });
  [$mixed_upload_status, $mixed_upload_body] = http_request(
    $base_url . '?mode=regist',
    $cookie_jar,
    [
      'mode' => 'regist', 'send' => '1', 'name' => 'Mixed upload', 'mail' => '', 'url' => '',
      'sub' => 'Mixed upload', 'com' => '画像と動画を同時に選んだ結合テストです。', 'pwd' => 'mixed-upload-pass',
      'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
      'image_upload' => new CURLFile($animation_png, 'image/png', 'image.png'),
      'animation_upload' => new CURLFile($valid_pch, 'application/octet-stream', 'animation.pch'),
    ],
    accept_language: 'en'
  );
  integration_test('normal posting explains that image and animation uploads are exclusive', static function () use (
    $mixed_upload_status, $mixed_upload_body
  ): bool {
    return $mixed_upload_status === 400
      && str_contains($mixed_upload_body, 'Choose either an image or an animation file.');
  });
  $temporary_before_mismatch = glob($webroot . '/tmp/*') ?: [];
  [$animation_mismatch_status] = http_request($base_url . '?mode=animation_upload', $cookie_jar, [
    'token' => $token,
    'picture' => new CURLFile($animation_png, 'image/png', 'animation.png'),
    'animation' => new CURLFile($mismatched_pch, 'application/octet-stream', 'mismatched.pch'),
  ]);
  $temporary_after_mismatch = glob($webroot . '/tmp/*') ?: [];
  integration_test('animation upload rejects a PNG whose dimensions do not match its PCH', static function () use (
    $animation_mismatch_status, $temporary_before_mismatch, $temporary_after_mismatch
  ): bool {
    return $animation_mismatch_status === 422
      && $temporary_after_mismatch === $temporary_before_mismatch;
  });

  [$animation_upload_status, $animation_upload_body] = http_request(
    $base_url . '?mode=animation_upload',
    $cookie_jar,
    [
      'token' => $token,
      'picture' => new CURLFile($animation_png, 'image/png', 'animation.png'),
      'animation' => new CURLFile($valid_pch, 'application/octet-stream', 'valid.pch'),
    ]
  );
  // Header-only PNGs test validation order without allocating oversized image buffers.
  $animation_defaults = require $webroot . '/config.php';
  foreach ([
    'width' => [$animation_defaults['limits']['paint_max_width'] + 1, 1, 413],
    'height' => [1, $animation_defaults['limits']['paint_max_height'] + 1, 413],
    'invalid pixels' => [1, 1, 422],
  ] as $case => [$header_width, $header_height, $expected_status]) {
    $header = 'IHDR' . pack('NNCCCCC', $header_width, $header_height, 8, 2, 0, 0, 0);
    $header_file = $root . '/animation-header-only.png';
    file_put_contents($header_file, "\x89PNG\r\n\x1a\n" . pack('N', 13) . $header . pack('N', crc32($header)));
    $pending_before = glob($webroot . '/tmp/*');
    [$header_status] = http_request($base_url . '?mode=animation_upload', $cookie_jar, [
      'token' => $token,
      'picture' => new CURLFile($header_file, 'image/png', 'header.png'),
      'animation' => new CURLFile($valid_pch, 'application/octet-stream', 'valid.pch'),
    ]);
    integration_test('animation upload checks dimensions before decoding: ' . $case, static function () use (
      $header_status, $expected_status, $pending_before, $webroot
    ): bool {
      return $header_status === $expected_status && glob($webroot . '/tmp/*') === $pending_before;
    });
  }
  $animation_upload_lines = preg_split('/\r?\n/', trim($animation_upload_body)) ?: [];
  $uploaded_animation_image = (string)($animation_upload_lines[1] ?? '');
  $uploaded_animation_base = pathinfo($uploaded_animation_image, PATHINFO_FILENAME);
  integration_test('animation upload stores a generated PNG and NEO replay as one pending image', static function () use (
    $animation_upload_status, $animation_upload_lines, $uploaded_animation_image,
    $uploaded_animation_base, $webroot
  ): bool {
    return $animation_upload_status === 200
      && ($animation_upload_lines[0] ?? '') === 'ok'
      && preg_match('/^\d{16}\.png$/D', $uploaded_animation_image) === 1
      && is_file($webroot . '/tmp/' . $uploaded_animation_image)
      && is_file($webroot . '/tmp/' . $uploaded_animation_base . '.pch')
      && is_file($webroot . '/tmp/' . $uploaded_animation_base . '.dat');
  });

  [$animation_post_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'Animation upload', 'mail' => '', 'url' => '',
    'sub' => 'Animation upload', 'com' => '動画アップロードの結合テストです。', 'pwd' => 'animation-pass',
    'picfile' => $uploaded_animation_image, 'ctype' => 'new', 'invz' => '0', 'sodane' => '0',
    'nsfw' => '0', 'token' => $token,
  ]);
  $animation_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $animation_row = $animation_db->query(
    "SELECT picfile, pchfile, tool FROM board_log WHERE sub = 'Animation upload' ORDER BY tid DESC LIMIT 1"
  )->fetch(PDO::FETCH_ASSOC);
  integration_test('uploaded animation remains playable after posting', static function () use (
    $animation_post_status, $animation_row, $uploaded_animation_image, $uploaded_animation_base, $webroot
  ): bool {
    return $animation_post_status === 200 && is_array($animation_row)
      && $animation_row['picfile'] === $uploaded_animation_image
      && $animation_row['pchfile'] === $uploaded_animation_base . '.pch'
      && $animation_row['tool'] === 'PaintBBS NEO'
      && is_file($webroot . '/img/' . $uploaded_animation_image)
      && is_file($webroot . '/img/' . $uploaded_animation_base . '.pch');
  });

  $valid_tgkr = $root . DIRECTORY_SEPARATOR . 'valid.tgkr';
  file_put_contents($valid_tgkr, 'TGK' . chr(1) . pack('N', 1) . "\1\0\0\1x");
  [$tgkr_upload_status, $tgkr_upload_body] = http_request(
    $base_url . '?mode=animation_upload',
    $cookie_jar,
    [
      'token' => $token,
      'picture' => new CURLFile($animation_png, 'image/png', 'animation.png'),
      'animation' => new CURLFile($valid_tgkr, 'application/octet-stream', 'valid.tgkr'),
    ]
  );
  $tgkr_upload_lines = preg_split('/\r?\n/', trim($tgkr_upload_body)) ?: [];
  $tgkr_image = (string)($tgkr_upload_lines[1] ?? '');
  $tgkr_base = pathinfo($tgkr_image, PATHINFO_FILENAME);
  [$tgkr_post_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'TGKR upload', 'mail' => '', 'url' => '',
    'sub' => 'TGKR upload', 'com' => 'TGKRアップロードの結合テストです。', 'pwd' => 'tgkr-pass',
    'picfile' => $tgkr_image, 'ctype' => 'new', 'invz' => '0', 'sodane' => '0',
    'nsfw' => '0', 'token' => $token,
  ]);
  $tgkr_row = $animation_db->query(
    "SELECT picfile, pchfile, tool FROM board_log WHERE sub = 'TGKR upload' ORDER BY tid DESC LIMIT 1"
  )->fetch(PDO::FETCH_ASSOC);
  integration_test('Tegaki-enabled boards retain an uploaded TGKR after posting', static function () use (
    $tgkr_upload_status, $tgkr_post_status, $tgkr_row, $tgkr_image, $tgkr_base, $webroot
  ): bool {
    return $tgkr_upload_status === 200 && $tgkr_post_status === 200 && is_array($tgkr_row)
      && $tgkr_row['picfile'] === $tgkr_image && $tgkr_row['pchfile'] === $tgkr_base . '.tgkr'
      && $tgkr_row['tool'] === 'Tegaki.js'
      && is_file($webroot . '/img/' . $tgkr_image)
      && is_file($webroot . '/img/' . $tgkr_base . '.tgkr');
  });

  $misskey_enabled_config = str_replace("    'misskey_note' => false,", "    'misskey_note' => true,", $config_local);
  if ($misskey_enabled_config === $config_local
    || file_put_contents($webroot . '/config.local.php', $misskey_enabled_config) === false) {
    throw new RuntimeException('Could not enable Misskey for authorization tests.');
  }

  [$hidden_post_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'Misskey owner', 'mail' => '', 'url' => '',
    'sub' => 'Hidden Misskey post', 'com' => 'non-public Misskey content', 'pwd' => 'misskey-owner-pass',
    'picfile' => '', 'ctype' => 'new', 'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ]);
  $misskey_post = $animation_db->query("SELECT tid FROM board_log WHERE sub = 'Hidden Misskey post' ORDER BY tid DESC LIMIT 1")
    ->fetch(PDO::FETCH_ASSOC);
  if ($hidden_post_status !== 200 || !is_array($misskey_post)) {
    throw new RuntimeException('Could not prepare a hidden Misskey post.');
  }
  $animation_db->prepare('UPDATE board_log SET invz = 1, picfile = ? WHERE tid = ?')
    ->execute([$tgkr_image, (int)$misskey_post['tid']]);
  $misskey_post['picfile'] = $tgkr_image;
  $misskey_attacker_cookie_jar = $root . DIRECTORY_SEPARATOR . 'misskey-attacker-cookies.txt';
  [$hidden_before_status, $hidden_before_body] = http_request(
    $base_url . '?mode=before_misskey_note&no=' . (int)$misskey_post['tid'], $misskey_attacker_cookie_jar
  );
  $misskey_attacker_session = cookie_value($misskey_attacker_cookie_jar, 'noreita_session');
  $misskey_attacker_token = $misskey_attacker_session === null ? '' : hash('sha256', $misskey_attacker_session);
  [$forged_misskey_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $misskey_attacker_cookie_jar, [
    'mode' => 'create_misskey_note_sessiondata', 'token' => $misskey_attacker_token,
    'no' => (string)$misskey_post['tid'], 'src_image' => (string)$misskey_post['picfile'],
  ]);
  [$owner_before_status, $owner_before_body] = http_request(
    $base_url . '?mode=before_misskey_note&no=' . (int)$misskey_post['tid'], $cookie_jar
  );
  integration_test('Misskey sharing keeps hidden posts and forged image selections private', static function () use (
    $hidden_before_status, $hidden_before_body, $forged_misskey_status, $owner_before_status, $owner_before_body
  ): bool {
    return $hidden_before_status === 200
      && !str_contains($hidden_before_body, 'non-public Misskey content')
      && $forged_misskey_status === 403
      && $owner_before_status === 200
      && str_contains($owner_before_body, 'non-public Misskey content');
  });

  [$misskey_loopback_status] = http_request($base_url . '?mode=create_misskey_authrequesturl', $cookie_jar, [
    'mode' => 'create_misskey_authrequesturl', 'misskey_server_radio' => 'direct',
    'misskey_server_direct_input' => 'https://127.0.0.1',
  ]);
  [$misskey_metadata_status] = http_request($base_url . '?mode=create_misskey_authrequesturl', $cookie_jar, [
    'mode' => 'create_misskey_authrequesturl', 'misskey_server_radio' => 'direct',
    'misskey_server_direct_input' => 'https://169.254.169.254',
  ]);
  [$misskey_port_status] = http_request($base_url . '?mode=create_misskey_authrequesturl', $cookie_jar, [
    'mode' => 'create_misskey_authrequesturl', 'misskey_server_radio' => 'direct',
    'misskey_server_direct_input' => 'https://misskey.io:8443',
  ]);
  integration_test('Misskey direct server input rejects SSRF destinations', static function () use (
    $misskey_loopback_status, $misskey_metadata_status, $misskey_port_status
  ): bool {
    return $misskey_loopback_status === 400
      && $misskey_metadata_status === 400
      && $misskey_port_status === 400;
  });

  // 別ブラウザーで管理者認可を取得し、失効後に投稿やコールバックを再利用できないことを確認する。
  $misskey_expiry_probe = <<<'PHP'
<?php
require_once __DIR__ . '/bootstrap.php';
ApplicationBootstrap::boot(__DIR__);
require_once __DIR__ . '/request_security.inc.php';
RequestSecurity::startSession();
$_SESSION['admin_auth_last_activity'] = 0;
http_response_code(204);
PHP;
  file_put_contents($webroot . '/misskey-expiry-probe.php', $misskey_expiry_probe);
  foreach (['logout', 'expired', 'password changed', 'owner logout'] as $misskey_revocation) {
    $grant_callback_status = 0;
    $grant_callback_body = '';
    $grant_cookies = $root . '/misskey-grant-' . str_replace(' ', '-', $misskey_revocation) . '.txt';
    http_request($base_url, $grant_cookies);
    $grant_token = hash('sha256', (string)cookie_value($grant_cookies, 'noreita_session'));
    if ($misskey_revocation !== 'owner logout') {
      http_request($base_url . '?mode=admin_login', $grant_cookies,
        ['adminpass' => 'integration-admin-pass', 'token' => $grant_token]);
      $grant_token = hash('sha256', (string)cookie_value($grant_cookies, 'noreita_session'));
    }
    [$grant_form_status] = http_request($base_url . '?mode=misskey_note_edit_form', $grant_cookies,
      ['no' => (string)$misskey_post['tid'], 'pwd' => $misskey_revocation === 'owner logout' ? 'misskey-owner-pass' : '',
        'token' => $grant_token]);
    $grant_request = ['no' => (string)$misskey_post['tid'], 'token' => $grant_token,
      'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1'];
    // 認可成功後のURL検証で止め、外部へ送信せずに送信待ちデータを作る。
    [$grant_pending_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $grant_cookies, $grant_request);
    try {
      if ($misskey_revocation === 'expired') {
        http_request($origin_url . '/misskey-expiry-probe.php', $grant_cookies);
      } elseif ($misskey_revocation === 'password changed') {
        file_put_contents($webroot . '/config.local.php', str_replace('integration-admin-pass', 'changed-admin-pass', $misskey_enabled_config));
      } else {
        if ($misskey_revocation === 'owner logout') {
          http_request($base_url . '?mode=admin_login', $grant_cookies,
            ['adminpass' => 'integration-admin-pass', 'token' => $grant_token]);
          $grant_token = hash('sha256', (string)cookie_value($grant_cookies, 'noreita_session'));
        }
        http_request($base_url . '?mode=admin_logout', $grant_cookies, ['token' => $grant_token]);
      }
      if ($misskey_revocation !== 'owner logout') {
        [$grant_callback_status, $grant_callback_body] = http_request($origin_url . '/connect_misskey_api.php', $grant_cookies);
      }
      http_request($base_url, $grant_cookies);
      $grant_request['token'] = hash('sha256', (string)cookie_value($grant_cookies, 'noreita_session'));
      [$grant_reuse_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $grant_cookies, $grant_request);
      integration_test('Misskey authorization lifecycle: ' . $misskey_revocation, static function () use (
        $misskey_revocation, $grant_form_status, $grant_pending_status, $grant_reuse_status,
        $grant_callback_status, $grant_callback_body
      ): bool {
        return $grant_form_status === 200 && $grant_pending_status === 400
          && ($misskey_revocation === 'owner logout' ? $grant_reuse_status === 400
            : $grant_reuse_status === 403 && $grant_callback_status === 400
              && str_contains($grant_callback_body, '投稿セッションがありません。'));
      });
      if ($misskey_revocation === 'logout') {
        http_request($base_url . '?mode=admin_login', $grant_cookies,
          ['adminpass' => 'integration-admin-pass', 'token' => $grant_request['token']]);
        $grant_request['token'] = hash('sha256', (string)cookie_value($grant_cookies, 'noreita_session'));
        [$grant_relogin_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $grant_cookies, $grant_request);
        integration_test('Misskey administrator relogin does not restore a revoked grant',
          static fn (): bool => $grant_relogin_status === 403);
      }
    } finally {
      file_put_contents($webroot . '/config.local.php', $misskey_enabled_config);
    }
  }

  $misskey_send_probe = <<<'PHP'
<?php
require_once __DIR__ . '/connect_misskey_api.php';
RequestSecurity::startSession();
$_SESSION['accessToken'] = 'misskey-probe-token';
if (($_GET['forge_image'] ?? '') === '1') $_SESSION['sns_api_val'][1] = 'other-image.png';
if (($_GET['long_text'] ?? '') === '1') {
  $_SESSION['sns_api_val'][0] = str_repeat('あ', 3000);
  $_SESSION['sns_api_val'][2] = '';
  $_SESSION['sns_api_val'][3] = '';
  $_SESSION['sns_api_val'][6] = false;
}
if (($_GET['submit_note'] ?? '') === '1') {
  // 到達しないループバックのポートで通信失敗を起こす。外部への投稿は行わない。
  $curl = curl_init('http://127.0.0.1:1');
  curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_TIMEOUT => 1]);
  [$response] = connect_misskey_api::submitNoteRequest($curl, new MisskeyApiContext(new BoardTranslation('en'), 'https://127.0.0.1'));
  header('Content-Type: application/json');
  echo json_encode([
    'transport_failed' => $response === false,
    'session_closed' => session_status() === PHP_SESSION_NONE,
    'pending_removed' => !isset($_SESSION['sns_api_val']) && !isset($_SESSION['sns_api_session_id'])
      && !isset($_SESSION['misskey_authorized_post']),
    'token_retained' => ($_SESSION['accessToken'] ?? '') === 'misskey-probe-token',
  ]);
  exit;
}
if (($_GET['callback'] ?? '') === '1' || ($_GET['callback_state'] ?? '') === '1') {
  $_SESSION['sns_api_session_id'] = 'probe-state';
  $_SESSION['misskey_server_radio'] = 'https://127.0.0.1';
  connect_misskey_api_dispatch();
  exit;
}
connect_misskey_api::create_misskey_note(new MisskeyApiContext(new BoardTranslation('en'), 'https://127.0.0.1'));
PHP;
  file_put_contents($webroot . '/misskey-send-probe.php', $misskey_send_probe);
  foreach (['unchanged', 'deleted', 'image replaced', 'visibility changed', 'NSFW changed',
    'password changed', 'comment changed', 'forged image', 'callback deleted', 'long note'] as $send_case) {
    $send_columns = array_values(array_filter(
      $animation_db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1),
      static fn (string $column): bool => $column !== 'tid'
    ));
    $animation_db->exec('INSERT INTO board_log (' . implode(',', $send_columns) . ') SELECT '
      . implode(',', $send_columns) . ' FROM board_log WHERE tid = ' . (int)$misskey_post['tid']);
    $send_post_id = (int)$animation_db->lastInsertId();
    try {
      $send_cookies = $root . '/misskey-send-' . str_replace(' ', '-', $send_case) . '.txt';
      http_request($base_url, $send_cookies);
      $send_token = hash('sha256', (string)cookie_value($send_cookies, 'noreita_session'));
      [$send_form_status] = http_request($base_url . '?mode=misskey_note_edit_form', $send_cookies,
        ['no' => (string)$send_post_id, 'pwd' => 'misskey-owner-pass', 'token' => $send_token]);
      [$send_pending_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $send_cookies,
        ['no' => (string)$send_post_id, 'token' => $send_token,
          'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1']);
      $send_mutations = [
        'deleted' => 'DELETE FROM board_log WHERE tid = ?',
        'callback deleted' => 'DELETE FROM board_log WHERE tid = ?',
        'image replaced' => "UPDATE board_log SET picfile = 'other-image.png' WHERE tid = ?",
        'visibility changed' => 'UPDATE board_log SET invz = 0 WHERE tid = ?',
        'NSFW changed' => 'UPDATE board_log SET nsfw = 1 WHERE tid = ?',
        'password changed' => "UPDATE board_log SET pwd = 'revoked-password-hash' WHERE tid = ?",
        'comment changed' => "UPDATE board_log SET com = 'changed content' WHERE tid = ?",
      ];
      if (isset($send_mutations[$send_case])) $animation_db->prepare($send_mutations[$send_case])->execute([$send_post_id]);
      [$send_status, $send_body] = http_request($origin_url . '/misskey-send-probe.php'
        . ($send_case === 'forged image' ? '?forge_image=1' : ($send_case === 'callback deleted' ? '?callback=1'
          : ($send_case === 'long note' ? '?long_text=1' : ''))), $send_cookies);
      integration_test('Misskey revalidates posts before sending: ' . $send_case, static function () use (
        $send_case, $send_form_status, $send_pending_status, $send_status, $send_body
      ): bool {
        return $send_form_status === 200 && $send_pending_status === 400
          && ($send_case === 'long note'
            ? $send_status === 400 && str_contains($send_body, 'Misskey note text must be 3000 characters or fewer.')
            : ($send_case === 'unchanged'
            ? $send_status === 400 && $send_body === 'Error: Invalid Misskey server.'
            : $send_status === 403 && $send_body === ($send_case === 'callback deleted'
                ? 'Error: 投稿者認証が必要です。' : 'Error: Post authorization is required.')));
      });
    } finally {
      $animation_db->prepare('DELETE FROM board_log WHERE tid = ?')->execute([$send_post_id]);
    }
  }

  $state_cookies = $root . '/misskey-callback-state.txt';
  http_request($base_url, $state_cookies);
  $state_token = hash('sha256', (string)cookie_value($state_cookies, 'noreita_session'));
  [$state_form_status] = http_request($base_url . '?mode=misskey_note_edit_form', $state_cookies,
    ['no' => (string)$misskey_post['tid'], 'pwd' => 'misskey-owner-pass', 'token' => $state_token]);
  [$state_pending_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $state_cookies,
    ['no' => (string)$misskey_post['tid'], 'token' => $state_token,
      'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1']);
  foreach ([
    'missing' => ['', false],
    'empty' => ['&session=', false],
    'mismatch' => ['&session=wrong-state', false],
    'array' => ['&session[]=probe-state', false],
    'wrong parameter' => ['&s_id=probe-state', false],
    'matching' => ['&session=probe-state', true],
    'skip missing' => ['&skip_auth_check=on', false],
    'skip mismatch' => ['&skip_auth_check=on&s_id=wrong-state', false],
    'skip matching' => ['&skip_auth_check=on&s_id=probe-state', true],
  ] as $state_case => [$state_query, $state_matches]) {
    [$state_status, $state_body] = http_request(
      $origin_url . '/misskey-send-probe.php?callback_state=1' . $state_query, $state_cookies);
    integration_test('Misskey callback validates authentication state: ' . $state_case,
      static function () use ($state_form_status, $state_pending_status, $state_matches, $state_status, $state_body): bool {
        // 一致時だけ後段のループバックURL拒否へ進む。外部APIには接続しない。
        return $state_form_status === 200 && $state_pending_status === 400
          && ($state_matches
            ? $state_status === 400 && $state_body === 'Error: Misskeyサーバーが無効です。'
            : $state_status === 403 && $state_body === 'Error: この操作は失敗しました。');
      });
  }

  [$submission_status, $submission_body] = http_request(
    $origin_url . '/misskey-send-probe.php?submit_note=1', $state_cookies);
  $submission_result = json_decode($submission_body, true);
  integration_test('Misskey consumes and persists the posting session before a failed note request',
    static fn (): bool => $submission_status === 200 && $submission_result === [
      'transport_failed' => true, 'session_closed' => true, 'pending_removed' => true, 'token_retained' => true,
    ]);
  [$retry_status, $retry_body] = http_request(
    $origin_url . '/connect_misskey_api.php?session=probe-state', $state_cookies);
  integration_test('Misskey rejects callback retries after a note transport failure',
    static fn (): bool => $retry_status === 400 && str_contains($retry_body, '投稿セッションがありません。'));
  [$resubmit_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $state_cookies,
    ['no' => (string)$misskey_post['tid'], 'token' => $state_token,
      'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1']);
  integration_test('Misskey requires fresh post authorization after starting a note request',
    static fn (): bool => $resubmit_status === 403);

  [$admin_unauthorized_status] = http_request($base_url . '?mode=admin', $cookie_jar);
  [$admin_errorlog_unauthorized_status] = http_request($base_url . '?mode=admin_errorlog', $cookie_jar);
  [$admin_auditlog_unauthorized_status] = http_request($base_url . '?mode=admin_auditlog', $cookie_jar);
  [$admin_temporary_images_unauthorized_status] = http_request($base_url . '?mode=admin_temporary_images', $cookie_jar);
  [$admin_detail_unauthorized_status] = http_request($base_url . '?mode=admin_post&id=1', $cookie_jar);
  [$admin_edit_unauthorized_status] = http_request($base_url . '?mode=admin_edit&id=1', $cookie_jar);
  [$admin_manage_unauthorized_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'hide', 'delno' => ['1'], 'token' => $token,
  ]);
  integration_test('administration routes require a login session', static function () use (
    $admin_unauthorized_status, $admin_errorlog_unauthorized_status, $admin_auditlog_unauthorized_status,
    $admin_temporary_images_unauthorized_status, $admin_detail_unauthorized_status,
    $admin_edit_unauthorized_status, $admin_manage_unauthorized_status
  ): bool {
    return $admin_unauthorized_status === 403
      && $admin_errorlog_unauthorized_status === 403
      && $admin_auditlog_unauthorized_status === 403
      && $admin_temporary_images_unauthorized_status === 403
      && $admin_detail_unauthorized_status === 403
      && $admin_edit_unauthorized_status === 403
      && $admin_manage_unauthorized_status === 403;
  });

  [$admin_login_form_status, $admin_login_form_body] = http_request($base_url . '?mode=admin_in', $cookie_jar);
  integration_test('administrator login form contains a CSRF token', static function () use ($admin_login_form_status, $admin_login_form_body, $token): bool {
    return $admin_login_form_status === 200
      && str_contains($admin_login_form_body, 'mode=admin_login')
      && str_contains($admin_login_form_body, 'name="token" value="' . $token . '"');
  });

  [$admin_wrong_password_status] = http_request($base_url . '?mode=admin_login', $cookie_jar, [
    'adminpass' => 'wrong-admin-pass', 'token' => $token,
  ]);
  integration_test('administrator login rejects a wrong password', static function () use ($admin_wrong_password_status): bool {
    return $admin_wrong_password_status === 403;
  });

  [$admin_login_status] = http_request($base_url . '?mode=admin_login', $cookie_jar, [
    'adminpass' => 'integration-admin-pass', 'token' => $token,
  ]);
  $admin_session_id = cookie_value($cookie_jar, 'noreita_session');
  $token = $admin_session_id === null ? '' : hash('sha256', $admin_session_id);
  $login_attempt_records_after_success = glob($webroot . '/session/admin-login-*.json') ?: [];
  [$admin_status, $admin_body] = http_request($base_url . '?mode=admin', $cookie_jar);
  [$admin_public_status, $admin_public_body] = http_request($base_url, $cookie_jar);
  integration_test('public pages visibly indicate an active administrator session', static function () use (
    $startup_body, $admin_public_status, $admin_public_body
  ): bool {
    return !str_contains($startup_body, '管理者ログイン中')
      && str_contains($startup_body, 'mode=admin_in')
      && $admin_public_status === 200
      && str_contains($admin_public_body, 'class="admin-session-status"')
      && str_contains($admin_public_body, '管理者ログイン中')
      && str_contains($admin_public_body, 'mode=admin');
  });
  integration_test('administrator login persists and clears prior failures', static function () use (
    $admin_login_status, $admin_status, $admin_body, $login_attempt_records_after_success
  ): bool {
    $admin_css_position = strpos($admin_body, 'css/eda_admin.css');
    $custom_css_position = strpos($admin_body, 'theme/starter/theme.css?v=1.0.0-');
    return $admin_login_status === 302 && $admin_status === 200
      && $login_attempt_records_after_success === []
      && str_contains($admin_body, 'ADMIN MODE')
      && str_contains($admin_body, 'id="eda-theme-color-form"')
      && str_contains($admin_body, 'css/eda_admin.css')
      && str_contains($admin_body, 'id="eda-theme-color-preset"')
      && str_contains($admin_body, 'value="dark">dark</option>')
      && str_contains($admin_body, 'themeColorManager.js')
      && str_contains($admin_body, 'EDA_THEME_COLOR_PRESETS')
      && str_contains($admin_body, 'css/mono/eda.min.css?v=lot.')
      && str_contains($admin_body, 'theme/starter/theme.css?v=1.0.0-')
      && $admin_css_position !== false && $custom_css_position !== false
      && $admin_css_position < $custom_css_position
      && !str_contains($admin_body, 'switchcss.js')
      && !str_contains($admin_body, 'css/reita/eda.min.css')
      && str_contains($admin_body, 'mode=admin_theme_settings')
      && str_contains($admin_body, '基本統計')
      && str_contains($admin_body, '総投稿数')
      && str_contains($admin_body, '画像ディレクトリ:')
      && str_contains($admin_body, 'mode=admin_logout')
      && str_contains($admin_body, 'mode=admin_errorlog')
      && str_contains($admin_body, 'mode=admin_auditlog')
      && str_contains($admin_body, 'mode=admin_temporary_images')
      && str_contains($admin_body, 'mode=admin_manage')
      && str_contains($admin_body, 'value="hide"')
      && str_contains($admin_body, 'value="show"')
      && str_contains($admin_body, 'value="delete"');
  });

  [$admin_errorlog_status, $admin_errorlog_body] = http_request(
    $base_url . '?mode=admin_errorlog&log_status=4xx', $cookie_jar
  );
  integration_test('administrator can view filtered error logs without exposing files directly', static function () use (
    $admin_errorlog_status, $admin_errorlog_body
  ): bool {
    return $admin_errorlog_status === 200
      && str_contains($admin_errorlog_body, '管理者向けエラーログ')
      && str_contains($admin_errorlog_body, 'http-client-error')
      && str_contains($admin_errorlog_body, '403');
  });

  [$admin_auditlog_status, $admin_auditlog_body] = http_request(
    $base_url . '?mode=admin_auditlog', $cookie_jar
  );
  $error_storage = '';
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_file) {
    $error_storage .= (string)file_get_contents($error_file);
  }
  $audit_storage = '';
  foreach (glob($webroot . '/auditlog/audit-*.log') ?: [] as $audit_file) {
    $audit_storage .= (string)file_get_contents($audit_file);
  }
  integration_test('administrator audits use storage independent from HTTP error logs', static function () use (
    $admin_auditlog_status, $admin_auditlog_body, $error_storage, $audit_storage
  ): bool {
    return $admin_auditlog_status === 200
      && str_contains($admin_auditlog_body, '管理操作の監査ログ')
      && str_contains($admin_auditlog_body, 'Administrator action: login')
      && str_contains($audit_storage, '"type":"admin-audit"')
      && str_contains($audit_storage, '"audit_action":"login"')
      && !str_contains($audit_storage, '"type":"http-client-error"')
      && !str_contains($error_storage, '"type":"admin-audit"');
  });

  $theme_colors = [
    'pageBackground' => '#123456', 'pageBackgroundEnd' => '#000000',
    'text' => '#eeeeee', 'link' => '#eeeeee', 'linkVisited' => '#999999', 'linkAction' => '#cc0000',
    'surface' => '#112222', 'border' => '#992222',
    'buttonBorder' => '#111111', 'buttonBorderInset' => '#222222',
    'button' => '#333355', 'buttonText' => '#ffffff',
    'inputBackground' => '#eeeeee', 'inputText' => '#000000',
    'threadBackground' => '#001122', 'threadText' => '#ddffee',
    'noticeBackground' => '#554433', 'replyText' => '#cc88cc',
  ];
  [$theme_save_status] = http_request($base_url . '?mode=admin_theme_settings', $cookie_jar, [
    'operation' => 'save', 'theme_settings' => ['colors' => $theme_colors], 'token' => $token,
  ]);
  $theme_database = new PDO('sqlite:' . $webroot . '/theme/starter/theme_settings.db');
  $stored_theme_colors = (string)$theme_database->query(
    "SELECT value FROM theme_settings WHERE setting_key = 'colors'"
  )->fetchColumn();
  [$theme_render_status, $theme_render_body] = http_request($base_url . '?mode=admin', $cookie_jar);
  [$public_theme_status, $public_theme_body] = http_request($base_url, $cookie_jar);
  [$theme_reset_status] = http_request($base_url . '?mode=admin_theme_settings', $cookie_jar, [
    'operation' => 'reset', 'token' => $token,
  ]);
  $theme_color_rows_after_reset = (int)$theme_database->query('SELECT COUNT(*) FROM theme_settings')->fetchColumn();
  integration_test('administrator saves eda theme colors in the separate theme database', static function () use (
    $theme_save_status, $stored_theme_colors, $theme_render_status, $theme_render_body,
    $public_theme_status, $public_theme_body, $theme_reset_status, $theme_color_rows_after_reset
  ): bool {
    return $theme_save_status === 302
      && str_contains($stored_theme_colors, '"pageBackground":"#123456"')
      && $theme_render_status === 200 && str_contains($theme_render_body, '"pageBackground":"#123456"')
      && $public_theme_status === 200 && str_contains($public_theme_body, '"pageBackground":"#123456"')
      && !str_contains($public_theme_body, 'EDA_THEME_COLOR_PRESETS')
      && $theme_reset_status === 302
      && $theme_color_rows_after_reset === 0;
  });

  [$admin_empty_operation_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'hide', 'token' => $token,
  ]);
  [$admin_invalid_operation_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'invalid', 'token' => $token,
  ]);
  [$admin_missing_post_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'hide', 'delno' => ['999999'], 'token' => $token,
  ]);
  integration_test('administrator bulk operation validates selection and operation', static function () use (
    $admin_empty_operation_status, $admin_invalid_operation_status, $admin_missing_post_status
  ): bool {
    return $admin_empty_operation_status === 400
      && $admin_invalid_operation_status === 400
      && $admin_missing_post_status === 404;
  });

  $share_title = '共有テスト';
  $share_target = 'https://example.com/post/1';
  [$share_form_status, $share_form_body] = http_request(
    $base_url . '?mode=set_share_server&encoded_t=' . rawurlencode($share_title) . '&encoded_u=' . rawurlencode($share_target),
    $cookie_jar
  );
  integration_test('share destination form is rendered through HTTP', static function () use ($share_form_status, $share_form_body, $token): bool {
    return $share_form_status === 200 && str_contains($share_form_body, 'sns_server_radio')
      && str_contains($share_form_body, 'name="token" value="' . $token . '"');
  });

  [$share_status, , $share_redirect] = http_request($base_url, $cookie_jar, [
    'mode' => 'post_share_server', 'sns_server_radio' => 'https://bsky.app',
    'sns_server_direct_input' => '', 'encoded_t' => $share_title, 'encoded_u' => $share_target,
    'token' => $token,
  ]);
  integration_test('share destination redirects with CSRF validation', static function () use ($share_status, $share_redirect, $share_title, $share_target): bool {
    return $share_status === 302
      && $share_redirect === 'https://bsky.app/intent/compose?text=' . rawurlencode($share_title . ' ' . $share_target);
  });

  [$invalid_csrf_status, $invalid_csrf_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'post_share_server', 'sns_server_radio' => 'https://bsky.app',
    'sns_server_direct_input' => '', 'encoded_t' => $share_title, 'encoded_u' => $share_target,
    'token' => 'invalid-token',
  ]);
  $http_error_log_contents = '';
  foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $error_log_file) {
    $http_error_log_contents .= (string)file_get_contents($error_log_file);
  }
  integration_test('invalid CSRF token is rejected and logged through HTTP', static function () use (
    $invalid_csrf_status, $invalid_csrf_body, $http_error_log_contents
  ): bool {
    return $invalid_csrf_status === 403 && str_contains($invalid_csrf_body, 'CSRFトークンが一致しません。')
      && str_contains($http_error_log_contents, '"type":"http-client-error"')
      && str_contains($http_error_log_contents, '"http_status":403');
  });

  $marker = 'integration-' . bin2hex(random_bytes(6));
  $raw_trip_name = "Integration O'Brien#integration-trip";
  $raw_trip_mail = 'integration-mail@example.test#integration-mail-trip';
  [$post_status, $post_body] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => $raw_trip_name, 'mail' => $raw_trip_mail, 'url' => '',
    'sub' => "Integration's subject", 'com' => "結合テスト user's {$marker}", 'pwd' => 'delete-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '999999', 'nsfw' => '0', 'token' => $token,
  ]);

  $db = new PDO('sqlite:' . $webroot . '/reita.db');
  $row = $db->query('SELECT tid, a_name, mail, sub, com FROM board_log ORDER BY tid DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
  integration_test('post stores displayed trips while retaining original name and mail in cookies', static function () use (
    $status, $post_status, $row, $marker, $cookie_jar, $raw_trip_name, $raw_trip_mail
  ): bool {
    return $status === 200 && $post_status === 200 && is_array($row)
      && str_starts_with((string)$row['a_name'], "Integration O'Brien ◆")
      && !str_contains((string)$row['a_name'], '#integration-trip')
      && str_starts_with((string)$row['mail'], 'integration-mail@example.test ◆')
      && !str_contains((string)$row['mail'], '#integration-mail-trip')
      && $row['sub'] === "Integration's subject"
      && $row['com'] === "結合テスト user's {$marker}"
      && urldecode((string)cookie_value($cookie_jar, 'name_c')) === $raw_trip_name
      && urldecode((string)cookie_value($cookie_jar, 'email_c')) === $raw_trip_mail;
  });

  integration_test('new post ignores a forged positive sodane initial value', static function () use ($db, $post_status, $row): bool {
    return $post_status === 200 && (int)$db->query('SELECT sodane FROM board_log WHERE tid = ' . (int)$row['tid'])->fetchColumn() === 0;
  });
  $shared_thread_id = (int)($row['tid'] ?? 0);
  integration_test('zero max_threads rejects list requests without deleting existing posts',
    static function () use ($webroot, $db, $base_url, $cookie_jar): bool {
      $config_path = $webroot . '/config.local.php';
      $saved_config = file_get_contents($config_path);
      $override = require $config_path;
      $override['board']['max_threads'] = 0;
      $before = $db->query('SELECT * FROM board_log ORDER BY tid')->fetchAll(PDO::FETCH_ASSOC);
      if ($before === [] || !is_string($saved_config)) return false;
      try {
        if (file_put_contents($config_path, '<?php return ' . var_export($override, true) . ';') === false) return false;
        [$public_status] = http_request($base_url, $cookie_jar);
        [$debug_status, $debug_body] = http_request($base_url, $cookie_jar, null, '198.51.100.99');
        return $public_status === 500 && $debug_status === 500
          && str_contains($debug_body, 'board.max_threads')
          && $db->query('SELECT * FROM board_log ORDER BY tid')->fetchAll(PDO::FETCH_ASSOC) === $before;
      } finally {
        if (file_put_contents($config_path, $saved_config) === false) {
          throw new RuntimeException('Could not restore max_threads test configuration.');
        }
      }
    });
  $sodane_count = static fn(): int => (int)$db->query('SELECT sodane FROM board_log WHERE tid = ' . $shared_thread_id)->fetchColumn();
  foreach ([
    'GET' => [null, 405],
    'missing token' => [['resto' => (string)$shared_thread_id], 403],
    'wrong token' => [['resto' => (string)$shared_thread_id, 'token' => 'invalid'], 403],
  ] as $case => [$payload, $expected_status]) {
    $before_count = $sodane_count();
    [$reaction_status] = http_request($base_url . '?mode=sodane&resto=' . $shared_thread_id, $cookie_jar, $payload);
    integration_test('sodane rejects ' . $case . ' without incrementing', static function () use (
      $reaction_status, $expected_status, $before_count, $sodane_count
    ): bool {
      return $reaction_status === $expected_status && $sodane_count() === $before_count;
    });
  }
  $before_count = $sodane_count();
  [$reaction_status] = http_request($base_url . '?mode=sodane', $cookie_jar, [
    'resto' => (string)$shared_thread_id, 'token' => $token,
  ]);
  integration_test('sodane accepts a POST with a valid CSRF token', static function () use (
    $reaction_status, $before_count, $sodane_count
  ): bool {
    return $reaction_status === 302 && $sodane_count() === $before_count + 1;
  });
  $reaction_columns = array_values(array_filter($db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1),
    static fn (string $column): bool => $column !== 'tid'));
  $reaction_fixtures = [];
  try {
    foreach (['hidden thread', 'hidden parent reply', 'hidden reply', 'orphan reply', 'public reply'] as $case) {
      $db->exec('INSERT INTO board_log (' . implode(',', $reaction_columns) . ') SELECT '
        . implode(',', $reaction_columns) . ' FROM board_log WHERE tid = ' . $shared_thread_id);
      $id = (int)$db->lastInsertId();
      $reaction_fixtures[$case] = $id;
      $parent = $case === 'hidden thread' ? null : ($case === 'hidden parent reply'
        ? $reaction_fixtures['hidden thread'] : ($case === 'orphan reply' ? 999999 : $shared_thread_id));
      $db->prepare('UPDATE board_log SET thread = ?, parent = ?, invz = ?, sodane = 7 WHERE tid = ?')
        ->execute([$case === 'hidden thread' ? 1 : 0, $parent, in_array($case, ['hidden thread', 'hidden reply'], true) ? 1 : 0, $id]);
    }
    foreach ([false, true] as $ajax) {
      foreach ($reaction_fixtures + ['missing post' => 999999] as $case => $id) {
        $before = $db->query('SELECT tid, sodane FROM board_log ORDER BY tid')->fetchAll(PDO::FETCH_ASSOC);
        [$reaction_status, $reaction_body, , $reaction_headers] = http_request($base_url . '?mode=sodane', $cookie_jar,
          ['resto' => (string)$id, 'token' => $token], '127.0.0.1', 'http://localhost', $ajax);
        $after = $db->query('SELECT tid, sodane FROM board_log ORDER BY tid')->fetchAll(PDO::FETCH_ASSOC);
        integration_test('sodane checks visibility: ' . $case . ($ajax ? ' / Ajax' : ' / POST'),
          static function () use ($before, $after, $reaction_status, $reaction_body, $reaction_headers, $case, $id, $ajax): bool {
            $allowed = $case === 'public reply';
            if ($reaction_status !== ($allowed ? ($ajax ? 200 : 302) : 404)) return false;
            $expected = $before;
            if ($allowed) foreach ($expected as &$record) {
              if ((int)$record['tid'] === $id) $record['sodane'] = (string)((int)$record['sodane'] + 1);
            }
            unset($record);
            if ($after !== $expected) return false;
            if (!$ajax) return true;
            $json = json_decode($reaction_body, true);
            return str_starts_with($reaction_headers['content-type'] ?? '', 'application/json')
              && is_array($json) && ($json['success'] ?? null) === $allowed
              && ($allowed ? isset($json['sodane']) : !isset($json['sodane']));
          });
      }
    }
  } finally {
    foreach ($reaction_fixtures as $id) $db->prepare('DELETE FROM board_log WHERE tid = ?')->execute([$id]);
  }
  [$shared_thread_status, $shared_thread_body] = http_request(
    $base_url . '?resno=' . $shared_thread_id, $cookie_jar
  );
  [$legacy_thread_status, $legacy_thread_body] = http_request(
    $base_url . '?mode=res&res=' . $shared_thread_id, $cookie_jar
  );
  integration_test('thread links use the shared format and accept legacy URLs', static function () use (
    $shared_thread_status, $shared_thread_body, $legacy_thread_status, $legacy_thread_body, $marker
  ): bool {
    return $shared_thread_status === 200 && $legacy_thread_status === 200
      && str_contains($shared_thread_body, $marker)
      && str_contains($legacy_thread_body, $marker);
  });

  $reply_url_original_config = (string)file_get_contents($webroot . '/config.local.php');
  $db->exec('INSERT INTO board_log (' . implode(',', $reaction_columns) . ') SELECT '
    . implode(',', $reaction_columns) . ' FROM board_log WHERE tid = ' . $shared_thread_id);
  $reply_url_id = (int)$db->lastInsertId();
  $reply_url_marker = '返信URL検証-' . bin2hex(random_bytes(6));
  $subject_escape_probes = [
    $shared_thread_id => '<親&"あいうえ',
    $reply_url_id => '>返&"かきくけ',
  ];
  $subject_escape_originals = $db->query('SELECT tid, sub FROM board_log WHERE tid IN ('
    . $shared_thread_id . ', ' . $reply_url_id . ')')->fetchAll(PDO::FETCH_KEY_PAIR);
  $subject_escape_update = $db->prepare('UPDATE board_log SET sub=? WHERE tid=?');
  $db->prepare('UPDATE board_log SET thread=0, parent=?, comid=?, invz=0, com=? WHERE tid=?')
    ->execute([$shared_thread_id, $reply_url_id, $reply_url_marker, $reply_url_id]);
  foreach ($subject_escape_probes as $id => $subject) {
    $subject_escape_update->execute([$subject, $id]);
  }
  try {
    foreach (['eda', 'monoreita'] as $reply_url_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $reply_url_theme . "'],", $reply_url_original_config));
      integration_test('public board locale, preference and posting rejection: ' . $reply_url_theme,
        static function () use ($root, $base_url, $shared_thread_id, $reply_url_marker, $reply_url_theme): bool {
          $jar = $root . '/locale-' . $reply_url_theme . '-cookies.txt';
          $thread_url = $base_url . '?resno=' . $shared_thread_id;
          [$status, $body, , $headers] = http_request(
            $base_url, $jar, accept_language: 'ja;q=0.2, zh-CN;q=0.9, zh-TW;q=0.1'
          );
          if ($status !== 200 || !str_contains($body, '<html lang="zh-Hans"')
            || !str_contains($body, '>应用</button>')
            || !str_contains($headers['cache-control'] ?? '', 'private')) return false;
          [$status, $body] = http_request($thread_url, $jar, accept_language: 'zh-TW');
          if ($status !== 200 || !str_contains($body, '<html lang="zh-Hant"')
            || !str_contains($body, $reply_url_marker)) return false;
          [$status, $body] = http_request($base_url . '?mode=piccom', $jar, accept_language: 'en-US');
          if ($status !== 200 || !str_contains($body, '<html lang="en"')
            || !str_contains($body, '>Post form</h2>')) return false;
          $sid = cookie_value($jar, 'noreita_session');
          if ($sid === null) return false;
          $selection = ['mode' => 'select_locale', 'return_thread' => $shared_thread_id, 'token' => hash('sha256', $sid)];
          [$status] = http_request($base_url, $jar, $selection + ['locale' => 'zh-Hant'], origin: 'http://foreign.invalid');
          if ($status !== 403 || cookie_value($jar, 'noreita_locale') !== null) return false;
          [$status] = http_request($base_url, $jar, $selection + ['locale' => '../config.php']);
          if ($status !== 303 || cookie_value($jar, 'noreita_locale') !== null) return false;
          [$status, $body] = http_request($base_url, $jar, accept_language: 'fr, en;q=0');
          if ($status !== 200 || !str_contains($body, '<html lang="ja"')) return false;
          [$status, , $redirect] = http_request($base_url, $jar, $selection + ['locale' => 'en']);
          if ($status !== 303 || !str_ends_with($redirect, '/index.php?resno=' . $shared_thread_id)) return false;
          [$status, $body] = http_request($thread_url, $jar, accept_language: 'ja');
          if ($status !== 200 || !str_contains($body, '<html lang="en"')
            || !str_contains($body, $reply_url_marker)) return false;
          foreach (['ko' => '카탈로그', 'es' => 'Catálogo', 'pt' => 'Catálogo'] as $locale => $label) {
            http_request($base_url, $jar, $selection + ['locale' => $locale]);
            [$status, $body] = http_request($base_url . '?mode=catalog', $jar);
            if ($status !== 200 || !str_contains($body, '<html lang="' . $locale . '"') || !str_contains(html_entity_decode($body), '<p>' . $label . '</p>')) return false;
            [$status, $body] = http_request($base_url . '?mode=search&target=all&search=%22%3Cx', $jar);
            if ($status !== 200 || !str_contains($body, '<html lang="' . $locale . '"') || !str_contains($body, '&quot;&lt;x')) return false;
            [$status, $body] = http_request($base_url, $jar, ['mode' => 'paint', 'tools' => 'neo', 'picw' => '320', 'pich' => '330']);
            if ($status !== 200 || !str_contains($body, '<html lang="' . $locale . '"') || !str_contains($body, trim((new BoardTranslation($locale))->paintHelp()))) return false;
            $names = require dirname(__DIR__) . '/noreita/lang/palettes/' . $locale . '.php';
            $ui = require dirname(__DIR__) . '/noreita/lang/ui/' . $locale . '.php';
            [$status, $body] = http_request($base_url, $jar, ['mode' => 'paint', 'tools' => 'neo', 'palettes' => 'p_munsellHVC.txt', 'picw' => '320', 'pich' => '330']);
            if ($status !== 200 || !str_contains($body, '<option>2.5R(' . $names['赤'] . ')</option>')
              || preg_match('/window\.paletteMessages = (\{.*?\});Palettes/s', $body, $palette_match) !== 1
              || json_decode($palette_match[1], true)['palette_delete_confirm'] !== $ui['palette_delete_confirm']) return false;
            [$status, $body] = http_request($base_url . '?mode=saveimage&tool=neo', $jar, ['header' => 'stime=1'], accept_language: 'ja');
            $errors = require dirname(__DIR__) . '/noreita/lang/errors/' . $locale . '.php';
            if ($status !== 400 || $body !== "error\n" . $errors['error.paint_save.failed']) return false;
          }
          http_request($base_url, $jar, $selection + ['locale' => 'zh-Hans']);
          [$status, $body] = http_request($base_url, $jar, ['mode' => 'reply', 'resto' => $shared_thread_id]);
          return $status === 403 && str_contains($body, '<html lang="zh-Hans"')
            && str_contains($body, 'CSRF 令牌不匹配。')
            && !str_contains($body, 'CSRF token mismatch.');
        });
      integration_test('administration shares the public locale without bypassing authorization: ' . $reply_url_theme,
        static function () use ($root, $base_url, $shared_thread_id, $reply_url_theme): bool {
          $jar = $root . '/admin-locale-' . $reply_url_theme . '-cookies.txt';
          $login_url = $base_url . '?mode=admin_in';
          [$status, $body] = http_request($login_url, $jar, accept_language: 'zh-TW');
          if ($status !== 200 || !str_contains($body, '<html lang="zh-Hant"')
            || !str_contains($body, 'name="return_admin" value="admin_in"')
            || !str_contains($body, '>套用</button>')) return false;
          $sid = cookie_value($jar, 'noreita_session');
          if ($sid === null) return false;
          $token = hash('sha256', $sid);
          [$status, , $redirect] = http_request($base_url, $jar, [
            'mode' => 'select_locale', 'return_admin' => 'admin_in', 'locale' => 'zh-Hans', 'token' => $token,
          ]);
          if ($status !== 303 || !str_ends_with($redirect, '?mode=admin_in')) return false;
          [$status, $body, , $headers] = http_request($base_url . '?mode=admin', $jar, accept_language: 'en');
          if ($status !== 403 || !str_contains($body, '<html lang="zh-Hans"')
            || !str_contains($body, '请先以管理员身份登录。')
            || !str_contains($headers['cache-control'] ?? '', 'no-store')) return false;
          [$status, $body] = http_request($base_url . '?mode=admin_login', $jar, [
            'adminpass' => 'wrong-password', 'token' => $token,
          ]);
          if ($status !== 403 || !str_contains($body, '管理员密码不正确。')) return false;
          [$status, $body] = http_request($base_url . '?mode=admin_login', $jar, [
            'adminpass' => 'integration-admin-pass', 'token' => 'invalid',
          ]);
          if ($status !== 403 || !str_contains($body, 'CSRF 令牌不匹配。')) return false;
          [$status] = http_request($base_url . '?mode=admin_login', $jar, [
            'adminpass' => 'integration-admin-pass', 'token' => $token,
          ]);
          if ($status !== 302) return false;
          $post_query = '?mode=admin_post&id=' . $shared_thread_id;
          foreach (['admin', 'admin_config', 'admin_errorlog', 'admin_auditlog', 'admin_temporary_images',
            'admin_post&id=' . $shared_thread_id, 'admin_edit&id=' . $shared_thread_id] as $route) {
            [$status, $body, , $headers] = http_request($base_url . '?mode=' . $route, $jar, accept_language: 'en');
            if ($status !== 200 || !str_contains($body, '<html lang="zh-Hans"')
              || !str_contains($body, '>应用</button>')
              || !str_contains($headers['cache-control'] ?? '', 'no-store')) {
              throw new RuntimeException('Wrong locale, cache policy, or missing picker for ' . $route);
            }
          }
          $sid = cookie_value($jar, 'noreita_session');
          if ($sid === null) return false;
          [$status, , $redirect] = http_request($base_url, $jar, [
            'mode' => 'select_locale', 'return_admin' => 'admin_post', 'return_thread' => $shared_thread_id,
            'locale' => 'en', 'token' => hash('sha256', $sid),
          ]);
          if ($status !== 303 || !str_ends_with($redirect, $post_query)) return false;
          [$status, $body] = http_request($base_url, $jar, accept_language: 'ja');
          return $status === 200 && str_contains($body, '<html lang="en"')
            && str_contains($body, '>Apply</button>');
        });
      integration_test('thread reply profile URLs allow only valid HTTP and HTTPS links: ' . $reply_url_theme,
        static function () use ($db, $base_url, $cookie_jar, $shared_thread_id, $reply_url_id, $reply_url_marker): bool {
          foreach ([
            ['javascript:alert(1)', false],
            ['ftp://reply-profile.example.test/file', false],
            ['https://', false],
            ['http://reply-profile.example.test/member?a=1&b=2', true],
            ['https://reply-profile.example.test/member?a=1&b=%22text%22', true],
          ] as [$url, $allowed]) {
            $db->prepare('UPDATE board_log SET a_url=? WHERE tid=?')->execute([$url, $reply_url_id]);
            [$status, $body] = http_request($base_url . '?resno=' . $shared_thread_id, $cookie_jar);
            if ($status !== 200 || !str_contains($body, $reply_url_marker)) return false;
            preg_match_all('/\bhref="([^"]*)"/', $body, $matches);
            $links = array_map(static fn (string $link): string => html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $matches[1]);
            if (in_array($url, $links, true) !== $allowed) {
              throw new RuntimeException('Unexpected reply link for ' . $url);
            }
            if ($db->query('SELECT a_url FROM board_log WHERE tid=' . $reply_url_id)->fetchColumn() !== $url) {
              throw new RuntimeException('Displaying a reply changed its stored URL.');
            }
          }
          return true;
        });
      [$subject_escape_status, $subject_escape_body] = http_request($base_url . '?mode=admin', $cookie_jar);
      integration_test('administration list escapes truncated parent and reply subjects: ' . $reply_url_theme,
        static function () use ($subject_escape_status, $subject_escape_body, $subject_escape_probes): bool {
          if ($subject_escape_status !== 200) return false;
          foreach ($subject_escape_probes as $subject) {
            $truncated = mb_substr($subject, 0, 6);
            $escaped = htmlspecialchars($truncated, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if (preg_match('/<td>\s*' . preg_quote($escaped, '/') . '\s*<\/td>/', $subject_escape_body) !== 1
              || str_contains($subject_escape_body, $truncated)) {
              return false;
            }
          }
          return true;
        });
    }
  } finally {
    foreach ($subject_escape_originals as $id => $subject) {
      $subject_escape_update->execute([$subject, $id]);
    }
    $db->prepare('DELETE FROM board_log WHERE tid=?')->execute([$reply_url_id]);
    file_put_contents($webroot . '/config.local.php', $reply_url_original_config);
  }

  $api_url = substr($base_url, 0, -strlen('index.php')) . 'api.php';
  [$api_threads_status, $api_threads_body, , $api_threads_headers] = http_request(
    $api_url . '?mode=threads&per_page=1', $cookie_jar
  );
  [$api_thread_status, $api_thread_body] = http_request(
    $api_url . '?mode=thread&id=' . $shared_thread_id, $cookie_jar
  );
  [$api_search_status, $api_search_body] = http_request(
    $api_url . '?mode=search&q=' . rawurlencode($marker), $cookie_jar
  );
  integration_test('public JSON API exposes visible posts without private fields', static function () use (
    $api_threads_status, $api_threads_body, $api_threads_headers, $api_thread_status, $api_thread_body,
    $api_search_status, $api_search_body, $shared_thread_id, $marker
  ): bool {
    $threads = json_decode($api_threads_body, true);
    $thread = json_decode($api_thread_body, true);
    $search = json_decode($api_search_body, true);
    $item = is_array($threads) ? ($threads['items'][0] ?? null) : null;
    return $api_threads_status === 200 && $api_thread_status === 200 && $api_search_status === 200
      && ($api_threads_headers['content-type'] ?? '') === 'application/json; charset=UTF-8'
      && is_array($item) && (int)($item['id'] ?? 0) > 0
      && !array_key_exists('pwd', $item) && !array_key_exists('host', $item) && !array_key_exists('id_code', $item)
      && is_array($thread) && (int)($thread['thread']['id'] ?? 0) === $shared_thread_id
      && is_array($search) && str_contains(json_encode($search, JSON_UNESCAPED_UNICODE) ?: '', $marker);
  });

  foreach (['q' => 'a', 'search' => 'あ'] as $parameter => $character) {
    foreach ([100, 101] as $length) {
      $query = str_repeat($character, $length);
      [$status, $body, , $headers] = http_request(
        $api_url . '?' . http_build_query(['mode' => 'search', $parameter => $query]), $cookie_jar
      );
      integration_test("public API search validates {$parameter} at {$length} characters", static function () use (
        $status, $body, $headers, $query, $length
      ): bool {
        $response = json_decode($body, true);
        if (($headers['content-type'] ?? '') !== 'application/json; charset=UTF-8' || !is_array($response)) return false;
        return $length === 100
          ? $status === 200 && ($response['criteria']['query'] ?? '') === $query
          : $status === 400 && ($response['error']['code'] ?? '') === 'invalid_request'
            && ($response['error']['message'] ?? '') === 'Search query must not exceed 100 characters.';
      });
    }
  }

  $search_term = "user's {$marker}";
  [$search_status, $search_body] = http_request($base_url . '?mode=search&tag=tag&search=' . rawurlencode($search_term), $cookie_jar);
  integration_test('search finds the posted comment', static function () use ($search_status, $search_body, $marker): bool {
    return $search_status === 200 && str_contains($search_body, $marker) && str_contains($search_body, '1件');
  });

  [$public_search_status, $public_search_body] = http_request(
    $base_url . '?mode=search&target=all&match=partial&post_type=thread&image=any&nsfw=safe&sort=newest&search=' . rawurlencode($marker),
    $cookie_jar
  );
  [$empty_public_search_status, $empty_public_search_body] = http_request(
    $base_url . '?mode=search&target=all&search=', $cookie_jar
  );
  [$long_public_search_status] = http_request(
    $base_url . '?mode=search&target=all&search=' . str_repeat('a', 101), $cookie_jar
  );
  integration_test('public search filters targets and returns no rows for an empty query', static function () use (
    $public_search_status, $public_search_body, $empty_public_search_status, $empty_public_search_body,
    $long_public_search_status, $marker
  ): bool {
    return $public_search_status === 200
      && $empty_public_search_status === 200
      && str_contains($empty_public_search_body, '0件')
      && !str_contains($empty_public_search_body, $marker)
      && $long_public_search_status === 400
      && str_contains($public_search_body, '検索結果 - すべて')
      && str_contains($public_search_body, $marker)
      && str_contains($public_search_body, 'name="post_type"')
      && str_contains($public_search_body, 'value="thread" selected');
  });

  $post_id = (int)($row['tid'] ?? 0);
  $admin_password_probe_cookie_jar = $root . '/admin-password-probe-cookies.txt';
  http_request($base_url . '?mode=pictmp', $admin_password_probe_cookie_jar);
  $admin_password_probe_session_id = cookie_value($admin_password_probe_cookie_jar, 'noreita_session');
  $admin_password_probe_token = $admin_password_probe_session_id === null
    ? '' : hash('sha256', $admin_password_probe_session_id);
  [$admin_password_edit_status] = http_request($base_url . '?mode=editexec', $admin_password_probe_cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$post_id, 'name' => 'Password probe', 'mail' => '', 'url' => '',
    'sub' => 'Admin password probe', 'com' => "管理パスワード試行 {$marker}", 'pwd' => 'integration-admin-pass',
    'sodane' => '0', 'token' => $admin_password_probe_token,
  ]);
  [$forged_admin_edit_status] = http_request($base_url . '?mode=editexec', $admin_password_probe_cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$post_id, 'name' => 'Forged administrator', 'mail' => '', 'url' => '',
    'sub' => 'Forged administrator edit', 'com' => "管理者編集フラグの偽装 {$marker}", 'pwd' => 'integration-admin-pass',
    'sodane' => '0', 'admin_edit' => '1', 'token' => $admin_password_probe_token,
  ]);
  [$admin_password_delete_status] = http_request($base_url . '?mode=del', $admin_password_probe_cookie_jar, [
    'mode' => 'del', 'delno' => (string)$post_id, 'pwd' => 'integration-admin-pass',
  ]);
  [$admin_password_post_status] = http_request($base_url . '?mode=regist', $admin_password_probe_cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => '管理人', 'mail' => '', 'url' => '',
    'sub' => 'Admin password post probe', 'com' => '管理パスワードでも https://example.com は許可されません',
    'pwd' => 'integration-admin-pass', 'invz' => '0', 'img_w' => '0', 'img_h' => '0',
    'sodane' => '0', 'nsfw' => '0', 'token' => $admin_password_probe_token,
  ]);
  $admin_password_post = $db->query(
    "SELECT tid, a_name, admins FROM board_log WHERE sub = 'Admin password post probe' ORDER BY tid DESC LIMIT 1"
  )->fetch(PDO::FETCH_ASSOC);
  if (is_array($admin_password_post)) {
    $db->exec('DELETE FROM board_log WHERE tid = ' . (int)$admin_password_post['tid']);
  }
  $after_admin_password_probes = $db->query(
    'SELECT sub, com FROM board_log WHERE tid = ' . $post_id
  )->fetch(PDO::FETCH_ASSOC);
  integration_test('general posting, edit, and delete never accept the administrator password', static function () use (
    $admin_password_edit_status, $forged_admin_edit_status, $admin_password_delete_status,
    $admin_password_post_status, $admin_password_post, $after_admin_password_probes, $marker
  ): bool {
    return $admin_password_edit_status === 403
      && $forged_admin_edit_status === 403
      && $admin_password_delete_status === 403
      && $admin_password_post_status === 200
      && is_array($admin_password_post)
      && $admin_password_post['a_name'] === '管理人(ではない)'
      && (int)$admin_password_post['admins'] === 0
      && is_array($after_admin_password_probes)
      && $after_admin_password_probes['sub'] === "Integration's subject"
      && $after_admin_password_probes['com'] === "結合テスト user's {$marker}";
  });
  [$owner_edit_form_status, $owner_edit_form_body] = http_request($base_url . '?mode=edit', $cookie_jar, [
    'mode' => 'edit', 'delno' => (string)$post_id, 'pwd' => 'delete-pass',
  ]);
  preg_match('/<input[^>]+name="name"[^>]+value="([^"]*)"/i', $owner_edit_form_body, $owner_name_match);
  preg_match('/<input[^>]+name="mail"[^>]+value="([^"]*)"/i', $owner_edit_form_body, $owner_mail_match);
  integration_test('owner edit form restores the pre-trip name and mail', static function () use (
    $owner_edit_form_status, $owner_name_match, $owner_mail_match, $raw_trip_name, $raw_trip_mail
  ): bool {
    return $owner_edit_form_status === 200
      && html_entity_decode((string)($owner_name_match[1] ?? ''), ENT_QUOTES, 'UTF-8') === $raw_trip_name
      && html_entity_decode((string)($owner_mail_match[1] ?? ''), ENT_QUOTES, 'UTF-8') === $raw_trip_mail;
  });
  [$trip_edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$post_id, 'name' => $raw_trip_name, 'mail' => $raw_trip_mail, 'url' => '',
    'sub' => "Integration's subject", 'com' => "結合テスト user's {$marker}", 'pwd' => 'delete-pass',
    'edit_image_state' => edit_image_state($owner_edit_form_body),
    'sodane' => '0', 'token' => $token,
  ]);
  $trip_after_edit = $db->query(
    'SELECT a_name, mail FROM board_log WHERE tid = ' . $post_id
  )->fetch(PDO::FETCH_ASSOC);
  integration_test('owner edit converts retained raw name and mail back to displayed trips', static function () use (
    $trip_edit_status, $trip_after_edit, $cookie_jar, $raw_trip_name, $raw_trip_mail
  ): bool {
    return $trip_edit_status === 200 && is_array($trip_after_edit)
      && str_starts_with((string)$trip_after_edit['a_name'], "Integration O'Brien ◆")
      && !str_contains((string)$trip_after_edit['a_name'], '#integration-trip')
      && str_starts_with((string)$trip_after_edit['mail'], 'integration-mail@example.test ◆')
      && !str_contains((string)$trip_after_edit['mail'], '#integration-mail-trip')
      && urldecode((string)cookie_value($cookie_jar, 'name_c')) === $raw_trip_name
      && urldecode((string)cookie_value($cookie_jar, 'email_c')) === $raw_trip_mail;
  });
  [$admin_manage_csrf_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'hide', 'delno' => [(string)$post_id], 'token' => 'invalid-token',
  ]);
  $after_invalid_admin_csrf = (int)$db->query('SELECT invz FROM board_log WHERE tid = ' . $post_id)->fetchColumn();
  integration_test('administrator post management rejects an invalid CSRF token', static function () use (
    $admin_manage_csrf_status, $after_invalid_admin_csrf
  ): bool {
    return $admin_manage_csrf_status === 403 && $after_invalid_admin_csrf === 0;
  });

  [$admin_detail_status, $admin_detail_body] = http_request(
    $base_url . '?mode=admin_post&id=' . $post_id, $cookie_jar
  );
  [$admin_detail_invalid_status] = http_request($base_url . '?mode=admin_post&id=invalid', $cookie_jar);
  [$admin_detail_missing_status] = http_request($base_url . '?mode=admin_post&id=999999', $cookie_jar);
  [$admin_detail_edit_status, $admin_detail_edit_body] = http_request(
    $base_url . '?mode=admin_edit&id=' . $post_id, $cookie_jar
  );
  integration_test('administrator can inspect a post detail', static function () use (
    $admin_detail_status, $admin_detail_body, $admin_detail_invalid_status,
    $admin_detail_missing_status, $post_id, $marker
  ): bool {
    return $admin_detail_status === 200
      && str_contains($admin_detail_body, '投稿詳細 No.' . $post_id)
      && str_contains($admin_detail_body, $marker)
      && str_contains($admin_detail_body, 'mode=admin_edit')
      && str_contains($admin_detail_body, 'name="operation" value="hide"')
      && $admin_detail_invalid_status === 400
      && $admin_detail_missing_status === 404;
  });
  integration_test('administrator can open the edit form from a post detail', static function () use (
    $admin_detail_edit_status, $admin_detail_edit_body
  ): bool {
    return $admin_detail_edit_status === 200
      && str_contains($admin_detail_edit_body, 'mode=editexec')
      && str_contains($admin_detail_edit_body, 'name="e_no"')
      && str_contains($admin_detail_edit_body, 'name="admin_edit" value="1"')
      && str_contains($admin_detail_edit_body, '管理者セッションで認証済み');
  });

  $admin_cache_original_config = (string)file_get_contents($webroot . '/config.local.php');
  try {
    foreach (['eda', 'monoreita'] as $admin_cache_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $admin_cache_theme . "'],", $admin_cache_original_config));
      integration_test('administrator responses prohibit caching after CSRF token generation: ' . $admin_cache_theme,
        static function () use ($base_url, $cookie_jar, $root, $post_id, $admin_cache_theme): bool {
          $guest_cookies = $root . '/admin-cache-guest-' . $admin_cache_theme . '.txt';
          foreach ([
            ['admin', $cookie_jar, null, 200],
            ['admin_config', $cookie_jar, null, 200],
            ['admin_post&id=' . $post_id, $cookie_jar, null, 200],
            ['admin_edit&id=' . $post_id, $cookie_jar, null, 200],
            ['admin_errorlog', $cookie_jar, null, 200],
            ['admin_auditlog', $cookie_jar, null, 200],
            ['admin_temporary_images', $cookie_jar, null, 200],
            ['admin_in', $guest_cookies, null, 200],
            ['admin_config', $guest_cookies, null, 403],
            ['admin_config_save', $cookie_jar, ['token' => 'invalid-token'], 403],
          ] as [$route, $cookies, $post, $expected_status]) {
            [$status, $body, , $headers] = http_request($base_url . '?mode=' . $route, $cookies, $post);
            $directives = array_map('trim', explode(',', strtolower((string)($headers['cache-control'] ?? ''))));
            if ($status !== $expected_status || !in_array('no-store', $directives, true)
              || !in_array('private', $directives, true)
              || strtolower((string)($headers['pragma'] ?? '')) !== 'no-cache') {
              throw new RuntimeException('Missing cache protection on ' . $route . ' (HTTP ' . $status . ').');
            }
            if ($route === 'admin_config' && $expected_status === 200
              && !str_contains($body, 'integration-admin-pass')) {
              throw new RuntimeException('Administrator configuration was not rendered.');
            }
          }
          return true;
        });
    }
  } finally {
    file_put_contents($webroot . '/config.local.php', $admin_cache_original_config);
  }

  $password_hash_before_edit = (string)$db->query('SELECT pwd FROM board_log WHERE tid = ' . $post_id)->fetchColumn();
  [$rejected_edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$post_id, 'name' => 'Attacker', 'mail' => '', 'url' => '',
    'sub' => 'Unauthorized edit', 'com' => "不正な編集 {$marker}", 'pwd' => 'wrong-pass',
    'sodane' => '0', 'token' => $token,
  ]);
  $after_rejected_edit = $db->query('SELECT sub, com, pwd FROM board_log WHERE tid = ' . $post_id)->fetch(PDO::FETCH_ASSOC);
  integration_test('edit rejects an invalid password without changing the post', static function () use ($rejected_edit_status, $after_rejected_edit, $password_hash_before_edit): bool {
    return $rejected_edit_status === 403 && is_array($after_rejected_edit)
      && $after_rejected_edit['sub'] === "Integration's subject"
      && $after_rejected_edit['pwd'] === $password_hash_before_edit;
  });

  [$edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$post_id, 'name' => "Edited O'Brien", 'mail' => '', 'url' => '',
    'sub' => "Edited user's subject", 'com' => "編集後 user's 結合テスト {$marker}", 'pwd' => 'delete-pass',
    'edit_image_state' => edit_image_state($owner_edit_form_body),
    'sodane' => '0', 'token' => $token,
  ]);
  $edited = $db->query('SELECT sub, com, pwd FROM board_log WHERE tid = ' . $post_id)->fetch(PDO::FETCH_ASSOC);
  integration_test('authorized edit is validated and stored through HTTP', static function () use ($edit_status, $edited, $marker, $password_hash_before_edit): bool {
    return $edit_status === 200 && is_array($edited) && $edited['sub'] === "Edited user's subject"
      && $edited['com'] === "編集後 user's 結合テスト {$marker}"
      && $edited['pwd'] === $password_hash_before_edit;
  });

  [$admin_edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$post_id, 'name' => 'Administrator', 'mail' => '', 'url' => '',
    'sub' => "Administrator's edit", 'com' => "管理者編集 user's {$marker}", 'pwd' => 'wrong-and-ignored',
    'edit_image_state' => edit_image_state($admin_detail_edit_body),
    'sodane' => '0', 'admin_edit' => '1', 'token' => $token,
  ]);
  $admin_edited = $db->query('SELECT sub, com, pwd FROM board_log WHERE tid = ' . $post_id)->fetch(PDO::FETCH_ASSOC);
  integration_test('administrator can edit without replacing the post password', static function () use ($admin_edit_status, $admin_edited, $marker, $password_hash_before_edit): bool {
    return $admin_edit_status === 200 && is_array($admin_edited)
      && $admin_edited['sub'] === "Administrator's edit"
      && $admin_edited['com'] === "管理者編集 user's {$marker}"
      && $admin_edited['pwd'] === $password_hash_before_edit;
  });

  $count_before_rejections = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
  [$ng_status, $ng_body] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'NG test', 'mail' => '', 'url' => '',
    'sub' => 'NG subject', 'com' => '著作権の侵害を含む本文です', 'pwd' => 'ng-pass',
    'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ], accept_language: 'en');
  $count_after_ng = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
  integration_test('NG word is rejected through HTTP', static function () use ($ng_status, $ng_body, $count_before_rejections, $count_after_ng): bool {
    return $ng_status === 400 && $count_after_ng === $count_before_rejections
      && str_contains($ng_body, 'Invalid characters');
  });

  [$blocked_status, $blocked_body] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'Blocked host', 'mail' => '', 'url' => '',
    'sub' => 'Blocked subject', 'com' => '拒否ホストからの本文です', 'pwd' => 'blocked-pass',
    'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ], '198.51.100.0', accept_language: 'en');
  $count_after_blocked = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
  integration_test('blocked host is rejected through HTTP', static function () use ($blocked_status, $blocked_body, $count_before_rejections, $count_after_blocked): bool {
    return $blocked_status === 403 && $count_after_blocked === $count_before_rejections
      && str_contains($blocked_body, 'host is blocked');
  });

  [$duplicate_status, $duplicate_body] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'Duplicate test', 'mail' => '', 'url' => '',
    'sub' => "Administrator's edit", 'com' => "管理者編集 user's {$marker}", 'pwd' => 'duplicate-pass',
    'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ], accept_language: 'en');
  $count_after_duplicate = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
  integration_test('duplicate post is rejected through HTTP', static function () use ($duplicate_status, $duplicate_body, $count_before_rejections, $count_after_duplicate): bool {
    return $duplicate_status === 409 && $count_after_duplicate === $count_before_rejections
      && str_contains($duplicate_body, 'Duplicate post');
  });

  $image_base = 'image-' . bin2hex(random_bytes(6));
  $image_name = $image_base . '.png';
  $image_alt = '投稿時の画像説明';
  $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
  if ($png === false) throw new RuntimeException('Could not decode integration PNG');
  // 投稿画面を開いた後に親が非表示になった場合も、保存時に拒否する。
  $db->exec('INSERT INTO board_log (thread, age, tree, invz, com, sub) VALUES (1, 0, 123, 1, \'hidden parent\', \'hidden parent\')');
  $hidden_reply_parent = (int)$db->lastInsertId();
  $hidden_reply_before = $db->query('SELECT * FROM board_log WHERE tid = ' . $hidden_reply_parent)->fetch(PDO::FETCH_ASSOC);
  $hidden_reply_base = 'hidden-reply-' . bin2hex(random_bytes(6));
  $hidden_reply_files = ['png' => $png, 'pch' => 'NEO animation', 'psd' => 'work data',
    'dat' => "127.0.0.1\tlocalhost\tagent\t.png\t" . cookie_value($cookie_jar, 'usercode') . "\trep\t100\t160\t0\tneo"];
  foreach ($hidden_reply_files as $extension => $content) {
    file_put_contents($webroot . '/tmp/' . $hidden_reply_base . '.' . $extension, $content);
  }
  try {
    foreach (['text', 'upload', 'drawing'] as $kind) {
      $before_count = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
      $before_files = [];
      foreach (glob($webroot . '/img/*') ?: [] as $path) if (is_file($path)) $before_files[$path] = hash_file('sha256', $path);
      $fields = ['mode' => 'reply', 'send' => '1', 'resto' => (string)$hidden_reply_parent,
        'name' => 'Hidden reply test', 'mail' => '', 'url' => '', 'sub' => 'hidden reply ' . $kind,
        'com' => 'Reply must be rejected: ' . $kind, 'pwd' => 'reply-pass',
        'invz' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token];
      if ($kind === 'upload') $fields['image_upload'] = new CURLFile($webroot . '/tmp/' . $hidden_reply_base . '.png', 'image/png', 'reply.png');
      if ($kind === 'drawing') {
        $fields['picfile'] = $hidden_reply_base . '.png';
        $fields['ctype'] = 'new';
      }
      [$status] = http_request($base_url . '?mode=reply', $cookie_jar, $fields);
      $after_files = [];
      foreach (glob($webroot . '/img/*') ?: [] as $path) if (is_file($path)) $after_files[$path] = hash_file('sha256', $path);
      integration_test('hidden parent rejects reply without changing posts or files: ' . $kind,
        static function () use ($status, $db, $before_count, $hidden_reply_parent, $hidden_reply_before,
          $before_files, $after_files, $hidden_reply_files, $webroot, $hidden_reply_base): bool {
          if ($status !== 404 || $before_files !== $after_files
            || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== $before_count
            || $db->query('SELECT * FROM board_log WHERE tid = ' . $hidden_reply_parent)->fetch(PDO::FETCH_ASSOC) !== $hidden_reply_before) return false;
          foreach ($hidden_reply_files as $extension => $content) {
            if (@file_get_contents($webroot . '/tmp/' . $hidden_reply_base . '.' . $extension) !== $content) return false;
          }
          return true;
        });
    }
  } finally {
    $db->prepare('DELETE FROM board_log WHERE tid = ? OR parent = ?')->execute([$hidden_reply_parent, $hidden_reply_parent]);
    foreach (array_keys($hidden_reply_files) as $extension) {
      $path = $webroot . '/tmp/' . $hidden_reply_base . '.' . $extension;
      if (is_file($path)) unlink($path);
    }
  }

  $expiry_original_config = (string)file_get_contents($webroot . '/config.local.php');
  $expiry_settings = require $webroot . '/config.local.php';
  $expiry_settings['board']['elapsed_reply_days'] = 1;
  $expiry_settings['site']['timezone'] = 'Asia/Tokyo';
  $expiry_config = "<?php\nreturn " . var_export($expiry_settings, true) . ";\n";
  file_put_contents($webroot . '/config.local.php', $expiry_config);
  $db->exec('INSERT INTO board_log (' . implode(',', $reaction_columns) . ') SELECT '
    . implode(',', $reaction_columns) . ' FROM board_log WHERE tid=' . $shared_thread_id);
  $expiry_parent = (int)$db->lastInsertId();
  $db->prepare("UPDATE board_log SET created=datetime('now', 'localtime', '-2 days'), modified=datetime('now', 'localtime'), invz=0 WHERE tid=?")
    ->execute([$expiry_parent]);
  $expiry_base = 'expired-reply-' . bin2hex(random_bytes(6));
  $expiry_public_before = glob($webroot . '/img/*') ?: [];
  $expiry_guest_jar = $root . '/expiry-guest-cookies.txt';
  [, $expiry_guest_form] = http_request($base_url . '?mode=admin_in', $expiry_guest_jar);
  preg_match('/name="token" value="([^"]+)"/', $expiry_guest_form, $expiry_token_match);
  try {
    foreach (['eda', 'monoreita'] as $deadline_theme) {
      foreach ([['Asia/Tokyo', 16, true], ['Pacific/Honolulu', 25, false]] as [$timezone, $hours, $allowed]) {
        $deadline_settings = $expiry_settings;
        $deadline_settings['paths']['theme'] = $deadline_theme;
        $deadline_settings['site']['timezone'] = $timezone;
        file_put_contents($webroot . '/config.local.php', "<?php\nreturn " . var_export($deadline_settings, true) . ";\n");
        $db->prepare("UPDATE board_log SET created=datetime(?, 'unixepoch', 'localtime') WHERE tid=?")
          ->execute([time() - $hours * 3600, $expiry_parent]);
        [$form_status, $deadline_form] = http_request($base_url . '?resno=' . $expiry_parent, $expiry_guest_jar);
        $subject = 'Timezone deadline ' . $deadline_theme . ' ' . $hours;
        [$reply_status] = http_request($base_url . '?mode=reply', $expiry_guest_jar, [
          'send' => '1', 'resto' => (string)$expiry_parent, 'name' => 'Expiry test',
          'sub' => $subject, 'com' => 'タイムゾーン差がある環境からの返信です。',
          'pwd' => 'expiry-pass', 'invz' => '0', 'token' => $expiry_token_match[1] ?? '',
        ]);
        integration_test('reply form and saving agree across timezones: ' . $deadline_theme . '/' . $timezone,
          static function () use ($form_status, $deadline_form, $reply_status, $allowed, $db, $expiry_parent, $subject): bool {
            $has_form = str_contains($deadline_form, 'id="p_input_com"');
            $query = $db->prepare('SELECT COUNT(*) FROM board_log WHERE parent=? AND sub=?');
            $query->execute([$expiry_parent, $subject]);
            return $form_status === 200 && $has_form === $allowed
              && $reply_status === ($allowed ? 200 : 403)
              && (int)$query->fetchColumn() === ($allowed ? 1 : 0);
          });
      }
    }
    file_put_contents($webroot . '/config.local.php', $expiry_config);
    $db->prepare("UPDATE board_log SET created=datetime('now', 'localtime', '-2 days') WHERE tid=?")
      ->execute([$expiry_parent]);
    foreach (['guest' => [$expiry_guest_jar, $expiry_token_match[1] ?? ''], 'admin' => [$cookie_jar, $token]] as $role => [$jar, $request_token]) {
      foreach (['text', 'upload', 'drawing'] as $kind) {
        $temporary_files = ['png' => $png, 'pch' => 'NEO replay', 'psd' => 'PSD working data',
          'dat' => "127.0.0.1\tlocalhost\tagent\t.png\t" . cookie_value($jar, 'usercode') . "\t\t100\t160\t0\tneo"];
        foreach ($temporary_files as $extension => $content) file_put_contents($webroot . '/tmp/' . $expiry_base . '.' . $extension, $content);
        $before_parent = $db->query('SELECT * FROM board_log WHERE tid=' . $expiry_parent)->fetch(PDO::FETCH_ASSOC);
        $before_rows = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
        $before_files = [];
        foreach (glob($webroot . '/img/*') ?: [] as $path) if (is_file($path)) $before_files[$path] = hash_file('sha256', $path);
        $fields = ['send' => '1', 'resto' => (string)$expiry_parent, 'name' => 'Expiry test',
          'sub' => 'expired reply ' . $role . $kind, 'com' => '期限後の返信 ' . $role . $kind,
          'pwd' => 'expiry-pass', 'invz' => '0', 'token' => $request_token];
        if ($kind === 'upload') $fields['image_upload'] = new CURLFile($webroot . '/tmp/' . $expiry_base . '.png', 'image/png', 'reply.png');
        if ($kind === 'drawing') $fields += ['picfile' => $expiry_base . '.png', 'ctype' => 'new'];
        [$status] = http_request($base_url . '?mode=reply', $jar, $fields);
        $after_files = [];
        foreach (glob($webroot . '/img/*') ?: [] as $path) if (is_file($path)) $after_files[$path] = hash_file('sha256', $path);
        integration_test('expired thread rejects direct reply without changing posts or files: ' . $role . '/' . $kind,
          static function () use ($status, $db, $expiry_parent, $before_parent, $before_rows, $before_files, $after_files, $temporary_files, $webroot, $expiry_base): bool {
            if ($status !== 403 || $before_files !== $after_files
              || (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== $before_rows
              || $db->query('SELECT * FROM board_log WHERE tid=' . $expiry_parent)->fetch(PDO::FETCH_ASSOC) !== $before_parent) return false;
            foreach ($temporary_files as $extension => $content) {
              if (@file_get_contents($webroot . '/tmp/' . $expiry_base . '.' . $extension) !== $content) return false;
            }
            return true;
          });
      }
    }
    file_put_contents($webroot . '/config.local.php', str_replace("'elapsed_reply_days' => 1", "'elapsed_reply_days' => 0", $expiry_config));
    [$unlimited_status] = http_request($base_url . '?mode=reply', $expiry_guest_jar, [
      'send' => '1', 'resto' => (string)$expiry_parent, 'name' => 'Expiry test',
      'sub' => 'Unlimited reply', 'com' => '制限なし設定で古いスレッドに返信します。',
      'pwd' => 'expiry-pass', 'invz' => '0', 'token' => $expiry_token_match[1] ?? '',
    ]);
    integration_test('zero reply deadline permits an old thread over HTTP',
      static fn (): bool => $unlimited_status === 200
        && (int)$db->query("SELECT COUNT(*) FROM board_log WHERE parent={$expiry_parent} AND sub='Unlimited reply'")->fetchColumn() === 1);
  } finally {
    file_put_contents($webroot . '/config.local.php', $expiry_original_config);
    $db->prepare('DELETE FROM board_log WHERE tid=? OR parent=?')->execute([$expiry_parent, $expiry_parent]);
    foreach (glob($webroot . '/img/*') ?: [] as $path) if (!in_array($path, $expiry_public_before, true)) unlink($path);
    foreach (['png', 'dat', 'pch', 'psd'] as $extension) {
      $path = $webroot . '/tmp/' . $expiry_base . '.' . $extension;
      if (is_file($path)) unlink($path);
    }
  }
  file_put_contents($webroot . '/tmp/' . $image_name, $png);
  $image_owner_code = (string)cookie_value($cookie_jar, 'usercode');
  file_put_contents($webroot . '/tmp/' . $image_base . '.dat', "127.0.0.1\tlocalhost\tagent\t.png\t{$image_owner_code}\trep\t100\t160\t0\tneo");
  file_put_contents($webroot . '/tmp/' . $image_base . '.pch', 'NEO animation');
  [$image_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'Image test', 'mail' => '', 'url' => '',
    'sub' => 'Image subject', 'com' => "画像付き投稿の本文です\n二行目です", 'image_alt' => $image_alt, 'pwd' => 'image-pass',
    'picfile' => $image_name, 'ctype' => 'new', 'invz' => '0', 'sodane' => '0', 'nsfw' => '0',
    'token' => $token,
  ]);
  $image_row = $db->query("SELECT tid, picfile, image_alt, pchfile, img_w, img_h, psec, tool, nsfw, thumbnail FROM board_log WHERE sub = 'Image subject' ORDER BY tid DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
  integration_test('image and animation post is stored through HTTP', static function () use ($image_status, $image_row, $webroot, $image_name, $image_base, $image_alt): bool {
    return $image_status === 200 && is_array($image_row)
      && $image_row['picfile'] === $image_name && $image_row['pchfile'] === $image_base . '.pch'
      && $image_row['image_alt'] === $image_alt
      && (int)$image_row['img_w'] === 1 && (int)$image_row['img_h'] === 1
      && (int)$image_row['psec'] === 60 && $image_row['tool'] === 'PaintBBS NEO'
      && is_file($webroot . '/img/' . $image_name)
      && is_file($webroot . '/img/' . $image_base . '.pch')
      && !is_file($webroot . '/tmp/' . $image_base . '.dat');
  });

  $image_post_id = (int)($image_row['tid'] ?? 0);
  $edited_image_alt = '編集後の説明 & <安全な文字列>';
  [, $initial_image_edit_form] = http_request($base_url . '?mode=edit', $cookie_jar,
    ['delno' => (string)$image_post_id, 'pwd' => 'image-pass']);
  $edit_fixture = $db->query('SELECT * FROM board_log WHERE tid=' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  unset($edit_fixture['tid']);
  $check_stale_edit_form = static function (string $theme, string $url, string $jar) use ($db, $webroot, $edit_fixture): void {
    foreach ([false, true] as $admin) {
      integration_test('old image edit form is rejected: ' . $theme . ($admin ? ' / admin' : ' / owner'),
        static function () use ($db, $webroot, $edit_fixture, $url, $jar, $admin): bool {
          $columns = array_keys($edit_fixture);
          $db->prepare('INSERT INTO board_log (' . implode(',', $columns) . ') VALUES ('
            . implode(',', array_fill(0, count($columns), '?')) . ')')->execute(array_values($edit_fixture));
          $id = (int)$db->lastInsertId();
          $original_picture = 'stale-form-' . $id . '-original.png';
          $picture = 'stale-form-' . $id . '.png';
          $thumbnail = 'stale-form-' . $id . '-blur.png';
          try {
            $db->prepare('UPDATE board_log SET picfile=?, nsfw=0, thumbnail=\'\', thread=1, parent=NULL, invz=0 WHERE tid=?')
              ->execute([$original_picture, $id]);
            $blur = imagecreatetruecolor(2, 2);
            foreach ([$original_picture, $picture, $thumbnail] as $file) {
              if (!imagepng($blur, $webroot . '/img/' . $file)) throw new RuntimeException('Could not create an edit fixture image.');
            }
            $open_form = static function () use ($url, $jar, $admin, $id): string {
              [$status, $form] = $admin
                ? http_request($url . '?mode=admin_edit&id=' . $id, $jar)
                : http_request($url . '?mode=edit', $jar, ['delno' => (string)$id, 'pwd' => 'image-pass']);
              if ($status !== 200) throw new RuntimeException('Could not open image edit form.');
              return $form;
            };
            $old_form = $open_form();
            preg_match('/name="token" value="([^"]+)"/', $old_form, $token_match);
            $db->prepare('UPDATE board_log SET picfile=?, nsfw=1, thumbnail=? WHERE tid=?')->execute([$picture, $thumbnail, $id]);
            $winner = $db->query('SELECT * FROM board_log WHERE tid=' . $id)->fetch(PDO::FETCH_ASSOC);
            $picture_hash = hash_file('sha256', $webroot . '/img/' . $picture);
            $thumbnail_hash = hash_file('sha256', $webroot . '/img/' . $thumbnail);
            $payload = ['e_no' => (string)$id, 'name' => 'Image test', 'mail' => '', 'url' => '',
              'sub' => 'Edited', 'com' => 'Edited comment', 'pwd' => 'image-pass', 'nsfw' => '0',
              'token' => $token_match[1] ?? '', 'admin_edit' => $admin ? '1' : '0'];
            foreach ([edit_image_state($old_form), null, str_repeat('0', 64)] as $state) {
              $request = $payload;
              if ($state !== null) $request['edit_image_state'] = $state;
              [$status] = http_request($url . '?mode=editexec', $jar, $request);
              if ($status !== 409) throw new RuntimeException('Stale or invalid edit returned HTTP ' . $status);
              if ($db->query('SELECT * FROM board_log WHERE tid=' . $id)->fetch(PDO::FETCH_ASSOC) !== $winner) {
                throw new RuntimeException('Rejected edit changed the post.');
              }
            }
            $payload['edit_image_state'] = edit_image_state($open_form());
            $payload['nsfw'] = '1';
            [$status] = http_request($url . '?mode=editexec', $jar, $payload);
            $edited = $db->query('SELECT * FROM board_log WHERE tid=' . $id)->fetch(PDO::FETCH_ASSOC);
            if ($status !== 200) throw new RuntimeException('Fresh edit returned HTTP ' . $status);
            foreach (['com' => 'Edited comment', 'nsfw' => 1, 'picfile' => $picture, 'thumbnail' => $thumbnail] as $field => $expected) {
              if ((string)$edited[$field] !== (string)$expected) throw new RuntimeException('Fresh edit has unexpected ' . $field);
            }
            if (hash_file('sha256', $webroot . '/img/' . $picture) !== $picture_hash) {
              throw new RuntimeException('Fresh edit changed the image file.');
            }
            if (hash_file('sha256', $webroot . '/img/' . $thumbnail) !== $thumbnail_hash) {
              throw new RuntimeException('Fresh edit changed the thumbnail file.');
            }
            return true;
          } finally {
            $db->exec('DELETE FROM board_log WHERE tid=' . $id);
            foreach ([$original_picture, $picture, $thumbnail] as $file) if (is_file($webroot . '/img/' . $file)) unlink($webroot . '/img/' . $file);
          }
        });
    }
  };
  $check_stale_edit_form('eda', $base_url, $cookie_jar);
  [$image_alt_edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$image_post_id, 'name' => 'Image test', 'mail' => '', 'url' => '',
    'sub' => 'Image subject', 'com' => "画像付き投稿の本文です\n二行目です", 'image_alt' => $edited_image_alt,
    'edit_image_state' => edit_image_state($initial_image_edit_form),
    'pwd' => 'image-pass', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ]);
  $stored_image_alt = $db->query('SELECT image_alt FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
  [$image_alt_page_status, $image_alt_page_body] = http_request($base_url . '?resno=' . $image_post_id, $cookie_jar);
  [$image_alt_api_status, $image_alt_api_body] = http_request(
    substr($base_url, 0, -strlen('index.php')) . 'api.php?mode=thread&id=' . $image_post_id, $cookie_jar
  );
  integration_test('image alt text is edited and exposed through HTML and API', static function () use (
    $image_alt_edit_status, $stored_image_alt, $edited_image_alt, $image_alt_page_status, $image_alt_page_body,
    $image_alt_api_status, $image_alt_api_body
  ): bool {
    $api = json_decode($image_alt_api_body, true);
    return $image_alt_edit_status === 200 && $stored_image_alt === $edited_image_alt
      && $image_alt_page_status === 200
      && str_contains($image_alt_page_body, 'alt="' . htmlspecialchars($edited_image_alt, ENT_QUOTES, 'UTF-8') . '"')
      && $image_alt_api_status === 200
      && is_array($api) && ($api['thread']['image']['alt'] ?? '') === $edited_image_alt;
  });

  $misskey_sensitive_probe = <<<'PHP'
<?php
require_once __DIR__ . '/connect_misskey_api.php';
RequestSecurity::startSession();
if (($_GET['note_fields'] ?? '') === '1') {
  header('Content-Type: application/json');
  echo json_encode(connect_misskey_api::noteFields('probe-token', 'probe-file',
    (string)($_GET['text'] ?? ''), $_GET['cw'] ?? null));
  exit;
}
if (($_GET['prepare_text'] ?? '') === '1') {
  $text = connect_misskey_api::prepareNoteText(new MisskeyApiContext(new BoardTranslation('en'), ''),
    (string)($_POST['text'] ?? ''), (string)($_POST['tool'] ?? ''),
    (string)($_POST['painttime'] ?? ''), (string)($_POST['article_url'] ?? ''));
  header('Content-Type: application/json');
  echo json_encode(['text' => $text]);
  exit;
}
$post = connect_misskey_api::validatePostingSession(new MisskeyApiContext(new BoardTranslation('en'), ''));
$fields = connect_misskey_api::uploadFields('probe-token', __DIR__ . '/img/' . $post['picfile'],
  (bool)$_SESSION['sns_api_val'][4], (string)$post['image_alt']);
$update = connect_misskey_api::updateFields('probe-token', 'probe-file', (bool)$_SESSION['sns_api_val'][4], (string)$post['image_alt']);
$note = connect_misskey_api::noteFields('probe-token', 'probe-file', (string)$_SESSION['sns_api_val'][0], $_SESSION['sns_api_val'][7]);
header('Content-Type: application/json');
echo json_encode(['pending' => $_SESSION['misskey_note_data']['hide_thumbnail'], 'upload' => $fields['isSensitive'],
  'force' => $fields['force'] ?? null,
  'note_cw' => $note['cw'],
  'note_text' => $note['text'] ?? null,
  'upload_comment' => $fields['comment'] ?? null, 'update_comment' => $update['comment'] ?? null]);
PHP;
  file_put_contents($webroot . '/misskey-sensitive-probe.php', $misskey_sensitive_probe);

  foreach ([
    'image only' => ['', '', '', '', 200, ''],
    'zero' => ['0', '', '', '', 200, "0\n"],
    'Japanese boundary' => [str_repeat('あ', 2999), '', '', '', 200, str_repeat('あ', 2999) . "\n"],
    'emoji boundary' => [str_repeat('😀', 2999), '', '', '', 200, str_repeat('😀', 2999) . "\n"],
    'too long' => [str_repeat('あ', 3000), '', '', '', 400, null],
    'tool pushes over limit' => [str_repeat('a', 2999), 'NEO', '', '', 400, null],
    'paint time pushes over limit' => [str_repeat('a', 2999), '', '10min', '', 400, null],
    'link pushes over limit' => [str_repeat('a', 2999), '', '', 'https://example.com/?resno=1', 400, null],
    'normalized text' => ["本文\r\n\r\n続き", 'NEO', '10min', 'https://example.com/?resno=1', 200,
      "Tool:NEO\nPaint time:10min\n本文\n続き\nhttps://example.com/?resno=1"],
  ] as $text_case => [$text_comment, $text_tool, $text_painttime, $text_url, $text_expected_status, $text_expected]) {
    [$text_status, $text_body] = http_request($origin_url . '/misskey-sensitive-probe.php?prepare_text=1', $cookie_jar,
      ['text' => $text_comment, 'tool' => $text_tool, 'painttime' => $text_painttime, 'article_url' => $text_url]);
    integration_test('Misskey validates final note text before uploading: ' . $text_case,
      static fn (): bool => $text_status === $text_expected_status
        && ($text_expected_status === 200
          ? (json_decode($text_body, true)['text'] ?? null) === $text_expected
          : str_contains($text_body, 'Misskey note text must be 3000 characters or fewer.')));
  }

  foreach ([
    'image only' => ['', null],
    'whitespace only' => [" \r\n\t", null],
    'image with CW' => ['', '画像の注釈'],
    'zero text' => ['0', null],
    'comment' => ["本文\n", null],
    'tool' => ["Tool:PaintBBS NEO\n", null],
    'paint time' => ["Paint time:10min\n", null],
    'article link' => ['https://example.com/?resno=1', null],
  ] as $note_case => [$note_text, $note_cw]) {
    $note_query = ['note_fields' => '1', 'text' => $note_text];
    if ($note_cw !== null) $note_query['cw'] = $note_cw;
    [$note_status, $note_body] = http_request(
      $origin_url . '/misskey-sensitive-probe.php?' . http_build_query($note_query), $cookie_jar);
    $note_fields = json_decode($note_body, true);
    integration_test('Misskey note payload supports optional text: ' . $note_case,
      static function () use ($note_status, $note_fields, $note_text, $note_cw): bool {
        $expected = ['i' => 'probe-token', 'cw' => $note_cw, 'fileIds' => ['probe-file']];
        if (trim($note_text) !== '') $expected['text'] = $note_text;
        return $note_status === 200 && $note_fields === $expected;
      });
  }

  // DBから取得した画像説明が、両テーマのMisskey確認・設定画面まで届くことを検証する。
  $misskey_alt_original_config = (string)file_get_contents($webroot . '/config.local.php');
  try {
    foreach (['eda', 'monoreita'] as $misskey_alt_theme) {
      $misskey_alt_config = str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $misskey_alt_theme . "'],", $misskey_enabled_config);
      if (file_put_contents($webroot . '/config.local.php', $misskey_alt_config) === false) {
        throw new RuntimeException('Could not select the Misskey alt test theme.');
      }
      $misskey_alt_results = [];
      $misskey_alt_upload_results = [];
      foreach ([$edited_image_alt, '0', ''] as $misskey_alt_description) {
        $db->prepare('UPDATE board_log SET image_alt = ? WHERE tid = ?')
          ->execute([$misskey_alt_description, $image_post_id]);
        $misskey_alt_expected = 'alt="' . htmlspecialchars(
          $misskey_alt_description !== '' ? $misskey_alt_description : 'Image subject', ENT_QUOTES, 'UTF-8'
        ) . '"';
        [$misskey_alt_before_status, $misskey_alt_before_body] = http_request(
          $base_url . '?mode=before_misskey_note&no=' . $image_post_id, $cookie_jar
        );
        [$misskey_alt_form_status, $misskey_alt_form_body] = http_request(
          $base_url . '?mode=misskey_note_edit_form', $cookie_jar,
          ['no' => (string)$image_post_id, 'pwd' => 'image-pass', 'token' => $token]
        );
        $misskey_alt_results[] = $misskey_alt_before_status === 200 && $misskey_alt_form_status === 200
          && str_contains($misskey_alt_before_body, $misskey_alt_expected)
          && str_contains($misskey_alt_form_body, $misskey_alt_expected);
        [$misskey_alt_pending_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $cookie_jar,
          ['no' => (string)$image_post_id, 'token' => $token, 'image_alt' => 'forged-description',
            'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1']);
        [$misskey_alt_payload_status, $misskey_alt_payload_body] = http_request($origin_url . '/misskey-sensitive-probe.php', $cookie_jar);
        $misskey_alt_payload = json_decode($misskey_alt_payload_body, true);
        $misskey_alt_upload_results[] = $misskey_alt_pending_status === 400 && $misskey_alt_payload_status === 200
          && ($misskey_alt_payload['upload_comment'] ?? null) === $misskey_alt_description
          && ($misskey_alt_payload['force'] ?? null) === 'true'
          && ($misskey_alt_payload['update_comment'] ?? null) === $misskey_alt_description;
      }
      integration_test('Misskey screens use escaped image alt and fall back to subject: ' . $misskey_alt_theme,
        static fn (): bool => !in_array(false, $misskey_alt_results, true));
      integration_test('Misskey upload and update payloads use unescaped DB image alt: ' . $misskey_alt_theme,
        static fn (): bool => !in_array(false, $misskey_alt_upload_results, true));
    }
  } finally {
    $db->prepare('UPDATE board_log SET image_alt = ? WHERE tid = ?')->execute([$edited_image_alt, $image_post_id]);
    if (file_put_contents($webroot . '/config.local.php', $misskey_alt_original_config) === false) {
      throw new RuntimeException('Could not restore the Misskey alt test configuration.');
    }
  }

  $sensitive_original_config = (string)file_get_contents($webroot . '/config.local.php');
  $sensitive_original_nsfw = $db->query('SELECT nsfw FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
  try {
    foreach (['eda', 'monoreita'] as $sensitive_theme) {
      $sensitive_results = [];
      foreach ([[1, null, true, true], [1, '0', true, true], [0, null, false, true],
        [0, '1', true, true], [1, null, true, false]] as [$stored_nsfw, $selected_sensitive, $expected_sensitive, $nsfw_enabled]) {
        $sensitive_config = str_replace("'paths' => ['theme' => 'starter'],",
          "'paths' => ['theme' => '" . $sensitive_theme . "'],", $misskey_enabled_config);
        if (!$nsfw_enabled) $sensitive_config = str_replace("'image_upload' => true,", "'image_upload' => true, 'nsfw' => false,", $sensitive_config);
        file_put_contents($webroot . '/config.local.php', $sensitive_config);
        $db->prepare('UPDATE board_log SET nsfw = ? WHERE tid = ?')->execute([$stored_nsfw, $image_post_id]);
        [$sensitive_form_status, $sensitive_form_body] = http_request($base_url . '?mode=misskey_note_edit_form', $cookie_jar,
          ['no' => (string)$image_post_id, 'pwd' => 'image-pass', 'token' => $token]);
        $sensitive_form_valid = $nsfw_enabled
          ? preg_match('~<input[^>]*name="hide_thumbnail"[^>]*>~', $sensitive_form_body, $checkbox) === 1
            && (str_contains($checkbox[0], 'checked') === (bool)$stored_nsfw)
            && (str_contains($checkbox[0], 'disabled') === (bool)$stored_nsfw)
          : preg_match('~<input[^>]*name="hide_thumbnail"[^>]*>~', $sensitive_form_body) === 0;
        $sensitive_request = ['no' => (string)$image_post_id, 'token' => $token,
          'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1'];
        if ($selected_sensitive !== null) $sensitive_request['hide_thumbnail'] = $selected_sensitive;
        [$sensitive_pending_status] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $cookie_jar, $sensitive_request);
        [$sensitive_probe_status, $sensitive_probe_body] = http_request($origin_url . '/misskey-sensitive-probe.php', $cookie_jar);
        $sensitive_flags = json_decode($sensitive_probe_body, true);
        $sensitive_results[] = $sensitive_form_status === 200 && $sensitive_form_valid && $sensitive_pending_status === 400
          && $sensitive_probe_status === 200 && ($sensitive_flags['pending'] ?? null) === $expected_sensitive
          && ($sensitive_flags['upload'] ?? null) === ($expected_sensitive ? 'true' : 'false')
          && ($sensitive_flags['force'] ?? null) === 'true';
      }
      integration_test('Misskey sharing preserves NSFW and allows marking safe images sensitive: ' . $sensitive_theme,
        static fn (): bool => !in_array(false, $sensitive_results, true));
    }
  } finally {
    $db->prepare('UPDATE board_log SET nsfw = ? WHERE tid = ?')->execute([$sensitive_original_nsfw, $image_post_id]);
    file_put_contents($webroot . '/config.local.php', $sensitive_original_config);
  }

  // 両テーマのフォームと同じ項目だけをPOSTし、入力した注釈が送信データまで届くことを確認する。
  $cw_original_config = (string)file_get_contents($webroot . '/config.local.php');
  try {
    foreach (['eda', 'monoreita'] as $cw_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $cw_theme . "'],", $misskey_enabled_config));
      foreach ([
        'missing' => [null, null, null],
        'empty' => ['', null, null],
        'whitespace' => ['   ', null, null],
        'normal' => ['画像の注釈', '画像の注釈', null],
        'zero' => ['0', '0', null],
        'special characters' => ['<注意> & "引用"', '<注意> & "引用"', null],
        '100 characters' => [str_repeat('あ', 100), str_repeat('あ', 100), null],
        'too long' => [str_repeat('あ', 101), null, '注釈は100文字以内で入力してください。'],
        'array' => [['invalid'], null, '注釈の入力が不正です。'],
      ] as $cw_case => [$cw_input, $cw_expected, $cw_error]) {
        [$cw_form_status, $cw_form_body] = http_request($base_url . '?mode=misskey_note_edit_form', $cookie_jar,
          ['no' => (string)$image_post_id, 'pwd' => 'image-pass', 'token' => $token]);
        $cw_request = ['no' => (string)$image_post_id, 'token' => $token, 'hide_thumbnail' => '1',
          'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1'];
        if ($cw_input !== null) $cw_request['cw'] = $cw_input;
        [$cw_status, $cw_body] = http_request($base_url . '?mode=create_misskey_note_sessiondata', $cookie_jar, $cw_request);
        $cw_payload = null;
        if ($cw_error === null) {
          [$cw_probe_status, $cw_probe_body] = http_request($origin_url . '/misskey-sensitive-probe.php', $cookie_jar);
          $cw_payload = json_decode($cw_probe_body, true);
        }
        integration_test('Misskey form passes CW to note payload: ' . $cw_theme . '/' . $cw_case,
          static function () use ($cw_form_status, $cw_form_body, $cw_status, $cw_body,
            $cw_error, $cw_payload, $cw_expected): bool {
            return $cw_form_status === 200 && str_contains($cw_form_body, 'name="cw"') && $cw_status === 400
              && ($cw_error !== null ? str_contains($cw_body, $cw_error)
                : is_array($cw_payload) && array_key_exists('note_cw', $cw_payload) && $cw_payload['note_cw'] === $cw_expected);
          });
      }
      foreach ([
        'missing' => [null, null, false],
        'empty' => ['', null, false],
        'normal' => ['共有本文 & "引用"', '共有本文 & "引用"', false],
        'zero' => ['0', '0', false],
        'array' => [['invalid'], null, true],
        'invalid UTF-8' => ["\xff", null, true],
      ] as $comment_case => [$comment_input, $comment_expected, $comment_invalid]) {
        http_request($base_url . '?mode=misskey_note_edit_form', $cookie_jar,
          ['no' => (string)$image_post_id, 'pwd' => 'image-pass', 'token' => $token]);
        $comment_request = ['no' => (string)$image_post_id, 'token' => $token,
          'misskey_server_radio' => 'direct', 'misskey_server_direct_input' => 'https://127.0.0.1'];
        if ($comment_input !== null) $comment_request['com'] = $comment_input;
        [$comment_status, $comment_body] = http_request($base_url . '?mode=create_misskey_note_sessiondata',
          $cookie_jar, $comment_request);
        $comment_payload = null;
        if (!$comment_invalid) {
          [$comment_probe_status, $comment_probe_body] = http_request($origin_url . '/misskey-sensitive-probe.php', $cookie_jar);
          $comment_payload = json_decode($comment_probe_body, true);
        }
        integration_test('Misskey validates sharing comment input: ' . $cw_theme . '/' . $comment_case,
          static fn (): bool => $comment_status === 400 && !str_contains($comment_body, 'TypeError')
            && ($comment_invalid ? str_contains($comment_body, '共有本文の入力が不正です。')
              : is_array($comment_payload) && array_key_exists('note_text', $comment_payload)
                && $comment_payload['note_text'] === $comment_expected));
      }
    }
  } finally {
    file_put_contents($webroot . '/config.local.php', $cw_original_config);
  }

  // 実際の編集経路で保存したHTMLが、公開確認画面・認可後の画面で実行されないことを確認する。
  $misskey_xss_original_config = (string)file_get_contents($webroot . '/config.local.php');
  $misskey_xss_original_comment = (string)$db->query('SELECT com FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
  $misskey_xss_comment = "<img src=x onerror=\"alert(1)\">\n<script>alert('xss')</script>\n</textarea><svg onload=\"alert(2)\"> & \"引用\"";
  [$misskey_xss_edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'e_no' => (string)$image_post_id, 'name' => 'Image test', 'mail' => '', 'url' => '',
    'sub' => 'Image subject', 'com' => $misskey_xss_comment, 'image_alt' => $edited_image_alt,
    'edit_image_state' => edit_image_state($initial_image_edit_form),
    'pwd' => 'image-pass', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ]);
  try {
    foreach (['eda', 'monoreita'] as $misskey_xss_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $misskey_xss_theme . "'],", $misskey_enabled_config));
      [$misskey_xss_before_status, $misskey_xss_before_body] = http_request(
        $base_url . '?mode=before_misskey_note&no=' . $image_post_id, $root . '/misskey-xss-' . $misskey_xss_theme . '.txt'
      );
      [$misskey_xss_form_status, $misskey_xss_form_body] = http_request(
        $base_url . '?mode=misskey_note_edit_form', $cookie_jar,
        ['no' => (string)$image_post_id, 'pwd' => 'image-pass', 'token' => $token]
      );
      integration_test('Misskey screens escape stored HTML and preserve plain text: ' . $misskey_xss_theme,
        static function () use ($misskey_xss_edit_status, $misskey_xss_before_status, $misskey_xss_before_body,
          $misskey_xss_form_status, $misskey_xss_form_body, $misskey_xss_comment): bool {
          if ($misskey_xss_edit_status !== 200 || $misskey_xss_before_status !== 200 || $misskey_xss_form_status !== 200) return false;
          $expected = htmlspecialchars($misskey_xss_comment, ENT_QUOTES, 'UTF-8');
          foreach ([$misskey_xss_before_body, $misskey_xss_form_body] as $html) {
            if (!str_contains($html, '<p class="comment">' . $expected . '</p>')
              || !str_contains($html, '.comment { white-space: pre-wrap; }')
              || str_contains($html, '<img src=x') || str_contains($html, '<script>alert(')
              || str_contains($html, '<svg onload=')) return false;
          }
          return preg_match('~<textarea[^>]*id="com"[^>]*>(.*?)</textarea>~s', $misskey_xss_form_body, $textarea) === 1
            && $textarea[1] === $expected;
        });
    }
  } finally {
    $db->prepare('UPDATE board_log SET com = ? WHERE tid = ?')->execute([$misskey_xss_original_comment, $image_post_id]);
    file_put_contents($webroot . '/config.local.php', $misskey_xss_original_config);
  }

  // 返信は検索結果でカタログ用テンプレートのko側に渡される。
  $catalog_original_config = (string)file_get_contents($webroot . '/config.local.php');
  $catalog_reply_subject = 'catalog-reply-' . bin2hex(random_bytes(6));
  $catalog_thumbnail = $catalog_reply_subject . '-thumb.png';
  $catalog_columns = array_values(array_filter($db->query('PRAGMA table_info(board_log)')->fetchAll(PDO::FETCH_COLUMN, 1),
    static fn (string $column): bool => $column !== 'tid'));
  $db->exec('INSERT INTO board_log (' . implode(',', $catalog_columns) . ') SELECT '
    . implode(',', $catalog_columns) . ' FROM board_log WHERE tid = ' . $image_post_id);
  $catalog_reply_id = (int)$db->lastInsertId();
  $db->prepare('UPDATE board_log SET thread = 0, parent = ?, sub = ? WHERE tid = ?')
    ->execute([$image_post_id, $catalog_reply_subject, $catalog_reply_id]);
  file_put_contents($webroot . '/img/' . $catalog_thumbnail, $png);
  try {
    foreach (['eda', 'monoreita'] as $catalog_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $catalog_theme . "'],", $config_local));
      $catalog_results = [];
      foreach ([[0, $catalog_thumbnail], [1, $catalog_thumbnail], [0, '']] as [$catalog_nsfw, $catalog_thumb]) {
        $db->prepare('UPDATE board_log SET nsfw = ?, thumbnail = ? WHERE tid = ?')
          ->execute([$catalog_nsfw, $catalog_thumb, $catalog_reply_id]);
        [$catalog_status, $catalog_body] = http_request($base_url
          . '?mode=search&target=all&post_type=reply&search=' . rawurlencode($catalog_reply_subject), $cookie_jar);
        $catalog_expected_image = $catalog_thumb !== '' ? $catalog_thumb : (string)$image_row['picfile'];
        [$catalog_image_status] = http_request($origin_url . '/img/' . rawurlencode($catalog_expected_image), $cookie_jar);
        $catalog_results[] = $catalog_status === 200 && $catalog_image_status === 200
          && str_contains($catalog_body, 'src="img/' . $catalog_expected_image . '"')
          && !str_contains($catalog_body, 'src="' . $catalog_expected_image . '"')
          && str_contains($catalog_body, 'alt="' . htmlspecialchars($edited_image_alt, ENT_QUOTES, 'UTF-8') . '"');
      }
      integration_test('catalog reply image paths include the image directory: ' . $catalog_theme,
        static fn (): bool => !in_array(false, $catalog_results, true));
    }
  } finally {
    $db->prepare('DELETE FROM board_log WHERE tid = ?')->execute([$catalog_reply_id]);
    unlink($webroot . '/img/' . $catalog_thumbnail);
    file_put_contents($webroot . '/config.local.php', $catalog_original_config);
  }

  $admin_temporary_base = 'admin-temp-' . bin2hex(random_bytes(6));
  $admin_temporary_name = $admin_temporary_base . '.png';
  file_put_contents($webroot . '/tmp/' . $admin_temporary_name, $png);
  file_put_contents($webroot . '/tmp/' . $admin_temporary_base . '.dat', "127.0.0.1\tlocalhost\tagent\t.png\tcode\trep\t100\t160\t0\tneo");
  file_put_contents($webroot . '/tmp/' . $admin_temporary_base . '.pch', 'temporary animation');
  $admin_temporary_second_base = 'admin-temp-second-' . bin2hex(random_bytes(6));
  $admin_temporary_second_name = $admin_temporary_second_base . '.png';
  file_put_contents($webroot . '/tmp/' . $admin_temporary_second_name, $png);
  file_put_contents($webroot . '/tmp/' . $admin_temporary_second_base . '.dat', "127.0.0.1\tlocalhost\tagent\t.png\tcode\trep\t100\t160\t0\tneo");
  touch($webroot . '/tmp/' . $admin_temporary_name, time());
  touch($webroot . '/tmp/' . $admin_temporary_second_name, time() - 1);
  [$admin_temporary_page_one_status, $admin_temporary_page_one_body] = http_request(
    $base_url . '?mode=admin_temporary_images&page=1', $cookie_jar
  );
  [$admin_temporary_page_two_status, $admin_temporary_page_two_body] = http_request(
    $base_url . '?mode=admin_temporary_images&page=2', $cookie_jar
  );
  [$admin_temporary_invalid_page_status] = http_request(
    $base_url . '?mode=admin_temporary_images&page=invalid', $cookie_jar
  );
  [$admin_temporary_missing_page_status] = http_request(
    $base_url . '?mode=admin_temporary_images&page=99', $cookie_jar
  );
  [$admin_temporary_delete_status] = http_request($base_url . '?mode=admin_temporary_images_manage', $cookie_jar, [
    'operation' => 'delete_selected', 'temporary_image' => [$admin_temporary_name], 'token' => $token,
  ]);
  $audit_log = '';
  foreach (glob($webroot . '/auditlog/audit-*.log') ?: [] as $audit_file) {
    $contents = file_get_contents($audit_file);
    if (is_string($contents)) $audit_log .= $contents;
  }
  integration_test('administrator manages pending images without accepting arbitrary files', static function () use (
    $admin_temporary_page_one_status, $admin_temporary_page_one_body,
    $admin_temporary_page_two_status, $admin_temporary_page_two_body,
    $admin_temporary_invalid_page_status, $admin_temporary_missing_page_status, $admin_temporary_delete_status,
    $admin_temporary_name, $admin_temporary_second_name, $admin_temporary_base, $webroot, $audit_log
  ): bool {
    return $admin_temporary_page_one_status === 200
      && str_contains($admin_temporary_page_one_body, '一時画像の管理')
      && str_contains($admin_temporary_page_one_body, $admin_temporary_name)
      && !str_contains($admin_temporary_page_one_body, $admin_temporary_second_name)
      && str_contains($admin_temporary_page_one_body, 'name="temporary_image[]"')
      && str_contains($admin_temporary_page_one_body, 'mode=temporary_image')
      && str_contains($admin_temporary_page_one_body, '1 / 2 ページ')
      && str_contains($admin_temporary_page_one_body, '関連 3 ファイル')
      && $admin_temporary_page_two_status === 200
      && str_contains($admin_temporary_page_two_body, $admin_temporary_second_name)
      && !str_contains($admin_temporary_page_two_body, $admin_temporary_name)
      && str_contains($admin_temporary_page_two_body, '2 / 2 ページ')
      && str_contains($admin_temporary_page_two_body, '関連 2 ファイル')
      && $admin_temporary_invalid_page_status === 400
      && $admin_temporary_missing_page_status === 404
      && $admin_temporary_delete_status === 302
      && !is_file($webroot . '/tmp/' . $admin_temporary_name)
      && !is_file($webroot . '/tmp/' . $admin_temporary_base . '.dat')
      && !is_file($webroot . '/tmp/' . $admin_temporary_base . '.pch')
      && str_contains($audit_log, '"type":"admin-audit"')
      && str_contains($audit_log, '"audit_action":"temporary-images-delete"')
      && str_contains($audit_log, '"images":1')
      && !str_contains($audit_log, $admin_temporary_name);
  });

  $temporary_owner_cookie_jar = $root . '/temporary-image-owner-cookies.txt';
  http_request($base_url, $temporary_owner_cookie_jar);
  $temporary_owner_code = cookie_value($temporary_owner_cookie_jar, 'usercode');
  if ($temporary_owner_code === null || $temporary_owner_code === '') {
    throw new RuntimeException('Could not create a temporary-image owner session.');
  }
  $temporary_private_base = 'private-temp-' . bin2hex(random_bytes(6));
  $temporary_private_name = $temporary_private_base . '.png';
  file_put_contents($webroot . '/tmp/' . $temporary_private_name, $png);
  file_put_contents(
    $webroot . '/tmp/' . $temporary_private_base . '.dat',
    "127.0.0.1\tlocalhost\tagent\t.png\t{$temporary_owner_code}\t\t100\t160\t0\tneo"
  );
  file_put_contents($webroot . '/tmp/' . $temporary_private_base . '.psd', 'private working data');
  $temporary_image_url = $base_url . '?mode=temporary_image&file=' . rawurlencode($temporary_private_name);
  [$temporary_owner_status, $temporary_owner_body, , $temporary_owner_headers] = http_request(
    $temporary_image_url, $temporary_owner_cookie_jar
  );
  $temporary_guest_cookie_jar = $root . '/temporary-image-guest-cookies.txt';
  [$temporary_guest_status, $temporary_guest_body] = http_request($temporary_image_url, $temporary_guest_cookie_jar);
  [$temporary_admin_status, $temporary_admin_body] = http_request($temporary_image_url, $cookie_jar);
  [$temporary_direct_status, $temporary_direct_body] = http_request(
    $origin_url . '/tmp/' . rawurlencode($temporary_private_name), $temporary_guest_cookie_jar
  );
  [$temporary_work_status, $temporary_work_body] = http_request(
    $base_url . '?mode=temporary_image&file=' . rawurlencode($temporary_private_base . '.psd'), $temporary_owner_cookie_jar
  );
  integration_test('temporary images require owner or administrator authorization over HTTP', static function () use (
    $temporary_owner_status, $temporary_owner_body, $temporary_owner_headers,
    $temporary_guest_status, $temporary_guest_body, $temporary_admin_status, $temporary_admin_body,
    $temporary_direct_status, $temporary_direct_body, $temporary_work_status, $temporary_work_body, $png
  ): bool {
    return $temporary_owner_status === 200 && $temporary_owner_body === $png
      && ($temporary_owner_headers['content-type'] ?? '') === 'image/png'
      && str_contains((string)($temporary_owner_headers['cache-control'] ?? ''), 'no-store')
      && $temporary_guest_status === 404 && !str_contains($temporary_guest_body, 'PNG')
      && $temporary_admin_status === 200 && $temporary_admin_body === $png
      && $temporary_direct_status === 403 && !str_contains($temporary_direct_body, 'PNG')
      && $temporary_work_status === 404 && !str_contains($temporary_work_body, 'private working data');
  });

  // A valid CSRF token does not grant ownership of another user's pending drawing.
  file_put_contents($webroot . '/tmp/' . $temporary_private_base . '.pch', 'private replay');
  $temporary_originals = [];
  foreach (['png', 'dat', 'pch', 'psd'] as $extension) {
    $path = $webroot . '/tmp/' . $temporary_private_base . '.' . $extension;
    $temporary_originals[$path] = hash_file('sha256', $path);
  }
  [$temporary_guest_form_status, $temporary_guest_form] = http_request(
    $base_url . '?mode=admin_in', $temporary_guest_cookie_jar
  );
  $temporary_guest_token = preg_match('/name="token" value="([^"]+)"/', $temporary_guest_form, $token_match) === 1
    ? $token_match[1] : '';
  $temporary_publish_input = [
    'mode' => 'regist', 'send' => '1', 'name' => 'Pending drawing owner',
    'sub' => 'Pending drawing ownership', 'com' => '未投稿画像の所有権を確認します。',
    'pwd' => 'temporary-owner-pass', 'invz' => '0', 'ctype' => 'new',
    'picfile' => $temporary_private_name,
  ];
  foreach ([
    'guest' => [$temporary_guest_cookie_jar, $temporary_guest_token],
    'administrator' => [$cookie_jar, $token],
  ] as $temporary_requester => [$requester_cookies, $requester_token]) {
    [$temporary_publish_status] = http_request($base_url, $requester_cookies,
      $temporary_publish_input + ['token' => $requester_token]);
    $temporary_files_preserved = true;
    foreach ($temporary_originals as $path => $hash) {
      if (!is_file($path) || hash_file('sha256', $path) !== $hash) $temporary_files_preserved = false;
    }
    $temporary_public_files = glob($webroot . '/img/' . $temporary_private_base . '.*') ?: [];
    $temporary_post_count = (int)$db->query(
      "SELECT COUNT(*) FROM board_log WHERE sub = 'Pending drawing ownership'"
    )->fetchColumn();
    integration_test('pending drawing cannot be published by a non-owner: ' . $temporary_requester,
      static fn (): bool => $temporary_guest_form_status === 200 && $requester_token !== ''
        && $temporary_publish_status === 403 && $temporary_files_preserved
        && $temporary_public_files === [] && $temporary_post_count === 0);
  }
  [$temporary_owner_form_status, $temporary_owner_form] = http_request(
    $base_url . '?mode=admin_in', $temporary_owner_cookie_jar
  );
  $temporary_owner_token = preg_match('/name="token" value="([^"]+)"/', $temporary_owner_form, $token_match) === 1
    ? $token_match[1] : '';
  [$temporary_owner_publish_status] = http_request($base_url, $temporary_owner_cookie_jar,
    $temporary_publish_input + ['token' => $temporary_owner_token]);
  $temporary_published_post = $db->query(
    "SELECT tid, picfile, pchfile, pwd FROM board_log WHERE sub = 'Pending drawing ownership'"
  )->fetch(PDO::FETCH_ASSOC);
  $temporary_owner_files_valid = true;
  foreach ($temporary_originals as $path => $hash) {
    $published_path = $webroot . '/img/' . basename($path);
    if (is_file($path) || (pathinfo($path, PATHINFO_EXTENSION) !== 'dat'
      && (!is_file($published_path) || hash_file('sha256', $published_path) !== $hash))) {
      $temporary_owner_files_valid = false;
    }
  }
  integration_test('pending drawing remains publishable by its owner after non-owner requests',
    static fn (): bool => $temporary_owner_form_status === 200 && $temporary_owner_token !== ''
      && $temporary_owner_publish_status === 200 && $temporary_owner_files_valid
      && is_array($temporary_published_post)
      && $temporary_published_post['picfile'] === $temporary_private_name
      && $temporary_published_post['pchfile'] === $temporary_private_base . '.pch'
      && password_verify('temporary-owner-pass', $temporary_published_post['pwd']));
  $db->prepare('DELETE FROM board_log WHERE picfile = ?')->execute([$temporary_private_name]);
  foreach (glob($webroot . '/img/' . $temporary_private_base . '*') ?: [] as $path) unlink($path);

  $image_post_id = (int)($image_row['tid'] ?? 0);
  [$image_admin_detail_status, $image_admin_detail_body] = http_request(
    $base_url . '?mode=admin_post&id=' . $image_post_id, $cookie_jar
  );
  integration_test('administrator post detail links animation to the playback screen', static function () use (
    $image_admin_detail_status, $image_admin_detail_body, $image_base
  ): bool {
    return $image_admin_detail_status === 200
      && str_contains($image_admin_detail_body, 'mode=anime')
      && str_contains($image_admin_detail_body, 'pch=' . $image_base . '.pch')
      && str_contains($image_admin_detail_body, '動画を再生する')
      && !str_contains($image_admin_detail_body, '>関連する動画ファイルを開く<');
  });

  [$image_edit_form_status, $image_edit_form_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'edit', 'delno' => (string)$image_post_id, 'pwd' => 'image-pass',
  ]);
  integration_test('image edit form includes the current NSFW setting', static function () use ($image_edit_form_status, $image_edit_form_body): bool {
    return $image_edit_form_status === 200
      && str_contains($image_edit_form_body, 'id="edit_nsfw"')
      && str_contains($image_edit_form_body, 'src="img/')
      && str_contains($image_edit_form_body, "画像付き投稿の本文です\n二行目です")
      && !str_contains($image_edit_form_body, '&lt;br')
      && !str_contains($image_edit_form_body, '&NewLine;')
      && !str_contains($image_edit_form_body, 'checked="checked"');
  });

  $check_failed_nsfw_edit = static function (string $nsfw, bool $ignore_update = false) use ($webroot, $base_url, $cookie_jar, $token, $image_post_id): void {
    [, $form] = http_request($base_url . '?mode=edit', $cookie_jar,
      ['delno' => (string)$image_post_id, 'pwd' => 'image-pass']);
    $failure_db = new PDO('sqlite:' . $webroot . '/reita.db');
    $before = $failure_db->query('SELECT nsfw, thumbnail FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
    $files_before = [];
    foreach (glob($webroot . '/img/*') ?: [] as $path) if (is_file($path)) $files_before[$path] = hash_file('sha256', $path);
    $failure_db->exec($ignore_update
      ? 'CREATE TRIGGER fail_nsfw_edit BEFORE UPDATE ON board_log BEGIN SELECT RAISE(IGNORE); END'
      : "CREATE TRIGGER fail_nsfw_edit BEFORE UPDATE ON board_log BEGIN SELECT RAISE(ABORT, 'forced edit failure'); END");
    try {
      [$status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
        'mode' => 'editexec', 'e_no' => (string)$image_post_id, 'name' => 'Image test', 'mail' => '', 'url' => '',
        'sub' => 'Image subject', 'com' => "画像付き投稿の本文です\n二行目です", 'pwd' => 'image-pass',
        'sodane' => '0', 'nsfw' => $nsfw, 'token' => $token,
        'edit_image_state' => edit_image_state($form),
      ]);
    } finally {
      $failure_db->exec('DROP TRIGGER fail_nsfw_edit');
    }
    integration_test('failed NSFW edit preserves database and thumbnail files: ' . $nsfw . ($ignore_update ? ' / zero rows' : ''),
      static function () use ($status, $before, $files_before, $failure_db, $image_post_id, $webroot, $ignore_update): bool {
        clearstatcache();
        $files_after = [];
        foreach (glob($webroot . '/img/*') ?: [] as $path) if (is_file($path)) $files_after[$path] = hash_file('sha256', $path);
        return $status === ($ignore_update ? 409 : 500) && $files_before === $files_after
          && $failure_db->query('SELECT nsfw, thumbnail FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC) === $before;
      }
    );
  };
  $check_failed_nsfw_edit('1');
  $check_failed_nsfw_edit('1', true);
  [$image_nsfw_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$image_post_id, 'name' => 'Image test', 'mail' => '', 'url' => '',
    'sub' => 'Image subject', 'com' => "画像付き投稿の本文です\n二行目です", 'pwd' => 'image-pass',
    'sodane' => '0', 'nsfw' => '1', 'token' => $token,
    'edit_image_state' => edit_image_state($image_edit_form_body),
  ]);
  $nsfw_image_row = $db->query('SELECT nsfw, thumbnail FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  $nsfw_thumbnail = (string)($nsfw_image_row['thumbnail'] ?? '');
  integration_test('comment edit can enable NSFW and refresh the thumbnail', static function () use ($image_nsfw_status, $nsfw_image_row, $nsfw_thumbnail, $webroot): bool {
    return $image_nsfw_status === 200 && (int)$nsfw_image_row['nsfw'] === 1
      && $nsfw_thumbnail !== '' && is_file($webroot . '/img/' . $nsfw_thumbnail);
  });

  $nsfw_edit_original_config = (string)file_get_contents($webroot . '/config.local.php');
  try {
    foreach (['eda', 'monoreita'] as $nsfw_edit_theme) {
      $disabled_nsfw_config = str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $nsfw_edit_theme . "'],", $nsfw_edit_original_config);
      $disabled_nsfw_config = str_replace("'image_upload' => true,",
        "'image_upload' => true, 'nsfw' => false,", $disabled_nsfw_config);
      file_put_contents($webroot . '/config.local.php', $disabled_nsfw_config);
      foreach ([false, true] as $admin) {
        integration_test('disabled NSFW edits preserve stored image state: ' . $nsfw_edit_theme . ($admin ? ' / admin' : ' / owner'),
          static function () use ($db, $webroot, $root, $base_url, $cookie_jar, $edit_fixture, $admin): bool {
            $columns = array_keys($edit_fixture);
            $db->prepare('INSERT INTO board_log (' . implode(',', $columns) . ') VALUES ('
              . implode(',', array_fill(0, count($columns), '?')) . ')')->execute(array_values($edit_fixture));
            $id = (int)$db->lastInsertId();
            $picture = 'disabled-nsfw-' . $id . '.png';
            $thumbnail = 'disabled-nsfw-' . $id . '-blur.png';
            try {
              $image = imagecreatetruecolor(2, 2);
              imagepng($image, $webroot . '/img/' . $picture);
              imagepng($image, $webroot . '/img/' . $thumbnail);
              $picture_hash = hash_file('sha256', $webroot . '/img/' . $picture);
              $thumbnail_hash = hash_file('sha256', $webroot . '/img/' . $thumbnail);
              foreach ([1, 0] as $stored_nsfw) {
                $stored_thumbnail = $stored_nsfw ? $thumbnail : '';
                $db->prepare('UPDATE board_log SET picfile=?, nsfw=?, thumbnail=? WHERE tid=?')
                  ->execute([$picture, $stored_nsfw, $stored_thumbnail, $id]);
                [$form_status, $form] = $admin
                  ? http_request($base_url . '?mode=admin_edit&id=' . $id, $cookie_jar)
                  : http_request($base_url . '?mode=edit', $cookie_jar, ['delno' => (string)$id, 'pwd' => 'image-pass']);
                if ($form_status !== 200 || str_contains($form, 'id="edit_nsfw"')) return false;
                preg_match('/name="token" value="([^"]+)"/', $form, $token_match);
                $comment = 'NSFW機能を無効にした状態で本文を編集します。' . $stored_nsfw;
                [$edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
                  'e_no' => (string)$id, 'name' => 'Image test', 'mail' => '', 'url' => '',
                  'sub' => 'NSFW disabled edit', 'com' => $comment, 'pwd' => $admin ? '' : 'image-pass',
                  'token' => $token_match[1] ?? '', 'admin_edit' => $admin ? '1' : '0',
                  'edit_image_state' => edit_image_state($form), 'nsfw' => (string)(1 - $stored_nsfw),
                ]);
                $edited = $db->query('SELECT picfile, nsfw, thumbnail, com FROM board_log WHERE tid=' . $id)->fetch(PDO::FETCH_ASSOC);
                clearstatcache();
                if ($edit_status !== 200 || $edited['com'] !== $comment
                  || (int)$edited['nsfw'] !== $stored_nsfw || $edited['thumbnail'] !== $stored_thumbnail
                  || $edited['picfile'] !== $picture || !is_file($webroot . '/img/' . $thumbnail)
                  || hash_file('sha256', $webroot . '/img/' . $picture) !== $picture_hash
                  || hash_file('sha256', $webroot . '/img/' . $thumbnail) !== $thumbnail_hash) return false;
                [$page_status, $page] = http_request($base_url . '?resno=' . $id, $root . '/nsfw-edit-public-cookies.txt');
                preg_match('/<meta property="og:image" content="([^"]+)"/', $page, $image_match);
                if ($page_status !== 200 || !str_ends_with($image_match[1] ?? '',
                  '/img/' . rawurlencode($stored_nsfw ? $thumbnail : $picture))) return false;
              }
              return true;
            } finally {
              $db->exec('DELETE FROM board_log WHERE tid=' . $id);
              foreach ([$picture, $thumbnail] as $file) if (is_file($webroot . '/img/' . $file)) unlink($webroot . '/img/' . $file);
            }
          });
      }
    }
  } finally {
    file_put_contents($webroot . '/config.local.php', $nsfw_edit_original_config);
  }

  // 一時テストDBだけを更新し、旧データなどでサムネイルが未登録の場合も検証する。
  $ogp_update = $db->prepare('UPDATE board_log SET nsfw = ?, thumbnail = ? WHERE tid = ?');
  try {
    foreach ([
      'NSFW with empty thumbnail' => [1, '', ''],
      'NSFW with null thumbnail' => [1, null, ''],
      'NSFW with blurred thumbnail' => [1, $nsfw_thumbnail, $nsfw_thumbnail],
      'safe original image' => [0, '', $image_name],
    ] as $case => [$nsfw_state, $thumbnail_name, $expected_image]) {
      $ogp_update->execute([$nsfw_state, $thumbnail_name, $image_post_id]);
      [$ogp_status, $ogp_body] = http_request(
        $base_url . '?resno=' . $image_post_id, $root . '/ogp-anonymous-cookies.txt'
      );
      integration_test('SNS image metadata: ' . $case, static function () use (
        $ogp_status, $ogp_body, $expected_image
      ): bool {
        if ($ogp_status !== 200) return false;
        $tags = [];
        preg_match_all('/<meta\s+(?:property|name)="(?:og:image|twitter:image)"\s+content="([^"]*)"/', $ogp_body, $tags);
        if ($expected_image === '') {
          return $tags[1] === [] && str_contains($ogp_body, 'name="twitter:card" content="summary"');
        }
        return count($tags[1]) === 2 && $tags[1][0] === $tags[1][1]
          && str_ends_with($tags[1][0], '/img/' . rawurlencode($expected_image))
          && str_contains($ogp_body, 'name="twitter:card" content="summary_large_image"');
      });
    }
  } finally {
    $ogp_update->execute([$nsfw_image_row['nsfw'], $nsfw_image_row['thumbnail'], $image_post_id]);
  }

  $ogp_alt_original_config = (string)file_get_contents($webroot . '/config.local.php');
  $ogp_alt_original = $db->query('SELECT picfile, image_alt, nsfw, thumbnail FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  $ogp_alt_update = $db->prepare('UPDATE board_log SET picfile = ?, image_alt = ?, nsfw = ?, thumbnail = ? WHERE tid = ?');
  try {
    foreach (['eda', 'monoreita'] as $ogp_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $ogp_theme . "'],", $config_local));
      $ogp_alt_results = [];
      $canonical_thread_url = 'http://localhost/index.php?resno=' . $image_post_id;
      foreach ([
        [$image_name, '0', 0, '', '0'],
        [$image_name, '0', 1, $nsfw_thumbnail, '0'],
        [$image_name, '', 0, '', 'Image subject'],
        [$image_name, '説明 & <画像> "引用"', 0, '', '説明 & <画像> "引用"'],
        ['', '0', 0, '', null],
        [$image_name, '0', 1, '', null],
      ] as [$picfile, $description, $nsfw, $thumbnail, $expected_alt]) {
        $ogp_alt_update->execute([$picfile, $description, $nsfw, $thumbnail, $image_post_id]);
        [$status, $body] = http_request($base_url . '?resno=' . $image_post_id, $root . '/ogp-anonymous-cookies.txt');
        $expected_image = $expected_alt === null ? null
          : 'http://localhost/img/' . rawurlencode($nsfw ? $thumbnail : $picfile);
        $ogp_alt_results[] = $status === 200
          && str_contains($body, 'property="og:url" content="' . $canonical_thread_url . '"')
          && ($expected_image === null
            ? !str_contains($body, 'property="og:image:alt"') && !str_contains($body, 'property="og:image"')
              && !str_contains($body, 'name="twitter:image"')
              && str_contains($body, 'name="twitter:card" content="summary"')
            : str_contains($body, 'property="og:image:alt" content="'
                . htmlspecialchars($expected_alt, ENT_QUOTES, 'UTF-8') . '"')
              && str_contains($body, 'property="og:image" content="' . $expected_image . '"')
              && str_contains($body, 'name="twitter:image" content="' . $expected_image . '"')
              && str_contains($body, 'name="twitter:card" content="summary_large_image"'));
      }
      integration_test('OGP metadata renders canonical URLs and escaped descriptions: ' . $ogp_theme,
        static fn (): bool => !in_array(false, $ogp_alt_results, true));
    }
  } finally {
    $ogp_alt_update->execute([$ogp_alt_original['picfile'], $ogp_alt_original['image_alt'],
      $ogp_alt_original['nsfw'], $ogp_alt_original['thumbnail'], $image_post_id]);
    file_put_contents($webroot . '/config.local.php', $ogp_alt_original_config);
  }

  [, $checked_edit_form_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'edit', 'delno' => (string)$image_post_id, 'pwd' => 'image-pass',
  ]);
  integration_test('image edit form shows an enabled NSFW setting', static function () use ($checked_edit_form_body): bool {
    return preg_match('/id="edit_nsfw"[^>]*checked="checked"/', $checked_edit_form_body) === 1;
  });

  $check_failed_nsfw_edit('0');
  $check_failed_nsfw_edit('0', true);
  [$image_safe_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$image_post_id, 'name' => 'Image test', 'mail' => '', 'url' => '',
    'edit_image_state' => edit_image_state($checked_edit_form_body),
    'sub' => 'Image subject', 'com' => "画像付き投稿の本文です\n二行目です", 'pwd' => 'image-pass',
    'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ]);
  $safe_image_row = $db->query('SELECT nsfw, thumbnail FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  clearstatcache(true, $webroot . '/img/' . $nsfw_thumbnail);
  integration_test('comment edit can disable NSFW and remove an obsolete thumbnail', static function () use ($image_safe_status, $safe_image_row, $webroot, $nsfw_thumbnail): bool {
    return $image_safe_status === 200 && (int)$safe_image_row['nsfw'] === 0
      && (string)$safe_image_row['thumbnail'] === ''
      && !is_file($webroot . '/img/' . $nsfw_thumbnail);
  });

  [, $safe_edit_form_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'edit', 'delno' => (string)$image_post_id, 'pwd' => 'image-pass',
  ]);
  http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$image_post_id, 'name' => 'Image test', 'mail' => '', 'url' => '',
    'edit_image_state' => edit_image_state($safe_edit_form_body),
    'sub' => 'Image subject', 'com' => "画像付き投稿の本文です\n二行目です", 'pwd' => 'image-pass',
    'sodane' => '0', 'nsfw' => '1', 'token' => $token,
  ]);
  $continued_from_thumbnail = (string)$db->query('SELECT thumbnail FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();

  $replacement_base = 'replacement-' . bin2hex(random_bytes(6));
  $paint_seconds_before = (int)$db->query('SELECT psec FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
  $db->exec("UPDATE board_log SET tool = 'Klecks' WHERE tid = " . $image_post_id);
  $resized_replacement = imagecreatetruecolor(17, 11);
  imagepng($resized_replacement, $webroot . '/tmp/' . $replacement_base . '.png');
  unset($resized_replacement);
  file_put_contents($webroot . '/tmp/' . $replacement_base . '.pch', 'replacement animation');
  file_put_contents($webroot . '/tmp/' . $replacement_base . '.psd', 'replacement layers');
  $replacement_old_psd = pathinfo((string)$image_row['picfile'], PATHINFO_FILENAME) . '.psd';
  file_put_contents($webroot . '/img/' . $replacement_old_psd, 'old layers');
  $replacement_original_config = (string)file_get_contents($webroot . '/config.local.php');
  try {
    foreach (['eda', 'monoreita'] as $replacement_theme) {
      file_put_contents($webroot . '/config.local.php', str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $replacement_theme . "'],", $replacement_original_config));
      foreach ([['neo', '', 400, 'パスワード（削除キー）を入力してください。'],
        ['chicken', 'wrong-password', 403, 'パスワードが間違っています。']] as [$auth_tool, $auth_password, $auth_status, $auth_message]) {
        $before_auth = $db->query('SELECT * FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
        [$auth_response_status, $auth_body] = http_request($base_url, $cookie_jar, [
          'mode' => 'contpaint', 'type' => 'rep', 'no' => (string)$image_post_id, 'pwd' => $auth_password,
          'picw' => '300', 'pich' => '300', 'img' => (string)$image_row['picfile'], 'ctype' => 'img',
          'tools' => $auth_tool, 'anime' => 'true',
        ]);
        integration_test('continuation reports password errors clearly: ' . $replacement_theme . '/' . $auth_tool,
          static function () use ($auth_response_status, $auth_status, $auth_body, $auth_message, $before_auth, $db, $image_post_id): bool {
            return $auth_response_status === $auth_status && str_contains($auth_body, $auth_message)
              && !str_contains($auth_body, 'The specified post could not be found or')
              && $db->query('SELECT * FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC) === $before_auth;
          });
      }
      foreach (['neo', 'chicken', 'klecks', 'tegaki', 'axnos'] as $replacement_tool) {
        [$tool_status, $tool_body] = http_request($base_url, $cookie_jar, [
          'mode' => 'contpaint', 'type' => 'rep', 'no' => (string)$image_post_id, 'pwd' => 'image-pass',
          'picw' => '300', 'pich' => '300', 'img' => (string)$image_row['picfile'], 'ctype' => 'img',
          'tools' => $replacement_tool, 'anime' => 'true',
        ]);
        $safe_submission = str_contains($tool_body, 'formData.append("token", "' . $token . '")');
        if (in_array($replacement_tool, ['neo', 'chicken'], true)) {
          preg_match('/repcode=([a-f0-9]{32})/', $tool_body, $form_code_match);
          [$form_status, $form_body] = http_request($base_url . '?' . http_build_query([
            'mode' => 'picrep_form', 'no' => $image_post_id, 'repcode' => $form_code_match[1] ?? '', 'stime' => '300',
          ]), $cookie_jar);
          $safe_submission = str_contains($tool_body, 'mode=picrep_form&') && $form_status === 200
            && str_contains($form_body, 'method="post"')
            && str_contains($form_body, 'name="mode" value="picrep"')
            && str_contains($form_body, 'name="token" value="' . $token . '"')
            && $db->query('SELECT picfile FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn() === $image_row['picfile']
            && is_file($webroot . '/tmp/' . $replacement_base . '.png');
        }
        integration_test('drawing replacement uses a CSRF protected submission: ' . $replacement_theme . '/' . $replacement_tool,
          static fn(): bool => $tool_status === 200 && $safe_submission);
      }
    }
  } finally {
    file_put_contents($webroot . '/config.local.php', $replacement_original_config);
  }
  [$replacement_authorization_status, $replacement_authorization_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'contpaint', 'type' => 'rep', 'no' => (string)$image_post_id, 'pwd' => 'image-pass',
    'picw' => '300', 'pich' => '300', 'img' => (string)$image_row['picfile'], 'ctype' => 'img',
    'tools' => 'neo', 'anime' => 'true',
  ]);
  preg_match('/repcode=([a-f0-9]{32})/', $replacement_authorization_body, $replacement_code_match);
  $replacement_code = (string)($replacement_code_match[1] ?? '');
  $replacement_owner = cookie_value($cookie_jar, 'usercode');
  $replacement_metadata = "127.0.0.1\tlocalhost\tagent\t.png\t{$replacement_owner}\t{$replacement_code}\t200\t260\t0\tneo";
  file_put_contents($webroot . '/tmp/' . $replacement_base . '.dat', $replacement_metadata);
  $replacement_request = [
    'mode' => 'picrep', 'no' => (string)$image_post_id, 'repcode' => $replacement_code,
    'stime' => '300', 'nsfw' => '0', 'token' => $token,
  ];
  // 拒否した要求では投稿・一時画像・認可を維持し、本人が再試行できることも確認する。
  foreach (['GET', 'missing token', 'invalid token', 'foreign origin', 'foreign code', 'foreign owner', 'hidden post', 'hidden parent'] as $attack) {
    $request = $replacement_request;
    $origin = 'http://localhost';
    if ($attack === 'missing token') unset($request['token']);
    if ($attack === 'invalid token') $request['token'] = 'invalid';
    if ($attack === 'foreign origin') $origin = 'https://attacker.example';
    if ($attack === 'foreign code') $request['repcode'] = str_repeat('a', 32);
    if ($attack === 'foreign owner') {
      file_put_contents($webroot . '/tmp/' . $replacement_base . '.dat', str_replace("\t{$replacement_owner}\t", "\tforeign-owner\t", $replacement_metadata));
    }
    if ($attack === 'hidden post') $db->exec('UPDATE board_log SET invz = 1 WHERE tid = ' . $image_post_id);
    if ($attack === 'hidden parent') {
      $db->exec('UPDATE board_log SET thread = 0, parent = ' . $post_id . ' WHERE tid = ' . $image_post_id);
      $db->exec('UPDATE board_log SET invz = 1 WHERE tid = ' . $post_id);
    }
    $replacement_files_before = [];
    foreach (array_merge(
      glob($webroot . '/img/' . pathinfo((string)$image_row['picfile'], PATHINFO_FILENAME) . '.*') ?: [],
      glob($webroot . '/tmp/' . $replacement_base . '.*') ?: [],
      [$webroot . '/img/' . $continued_from_thumbnail]
    ) as $path) {
      if (is_file($path)) $replacement_files_before[$path] = hash_file('sha256', $path);
    }
    $replacement_row_before = $db->query('SELECT * FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
    [$attack_status] = http_request(
      $attack === 'GET' ? $base_url . '?' . http_build_query($replacement_request) : $base_url,
      $cookie_jar, $attack === 'GET' ? null : $request, '127.0.0.1', $origin
    );
    $unchanged_picfile = $db->query('SELECT picfile FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
    $replacement_row_after = $db->query('SELECT * FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
    integration_test('image replacement rejects ' . $attack . ' without changing files', static function () use (
      $attack, $attack_status, $unchanged_picfile, $image_row, $webroot, $replacement_base,
      $replacement_files_before, $replacement_row_before, $replacement_row_after
    ): bool {
      foreach ($replacement_files_before as $path => $hash) {
        if (!is_file($path) || hash_file('sha256', $path) !== $hash) return false;
      }
      return in_array($attack_status, in_array($attack, ['hidden post', 'hidden parent'], true) ? [404] : [400, 403], true)
        && $replacement_row_before === $replacement_row_after
        && $unchanged_picfile === $image_row['picfile']
        && is_file($webroot . '/img/' . $image_row['picfile'])
        && is_file($webroot . '/tmp/' . $replacement_base . '.png')
        && is_file($webroot . '/tmp/' . $replacement_base . '.pch')
        && is_file($webroot . '/tmp/' . $replacement_base . '.psd');
    });
    if ($attack === 'foreign owner') file_put_contents($webroot . '/tmp/' . $replacement_base . '.dat', $replacement_metadata);
    if ($attack === 'hidden post') $db->exec('UPDATE board_log SET invz = 0 WHERE tid = ' . $image_post_id);
    if ($attack === 'hidden parent') {
      $db->exec('UPDATE board_log SET thread = 1, parent = NULL WHERE tid = ' . $image_post_id);
      $db->exec('UPDATE board_log SET invz = 0 WHERE tid = ' . $post_id);
    }
  }
  try {
    file_put_contents($webroot . '/config.local.php', str_replace("    'image_upload' => true,",
      "    'image_upload' => true,\n    'csrf' => false,", $replacement_original_config));
    foreach (['missing token', 'foreign origin'] as $attack) {
      $request = $replacement_request;
      if ($attack === 'missing token') unset($request['token']);
      [$attack_status] = http_request($base_url, $cookie_jar, $request, '127.0.0.1',
        $attack === 'foreign origin' ? 'https://attacker.example' : 'http://localhost');
      integration_test('image replacement stays protected when posting CSRF is disabled: ' . $attack,
        static fn(): bool => $attack_status === 403
          && $db->query('SELECT picfile FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn() === $image_row['picfile']
          && is_file($webroot . '/tmp/' . $replacement_base . '.png'));
    }
  } finally {
    file_put_contents($webroot . '/config.local.php', $replacement_original_config);
  }
  if (!replace_cookie_value($cookie_jar, 'pwd_cookie', 'another-post-pass')) {
    throw new RuntimeException('Could not prepare a mismatched saved password');
  }
  [$replacement_status, $replacement_body] = http_request(
    $base_url,
    $cookie_jar,
    $replacement_request
  );
  $replaced_image_row = $db->query('SELECT picfile, pchfile, nsfw, thumbnail, img_w, img_h, tool FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  [$replacement_page_status, $replacement_page_body] = http_request($base_url . '?resno=' . $image_post_id, $cookie_jar);
  integration_test('image replacement updates tool from saved metadata and restores animation link', static function () use (
    $replacement_status, $replaced_image_row, $replacement_page_status, $replacement_page_body, $replacement_base
  ): bool {
    return $replacement_status === 200 && is_array($replaced_image_row)
      && $replaced_image_row['tool'] === 'PaintBBS NEO' && $replacement_page_status === 200
      && str_contains($replacement_page_body, 'PaintBBS NEO')
      && str_contains($replacement_page_body, '?mode=anime&amp;pch=' . $replacement_base . '.pch');
  });
  integration_test('image replacement updates stored dimensions after canvas resize', static function () use (
    $replacement_status, $replaced_image_row
  ): bool {
    return $replacement_status === 200 && is_array($replaced_image_row)
      && (int)$replaced_image_row['img_w'] === 17 && (int)$replaced_image_row['img_h'] === 11;
  });
  $replacement_thumbnail = (string)($replaced_image_row['thumbnail'] ?? '');
  clearstatcache(true, $webroot . '/img/' . $continued_from_thumbnail);
  integration_test('continued NSFW drawing can become safe with a fresh thumbnail', static function () use (
    $replacement_authorization_status, $replacement_authorization_body, $replacement_status,
    $replacement_body, $replaced_image_row, $replacement_base,
    $replacement_thumbnail, $continued_from_thumbnail, $webroot, $replacement_old_psd
  ): bool {
    return $replacement_authorization_status === 200
      && !str_contains($replacement_authorization_body, '&amp;pwd=')
      && !str_contains($replacement_authorization_body, 'enc_pwd')
      && $replacement_status === 200 && is_array($replaced_image_row)
      && $replaced_image_row['picfile'] === $replacement_base . '.png'
      && $replaced_image_row['pchfile'] === $replacement_base . '.pch'
      && is_file($webroot . '/img/' . $replacement_base . '.psd')
      && file_get_contents($webroot . '/img/' . $replacement_base . '.psd') === 'replacement layers'
      && !is_file($webroot . '/tmp/' . $replacement_base . '.psd')
      && !is_file($webroot . '/img/' . $replacement_old_psd)
      && (int)$replaced_image_row['nsfw'] === 0
      && $replacement_thumbnail !== ''
      && str_starts_with($replacement_thumbnail, $replacement_base . '_thumb_safe_')
      && is_file($webroot . '/img/' . $replacement_thumbnail)
      && !is_file($webroot . '/img/' . $continued_from_thumbnail)
      && str_contains($replacement_body, 'action="index.php?mode=editexec"')
      && preg_match('/name="pwd"[^>]+value="image-pass"/', $replacement_body) === 1
      && str_contains($replacement_body, 'src="img/' . $replacement_thumbnail . '"')
      && str_contains($replacement_body, 'id="edit_nsfw"');
  });

  preg_match('/name="token" value="([^"]+)"/', $replacement_body, $replacement_token_match);
  $replacement_edit_token = html_entity_decode(
    (string)($replacement_token_match[1] ?? ''), ENT_QUOTES, 'UTF-8'
  );
  $continued_subject = 'Continued drawing subject ' . $marker;
  $continued_comment = "続き描き後に更新した本文です\n{$marker}";
  [$continued_edit_status] = http_request($base_url . '?mode=editexec', $cookie_jar, [
    'mode' => 'editexec', 'e_no' => (string)$image_post_id, 'name' => 'Continued artist#trip-key',
    'mail' => 'continued@example.com', 'url' => 'https://example.com/continued',
    'sub' => $continued_subject, 'com' => $continued_comment, 'pwd' => 'image-pass',
    'sodane' => '0', 'nsfw' => '0', 'token' => $replacement_edit_token,
    'edit_image_state' => edit_image_state($replacement_body),
  ]);
  $continued_content = $db->query(
    'SELECT a_name, mail, a_url, sub, com FROM board_log WHERE tid = ' . $image_post_id
  )->fetch(PDO::FETCH_ASSOC);
  integration_test('comment fields submitted after continued drawing are stored', static function () use (
    $continued_edit_status, $continued_content, $continued_subject, $continued_comment
  ): bool {
    return $continued_edit_status === 200 && is_array($continued_content)
      && str_starts_with((string)$continued_content['a_name'], 'Continued artist ◆')
      && $continued_content['mail'] === 'continued@example.com'
      && $continued_content['a_url'] === 'https://example.com/continued'
      && $continued_content['sub'] === $continued_subject
      && $continued_content['com'] === $continued_comment;
  });

  // 別ブラウザー相当のセッションで同じ画像から描画を開始し、後から保存する側を用意する。
  $stale_drawing_cookies = $root . '/stale-drawing-cookies.txt';
  [$stale_form_status, $stale_form_body] = http_request($base_url, $stale_drawing_cookies, [
    'mode' => 'contpaint', 'type' => 'rep', 'no' => (string)$image_post_id, 'pwd' => 'image-pass',
    'img' => (string)$replaced_image_row['picfile'], 'ctype' => 'img', 'tools' => 'neo',
    'picw' => '300', 'pich' => '300', 'anime' => 'true',
  ]);
  preg_match('/repcode=([a-f0-9]{32})/', $stale_form_body, $stale_code_match);
  $stale_code = (string)($stale_code_match[1] ?? '');
  $stale_session = (string)cookie_value($stale_drawing_cookies, 'noreita_session');
  $stale_owner = (string)cookie_value($stale_drawing_cookies, 'usercode');
  $stale_base = 'stale-drawing-' . bin2hex(random_bytes(6));
  copy($animation_png, $webroot . '/tmp/' . $stale_base . '.png');
  file_put_contents($webroot . '/tmp/' . $stale_base . '.pch', 'stale replay');
  file_put_contents($webroot . '/tmp/' . $stale_base . '.psd', 'stale layers');
  file_put_contents($webroot . '/tmp/' . $stale_base . '.dat',
    "127.0.0.1\tlocalhost\tagent\t.png\t{$stale_owner}\t{$stale_code}\t200\t260\t0\tneo");
  integration_test('independent sessions can start replacing the same current image', static fn(): bool =>
    $stale_form_status === 200 && $stale_code !== '' && $stale_session !== ''
      && $stale_session !== cookie_value($cookie_jar, 'noreita_session'));

  // Tegakiは画像からの続き描きではリプレイを生成しない。そのためPNGだけを
  // saveimageへ送信してから、POSTのpicrepで差し替える実際の経路を確認する。
  [$tegaki_continue_form_status, $tegaki_continue_form_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'contpaint', 'type' => 'rep', 'no' => (string)$image_post_id, 'pwd' => 'image-pass',
    'picw' => '300', 'pich' => '300', 'img' => (string)($replaced_image_row['picfile'] ?? ''),
    'ctype' => 'img', 'tools' => 'tegaki', 'anime' => 'true',
  ]);
  preg_match('/formData\\.append\\("repcode",\\s*"([a-f0-9]{32})"\\)/', $tegaki_continue_form_body, $tegaki_repcode_match);
  preg_match('/formData\\.append\\("no",\\s*"([0-9]+)"\\)/', $tegaki_continue_form_body, $tegaki_post_id_match);
  $tegaki_replacement_code = (string)($tegaki_repcode_match[1] ?? '');
  $tegaki_replacement_post_id = (string)($tegaki_post_id_match[1] ?? '');
  $paint_seconds_after = (int)$db->query('SELECT psec FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
  integration_test('image replacement adds elapsed drawing time', static function () use ($paint_seconds_before, $paint_seconds_after): bool {
    return $paint_seconds_after === $paint_seconds_before + 60;
  });
  [$tegaki_save_status, $tegaki_save_body] = http_request(
    $base_url . '?mode=saveimage&tool=tegaki',
    $cookie_jar,
    [
      'picture' => new CURLFile($animation_png, 'image/png', 'continued-drawing.png'),
      'tool' => 'tegaki', 'repcode' => $tegaki_replacement_code,
      'stime' => (string)(time() + 3600), 'resto' => '0',
    ]
  );
  [$tegaki_replace_status, $tegaki_replace_body] = http_request($base_url, $cookie_jar, [
    'mode' => 'picrep', 'no' => $tegaki_replacement_post_id, 'repcode' => $tegaki_replacement_code,
    'nsfw' => '0', 'paint_picrep' => 'true', 'token' => $token,
  ]);
  $tegaki_replaced_row = $db->query(
    'SELECT picfile, pchfile FROM board_log WHERE tid = ' . $image_post_id
  )->fetch(PDO::FETCH_ASSOC);
  $paint_seconds_after_future_start = (int)$db->query('SELECT psec FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn();
  integration_test('future drawing start does not subtract accumulated painting time', static function () use (
    $tegaki_save_status, $tegaki_replace_status, $paint_seconds_after, $paint_seconds_after_future_start
  ): bool {
    return $tegaki_save_status === 200 && $tegaki_replace_status === 200
      && $paint_seconds_after_future_start === $paint_seconds_after;
  });
  integration_test('Tegaki continuation saves its PNG and opens the replacement edit form', static function () use (
    $tegaki_continue_form_status, $tegaki_continue_form_body, $tegaki_replacement_code, $tegaki_replacement_post_id,
    $tegaki_save_status, $tegaki_save_body, $tegaki_replace_status, $tegaki_replace_body,
    $tegaki_replaced_row, $webroot, $image_post_id
  ): bool {
    $tegaki_base = pathinfo((string)($tegaki_replaced_row['picfile'] ?? ''), PATHINFO_FILENAME);
    return $tegaki_continue_form_status === 200
      && str_contains($tegaki_continue_form_body, 'saveReplay:  false')
      && $tegaki_replacement_code !== ''
      && $tegaki_replacement_post_id === (string)$image_post_id
      && $tegaki_save_status === 200 && $tegaki_save_body === 'ok'
      && $tegaki_replace_status === 200 && is_array($tegaki_replaced_row)
      && preg_match('/^\\d{16}\\.png$/D', (string)$tegaki_replaced_row['picfile']) === 1
      && $tegaki_replaced_row['pchfile'] === ''
      && is_file($webroot . '/img/' . $tegaki_replaced_row['picfile'])
      && str_contains($tegaki_replace_body, 'action="index.php?mode=editexec"')
      && $tegaki_base !== '';
  });

  $winning_row = $db->query('SELECT * FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  $conflict_files = [];
  foreach (array_merge(
    glob($webroot . '/img/' . pathinfo((string)$winning_row['picfile'], PATHINFO_FILENAME) . '*') ?: [],
    glob($webroot . '/tmp/' . $stale_base . '.*') ?: []
  ) as $path) $conflict_files[$path] = hash_file('sha256', $path);
  [$stale_status] = http_request($base_url, $stale_drawing_cookies, [
    'mode' => 'picrep', 'no' => (string)$image_post_id, 'repcode' => $stale_code,
    'token' => hash('sha256', $stale_session), 'nsfw' => '0',
  ]);
  $row_after_stale_save = $db->query('SELECT * FROM board_log WHERE tid = ' . $image_post_id)->fetch(PDO::FETCH_ASSOC);
  integration_test('stale drawing cannot overwrite another session image or remove pending files', static function () use (
    $stale_status, $winning_row, $row_after_stale_save, $conflict_files
  ): bool {
    if ($stale_status !== 409 || $winning_row !== $row_after_stale_save || count($conflict_files) < 5) return false;
    foreach ($conflict_files as $path => $hash) {
      if (!is_file($path) || hash_file('sha256', $path) !== $hash) return false;
    }
    return true;
  });

  [$admin_page_one_status, $admin_page_one_body] = http_request($base_url . '?mode=admin&page=1', $cookie_jar);
  [$admin_page_two_status, $admin_page_two_body] = http_request($base_url . '?mode=admin&page=2', $cookie_jar);
  [$admin_filtered_status, $admin_filtered_body] = http_request($base_url . '?mode=admin&isAdministrator=no&page=1', $cookie_jar);
  [$admin_search_status, $admin_search_body] = http_request(
    $base_url . '?mode=admin&q=' . rawurlencode("Administrator's edit"), $cookie_jar
  );
  [$admin_invalid_filter_status] = http_request($base_url . '?mode=admin&image=invalid', $cookie_jar);
  [$admin_invalid_page_status] = http_request($base_url . '?mode=admin&page=invalid', $cookie_jar);
  [$admin_missing_page_status] = http_request($base_url . '?mode=admin&page=99', $cookie_jar);
  integration_test('administration pagination keeps thread pages separate and validates page numbers', static function () use (
    $admin_page_one_status, $admin_page_one_body, $admin_page_two_status, $admin_page_two_body,
    $admin_filtered_status, $admin_filtered_body, $admin_search_status, $admin_search_body,
    $admin_invalid_filter_status, $admin_invalid_page_status, $admin_missing_page_status, $image_post_id, $post_id
  ): bool {
    return $admin_page_one_status === 200 && $admin_page_two_status === 200
      && str_contains($admin_page_one_body, 'name="delno[]" value="' . $image_post_id . '"')
      && !str_contains($admin_page_one_body, 'name="delno[]" value="' . $post_id . '"')
      && str_contains($admin_page_one_body, 'page=2')
      && str_contains($admin_page_two_body, 'name="delno[]" value="' . $post_id . '"')
      && !str_contains($admin_page_two_body, 'name="delno[]" value="' . $image_post_id . '"')
      && str_contains($admin_page_two_body, 'page=1')
      && $admin_filtered_status === 200
      && str_contains($admin_filtered_body, 'isAdministrator=no')
      && str_contains($admin_filtered_body, 'page=2')
      && $admin_search_status === 200
      && str_contains($admin_search_body, 'name="delno[]" value="' . $post_id . '"')
      && !str_contains($admin_search_body, 'name="delno[]" value="' . $image_post_id . '"')
      && str_contains($admin_search_body, '検索結果')
      && $admin_invalid_filter_status === 400
      && $admin_invalid_page_status === 400 && $admin_missing_page_status === 404;
  });

  $admin_search_config_path = $webroot . '/config.local.php';
  $admin_search_config = (string)file_get_contents($admin_search_config_path);
  $admin_search_insert = $db->prepare("INSERT INTO board_log (thread, parent, sub, com) VALUES (?, ?, ?, '')");
  $admin_search_insert->execute([1, null, 'É-admin-filter parent']);
  $admin_search_parent = (int)$db->lastInsertId();
  $admin_search_insert->execute([0, $admin_search_parent, 'é-admin-filter match']);
  $admin_search_match = (int)$db->lastInsertId();
  $admin_search_insert->execute([0, $admin_search_parent, 'É-admin-filter sibling']);
  $admin_search_sibling = (int)$db->lastInsertId();
  try {
    foreach (['eda', 'monoreita'] as $theme) {
      file_put_contents($admin_search_config_path, str_replace("'paths' => ['theme' => 'starter'],",
        "'paths' => ['theme' => '" . $theme . "'],", $admin_search_config));
      integration_test('admin search only selects posts included in the result count: ' . $theme, static function () use (
        $base_url, $cookie_jar, $admin_search_parent, $admin_search_match, $admin_search_sibling
      ): bool {
        [$status, $body] = http_request($base_url . '?mode=admin&q=' . rawurlencode('é-admin-filter'), $cookie_jar);
        preg_match_all('/name="delno\[\]" value="(\d+)"/', $body, $checkboxes);
        return $status === 200 && preg_match('/検索結果\s+1件\s*\//u', $body) === 1
          && str_contains($body, '?mode=admin_post&amp;id=' . $admin_search_parent . '"')
          && str_contains($body, '?mode=admin_post&amp;id=' . $admin_search_sibling . '"')
          && $checkboxes[1] === [(string)$admin_search_match];
      });
    }
  } finally {
    $db->prepare('DELETE FROM board_log WHERE tid IN (?, ?, ?)')
      ->execute([$admin_search_parent, $admin_search_match, $admin_search_sibling]);
    file_put_contents($admin_search_config_path, $admin_search_config);
  }

  [$image_delete_status] = http_request($base_url, $cookie_jar, [
    'mode' => 'del', 'delno' => (string)$image_post_id, 'pwd' => 'image-pass',
  ]);
  clearstatcache(true, $webroot . '/img/' . $image_name);
  clearstatcache(true, $webroot . '/img/' . $image_base . '.pch');
  integration_test('deleting image post removes related files', static function () use ($image_delete_status, $db, $image_post_id, $webroot, $image_name, $image_base): bool {
    return $image_delete_status === 200
      && (int)$db->query('SELECT COUNT(*) FROM board_log WHERE tid = ' . $image_post_id)->fetchColumn() === 0
      && !is_file($webroot . '/img/' . $image_name)
      && !is_file($webroot . '/img/' . $image_base . '.pch');
  });

  [$admin_with_posts_status, $admin_with_posts_body] = http_request($base_url . '?mode=admin', $cookie_jar);
  integration_test('administration screen renders a checkbox for each post', static function () use ($admin_with_posts_status, $admin_with_posts_body, $post_id): bool {
    return $admin_with_posts_status === 200
      && str_contains($admin_with_posts_body, 'name="delno[]" value="' . $post_id . '"')
      && str_contains($admin_with_posts_body, 'mode=admin_post&amp;id=' . $post_id)
      && !str_contains($admin_with_posts_body, 'name="adminpass"');
  });

  $api_visibility_marker = 'api-parent-visibility-' . bin2hex(random_bytes(6));
  $api_reply_image = $api_visibility_marker . '.png';
  copy($animation_png, $webroot . '/img/' . $api_reply_image);
  $db->prepare('INSERT INTO board_log (thread, parent, comid, tree, age, a_name, sub, com, picfile, invz, pwd) VALUES (0, ?, 999, 1, 1, ?, ?, ?, ?, 0, ?)')
    ->execute([$post_id, 'API reply', $api_visibility_marker, $api_visibility_marker, $api_reply_image, password_hash('parent-reply-pass', PASSWORD_DEFAULT)]);
  $api_visibility_reply_id = (int)$db->lastInsertId();
  $check_api_parent_visibility = static function (string $state, bool $visible) use (
    $api_url, $cookie_jar, $post_id, $api_visibility_reply_id, $api_visibility_marker, $api_reply_image, $db
  ): void {
    foreach (['threads', 'thread', 'catalog', 'search'] as $mode) {
      [$status, $body] = http_request($api_url . '?' . http_build_query([
        'mode' => $mode, 'id' => $post_id, 'q' => $api_visibility_marker, 'target' => 'comment', 'per_page' => '100',
      ]), $cookie_jar);
      $response = json_decode($body, true);
      integration_test('API replies follow parent visibility: ' . $state . '/' . $mode, static function () use (
        $status, $body, $response, $mode, $visible, $api_visibility_marker, $api_reply_image, $api_visibility_reply_id, $db
      ): bool {
        $content = json_encode($response['items'] ?? [$response['thread'] ?? null, $response['replies'] ?? []]);
        if ($status !== (!$visible && $mode === 'thread' ? 404 : 200)
          || !is_array($response) || str_contains($content ?: '', $api_visibility_marker) !== $visible
          || str_contains($body, $api_reply_image) !== $visible
          || (int)$db->query('SELECT invz FROM board_log WHERE tid = ' . $api_visibility_reply_id)->fetchColumn() !== 0) return false;
        return $mode !== 'search' || ($response['pagination']['total'] ?? -1) === ($visible ? 1 : 0);
      });
    }
  };
  $check_html_parent_visibility = static function (string $state, bool $visible) use (
    $base_url, $webroot, $root, $cookie_jar, $api_visibility_reply_id, $api_visibility_marker, $api_reply_image
  ): void {
    $original_config = (string)file_get_contents($webroot . '/config.local.php');
    try {
      foreach (['eda', 'monoreita'] as $theme) {
        file_put_contents($webroot . '/config.local.php', str_replace(
          ["'paths' => ['theme' => 'starter'],", "'misskey_note' => false,"],
          ["'paths' => ['theme' => '" . $theme . "'],", "'misskey_note' => true,"], $original_config));
        $anonymous = $root . '/parent-reply-' . $theme . '-' . $state . '.txt';
        foreach (['article', 'continue form', 'continue POST'] as $route) {
          $url = $base_url . ($route === 'article' ? '?resno=' . $api_visibility_reply_id
            : ($route === 'continue form' ? '?mode=continue&no=' . rawurlencode($api_reply_image) : ''));
          $request = $route === 'continue POST' ? [
            'mode' => 'contpaint', 'type' => 'new', 'no' => (string)$api_visibility_reply_id,
            'img' => $api_reply_image, 'ctype' => 'img', 'tools' => 'neo', 'picw' => '300', 'pich' => '300',
          ] : null;
          [$status, $body] = http_request($url, $anonymous, $request);
          integration_test('HTML replies follow parent visibility: ' . $state . '/' . $theme . '/' . $route,
            static fn(): bool => $status === ($visible ? 200 : 404)
              && str_contains($body, $api_reply_image) === $visible
              && ($visible || (!str_contains($body, $api_visibility_marker) && !str_contains($body, 'property="og:image"'))));
        }
        [$public_status, $public_body] = http_request($base_url . '?mode=before_misskey_note&no=' . $api_visibility_reply_id, $anonymous);
        [$admin_status, $admin_body] = http_request($base_url . '?mode=before_misskey_note&no=' . $api_visibility_reply_id, $cookie_jar);
        $owner_token = hash('sha256', (string)cookie_value($anonymous, 'noreita_session'));
        [$owner_status, $owner_body] = http_request($base_url, $anonymous, [
          'mode' => 'misskey_note_edit_form', 'no' => (string)$api_visibility_reply_id,
          'pwd' => 'parent-reply-pass', 'token' => $owner_token,
        ]);
        integration_test('Misskey replies require authorization when parent is hidden: ' . $state . '/' . $theme,
          static fn(): bool => $public_status === 200 && $admin_status === 200 && $owner_status === 200
            && str_contains($public_body, $api_visibility_marker) === $visible
            && str_contains($public_body, $api_reply_image) === $visible
            && str_contains($admin_body, $api_visibility_marker) && str_contains($owner_body, $api_visibility_marker));
      }
    } finally {
      file_put_contents($webroot . '/config.local.php', $original_config);
    }
  };
  $check_api_parent_visibility('visible', true);
  $check_html_parent_visibility('visible', true);
  [$hide_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'hide', 'delno' => [(string)$post_id], 'token' => $token,
  ]);
  $hidden_value = (int)$db->query('SELECT invz FROM board_log WHERE tid = ' . $post_id)->fetchColumn();
  $check_api_parent_visibility('hidden', false);
  $check_html_parent_visibility('hidden', false);
  [$hidden_detail_status, $hidden_detail_body] = http_request(
    $base_url . '?mode=admin_post&id=' . $post_id, $cookie_jar
  );
  [$hidden_filter_status, $hidden_filter_body] = http_request(
    $base_url . '?mode=admin&visibility=hidden', $cookie_jar
  );
  [$hidden_search_status, $hidden_search_body] = http_request(
    $base_url . '?mode=search&tag=tag&search=' . rawurlencode($search_term), $cookie_jar
  );
  integration_test('administrator can hide checked posts and find them with the hidden filter', static function () use (
    $hide_status, $hidden_value, $hidden_detail_status, $hidden_detail_body,
    $hidden_filter_status, $hidden_filter_body, $hidden_search_status, $hidden_search_body, $post_id
  ): bool {
    return $hide_status === 302 && $hidden_value === 1
      && $hidden_detail_status === 200 && str_contains($hidden_detail_body, 'この記事を再表示')
      && $hidden_filter_status === 200
      && str_contains($hidden_filter_body, 'name="delno[]" value="' . $post_id . '"')
      && str_contains($hidden_filter_body, '非表示')
      && str_contains($hidden_filter_body, '選択した1件の記事を非表示にしました。')
      && $hidden_search_status === 200 && str_contains($hidden_search_body, '0件');
  });

  $hidden_uuid = (string)$db->query('SELECT uuid FROM board_log WHERE tid = ' . $post_id)->fetchColumn();
  foreach (['?resno=' . $post_id, '?mode=res&res=' . $post_id,
    '?mode=res&uuid=' . rawurlencode($hidden_uuid), '?resno=2147483647'] as $query) {
    [$private_status, $private_body] = http_request($base_url . $query, $root . '/anonymous-cookies.txt');
    integration_test('public response rejects hidden or missing posts: ' . $query, static function () use (
      $private_status, $private_body, $marker
    ): bool {
      return $private_status === 404 && !str_contains($private_body, $marker)
        && !str_contains($private_body, 'property="og:description"')
        && !str_contains($private_body, 'property="og:image"');
    });
  }

  [$show_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'show', 'delno' => [(string)$post_id], 'token' => $token,
  ]);
  $visible_value = (int)$db->query('SELECT invz FROM board_log WHERE tid = ' . $post_id)->fetchColumn();
  $check_api_parent_visibility('restored', true);
  $check_html_parent_visibility('restored', true);
  [$visible_admin_status, $visible_admin_body] = http_request($base_url . '?mode=admin', $cookie_jar);
  [$visible_search_status, $visible_search_body] = http_request(
    $base_url . '?mode=search&tag=tag&search=' . rawurlencode($search_term), $cookie_jar
  );
  integration_test('administrator can make checked posts visible again', static function () use (
    $show_status, $visible_value, $visible_admin_status, $visible_admin_body,
    $visible_search_status, $visible_search_body, $marker
  ): bool {
    return $show_status === 302 && $visible_value === 0
      && $visible_admin_status === 200 && str_contains($visible_admin_body, '選択した1件の記事を再表示しました。')
      && $visible_search_status === 200 && str_contains($visible_search_body, $marker);
  });

  [$delete_status] = http_request($base_url . '?mode=admin_manage', $cookie_jar, [
    'operation' => 'delete', 'delno' => [(string)$post_id], 'token' => $token,
  ]);
  $remaining = (int)$db->query('SELECT COUNT(*) FROM board_log WHERE tid = ' . $post_id)->fetchColumn();
  integration_test('administrator can delete checked posts without resending the password', static function () use ($delete_status, $remaining): bool {
    return $delete_status === 302 && $remaining === 0;
  });

  [$empty_status, $empty_body] = http_request($base_url . '?mode=search&tag=tag&search=' . rawurlencode($search_term), $cookie_jar);
  integration_test('deleted post disappears from search', static function () use ($empty_status, $empty_body): bool {
    return $empty_status === 200 && str_contains($empty_body, '0件');
  });

  $upload_source = $root . '/direct-upload.png';
  $upload_png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
  if ($upload_png === false || file_put_contents($upload_source, $upload_png) === false) {
    throw new RuntimeException('Could not create direct upload image.');
  }
  $upload_marker = 'direct-upload-' . bin2hex(random_bytes(6));
  // IHDRだけのPNGで検証順序を確認する。巨大な画像データは生成・展開しない。
  $upload_defaults = require $webroot . '/config.php';
  foreach ([
    'width' => [$upload_defaults['limits']['image_width'] + 1, 1, 'dimensions exceed the limit'],
    'height' => [1, $upload_defaults['limits']['image_height'] + 1, 'dimensions exceed the limit'],
    'invalid pixels' => [1, 1, 'Unsupported image format'],
  ] as $case => [$header_width, $header_height, $expected_error]) {
    $header = 'IHDR' . pack('NNCCCCC', $header_width, $header_height, 8, 2, 0, 0, 0);
    $header_file = $root . '/header-only.png';
    file_put_contents($header_file, "\x89PNG\r\n\x1a\n" . pack('N', 13) . $header . pack('N', crc32($header)));
    $before_rows = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
    $before_files = glob($webroot . '/img/*');
    [$dimension_status, $dimension_body] = http_request($base_url . '?mode=regist', $cookie_jar, [
      'mode' => 'regist', 'send' => '1', 'name' => 'upload-test', 'sub' => 'Invalid image',
      'com' => '画像の寸法検証 ' . $case, 'pwd' => 'upload-delete-pass', 'token' => $token,
      'image_upload' => new CURLFile($header_file, 'image/png', 'header-only.png'),
    ], accept_language: 'en');
    integration_test('upload validates dimensions before decoding: ' . $case, static function () use (
      $dimension_status, $dimension_body, $expected_error, $before_rows, $before_files, $db, $webroot
    ): bool {
      return $dimension_status === 400 && str_contains($dimension_body, $expected_error)
        && (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() === $before_rows
        && glob($webroot . '/img/*') === $before_files;
    });
  }
  if (function_exists('imagewebp')) {
    foreach (['width' => [4001, 1], 'height' => [1, 4001]] as $axis => [$frame_width, $frame_height]) {
      $frame_source = $root . '/oversized-frame.webp';
      $frame_image = imagecreatetruecolor($frame_width, $frame_height);
      imagewebp($frame_image, $frame_source, IMG_WEBP_LOSSLESS);
      unset($frame_image);
      $frame_data = (string)file_get_contents($frame_source);
      $chunks = substr($frame_data, 12);
      $frame = str_repeat("\0", 16) . $chunks;
      $body = 'WEBP' . 'VP8X' . pack('V', 10) . "\x02" . str_repeat("\0", 9)
        . 'ANIM' . pack('V', 6) . str_repeat("\0", 6)
        . 'ANMF' . pack('V', strlen($frame)) . $frame . (strlen($frame) % 2 ? "\0" : '');
      $source = $root . '/mismatched-frame.webp';
      file_put_contents($source, 'RIFF' . pack('V', strlen($body)) . $body);
      $before_rows = (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
      $before_files = glob($webroot . '/img/*');
      [$status] = http_request($base_url . '?mode=regist', $cookie_jar, [
        'send' => '1', 'name' => 'WebP test', 'sub' => 'WebP frame mismatch ' . $axis,
        'com' => 'WebP内部フレームの寸法検証 ' . $axis, 'pwd' => 'webp-pass', 'invz' => '0', 'token' => $token,
        'image_upload' => new CURLFile($source, 'image/webp', 'mismatch.webp'),
      ]);
      integration_test('animated WebP cannot conceal an oversized internal frame: ' . $axis,
        static fn (): bool => $status === 400
          && (int)$db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() === $before_rows
          && glob($webroot . '/img/*') === $before_files);
    }
  }
  [$direct_upload_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'upload-test', 'mail' => '', 'url' => '',
    'sub' => 'Direct image upload', 'com' => "画像アップロード {$upload_marker}", 'pwd' => 'upload-delete-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
    'image_upload' => new CURLFile($upload_source, 'image/png', 'untrusted-client-name.png'),
  ]);
  $upload_row_statement = $db->prepare('SELECT picfile, img_w, img_h, tool, thumbnail FROM board_log WHERE com = :comment LIMIT 1');
  $upload_row_statement->execute([':comment' => "画像アップロード {$upload_marker}"]);
  $upload_row = $upload_row_statement->fetch(PDO::FETCH_ASSOC);
  $upload_row_statement->closeCursor();
  integration_test('direct image upload uses an oekaki-style generated filename', static function () use (
    $direct_upload_status, $upload_row, $webroot
  ): bool {
    $extension = function_exists('imagewebp') ? 'webp' : 'png';
    return $direct_upload_status === 200 && is_array($upload_row)
      && preg_match('/^\\d{16}\\.' . $extension . '$/D', (string)$upload_row['picfile']) === 1
      && (int)$upload_row['img_w'] === 1 && (int)$upload_row['img_h'] === 1
      && $upload_row['tool'] === 'Upload' && $upload_row['thumbnail'] === ''
      && is_file($webroot . '/img/' . $upload_row['picfile']);
  });

  $resize_upload_source = $root . '/direct-upload-resize.png';
  $resize_canvas = imagecreatetruecolor(4, 2);
  if ($resize_canvas === false || !imagepng($resize_canvas, $resize_upload_source)) {
    throw new RuntimeException('Could not create resizable direct upload image.');
  }
  unset($resize_canvas);
  $resize_upload_comment = 'direct-upload-resize-' . bin2hex(random_bytes(6));
  [$resize_upload_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'upload-test', 'mail' => '', 'url' => '',
    'sub' => 'Resized direct image upload', 'com' => $resize_upload_comment, 'pwd' => 'upload-delete-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
    'image_upload' => new CURLFile($resize_upload_source, 'image/png', 'large-source.png'),
  ]);
  $resize_upload_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $resize_upload_statement = $resize_upload_db->prepare('SELECT picfile, img_w, img_h FROM board_log WHERE com = :comment LIMIT 1');
  $resize_upload_statement->execute([':comment' => $resize_upload_comment]);
  $resize_upload_row = $resize_upload_statement->fetch(PDO::FETCH_ASSOC);
  $resize_upload_statement->closeCursor();
  integration_test('direct image upload is resized and converted to WebP when available', static function () use (
    $resize_upload_status, $resize_upload_row, $webroot
  ): bool {
    if ($resize_upload_status !== 200 || !is_array($resize_upload_row)) return false;
    $path = $webroot . '/img/' . $resize_upload_row['picfile'];
    $image = @getimagesize($path);
    $extension = function_exists('imagewebp') ? 'webp' : 'png';
    return preg_match('/^\\d{16}\\.' . $extension . '$/D', (string)$resize_upload_row['picfile']) === 1
      && (int)$resize_upload_row['img_w'] === 2 && (int)$resize_upload_row['img_h'] === 1
      && is_array($image) && (int)$image[0] === 2 && (int)$image[1] === 1;
  });

  $jpeg_upload_source = $root . '/direct-upload-exif.jpg';
  $jpeg_marker = 'noreita-exif-' . bin2hex(random_bytes(8));
  $jpeg_canvas = imagecreatetruecolor(4, 2);
  if ($jpeg_canvas === false || !imagejpeg($jpeg_canvas, $jpeg_upload_source, 100)) {
    throw new RuntimeException('Could not create direct JPEG upload image.');
  }
  unset($jpeg_canvas);
  $jpeg_source = file_get_contents($jpeg_upload_source);
  $jpeg_metadata = "Exif\0\0II" . pack('vVv', 42, 8, 1) . pack('vvVv', 0x112, 3, 1, 6)
    . "\0\0\0\0\0\0" . $jpeg_marker;
  if (!is_string($jpeg_source) || strlen($jpeg_source) < 2
    || file_put_contents($jpeg_upload_source, substr($jpeg_source, 0, 2) . "\xff\xe1"
      . pack('n', strlen($jpeg_metadata) + 2) . $jpeg_metadata . substr($jpeg_source, 2)) === false) {
    throw new RuntimeException('Could not add EXIF metadata to direct JPEG upload image.');
  }
  $jpeg_upload_comment = 'direct-upload-exif-' . bin2hex(random_bytes(6));
  [$jpeg_upload_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'upload-test', 'mail' => '', 'url' => '',
    'sub' => 'Direct JPEG upload', 'com' => "JPEGアップロード {$jpeg_upload_comment}", 'pwd' => 'upload-delete-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
    'image_upload' => new CURLFile($jpeg_upload_source, 'image/jpeg', 'metadata.jpg'),
  ]);
  $jpeg_upload_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $jpeg_upload_statement = $jpeg_upload_db->prepare('SELECT picfile, img_w, img_h FROM board_log WHERE com = :comment LIMIT 1');
  $jpeg_upload_statement->execute([':comment' => "JPEGアップロード {$jpeg_upload_comment}"]);
  $jpeg_upload_row = $jpeg_upload_statement->fetch(PDO::FETCH_ASSOC);
  $jpeg_upload_statement->closeCursor();
  $jpeg_uploaded_file = $webroot . '/img/' . (string)($jpeg_upload_row['picfile'] ?? '');
  integration_test('direct JPEG upload applies orientation before resizing and removes EXIF', static function () use (
    $jpeg_upload_status, $jpeg_uploaded_file, $jpeg_marker, $jpeg_upload_row
  ): bool {
    if ($jpeg_upload_status !== 200 || !is_file($jpeg_uploaded_file)) return false;
    $contents = file_get_contents($jpeg_uploaded_file);
    $image = getimagesize($jpeg_uploaded_file);
    return is_string($contents) && !str_contains($contents, $jpeg_marker)
      && is_array($image) && $image[0] === 1 && $image[1] === 2
      && is_array($jpeg_upload_row) && (int)$jpeg_upload_row['img_w'] === 1 && (int)$jpeg_upload_row['img_h'] === 2;
  });

  [$pending_drawing_status, $pending_drawing_body] = http_request(
    $base_url . '?mode=animation_upload',
    $cookie_jar,
    [
      'token' => $token,
      'picture' => new CURLFile($animation_png, 'image/png', 'pending-drawing.png'),
      'animation' => new CURLFile($valid_pch, 'application/octet-stream', 'pending-drawing.pch'),
    ]
  );
  $pending_drawing_lines = preg_split('/\r?\n/', trim($pending_drawing_body)) ?: [];
  $pending_drawing_image = (string)($pending_drawing_lines[1] ?? '');
  $pending_drawing_base = pathinfo($pending_drawing_image, PATHINFO_FILENAME);
  [$pending_form_status, $pending_form_body] = http_request($base_url . '?mode=pictmp', $cookie_jar);
  integration_test('a pending drawing hides the unrelated image upload field', static function () use (
    $pending_drawing_status, $pending_drawing_image, $pending_form_status, $pending_form_body
  ): bool {
    return $pending_drawing_status === 200
      && preg_match('/^\d{16}\.png$/D', $pending_drawing_image) === 1
      && $pending_form_status === 200
      && !str_contains($pending_form_body, 'name="image_upload"')
      && !str_contains($pending_form_body, 'name="replace_pending_image"');
  });

  $drawing_failure_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $drawing_failure_db->exec("CREATE TRIGGER fail_drawing_insert BEFORE INSERT ON board_log
    BEGIN SELECT RAISE(ABORT, 'forced drawing insert failure'); END");
  $drawing_originals = [];
  foreach (glob($webroot . '/tmp/' . $pending_drawing_base . '.*') ?: [] as $path) {
    $drawing_originals[$path] = hash_file('sha256', $path);
  }
  $drawing_count_before = (int)$drawing_failure_db->query('SELECT COUNT(*) FROM board_log')->fetchColumn();
  try {
    [$drawing_failure_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
      'mode' => 'regist', 'send' => '1', 'name' => 'drawing-rollback', 'mail' => '', 'url' => '',
      'sub' => 'Drawing rollback', 'com' => "描画保存失敗 {$marker}", 'pwd' => 'drawing-pass',
      'picfile' => $pending_drawing_image, 'ctype' => 'new', 'nsfw' => '1', 'token' => $token,
    ]);
  } finally {
    $drawing_failure_db->exec('DROP TRIGGER fail_drawing_insert');
  }
  integration_test('database failure preserves pending drawing and removes published files', static function () use (
    $drawing_failure_status, $drawing_originals, $webroot, $pending_drawing_base,
    $drawing_failure_db, $drawing_count_before
  ): bool {
    clearstatcache();
    if ($drawing_failure_status !== 500 || count($drawing_originals) < 3
      || (int)$drawing_failure_db->query('SELECT COUNT(*) FROM board_log')->fetchColumn() !== $drawing_count_before
      || (glob($webroot . '/img/' . $pending_drawing_base . '*') ?: []) !== []) return false;
    foreach ($drawing_originals as $path => $hash) {
      if (!is_file($path) || hash_file('sha256', $path) !== $hash) return false;
    }
    return true;
  });

  $pending_replacement_marker = 'pending-replacement-' . bin2hex(random_bytes(6));
  [$pending_replacement_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'pending-replacement', 'mail' => '', 'url' => '',
    'sub' => 'Replace pending drawing', 'com' => "お絵かき差し替え {$pending_replacement_marker}", 'pwd' => 'replacement-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
    'replace_pending_image' => '1',
    'image_upload' => new CURLFile($upload_source, 'image/png', 'replacement.png'),
  ]);
  $pending_replacement_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $pending_replacement_statement = $pending_replacement_db->prepare(
    'SELECT picfile, tool FROM board_log WHERE com = :comment LIMIT 1'
  );
  $pending_replacement_statement->execute([':comment' => "お絵かき差し替え {$pending_replacement_marker}"]);
  $pending_replacement_row = $pending_replacement_statement->fetch(PDO::FETCH_ASSOC);
  $pending_replacement_statement->closeCursor();
  integration_test('an uploaded image can replace a pending drawing and cleans its temporary files', static function () use (
    $pending_replacement_status, $pending_replacement_row, $pending_drawing_image,
    $pending_drawing_base, $webroot
  ): bool {
    // HTTPサーバー側で削除されたファイルを、直前のロールバック検証で
    // このテストプロセスに残ったstatキャッシュで判定しない。
    clearstatcache();
    return $pending_replacement_status === 200 && is_array($pending_replacement_row)
      && $pending_replacement_row['picfile'] !== $pending_drawing_image
      && $pending_replacement_row['tool'] === 'Upload'
      && !is_file($webroot . '/tmp/' . $pending_drawing_image)
      && !is_file($webroot . '/tmp/' . $pending_drawing_base . '.pch')
      && !is_file($webroot . '/tmp/' . $pending_drawing_base . '.dat');
  });

  // piccomは直前の絵を既定にするが、投稿途中画像が複数あれば選び直せる。
  [, $multiple_pending_first_body] = http_request($base_url . '?mode=animation_upload', $cookie_jar, [
    'token' => $token,
    'picture' => new CURLFile($animation_png, 'image/png', 'multiple-first.png'),
    'animation' => new CURLFile($valid_pch, 'application/octet-stream', 'multiple-first.pch'),
  ]);
  [, $multiple_pending_second_body] = http_request($base_url . '?mode=animation_upload', $cookie_jar, [
    'token' => $token,
    'picture' => new CURLFile($animation_png, 'image/png', 'multiple-second.png'),
    'animation' => new CURLFile($valid_pch, 'application/octet-stream', 'multiple-second.pch'),
  ]);
  $multiple_pending_first = (string)((preg_split('/\r?\n/', trim($multiple_pending_first_body)) ?: [])[1] ?? '');
  $multiple_pending_second = (string)((preg_split('/\r?\n/', trim($multiple_pending_second_body)) ?: [])[1] ?? '');
  [$multiple_piccom_status, $multiple_piccom_body] = http_request($base_url . '?mode=piccom', $cookie_jar);
  $multiple_marker = 'multiple-pending-' . bin2hex(random_bytes(6));
  [$multiple_selection_status] = http_request($base_url . '?mode=regist', $cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'multiple-pending', 'mail' => '', 'url' => '',
    'sub' => 'Multiple pending images', 'com' => "複数画像 {$multiple_marker}", 'pwd' => 'multiple-pending-pass',
    'picfile' => $multiple_pending_first, 'invz' => '0', 'img_w' => '0', 'img_h' => '0',
    'sodane' => '0', 'nsfw' => '0', 'token' => $token,
  ]);
  // Earlier test queries can keep an SQLite read snapshot open; use a fresh connection
  // so this assertion observes the post just made through HTTP.
  $multiple_pending_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $multiple_pending_statement = $multiple_pending_db->prepare(
    'SELECT picfile FROM board_log WHERE com = :comment LIMIT 1'
  );
  $multiple_pending_statement->execute([':comment' => "複数画像 {$multiple_marker}"]);
  $multiple_pending_row = $multiple_pending_statement->fetch(PDO::FETCH_ASSOC);
  $multiple_pending_statement->closeCursor();
  integration_test('piccom allows selecting another owned image when multiple pending drawings exist', static function () use (
    $multiple_piccom_status, $multiple_pending_first, $multiple_pending_second,
    $multiple_piccom_body, $multiple_selection_status, $multiple_pending_row
  ): bool {
    return $multiple_piccom_status === 200
      && $multiple_pending_first !== '' && $multiple_pending_second !== ''
      && str_contains($multiple_piccom_body, 'name="picfile"')
      && str_contains($multiple_piccom_body, $multiple_pending_first)
      && str_contains($multiple_piccom_body, $multiple_pending_second)
      && $multiple_selection_status === 200 && is_array($multiple_pending_row)
      && $multiple_pending_row['picfile'] === $multiple_pending_first;
  });

  $unsupported_avif_rejected = true;
  if (!function_exists('imagecreatefromavif')) {
    $avif_source = $root . '/unsupported-upload.avif';
    $avif_probe = pack('N', 24) . 'ftypavif' . pack('N', 0) . 'avifmif1';
    if (file_put_contents($avif_source, $avif_probe) !== strlen($avif_probe)) {
      throw new RuntimeException('Could not create unsupported AVIF upload probe.');
    }
    $avif_marker = 'unsupported-avif-' . bin2hex(random_bytes(6));
    $avif_comment = '非対応AVIF ' . $avif_marker;
    [$unsupported_avif_status, $unsupported_avif_body] = http_request($base_url . '?mode=regist', $cookie_jar, [
      'mode' => 'regist', 'send' => '1', 'name' => 'upload-test', 'mail' => '', 'url' => '',
      'sub' => 'Unsupported AVIF upload', 'com' => $avif_comment, 'pwd' => 'upload-delete-pass',
      'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $token,
      'image_upload' => new CURLFile($avif_source, 'image/avif', 'unsupported.avif'),
    ]);
    $avif_row_statement = $db->prepare('SELECT COUNT(*) FROM board_log WHERE com = :comment');
    $avif_row_statement->execute([':comment' => $avif_comment]);
    $unsupported_avif_rejected = $unsupported_avif_status === 415
      && str_contains($unsupported_avif_body, 'not supported by this server')
      && (int)$avif_row_statement->fetchColumn() === 0;
    $avif_row_statement->closeCursor();
  }
  integration_test('unsupported AVIF uploads are rejected before database storage', static function () use (
    $unsupported_avif_rejected
  ): bool {
    return $unsupported_avif_rejected;
  });

  $check_continuation = static function (string $theme, string $continue_url, string $continue_cookies) use ($webroot, $upload_row, $pending_replacement_row): void {
    $continue_db = new PDO('sqlite:' . $webroot . '/reita.db');
    $continue_fixture = $continue_db->query('SELECT tid, picfile, pchfile, ctype, invz, image_alt FROM board_log WHERE picfile = '
      . $continue_db->quote((string)$upload_row['picfile']))->fetch(PDO::FETCH_ASSOC);
    $continue_animation = pathinfo($continue_fixture['picfile'], PATHINFO_FILENAME) . '.pch';
    $continue_animation_path = $webroot . '/img/' . $continue_animation;
    $continue_psd_path = $webroot . '/img/' . pathinfo($continue_fixture['picfile'], PATHINFO_FILENAME) . '.psd';
    $continue_chi = pathinfo($continue_fixture['picfile'], PATHINFO_FILENAME) . '.chi';
    $continue_chi_path = $webroot . '/img/' . $continue_chi;
    $other_visible_id = (int)$continue_db->query('SELECT tid FROM board_log WHERE picfile = '
      . $continue_db->quote((string)$pending_replacement_row['picfile']) . ' AND invz = 0')->fetchColumn();
    if ($other_visible_id <= 0 || file_exists($continue_psd_path) || file_exists($continue_chi_path)) throw new RuntimeException('Could not prepare continuation POST fixtures.');
    if (file_exists($continue_animation_path)) throw new RuntimeException('Continuation fixture already has animation.');
    try {
      foreach ([['pch', false, false], ['spch', false, false], ['pch', true, true], ['img', true, false]] as [$stored_ctype, $has_animation, $expected_animation]) {
        if ($has_animation) file_put_contents($continue_animation_path, 'NEO test replay');
        elseif (is_file($continue_animation_path)) unlink($continue_animation_path);
        $statement = $continue_db->prepare('UPDATE board_log SET ctype = ?, pchfile = ? WHERE tid = ?');
        $statement->execute([$stored_ctype, $has_animation ? $continue_animation : '', $continue_fixture['tid']]);
        [$continue_status, $continue_body] = http_request(
          $continue_url . '?mode=continue&no=' . rawurlencode($continue_fixture['picfile']), $continue_cookies
        );
        integration_test('continuation requires an existing replay: ' . $theme . '/' . $stored_ctype . '/' . (int)$has_animation,
          static function () use ($continue_status, $continue_body, $expected_animation): bool {
            return $continue_status === 200
              && str_contains($continue_body, '<option value="pch"') === $expected_animation
              && str_contains($continue_body, 'name="pch"') === $expected_animation
              && str_contains($continue_body, '<option value="img"');
          }
        );
      }
      file_put_contents($continue_animation_path, 'NEO test replay');
      file_put_contents($continue_psd_path, 'Klecks test layers');
      $continue_db->prepare('UPDATE board_log SET pchfile = ? WHERE tid = ?')
        ->execute([$continue_animation, $continue_fixture['tid']]);
      $continue_request = [
        'mode' => 'contpaint', 'type' => 'new', 'no' => (string)$continue_fixture['tid'],
        'img' => $continue_fixture['picfile'], 'picw' => '300', 'pich' => '300', 'anime' => 'true',
      ];
      foreach (['img' => 'neo', 'pch' => 'neo', 'psd' => 'klecks'] as $source => $tool) {
        $request = $continue_request + ['ctype' => $source, 'tools' => $tool];
        if ($source === 'pch') $request['pch'] = $continue_animation;
        [$direct_status, $direct_body] = http_request($continue_url, $continue_cookies, $request);
        integration_test('visible continuation accepts direct POST: ' . $theme . '/' . $source,
          static fn(): bool => $direct_status === 200
            && str_contains($direct_body, 'img/' . ($source === 'pch' ? $continue_animation : $continue_fixture['picfile'])));
      }
      unlink($continue_animation_path);
      $continue_npch = pathinfo($continue_fixture['picfile'], PATHINFO_FILENAME) . '.npch';
      $continue_npch_path = $webroot . '/img/' . $continue_npch;
      $sneo_config = (string)file_get_contents($webroot . '/config.local.php');
      $sneo_settings = require $webroot . '/config.local.php';
      $sneo_settings['features']['shipainter_neo'] = true;
      try {
        file_put_contents($webroot . '/config.local.php', '<?php return ' . var_export($sneo_settings, true) . ';');
        foreach (['steps' => '{"animation":{"steps":1}}', 'layers' => '{"layers":[]}'] as $contents => $header) {
          $has_steps = $contents === 'steps';
          file_put_contents($continue_npch_path, 'NPCH' . pack('V', strlen($header)) . $header);
          $continue_db->prepare('UPDATE board_log SET ctype = NULL, pchfile = ? WHERE tid = ?')
            ->execute([$has_steps ? $continue_npch : '', $continue_fixture['tid']]);
          [, $sneo_form] = http_request($continue_url . '?mode=continue&no=' . rawurlencode($continue_fixture['picfile']), $continue_cookies);
          $sneo_request = $continue_request + ['tools' => 'sneo'];
          [, $sneo_animation] = http_request($continue_url, $continue_cookies, $sneo_request + ['ctype' => 'pch', 'pch' => $continue_npch]);
          [, $sneo_image] = http_request($continue_url, $continue_cookies, $sneo_request + ['ctype' => 'img'] + ($has_steps ? ['pch' => $continue_npch] : []));
          $layers_param = 'name="pch_file" value="img/' . $continue_npch . '"';
          integration_test('ShiPainter NEO continuation offers its animation: ' . $theme . '/' . $contents,
            static fn(): bool => str_contains($sneo_form, '<option value="pch" selected>') === $has_steps
              && str_contains($sneo_form, 'name="palettes"')
              && str_contains($sneo_form, 'name="pch" value="' . $continue_npch . '"') === $has_steps
              && str_contains($sneo_form, $has_steps ? 'name="tools" value="sneo"' : '<option value="sneo" selected>')
              && (!$has_steps || str_contains($sneo_animation, $layers_param))
              && str_contains($sneo_image, 'name="image_canvas"')
              && str_contains($sneo_image, $layers_param) === !$has_steps);
        }
      } finally {
        file_put_contents($webroot . '/config.local.php', $sneo_config);
        if (is_file($continue_npch_path)) unlink($continue_npch_path);
      }
      file_put_contents($continue_animation_path, 'NEO test replay');
      file_put_contents($continue_chi_path, 'ChickenPaint test layers');
      $continue_db->prepare('UPDATE board_log SET pchfile = ? WHERE tid = ?')
        ->execute([$continue_chi, $continue_fixture['tid']]);
      [$chi_status, $chi_body] = http_request($continue_url, $continue_cookies,
        $continue_request + ['ctype' => 'pch', 'tools' => 'chicken', 'pch' => $continue_chi]);
      integration_test('visible continuation accepts ChickenPaint layers: ' . $theme,
        static fn(): bool => $chi_status === 200 && str_contains($chi_body, 'img/' . $continue_chi));
      $continue_db->prepare('UPDATE board_log SET pchfile = ? WHERE tid = ?')
        ->execute([$continue_animation, $continue_fixture['tid']]);
      $continue_db->prepare('UPDATE board_log SET invz = 1 WHERE tid = ?')->execute([$continue_fixture['tid']]);
      foreach (['img', 'pch', 'psd', 'rep', 'missing number', 'forged number', 'forged replay'] as $attack) {
        $request = $continue_request + ['ctype' => $attack === 'psd' ? 'psd' : 'img', 'tools' => $attack === 'psd' ? 'klecks' : 'neo'];
        if ($attack === 'pch') { $request['ctype'] = 'pch'; $request['pch'] = $continue_animation; }
        if ($attack === 'rep') { $request['type'] = 'rep'; $request['pwd'] = 'upload-delete-pass'; }
        if ($attack === 'missing number') unset($request['no']);
        if ($attack === 'forged number') $request['no'] = (string)$other_visible_id;
        if ($attack === 'forged replay') {
          $request['no'] = (string)$other_visible_id;
          $request['img'] = (string)$pending_replacement_row['picfile'];
          $request['ctype'] = 'pch'; $request['pch'] = $continue_animation;
        }
        foreach (['public' => dirname($webroot) . '/continue-direct-public-' . $theme . '.txt', 'administrator' => $continue_cookies] as $role => $cookies) {
          [$direct_status, $direct_body] = http_request($continue_url, $cookies, $request);
          integration_test('hidden continuation rejects direct POST: ' . $theme . '/' . $attack . '/' . $role,
            static fn(): bool => $direct_status === 404
              && !str_contains($direct_body, $continue_fixture['picfile'])
              && !str_contains($direct_body, $continue_animation));
        }
      }
      // 同じ画像が残っていても非表示投稿は公開入口から取得できない。
      // 説明が空のときに投稿者名・件名がaltへ漏れる経路も両テーマで確認する。
      $public_continue_cookies = dirname($webroot) . '/continue-public-' . $theme . '.txt';
      foreach (['非表示画像の説明', ''] as $hidden_description) {
        $continue_db->prepare('UPDATE board_log SET invz = 1, image_alt = ? WHERE tid = ?')
          ->execute([$hidden_description, $continue_fixture['tid']]);
        [$hidden_continue_status, $hidden_continue_body] = http_request(
          $continue_url . '?mode=continue&no=' . rawurlencode($continue_fixture['picfile']), $public_continue_cookies
        );
        [$admin_continue_status] = http_request(
          $continue_url . '?mode=continue&no=' . rawurlencode($continue_fixture['picfile']), $continue_cookies
        );
        integration_test('continuation rejects hidden posts: ' . $theme . '/' . ($hidden_description === '' ? 'no alt' : 'alt'),
          static function () use ($hidden_continue_status, $hidden_continue_body, $admin_continue_status, $continue_fixture): bool {
            return $hidden_continue_status === 404 && $admin_continue_status === 404
              && !str_contains($hidden_continue_body, $continue_fixture['picfile'])
              && !str_contains($hidden_continue_body, '非表示画像の説明')
              && !str_contains($hidden_continue_body, 'name="img"')
              && !str_contains($hidden_continue_body, 'name="pch"');
          }
        );
      }
    } finally {
      if (is_file($continue_animation_path)) unlink($continue_animation_path);
      if (is_file($continue_psd_path)) unlink($continue_psd_path);
      if (is_file($continue_chi_path)) unlink($continue_chi_path);
      $statement = $continue_db->prepare('UPDATE board_log SET ctype = ?, pchfile = ?, invz = ?, image_alt = ? WHERE tid = ?');
      $statement->execute([$continue_fixture['ctype'], $continue_fixture['pchfile'], $continue_fixture['invz'],
        $continue_fixture['image_alt'], $continue_fixture['tid']]);
    }
  };
  $check_continuation('eda', $base_url, $cookie_jar);

  $monoreita_config_local = str_replace(
    "'paths' => ['theme' => 'starter'],",
    "'paths' => ['theme' => 'monoreita'],",
    $config_local
  );
  if ($monoreita_config_local === $config_local
    || file_put_contents($webroot . '/config.local.php', $monoreita_config_local) === false) {
    throw new RuntimeException('Could not select the monoreita theme for the HTTP test.');
  }
  if (is_resource($process)) {
    proc_terminate($process);
    proc_close($process);
    $process = null;
  }
  $monoreita_socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error_message);
  if ($monoreita_socket === false) throw new RuntimeException("Could not reserve monoreita test port: {$error_message}");
  $monoreita_address = stream_socket_get_name($monoreita_socket, false);
  fclose($monoreita_socket);
  $monoreita_port = (int)substr(strrchr((string)$monoreita_address, ':'), 1);
  $monoreita_base_url = "http://127.0.0.1:{$monoreita_port}/index.php";
  $process = proc_open(
    [PHP_BINARY, '-d', 'opcache.enable=0',
      '-S', "127.0.0.1:{$monoreita_port}", '-t', $webroot, dirname(__DIR__) . '/scripts/dev-router.php'],
    [STDIN, $log, $log],
    $pipes,
    $webroot
  );
  if (!is_resource($process)) throw new RuntimeException('Could not start monoreita PHP server.');
  $monoreita_ready = false;
  for ($attempt = 0; $attempt < 50; $attempt++) {
    usleep(100000);
    try {
      [$monoreita_startup_status] = http_request($monoreita_base_url, $root . '/monoreita-ready-cookies.txt');
      if ($monoreita_startup_status === 200) {
        $monoreita_ready = true;
        break;
      }
    } catch (Throwable $ignored) {
    }
  }
  if (!$monoreita_ready) throw new RuntimeException('Monoreita PHP server did not become ready.');
  $check_public_pages('monoreita', $monoreita_base_url, $root . '/monoreita-ready-cookies.txt');
  $monoreita_cookie_jar = $root . '/monoreita-cookies.txt';
  [$monoreita_login_form_status, $monoreita_login_form_body] = http_request(
    $monoreita_base_url . '?mode=admin_in', $monoreita_cookie_jar
  );
  $monoreita_session_id = cookie_value($monoreita_cookie_jar, 'noreita_session');
  $monoreita_token = $monoreita_session_id === null ? '' : hash('sha256', $monoreita_session_id);
  [$monoreita_login_status] = http_request($monoreita_base_url . '?mode=admin_login', $monoreita_cookie_jar, [
    'adminpass' => 'integration-admin-pass', 'token' => $monoreita_token,
  ]);
  [$monoreita_admin_status, $monoreita_admin_body] = http_request(
    $monoreita_base_url . '?mode=admin', $monoreita_cookie_jar
  );
  [$monoreita_public_status, $monoreita_public_body] = http_request(
    $monoreita_base_url, $monoreita_cookie_jar
  );
  [$monoreita_errorlog_status, $monoreita_errorlog_body] = http_request(
    $monoreita_base_url . '?mode=admin_errorlog', $monoreita_cookie_jar
  );
  [$monoreita_auditlog_status, $monoreita_auditlog_body] = http_request(
    $monoreita_base_url . '?mode=admin_auditlog', $monoreita_cookie_jar
  );
  [$monoreita_temporary_status, $monoreita_temporary_body] = http_request(
    $monoreita_base_url . '?mode=admin_temporary_images', $monoreita_cookie_jar
  );
  integration_test('monoreita renders administrator pages through BladeOne over HTTP', static function () use (
    $monoreita_login_form_status, $monoreita_login_form_body, $monoreita_login_status,
    $monoreita_admin_status, $monoreita_admin_body, $monoreita_public_status, $monoreita_public_body,
    $monoreita_errorlog_status, $monoreita_errorlog_body,
    $monoreita_auditlog_status, $monoreita_auditlog_body,
    $monoreita_temporary_status, $monoreita_temporary_body
  ): bool {
    return $monoreita_login_form_status === 200
      && str_contains($monoreita_login_form_body, 'mode=admin_login')
      && $monoreita_login_status === 302
      && $monoreita_admin_status === 200
      && str_contains($monoreita_admin_body, 'theme/monoreita/css/monoreita_index.min.css?v=lot.')
      && $monoreita_public_status === 200
      && str_contains($monoreita_public_body, 'class="admin-session-status"')
      && str_contains($monoreita_public_body, '管理者ログイン中')
      && str_contains($monoreita_admin_body, 'mode=admin_errorlog')
      && str_contains($monoreita_admin_body, 'mode=admin_auditlog')
      && str_contains($monoreita_admin_body, 'mode=admin_temporary_images')
      && !str_contains($monoreita_admin_body, '{{')
      && $monoreita_errorlog_status === 200
      && str_contains($monoreita_errorlog_body, '管理者向けエラーログ')
      && !str_contains($monoreita_errorlog_body, '@foreach')
      && $monoreita_auditlog_status === 200
      && str_contains($monoreita_auditlog_body, '管理操作の監査ログ')
      && !str_contains($monoreita_auditlog_body, '@foreach')
      && $monoreita_temporary_status === 200
      && str_contains($monoreita_temporary_body, '一時画像の管理')
      && str_contains($monoreita_temporary_body, 'mode=admin_temporary_images_manage');
  });
  $check_continuation('monoreita', $monoreita_base_url, $monoreita_cookie_jar);
  $check_stale_edit_form('monoreita', $monoreita_base_url, $monoreita_cookie_jar);
  $base_url = $monoreita_base_url;

  [$admin_logout_status] = http_request($base_url . '?mode=admin_logout', $cookie_jar, ['token' => $token]);
  [$admin_after_logout_status] = http_request($base_url . '?mode=admin', $cookie_jar);
  [$admin_auditlog_after_logout_status] = http_request($base_url . '?mode=admin_auditlog', $cookie_jar);
  [$admin_detail_after_logout_status] = http_request($base_url . '?mode=admin_post&id=1', $cookie_jar);
  [$admin_edit_after_logout_status] = http_request($base_url . '?mode=admin_edit&id=1', $cookie_jar);
  integration_test('administrator logout destroys access to every administration screen', static function () use (
    $admin_logout_status, $admin_after_logout_status, $admin_auditlog_after_logout_status,
    $admin_detail_after_logout_status, $admin_edit_after_logout_status
  ): bool {
    return $admin_logout_status === 302
      && $admin_after_logout_status === 403
      && $admin_auditlog_after_logout_status === 403
      && $admin_detail_after_logout_status === 403
      && $admin_edit_after_logout_status === 403;
  });

  [, $rate_limit_form_body] = http_request($base_url . '?mode=admin_in', $cookie_jar);
  $rate_limit_session_id = cookie_value($cookie_jar, 'noreita_session');
  $rate_limit_token = $rate_limit_session_id === null ? '' : hash('sha256', $rate_limit_session_id);
  $rate_limit_password = 'never-log-this-password';
  [$rate_first_status, $rate_first_body] = http_request($base_url . '?mode=admin_login', $cookie_jar, [
    'adminpass' => $rate_limit_password, 'token' => $rate_limit_token,
  ]);
  [$rate_second_status, $rate_second_body] = http_request($base_url . '?mode=admin_login', $cookie_jar, [
    'adminpass' => $rate_limit_password, 'token' => $rate_limit_token,
  ]);
  [$rate_third_status, $rate_third_body, , $rate_third_headers] = http_request($base_url . '?mode=admin_login', $cookie_jar, [
    'adminpass' => $rate_limit_password, 'token' => $rate_limit_token,
  ], accept_language: 'en');
  [$rate_correct_status, $rate_correct_body, , $rate_correct_headers] = http_request($base_url . '?mode=admin_login', $cookie_jar, [
    'adminpass' => 'integration-admin-pass', 'token' => $rate_limit_token,
  ]);
  $rate_limit_records = glob($webroot . '/session/admin-login-*.json') ?: [];
  $rate_limit_record = count($rate_limit_records) === 1
    ? (string)file_get_contents($rate_limit_records[0])
    : '';
  $rate_limit_log = is_file($server_log) ? (string)file_get_contents($server_log) : '';
  integration_test('administrator login rate limit blocks repeated failures without storing passwords', static function () use (
    $rate_limit_form_body, $rate_first_status, $rate_first_body, $rate_second_status, $rate_second_body,
    $rate_third_status, $rate_third_body, $rate_correct_status, $rate_correct_body,
    $rate_third_headers, $rate_correct_headers, $rate_limit_password,
    $rate_limit_records, $rate_limit_record, $rate_limit_log
  ): bool {
    $responses = $rate_limit_form_body . $rate_first_body . $rate_second_body . $rate_third_body . $rate_correct_body;
    $third_retry_after = $rate_third_headers['retry-after'] ?? '';
    $correct_retry_after = $rate_correct_headers['retry-after'] ?? '';
    return $rate_first_status === 403
      && $rate_second_status === 403
      && $rate_third_status === 429
      && $rate_correct_status === 429
      && ctype_digit($third_retry_after) && (int)$third_retry_after > 0
      && ctype_digit($correct_retry_after) && (int)$correct_retry_after > 0
      && str_contains($rate_third_body, 'Too many administrator login attempts')
      && count($rate_limit_records) === 1
      && !str_contains($rate_limit_record, $rate_limit_password)
      && !str_contains($responses, $rate_limit_password)
      && !str_contains($rate_limit_log, $rate_limit_password);
  });

  $diary_config_local = str_replace(
    "    'misskey_note' => false,",
    "    'misskey_note' => false,\n    'diary_mode' => true,\n    'diary_allow_public_replies' => false,",
    $config_local
  );
  if ($diary_config_local === $config_local
    || file_put_contents($webroot . '/config.local.php', $diary_config_local) === false) {
    throw new RuntimeException('Could not enable diary mode for the HTTP test.');
  }

  if (is_resource($process)) {
    proc_terminate($process);
    proc_close($process);
    $process = null;
  }
  $diary_socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error_message);
  if ($diary_socket === false) throw new RuntimeException("Could not reserve diary test port: {$error_message}");
  $diary_address = stream_socket_get_name($diary_socket, false);
  fclose($diary_socket);
  $diary_port = (int)substr(strrchr((string)$diary_address, ':'), 1);
  $diary_base_url = "http://127.0.0.1:{$diary_port}/index.php";
  $process = proc_open(
    [PHP_BINARY, '-d', 'opcache.enable=0',
      '-S', "127.0.0.1:{$diary_port}", '-t', $webroot, dirname(__DIR__) . '/scripts/dev-router.php'],
    [STDIN, $log, $log],
    $pipes,
    $webroot
  );
  if (!is_resource($process)) throw new RuntimeException('Could not start diary-mode PHP server.');
  $diary_ready = false;
  for ($attempt = 0; $attempt < 50; $attempt++) {
    usleep(100000);
    try {
      [$diary_startup_status] = http_request($diary_base_url, $root . '/diary-ready-cookies.txt');
      if ($diary_startup_status === 200) {
        $diary_ready = true;
        break;
      }
    } catch (Throwable $ignored) {
    }
  }
  if (!$diary_ready) throw new RuntimeException('Diary-mode PHP server did not become ready.');

  $diary_cookie_jar = $root . DIRECTORY_SEPARATOR . 'diary-cookies.txt';
  [$diary_form_status, $diary_form_body] = http_request($diary_base_url, $diary_cookie_jar);
  http_request($diary_base_url . '?mode=admin_in', $diary_cookie_jar);
  $diary_session_id = cookie_value($diary_cookie_jar, 'noreita_session');
  $diary_token = $diary_session_id === null ? '' : hash('sha256', $diary_session_id);
  $diary_parent_statement = $db->prepare('SELECT tid FROM board_log WHERE com = :comment LIMIT 1');
  $diary_parent_statement->execute([':comment' => "画像アップロード {$upload_marker}"]);
  $diary_parent_id = (int)$diary_parent_statement->fetchColumn();
  [$diary_new_post_status] = http_request($diary_base_url . '?mode=regist', $diary_cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'public diary visitor', 'mail' => '', 'url' => '',
    'sub' => 'Denied diary post', 'com' => 'This new post must be rejected.', 'pwd' => 'public-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $diary_token,
  ]);
  [$diary_upload_form_status] = http_request($diary_base_url . '?mode=pictmp', $diary_cookie_jar);
  [$diary_reply_denied_status] = http_request($diary_base_url . '?mode=reply', $diary_cookie_jar, [
    'mode' => 'reply', 'send' => '1', 'resto' => (string)$diary_parent_id,
    'name' => 'public diary visitor', 'mail' => '', 'url' => '', 'sub' => '',
    'com' => 'This reply must be rejected.', 'pwd' => 'public-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $diary_token,
  ]);
  integration_test('diary mode rejects public new posts, uploads, and replies when replies are disabled', static function () use (
    $diary_form_status, $diary_form_body, $diary_new_post_status, $diary_upload_form_status, $diary_reply_denied_status
  ): bool {
    return $diary_form_status === 200
      && $diary_new_post_status === 403
      && $diary_upload_form_status === 403
      && $diary_reply_denied_status === 403;
  });

  // OPcacheが秒単位の更新時刻で設定ファイルを検出する環境でも、次の設定を読み直せるようにします。
  sleep(1);
  $diary_replies_config = str_replace(
    "    'diary_allow_public_replies' => false,",
    "    'diary_allow_public_replies' => true,",
    $diary_config_local
  );
  if ($diary_replies_config === $diary_config_local
    || file_put_contents($webroot . '/config.local.php', $diary_replies_config) === false) {
    throw new RuntimeException('Could not enable public diary replies for the HTTP test.');
  }
  if (is_resource($process)) {
    proc_terminate($process);
    proc_close($process);
    $process = null;
  }
  $diary_replies_socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error_message);
  if ($diary_replies_socket === false) throw new RuntimeException("Could not reserve diary reply test port: {$error_message}");
  $diary_replies_address = stream_socket_get_name($diary_replies_socket, false);
  fclose($diary_replies_socket);
  $diary_replies_port = (int)substr(strrchr((string)$diary_replies_address, ':'), 1);
  $diary_replies_url = "http://127.0.0.1:{$diary_replies_port}/index.php";
  $process = proc_open(
    [PHP_BINARY, '-d', 'opcache.enable=0',
      '-S', "127.0.0.1:{$diary_replies_port}", '-t', $webroot, dirname(__DIR__) . '/scripts/dev-router.php'],
    [STDIN, $log, $log],
    $pipes,
    $webroot
  );
  if (!is_resource($process)) throw new RuntimeException('Could not restart PHP server for public diary replies.');
  $diary_replies_ready = false;
  for ($attempt = 0; $attempt < 50; $attempt++) {
    usleep(100000);
    try {
      [$diary_replies_startup_status] = http_request($diary_replies_url, $root . '/diary-replies-ready-cookies.txt');
      if ($diary_replies_startup_status === 200) {
        $diary_replies_ready = true;
        break;
      }
    } catch (Throwable $ignored) {
    }
  }
  if (!$diary_replies_ready) throw new RuntimeException('Public-reply diary PHP server did not become ready.');
  $diary_replies_cookie_jar = $root . DIRECTORY_SEPARATOR . 'diary-replies-cookies.txt';
  http_request($diary_replies_url . '?mode=admin_in', $diary_replies_cookie_jar);
  $diary_replies_session_id = cookie_value($diary_replies_cookie_jar, 'noreita_session');
  $diary_replies_token = $diary_replies_session_id === null ? '' : hash('sha256', $diary_replies_session_id);
  $diary_reply_marker = '日記返信-' . bin2hex(random_bytes(6));
  [$diary_reply_allowed_status, $diary_reply_allowed_body] = http_request($diary_replies_url . '?mode=reply', $diary_replies_cookie_jar, [
    'mode' => 'reply', 'send' => '1', 'resto' => (string)$diary_parent_id,
    'name' => 'public diary visitor', 'mail' => '', 'url' => '', 'sub' => '',
    'com' => $diary_reply_marker, 'pwd' => 'public-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '-42', 'nsfw' => '0', 'token' => $diary_replies_token,
  ]);
  integration_test('new reply ignores a forged negative sodane initial value', static function () use (
    $webroot, $diary_reply_allowed_status, $diary_reply_marker, $diary_parent_id
  ): bool {
    // 別リクエストの保存結果を、既存SELECTのスナップショットに影響されず取得する。
    $reply_db = new PDO('sqlite:' . $webroot . '/reita.db');
    $statement = $reply_db->prepare('SELECT sodane FROM board_log WHERE thread = 0 AND parent = ? AND com = ?');
    $statement->execute([$diary_parent_id, $diary_reply_marker]);
    $count = $statement->fetchColumn();
    return $diary_reply_allowed_status === 200 && $count !== false && (int)$count === 0;
  });
  [$diary_new_post_still_denied_status] = http_request($diary_replies_url . '?mode=regist', $diary_replies_cookie_jar, [
    'mode' => 'regist', 'send' => '1', 'name' => 'public diary visitor', 'mail' => '', 'url' => '',
    'sub' => 'Still denied diary post', 'com' => 'This new post must still be rejected.', 'pwd' => 'public-pass',
    'invz' => '0', 'img_w' => '0', 'img_h' => '0', 'sodane' => '0', 'nsfw' => '0', 'token' => $diary_replies_token,
  ]);
  integration_test('diary mode can allow public replies without allowing new posts', static function () use (
    $diary_reply_allowed_status, $diary_reply_allowed_body, $diary_new_post_still_denied_status
  ): bool {
    return $diary_reply_allowed_status === 200
      && (str_contains($diary_reply_allowed_body, '書き込みに成功しました。')
        || str_contains($diary_reply_allowed_body, 'Successfully posted.'))
      && $diary_new_post_still_denied_status === 403;
  });

  // Block the DB write after files have been staged, then terminate the HTTP
  // process. The next real request must find and restore that same operation.
  file_put_contents($webroot . '/config.local.php', $config_local);
  $nested_config = require $webroot . '/config.local.php';
  $nested_config['paths']['images'] = 'media/uploads/img/';
  $nested_config['board']['max_threads'] = 2;
  $nested_images = $webroot . '/media/uploads/img';
  $nested_db = new PDO('sqlite:' . $webroot . '/reita.db');
  $nested_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $restart_nested_server = static function () use (&$process, $diary_replies_port, $webroot, $log): void {
    $process = proc_open(
      [PHP_BINARY, '-d', 'opcache.enable=0',
        '-S', "127.0.0.1:{$diary_replies_port}", '-t', $webroot, dirname(__DIR__) . '/scripts/dev-router.php'],
      [STDIN, $log, $log], $pipes, $webroot
    );
    if (!is_resource($process)) throw new RuntimeException('Could not restart deletion recovery server.');
    for ($attempt = 0; $attempt < 50; $attempt++) {
      $socket = @stream_socket_client("tcp://127.0.0.1:{$diary_replies_port}", $errno, $error, 0.1);
      if ($socket !== false) {
        fclose($socket);
        return;
      }
      usleep(20000);
    }
    throw new RuntimeException('Deletion recovery server did not become ready.');
  };
  foreach (['owner', 'bulk', 'automatic'] as $deletion_route) {
    integration_test('nested image deletion recovers after process termination: ' . $deletion_route,
      static function () use (
        &$process, &$nested_config, $nested_db, $nested_images, $webroot, $root,
        $diary_replies_url, $restart_nested_server, $deletion_route
      ): bool {
        $nested_db->exec('DELETE FROM board_log');
        $nested_config['board']['max_threads'] = 2;
        file_put_contents($webroot . '/config.local.php', "<?php\nreturn " . var_export($nested_config, true) . ";\n");
        $cookies = $root . '/nested-' . $deletion_route . '-cookies.txt';
        http_request($diary_replies_url . '?mode=admin_in', $cookies);
        $token = hash('sha256', (string)cookie_value($cookies, 'noreita_session'));
        if ($deletion_route === 'bulk') {
          [$login_status] = http_request($diary_replies_url . '?mode=admin_login', $cookies,
            ['adminpass' => 'integration-admin-pass', 'token' => $token], '203.0.113.88');
          if ($login_status !== 302) return false;
          $token = hash('sha256', (string)cookie_value($cookies, 'noreita_session'));
        }
        $insert = $nested_db->prepare('INSERT INTO board_log (tid, thread, picfile, pwd) VALUES (?, 1, ?, ?)');
        $insert->execute([80001, 'nested.png', password_hash('nested-owner', PASSWORD_DEFAULT)]);
        $files = ['nested.png', 'nested.pch', 'nested_thumb_safe_test.webp'];
        foreach ($files as $file) file_put_contents($nested_images . '/' . $file, $file);
        $url = $diary_replies_url;
        $post = ['mode' => 'del', 'delno' => '80001', 'pwd' => 'nested-owner', 'token' => $token];
        if ($deletion_route === 'bulk') {
          $url .= '?mode=admin_manage';
          $post = ['operation' => 'delete', 'delno' => ['80001'], 'token' => $token];
        } elseif ($deletion_route === 'automatic') {
          $insert->execute([80002, '', '']);
          $nested_config['board']['max_threads'] = 1;
          file_put_contents($webroot . '/config.local.php', "<?php\nreturn " . var_export($nested_config, true) . ";\n");
          $post = null;
        }
        $request = curl_init($url);
        curl_setopt_array($request, [
          CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_COOKIEFILE => $cookies,
          CURLOPT_HTTPHEADER => ['Host: localhost', 'Origin: http://localhost'],
        ]);
        if ($post !== null) curl_setopt($request, CURLOPT_POSTFIELDS, http_build_query($post));
        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $request);
        $nested_db->exec('BEGIN IMMEDIATE');
        $staged = false;
        try {
          $deadline = microtime(true) + 3;
          do {
            curl_multi_exec($multi, $running);
            clearstatcache();
            $operations = array_merge(
              glob($webroot . '/backup/delete-staging/delete-*') ?: [],
              glob($webroot . '/media/uploads/backup/delete-staging/delete-*') ?: []
            );
            foreach ($operations as $operation) {
              if (is_file($operation . '/nested_thumb_safe_test.webp')) {
                $staged = dirname($operation) === $webroot . '/backup/delete-staging';
                break 2;
              }
            }
            curl_multi_select($multi, 0.01);
          } while ($running && microtime(true) < $deadline);
        } finally {
          proc_terminate($process, 9);
          proc_close($process);
          $process = null;
          $nested_db->exec('ROLLBACK');
          curl_multi_remove_handle($multi, $request);
          curl_multi_close($multi);
          unset($request);
          $restart_nested_server();
        }
        [$status] = http_request($diary_replies_url . '?mode=admin_in', $cookies);
        clearstatcache();
        $restored = $status === ($deletion_route === 'bulk' ? 302 : 200)
          && (int)$nested_db->query('SELECT COUNT(*) FROM board_log WHERE tid = 80001')->fetchColumn() === 1
          && (glob($webroot . '/backup/delete-staging/delete-*') ?: []) === [];
        foreach ($files as $file) {
          $path = $nested_images . '/' . $file;
          $restored = $restored && is_file($path) && file_get_contents($path) === $file;
        }
        remove_tree($webroot . '/media/uploads/backup');
        return $staged && $restored;
      }
    );
  }
} catch (Throwable $e) {
  echo "FAIL: integration setup ({$e->getMessage()})\n";
  $failed++;
  if (is_file($server_log)) {
    echo "--- server log ---\n" . file_get_contents($server_log) . "\n";
  }
} finally {
  if ($failed > 0 && is_file($server_log)) {
    echo "--- server log ---\n" . file_get_contents($server_log) . "\n";
  }
  if ($failed > 0) {
    foreach (glob($webroot . '/errorlog/error-*.log') ?: [] as $application_log) {
      echo "--- application error log ---\n" . file_get_contents($application_log) . "\n";
    }
  }
  if (is_resource($process)) {
    proc_terminate($process);
    proc_close($process);
  }
  remove_tree($root);
}

echo "\nIntegration tests: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
