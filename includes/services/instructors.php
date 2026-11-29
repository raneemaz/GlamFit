<?php
/**
 * Instructors: validation, create/update/deactivate, and lists for the admin pages.
 */

/** Validates the instructor form. Throws ValidationError. */
function instructor_form_input(array $input, int $ignoreId = 0): array {
  $d = Validator::of($input)
    ->name('first_name', 'First name', 60)
    ->name('last_name', 'Last name', 60)
    ->email('email')
    ->str('specialty', 'Specialty', ['max' => 255])
    ->str('information', 'Information', ['max' => 2000, 'multiline' => true])
    ->validate();

  if (db_value('SELECT 1 FROM instructor WHERE email = ? AND instructor_id <> ?', [$d['email'], $ignoreId])) {
    throw new ValidationError('Another instructor already uses this email.', ['email' => 'Another instructor already uses this email.']);
  }
  return $d;
}

/**
 * Creates an instructor with a random temporary password.
 * Returns ['instructor_id' => ..., 'temp_password' => ...].
 */
function create_instructor(array $d, ?string $picture): array {
  $tempPassword = substr(strtr(base64_encode(random_bytes(9)), '+/', 'Kx'), 0, 12);
  db_run(
    'INSERT INTO instructor (first_name, last_name, email, password, specialty, information, picture, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
    [$d['first_name'], $d['last_name'], $d['email'], password_hash($tempPassword, PASSWORD_DEFAULT), $d['specialty'], $d['information'], $picture]
  );
  return ['instructor_id' => (int)db()->lastInsertId(), 'temp_password' => $tempPassword];
}

/** Updates an active instructor; replaces the picture only when a new one was uploaded. */
function update_instructor(int $id, array $d, ?string $picture): void {
  $old = db_one('SELECT picture, email FROM instructor WHERE instructor_id = ? AND is_active = 1', [$id]);
  if (!$old) {
    throw new NotFoundError('Instructor not found.');
  }
  if (strcasecmp((string)$old['email'], (string)$d['email']) !== 0) {
    demo_block("Changing an instructor's login email"); // keeps the demo logins working
  }
  db_run(
    'UPDATE instructor SET first_name = ?, last_name = ?, email = ?, specialty = ?, information = ?' . ($picture ? ', picture = ?' : '') . ' WHERE instructor_id = ?',
    array_merge([$d['first_name'], $d['last_name'], $d['email'], $d['specialty'], $d['information']], $picture ? [$picture] : [], [$id])
  );
  if ($picture && $old['picture']) {
    delete_stored_image($old['picture'], 'instructors');
  }
}

/**
 * Deactivates an instructor (keeps their history). Refused while they still teach active classes.
 * Returns their name.
 */
function deactivate_instructor(int $id): string {
  demo_block('Deactivating instructors');
  $ins = db_one('SELECT first_name, last_name FROM instructor WHERE instructor_id = ? AND is_active = 1', [$id]);
  if (!$ins) {
    throw new NotFoundError('Instructor not found.');
  }
  $name = $ins['first_name'] . ' ' . $ins['last_name'];
  $n = (int)db_value('SELECT COUNT(*) FROM class WHERE instructor_id = ? AND is_active = 1', [$id], 0);
  if ($n > 0) {
    throw new BookingError("$name still teaches $n active class(es). Reassign or archive those classes first.");
  }
  db_run('UPDATE instructor SET is_active = 0 WHERE instructor_id = ?', [$id]);
  return $name;
}

/** Active instructors for the admin list (never selects the password). */
function instructor_list(): array {
  return db_all(
    'SELECT instructor_id, first_name, last_name, email, specialty, information, picture, is_active, created_at
       FROM instructor WHERE is_active = 1 ORDER BY instructor_id ASC'
  );
}

/** id + full name of active instructors, for select boxes. */
function instructor_options(): array {
  return db_all("SELECT instructor_id, CONCAT(first_name, ' ', last_name) AS full_name FROM instructor WHERE is_active = 1 ORDER BY first_name, last_name");
}

/** "Most active" = most enrolled members across their active classes. */
function most_active_instructor(): string {
  return (string)db_value(
    "SELECT CONCAT(i.first_name, ' ', i.last_name)
       FROM instructor i
       LEFT JOIN class c ON c.instructor_id = i.instructor_id AND c.is_active = 1
       LEFT JOIN bookings b ON b.class_id = c.class_id AND b.status = 'enrolled'
      WHERE i.is_active = 1
      GROUP BY i.instructor_id, i.first_name, i.last_name
      ORDER BY COUNT(b.booking_id) DESC, COUNT(DISTINCT c.class_id) DESC
      LIMIT 1",
    [], 'N/A'
  );
}

function instructor_name(int $id): string {
  return (string)db_value("SELECT CONCAT(first_name, ' ', last_name) FROM instructor WHERE instructor_id = ?", [$id], 'Instructor');
}
