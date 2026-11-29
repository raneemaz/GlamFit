# GlamFit

Gym website (PHP 8 + MySQL/MariaDB, runs on XAMPP). Members browse classes, pick a
weekly session (day + time), pay, and track everything on **My Classes**. Admins and
instructors manage classes, members, subscriptions and earnings.

## Setup

1. **Settings.** Copy `.env.example` to `.env` and fill in your database and Gmail SMTP
   values (use a Google *app password*). `.env` is git-ignored and blocked from the web.
2. **Database.** For a fresh install, import `database/glamfit.sql` in phpMyAdmin.
   Then upgrade the database (new or existing) by running this from the project folder:

   ```
   C:\xampp\php\php.exe database\migrate.php
   ```

   It's safe to run again; finished steps are skipped. It also hashes any admin or
   instructor passwords that were stored in plain text.
3. **Admin account.**

   ```
   C:\xampp\php\php.exe database\create_admin.php you@example.com "Your Name"
   ```

## Site settings (.env)

- `APP_URL`: full address of the site, used in password-reset emails (e.g. `http://localhost/GlamFit1`).
- `GYM_ADDRESS`, `GYM_PHONE`, `GYM_EMAIL`: shown in the footer; leave one empty to hide it.
- `SOCIAL_INSTAGRAM`, `SOCIAL_FACEBOOK`, `SOCIAL_TIKTOK`: full `https://` links; empty means no icon.

Members reset a forgotten password from **Login → Forgot Password?** (emailed link, valid 60 minutes).
Staff passwords are reset by an admin with `database\reset_password.php`.

## How booking works

- Each class has one weekly **session** per selected day (`class_session`).
- A member books **one session**. `bookings` is the only enrollment table
  (`enrolled` / `cancelled`), and every purchase adds a row to `payments`.
- Seats are counted from real bookings inside a locked transaction, so a session
  can't be overbooked.
- Members with an active **Silver or Gold** membership book classes at no extra cost
  (recorded as a $0 payment with method `membership`). Basic and frozen memberships pay per class.
- Instructors earn 80% of each paid booking and a flat fee (`INSTRUCTOR_FEE_INCLUDED_BOOKING` in `.env`,
  default $10) for each membership-included booking. The amount is saved on the payment when the
  booking is made, so changing the fee later doesn't rewrite past earnings.
- Members can unenroll from **My Classes**. The seat is released; refunds are not
  automatic.

## Manual test checklist

| Area | Steps | Expected |
|------|-------|----------|
| Register / login | Register; log in with and without *Remember Me*; close the browser and reopen | Remembered login only when the box was ticked |
| Lockout | Wrong password 5× for one email | "Too many failed attempts" for 15 min |
| Booking | Classes → a class → pick a day/time → Book → pay with an 8-digit Lebanese mobile (e.g. 71123456) | Success page with a reference; class appears in My Classes |
| Capacity | Fill a session (capacity 1 is easiest) with a second account | Session shows **Full** and can't be selected |
| Double booking | Book the same session twice | Disabled, with "You're enrolled" |
| Guest booking | Log out, pick a session, Book | Login page, then straight to payment |
| Unenroll | My Classes → Unenroll | Seat count goes back up; the timeline shows "Unenrolled" |
| Membership | Membership → buy a plan → try a second plan | Second one is refused while the first is active |
| Included classes | With an active **Silver or Gold** plan, open a class | Price shows "Included in your … Membership"; **Book (included)** enrolls you with no payment step. Basic or frozen plans still pay |
| Staff access | Log out, open `Admin View/admin-dashboard.php` | Redirected to the staff login |
| Admin classes | Add a class with 2 days | Category saved and 2 sessions created; can't remove a day that has members |
| Uploads | Upload a `.php` file renamed to `.png` | "Invalid image" |
| Instructor | Log in as an instructor; try to edit another instructor's class | "Class not found or not yours" |
| Members | Admin → Members → a member with an active plan → Freeze / Unfreeze / Cancel Membership | Status changes and shows in their My Classes |
