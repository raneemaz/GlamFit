<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

/* ------------------------------------------------------------------ */
/* Session                                                             */
/* ------------------------------------------------------------------ */

if (session_status() === PHP_SESSION_NONE) {
  $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}

const GF_REMEMBER_COOKIE = 'gf_remember';
const GF_REMEMBER_DAYS   = 30;

/* ------------------------------------------------------------------ */
/* Who is logged in                                                    */
/* ------------------------------------------------------------------ */

function current_role(): ?string {
  return $_SESSION['role'] ?? null;
}

/** True when a *member* (customer) is logged in. */
function is_logged_in(): bool {
  return current_role() === 'member' && (int)($_SESSION['user_id'] ?? 0) > 0;
}

function current_user_id(): int {
  return is_logged_in() ? (int)$_SESSION['user_id'] : 0;
}

function current_admin_id(): int {
  return current_role() === 'admin' ? (int)($_SESSION['admin_id'] ?? 0) : 0;
}

function current_instructor_id(): int {
  return current_role() === 'instructor' ? (int)($_SESSION['instructor_id'] ?? 0) : 0;
}

/* ------------------------------------------------------------------ */
/* Login / logout                                                      */
/* ------------------------------------------------------------------ */

/** Start a fresh session for exactly one role (prevents fixation and role mixing). */
function start_role_session(string $role, array $data): void {
  $keepRedirect = $_SESSION['redirect_after_auth'] ?? null;
  $keepCheckout = $_SESSION['checkout'] ?? null; // a class/plan chosen before logging in
  session_regenerate_id(true);
  $_SESSION = [];
  $_SESSION['role'] = $role;
  foreach ($data as $k => $v) {
    $_SESSION[$k] = $v;
  }
  if ($keepRedirect !== null) {
    $_SESSION['redirect_after_auth'] = $keepRedirect;
  }
  if ($keepCheckout !== null && $role === 'member') {
    $_SESSION['checkout'] = $keepCheckout;
  }
}

function login_member(array $user, bool $remember = false): void {
  start_role_session('member', [
    'user_id'    => (int)$user['user_id'],
    'user_name'  => trim($user['first_name'] . ' ' . $user['last_name']),
    'user_email' => $user['email'],
  ]);
  if ($remember) {
    issue_remember_token((int)$user['user_id']);
  }
}

function login_staff(string $role, int $id): void {
  $key = $role === 'admin' ? 'admin_id' : 'instructor_id';
  start_role_session($role, [$key => $id]);
}

function logout_everyone(): void {
  forget_remember_token();
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
  }
  session_destroy();
}

/* ------------------------------------------------------------------ */
/* Brute-force throttling                                              */
/* ------------------------------------------------------------------ */

const GF_MAX_FAILED_LOGINS = 5;          // per email
const GF_MAX_FAILED_LOGINS_PER_IP = 20;   // per IP address
const GF_LOCKOUT_MINUTES   = 15;

