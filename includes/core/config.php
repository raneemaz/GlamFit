<?php
/** Absolute path of the project folder. */
if (!defined('GF_ROOT')) {
  define('GF_ROOT', dirname(__DIR__, 2));
}

/**
 * Loads settings from the .env file in the project root (never commit .env).
 * Copy .env.example to .env and fill in your own values.
 */

if (!function_exists('gf_env')) {
  function gf_load_env(string $path): array {
    $vars = [];
    if (!is_readable($path)) {
      return $vars;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
      $line = trim($line);
      if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
        continue;
      }
      [$key, $value] = explode('=', $line, 2);
      $key = trim($key);
      $value = trim($value);
      if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
        $value = substr($value, 1, -1);
      }
      $vars[$key] = $value;
    }
    return $vars;
  }

  function gf_env(string $key, ?string $default = null): ?string {
    static $vars = null;
    if ($vars === null) {
      $vars = gf_load_env(GF_ROOT . '/.env');
    }
    $fromServer = getenv($key);
    if ($fromServer !== false && $fromServer !== '') {
      return $fromServer;
    }
    return $vars[$key] ?? $default;
  }
}
