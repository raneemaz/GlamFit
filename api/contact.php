<?php
// POST api/contact.php {name, phone, message}
require __DIR__ . '/_init.php';
$in = api_post();

send_contact_message($in);
api_ok(['message' => 'Message sent successfully!']);
