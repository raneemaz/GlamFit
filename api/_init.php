<?php
/**
 * Common start for every JSON endpoint:  require __DIR__ . '/_init.php';  (or '/../_init.php')
 * Responses: {"ok": true, "data": ...}  or  {"ok": false, "error": {"code", "message", "fields"?}}
 * State-changing calls (POST) need the CSRF token in an X-CSRF-Token header (get it from GET api/session.php).
 */
define('GF_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/** For POST endpoints: method check + CSRF in one call. Returns the request input. */
function api_post(): array {
  api_method('POST');
  api_csrf();
  return api_input();
}
