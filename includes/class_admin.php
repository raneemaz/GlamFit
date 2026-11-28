<?php
/**
 * Shared rules for creating/editing/archiving classes and handling image uploads.
 * Used by both the Admin View and the Instructor View so the two can't drift apart.
 */
require_once __DIR__ . '/booking.php';

const GF_CATEGORIES = ['HIIT', 'Cardio', 'Strength', 'Yoga', 'Pilates', 'Dance'];
const GF_MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

class ValidationError extends RuntimeException {}

/** Reads and validates the class form. Returns clean values or throws ValidationError. */
function class_form_input(?int $forcedInstructorId = null): array {
  $errors = [];

  $name        = post_str('class_name', 100);
  $description = post_str('description', 2000);
  $category    = post_str('category', 80);
  $time        = post_str('time', 8);
  $duration    = post_str('duration', 30);
  $capacity    = post_int('capacity', 0);
  $price       = post_int('price', 0);
  $instructor  = $forcedInstructorId ?? post_int('instructor_id', 0);

  $daysRaw = $_POST['days'] ?? [];
  $days = [];
  if (is_array($daysRaw)) {
    foreach (GF_WEEKDAYS as $d) {
      if (in_array($d, $daysRaw, true)) $days[] = $d;
    }
  }

  if ($name === '') $errors[] = 'Class name is required';
  if (!in_array($category, GF_CATEGORIES, true)) $errors[] = 'Please choose a valid category';
  if (!$days) $errors[] = 'Please select at least one day';
  if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) $errors[] = 'Please enter a valid time';
  if ($duration === '' || !preg_match('/\d/', $duration)) $errors[] = 'Duration is required (e.g. 50 minutes)';
  if ($capacity < 1 || $capacity > 200) $errors[] = 'Capacity must be between 1 and 200';
  if ($price < 20 || $price > 30) $errors[] = 'Price must be between 20 and 30';
  if ($instructor <= 0 || !db_value('SELECT 1 FROM instructor WHERE instructor_id = ? AND is_active = 1', [$instructor])) {
    $errors[] = 'Please select a valid instructor';
  }

  if ($errors) {
    throw new ValidationError(implode('. ', $errors) . '.');
  }

  return [
    'name' => $name, 'description' => $description, 'category' => $category,
    'time' => substr($time, 0, 5), 'duration' => $duration, 'capacity' => $capacity,
    'price' => $price, 'instructor_id' => $instructor, 'days' => $days,
  ];
}

/**
 * Validates an uploaded image by its real content (not the browser's claim), and stores it
 * under a random name with an extension chosen by us. Returns the filename, or null if none uploaded.
 */
