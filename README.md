# SGVMS: Student Security & Guardian Verification Management System

PHP + HTML + CSS web app (MVC structure) with a MySQL database loaded from `.sql` files.
Flow: **register students and guardians, scan the QR code, verify the guardian's photo, release or deny, and keep a log.**

This is **version 2.3**. Its database is the version 2.1 diagram (`SGVMS-ERD-v2.1`, 13 tables) plus the 2.2 `archived` student status and the 2.3 per-period attendance tables (`periods`, `subjects`, `class_schedules`, `period_attendance`).

---
## 1. Run it locally on XAMPP
1. Copy this folder to `C:\xampp\htdocs\sgvms`.
2. In the XAMPP Control Panel, **start Apache and MySQL**.
3. Open **http://localhost/phpmyadmin**. Click **New**, create an empty database named `sgvms` (collation `utf8mb4_unicode_ci`), then **click `sgvms` in the left list** so it is selected.
4. Use the **Import** tab on that database:
   - import `database/schema.sql` (creates all the tables)
   - then import `database/sample_data.sql` (demo students, guardians, schedules and accounts)
   - the SQL files do not name a database: they import into whichever one is selected.
5. Open **http://localhost/sgvms/**

XAMPP's default database login (`root`, empty password) is already set in `config/config.php`.

| Role | Username | Password | Can do |
|---|---|---|---|
| Administrator | `admin` | `admin123` | Everything: dashboard, students, guardians, sections, staff accounts, audit trail |
| Teacher | `teacher` | `teacher123` | Gate station, students (limited details), attendance, activity logs |
| Gate staff | `guard` | `guard123` | Gate station, students (limited details), activity logs |

### Starting again with a fresh database
`schema.sql` is for a **new, empty** database. To start over, delete all the tables (or create a new database) and import `schema.sql` again. The old `migrate_*.sql` upgrade scripts were removed: they only worked on older databases.

---
## 2b. What is new in version 2.3
- **Attendance per class period.** Admin sets up **Schedules** once: the bell schedule (periods and times), the subjects, and which teacher teaches which section on which day and period. Nothing is fixed; there are buttons to start from a sample bell schedule and sample subjects.
- **Teachers mark their own classes.** *Attendance > By period* opens the class happening now by itself (no "Show class" button). Statuses: present, late, absent, excused, no class. Students already marked from the gate or the daily record are preselected, and *Mark all present* is one click. Teachers can record today and earlier days of the current week; the administrator can record any date.
- **Daily (gate) attendance** is still there under the *Daily (gate)* tab.
- **Download as Excel (.xlsx)** on both tabs: pick the dates (and a section, for the administrator). Period exports have an *Attendance* sheet and a *Summary* sheet of totals per student. Teachers only get their own classes. If the host has no zip support, a CSV that Excel opens is sent instead.
- Schedules and sections that already have attendance records cannot be deleted, so history is safe.

## 2a. What is new in version 2.2
- **School name** is now **Green Acres Christian School**. Put the logo at `assets/img/logo.png` (or `.jpg`, `.webp`, `.svg`); it replaces the shield on the sidebar and sign-in page.
- **Email messages to parents** (free) replace SMS by default: `notifications.channels` is `['email']`. Mail goes through any SMTP server with a small built-in client (no libraries). For Gmail: turn on 2-step verification, create an **App Password**, then set `notifications.email` (`driver` `smtp`, `username`, `password`) in `config/config.local.php`. Until then messages are simulated. Each guardian needs an **email**; add or edit it on the student's page (*Edit contact*). SMS still works by adding `'sms'` to `channels`.
  - Gmail limits how many emails a free account may send per day. If the school grows past it, use a school email service.
  - InfinityFree blocks PHP `mail()`, which is why SMTP is used.
