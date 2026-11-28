<?php
require_once __DIR__ . '/config.php';

$con = mysqli_connect(
  (string)gf_env('DB_HOST', 'localhost'),
  (string)gf_env('DB_USER', 'root'),
  (string)gf_env('DB_PASS', ''),
  (string)gf_env('DB_NAME', 'glamfit'),
  (int)gf_env('DB_PORT', '3306')
);

if (!$con) {
  die("Failed to connect to the database.");
}

mysqli_set_charset($con, "utf8mb4");
