<?php require_once 'auth_helpers.php'; ?>

<ul class="nav-list">
  <li><a href="index.php" class="nav-link">Home</a></li>
  <li><a href="classes.php" class="nav-link">Classes</a></li>

  <?php if (!is_logged_in()): ?>
    <li><a href="joinas.php" class="btn-btn-primary">Join Now</a></li>
  <?php else: ?>
    <li><a href="logout.php" class="btn-btn-primary">Logout</a></li>
  <?php endif; ?>
</ul>
