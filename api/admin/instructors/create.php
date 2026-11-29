<?php
// POST api/admin/instructors/create.php (multipart: first_name, last_name, email, specialty, information, instructor_image?)
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$d = instructor_form_input($in);
$picture = store_uploaded_image('instructor_image', 'instructors');
$new = create_instructor($d, $picture);
api_ok($new + ['message' => "Instructor '{$d['first_name']} {$d['last_name']}' was added."], 201);
