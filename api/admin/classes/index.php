<?php
// GET api/admin/classes/ — all active classes with seats.
require __DIR__ . '/../../_init.php';
api_method('GET');
api_require_admin();

api_ok(['stats' => class_page_stats(), 'classes' => managed_classes()]);
