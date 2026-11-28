<?php
require_once __DIR__ . '/../includes/class_admin.php';

require_admin();
require_post();
csrf_verify();

$id = post_int('instructor_id');
$picture = null;
try {
  $old = db_one('SELECT picture FROM instructor WHERE instructor_id = ? AND is_active = 1', [$id]);
  if (!$old) throw new ValidationError('Instructor not found.');
  $d = instructor_form_input($id);
  $picture = store_uploaded_image('instructor_image', 'instructors');
  db_run(
    'UPDATE instructor SET first_name = ?, last_name = ?, email = ?, specialty = ?, information = ?' . ($picture ? ', picture = ?' : '') . ' WHERE instructor_id = ?',
    array_merge([$d['first_name'], $d['last_name'], $d['email'], $d['specialty'], $d['information']], $picture ? [$picture] : [], [$id])
  );
  if ($picture && $old['picture']) delete_stored_image($old['picture'], 'instructors');
  flash('success', "Instructor '{$d['first_name']} {$d['last_name']}' has been updated.");
} catch (ValidationError $e) {
  if ($picture) delete_stored_image($picture, 'instructors');
  flash('error', $e->getMessage());
}
redirect_local('admin-instructors.php');
