<?php
require_once __DIR__ . '/../includes/class_admin.php';

$instructor_id = require_instructor();

$total_classes = (int)db_value('SELECT COUNT(*) FROM class WHERE is_active = 1 AND instructor_id = ?', [$instructor_id], 0);

$classes_today = (int)db_value(
  'SELECT COUNT(*) FROM class_session s JOIN class c ON c.class_id = s.class_id
    WHERE c.is_active = 1 AND s.is_active = 1 AND c.instructor_id = ? AND s.day = ?',
  [$instructor_id, date('l')], 0
);

$most_booked = (string)db_value(
  "SELECT c.name FROM class c JOIN bookings b ON b.class_id = c.class_id AND b.status = 'enrolled'
    WHERE c.is_active = 1 AND c.instructor_id = ?
    GROUP BY c.class_id, c.name ORDER BY COUNT(*) DESC LIMIT 1",
  [$instructor_id], 'N/A'
);

$classes_result = managed_classes($instructor_id);
foreach ($classes_result as &$c) {
  $c['booked_status'] = $c['enrolled'] . ' / ' . ((int)$c['capacity'] * max(1, (int)$c['session_count']));
}
unset($c);

$my_name = (string)db_value("SELECT CONCAT(first_name, ' ', last_name) FROM instructor WHERE instructor_id = ?", [$instructor_id], 'Instructor');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Classes & Schedules - GlamFit</title>
    <link rel="stylesheet" href="../Admin View/admin_classes.css">
  <link rel="stylesheet" href="<?= asset('../theme.css') ?>">
  <link rel="stylesheet" href="<?= asset('../staff-responsive.css') ?>">
  <script src="<?= asset('../staff.js') ?>" defer></script>
