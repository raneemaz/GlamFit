<?php
/**
 * Public catalogue: classes, sessions shown to visitors, coaches and the home page figures.
 */

/** The first few active classes, for the home page. */
function featured_classes(int $limit = 3): array {
  return db_all(
    "SELECT class_id, name, description, duration, picture
       FROM `class`
      WHERE is_active = 1
      ORDER BY class_id ASC
      LIMIT " . max(1, $limit)
  );
}

/** Real figures for the home page (members, weekly sessions, coaches, bookings made). */
function site_stats(): array {
  return db_one(
    "SELECT (SELECT COUNT(*) FROM `user`) AS members,
            (SELECT COUNT(*) FROM class_session s JOIN class c ON c.class_id = s.class_id WHERE s.is_active = 1 AND c.is_active = 1) AS sessions,
            (SELECT COUNT(*) FROM instructor WHERE is_active = 1) AS coaches,
            (SELECT COUNT(*) FROM bookings WHERE status IN ('enrolled', 'cancelled')) AS bookings"
  );
}

/** Every active class with its instructor and short weekday list ("Mon, Wed"). */
function public_classes(): array {
  return db_all(
    "SELECT c.class_id, c.name, c.description, c.category, c.price, c.duration, c.picture,
            CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
            (SELECT GROUP_CONCAT(LEFT(s.day, 3) ORDER BY FIELD(s.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') SEPARATOR ', ')
               FROM class_session s WHERE s.class_id = c.class_id AND s.is_active = 1) AS days
       FROM `class` c
       LEFT JOIN `instructor` i ON c.instructor_id = i.instructor_id
      WHERE c.is_active = 1
      ORDER BY c.class_id ASC"
  );
}

/** One active class with its instructor, or null. */
function public_class(int $classId): ?array {
  return db_one(
    "SELECT c.class_id, c.name, c.description, c.category, c.price, c.picture,
            CONCAT_WS(' ', i.first_name, i.last_name) AS instructor_name,
            i.information AS instructor_info
       FROM `class` c
       LEFT JOIN `instructor` i ON c.instructor_id = i.instructor_id
      WHERE c.is_active = 1 AND c.class_id = ?
      LIMIT 1",
    [$classId]
  );
}

/** Active coaches for the team page (never includes passwords). */
function public_instructors(): array {
  return db_all(
    "SELECT instructor_id, first_name, last_name, specialty, information, picture
       FROM instructor
      WHERE is_active = 1
      ORDER BY instructor_id ASC"
  );
}
