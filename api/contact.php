<?php
// POST api/contact.php {name, phone, message}
require __DIR__ . '/_init.php';
$in = api_post();

api_ok(['message' => send_contact_message($in)]);
