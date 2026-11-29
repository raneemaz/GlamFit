# GlamFit

Gym website in plain PHP 8 + MySQL/MariaDB (runs on XAMPP). Members browse classes, pick a
weekly session (day + time), pay or use their membership, and track everything on **My Classes**.
Admins and instructors manage classes, members, subscriptions and earnings. Every action is also
available as a **JSON API** for `fetch()`.

## Setup

1. **Copy the project** into `C:\xampp\htdocs\GlamFit1` and start **Apache** and **MySQL** in the
   XAMPP Control Panel. (If another MySQL service already uses port 3306, stop it or change `DB_PORT`.)
2. **Settings.** Copy `.env.example` to `.env` and fill it in (see *Settings* below). `.env` is
   git-ignored and blocked from the web.
3. **Database.**
   - *New install:* in phpMyAdmin create a database `glamfit` (utf8mb4) and import `database/schema.sql`.
   - *Existing database from an older version:* back it up, then run
     ```
     C:\xampp\php\php.exe database\migrate.php
     ```
     Safe to run again; finished steps are skipped. It also hashes old plain-text staff passwords.
4. **First admin.**
   ```
   C:\xampp\php\php.exe database\create_admin.php you@example.com "Your Name"
   ```
5. Open <http://localhost/GlamFit1/>. Staff log in through **Join Now → Admin / Instructor**.

Forgotten passwords: members use **Login → Forgot Password?** (emailed link, 60 minutes).
Anyone can be reset from the command line:
`C:\xampp\php\php.exe database\reset_password.php admin|instructor|member email@example.com`.

## Settings (`.env`)

| Key | Meaning |
|-----|---------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database connection |
| `APP_DEBUG` | `1` shows error details (only on your own machine) |
| `APP_URL` | Full site address for links in emails, e.g. `http://localhost/GlamFit1` |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `CONTACT_TO` | Gmail SMTP (use an *app password*) for the contact form and reset emails |
| `GYM_ADDRESS`, `GYM_PHONE`, `GYM_EMAIL` | Footer contact details (empty = hidden) |
| `SOCIAL_INSTAGRAM`, `SOCIAL_FACEBOOK`, `SOCIAL_TIKTOK` | Footer social links (empty = hidden) |
| `INSTRUCTOR_FEE_INCLUDED_BOOKING` | What an instructor earns when a Silver/Gold member books for free (default 10) |

## Project structure

```
index.php, classes.php, …          public pages (URLs unchanged)
Admin View/, Instructor View/      staff pages and their form handlers
api/                               JSON endpoints (see below)
includes/
  bootstrap.php                    loads everything; every page/endpoint starts with it
  core/        config (.env), db (PDO), security (escaping, CSRF, asset URLs), auth (sessions, roles,
               remember-me, lockout), errors, validation, http (JSON helpers), mailer
  services/    business rules + ALL SQL: booking, classes, instructors, members, accounts,
               catalog, reports, contact, images, payouts
  views/       shared templates: nav, footer, auth page frame, view helpers
assets/css, assets/js              styles and scripts (links use asset() for cache-busting)
database/      schema.sql (fresh install), migrate.php (upgrades), create_admin.php, reset_password.php
pics/, Icons/                      images (uploads go to pics/classes and pics/instructors)
```

**How a request flows:** page or endpoint → `includes/bootstrap.php` → guard (`require_admin()`,
`api_require_member()`, …) → `Validator` checks input → a service function does the work in a
transaction → the page renders HTML, or the endpoint returns JSON.

**Errors:** services throw `ValidationError` (422, with one message per field), `BookingError` (409),
`NotFoundError` (404), `AuthRequiredError` (401) or `ForbiddenError` (403). Pages show the message;
the API returns `{"ok": false, "error": {"code", "message", "fields"}}`. Anything unexpected is logged
and answered with a generic message (details only with `APP_DEBUG=1`).

## JSON API

