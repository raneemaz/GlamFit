<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logs out members, admins and instructors alike, and revokes the remember-me token.
logout_everyone();
header("Location: index.php");
exit;
