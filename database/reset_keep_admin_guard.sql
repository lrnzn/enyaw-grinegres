-- SGVMS: clear ALL test data and keep only the Administrator and Gate (guard) accounts.
-- THIS CANNOT BE UNDONE. Before running it: phpMyAdmin > your database > Export > Go, and keep that file.
-- Run it in phpMyAdmin: your database > SQL tab > paste > Go.
-- It removes: students, guardians, sections, class schedules, attendance, gate logs, messages,
--             pickup confirmations, staff attendance, sign-in history, audit trail and teacher accounts.
-- It keeps:   every account whose role is Administrator or Gate staff (their usernames and passwords stay the same).

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `period_attendance`;
TRUNCATE TABLE `class_schedules`;
TRUNCATE TABLE `attendance`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `gate_logs`;
TRUNCATE TABLE `guardian_confirmations`;
TRUNCATE TABLE `collectors`;
TRUNCATE TABLE `student_guardians`;
TRUNCATE TABLE `guardians`;
TRUNCATE TABLE `students`;
TRUNCATE TABLE `sections`;
TRUNCATE TABLE `staff_attendance`;
TRUNCATE TABLE `login_logs`;
TRUNCATE TABLE `audit_logs`;
TRUNCATE TABLE `teachers`;

DELETE FROM `users` WHERE `role` NOT IN ('admin', 'gate_staff');

SET FOREIGN_KEY_CHECKS = 1;

-- OPTIONAL second step: also remove the bell schedule (periods) and the subjects, to type the school's real ones.
-- Remove the two dashes in front of the next two lines to run it.
-- TRUNCATE TABLE `periods`;
-- TRUNCATE TABLE `subjects`;

-- Photos and letters that were uploaded are files, not database rows. After running this script, open the host's
-- File Manager, go to the "uploads" folder and delete the files inside it (keep the folder and its .htaccess file).
