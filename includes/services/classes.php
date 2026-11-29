<?php
/**
 * Shared rules for creating/editing/archiving classes and handling image uploads.
 * Used by both the Admin View and the Instructor View so the two can't drift apart.
 */


const GF_CATEGORIES = ['HIIT', 'Cardio', 'Strength', 'Yoga', 'Pilates', 'Dance'];


/**
 * Validates the class form (HTML form or API input). $forcedInstructorId is set in the
 * Instructor View, where a class always belongs to the logged-in instructor.
 * Returns clean values or throws ValidationError.
 */
function class_form_input(array $input, ?int $forcedInstructorId = null): array {
  if ($forcedInstructorId !== null) {
    $input["instructor_id"] = $forcedInstructorId;
  }
  $v = Validator::of($input)
    ->str("class_name", "Class name", ["max" => 100])
    ->str("description", "Description", ["required" => false, "max" => 2000, "multiline" => true])
    ->in("category", "Category", GF_CATEGORIES)
    ->many("days", "Day", GF_WEEKDAYS)
    ->str("time", "Time", ["max" => 8, "pattern" => "/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/", "message" => "Please enter a valid time."])
    ->str("duration", "Duration", ["max" => 30, "pattern" => "/\d/", "message" => "Duration is required (e.g. 50 minutes)."])
    ->int("capacity", "Capacity", 1, 200)
    ->int("price", "Price", 20, 30)
    ->int("instructor_id", "Instructor", 1);
  $instructor = (int)$v->value("instructor_id");
  $v->rule($instructor > 0 && (bool)db_value("SELECT 1 FROM instructor WHERE instructor_id = ? AND is_active = 1", [$instructor]), "instructor_id", "Please select a valid instructor.");
  $d = $v->validate();

  return [
    "name" => $d["class_name"], "description" => $d["description"], "category" => $d["category"],
    "time" => substr($d["time"], 0, 5), "duration" => $d["duration"], "capacity" => $d["capacity"],
    "price" => $d["price"], "instructor_id" => $d["instructor_id"], "days" => $d["days"],
  ];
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
        throw new NotFoundError('Class not found' . ($onlyInstructor ? ' or not yours' : '') . '.');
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
  demo_block('Archiving classes');
  $pdo = db();
  $pdo->beginTransaction();
  try {
    $c = db_one(
      'SELECT class_id, name FROM class WHERE class_id = ? AND is_active = 1' . ($onlyInstructor ? ' AND instructor_id = ?' : '') . ' FOR UPDATE',
      $onlyInstructor ? [$classId, $onlyInstructor] : [$classId]
    );
    if (!$c) {
      throw new NotFoundError('Class not found' . ($onlyInstructor ? ' or not yours' : '') . '.');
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
