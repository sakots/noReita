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
// 同梱パレットに書かれた日本語名は、どの言語でも日本語の表記を残さない。
$names = [];
foreach (glob(dirname($root) . '/p*.txt') as $file) {
  foreach (file($file) as $line) $names[] = trim(explode(',', $line)[1] ?? '');
}
foreach ((require dirname($root) . '/config.php')['drawing']['palettes'] as [$name]) $names[] = $name;
foreach (array_diff(array_keys(BoardLocale::LABELS), ['ja']) as $locale) {
  $translation = new BoardTranslation($locale);
  $catalog = require $root . '/palettes/' . $locale . '.php';
  foreach ($names as $name) {
    $key = preg_match('/\A(?:[\d.]+[A-Z]+|N)\((.+)\)\z|\ANo\.\d+ (.+)\z/u', $name, $parts) ? end($parts) : $name;
    if (preg_match('/[^\x00-\x7F]/', $key) && (!isset($catalog[$key]) || !str_contains($translation->paletteName($name), $catalog[$key]))) {
      fwrite(STDERR, "palettes/$locale: missing translation for $name\n");
      $failed = true;
    }
  }
  if ($translation->paletteName('My palette') !== 'My palette') $failed = true;
}
// 説明書は、文だけを訳してHTMLの構造をそろえる。
$help_tags = null;
foreach (array_keys(BoardLocale::LABELS) as $locale) {
  preg_match_all('/<[^>]+>/', (new BoardTranslation($locale))->paintHelp(), $tags);
  $help_tags ??= $tags[0];
  if ($tags[0] === [] || $tags[0] !== $help_tags) {
    fwrite(STDERR, "help/$locale: HTML structure differs from Japanese\n");
    $failed = true;
  }
}
if ($failed) exit(1);
echo "Translation catalogs: matched keys and placeholders in all locales.\n";
