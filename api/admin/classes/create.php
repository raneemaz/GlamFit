<?php
// POST api/admin/classes/create.php (multipart: class fields + optional class_image)
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$data = class_form_input($in);
$picture = store_uploaded_image('class_image', 'classes');
$id = save_class(null, $data, $picture);
api_ok(['class_id' => $id, 'message' => "Class '{$data['name']}' has been added."], 201);
