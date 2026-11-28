<?php
/**
 * Include this first on every page:
 *   require_once __DIR__ . '/includes/bootstrap.php';        (root pages)
 *   require_once __DIR__ . '/../includes/bootstrap.php';     (Admin/Instructor View)
 */
require_once __DIR__ . '/../config.php';
date_default_timezone_set('Asia/Beirut');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
