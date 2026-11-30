<?php
/**
 * Accounts: member registration and login, staff login, password resets.
 * Session handling itself (who is logged in, guards) lives in core/auth.php.
 */

const GF_RESET_MINUTES = 60;

/** Validates and creates a member account. Returns the new user row. Throws ValidationError. */
function register_member(array $input): array {
  $v = Validator::of($input)
    ->name('first_name', 'First name')
    ->name('last_name', 'Last name')
    ->email('email')
    ->password('password')
    ->int('age', 'Age', 12, 100)
    ->in('gender', 'Gender', ['Male', 'Female'])
    ->bool('terms');
  $v->rule((bool)$v->value('terms'), 'terms', 'You must accept the Terms of Service.');
  $d = $v->validate();

  if (db_value('SELECT 1 FROM `user` WHERE email = ? LIMIT 1', [$d['email']])) {
    throw new ValidationError('This email is already registered. Please log in instead.', ['email' => 'This email is already registered.']);
  }

  db_run(
    'INSERT INTO `user` (first_name, last_name, email, password, age, gender) VALUES (?, ?, ?, ?, ?, ?)',
    [$d['first_name'], $d['last_name'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $d['age'], $d['gender']]
  );
  $userId = (int)db()->lastInsertId(); // read before stats_event() runs its own INSERT
  stats_event('register');
  return [
    'user_id' => $userId,
    'first_name' => $d['first_name'],
    'last_name' => $d['last_name'],
    'email' => $d['email'],
  ];
}

/**
 * Checks member credentials (with lockout). Returns the user row on success.
 * Throws ValidationError with one generic message so accounts can't be discovered.
 */
function authenticate_member(string $email, string $password): array {
  $email = trim($email);
  if ($email === '' || $password === '') {
    throw new ValidationError('Please enter both email and password.');
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    throw new ValidationError('Please enter a valid email.', ['email' => 'Please enter a valid email.']);
  }
  if (login_locked('member', $email)) {
    throw new TooManyAttemptsError('Too many failed attempts. Please wait ' . GF_LOCKOUT_MINUTES . ' minutes and try again.');
  }

  $row = db_one('SELECT user_id, first_name, last_name, email, password FROM `user` WHERE email = ? LIMIT 1', [$email]);
  if ($row && password_verify($password, $row['password'])) {
    if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
      db_run('UPDATE `user` SET password = ? WHERE user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
    }
    clear_failed_logins('member', $email);
    stats_event('login_member');
    unset($row['password']);
    return $row;
  }

  record_failed_login('member', $email);
  throw new InvalidCredentialsError('Incorrect email or password.');
}

/**
 * Checks admin/instructor credentials. $roles is ['admin'], ['instructor'] or both (admin tried first).
 * Returns ['role' => ..., 'id' => ...]. Throws ValidationError.
 */
function authenticate_staff(string $email, string $password, array $roles): array {
  $email = trim($email);
  if ($email === '' || $password === '') {
    throw new ValidationError('Please fill in all fields.');
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    throw new ValidationError('Please enter a valid email.');
  }
  if (login_locked('staff', $email)) {
    throw new TooManyAttemptsError('Too many failed attempts. Please wait ' . GF_LOCKOUT_MINUTES . ' minutes and try again.');
  }

  foreach ($roles as $role) {
    $row = $role === 'admin'
      ? db_one('SELECT admin_id AS id, password FROM admin WHERE email = ? LIMIT 1', [$email])
      : db_one('SELECT instructor_id AS id, password FROM instructor WHERE email = ? AND is_active = 1 LIMIT 1', [$email]);
    // Only hashed passwords are accepted (database/migrate.php hashed old plain-text ones).
    if ($row && password_verify($password, (string)$row['password'])) {
      clear_failed_logins('staff', $email);
      stats_event('login_' . $role);
      return ['role' => $role, 'id' => (int)$row['id']];
    }
  }

  record_failed_login('staff', $email);
  throw new InvalidCredentialsError('Incorrect email or password.');
}

/**
 * Starts a password reset: emails a one-time link if the email belongs to a member.
 * Always behaves the same from the outside (no account discovery). Throws ValidationError.
 */
function request_password_reset(string $email): void {
  $email = trim($email);
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    throw new ValidationError('Please enter a valid email.', ['email' => 'Please enter a valid email.']);
  }
  if (login_locked('reset', $email)) {
    throw new ValidationError('Too many requests. Please wait ' . GF_LOCKOUT_MINUTES . ' minutes and try again.');
  }
  // Counts toward the limit whether or not the email exists.
  record_failed_login('reset', $email);

  $user = db_one('SELECT user_id, first_name FROM `user` WHERE email = ? LIMIT 1', [$email]);
  if (!$user) {
    return;
  }
  $token = bin2hex(random_bytes(32));
  db_run('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$user['user_id']]);
  db_run(
    'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ' . GF_RESET_MINUTES . ' MINUTE)',
    [$user['user_id'], hash('sha256', $token)]
  );
  $link = app_url('reset_password.php?token=' . $token);
  send_mail(
    $email,
    'Reset your GlamFit password',
    '<p>Hi ' . e($user['first_name']) . ',</p>'
    . '<p>Someone asked to reset the password for your GlamFit account. '
    . 'If it was you, open this link within ' . GF_RESET_MINUTES . ' minutes:</p>'
    . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
    . '<p>If you didn\'t ask for this, you can ignore this email; your password stays the same.</p>'
  );
}

/** The pending reset for a token (unused, not expired), or null. */
function find_password_reset(string $token): ?array {
  if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    return null;
  }
  return db_one(
    'SELECT r.reset_id, r.user_id, u.email
       FROM password_resets r JOIN `user` u ON u.user_id = r.user_id
      WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW()
      LIMIT 1',
    [hash('sha256', $token)]
  );
}

/** Sets the new password, uses up the token and signs out remembered devices. Throws ValidationError. */
function complete_password_reset(array $reset, array $input): void {
  $v = Validator::of($input)->password('password', 'Password');
  $v->rule(hash_equals((string)($input['password'] ?? ''), (string)($input['password_confirm'] ?? '')), 'password_confirm', "The two passwords don't match.");
  $d = $v->validate();

  $pdo = db();
  $pdo->beginTransaction();
  try {
    db_run('UPDATE `user` SET password = ? WHERE user_id = ?', [password_hash($d['password'], PASSWORD_DEFAULT), $reset['user_id']]);
    db_run('UPDATE password_resets SET used_at = NOW() WHERE reset_id = ?', [$reset['reset_id']]);
    db_run('DELETE FROM remember_tokens WHERE user_id = ?', [$reset['user_id']]);
    db_run('DELETE FROM login_attempts WHERE email = ?', [strtolower($reset['email'])]);
    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
  }
}
