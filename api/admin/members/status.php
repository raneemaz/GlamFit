<?php
// POST api/admin/members/status.php {user_id, action: freeze|unfreeze|cancel}
require __DIR__ . '/../../_init.php';
$in = api_post();
api_require_admin();

$d = Validator::of($in)->int('user_id', 'Member', 1)->in('action', 'Action', array_keys(GF_MEMBERSHIP_TRANSITIONS))->validate();
api_ok(change_membership_status($d['user_id'], $d['action']) + ['message' => 'Membership updated.']);
