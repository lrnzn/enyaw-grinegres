-- SGVMS v2.21: staff and teacher QR codes and attendance.
-- Run this ONCE on a database you already have (phpMyAdmin > your database > SQL tab > paste > Go).
-- A new install does not need it: schema.sql already includes these changes.
-- If it says "Duplicate column name 'qr_token'", it was already run. That is fine.

ALTER TABLE `users` ADD COLUMN `qr_token` VARCHAR(20) NULL AFTER `name_suffix`;
ALTER TABLE `users` ADD UNIQUE KEY `uq_users_qr` (`qr_token`);

CREATE TABLE IF NOT EXISTS `staff_attendance` (
  `staff_attendance_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `time_in`         DATETIME NOT NULL,
  `time_out`        DATETIME NULL,
  PRIMARY KEY (`staff_attendance_id`),
  UNIQUE KEY `uq_staff_day` (`user_id`, `attendance_date`),
  CONSTRAINT `fk_sa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
