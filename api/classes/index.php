<?php
// GET api/classes/ — active classes for the catalogue.
require __DIR__ . '/../_init.php';
api_method('GET');

$out = [];
foreach (public_classes() as $c) {
  $out[] = [
    'id'          => (int)$c['class_id'],
    'name'        => $c['name'],
    'description' => (string)$c['description'],
    'category'    => $c['category'],
    'price'       => (float)$c['price'],
    'duration'    => $c['duration'],
    'days'        => $c['days'],
    'instructor'  => $c['instructor_name'],
    'image'       => picture_url($c['picture'], 'classes'),
  ];
}
api_ok($out);
