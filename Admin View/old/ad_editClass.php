<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>GlamFit – Edit Class</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

  <link rel="stylesheet" href="ad_editClass.css" />
</head>
<body class="admin-body">
  <!-- Fake dark background of the dashboard -->
  <div class="fake-dashboard-bg"></div>

  <!-- Modal Backdrop -->
  <div class="class-modal-backdrop">
    <div class="class-modal">
      <div class="class-modal-header">
        <div>
          <h2>Edit Class</h2>
          <p>Update details, schedule and pricing for this class.</p>
        </div>
        <button class="class-close-btn" type="button">&times;</button>
      </div>

      <form class="class-form">
        <!-- Row 1: Name + Category -->
        <div class="form-row">
          <div class="form-field">
            <label for="class-name">Class name</label>
            <input
              type="text"
              id="class-name"
              name="class_name"
              placeholder="Morning Strength Blast"
              required
            />
          </div>

          <div class="form-field">
            <label for="class-category">Category</label>
            <select id="class-category" name="category" required>
              <option value="">Select category</option>
              <option value="hiit">Hiit</option>
              <option value="dance">Dance</option>
              <option value="pilate">Pilate</option>
              <option value="yoga">Yoga</option>
              <option value="strength">Strength</option>
            </select>
          </div>
        </div>

        <!-- Row 2: Instructor -->
        <div class="form-row">
          <div class="form-field">
            <label for="instructor">Instructor</label>
            <select id="instructor" name="instructor" required>
              <option value="">Select instructor</option>
              <option value="amelia_thompson">Amelia Thompson</option>
              <option value="leo_ramirez">Leo Ramirez</option>
              <option value="chloe_adams">Chloe Adams</option>
              <option value="ethan_brooks">Ethan Brooks</option>
              <option value="lena_moreau">Lena Moreau</option>
            </select>
          </div>

          <div class="form-field form-field-inline">
            <label for="price">Price (USD)</label>
            <div class="inline-input">
              <span class="inline-prefix">$</span>
              <input type="number" id="price" name="price" min="20" max="30" step="1" value="20" required/>
            </div>
            <p class="field-hint">Allowed: 20 – 30 USD (20$ by default)</p>
          </div>
        </div>

        <!-- Row 3: Duration -->
        <div class="form-row">
          <div class="form-field">
            <label for="duration">Duration (minutes)</label>
            <input
              type="number"
              id="duration"
              name="duration"
              min="15"
              max="90"
              step="5"
              value="60"
              required
            />
            <p class="field-hint">Maximum duration: 90 minutes.</p>
          </div>
        </div>

        <!-- Row 4: Schedule -->
        <div class="form-row form-row-full">
          <div class="form-field">
            <label>Schedule</label>
            <div class="schedule-grid">
              <div class="schedule-field">
                <span class="schedule-label">Day</span>
                <select name="weekday" required>
                  <option value="">Select day</option>
                  <option value="monday">Monday</option>
                  <option value="tuesday">Tuesday</option>
                  <option value="wednesday">Wednesday</option>
                  <option value="thursday">Thursday</option>
                  <option value="friday">Friday</option>
                  <option value="saturday">Saturday</option>
                  <option value="sunday">Sunday</option>
                </select>
              </div>

              <div class="schedule-field">
                <span class="schedule-label">Start time</span>
                <!-- HTML can't change min/max by weekday without JS,
                     so we use the widest range and explain the rules. -->
                <input
                  type="time"
                  name="start_time"
                  min="05:00"
                  max="23:00"
                  required
                />
              </div>

              <div class="schedule-field">
                <span class="schedule-label">End time</span>
                <input
                  type="time"
                  name="end_time"
                  min="05:00"
                  max="23:00"
                  required
                />
              </div>
            </div>
            <p class="field-hint">
              Gym hours: Mon–Fri 05:00–23:00, Sat–Sun 06:00–22:00.
              Make sure your class fits within these hours.
            </p>
          </div>
        </div>

        <!-- Bottom: Notes -->
        <div class="form-row form-row-full">
          <div class="form-field">
            <label for="class-notes">Notes (optional)</label>
            <textarea
              id="class-notes"
              name="notes"
              rows="3"
              placeholder="Short description or special instructions for members..."
            ></textarea>
          </div>
        </div>

        <!-- Footer buttons -->
        <div class="class-modal-footer">
          <button type="button" class="btn-text-danger">Delete class</button>

          <div class="footer-actions">
            <button type="button" class="btn-ghost">Cancel</button>
            <button type="submit" class="btn-primary">Save changes</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
