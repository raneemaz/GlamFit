<?php
session_start();
require_once __DIR__ . "/../glamfit_connection.php"; 

$total_classes_query = "SELECT COUNT(*) as total FROM class WHERE is_active = 1";
$total_classes_result = mysqli_query($con, $total_classes_query);
$total_classes = mysqli_fetch_assoc($total_classes_result)['total'];

$bookings_today_query = "SELECT COUNT(*) as total FROM class_booking WHERE DATE(created_at) = CURDATE()";
$bookings_today_result = mysqli_query($con, $bookings_today_query);
$bookings_today = mysqli_fetch_assoc($bookings_today_result)['total'];

$most_booked_query = "SELECT name FROM class WHERE is_active = 1 ORDER BY booked_count DESC LIMIT 1";
$most_booked_result = mysqli_query($con, $most_booked_query);
$most_booked_row = mysqli_fetch_assoc($most_booked_result);
$most_booked = $most_booked_row ? $most_booked_row['name'] : 'N/A';

$classes_query = "SELECT c.*, 
                  CONCAT(i.first_name, ' ', i.last_name) as instructor_name,
                  CONCAT(c.booked_count, ' / ', c.capacity) as booked_status
                  FROM class c
                  LEFT JOIN instructor i ON c.instructor_id = i.instructor_id
                  WHERE c.is_active = 1
                  ORDER BY c.time";
$classes_result = mysqli_query($con, $classes_query);

