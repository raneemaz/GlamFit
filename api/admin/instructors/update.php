<?php
// POST api/admin/instructors/update.php (multipart: instructor_id + fields + instructor_image?)
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$id = Validator::of($in)->int('instructor_id', 'Instructor', 1)->validate()['instructor_id'];
$d = instructor_form_input($in, $id);
$picture = store_uploaded_image('instructor_image', 'instructors');
update_instructor($id, $d, $picture);
api_ok(['instructor_id' => $id, 'message' => "Instructor '{$d['first_name']} {$d['last_name']}' has been updated."]);
