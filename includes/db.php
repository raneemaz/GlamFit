<?php
require_once __DIR__ . '/../config.php';

/**
 * Shared PDO connection. Every query in the app goes through prepared
 * statements on this object; errors are thrown as PDOException.
 */
function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) {
    return $pdo;
  }

  $dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    gf_env('DB_HOST', 'localhost'),
    (int)gf_env('DB_PORT', '3306'),
    gf_env('DB_NAME', 'glamfit')
  );

  $pdo = new PDO($dsn, (string)gf_env('DB_USER', 'root'), (string)gf_env('DB_PASS', ''), [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ]);
  // Keep MySQL NOW() in the same timezone as PHP date().
  $pdo->exec("SET time_zone = " . $pdo->quote(date('P')));
  return $pdo;
}

/** Run a prepared statement and return it. */
function db_run(string $sql, array $params = []): PDOStatement {
  $stmt = db()->prepare($sql);
  $stmt->execute($params);
  return $stmt;
}

/** First row or null. */
function db_one(string $sql, array $params = []): ?array {
  $row = db_run($sql, $params)->fetch();
  return $row === false ? null : $row;
}

/** All rows. */
function db_all(string $sql, array $params = []): array {
  return db_run($sql, $params)->fetchAll();
}

/** First column of the first row (e.g. COUNT/SUM), or $default. */
function db_value(string $sql, array $params = [], $default = null) {
  $v = db_run($sql, $params)->fetchColumn();
  return ($v === false || $v === null) ? $default : $v;
}