function client_ip(): string {
  return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/**
 * True when this email had too many failed logins recently, or this IP did.
 * The IP limit is higher so one shared network (e.g. a campus) isn't locked out by a single person.
 */
function login_locked(string $scope, string $email): bool {
  $row = db_one(
    'SELECT SUM(email = ?) AS by_email, SUM(ip = ?) AS by_ip FROM login_attempts
      WHERE scope = ? AND attempted_at > (NOW() - INTERVAL ' . GF_LOCKOUT_MINUTES . ' MINUTE)',
    [strtolower($email), client_ip(), $scope]
  );
  return (int)($row['by_email'] ?? 0) >= GF_MAX_FAILED_LOGINS
      || (int)($row['by_ip'] ?? 0) >= GF_MAX_FAILED_LOGINS_PER_IP;
}

function record_failed_login(string $scope, string $email): void {
  db_run('INSERT INTO login_attempts (scope, email, ip) VALUES (?, ?, ?)', [$scope, strtolower($email), client_ip()]);
}

function clear_failed_logins(string $scope, string $email): void {
  db_run('DELETE FROM login_attempts WHERE scope = ? AND email = ?', [$scope, strtolower($email)]);
}

/* ------------------------------------------------------------------ */
/* Remember me: random selector + hashed validator stored in DB        */
/* ------------------------------------------------------------------ */

function set_remember_cookie(string $value, int $expires): void {
  setcookie(GF_REMEMBER_COOKIE, $value, [
    'expires'  => $expires,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
}

function issue_remember_token(int $userId): void {
  $selector  = bin2hex(random_bytes(12));
  $validator = bin2hex(random_bytes(32));
  $expires   = time() + GF_REMEMBER_DAYS * 86400;
  db_run(
    'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, FROM_UNIXTIME(?))',
    [$userId, $selector, hash('sha256', $validator), $expires]
  );
  set_remember_cookie($selector . ':' . $validator, $expires);
}

function forget_remember_token(): void {
  $cookie = $_COOKIE[GF_REMEMBER_COOKIE] ?? '';
  if (is_string($cookie) && strpos($cookie, ':') !== false) {
    [$selector] = explode(':', $cookie, 2);
    try {
      db_run('DELETE FROM remember_tokens WHERE selector = ?', [$selector]);
    } catch (Throwable $e) {
      // ignore: logging out must always work
    }
  }
  set_remember_cookie('', time() - 3600);
  // Also clear the old insecure cookie from before this fix.
  setcookie('remember_me', '', time() - 3600, '/');
}

/** Logs a member in from a valid remember-me cookie (called on every request). */
function try_remember_login(): void {
  if (current_role() !== null) {
    return;
  }
  $cookie = $_COOKIE[GF_REMEMBER_COOKIE] ?? '';
  if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $m)) {
    return;
  }
  $row = db_one(
    'SELECT t.token_id, t.token_hash, u.user_id, u.first_name, u.last_name, u.email
       FROM remember_tokens t JOIN `user` u ON u.user_id = t.user_id
      WHERE t.selector = ? AND t.expires_at > NOW() LIMIT 1',
    [$m[1]]
  );
  if (!$row || !hash_equals($row['token_hash'], hash('sha256', $m[2]))) {
    set_remember_cookie('', time() - 3600);
    return;
  }
  // Rotate the token on use.
  db_run('DELETE FROM remember_tokens WHERE token_id = ?', [$row['token_id']]);
  login_member($row, true);
}

try_remember_login();

/* ------------------------------------------------------------------ */
/* Where to go after login                                             */
/* ------------------------------------------------------------------ */

const GF_REDIRECT_PAGES = [
  'index.php', 'classes.php', 'class_details.php', 'learn_more.php', 'team.php',
  'choose_payment.php', 'monthlyMembership.php', 'yearlyMembership.php', 'my_activity.php',
];

/** Accepts "page.php" or "page.php?simple=query" for whitelisted member pages only. */
function set_redirect_after_auth(string $path): void {
  if (!preg_match('/^([A-Za-z_]+\.php)(\?[A-Za-z0-9_=&%-]*)?$/', $path, $m)) {
    return;
  }
  if (in_array($m[1], GF_REDIRECT_PAGES, true)) {
    $_SESSION['redirect_after_auth'] = $path;
  }
}

function pop_redirect_after_auth(string $default = 'index.php'): string {
  $target = $_SESSION['redirect_after_auth'] ?? $default;
  unset($_SESSION['redirect_after_auth']);
  return $target;
}

/* ------------------------------------------------------------------ */
/* Guards: call at the very top of a protected page                    */
/* ------------------------------------------------------------------ */

/** Members only. Sends guests to the member login, then back here. */
function require_login(string $returnTo = 'index.php'): void {
  if (!is_logged_in()) {
    set_redirect_after_auth($returnTo);
    flash('error', 'Please log in to continue.');
    redirect('login.php');
  }
}

function require_admin(): int {
  $id = current_admin_id();
  if ($id <= 0 || !db_value('SELECT 1 FROM admin WHERE admin_id = ?', [$id])) {
    $_SESSION['ia_role'] = 'admin';
    redirect('IALogin.php');
  }
  return $id;
}

function require_instructor(): int {
  $id = current_instructor_id();
  if ($id <= 0 || !db_value('SELECT 1 FROM instructor WHERE instructor_id = ? AND is_active = 1', [$id])) {
    $_SESSION['ia_role'] = 'instructor';
    redirect('IALogin.php');
  }
  return $id;
}
