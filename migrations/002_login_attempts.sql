-- =====================================================================
-- UniFest migration 002 – login throttling table
-- Branch : refactor-db-security
-- Run after 001_security_schema_fixes.sql. Safe to run more than once.
--
-- login.php records each FAILED login here and blocks further attempts
-- for 15 minutes after 5 failures for one email (or 20 from one IP).
-- attempted_at is a Unix timestamp written by PHP, so PHP and MariaDB
-- timezone settings cannot disagree.
-- =====================================================================

USE `UniFest_db`;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           INT(11)      NOT NULL AUTO_INCREMENT,
  `email`        VARCHAR(100) NOT NULL,
  `ip_address`   VARCHAR(45)  NOT NULL,
  `attempted_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_email` (`email`, `attempted_at`),
  KEY `idx_login_attempts_ip` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
