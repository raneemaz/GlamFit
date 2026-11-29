<?php
// POST api/admin/classes/update.php (multipart: class_id + class fields + optional class_image)
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$id = (int)($in['class_id'] ?? 0);
if ($id <= 0) throw new ValidationError('Invalid class.', ['class_id' => 'Invalid class.']);
$data = class_form_input($in);
$picture = store_uploaded_image('class_image', 'classes');
save_class($id, $data, $picture);
api_ok(['class_id' => $id, 'message' => "Class '{$data['name']}' has been updated."]);
