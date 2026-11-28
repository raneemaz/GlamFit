<?php
/** Shared top navigation for the public site (same look as before, one copy). */
?>
<ul class="nav-list">
  <li><a href="index.php#home" class="nav-link">Home</a></li>
  <li><a href="learn_more.php" class="nav-link">About us</a></li>
  <li><a href="classes.php" class="nav-link">Classes</a></li>
  <li><a href="monthlyMembership.php" class="nav-link">Membership</a></li>
  <li><a href="index.php#contact" class="nav-link">Contact</a></li>
  <?php if (is_logged_in()): ?>
    <li><a href="my_activity.php" class="nav-link">My Classes</a></li>
    <li><a href="logout.php" class="btn-btn-primary">Logout</a></li>
  <?php elseif (current_role() === 'admin'): ?>
    <li><a href="Admin View/admin-dashboard.php" class="btn-btn-primary">Dashboard</a></li>
  <?php elseif (current_role() === 'instructor'): ?>
    <li><a href="Instructor View/instructor-dashboard.php" class="btn-btn-primary">Dashboard</a></li>
  <?php else: ?>
    <li><a href="joinas.php" class="btn-btn-primary">Join Now</a></li>
  <?php endif; ?>
</ul>
