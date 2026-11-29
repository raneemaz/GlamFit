<?php
require_once __DIR__ . '/../includes/class_admin.php';

require_admin();

function esc($s): string {
  return e($s);
}

function gfAdminImg(?string $dbPath, string $fallback = "../Icons/profile.png"): string {
  $p = ltrim(trim((string)$dbPath), "/\\");
  if ($p === "") return $fallback;
  if (strpos($p, "/") === false && strpos($p, "\\") === false) {
    $p = "pics/instructors/" . $p;
  }
  return "../" . str_replace("\\", '/', $p);
}

$total_instructors = (int)db_value('SELECT COUNT(*) FROM instructor WHERE is_active = 1', [], 0);

// Most active = most enrolled members across their active classes.
$most_active = (string)db_value(
  "SELECT CONCAT(i.first_name, ' ', i.last_name)
     FROM instructor i
     LEFT JOIN class c ON c.instructor_id = i.instructor_id AND c.is_active = 1
     LEFT JOIN bookings b ON b.class_id = c.class_id AND b.status = 'enrolled'
    WHERE i.is_active = 1
    GROUP BY i.instructor_id, i.first_name, i.last_name
    ORDER BY COUNT(b.booking_id) DESC, COUNT(DISTINCT c.class_id) DESC
    LIMIT 1",
  [], 'N/A'
);

