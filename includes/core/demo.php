<?php
/**
 * Portfolio demo mode (DEMO_MODE=1 in .env).
 *  - Public demo accounts (member, instructor, admin) shown on the login pages, typed in by a button.
 *  - A small "portfolio demo" badge on every page.
 *  - Actions that would break the demo for the next visitor are turned off.
 *  - The data is restored from database/demo_seed.sql once a day (dates are relative to now,
 *    so charts and "recent activity" always look current).
 */

function demo_mode(): bool {
  return gf_env('DEMO_MODE', '0') === '1';
}

/** The three demo logins. They are public on purpose: this is a portfolio demo. */
function demo_accounts(): array {
  $pass = (string)gf_env('DEMO_PASSWORD', 'demo1234');
  return [
    'member'     => ['label' => 'Member',     'email' => 'member@glamfit.com', 'password' => $pass,
                     'about' => 'Book classes, pay, see your activity'],
    'instructor' => ['label' => 'Instructor', 'email' => 'ethan@glamfit.com',  'password' => $pass,
                     'about' => 'Your classes, members and earnings'],
    'admin'      => ['label' => 'Admin',      'email' => 'admin@glamfit.com',  'password' => $pass,
                     'about' => 'Dashboards, classes, coaches, members'],
  ];
}

/** Stops an action that would spoil the demo for other visitors. */
function demo_block(string $what): void {
  if (demo_mode()) {
    throw new ForbiddenError("$what is turned off in this demo, so the next visitor sees the same data.");
  }
}

/** "Use this account" cards for a login form. $roles: any of member / instructor / admin. */
function demo_login_cards(array $roles): string {
  if (!demo_mode()) return '';
  $all = demo_accounts();
  $html = '<div class="demo-logins" aria-label="Demo accounts"><p class="demo-logins-title">Portfolio demo: try an account</p>';
  foreach ($roles as $role) {
    if (!isset($all[$role])) continue;
    $a = $all[$role];
    $html .= '<div class="demo-login">'
      . '<div class="demo-login-text"><strong>' . e($a['label']) . '</strong>'
      . '<span>' . e($a['email']) . ' · ' . e($a['password']) . '</span></div>'
      . '<button type="button" class="demo-fill" data-demo-email="' . e($a['email']) . '" data-demo-password="' . e($a['password']) . '"'
      . ' aria-label="Fill in the ' . e(strtolower($a['label'])) . ' demo account">Use this account</button>'
      . '</div>';
  }
  return $html . '</div>';
}

/** Adds the demo badge right after <body ...> on HTML pages (used as an output-buffer callback). */
function demo_inject_badge(string $html): string {
  if (stripos($html, '<body') === false || stripos($html, '<html') === false) {
    return $html;
  }
  $repo = (string)gf_env('DEMO_REPO_URL', 'https://github.com/raneemaz/GlamFit');
  $badge = '<div class="demo-badge" role="note">'
    . '<span class="demo-dot" aria-hidden="true"></span>'
    . '<span class="demo-badge-text"><strong>Portfolio demo</strong> · payments are simulated · data resets daily</span>'
    . ($repo !== '' ? '<a href="' . e($repo) . '" target="_blank" rel="noopener">Code on GitHub</a>' : '')
    . '<button type="button" class="demo-badge-close" aria-label="Hide this note">&times;</button>'
    . '</div>';
  return preg_replace('/<body\b[^>]*>/i', '$0' . $badge, $html, 1) ?? $html;
}

/* ---------- Daily reset ---------- */

function demo_state_file(): string {
  return GF_ROOT . '/storage/demo_reset.txt';
}

/** The time of the last reset, which also works as an "epoch" for logging out old sessions. */
function demo_last_reset(): int {
  $f = demo_state_file();
  return is_readable($f) ? (int)trim((string)file_get_contents($f)) : 0;
}

/** Restores the demo data from database/demo_seed.sql. */
function demo_reset_now(): void {
  $sqlFile = GF_ROOT . '/database/demo_seed.sql';
  if (!is_readable($sqlFile)) {
    throw new RuntimeException('database/demo_seed.sql is missing.');
  }
  $pdo = db();
  foreach (preg_split('/;\s*\R/', (string)file_get_contents($sqlFile)) as $stmt) {
    $stmt = trim($stmt);
    if ($stmt === '' || strpos($stmt, '--') === 0 && strpos($stmt, "\n") === false) continue;
    $pdo->exec($stmt);
  }
  if (!is_dir(dirname(demo_state_file()))) {
    @mkdir(dirname(demo_state_file()), 0755, true);
  }
  file_put_contents(demo_state_file(), (string)time());
}

/** Resets the data when it is older than DEMO_RESET_HOURS (default 24). One request does it; others wait. */
function demo_maybe_reset(): void {
  $hours = max(1, (int)gf_env('DEMO_RESET_HOURS', '24'));
  if (time() - demo_last_reset() < $hours * 3600) return;
  $pdo = db();
  if ((int)$pdo->query("SELECT GET_LOCK('glamfit_demo_reset', 20)")->fetchColumn() !== 1) return;
  try {
    clearstatcache();
    if (time() - demo_last_reset() >= $hours * 3600) {
      demo_reset_now();
    }
  } finally {
    $pdo->query("SELECT RELEASE_LOCK('glamfit_demo_reset')");
  }
}

/** After a reset, sessions from before it point at accounts that may be gone: log them out. */
function demo_check_session_epoch(): void {
  if (session_status() !== PHP_SESSION_ACTIVE) return;
  $epoch = demo_last_reset();
  if (isset($_SESSION['gf_demo_epoch']) && (int)$_SESSION['gf_demo_epoch'] !== $epoch) {
    logout_everyone();
    if (session_status() !== PHP_SESSION_ACTIVE) {
      session_start();
      session_regenerate_id(true);
    }
  }
  $_SESSION['gf_demo_epoch'] = $epoch;
}
