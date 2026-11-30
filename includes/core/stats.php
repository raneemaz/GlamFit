<?php
/**
 * Privacy-friendly visitor statistics (on when a stats key exists: STATS_KEY in .env or storage/stats.key).
 *  - Unique visitors per day: the IP and browser are mixed with a secret that changes every day and
 *    only a short hash is kept, so a visitor cannot be traced or recognised across days.
 *  - Page views per page and day, and counted events (demo logins by role, sign-ups, bookings).
 *  - Bots and the owner's own browser (marked from the stats page) are not counted.
 * The tables are created on first use, and the daily demo reset never touches them.
 */

function stats_key(): string {
  $key = (string)gf_env('STATS_KEY', '');
  if ($key === '' && is_readable(GF_ROOT . '/storage/stats.key')) {
    $key = trim((string)file_get_contents(GF_ROOT . '/storage/stats.key'));
  }
  return strlen($key) >= 16 ? $key : '';
}

function stats_enabled(): bool {
  return PHP_SAPI !== 'cli' && stats_key() !== '';
}

/** Creates the tables once (remembered in storage/, so later requests skip the check). */
function stats_ensure_tables(): void {
  static $done = false;
  $flag = GF_ROOT . '/storage/stats_tables_v1';
  if ($done || is_file($flag)) { $done = true; return; }
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS stat_visitors (
      day DATE NOT NULL, visitor CHAR(16) NOT NULL, views INT NOT NULL DEFAULT 1,
      PRIMARY KEY (day, visitor)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS stat_pageviews (
      day DATE NOT NULL, path VARCHAR(120) NOT NULL, views INT NOT NULL DEFAULT 1,
      PRIMARY KEY (day, path)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS stat_events (
      day DATE NOT NULL, event VARCHAR(40) NOT NULL, count INT NOT NULL DEFAULT 1,
      PRIMARY KEY (day, event)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  @file_put_contents($flag, (string)time());
  $done = true;
}

function stats_is_bot(): bool {
  $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
  return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|preview|headless|curl|wget|python|java\/|php\/|go-http|monitor|uptime|lighthouse|facebookexternalhit|linkedinbot/', $ua);
}

/** True when this browser should not be counted (bots, or the owner after visiting the stats page). */
function stats_skip(): bool {
  return !stats_enabled() || stats_is_bot() || isset($_COOKIE['gf_nostat']);
}

/** Today's anonymous visitor code: a daily-salted hash of IP + browser, cut to 16 characters. */
function stats_visitor(): string {
  $salt = hash_hmac('sha256', date('Y-m-d'), stats_key());
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
  $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
  return substr(hash('sha256', $salt . '|' . $ip . '|' . $ua), 0, 16);
}

/** Counts a page view (HTML pages only, GET requests). Never breaks the page. */
function stats_track_pageview(): void {
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || stats_skip()) return;
  try {
    stats_ensure_tables();
    $path = str_replace('\\', '/', substr((string)($_SERVER['SCRIPT_FILENAME'] ?? ''), strlen(GF_ROOT) + 1));
    if ($path === '' || $path === 'stats.php') return;
    $today = date('Y-m-d');
    db_run('INSERT INTO stat_visitors (day, visitor) VALUES (?, ?) ON DUPLICATE KEY UPDATE views = views + 1', [$today, stats_visitor()]);
    db_run('INSERT INTO stat_pageviews (day, path) VALUES (?, ?) ON DUPLICATE KEY UPDATE views = views + 1', [$today, substr($path, 0, 120)]);
  } catch (Throwable $e) {
    error_log('[GlamFit stats] ' . $e->getMessage());
  }
}

/** Counts an event, e.g. login_member, login_admin, register, booking, membership. */
function stats_event(string $event): void {
  if (stats_skip()) return;
  try {
    stats_ensure_tables();
    db_run('INSERT INTO stat_events (day, event) VALUES (?, ?) ON DUPLICATE KEY UPDATE count = count + 1', [date('Y-m-d'), substr($event, 0, 40)]);
  } catch (Throwable $e) {
    error_log('[GlamFit stats] ' . $e->getMessage());
  }
}