- **Archive instead of delete.** Students are never deleted: *Archive* hides them everywhere except *Students > Show archived*, keeping all records, and *Restore* brings them back. Archived students cannot be timed in at the gate.
- **Import students from CSV** (*Students > Import CSV*): upload, review the preview, then confirm. Download the template there. Missing sections are created, duplicates are skipped, and a guardian with the same email is linked, not duplicated.
- **Grades** now run from Kinder to Grade 10.
- **Safe defaults:** without `config.local.php`, demo mode and detailed errors are switched off on any address except localhost.

## 2. What is new in version 2.1
- **Messages to parents.** When a child arrives (time-in) and when a child is picked up, every authorized guardian who has messages switched on gets a text. After a substitute pickup the message names the substitute and the approver. Everything is listed under **Messages**, with its status.
  - By default messages are **simulated**: they appear on the Messages page and on the gate confirmation screen, but nothing is really sent. This is safe for demos and testing.
  - To send real SMS, see the checklist below (section 4, "Real text messages").
  - An administrator can turn messages off for a guardian on the student's page. A guardian whose pickup was revoked is never messaged.
  - A problem with messaging (no signal, wrong key) **never blocks or undoes a release**. The gate waits at most 4 seconds in total; anything unsent stays listed, and the **Send unsent again** button on the Messages page retries it.
- **Substitute pickup now follows the school's process: a confirmation letter OR a phone call to a registered guardian** (or both). The stricter rule, "both", is one setting (`substitute_pickup.require`).
- **Who may approve a substitute pickup:** a teacher or an administrator, with their own username and password, and never the same person who is recording at the gate (an administrator may approve their own release). This is also a setting (`substitute_pickup.approver_roles`).
- The school name is now **Greenacres Elementary Christian School** (`school_name` in `config/config.php`).