// Never select the password column into the page.
$instructors_result = db_all(
  'SELECT instructor_id, first_name, last_name, email, specialty, information, picture, is_active, created_at
     FROM instructor WHERE is_active = 1 ORDER BY instructor_id ASC'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instructors - GlamFit</title>
  <link rel="stylesheet" href="admin_instructors.css">
  <link rel="stylesheet" href="<?= asset('../theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
  <script src="<?= asset('../staff.js') ?>" defer></script>
</head>
<body>

  <aside class="sidebar">
    <div class="sidebar-logo">
      <img src="../Icons/Logo-dbg.png" alt="GlamFit Logo" class="sidebar-logo-img" />
      <div class="sidebar-logo-line"></div>
    </div>

    <nav class="sidebar-nav">
      <ul class="nav-list">
        <li class="nav-item">
          <a class="nav-icon" href="admin-dashboard.php" title="Home">
            <img src="ad-icons/house-fill.svg" width="30" height="30" alt="homepage">
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-icon" href="admin-classes.php" title="Classes">
            <img src="ad-icons/barbell-fill.svg" width="30" height="30" alt="classes">
          </a>
        </li>

        <li class="nav-item active">
          <a class="nav-icon" href="admin-instructors.php" title="Instructors">
            <img src="ad-icons/notebook-fill.svg" width="35" height="35" alt="instructor">
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-icon" href="admin-members.php" title="Members">
            <img src="ad-icons/user-fill.svg" width="35" height="35" alt="members">
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-icon" href="admin-subscriptions.php" title="Subscriptions">
            <img src="ad-icons/credit-card-fill.svg" width="30" height="30" alt="subscriptions">
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-icon" href="admin-earnings.php" title="Earnings">
            <img src="ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
          </a>
        </li>
      </ul>
    </nav>
  </aside>

  <div class="main-content">

    <div class="header">
      <h1>Instructors</h1>
      <div class="topbar-actions">
        <a class="main-website-btn" href="../index.php">
        <span class="btn-text">Main Website</span>
        <span class="main-icon">
          <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
        </span>
      </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
    </div>

    <?php echo staff_flashes(); ?>

    <div class="stats-container">
      <div class="stat-card">
        <h3>Total</h3>
        <div class="value"><?php echo (int)$total_instructors; ?></div>
      </div>

      <div class="stat-card">
        <h3>Most Active</h3>
        <div class="value" style="font-size: 24px;"><?php echo esc($most_active); ?></div>
      </div>
    </div>

    <div class="content-area">

      <div class="instructors-grid">
        <?php if ($instructors_result): ?>
          <?php foreach ($instructors_result as $instructor): ?>
            <div class="instructor-card"
                 onclick="openEditModal(<?php echo json_attr($instructor); ?>)">
              <div class="instructor-header">
                <div class="instructor-image">
                  <img
                    src="<?php echo esc(gfAdminImg($instructor['picture'] ?? null)); ?>"
                    alt="<?php echo esc($instructor['first_name'] ?? 'Instructor'); ?>"
                    onerror="this.src='../Icons/default-instructor.png';"
                  >
                </div>

                <div class="instructor-info">
                  <div class="instructor-name">
                    <?php echo esc(($instructor['first_name'] ?? '') . ' ' . ($instructor['last_name'] ?? '')); ?>
                  </div>
                  <div class="instructor-code">
                    GFINS-<?php echo esc(str_pad((string)($instructor['instructor_id'] ?? 0), 3, '0', STR_PAD_LEFT)); ?>
                  </div>
                  <div class="instructor-specialty">
                    <?php echo esc($instructor['specialty'] ?? ''); ?>
                  </div>
                </div>
              </div>

              <div class="instructor-description">
                <?php echo esc($instructor['information'] ?? ''); ?>
              </div>

              <div class="instructor-email">
                <?php echo esc($instructor['email'] ?? ''); ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="add-instructor-form">
        <h2>Add New Instructor</h2>

        <form action="add_instructor.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
          <div class="form-group">
            <label>First Name:</label>
            <input type="text" name="first_name" required>
          </div>

          <div class="form-group">
            <label>Last Name:</label>
            <input type="text" name="last_name" required>
          </div>

          <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required>
          </div>

          <div class="form-group">
            <label>Specialty:</label>
            <input type="text" name="specialty" placeholder="e.g., Yoga & Pilates Instructor" required>
          </div>

          <div class="form-group">
            <label>Information:</label>
            <textarea name="information" rows="4" placeholder="Brief description about the instructor..." required></textarea>
          </div>

          <input type="file" name="instructor_image" id="instructor_image" style="display: none;" accept="image/*">
          <button type="button" class="add-image-btn" onclick="document.getElementById('instructor_image').click()">
            <span class="upload-icon"><img src="ad-icons/image-light.svg" style="position: relative;  width: 22px; height: 22px;"></span>Add image
          </button>

          <div class="form-actions">
            <button type="submit" class="btn-save">Save</button>
            <button type="reset" class="btn-cancel">Cancel</button>
          </div>
        </form>
      </div>

    </div>
  </div>

  
  <div id="editModal" class="modal">
    <div class="modal-content">
      <h2>Edit Instructor</h2>

      <form id="editForm" action="update_instructor.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
        <input type="hidden" name="instructor_id" id="edit_instructor_id">

        <div class="form-group">
          <label>First Name:</label>
          <input type="text" name="first_name" id="edit_first_name" required>
        </div>

        <div class="form-group">
          <label>Last Name:</label>
          <input type="text" name="last_name" id="edit_last_name" required>
        </div>

        <div class="form-group">
          <label>Email:</label>
          <input type="email" name="email" id="edit_email" required>
        </div>

        <div class="form-group">
          <label>Specialty:</label>
          <input type="text" name="specialty" id="edit_specialty" required>
        </div>

        <div class="form-group">
          <label>Information:</label>
          <textarea name="information" id="edit_information" rows="4" required></textarea>
        </div>


        <div class="modal-actions">
          <button type="submit" class="btn-update">Update</button>
          <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
          <button type="button" class="btn-delete" onclick="confirmDelete()">Delete</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    let currentInstructorId = null;

    function openEditModal(instructorData) {
      currentInstructorId = instructorData.instructor_id;

      document.getElementById('edit_instructor_id').value = instructorData.instructor_id;
      document.getElementById('edit_first_name').value = instructorData.first_name || "";
      document.getElementById('edit_last_name').value = instructorData.last_name || "";
      document.getElementById('edit_email').value = instructorData.email || "";
      document.getElementById('edit_specialty').value = instructorData.specialty || "";
      document.getElementById('edit_information').value = instructorData.information || "";

      
      const preview = document.getElementById("edit_picture_preview");
      if (preview) {
        let p = (instructorData.picture || "").toString().trim();
        if (p !== "") {
          p = p.replace(/^\/+/, "");
          
          if (p.indexOf("/") === -1 && p.indexOf("\\") === -1) {
            p = "pics/instructors/" + p;
          }
          preview.src = "../" + p;
          preview.style.display = "block";
        } else {
          preview.src = "";
          preview.style.display = "none";
        }
      }

      
      const fileInput = document.getElementById("edit_instructor_image");
      if (fileInput) fileInput.value = "";

      document.getElementById('editModal').classList.add('active');
    }

    function closeEditModal() {
      document.getElementById('editModal').classList.remove('active');
      currentInstructorId = null;
    }

    function confirmDelete() {
      if (!currentInstructorId) {
        alert('No instructor selected');
        return;
      }
      if (confirm("Deactivate this instructor? They will no longer be able to log in. Their past classes and earnings stay in the records.")) {
                document.getElementById('delete_id').value = currentInstructorId;
                document.getElementById('deleteForm').submit();
      }
    }

    
    document.getElementById('editModal').addEventListener('click', function(e) {
      if (e.target === this) closeEditModal();
    });

    
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeEditModal();
    });
  </script>
<form id="deleteForm" method="POST" action="delete_instructor.php" style="display:none;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="instructor_id" id="delete_id" value="">
</form>
</body>
</html>