</head>
<body>
    <aside class="sidebar">
            <div class="sidebar-logo">
                <img src="../Admin View/Icons/Logo-dbg.png" alt="GlamFit Logo" class="sidebar-logo-img" />
                <div class="sidebar-logo-line"></div>
            </div>

            <nav class="sidebar-nav">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-dashboard.php" title="Home">
                            <img src="../Admin View/ad-icons/house-fill.svg" width="30" height="30" alt="homepage">
                        </a>
                    </li>

                    <li class="nav-item active">
                        <a class="nav-icon" href="instructor-classes.php" title="My Classes">
                            <img src="../Admin View/ad-icons/barbell-fill.svg" width="30" height="30" alt="classes">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-members.php" title="Profile">
                            <img src="../Admin View/ad-icons/user-fill.svg" width="35" height="35" alt="profile">
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-icon" href="instructor-earnings.php" title="earnings">
                            <img src="../Admin View/ad-icons/wallet-fill.svg" width="30" height="30" alt="earnings">
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

    <div class="main-content">
        <div class="header">
            <h1>Classes & Schedules</h1>
            <div class="topbar-actions">
        <a class="main-website-btn" href="../index.php">
                <span class="btn-text">Main Website</span>
                <span class="main-icon">
                    <img src="../Admin View/ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
                </span>
            </a>
        <a class="main-website-btn logout-btn" href="../logout.php"><span class="btn-text">Logout</span></a>
      </div>
        </div>

        <?php echo staff_flashes(); ?>

        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Classes</h3>
                <div class="value"><?php echo (int)$total_classes; ?></div>
            </div>

            <div class="stat-card">
                <h3>Classes Today</h3>
                <div class="value"><?php echo (int)$classes_today; ?></div>
            </div>

            <div class="stat-card">
                <h3>Most Booked</h3>
                <div class="value" style="font-size: 24px;"><?php echo htmlspecialchars($most_booked); ?></div>
            </div>
        </div>

        <div class="content-area">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Time</th>
                            <th>Day</th>
                            <th>Duration</th>
                            <th>Booked</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes_result as $class): ?>
                        <tr>
                            <td>
                                <span class="class-name"
                                  onclick="openEditModal(<?php echo json_attr($class); ?>)">
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($class['time']); ?></td>
                            <td><?php echo htmlspecialchars($class['day']); ?></td>
                            <td><?php echo htmlspecialchars($class['duration']); ?></td>
                            <td><?php echo htmlspecialchars($class['booked_status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            
            <div class="add-class-form">
                <h2>Add New Class</h2>
                <form action="instructor_add_class.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="instructor_id" value="<?php echo $instructor_id; ?>">

                    <div class="form-group">
                        <label>Class Name:</label>
                        <input type="text" name="class_name" required>
                    </div>

                    <div class="form-group">
                        <label>Days:</label>
                        <div class="days-checkbox-group">
                            <?php
                            $days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
                            foreach($days as $d):
                              $id = "add_" . strtolower($d);
                            ?>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="<?php echo $d; ?>" id="<?php echo $id; ?>">
                                <label for="<?php echo $id; ?>"><?php echo $d; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Time:</label>
                            <input type="time" name="time" required>
                        </div>
                        <div class="form-group">
                            <label>Duration:</label>
                            <input type="text" name="duration" placeholder="e.g., 50 minutes" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description:</label>
                        <textarea name="description" rows="4"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Choose Category:</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="HIIT">HIIT</option>
                            <option value="Cardio">Cardio</option>
                            <option value="Strength">Strength</option>
                            <option value="Yoga">Yoga</option>
                            <option value="Pilates">Pilates</option>
                            <option value="Dance">Dance</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Capacity:</label>
                        <input type="number" name="capacity" min="1" max="200" value="20" required>
                    </div>
                    <div class="form-group">
                        <label>Choose Price:</label>
                        <input type="number" name="price" min="20" max="30" value="20" required>
                        <div class="price-note">Range: 20-30 Default: 20</div>
                    </div>

                    <div style="margin-bottom: 18px;">
                      <img
                        id="edit_picture_preview"
                        src=""
                        alt="Class Image"
                        style="width:100%; max-width:220px; height:auto; border-radius:12px; display:none; border:1px solid #333;"
                        onerror="this.style.display='none';"
                      >
                    </div>

                    <input type="file" name="class_image" id="edit_class_image" style="display:none;" accept="image/*">
                    <button type="button" class="add-image-btn" onclick="document.getElementById('edit_class_image').click()">
                      <span class="upload-icon">
                        <img src="../Admin View/ad-icons/image-light.svg" style="position: relative;  width: 22px; height: 22px;">
                      </span>
                      Add image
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
            <h2>Edit Class</h2>

            <form id="editForm" action="instructor_update_class.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                <input type="hidden" name="class_id" id="edit_class_id">

                <div class="form-group">
                    <label>Class Name:</label>
                    <input type="text" name="class_name" id="edit_class_name" required>
                </div>

                
                <input type="hidden" name="instructor_id" id="edit_instructor_id" value="<?php echo $instructor_id; ?>">

                <div class="form-group">
                    <label>Days:</label>
                    <div class="days-checkbox-group">
                        <?php foreach($days as $d):
                          $id = "edit_" . strtolower($d);
                        ?>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="<?php echo $d; ?>" id="<?php echo $id; ?>">
                            <label for="<?php echo $id; ?>"><?php echo $d; ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>Time:</label>
                    <input type="time" name="time" id="edit_time" required>
                </div>

                <div class="form-group">
                    <label>Duration:</label>
                    <input type="text" name="duration" id="edit_duration" required>
                </div>

                <div class="form-group">
                    <label>Change Category:</label>
                    <select name="category" id="edit_category" required>
                        <option value="HIIT">HIIT</option>
                        <option value="Cardio">Cardio</option>
                        <option value="Strength">Strength</option>
                        <option value="Yoga">Yoga</option>
                        <option value="Pilates">Pilates</option>
                        <option value="Dance">Dance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Capacity:</label>
                    <input type="number" name="capacity" id="edit_capacity" min="1" max="200" required>
                </div>
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description" id="edit_description" rows="4"></textarea>
                </div>

                <div class="form-group">
                    <label>Change Price:</label>
                    <input type="number" name="price" id="edit_price" min="20" max="30" required>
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
        let currentClassId = null;

        function openEditModal(classData) {
            currentClassId = classData.class_id;

            document.getElementById('edit_class_id').value = classData.class_id;
            document.getElementById('edit_class_name').value = classData.name;
            document.getElementById('edit_time').value = (String(classData.time || "").slice(0,5));
            document.getElementById('edit_duration').value = classData.duration;
            document.getElementById('edit_category').value = classData.category;
            document.getElementById('edit_capacity').value = classData.capacity;
            document.getElementById('edit_description').value = classData.description || '';
            document.getElementById('edit_price').value = classData.price;

            document.querySelectorAll('#editModal input[name="days[]"]').forEach(cb => cb.checked = false);

            if (classData.day) {
                const selectedDays = classData.day.split(',').map(d => d.trim());
                selectedDays.forEach(day => {
                    const checkbox = document.querySelector(`#editModal input[value="${day}"]`);
                    if (checkbox) checkbox.checked = true;
                });
            }

            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
            currentClassId = null;
        }

        function confirmDelete() {
            if (!currentClassId) return alert("No class selected");

            if (confirm("Archive this class? It will be removed from the website and current enrollments will be cancelled.")) {
                document.getElementById('delete_id').value = currentClassId;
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
<form id="deleteForm" method="POST" action="instructor_delete_class.php" style="display:none;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="class_id" id="delete_id" value="">
</form>
</body>
</html>
