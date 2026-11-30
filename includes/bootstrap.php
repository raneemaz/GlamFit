<?php
/**
 * Loads the whole application. Every page and API endpoint starts with:
 *   require_once __DIR__ . '/includes/bootstrap.php';        (root pages)
 *   require_once __DIR__ . '/../includes/bootstrap.php';     (Admin View / Instructor View / api)
 *
 * Layout:
 *   includes/core/      config (.env), database, security, sessions & roles, errors, validation, HTTP/JSON, mail
 *   includes/services/  business rules and every SQL query (pages and API never query the DB directly)
 *   includes/views/     shared templates (nav, footer, auth page frame)
 */
require_once __DIR__ . '/core/config.php';
date_default_timezone_set('Asia/Beirut');

// Browser security headers on every page and API response:
// no framing by other sites (clickjacking), no MIME sniffing, no full URLs leaked to other sites.
if (PHP_SAPI !== 'cli' && !headers_sent()) {
  header('X-Frame-Options: SAMEORIGIN');
  header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
  header_remove('X-Powered-By');
}

require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/security.php';
require_once __DIR__ . '/core/errors.php';
require_once __DIR__ . '/core/validation.php';
require_once __DIR__ . '/core/http.php';
require_once __DIR__ . '/core/mailer.php';
require_once __DIR__ . '/core/demo.php';
require_once __DIR__ . '/core/stats.php';

set_exception_handler('gf_exception_handler');

require_once __DIR__ . '/services/payouts.php';
require_once __DIR__ . '/services/images.php';
require_once __DIR__ . '/services/booking.php';
require_once __DIR__ . '/services/classes.php';
require_once __DIR__ . '/services/instructors.php';
require_once __DIR__ . '/services/accounts.php';
require_once __DIR__ . '/services/members.php';
require_once __DIR__ . '/services/catalog.php';
require_once __DIR__ . '/services/reports.php';
require_once __DIR__ . '/services/contact.php';

require_once __DIR__ . '/views/helpers.php';

// Portfolio demo: restore the sample data once a day (before any login is checked).
if (demo_mode() && PHP_SAPI !== 'cli') {
  demo_maybe_reset();
}

// Sessions and roles last: it may log a member in from a remember-me cookie (uses the DB).
require_once __DIR__ . '/core/auth.php';

if (demo_mode() && PHP_SAPI !== 'cli') {
  demo_check_session_epoch();
  if (!defined('GF_API')) {
    ob_start('demo_inject_badge');
  }
}

// Visitor statistics (only when a stats key exists; see includes/core/stats.php).
if (!defined('GF_API')) {
  stats_track_pageview();
}
