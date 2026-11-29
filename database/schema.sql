-- GlamFit database schema (fresh install).
-- Import into an empty database, e.g. in phpMyAdmin: create `glamfit` (utf8mb4), then Import this file.
-- Upgrading an existing database instead? Run:  C:\xampp\php\php.exe database\migrate.php
--
-- Conventions: InnoDB + utf8mb4, every relation is a FOREIGN KEY, history is kept
-- (classes/instructors are deactivated, bookings are cancelled, payments are never deleted).

SET NAMES utf8mb4;
SET time_zone = "+00:00";

-- ------------------------------------------------------------------
-- People
-- ------------------------------------------------------------------

CREATE TABLE `user` (
  user_id     INT AUTO_INCREMENT PRIMARY KEY,
  first_name  VARCHAR(100) NOT NULL,
  last_name   VARCHAR(100) NOT NULL,
  email       VARCHAR(255) NOT NULL,
  password    VARCHAR(255) NOT NULL,             -- password_hash(), never plain text
  age         INT NOT NULL,
  gender      ENUM('Male','Female') NOT NULL,
  UNIQUE KEY uniq_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admin (
  admin_id  INT AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(50) NOT NULL,
  email     VARCHAR(255) NOT NULL,
  password  VARCHAR(255) NOT NULL,
  UNIQUE KEY uniq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE instructor (
  instructor_id INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(60) NOT NULL,
  last_name     VARCHAR(60) NOT NULL,
  email         VARCHAR(255) NOT NULL,
  password      VARCHAR(255) NOT NULL,
  specialty     VARCHAR(255) NOT NULL,
  information   TEXT NOT NULL,
  picture       VARCHAR(255) DEFAULT NULL,         -- file name in pics/instructors/
  is_active     TINYINT(1) NOT NULL DEFAULT 1,     -- deactivated, never deleted
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_instructor_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------------
-- Classes and their weekly sessions
-- ------------------------------------------------------------------

CREATE TABLE class (
  class_id      INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  description   TEXT,
  category      VARCHAR(80) NOT NULL,
  price         INT NOT NULL DEFAULT 20,
  picture       VARCHAR(255) DEFAULT NULL,         -- file name in pics/classes/
  day           VARCHAR(20) DEFAULT NULL,          -- summary "Monday, Wednesday" (sessions are the source of truth)
  time          VARCHAR(20) DEFAULT NULL,
  duration      VARCHAR(30) DEFAULT NULL,
  capacity      INT NOT NULL DEFAULT 20,           -- seats per session
  booked_count  INT NOT NULL DEFAULT 0,            -- legacy, unused (seats are counted from bookings)
  instructor_id INT DEFAULT NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,     -- archived classes keep their history
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_class_active_instructor (is_active, instructor_id),
  CONSTRAINT fk_class_instructor FOREIGN KEY (instructor_id) REFERENCES instructor(instructor_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_class_price_range CHECK (price BETWEEN 20 AND 30),
  CONSTRAINT chk_class_capacity CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE class_session (
  session_id    INT AUTO_INCREMENT PRIMARY KEY,
  class_id      INT NOT NULL,
  day           VARCHAR(20) NOT NULL,              -- Monday .. Sunday
  time          VARCHAR(20) NOT NULL,              -- HH:MM
  duration      VARCHAR(30) NOT NULL,
  capacity      INT NOT NULL DEFAULT 20,
  booked_count  INT NOT NULL DEFAULT 0,            -- legacy, unused
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_session_class_active (class_id, is_active),
  CONSTRAINT fk_session_class FOREIGN KEY (class_id) REFERENCES class(class_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_session_capacity CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------------
-- Memberships, bookings and payments
-- ------------------------------------------------------------------

CREATE TABLE memberships (
  membership_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  plan_type     VARCHAR(50) NOT NULL,              -- e.g. "Monthly Gold Membership"
  price         DECIMAL(10,2) NOT NULL,
  period        ENUM('monthly','yearly') NOT NULL,
  starts_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ends_at       DATETIME NULL,
  status        ENUM('active','frozen','expired','cancelled') NOT NULL DEFAULT 'active',
  cancelled_at  DATETIME NULL,                     -- when it was frozen or cancelled
  KEY idx_memberships_user (user_id),
  KEY idx_memberships_user_status (user_id, status, ends_at),
  CONSTRAINT fk_memberships_user FOREIGN KEY (user_id) REFERENCES `user`(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per enrollment in a weekly session (the only enrollment table).
CREATE TABLE bookings (
  booking_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  class_id      INT NOT NULL,
  session_id    INT NULL,                          -- NULL only for bookings made before sessions existed
  status        ENUM('pending','enrolled','cancelled') NOT NULL DEFAULT 'pending',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at  DATETIME NULL,
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_class (class_id),
  KEY idx_bookings_session (session_id),
  KEY idx_bookings_session_status (session_id, status),
  KEY idx_bookings_user_status (user_id, status),
  KEY idx_bookings_created (created_at),
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES `user`(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_bookings_class FOREIGN KEY (class_id) REFERENCES class(class_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_bookings_session FOREIGN KEY (session_id) REFERENCES class_session(session_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every purchase (class booking or membership). Kept even if the member is deleted.
CREATE TABLE payments (
  payment_id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id           INT NULL,
  purpose           ENUM('class','membership') NOT NULL,
  booking_id        INT NULL,
  membership_id     INT NULL,
  amount            DECIMAL(10,2) NOT NULL,
  instructor_payout DECIMAL(10,2) NOT NULL DEFAULT 0,  -- fixed when the booking is made
  method            ENUM('whish','omt','bob','membership','legacy') NOT NULL,
  payer_name        VARCHAR(120) NULL,
  payer_phone       VARCHAR(20) NULL,                  -- the account number is never stored
  reference         VARCHAR(40) NOT NULL,
  status            ENUM('paid','refunded') NOT NULL DEFAULT 'paid',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_reference (reference),
  KEY idx_payments_user (user_id, created_at),
  KEY idx_payments_created (created_at),
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_membership FOREIGN KEY (membership_id) REFERENCES memberships(membership_id) ON DELETE SET NULL,
  CONSTRAINT chk_payments_amount CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expenses (
  expense_id    INT AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(120) NOT NULL,
  category      VARCHAR(60) NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  expense_date  DATE NOT NULL,
  notes         TEXT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_expenses_date (expense_date),
  CONSTRAINT chk_expenses_amount CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------------
-- Security
-- ------------------------------------------------------------------

-- "Remember me": random selector + SHA-256 of the validator (cookie holds selector:validator).
CREATE TABLE remember_tokens (
  token_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  selector    CHAR(24) NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expires_at  DATETIME NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_selector (selector),
  KEY idx_user (user_id),
  CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Failed logins / reset requests, for the 15-minute lockout.
CREATE TABLE login_attempts (
  attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
  scope        VARCHAR(20) NOT NULL,               -- member | staff | reset
  email        VARCHAR(255) NOT NULL,
  ip           VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempts_email (email, attempted_at),
  KEY idx_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One-time password reset links (only the SHA-256 of the token is stored).
CREATE TABLE password_resets (
  reset_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_reset_token (token_hash),
  KEY idx_reset_user (user_id),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------------
-- Migrations already contained in this schema (so migrate.php skips them)
-- ------------------------------------------------------------------

CREATE TABLE schema_migrations (
  id         VARCHAR(80) PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO schema_migrations (id) VALUES
  ('001_remember_tokens'), ('002_hash_staff_passwords'), ('003_membership_status'),
  ('004_sessions_from_class_days'), ('005_unify_bookings'), ('006_payments'), ('007_expenses'),
  ('008_constraints'), ('009_login_attempts'), ('010_membership_included_classes'),
  ('011_instructor_payouts'), ('012_password_resets');