All responses are `{"ok": true, "data": …}` or `{"ok": false, "error": {…}}`. Send JSON
(`Content-Type: application/json`) or form data; uploads use multipart. **Every POST needs the CSRF
token** in an `X-CSRF-Token` header. Get it (and who is logged in) from `GET api/session.php`.
The session cookie is used for login, so call the API from the same site.

```js
const { data } = await (await fetch('api/session.php')).json();
const res = await fetch('api/bookings/start.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': data.csrf_token },
  body: JSON.stringify({ class_id: 1, session_id: 2 }),
});
```

| Method & path | Who | Does |
|---|---|---|
| `GET api/session.php` | anyone | role, user, CSRF token |
| `POST api/auth/login.php` | guest | member login `{email, password, remember_me}` |
| `POST api/auth/register.php` | guest | create account `{first_name, last_name, email, password, age, gender, terms}` |
| `POST api/auth/logout.php` | any | log out |
| `POST api/auth/forgot.php` | guest | email a reset link `{email}` |
| `GET api/classes/` | anyone | active classes |
| `GET api/classes/show.php?id=` | anyone | class + sessions with seats left |
| `POST api/bookings/start.php` | anyone | `{class_id, session_id}` → `next`: `login`, `pay` or `done` |
| `POST api/bookings/unenroll.php` | member | `{booking_id}` |
| `POST api/memberships/start.php` | anyone | `{plan}` e.g. `monthly_gold` |
| `POST api/payments/pay.php` | member | `{method: whish/omt/bob, full_name, phone, account_number}` |
| `GET api/me/activity.php` | member | enrollments, membership, payments, timeline |
| `POST api/contact.php` | anyone | `{name, phone, message}` |
| `GET api/admin/dashboard.php` | admin | counters, today, recent activity, chart series |
| `GET api/admin/classes/` · `POST …/create.php` · `…/update.php` · `…/archive.php` | admin | manage classes |
| `GET api/admin/instructors/` · `POST …/create.php` · `…/update.php` · `…/deactivate.php` | admin | manage instructors |
| `GET api/admin/members/` · `GET …/show.php?id=` · `POST …/status.php` · `…/delete.php` | admin | manage members (`status`: freeze/unfreeze/cancel) |
| `GET api/admin/earnings.php?month=&year=` · `GET api/admin/subscriptions.php?year=` | admin | reports |
| `GET api/instructor/dashboard.php` · `members.php` · `earnings.php` | instructor | own reports |
| `GET api/instructor/classes/` · `POST …/create.php` · `…/update.php` · `…/archive.php` | instructor | own classes only |

## How booking works

- Each class has one weekly **session** per selected day (`class_session`).
- A member books **one session**. `bookings` is the only enrollment table
  (`enrolled` / `cancelled`), and every purchase adds a row to `payments`.
- Seats are counted from real bookings inside a locked transaction, so a session can't be overbooked.
- Members with an active **Silver or Gold** membership book classes at no extra cost (a $0 payment
  with method `membership`). Basic and frozen memberships pay per class.
- Instructors earn 80% of each paid booking and a flat fee (`INSTRUCTOR_FEE_INCLUDED_BOOKING`) for
  each membership-included booking; the amount is saved on the payment when the booking is made.
- Members can unenroll from **My Classes**. The seat is released; refunds are not automatic.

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
| Included classes | With an active **Silver or Gold** plan, open a class | "Included in your … Membership"; **Book (included)** enrolls with no payment |
| Staff access | Log out, open `Admin View/admin-dashboard.php` | Redirected to the staff login |
| Admin classes | Add a class with 2 days | Category saved and 2 sessions created; can't remove a day that has members |
| Uploads | Upload a `.php` file renamed to `.png` | "Invalid image" |
| Instructor | Log in as an instructor; try to edit another instructor's class | "Class not found or not yours" |
| Members | Admin → Members → Freeze / Unfreeze / Cancel Membership | Status changes and shows in their My Classes |
| API | `GET api/session.php`, then `POST api/bookings/start.php` without the header | `419 csrf_failed` |
