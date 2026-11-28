# GlamFit – Code & Database Audit

Static review of every PHP, JS, CSS and SQL file in the project (PHPMailer and images excluded). I made no code changes. I couldn't reach the local MySQL server, so the database findings come from `glamfit.sql` / `jj.sql` and from the queries in the code.

Severity scale:
- **CRITICAL**: anyone on the internet can take over the site, run code, or get data/money flows for free.
- **HIGH**: serious security hole or a core feature that is broken.
- **MEDIUM**: wrong results, data-integrity risk, or a security weakness that needs another bug before it can be exploited.
- **LOW**: quality, maintainability, or polish.

---

## 0. Top 10 – fix these first

| # | Sev | Issue | Where |
|---|-----|-------|-------|
| 1 | CRITICAL | A Gmail address and its **app password are hardcoded** in source | `contact.php:58-59` |
| 2 | CRITICAL | **No login check on most Admin pages and handlers.** Anyone can add/edit/delete classes and instructors | `Admin View/admin-dashboard.php`, `admin-classes.php`, `admin-instructors.php`, `admin-subscriptions.php`, `admin-earnings.php`, `add_class.php`, `update_class.php`, `delete_class.php`, `add_instructor.php`, `update_instructor.php`, `delete_instructor.php` |
| 3 | CRITICAL | **Unauthenticated remote code execution** through the instructor image upload: only the client-sent MIME type is checked, and the file keeps its own extension | `Admin View/add_instructor.php:67-112`, `update_instructor.php:68-93` |
| 4 | CRITICAL | **"Remember me" cookie is the raw user_id**, so setting `remember_me=1` logs you in as user 1 | `login.php:44-46`, `remember_me.php:5-18` |
| 5 | CRITICAL | **Payment is never verified.** Any non-empty form "pays", and opening `success.php` creates the booking or membership | `whish_pay.php:18-33`, `omt_pay.php`, `bob_pay.php`, `success.php:24-203` |
| 6 | HIGH | Admin/instructor login **accepts plain-text passwords**, and the DB stores them that way | `IALogin.php:7-13` |
| 7 | HIGH | Every new instructor gets the password `123456`, which is shown on screen | `Admin View/add_instructor.php:15,154` |
| 8 | HIGH | Wrong `bind_param` type strings: a class's **category is saved as `0`**, and updating a class with a new image **crashes** | `add_class.php:107`, `update_class.php:111,119`, `Instructor View/instructor_add_class.php:107` |
| 9 | HIGH | Membership freeze/cancel always fails: the code writes the status `'frozen'` (not in the ENUM) and the column `active_user_id` (doesn't exist) | `admin-members.php:117-123`, `admin-member-status.php:99-104` |
| 10 | HIGH | The code uses tables/columns missing from the schema (`expenses`, `class.schedule`), so dashboards and earnings come up empty | `admin-dashboard.php:42,54`, `admin-subscriptions.php:96`, `admin-earnings.php:43-75` |

---

## 1. What the project does and how it is structured

**GlamFit** is a gym website built with plain PHP + MySQLi (procedural), no framework, served from XAMPP. It has three roles.

### Public / member side (project root)
| File | Purpose |
|------|---------|
| `index.php` | Home page: hero, about, 3 featured classes from DB, contact form |
| `learn_more.php`, `team.php` | About page; founders (static) + coaches (from `instructor` table) |
| `classes.php` | Lists all active classes |
| `class_details.php` | One class + its `class_session` rows, with a "Subscribe" link per session |
| `joinas.php` | Role picker: Member → `login.php`, Instructor/Admin → `IALogin.php` (stores the role in the session) |
| `login.php`, `registration.php`, `logout.php`, `remember_me.php` | Member auth (`remember_me.php` isn't linked from anywhere) |
| `IALogin.php` | Admin and instructor login |
| `monthlyMembership.php`, `yearlyMembership.php` | Plan cards; `?plan=` puts plan/price in the session → `choose_payment.php` |
| `book_class_start.php` | Puts class/session/price in the session → `choose_payment.php` |
| `book_class.php`, `book_session.php` | Old POST entry points that redirect to `book_class_start.php` (unused) |
| `choose_payment.php` → `whish_pay.php` / `omt_pay.php` / `bob_pay.php` → `success.php` | Fake checkout; `success.php` writes the membership or booking rows |
| `contact.php` | Sends the contact form through Gmail SMTP (PHPMailer) |
| `auth_helpers.php`, `header.php`, `glamfit_connection.php`, `glamfit.js` | Session helpers, a nav partial that no page uses, DB connection, smooth scroll + active nav link |

### Admin View (`Admin View/`)
Dashboard, Classes (list + add/edit modal → `add_class.php` / `update_class.php` / `delete_class.php`), Instructors (same pattern), Members (view/freeze/cancel/delete), Subscriptions (yearly stats), Earnings (monthly revenue/expenses). `old/` holds earlier versions that the web server can still serve.

### Instructor View (`Instructor View/`)
Dashboard, My Classes (CRUD limited to the instructor's own classes), Members (who booked my classes), Earnings (revenue per class).

### Database (`glamfit.sql`; `jj.sql` is an older, slightly different copy)
| Table | Notes |
|-------|-------|
| `user` | Members: name, email (unique), bcrypt password, age, gender |
| `admin` | Admins |
| `instructor` | Instructors + profile + picture + `is_active` |
| `class` | Class with **its own** day/time/duration/capacity/booked_count, price 20–30, FK → instructor |
| `class_session` | Optional extra time slots per class, each with its own capacity/booked_count |
| `class_booking` | (class_id, user_id) unique; booking with no session |
| `class_session_booking` | (session_id, user_id) unique; booking with a session |
| `bookings` | A third booking table with `status` (pending/paid/cancelled) |
| `memberships` | user_id, plan_type text, price, period, starts/ends, status (active/expired/cancelled) |

The code also expects `expenses`, `class.schedule`, `memberships.active_user_id` and a `'frozen'` status. None of them are in either SQL file.

---

## 2. Bugs and broken logic

### HIGH
1. **Category saved as 0 when a class is added.** In `add_class.php:107` and `Instructor View/instructor_add_class.php:107` the type string is `"ssisssssii"`, so the 3rd parameter (`$category`, e.g. "Yoga") is bound as an **integer** and stored as `0`. The 4th (price) is bound as a string. It should be `"sssisssiii"` in the column order used.
2. **`update_class.php` crashes or corrupts data.**
   - Line 111: `"ssisssssisi"` has 11 type letters for 10 variables, so `ArgumentCountError` (fatal) whenever a new image is uploaded. The old image was already deleted (lines 99-102), so the class loses its picture.
   - Line 119: `"ssissssii"` binds category as int (→ 0) and price as string.
   - Line 25-26: `$old_capacity` is never defined (undefined-variable warning; capacity can become `null`). Capacity is also never written in either UPDATE, so admins **can't change capacity**.
   - `$errors` is never initialised (line 28 onward).
3. **Freeze/Cancel member never works.**
   - `admin-members.php:119-123` updates `active_user_id`, a column that doesn't exist, so `prepare()` fails and the page shows "Database error."
   - `admin-member-status.php:99` sets `status='frozen'`, which isn't in `ENUM('active','expired','cancelled')`. In strict mode it errors; otherwise MySQL silently stores `''`.
   - The "frozen" stats in `admin-subscriptions.php:26-29,126-130` are therefore always 0.
4. **Admin dashboard "Today Classes" is always empty.** `admin-dashboard.php:42,54` selects `c.schedule`, which doesn't exist. `prepare()` returns false and the error is swallowed (line 59). `gfExtractTimeForDay()` (68-77) is never called.
5. **Subscriptions history and earnings depend on a missing `expenses` table.** In `admin-subscriptions.php:92-99` the whole 10-join query fails, so every month shows 0. In `admin-earnings.php:43-75` expenses are always 0 and net profit equals revenue.
6. **Broken redirects to a page that doesn't exist.** `Instructor View/instructor_add_class.php:7`, `instructor_update_class.php:7`, `instructor_delete_class.php:7`, `instructor-earnings.php:8,25`, `instructor-members.php:19` send users to `instructor-login.php`, which isn't in the project (404). They should go to `../IALogin.php`.
7. **Broken dashboard links.** `admin-dashboard.php:191,198` link to `admin_members.php` / `admin_subscriptions.php` (underscores). The real pages use hyphens; the underscore names are CSS files.
8. **Booking does not check that the session belongs to the class.** `book_class_start.php:6-33` accepts any `session_id` with any `class_id`. `success.php:122-181` then increments that session's counter and writes a `bookings` row with mismatched class/session. It also doesn't check `is_active`, so inactive classes can be booked.
9. **Truncated URLs break the page `<head>`.** `IALogin.php:110-113`, `admin-member-delete.php:87-89`, `admin-member-status.php:149-151` contain `href="https:` followed by a newline. The `//...` part was stripped, apparently by a comment-removal tool. That leaves broken, unterminated attributes and the Google Fonts never load.

### MEDIUM
10. **Double escaping.** `add_class.php:11-20`, `update_class.php:12-21` and `instructor_*_class.php` run `mysqli_real_escape_string()` **and then** use prepared statements. A name like `Mind & Body's` is stored as `Mind & Body\'s`.
11. **Delete class leaves the image behind.** `delete_class.php:67` checks `file_exists($picture_path)` with a root-relative path (`pics/classes/x.jpg`) while running inside `Admin View/`, so the check is always false. The instructor version does this correctly.
12. **Old image deleted before the DB update succeeds.** If the UPDATE then fails, the class points to a deleted file. Affects `update_class.php:99-102` and `update_instructor.php:104-109`.
13. **Three booking tables, used inconsistently.** `success.php` writes `class_booking` *or* `class_session_booking`, *plus* `bookings`. But:
    - Admin "Bookings Today" (`admin-classes.php:9`), the dashboard member count (`admin-dashboard.php:47-49`), instructor members, dashboard and earnings (`instructor-*.php`) only read `class_booking`, so **session bookings are invisible** and instructor earnings are under-counted.
    - The "already booked" check (`success.php:97-118`) only looks at `bookings`, while the counter is incremented separately. If the two drift apart, `INSERT IGNORE` silently skips the row but `booked_count` has already been bumped.
14. **Membership revenue ignores class sales.** `admin-earnings.php:23-40` and `admin-subscriptions.php:47-71` only sum `memberships.price`. The admin view splits that 20 % admin / 40 % instructor (`admin-earnings.php:39-40`), while the instructor view gives instructors 80 % of *class* revenue (`instructor-earnings.php:86`). The two calculations contradict each other.
15. **Inflated monthly revenue.** In `admin-subscriptions.php:137-147` the `most_booked` derived table returns one row *per class* per month. Joining it multiplies the `memberships` rows, so `SUM(m.price)` and the other totals are multiplied by the number of distinct classes booked that month. The `ORDER BY` inside the derived table has no effect.
16. **"Most Active" instructor is actually the least active.** `admin-instructors.php:41` uses `ORDER BY COUNT(c.class_id) ASC`.
17. **Duplicate members in the instructor list.** `instructor-members.php:85-90` joins every non-frozen membership of the user, so a user with 2 memberships appears twice. The `ORDER BY` inside the subquery is ignored.
18. **Expired memberships stay "active".** Nothing ever sets `status='expired'`. `success.php:43-49` works around it, but `admin-members.php:204` counts `status='active'` without checking `ends_at`, so its numbers differ from the dashboard's.
19. **Payment pages lose the purchase context.** `whish_pay.php:28-29` overwrites `last_payment_method` immediately (dead line). The method is never stored with the booking or membership.
20. **Wrong copy on `success.php`.** It always says "Payment Successful!", even when nothing was purchased or the membership was blocked.
21. **"Remember Me" on IALogin does nothing** (`IALogin.php:213`). "Forgot Password" and the Google/Facebook/Gym-ID buttons are all dead (`login.php:133-155`, `IALogin.php:216-248`).
22. **Missing fallback images.** `pics/classes/default_class.jpg`, `pics/instructors/default_instructor.png` and `../Icons/default-instructor.png` don't exist, so classes or instructors without a picture show broken images (`index.php:12`, `classes.php:11,22`, `class_details.php:78,126`, `team.php:98`, `admin-instructors.php:11`).
23. **The "err=full" message is never shown.** `success.php:199` redirects to `class_details.php?id=…&err=full`, but `class_details.php` never reads `err`. Also, *any* exception in that block is reported as "full".
24. **`classes.php:40`** kills the page with `die("Query failed: ".mysqli_error())` instead of handling the error.

### LOW
25. Broken nav links in `login.php:86-87` (`learn_more.html`, `classes.html`).
26. `learn_more.php:13` links `learn-more.css`, but the file is `Learn-more.css`. That works on Windows and breaks on Linux hosting.
27. `team.php:28`: `<link href="fonts.googleapis.com">` is a relative URL, so a 404 on every load.
28. `learn_more.php:40-60`: `<section>` and `.container2` are never closed. `monthlyMembership.php:126` / `yearlyMembership.php` have a stray `</main>`.
29. `yearlyMembership.php` Logout button has the class `btn-btm-primary` (typo), so it's unstyled.
30. `add_class.php:21,23` and `instructor_add_class.php:27,29` assign `$capacity` twice. The two capacity checks on 33/35 contradict each other, so the second can never fire.
31. Duplicate `id="pay-icon"` on two elements in each payment page.
32. `IALogin.php`: if an admin row exists with that email but the password is wrong, the code still goes on to try the instructor table (lines 92-97). It works, but it's confusing.
33. `admin-members.php:30,39`: `$s === "frozen" || $s === "frozen"` is a copy-paste duplicate.

---

## 3. Security problems

### CRITICAL
1. **Hardcoded mail credentials** (`contact.php:58-59`). The Gmail account and its 16-character app password sit in plain text. Anyone who gets the source (repo, zip, backup, a misconfigured server) can send mail as that account. **Revoke that app password in the Google account now** and load credentials from a git-ignored config file or environment variables.
2. **Missing authorization on the admin panel.** Only `admin-members.php`, `admin-member-delete.php` and `admin-member-status.php` check `$_SESSION['admin_id']`. Every other page in section 0 #2 is open to the public, including the write handlers:
   - `GET Admin View/delete_class.php?id=N` or `delete_instructor.php?id=N` deletes data without logging in.
   - `POST add_instructor.php` creates an instructor account (password `123456`), which can then log in through `IALogin.php`.
   - `admin-earnings.php` and `admin-subscriptions.php` show financial data publicly.
   - Instructor View: `instructor-dashboard.php:8` doesn't check at all (it reads an undefined session key → id 0).
3. **Unrestricted file upload → RCE.** `add_instructor.php:71` only checks `$_FILES[...]['type']`, which the browser (i.e. the attacker) controls. The extension comes from the uploaded name (line 91) and is never checked, so `shell.php` sent as `Content-Type: image/png` is saved as `pics/instructors/<name>.php` and runs under Apache. Combined with #2 this needs **no login**. `update_instructor.php:72-90` has the same flaw. The class uploads check the extension but still don't verify the content (`getimagesize`/`finfo`), and the upload folders have no `.htaccess` blocking script execution.
4. **Forgeable "remember me" cookie.** `login.php:45` stores the plain `user_id`, and `remember_me.php:7-18` trusts it. There's no token, signature or expiry check. It also lacks `HttpOnly`, `Secure` and `SameSite`.
5. **Payment bypass.** There's no payment gateway. The pay pages accept any non-empty text (`whish_pay.php:25`), and `success.php` creates the membership or booking on a plain GET. The price comes from the session, so it's a fake checkout. Fine for a uni demo, but the report should say so, and the fake form shouldn't ask for "Account Number" without any protection.

### HIGH
6. **Plain-text password fallback.** `IALogin.php:12` `hash_equals($stored, $input)` means admin/instructor passwords may be stored unhashed and are accepted as-is. Hash every one with `password_hash()` and remove the fallback.
7. **Default shared password** `123456` for every instructor, shown in the success flash (`add_instructor.php:15,154`). Nothing forces a password change.
8. **Password hashes leaked to the browser.** `admin-instructors.php:48` runs `SELECT *` and line 150 puts the whole row, **including `password`**, into an `onclick='openEditModal(...)'` attribute. Anyone viewing the page source (public, see #2) gets every instructor's hash.
9. **No CSRF protection on state-changing requests.** Delete class/instructor are GET links (`delete_class.php`, `delete_instructor.php`, `instructor_delete_class.php`), and add/update class/instructor have no token. Only the member pages use a CSRF token.
10. **Session fixation / privilege mixing.** No `session_regenerate_id(true)` after any login (`login.php:41`, `registration.php:48`, `IALogin.php:35,60`). Members, instructors and admins share one session namespace, and `logout.php` only clears the cookie for members. There is **no logout at all** in the Admin and Instructor views.
11. **No brute-force protection** on any login form. Messages also reveal whether an email exists: "Email not found." vs "Incorrect password." (`login.php:52,56`).

### MEDIUM
12. **Stored XSS through JSON in HTML attributes.** In `admin-classes.php:141` and `admin-instructors.php:150`, `json_encode(..., JSON_HEX_APOS|JSON_HEX_QUOT)` doesn't escape `&`. A description containing `&quot;` is decoded by the HTML parser to `"`, which closes the JS string and lets injected script run. Use `htmlspecialchars(json_encode(...))` or a `data-` attribute plus `JSON_HEX_TAG|JSON_HEX_AMP`.
13. **Raw output of flash messages.** `admin-classes.php:97,105` and `instructor-classes.php:114,120` echo `$_SESSION['error']`, which contains `mysqli_stmt_error()` text. That text can include user input (e.g. a duplicate-key value) and is not escaped.
14. **Error disclosure.** Raw MySQL errors are shown to users: `glamfit_connection.php:10`, `classes.php:40`, `team.php:12`, `add_class.php:100,123`, `update_*.php`, the SMTP error in `contact.php:82`.
15. **Weak input validation.**
    - Registration has no password length or strength rule (`registration.php:18`) and no max length on names.
    - `days[]` values are stored without checking them against Monday–Sunday (`add_class.php:14`).
    - `time` and `duration` are free text.
    - Contact form: no length limit, no rate limit, no CAPTCHA, so it can be used to spam the Gmail inbox.
    - Payment fields: no email or phone format checks.
16. **Open-redirect-like `payment_back`.** It's only checked for starting with `http` (`choose_payment.php:12`), so `//evil.com` would pass. Today the value is set server-side only, but the check is fragile.
17. **Old code still reachable.** `Admin View/old/*.php` and `.html` can still be requested on the server. `Pages/*.pdf` and the SQL dumps (`glamfit.sql`, `jj.sql`) are publicly downloadable from the web root.
18. **Upload dirs created with `0777`** (`add_class.php:77` and the others).

### LOW
19. SQL built by string interpolation in `instructor-classes.php:15,24-25,32,45,51`. It's safe today because the values are `(int)` or come from `date()`, but it's a bad pattern. Use prepared statements everywhere.
20. DB connects as `root` with an empty password (`glamfit_connection.php:4-5`, duplicated in `login.php:4-9`).
21. No security headers (CSP, X-Frame-Options, etc.), and nothing forces HTTPS.

---

## 4. Code-quality problems

### MEDIUM
1. **Massive duplication.**
   - Header/nav and footer are copy-pasted into ~15 pages (`header.php` exists but no page includes it).
   - `esc()` is defined in 5 files and `h()` in 3. `classImageSrc()` exists in 2 different versions, plus an inline 3rd in `class_details.php:62-79`.
   - `gfCount()` is defined 4 times. `whish_pay.php`, `omt_pay.php`, `bob_pay.php` are ~95 % identical, as are `monthlyMembership.php` and `yearlyMembership.php`.
   - The admin and instructor class handlers are near-duplicates, and each has its own bugs.
2. **HTML, PHP and SQL mixed in the same file.** Every page runs its queries at the top and renders below, with no separation into includes/functions/templates. For example, `admin-subscriptions.php` has a 90-line SQL string inline.
3. **Two DB connection paths.** `login.php:4-12` re-creates the connection by hand instead of including `glamfit_connection.php`, and doesn't set the charset.
4. **Hardcoded credentials and config** in source: DB, SMTP, plan prices (`monthlyMembership.php:11-19`), revenue shares (`admin-earnings.php:39-40`), timezones set in several places (`Asia/Beirut` in PHP vs `+02:00` in MySQL at `admin-earnings.php:7`, which is wrong in summer DST).
5. **Inconsistent error handling.** Some code checks `prepare()`, much doesn't (e.g. `remember_me.php:10`, `book_class_start.php:15`, `instructor-*.php`, `success.php:36`). Failures are silently swallowed (`gfCount` returns 0) or `die()`. There's no `mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT)` and no central logging.
6. **Inconsistent session bootstrap.** Some files call `session_start()` and then include `auth_helpers.php` (which also starts it). `admin-earnings.php` never starts a session.
7. **Inconsistent naming.** Files use `admin-classes.php` vs `admin_classes.css` vs `add_class.php` vs `instructor_add_class.php`. `IALogin.php`, `Learn-more.css` vs `learn_more.php`. Folder names contain spaces (`Admin View`, `Instructor View`), which breaks URLs and tooling.

### LOW
8. Dead code: `book_class.php`, `book_session.php`, `remember_me.php`, `header.php`, `gfExtractTimeForDay()`, `has_column()` / `hasColumn()` schema probing at runtime (`success.php:16-22,146`, `admin-member-status.php:23-45`), `Admin View/old/`, `jj.sql`, `desktop.ini` files.
9. Lots of inline `style="..."` with pixel positioning (e.g. `whish_pay.php:57-86`), which fights the CSS files.
10. No README or setup instructions, no `.gitignore`, no version control (the folder isn't a git repo). PHPMailer is vendored by hand instead of through Composer.
11. Font Awesome and Poppins are loaded at the end of `<body>` on several pages and never used.

---

## 5. Database design problems

### HIGH
1. **Schema and code disagree.** These are missing from the schema: `expenses` table, `class.schedule`, `memberships.active_user_id`, `'frozen'` (and `'canceled'`) status values. Either add them or change the code. There are also **two schema files** that differ: `jj.sql` lacks `class.day/time/duration/capacity/booked_count` and `ON UPDATE CASCADE`. Keep one.
2. **Three overlapping booking tables** (`class_booking`, `class_session_booking`, `bookings`) store the same fact. The design should be one `booking` table (`user_id`, `class_id`, `session_id NULL`, `status`, `amount_paid`, `payment_method`, `created_at`). Reports would then read one source.
3. **Schedule stored twice.** `class.day/time/duration/capacity/booked_count` duplicates `class_session`. Either a class has sessions or it doesn't; pick one model (sessions) and drop the class-level copy.

### MEDIUM
4. **Denormalised counters.** `booked_count` is kept by hand and drifts from the real booking rows (see bug 13). Derive it with `COUNT(*)`, or keep it only with transactional updates + a CHECK `booked_count <= capacity`.
5. **Multiple values in one column.** `class.day` holds `"Monday, Wednesday"` (comma-separated), so queries need `LIKE '%Monday%'`, which can't use an index and breaks 1NF. Put one weekday per `class_session` row.
6. **Wrong data types.**
   - `day`, `time` and `duration` are `VARCHAR`. Use `ENUM`/`TINYINT` weekday, `TIME`, and `SMALLINT` minutes.
   - `class.price` is `INT`, while `memberships.price` is `DECIMAL`.
   - `gender` is `ENUM('Male','Female')` only.
   - Members store `age INT` instead of a date of birth, so the age goes stale.
7. **No membership plan table.** Plan names and prices are hardcoded in PHP and saved as free text in `memberships.plan_type`. Add a `membership_plan(plan_id, name, period, price)` table and reference it by FK.
8. **No payment table.** Nothing records the amount, method or a reference for class bookings. Revenue for bookings has to be guessed from the *current* `class.price`, so changing a price rewrites history.
9. **Missing constraints.**
   - No `CHECK (capacity > 0)` or `CHECK (booked_count BETWEEN 0 AND capacity)`.
   - No `CHECK (ends_at > starts_at)`.
   - No `CHECK (age BETWEEN 1 AND 120)`.
   - Nothing stops more than one active membership per user. Use a unique key on a generated column, or enforce it in a transaction.
   - `class.instructor_id` is nullable with `ON DELETE SET NULL`, so deleting an instructor leaves orphan classes with no teacher.
10. **Hard deletes everywhere.** `is_active` exists, but the admin handlers `DELETE` classes, instructors and members, which cascades away booking and revenue history. Soft-delete instead.
11. **Three separate account tables** (`user`, `admin`, `instructor`), each with its own email and password, allow the same email in two roles and triplicate the auth code. A single `account` table with a `role` column (plus profile tables) is cleaner.

### LOW
12. Missing indexes for common filters: `class(is_active, instructor_id)`, `class_session(class_id, is_active)`, `memberships(user_id, status, ends_at)`, `bookings(created_at)`, `class_booking(user_id)`. The unique key `(class_id, user_id)` doesn't help lookups by `user_id`.
13. `TIMESTAMP` and `DATETIME` are mixed, and no collation is stated (`utf8mb4` with the server default collation).
14. The table names `user` and `class` are reserved-ish words, so every query has to backtick them.
15. There's no seed data for admin or instructor accounts, so a fresh install has no way to log into the admin panel.

---

## 6. UI/UX and responsiveness problems

### HIGH
1. **The home, about and payment pages have no media queries at all**: `homePage.css`, `Learn-more.css`, `pay.css` and `IALogin.css` have 0. Inline fixed sizes break on phones:
   - hero image `539×813px` (`index.php:75`)
   - contact image `583×630px` (`index.php:243`)
   - class images `296×182px` / `300×185px` (`index.php:168`, `classes.php:95`)
   - submit button `left:150px` (`whish_pay.php:86`)
   - `homePage.css` alone has 9 fixed widths of 100px or more
2. **No mobile navigation.** The nav has no hamburger or collapse anywhere, and the admin/instructor sidebars don't collapse on small screens.

### MEDIUM
3. **Inconsistent navigation.**
   - Nav items differ between pages (some pages lack Join/Logout, `login.php` uses `.html` links).
   - The membership pages are only reachable after a booking (`success.php`); there's no "Membership" link in the nav.
   - The Admin and Instructor views have no logout button and no "who am I" indicator.
4. **Misleading flows.**
   - "Payment Successful!" shows even when nothing was bought.
   - "Subscribe for $X" on a class actually means "book this class".
   - "Join Now" opens a role picker that offers "Admin" to the public.
   - After registering, users land on `index.php` with no confirmation.
5. **Fake features shown as real.** Social login buttons, Forgot Password, Terms of Service and Privacy links are all `href="#"`. The footer social icons go nowhere, and the address/phone are placeholders.
6. **Weak form UX and accessibility.**
   - Registration fields have no `required` attribute except age/gender, and no password rules are shown.
   - Errors appear in inline-styled `<div>`s with no `aria-live` (only IALogin uses `role="alert"`).
   - Payment inputs have no `autocomplete`, `inputmode` or format hints.
   - The payment-method icons are images with no `alt` text inside links, so screen readers announce nothing.
7. **Invalid HTML.** `<div>` and `<a>` are placed directly inside `<ul>` in every footer (`<ul class="footer-info"><div class="info">…<li>`). Unclosed sections, stray `</main>`, and the broken `<head>` in `IALogin.php` (truncated `href`s) all make browsers repair the markup unpredictably.
8. **Accessibility basics.** About 42 `<img>` tags have no `alt` (stat icons, footer icons, payment logos). Several are wrapped in links, so they're announced as empty links. Visible focus styles are missing on most buttons. Red text on dark backgrounds (`color:red`, `#ff4d4d`) likely fails WCAG contrast.

### LOW
9. Every public page has the same `<title>` ("GlamFit - Premium Fitness Experience"), and there's no favicon.
10. Inline `font-size`/`margin` styles override the stylesheet in footers. Each page has its own CSS file with copy-pasted header/footer rules, so the same component looks slightly different from page to page.
11. Images are large and unoptimised (`pics/` is ~25 MB, PNGs used for photos, no `loading="lazy"`, no `srcset`).
12. The class details page lists every session as a repeated block of Date/Time/Availability/Price, so the price is repeated per session and there's no clear session picker.
13. The `©` year is hardcoded to 2025.

---

## Suggested fix order
1. Revoke and move the Gmail app password; add a `require_admin()` / `require_instructor()` guard at the top of every Admin/Instructor file; fix the instructor upload (check the extension against an allow-list + `finfo`, random filename, block PHP execution in `pics/`).
2. Replace the remember-me cookie with a random token stored hashed in the DB (or remove the feature); hash all admin/instructor passwords and drop the plain-text fallback; add `session_regenerate_id()`, logout for admin/instructor, and CSRF tokens on all POSTs (turn the GET deletes into POSTs).
3. Fix the `bind_param` type strings and `update_class.php`; align the schema with the code (`expenses`, statuses) or remove those features.
4. Merge the booking tables and fix the reports.
5. Extract shared `header`/`footer`/helpers/`config.php`, then do the responsive pass (media queries, mobile nav, remove inline fixed sizes).
