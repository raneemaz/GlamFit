<?php
// POST api/admin/members/delete.php {user_id}
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$d = Validator::of($in)->int('user_id', 'Member', 1)->validate();
delete_member($d['user_id']);
api_ok(['user_id' => $d['user_id'], 'message' => 'Member deleted.']);
