<?php
// GET api/admin/members/show.php?id=1
require __DIR__ . '/../../_init.php';
api_method('GET');
api_require_admin();

$m = member_detail(get_int('id'));
if (!$m) throw new NotFoundError('Member not found.');
$m['gym_id'] = gymIdFromUserId((int)$m['user_id']);
api_ok($m);
