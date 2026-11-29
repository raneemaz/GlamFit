<?php
// POST api/instructor/classes/update.php (multipart: class_id + fields) — only your own classes.
require __DIR__ . '/../../_init.php';
$in = api_post();
$me = api_require_instructor();

$id = Validator::of($in)->int('class_id', 'Class', 1)->validate()['class_id'];
$data = class_form_input($in, $me);
$picture = store_uploaded_image('class_image', 'classes');
save_class($id, $data, $picture, $me);
api_ok(['class_id' => $id, 'message' => "Class '{$data['name']}' has been updated."]);
