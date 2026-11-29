<?php
// POST api/admin/classes/update.php (multipart: class_id + class fields + optional class_image)
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$id = Validator::of($in)->int('class_id', 'Class', 1)->validate()['class_id'];
$data = class_form_input($in);
$picture = store_uploaded_image('class_image', 'classes');
save_class($id, $data, $picture);
api_ok(['class_id' => $id, 'message' => "Class '{$data['name']}' has been updated."]);
