<?php
/**
 * Helpers for the JSON API (files under /api).
 * Every endpoint: require api/_init.php, then api_method('POST'), read input with api_input(), reply with api_ok().
 */

/** Stops with 405 unless the request uses one of the allowed methods. */
function api_method(string ...$allowed): string {
  $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
  if (!in_array($m, $allowed, true)) {
    header('Allow: ' . implode(', ', $allowed));
    throw new class('Method not allowed.') extends AppError {
      public int $status = 405;
      public string $errorCode = 'method_not_allowed';
    };
  }
  return $m;
}

/**
 * Request body as an array: JSON bodies (Content-Type: application/json) are decoded,
 * form/multipart bodies come from $_POST. GET requests use the query string.
 */
function api_input(): array {
  static $input = null;
  if ($input !== null) return $input;
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    return $input = $_GET;
  }
  $type = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
  if (strpos($type, 'application/json') === 0) {
    $decoded = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($decoded)) {
      throw new ValidationError('The request body is not valid JSON.');
    }
    return $input = $decoded;
  }
  return $input = $_POST;
}

/** CSRF check for state-changing API calls: token in the X-CSRF-Token header or a csrf_token field. */
function api_csrf(): void {
  $sent = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? api_str(api_input(), 'csrf_token'));
  if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
    throw new class('Your session expired. Please refresh the page and try again.') extends AppError {
      public int $status = 419;
      public string $errorCode = 'csrf_failed';
    };
  }
}

function api_ok($data = null, int $status = 200): void {
  http_response_code($status);
  echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
  exit;
}

/** Role guards for the API: 401/403 JSON instead of redirects. */
function api_require_member(): int {
  if (!is_logged_in()) throw new AuthRequiredError('Please log in to continue.');
  return current_user_id();
}

function api_require_admin(): int {
  $id = current_admin_id();
  if ($id <= 0 || !db_value('SELECT 1 FROM admin WHERE admin_id = ?', [$id])) {
    throw new ForbiddenError('Admins only.');
  }
  return $id;
}

function api_require_instructor(): int {
  $id = current_instructor_id();
  if ($id <= 0 || !db_value('SELECT 1 FROM instructor WHERE instructor_id = ? AND is_active = 1', [$id])) {
    throw new ForbiddenError('Instructors only.');
  }
  return $id;
}

/** A request value as text: missing values and arrays/objects (e.g. email[]=x) become ''. */
function api_str(array $in, string $key): string {
  $v = $in[$key] ?? '';
  return is_scalar($v) ? (string)$v : '';
}
