<?php
/**
 * Sets a new password for an existing admin, instructor or member.
 *   C:\xampp\php\php.exe database\reset_password.php instructor leo@glamfit.com
 * You will be asked for the new password; it is stored hashed, never in plain text.
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit('Run this script from the command line.');
}
require_once __DIR__ . '/../includes/core/db.php';

$tables = [
  'admin'      => ['table' => 'admin',      'id' => 'admin_id'],
  'instructor' => ['table' => 'instructor', 'id' => 'instructor_id'],
  'member'     => ['table' => '`user`',     'id' => 'user_id'],
];

$role  = strtolower($argv[1] ?? '');
$email = $argv[2] ?? '';
if (!isset($tables[$role]) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  fwrite(STDERR, "Usage: php database/reset_password.php admin|instructor|member email@example.com\n");
  exit(1);
}
$t = $tables[$role];

$id = db_value("SELECT {$t['id']} FROM {$t['table']} WHERE email = ?", [$email]);
if (!$id) {
  fwrite(STDERR, "No $role with email $email.\n");
  exit(1);
}

$password = getenv('GF_NEW_PASSWORD') ?: '';
if ($password === '') {
  echo "New password (min 8 characters): ";
  $password = trim((string)fgets(STDIN));
}
if (strlen($password) < 8) {
  fwrite(STDERR, "Password must be at least 8 characters.\n");
  exit(1);
}

db_run("UPDATE {$t['table']} SET password = ? WHERE {$t['id']} = ?", [password_hash($password, PASSWORD_DEFAULT), $id]);
// A password reset also clears any lockout for that email.
db_run('DELETE FROM login_attempts WHERE email = ?', [strtolower($email)]);
echo "Password updated for $role #$id ($email).\n";
