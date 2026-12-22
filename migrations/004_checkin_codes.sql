-- =====================================================================
-- UniFest migration 004 – event check-in codes (CR-002)
-- Branch : feature-event-evolution
-- Run after 001_security_schema_fixes.sql. Safe to run more than once.
--
-- Every active registration gets a short check-in code. The participant
-- shows it at the door and the organizer types it on the Participants
-- page, which marks the registration 'attended' and stores the time.
--
--   checkin_code   8 characters from A-Z/2-9 (no 0/O/1/I), shown as
--                  ABCD-EFGH. NULL for cancelled rows. UNIQUE, so one
--                  code can never check in two people.
--   checked_in_at  When attendance was recorded (code or Mark Present).
--
-- New codes are written by PHP (generate_checkin_code() in
-- includes/functions.php). This script only back-fills existing rows.
-- =====================================================================

USE `UniFest_db`;

-- STEP 1  New columns (IF NOT EXISTS: MariaDB 10.0+)
ALTER TABLE `registrations`
  ADD COLUMN IF NOT EXISTS `checkin_code` CHAR(8) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `checked_in_at` DATETIME NULL DEFAULT NULL AFTER `checkin_code`;

-- STEP 2  Back-fill codes for confirmed/attended rows that have none.
-- 8 random letters from the same 32-letter alphabet PHP uses (RAND() is
-- evaluated again for every letter of every row). 32^8 = about 1.1e12
-- codes, so a clash on a few hundred rows is practically impossible; the
-- UNIQUE key in step 3 would reject one anyway.
SET @alphabet := 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
UPDATE `registrations`
   SET `checkin_code` = CONCAT(
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1),
         SUBSTRING(@alphabet, FLOOR(RAND() * 32) + 1, 1))
 WHERE `checkin_code` IS NULL
   AND `status` IN ('confirmed', 'attended');

-- Rows marked present before this migration: keep the time unknown (NULL).

-- STEP 3  One code = one registration
SET @has_key := (SELECT COUNT(*) FROM information_schema.STATISTICS
                  WHERE TABLE_SCHEMA = DATABASE()
                    AND TABLE_NAME = 'registrations'
                    AND INDEX_NAME = 'uq_registrations_checkin_code');
SET @sql := IF(@has_key = 0,
  'ALTER TABLE `registrations` ADD UNIQUE KEY `uq_registrations_checkin_code` (`checkin_code`)',
  'SELECT ''uq_registrations_checkin_code already exists''');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- CHECK (run after the migration):
-- SHOW CREATE TABLE registrations;
--   -> checkin_code CHAR(8), checked_in_at DATETIME,
--      UNIQUE KEY uq_registrations_checkin_code
-- SELECT id, status, checkin_code FROM registrations;
--   -> every confirmed/attended row has an 8-character code
