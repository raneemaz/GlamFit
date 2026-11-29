<?php
/**
 * Creates an admin account (or resets its password) with a hashed password.
 *   C:\xampp\php\php.exe database\create_admin.php admin@example.com "Admin Name"
 * You will be asked for the password; it is never stored in plain text.
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit('Run this script from the command line.');
}
require_once __DIR__ . '/../includes/core/db.php';

$email = $argv[1] ?? '';
$name  = $argv[2] ?? 'Admin';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  fwrite(STDERR, "Usage: php database/create_admin.php email@example.com \"Name\"\n");
  exit(1);
}

$password = getenv('GF_ADMIN_PASSWORD') ?: '';
if ($password === '') {
  echo "Password (min 8 characters): ";
  $password = trim((string)fgets(STDIN));
}
if (strlen($password) < 8) {
  fwrite(STDERR, "Password must be at least 8 characters.\n");
  exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = db_value('SELECT admin_id FROM admin WHERE email = ?', [$email]);
if ($existing) {
  db_run('UPDATE admin SET password = ?, name = ? WHERE admin_id = ?', [$hash, $name, $existing]);
  echo "Updated admin #$existing\n";
} else {
  db_run('INSERT INTO admin (name, email, password) VALUES (?, ?, ?)', [$name, $email, $hash]);
  echo "Created admin #" . db()->lastInsertId() . "\n";
}
