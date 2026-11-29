<?php
// GET api/admin/members/ — totals and every member with their latest membership.
require __DIR__ . '/../../_init.php';
api_method('GET');
api_require_admin();

api_ok(['stats' => member_stats(), 'members' => member_list()]);
