<?php
// POST api/instructor/classes/create.php (multipart) — the class is always yours.
require __DIR__ . '/../../_init.php';
$in = api_post();
$me = api_require_instructor();

$data = class_form_input($in, $me);
$picture = store_uploaded_image('class_image', 'classes');
$id = save_class(null, $data, $picture, $me);
api_ok(['class_id' => $id, 'message' => "Class '{$data['name']}' has been added."], 201);
