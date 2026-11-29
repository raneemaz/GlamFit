<?php
// GET api/me/activity.php — your enrollments, membership, payments and activity timeline.
require __DIR__ . '/../_init.php';
api_method('GET');
$userId = api_require_member();

$o = member_overview($userId);
foreach ($o['activity'] as &$a) {
  $a['text'] = activity_text($a);
}
unset($a);
api_ok($o);