$instructors_query = "SELECT instructor_id, CONCAT(first_name, ' ', last_name) as full_name FROM instructor WHERE is_active = 1";
$instructors_result = mysqli_query($con, $instructors_query);
$instructors = [];
while($row = mysqli_fetch_assoc($instructors_result)) {
    $instructors[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes & Schedules - GlamFit</title>
    <link rel="stylesheet" href="admin_classes.css">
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
                <li class="nav-item active">
                    <a class="nav-icon" href="admin-classes.php" title="Classes">
                        <img src="ad-icons/barbell-fill.svg" width="30" height="30" alt="classes">
                    </a>
                </li>
                <li class="nav-item">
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
            <h1>Classes & Schedules</h1>
            <a class="main-website-btn" href="../index.php">
                <span class="btn-text">Main Website</span>
                <span class="main-icon">
                    <img src="ad-icons/arrow-circle-right.svg" width="20" height="20" alt="main website" />
                </span>
            </a>
        </div>
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success']; 
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Classes</h3>
                <div class="value"><?php echo $total_classes; ?></div>
            </div>
            <div class="stat-card">
                <h3>Bookings Today</h3>
                <div class="value"><?php echo $bookings_today; ?></div>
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
                            <th>Instructor</th>
                            <th>Booked</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($class = mysqli_fetch_assoc($classes_result)): ?>
                        <tr>
                            <td>
                                <span class="class-name" onclick='openEditModal(<?php echo json_encode($class, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($class['time']); ?></td>
                            <td><?php echo htmlspecialchars($class['day']); ?></td>
                            <td><?php echo htmlspecialchars($class['duration']); ?></td>
                            <td><?php echo htmlspecialchars($class['instructor_name']); ?></td>
                            <td><?php echo htmlspecialchars($class['booked_status']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="add-class-form">
                <h2>Add New Class</h2>
                <form action="add_class.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Class Name:</label>
                        <input type="text" name="class_name" required>
                    </div>
                    <div class="form-group">
                        <label>Instructor:</label>
                        <select name="instructor_id" required>
                            <option value="">Select Instructor</option>
                            <?php foreach($instructors as $instructor): ?>
                            <option value="<?php echo $instructor['instructor_id']; ?>">
                                <?php echo htmlspecialchars($instructor['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Days:</label>
                        <div class="days-checkbox-group">
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Monday" id="add_monday">
                                <label for="add_monday">Monday</label>
                            </div>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Tuesday" id="add_tuesday">
                                <label for="add_tuesday">Tuesday</label>
                            </div>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Wednesday" id="add_wednesday">
                                <label for="add_wednesday">Wednesday</label>
                            </div>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Thursday" id="add_thursday">
                                <label for="add_thursday">Thursday</label>
                            </div>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Friday" id="add_friday">
                                <label for="add_friday">Friday</label>
                            </div>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Saturday" id="add_saturday">
                                <label for="add_saturday">Saturday</label>
                            </div>
                            <div class="day-checkbox">
                                <input type="checkbox" name="days[]" value="Sunday" id="add_sunday">
                                <label for="add_sunday">Sunday</label>
                            </div>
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
            <h2>Edit Class</h2>
            

            <form id="editForm" action="update_class.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="class_id" id="edit_class_id">
                <div class="form-group">
                    <label>Class Name:</label>
                    <input type="text" name="class_name" id="edit_class_name" required>
                </div>
                <div class="form-group">
                    <label>Instructor:</label>
                    <select name="instructor_id" id="edit_instructor_id" required>
                        <?php foreach($instructors as $instructor): ?>
                        <option value="<?php echo $instructor['instructor_id']; ?>">
                            <?php echo htmlspecialchars($instructor['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Days:</label>
                    <div class="days-checkbox-group">
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Monday" id="edit_monday">
                            <label for="edit_monday">Monday</label>
                        </div>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Tuesday" id="edit_tuesday">
                            <label for="edit_tuesday">Tuesday</label>
                        </div>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Wednesday" id="edit_wednesday">
                            <label for="edit_wednesday">Wednesday</label>
                        </div>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Thursday" id="edit_thursday">
                            <label for="edit_thursday">Thursday</label>
                        </div>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Friday" id="edit_friday">
                            <label for="edit_friday">Friday</label>
                        </div>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Saturday" id="edit_saturday">
                            <label for="edit_saturday">Saturday</label>
                        </div>
                        <div class="day-checkbox">
                            <input type="checkbox" name="days[]" value="Sunday" id="edit_sunday">
                            <label for="edit_sunday">Sunday</label>
                        </div>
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
            console.log('Opening modal with data:', classData);
            currentClassId = classData.class_id;
            document.getElementById('edit_class_id').value = classData.class_id;
            document.getElementById('edit_class_name').value = classData.name;
            document.getElementById('edit_instructor_id').value = classData.instructor_id;
            document.getElementById('edit_time').value = classData.time;
            document.getElementById('edit_duration').value = classData.duration;
            document.getElementById('edit_category').value = classData.category;
            document.getElementById('edit_capacity').value = classData.capacity;
            document.getElementById('edit_description').value = classData.description || '';
            document.getElementById('edit_price').value = classData.price;
            document.querySelectorAll('#editModal input[name="days[]"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            if (classData.day) {
                const selectedDays = classData.day.split(',').map(day => day.trim());
                selectedDays.forEach(day => {
                    const checkbox = document.querySelector(`#editModal input[value="${day}"]`);
                    if (checkbox) {
                        checkbox.checked = true;
                    }
                });
            }
            
            const preview = document.getElementById("edit_picture_preview");
            if (preview) {
            if (classData.picture && String(classData.picture).trim() !== "") {
                const clean = String(classData.picture).replace(/^\/+/, "");
                preview.src = "../" + clean;   
                preview.style.display = "block";
            } else {
                preview.src = "";
                preview.style.display = "none";
            }
            }

            
            let t = String(classData.time || "");
            if (t.length >= 5) t = t.slice(0, 5);
            document.getElementById("edit_time").value = t;

            const fileInput = document.getElementById("edit_class_image");
            if (fileInput) fileInput.value = "";

            document.getElementById('editModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
            currentClassId = null;
        }
        function confirmDelete() {
            if (!currentClassId) {
                alert('No class selected');
                return;
            }
            if (confirm('Are you sure you want to delete this class? This action cannot be undone.')) {
                window.location.href = 'delete_class.php?id=' + currentClassId;
            }
        }
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
</body>
</html>

