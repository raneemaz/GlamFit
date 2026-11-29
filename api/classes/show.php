<?php
// GET api/classes/show.php?id=1 — one class with its weekly sessions and seats left.
require __DIR__ . '/../_init.php';
api_method('GET');

$id = get_int('id');
$c = $id > 0 ? public_class($id) : null;
if (!$c) throw new NotFoundError('Class not found.');

$covered = membership_including_classes(current_user_id());
$sessions = [];
foreach (class_sessions($id, current_user_id()) as $s) {
  $sessions[] = [
    'id'        => (int)$s['session_id'],
    'day'       => $s['day'],
    'time'      => format_time($s['time']),
    'duration'  => $s['duration'],
    'capacity'  => (int)$s['capacity'],
    'seats_left'=> max(0, (int)$s['capacity'] - (int)$s['taken']),
    'enrolled'  => (int)$s['mine'] > 0,
  ];
}
api_ok([
  'id'          => (int)$c['class_id'],
  'name'        => $c['name'],
  'description' => (string)$c['description'],
  'category'    => $c['category'],
  'price'       => (float)$c['price'],
  'image'       => picture_url($c['picture'], 'classes'),
  'instructor'  => ['name' => $c['instructor_name'], 'about' => (string)$c['instructor_info']],
  'included_in_membership' => $covered ? $covered['plan_type'] : null,
  'sessions'    => $sessions,
]);
