-- =====================================================================
-- UniFest migration 001 – P0/P1 schema fixes
-- Branch : refactor-db-security
-- Target : MariaDB 10.4 (XAMPP), database `UniFest_db`
--
-- Fixes
--   1. registrations.status enum is missing 'attended', so
--      "Mark Present" silently stored '' instead       (P0 #4)
--   2. registrations foreign keys lack ON DELETE CASCADE, so deleting an
--      event or user that has registrations crashes     (P0 #5)
--   3. No UNIQUE (user_id, event_id) on registrations / feedback,
--      so double registrations and double reviews are possible (P1 #9)
--   4. feedback.rating has no 1–5 range check           (P1 #8)
--
-- BEFORE RUNNING
--   * Back up first: phpMyAdmin > UniFest_db > Export > Quick > SQL.
--   * Run ONCE, on a database imported from unifest_db.sql (v1.0.0).
--     MySQL/MariaDB commit DDL (ALTER TABLE) immediately, so this script
--     cannot be rolled back as a whole. If a step fails, restore the
--     backup, fix the cause and run the script again.
--
-- HOW TO RUN
--   phpMyAdmin > select UniFest_db > SQL tab > paste > Go
--   or: mysql -u root UniFest_db < migrations/001_security_schema_fixes.sql
-- =====================================================================

USE `UniFest_db`;

-- ---------------------------------------------------------------------
-- STEP 1  registrations.status: add 'attended' and repair bad rows
-- ---------------------------------------------------------------------
-- '' is MariaDB's "invalid enum value" marker. The only code that writes
-- this column is mark_present (which tries 'attended'), and new
-- registrations default to 'confirmed'. So '' rows are failed
-- "Mark Present" clicks: rows 1 and 4 in the v1.0.0 dump.
--
-- The column passes through VARCHAR first because a direct ENUM -> ENUM
-- change fails in strict mode while '' rows still exist.

ALTER TABLE `registrations`
  MODIFY `status` VARCHAR(20) NULL DEFAULT 'confirmed';

UPDATE `registrations`
   SET `status` = 'attended'
 WHERE `status` = '';

UPDATE `registrations`
   SET `status` = 'confirmed'
 WHERE `status` IS NULL
    OR `status` NOT IN ('confirmed', 'attended', 'cancelled');

ALTER TABLE `registrations`
  MODIFY `status` ENUM('confirmed', 'attended', 'cancelled')
         NOT NULL DEFAULT 'confirmed';

-- ---------------------------------------------------------------------
-- STEP 2  Remove duplicate rows so the UNIQUE keys can be added
-- ---------------------------------------------------------------------
-- Registrations: keep the earliest row for each (user, event), but first
-- copy 'attended' onto it if any duplicate was marked present.
UPDATE `registrations` keep_row
  JOIN `registrations` dup
    ON dup.user_id  = keep_row.user_id
   AND dup.event_id = keep_row.event_id
   AND dup.id       > keep_row.id
   SET keep_row.status = 'attended'
 WHERE dup.status = 'attended';

DELETE dup
  FROM `registrations` dup
  JOIN `registrations` keep_row
    ON dup.user_id  = keep_row.user_id
   AND dup.event_id = keep_row.event_id
   AND dup.id       > keep_row.id;

-- Feedback: keep each user's first review per event.
DELETE dup
  FROM `feedback` dup
  JOIN `feedback` keep_row
    ON dup.user_id  = keep_row.user_id
   AND dup.event_id = keep_row.event_id
   AND dup.id       > keep_row.id;

-- ---------------------------------------------------------------------
-- STEP 3  UNIQUE keys: one registration / one review per user per event
-- ---------------------------------------------------------------------
-- The application should catch duplicate-key errors (SQLSTATE 23000)
-- from these and show a friendly message.
ALTER TABLE `registrations`
  ADD UNIQUE KEY `uq_registrations_user_event` (`user_id`, `event_id`);

ALTER TABLE `feedback`
  ADD UNIQUE KEY `uq_feedback_user_event` (`user_id`, `event_id`);

-- ---------------------------------------------------------------------
-- STEP 4  registrations foreign keys: ON DELETE CASCADE
-- ---------------------------------------------------------------------
-- Deleting an event or user now removes its registrations, which matches
-- how events, feedback and notifications already behave.
ALTER TABLE `registrations`
  DROP FOREIGN KEY `registrations_ibfk_1`,
  DROP FOREIGN KEY `registrations_ibfk_2`;

ALTER TABLE `registrations`
  ADD CONSTRAINT `fk_registrations_user`
      FOREIGN KEY (`user_id`)  REFERENCES `users`  (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_registrations_event`
      FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

-- ---------------------------------------------------------------------
-- STEP 5  feedback.rating must be 1–5
-- ---------------------------------------------------------------------
-- MariaDB 10.2+ enforces CHECK constraints. Out-of-range values are
-- clamped first so the constraint can be added.
UPDATE `feedback`
   SET `rating` = LEAST(GREATEST(`rating`, 1), 5)
 WHERE `rating` NOT BETWEEN 1 AND 5;

ALTER TABLE `feedback`
  ADD CONSTRAINT `chk_feedback_rating` CHECK (`rating` BETWEEN 1 AND 5);

-- =====================================================================
-- VERIFY (optional – run after the script; expected results in comments)
-- =====================================================================
-- SHOW CREATE TABLE registrations;
--   -> status enum('confirmed','attended','cancelled') NOT NULL DEFAULT 'confirmed'
--   -> UNIQUE KEY uq_registrations_user_event
--   -> both FOREIGN KEYs end in ON DELETE CASCADE
--
-- SELECT status, COUNT(*) FROM registrations GROUP BY status;
--   -> no '' row  (v1.0.0 data: attended 2, confirmed 2)
--
-- SHOW CREATE TABLE feedback;
--   -> UNIQUE KEY uq_feedback_user_event, CONSTRAINT chk_feedback_rating
--
-- Quick behaviour checks. Run them one line at a time (phpMyAdmin stops
-- at the first error), inside a transaction so nothing is saved:
--   START TRANSACTION;
--   INSERT INTO registrations (user_id, event_id) VALUES (2, 1);  -- expect #1062 Duplicate entry
--   INSERT INTO feedback (event_id, user_id, rating) VALUES (2, 2, 9); -- expect #4025 CONSTRAINT failed
--   DELETE FROM events WHERE id = 1;                              -- now succeeds (cascades)
--   ROLLBACK;
-- =====================================================================