## 2b. What changed in version 2
- **Sections and teachers.** Students belong to a section (grade, name, school year) with an adviser. Manage them under *Sections* and *Staff accounts*.
- **Staff accounts screen.** Add staff, change roles, reset passwords, and disable an account; a disabled account is signed out immediately.
- **Attendance.** Students are marked present automatically at time-in. Teachers can mark absent, late or excused.
- **Substitute pickup, done properly.** A person who is not a registered guardian is recorded with their details, how the pickup was confirmed, and who approved it, all saved (`collectors`, `guardian_confirmations`) and shown in the activity log. (The exact rule is described under version 2.1.)
- **Release rules are enforced by the server, not only the screen.** A student cannot be released twice, even if two guards scan at the same moment (the student's record is locked while a release is saved).
- **Privacy.** Only administrators see birth date, address and guardians' phone numbers on a student's profile. (Gate staff still see a guardian's phone on the gate screen, because they may need to call.) Deleting a student also deletes their photo and any guardians linked only to them. Gate history stays and keeps the names.
- **Audit trail.** Every change an administrator makes is recorded (*Audit trail* page). Sign-ins and logouts are recorded too.
- **Names** are stored as first, middle and last name plus suffix.

## 3. Demo script
1. Sign in as **guard** and open **Gate station**. Dismissal: tap *Maria Clara Santos*, compare the photos, choose **This is the person**. Try releasing her again: it is refused.
2. Tap *Paolo Bautista*: his father is marked **Not authorized** (no release button) and he has no time-in today.
3. *Juan Miguel Dela Cruz* > "not on this list" > **Substitute pickup**: fill in the form, attach any small image as the letter (or choose "The guardian confirmed the pickup" after pretending to phone), and approve with `teacher` / `teacher123` or `admin` / `admin123`.
   After each time-in and release, the confirmation screen shows which parents were messaged, and **Messages** (admin) lists the texts.
4. Sign in as **admin**: the dashboard, **Activity logs** (shows who approved, with the letter), **Audit trail**, **Sections**, **Staff accounts**.
5. Sign in as **teacher** and open **Attendance** to mark a student late.
6. Dashboard > **Reset demo logs** restarts the demo.

---
## 4. Putting it on the internet (checklist)
**You need:** hosting with PHP 8.0+ and MySQL/MariaDB (shared cPanel hosting is enough) and **HTTPS**. Never run this on plain HTTP: it carries children's photos and guardians' contact details.

1. **Create the database** in your host's panel: a new database and a *dedicated user* with a long random password, granted only on that database. Do **not** use `root`.
2. **Import `database/schema.sql` only**, never `sample_data.sql`. Click *your* database's name in phpMyAdmin first so it is selected, then use Import. The file works with any database name (such as `if0_12345_sgvms`) and needs no editing.
3. **Create the first administrator** on your own computer:
   `php database/create_admin.php "First name" "Last name" username "a-long-password"`
   Run the printed `INSERT` in phpMyAdmin (SQL tab). All other staff are added from the **Staff accounts** page.
4. **Configure:** copy `config/config.local.example.php` to `config/config.local.php` and fill in the school name and database details. It sets `demo_mode` and `debug` to `false`.
5. **Upload limits:** photos and letters can be up to 5 MB. The included `.user.ini` raises PHP's limits; if uploads fail on your host, set `upload_max_filesize` to at least 6M and `post_max_size` to at least 12M.
6. **Upload** the project by FTP. Do **not** upload `database/sample_data.sql`. Make `uploads/` writable (permissions 755 or 775).
7. **Force HTTPS:** in `.htaccess` uncomment the three redirect lines.
8. **Real email messages.** Messages are simulated until you set the Gmail details (see section 2a) in `config/config.local.php`. Test with one guardian first, and check the spam folder. Parents need to be told and give consent. (Paid SMS is optional: add `'sms'` to `notifications.channels` and set up Semaphore.)
9. **Test**, then delete the test data.
10. **Back up** regularly: phpMyAdmin > Export **and** the `uploads/` folder.

On nginx, `.htaccess` is ignored: add equivalent rules that deny web access to `app/`, `config/`, `database/` and `uploads/`.

### Built in
Password hashing, sign-in lockout (5 failures in 10 minutes, also applied to approver passwords), prepared statements, output escaping, CSRF tokens, role-based access checked on every request, **private photos and letters**, upload validation, transaction-safe gate actions, non-editable logs, audit trail, secure cookies and security headers, generic errors in production.

### Still to do before real use
- **Data Privacy Act (RA 10173):** privacy notice, parental consent form, retention policy, and a data protection officer for the school.
- Resizing uploaded photos (and removing their location data), releasing siblings together, and printable reports.
- A Content-Security-Policy header, and a limited database user that cannot delete log rows.
- A parent-facing app or page, email as a second channel, offline fallback, two-factor sign-in, automatic backups, and an independent security review.

---
## 5. MVC structure
```
sgvms/
  index.php               Front controller (every request enters here)
  config/                 config.php (defaults), config.local.example.php (live settings template)
  app/
    core/                 App (router), Controller, Model, Database, helpers
    models/               Mailer, Period, Subject, Schedule, PeriodAttendance, User, Student, Guardian, Section, Teacher, Collector, Confirmation, Attendance, Log, LoginLog, Audit, Notification, Notifier
    controllers/          Auth, Dashboard, Students, Import, Schedule, Gate, Sections, Staff, Attendance, Logs, Notifications, Photo
    views/                HTML pages for each controller
  assets/                 css, js, fonts, offline QR libraries
  uploads/                Uploaded photos and letters (blocked from direct web access)
  database/               schema.sql, sample_data.sql, create_admin.php
```
URLs look like `index.php?url=controller/method/param` (example: `?url=gate/verify/3`).

### Database tables (see the ERD)
`users` - `teachers` - `sections` - `students` - `guardians` - `student_guardians` - `collectors` - `guardian_confirmations` - `gate_logs` - `notifications` - `attendance` - `login_logs` - `audit_logs`

### Design
Chalkboard green and sky blue, set in Lexend (a typeface designed for readability), bundled so it works offline.
Colors are CSS variables at the top of `assets/css/style.css`.

## Reports (version 2.4)

- **Activity logs → date range.** Tabs for *Today*, *This week*, *Month* and *Custom range* (admin). Teachers see the current week only.
- **Filters.** Grade level, section and action. The CSV export follows the same filters.
- **Attendance summary.** A table per grade level (or per section once a grade or section is chosen) with present, late, absent, excused and the attendance rate. Source is the daily (gate) attendance or the class-period records.
- **Printable attendance sheet** (`Attendance → Open printable attendance sheet`, or from the logs summary). Weekly or monthly grid per section, or per subject. It has the school logo, adviser, legend, totals and signature lines, and prints in landscape.

## Version 2.5

- **Teachers see only their own sections.** A teacher's sections are the one they advise plus any section on their timetable. This applies to the student list, student pages and ID cards, daily attendance, the printable sheet, the Excel export, the activity log and the summary. The gate station still looks up every student, because the gate has to work for anyone.
- **Minimal look.** A white sidebar, flat cards, thin borders and a single green accent.

## Version 2.7

- **Whole-day (gate) attendance belongs to the class adviser.** Teachers who advise a section see the Daily tab, the daily sheet, the daily export and the daily summary for that section only. Subject teachers use attendance by period and the "By subject" sheet. The administrator can still use everything.
- **Teachers with no classes yet** see a notice asking them to contact the Vice Principal, so an empty page is never unexplained.

## Version 2.9

- **Register / edit student** is now two steps on one page: *1. Personal details* and *2. Grade and section* (section, LRN, status).
- **Edit** is a green button at the top of the student page and on every row of the student list (admin).
- **Attendance by period** is picked in three steps: date (with previous and next day), section, then subject/period. Marking uses one-tap Present / Late / Absent / Excused buttons.


## Version 2.10

- **Gate station:** the selected mode is a solid colour (blue for drop-off, orange for dismissal) with a SELECTED tag, and the scan box has a matching top border. The page opens on drop-off before noon and dismissal after noon.
- **Release screen** returns to the gate after 5 seconds (was 12).

## Version 2.11

- **Schedules** now show a weekly timetable (periods down, Monday to Saturday across), coloured by subject. Click a **+** to add a class in that slot, or **×** to remove one.
- Boxes have a soft 2px shadow; the coloured top border on the gate scan box is gone.

## Version 2.12

- **Login page** is larger. Messages such as "You have been signed out" float at the top, so the card stays centred.
- **Success and info messages** (the green ones) disappear after 4 seconds everywhere. Errors and warnings stay until the page changes.

## Version 2.13

- Stylesheet and script links now carry a version number, so a browser always loads the latest files after an update (no more Ctrl+F5).

## Version 2.14

- **New login page:** full-screen split. The left side is the school panel (logo, tagline, four feature cards), and the right side is the sign-in card with a Show/Hide password button and a "forgot password" note.

## Version 2.15

- **Login photo:** save a photo as `assets/img/login-bg.jpg` and it replaces the green background on the left side, slightly blurred and darkened. Without a photo the green background stays.
- Login fonts are now the same clean sans-serif as the rest of the system (no serif).

## Version 2.16

- Login page is split 60/40 (wider photo side) and the photo tint is slightly darker.

## Version 2.17

- **Phone navigation:** on phones and narrow windows, the menu is a green button at the top left that slides the full menu in from the side. Tap outside it, press Escape or pick a page to close it. Sign out is always at the bottom of the menu. Desktop is unchanged.

## Version 2.18

- **Student import uses Excel.** Download the .xlsx template (text-formatted columns so phone numbers and LRNs keep leading zeros, and a "How to fill in" sheet) and upload the filled .xlsx. CSV files are still accepted. Excel dates and numbers are converted. The reader works without the PHP zip extension.
- **Sections filter:** search by name, grade level, school year, adviser, or only sections with no students.

## Version 2.19
- Students list: filter by grade level and section (admin also gets "No section"), together with the name/LRN search and Show archived. Teachers only see their own sections in the filter.
- Schedules: when sections have different times for the same period, add one period per time (for example "Period 1 (Grade 6)" 7:30-8:30 and "Period 1 (Grade 7)" 7:30-9:00).
- A class now counts as a clash when its time overlaps another class of the same section or teacher, not only when it uses the same period.
- The weekly timetable is now time-based: each class sits at its real start and end time, so longer classes are taller, like a printed school timetable. Empty periods show a + to add a class.
- A section's weekly timetable shows only the periods it uses. "Show all periods" brings back the rest.
- Fix for PHP 8.4 "implicitly nullable" notice in reports. The `.htaccess` now lets browsers cache fonts, styles and scripts, so the menu no longer reloads the font on every click.

## Version 2.20
- Gate: scanning a QR code that does not belong to a student (a Wi-Fi code, a website, a code from another school) now says "This QR code is not registered in the system." and no longer shows what the code contains. Typed names and LRNs still get the "No enrolled student found" message.
- Phone design fixes: a solid strip behind the menu button so content no longer scrolls under it; filter forms stack one field per row with full-width buttons; tables keep dates on one line and scroll sideways; the slide-in menu keeps Sign out visible when the browser address bar moves; shorter gate scan placeholder.

## Version 2.21 (the school's requests)
- **Run `database/migrate_v2.21.sql` once on a database you already have** (phpMyAdmin > SQL tab). A fresh install already has it in `schema.sql`.
- Gate: the camera starts by itself (no "Use camera" button). Morning drop-off records the time-in the moment the QR code is read, with no confirmation, and the student's photo, name, class and time appear beside the camera. Dismissal scans automatically too, and still asks the guard to check the guardian. A short beep tells the guard it worked.
- Staff and teachers have their own QR codes (Staff accounts > Print QR cards, or "QR card" on one row). Scanning at the gate in either mode records time-in; a later scan (5+ minutes after) records time-out. A new admin page, Staff attendance, shows Today / Week / Month / Custom range, who has not scanned yet, and downloads to Excel.
- Excel import: the template now has three guardian groups (g1_, g2_, g3_). A file may add g4_ to g6_ columns and they are read too.
- `database/reset_keep_admin_guard.sql`: clears all test data and keeps only the Administrator and Gate accounts. Take a backup first.
- Dismissal, someone else picking up: always visible under the guardian photos. The guard taps who it is (Driver, Sibling, Maid / Yaya, Relative, Neighbor / Friend, Other) and presses **Allow** or **Deny**. Name, phone number and a photo of a letter are optional extras. No teacher approval is needed; every release is saved with the guard's own account, the relationship and the time, and the parents are told who collected the child. (The `substitute_pickup` settings in `config.php` are no longer used.)
- The browser tab icon (favicon) is now the school logo when `assets/img/logo.png` exists.
- Larger school logo in the sidebar and on the login page (shown only when `assets/img/logo.png` exists).
- SMS notifications are not part of this version (still being discussed with the school).

## 2.22
- Design polish: calmer cards and borders, aligned filter controls, page actions aligned right, quieter active menu item with a marker, fade at the bottom of the scrolling menu.
- Gate station: mode switch is now green (morning) and blue (dismissal) instead of orange; the type-in box and Find button share one row.
- Students list: Edit is a secondary button so the page has one clear main action.
- Schedules: edit directly in the timetable. Click an empty spot to add a class (pick the days, start and end time), click a class to change or remove it. The separate bell-schedule list is gone; periods are found or created automatically from the start and end time. Classes that already have attendance keep their subject and day.
- Gate: a student who was already released and is scanned at morning drop-off gets a "Student came back" button. It records a "Came back" entry (the earlier records stay), the student is on campus again, and dismissal checks the guardian again. The parents get a short "back at school" message.
- Admin: on a student's page, "Released by mistake? Cancel release" puts the student back on campus and keeps both records.
- Database: run `database/migrate_v2.22.sql` once on an existing database (adds the "RETURNED" log type).
