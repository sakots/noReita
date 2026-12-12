<?php

require_once dirname(__DIR__) . '/noreita/board_locale.inc.php';

$root = dirname(__DIR__) . '/noreita/lang';
$failed = false;
foreach (['ui', 'admin', 'errors'] as $section) {
  $baseline = null;
  foreach (array_keys(BoardLocale::LABELS) as $locale) {
    $catalog = require $root . '/' . $section . '/' . $locale . '.php';
    $signature = [];
    foreach ($catalog as $key => $message) {
      if (!is_string($key) || (str_starts_with($key, 'error.') !== ($section === 'errors'))
        || !is_string($message)) {
        fwrite(STDERR, "$section/$locale: invalid translation for $key\n");
        $failed = true;
        continue;
      }
      preg_match_all('/\{([a-z_][a-z_0-9]*)\}/', $message, $matches);
      $placeholders = array_values(array_unique($matches[1]));
      sort($placeholders);
      $signature[$key] = $placeholders;
    }
    ksort($signature);
    if ($locale === 'ja') {
      $baseline = $signature;
    } elseif ($signature !== $baseline) {
      foreach (array_keys($signature + $baseline) as $key) {
        if (($signature[$key] ?? null) === ($baseline[$key] ?? null)) continue;
        fwrite(STDERR, "$section/$locale: translation key or placeholders differ from Japanese: $key\n");
      }
      $failed = true;
    }
  }
}
if ($failed) exit(1);
echo "Translation catalogs: matched keys and placeholders in all four locales.\n";
