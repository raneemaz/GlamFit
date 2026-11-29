<?php
// POST api/admin/instructors/deactivate.php {instructor_id}
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$d = Validator::of($in)->int('instructor_id', 'Instructor', 1)->validate();
$name = deactivate_instructor($d['instructor_id']);
api_ok(['instructor_id' => $d['instructor_id'], 'message' => "Instructor '$name' was deactivated."]);
