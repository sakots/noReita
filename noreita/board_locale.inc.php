<?php

final class BoardLocale {
  public const DEFAULT = 'en';
  public const COOKIE = 'noreita_locale';
  public const LABELS = [
    'ja' => '日本語',
    'en' => 'English',
    'zh-Hans' => '简体中文',
    'zh-Hant' => '繁體中文',
    'ko' => '한국어',
    'es' => 'Español',
    'pt' => 'Português',
  ];

  public static function resolve(string $default = self::DEFAULT): string {
    $choice = $_COOKIE[self::COOKIE] ?? null;
    if (self::supports($choice)) return $choice;

    $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    if (!is_string($header) || strlen($header) > 4096) return $default;
    $locale = $default;
    $best_weight = 0.0;
    foreach (explode(',', strtolower($header)) as $range) {
      if (!preg_match('/\A([a-z]{1,8}(?:-[a-z0-9]{1,8})*)(?:\s*;\s*q=(0(?:\.\d{0,3})?|1(?:\.0{0,3})?))?\z/D', trim($range), $parts)) continue;
      $weight = isset($parts[2]) ? (float)$parts[2] : 1.0;
      if ($weight <= $best_weight) continue;
      $segments = explode('-', $parts[1]);
      $candidate = match ($segments[0]) {
        'ja', 'en', 'ko', 'es', 'pt' => $segments[0],
        'zh' => match ($segments[1] ?? '') {
          'hant', 'tw', 'hk', 'mo' => 'zh-Hant',
          default => 'zh-Hans',
        },
        default => null,
      };
      if ($candidate !== null) {
        $locale = $candidate;
        $best_weight = $weight;
        if ($weight === 1.0) break;
      }
    }
    return $locale;
  }

  public static function supports(mixed $choice): bool {
    return is_string($choice) && isset(self::LABELS[$choice]);
  }
}

final class BoardTranslation {
  /** @var array<string,string>|null */
  private ?array $ui = null;
  /** @var array<string,string>|null */
  private ?array $errors = null;
  /** @var array<string,string>|null */
  private ?array $palettes = null;

  public function __construct(public readonly string $locale) {
    if (!BoardLocale::supports($locale)) throw new InvalidArgumentException('Unsupported board locale.');
  }

  /** 言語選択、ブラウザーの言語、設定の既定値の順で決めたリクエストの表示言語。 */
  public static function forRequest(): self {
    $default = class_exists('Config', false) && Config::isLoaded()
      ? Config::string('site.default_locale') : BoardLocale::DEFAULT;
    return new self(BoardLocale::resolve($default));
  }

  /** @return array<string,string> */
  public function ui(): array {
    return $this->ui ??= require __DIR__ . '/lang/ui/' . $this->locale . '.php';
  }

  /** @return array<string,string> */
  public function admin(): array {
    return require __DIR__ . '/lang/admin/' . $this->locale . '.php';
  }

  /** PaintBBSの説明書。同梱の信頼できるHTML断片を返す。 */
  public function paintHelp(): string {
    return (string)file_get_contents(__DIR__ . '/lang/help/' . $this->locale . '.html');
  }

  /** 同梱パレットの日本語名を訳す。設置者が付けた名前はそのまま返す。 */
  public function paletteName(string $name): string {
    if ($this->locale === 'ja') return $name;
    $names = $this->palettes ??= require __DIR__ . '/lang/palettes/' . $this->locale . '.php';
    if (isset($names[$name])) return $names[$name];
    // 「2.5R(赤)」「No.01 赤」のような、記号や番号が付いた名前
    if (preg_match('/\A([^(]+\(|No\.\d+ )(.+?)(\)?)\z/u', $name, $parts) && isset($names[$parts[2]])) {
      return $parts[1] . $names[$parts[2]] . $parts[3];
    }
    return $name;
  }

  /** @param array<string,string|int> $values */
  public function message(string $key, array $values = []): string {
    $catalog = str_starts_with($key, 'error.')
      ? ($this->errors ??= require __DIR__ . '/lang/errors/' . $this->locale . '.php')
      : $this->ui();
    $message = $catalog[$key];
    if ($values === []) return $message;
    $replacements = [];
    foreach ($values as $name => $value) $replacements['{' . $name . '}'] = (string)$value;
    return strtr($message, $replacements);
  }
}