function store_uploaded_image(string $field, string $folder): ?string {
  $f = $_FILES[$field] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    return null;
  }
  if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
    throw new ValidationError('The image could not be uploaded. Please try again.');
  }
  if ($f['size'] > GF_MAX_UPLOAD_BYTES) {
    throw new ValidationError('Image file is too large. Maximum size is 5MB.');
  }

  $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
    throw new ValidationError('Invalid image. Only JPG, PNG, GIF and WEBP images are allowed.');
  }

  $dir = realpath(__DIR__ . '/../pics') . DIRECTORY_SEPARATOR . $folder;
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    throw new RuntimeException('Upload folder is missing.');
  }
  $name = $folder . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
  if (!move_uploaded_file($f['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) {
    throw new RuntimeException('Failed to save the uploaded image.');
  }
  return $name;
}

/** Deletes a stored image (only files inside pics/<folder>, by bare filename or "pics/<folder>/x"). */
function delete_stored_image(?string $stored, string $folder): void {
  $file = basename(str_replace('\\', '/', (string)$stored));
  if ($file === '' || $file === '.' || $file === '..') return;
  $path = realpath(__DIR__ . '/../pics/' . $folder . '/' . $file);
  $base = realpath(__DIR__ . '/../pics/' . $folder);
  if ($path && $base && strpos($path, $base . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
    @unlink($path);
  }
}

/**
 * Creates or updates a class and keeps its weekly sessions in sync with the chosen days.
 * $onlyInstructor: when set, the class must belong to that instructor (Instructor View).
 * Returns the class id.
 */
function save_class(?int $classId, array $data, ?string $newPicture, ?int $onlyInstructor = null): int {
  $pdo = db();
  $pdo->beginTransaction();
  try {
    $oldPicture = null;
    if ($classId) {
      $old = db_one(
        'SELECT class_id, picture FROM class WHERE class_id = ? AND is_active = 1' . ($onlyInstructor ? ' AND instructor_id = ?' : '') . ' FOR UPDATE',
        $onlyInstructor ? [$classId, $onlyInstructor] : [$classId]
      );
      if (!$old) {
        throw new ValidationError('Class not found' . ($onlyInstructor ? ' or not yours' : '') . '.');
      }
      $oldPicture = $old['picture'];

      // Don't allow dropping a day, or shrinking capacity, below current enrollments.
      $sessions = db_all(
        "SELECT s.session_id, s.day,
                (SELECT COUNT(*) FROM bookings b WHERE b.session_id = s.session_id AND b.status = 'enrolled') AS taken
           FROM class_session s WHERE s.class_id = ? AND s.is_active = 1",
        [$classId]
      );
      foreach ($sessions as $s) {
        if (!in_array($s['day'], $data['days'], true) && (int)$s['taken'] > 0) {
          throw new ValidationError("Can't remove {$s['day']}: {$s['taken']} member(s) are enrolled in that session.");
        }
        if ((int)$s['taken'] > $data['capacity']) {
          throw new ValidationError("Capacity can't be lower than the {$s['taken']} members already enrolled on {$s['day']}.");
        }
      }

      db_run(
        'UPDATE class SET name = ?, description = ?, category = ?, price = ?, day = ?, time = ?, duration = ?,
                          capacity = ?, instructor_id = ?' . ($newPicture ? ', picture = ?' : '') . '
          WHERE class_id = ?',
        array_merge(
          [$data['name'], $data['description'], $data['category'], $data['price'], implode(', ', $data['days']),
           $data['time'], $data['duration'], $data['capacity'], $data['instructor_id']],
          $newPicture ? [$newPicture] : [],
          [$classId]
        )
      );
    } else {
      db_run(
        'INSERT INTO class (name, description, category, price, picture, day, time, duration, capacity, booked_count, instructor_id, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 1)',
        [$data['name'], $data['description'], $data['category'], $data['price'], $newPicture,
         implode(', ', $data['days']), $data['time'], $data['duration'], $data['capacity'], $data['instructor_id']]
      );
      $classId = (int)$pdo->lastInsertId();
    }

    // One weekly session per chosen day (reactivated if it existed before).
    foreach ($data['days'] as $day) {
      $existing = db_value('SELECT session_id FROM class_session WHERE class_id = ? AND day = ? ORDER BY is_active DESC, session_id LIMIT 1', [$classId, $day]);
      if ($existing) {
        db_run('UPDATE class_session SET time = ?, duration = ?, capacity = ?, is_active = 1 WHERE session_id = ?',
               [$data['time'], $data['duration'], $data['capacity'], $existing]);
      } else {
        db_run('INSERT INTO class_session (class_id, day, time, duration, capacity, booked_count, is_active) VALUES (?, ?, ?, ?, ?, 0, 1)',
               [$classId, $day, $data['time'], $data['duration'], $data['capacity']]);
      }
    }
    $placeholders = implode(',', array_fill(0, count($data['days']), '?'));
    db_run("UPDATE class_session SET is_active = 0 WHERE class_id = ? AND day NOT IN ($placeholders)",
           array_merge([$classId], $data['days']));

    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    if ($newPicture) delete_stored_image($newPicture, 'classes');
    throw $e;
  }

  // Remove the replaced image only after the database change succeeded.
  if ($newPicture && $oldPicture) {
    delete_stored_image($oldPicture, 'classes');
  }
  return $classId;
}

/**
 * Archives a class (soft delete): it disappears from the site, its sessions close and
 * current enrollments are cancelled, but booking and payment history is kept.
 * Returns ['name' => ..., 'cancelled' => number of enrollments cancelled].
 */
function archive_class(int $classId, ?int $onlyInstructor = null): array {
  $pdo = db();
  $pdo->beginTransaction();
  try {
    $c = db_one(
      'SELECT class_id, name FROM class WHERE class_id = ? AND is_active = 1' . ($onlyInstructor ? ' AND instructor_id = ?' : '') . ' FOR UPDATE',
      $onlyInstructor ? [$classId, $onlyInstructor] : [$classId]
    );
    if (!$c) {
      throw new ValidationError('Class not found' . ($onlyInstructor ? ' or not yours' : '') . '.');
    }
    $cancelled = db_run("UPDATE bookings SET status = 'cancelled', cancelled_at = NOW() WHERE class_id = ? AND status = 'enrolled'", [$classId])->rowCount();
    db_run('UPDATE class_session SET is_active = 0 WHERE class_id = ?', [$classId]);
    db_run('UPDATE class SET is_active = 0 WHERE class_id = ?', [$classId]);
    $pdo->commit();
    return ['name' => $c['name'], 'cancelled' => $cancelled];
  } catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
  }
}

/** Classes list for the management tables (seats counted from real bookings). */
function managed_classes(?int $onlyInstructor = null): array {
  return db_all(
    "SELECT c.class_id, c.name, c.description, c.category, c.price, c.picture, c.day, c.time, c.duration,
            c.capacity, c.instructor_id,
            CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
            (SELECT COUNT(*) FROM bookings b WHERE b.class_id = c.class_id AND b.status = 'enrolled') AS enrolled,
            (SELECT COUNT(*) FROM class_session s WHERE s.class_id = c.class_id AND s.is_active = 1) AS session_count
       FROM class c
       LEFT JOIN instructor i ON c.instructor_id = i.instructor_id
      WHERE c.is_active = 1" . ($onlyInstructor ? ' AND c.instructor_id = ?' : '') . "
      ORDER BY c.time, c.name",
    $onlyInstructor ? [$onlyInstructor] : []
  );
}

/** Renders flash messages with the staff pages' existing alert styles. */
function staff_flashes(): string {
  $html = '';
  foreach (take_flashes() as $type => $messages) {
    $cls = $type === 'success' ? 'alert alert-success' : 'alert alert-error';
    foreach ($messages as $m) {
      $html .= '<div class="' . $cls . '" role="' . ($type === 'success' ? 'status' : 'alert') . '">' . e($m) . '</div>';
    }
  }
  return $html;
}

/** Validates the instructor form (used by add/update instructor). */
function instructor_form_input(int $ignoreId = 0): array {
  $d = [
    'first_name'  => post_str('first_name', 60),
    'last_name'   => post_str('last_name', 60),
    'email'       => post_str('email', 255),
    'specialty'   => post_str('specialty', 255),
    'information' => post_str('information', 2000),
  ];
  $errors = [];
  if ($d['first_name'] === '' || $d['last_name'] === '') $errors[] = 'First and last name are required';
  if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email';
  if ($d['specialty'] === '') $errors[] = 'Specialty is required';
  if ($d['information'] === '') $errors[] = 'Information is required';
  if (!$errors && db_value('SELECT 1 FROM instructor WHERE email = ? AND instructor_id <> ?', [$d['email'], $ignoreId])) {
    $errors[] = 'Another instructor already uses this email';
  }
  if ($errors) throw new ValidationError(implode('. ', $errors) . '.');
  return $d;
}
