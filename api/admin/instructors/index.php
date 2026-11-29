<?php
// GET api/admin/instructors/
require __DIR__ . '/../../_init.php';
api_method('GET');
api_require_admin();

$list = instructor_list();
foreach ($list as &$i) {
  $i['image'] = picture_url($i['picture'], 'instructors', 'Icons/profile.png');
}
unset($i);
api_ok(['most_active' => most_active_instructor(), 'instructors' => $list]);
