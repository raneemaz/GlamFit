<?php
require_once __DIR__ . '/../config.php';

function app_debug(): bool {
  return gf_env('APP_DEBUG', '0') === '1';
}

/** Escape for HTML text and attributes. */
function e($value): string {
  return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** JSON that is safe to place inside an HTML attribute or <script>. */
function json_attr($value): string {
  return e(json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
}

/**
 * Relative prefix from the current script to the project root,
 * so redirects work from both / and /Admin View/ or /Instructor View/.
 */
function app_root_prefix(): string {
  $root = realpath(__DIR__ . '/..');
  $scriptDir = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
  if ($root === false || $scriptDir === false || $scriptDir === $root) {
    return '';
  }
  return '../';
}

/**
 * URL for a CSS/JS file with a version number taken from its last change,
 * so browsers fetch the new copy after every edit instead of a cached old one.
 * $path is relative to the current page (e.g. "responsive.css" or "../staff-responsive.css").
 */
function asset(string $path): string {
  $file = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__) . '/' . $path);
  $v = $file ? filemtime($file) : 0;
  return e($path . ($v ? '?v=' . $v : ''));
}

/** Redirect to a path relative to the project root and stop. */
function redirect(string $pathFromRoot): void {
  header('Location: ' . app_root_prefix() . ltrim($pathFromRoot, '/'));
  exit;
}

/** Redirect to a path relative to the current script's folder and stop. */
function redirect_local(string $path): void {
  header('Location: ' . $path);
  exit;
}

function flash(string $type, string $message): void {
  $_SESSION['flash'][$type][] = $message;
}

/** Returns and clears flash messages: ['success' => [...], 'error' => [...]]. */
function take_flashes(): array {
  $f = $_SESSION['flash'] ?? [];
  unset($_SESSION['flash']);
  return $f;
}

function csrf_token(): string {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

function csrf_field(): string {
  return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Stops the request if the POSTed CSRF token is missing or wrong. */
function csrf_verify(): void {
  $sent = (string)($_POST['csrf_token'] ?? '');
  if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
    http_response_code(400);
    exit('Your session expired or the form was invalid. Please go back, refresh the page and try again.');
  }
}

function require_post(): void {
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
  }
}

/** Small input helpers: trimmed strings and ints from $_POST / $_GET. */
function post_str(string $key, int $maxLen = 255): string {
  $v = $_POST[$key] ?? '';
  if (!is_string($v)) return '';
  return mb_substr(trim($v), 0, $maxLen);
}

function post_int(string $key, int $default = 0): int {
  $v = $_POST[$key] ?? null;
  return (is_scalar($v) && preg_match('/^-?\d+$/', trim((string)$v))) ? (int)$v : $default;
}

function get_int(string $key, int $default = 0): int {
  $v = $_GET[$key] ?? null;
  return (is_scalar($v) && preg_match('/^-?\d+$/', trim((string)$v))) ? (int)$v : $default;
}

/** Generic error page instead of leaking SQL/stack details to visitors. */
function gf_exception_handler(Throwable $ex): void {
  error_log('[GlamFit] ' . get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
  if (!headers_sent()) {
    http_response_code(500);
  }
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Something went wrong</title></head>'
     . '<body style="font-family:sans-serif;padding:40px;text-align:center">'
     . '<h1>Something went wrong</h1><p>Please try again in a moment.</p>';
  if (app_debug()) {
    echo '<pre style="text-align:left;white-space:pre-wrap">' . e($ex->getMessage() . "\n" . $ex->getFile() . ':' . $ex->getLine()) . '</pre>';
  }
  echo '</body></html>';
  exit;
}
set_exception_handler('gf_exception_handler');
