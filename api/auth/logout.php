<?php
// POST api/auth/logout.php — logs out any role.
require __DIR__ . '/../_init.php';
api_post();

logout_everyone();
api_ok(['redirect' => 'index.php']);
