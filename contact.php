<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Classic form post from the home page (the same action is POST api/contact.php for fetch()).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  redirect('index.php#contact');
}
csrf_verify();

$old = [
  'name'    => post_str('name', 100),
  'phone'   => post_str('phone', 20),
  'message' => post_str('message', 2000),
];

try {
  send_contact_message($old);
  $_SESSION['contact_success'] = "Message sent successfully!";
} catch (ValidationError $e) {
  $_SESSION['contact_errors'] = $e->fields ?: ['global' => $e->getMessage()];
  $_SESSION['contact_old'] = $old;
} catch (AppError $e) {
  $_SESSION['contact_errors'] = ['global' => $e->getMessage()];
  $_SESSION['contact_old'] = $old;
}
redirect('index.php#contact');
