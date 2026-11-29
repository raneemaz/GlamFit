<?php
// POST api/instructor/classes/update.php (multipart: class_id + fields) — only your own classes.
require __DIR__ . '/../../_init.php';
$in = api_post();
$me = api_require_instructor();

$id = (int)($in['class_id'] ?? 0);
if ($id <= 0) throw new ValidationError('Invalid class.', ['class_id' => 'Invalid class.']);
$data = class_form_input($in, $me);
$picture = store_uploaded_image('class_image', 'classes');
save_class($id, $data, $picture, $me);
api_ok(['class_id' => $id, 'message' => "Class '{$data['name']}' has been updated."]);
