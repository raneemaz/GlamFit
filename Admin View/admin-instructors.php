<?php
session_start();
require_once __DIR__ . "/../glamfit_connection.php";


function esc($s): string {
  return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}


function gfAdminImg(?string $dbPath, string $fallback = "../Icons/default-instructor.png"): string {
  $p = trim((string)$dbPath);
  if ($p === "") return $fallback;

  $p = ltrim($p, "/\\"); 

  
  if (strpos($p, "/") === false && strpos($p, "\\") === false) {
    $p = "pics/instructors/" . $p;
  }

  return "../" . $p;
}



$total_instructors_query = "SELECT COUNT(*) as total FROM instructor WHERE is_active = 1";
$total_instructors_result = mysqli_query($con, $total_instructors_query);
$total_instructors = 0;
if ($total_instructors_result) {
  $r = mysqli_fetch_assoc($total_instructors_result);
  $total_instructors = (int)($r['total'] ?? 0);
}


$most_active_query = "SELECT CONCAT(i.first_name, ' ', i.last_name) as full_name
                      FROM instructor i
                      LEFT JOIN class c ON i.instructor_id = c.instructor_id
                      WHERE i.is_active = 1
                      GROUP BY i.instructor_id
                      ORDER BY COUNT(c.class_id) ASC
                      LIMIT 1";
$most_active_result = mysqli_query($con, $most_active_query);
$most_active_row = $most_active_result ? mysqli_fetch_assoc($most_active_result) : null;
$most_active = $most_active_row ? ($most_active_row['full_name'] ?? 'N/A') : 'N/A';


$instructors_query = "SELECT * FROM instructor WHERE is_active = 1 ORDER BY instructor_id ASC";
$instructors_result = mysqli_query($con, $instructors_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instructors - GlamFit</title>
  <link rel="stylesheet" href="admin_instructors.css">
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
      <a class="main-website-btn" href="../index.php">
        <span class="btn-text">Main Website</span>
        <span class="main-icon">
          <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
        </span>
      </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success">
        <?php echo esc($_SESSION['success']); unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-error">
        <?php echo esc($_SESSION['error']); unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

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
          <?php while ($instructor = mysqli_fetch_assoc($instructors_result)): ?>
            <div class="instructor-card"
                 onclick='openEditModal(<?php echo json_encode($instructor, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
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
          <?php endwhile; ?>
        <?php endif; ?>
      </div>

      <div class="add-instructor-form">
        <h2>Add New Instructor</h2>

        <form action="add_instructor.php" method="POST" enctype="multipart/form-data">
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
      if (confirm('Are you sure you want to delete this instructor? This action cannot be undone.')) {
        window.location.href = 'delete_instructor.php?id=' + currentInstructorId;
      }
    }

    
    document.getElementById('editModal').addEventListener('click', function(e) {
      if (e.target === this) closeEditModal();
    });

    
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeEditModal();
    });
  </script>
</body>
</html>
