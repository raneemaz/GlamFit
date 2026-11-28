SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE `instructor` (
  `instructor_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(60) NOT NULL,
  `last_name`  VARCHAR(60) NOT NULL,
  `email`      VARCHAR(255) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `specialty`  VARCHAR(255) NOT NULL,
  `information` TEXT NOT NULL,
  `picture`    VARCHAR(255) DEFAULT NULL,
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name`  VARCHAR(100) NOT NULL,
  `email`      VARCHAR(255) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `age`        INT NOT NULL,
  `gender`     ENUM('Male','Female') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `admin` (
  `admin_id` INT AUTO_INCREMENT PRIMARY KEY,
  `name`     VARCHAR(50) NOT NULL,
  `email`    VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `class` (
  `class_id` INT AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `description` TEXT,
  `category`    VARCHAR(80) NOT NULL,
  `price`       INT NOT NULL DEFAULT 20,
  `picture`     VARCHAR(255) DEFAULT NULL,

  `day`      VARCHAR(20) DEFAULT NULL,
  `time`     VARCHAR(20) DEFAULT NULL,
  `duration` VARCHAR(30) DEFAULT NULL,

  `capacity`     INT NOT NULL DEFAULT 20,
  `booked_count` INT NOT NULL DEFAULT 0,

  `instructor_id` INT DEFAULT NULL,
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT `fk_class_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `instructor`(`instructor_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `chk_class_price_range`
    CHECK (`price` BETWEEN 20 AND 30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `class_booking` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT NOT NULL,
  `user_id`  INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY `uniq_user_class` (`class_id`, `user_id`),

  CONSTRAINT `fk_class_booking_class`
    FOREIGN KEY (`class_id`) REFERENCES `class`(`class_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT `fk_class_booking_user`
    FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `class_session` (
  `session_id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT NOT NULL,
  `day`      VARCHAR(20) NOT NULL,
  `time`     VARCHAR(20) NOT NULL,
  `duration` VARCHAR(30) NOT NULL,
  `capacity` INT NOT NULL DEFAULT 20,
  `booked_count` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT `fk_session_class`
    FOREIGN KEY (`class_id`) REFERENCES `class`(`class_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `class_session_booking` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY `uniq_user_session` (`session_id`, `user_id`),

  CONSTRAINT `fk_session_booking_session`
    FOREIGN KEY (`session_id`) REFERENCES `class_session`(`session_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT `fk_session_booking_user`
    FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `bookings` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `session_id` INT NULL,
  `status` ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX (`user_id`),
  INDEX (`class_id`),
  INDEX (`session_id`),

  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT `fk_bookings_class`
    FOREIGN KEY (`class_id`) REFERENCES `class`(`class_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT `fk_bookings_session`
    FOREIGN KEY (`session_id`) REFERENCES `class_session`(`session_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `memberships` (
  `membership_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `plan_type` VARCHAR(50) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `period` ENUM('monthly','yearly') NOT NULL,
  `starts_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ends_at`   DATETIME NULL,
  `status` ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',

  INDEX (`user_id`),

  CONSTRAINT `fk_memberships_user`
    FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;