-- Qudwah Institute: enrollments table
-- Import this file in phpMyAdmin after selecting qudwah_db

CREATE TABLE IF NOT EXISTS enrollments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NULL,
    phone       VARCHAR(20)  NOT NULL,
    country     VARCHAR(80)  NOT NULL,
    course      VARCHAR(150) NOT NULL,
    message     TEXT         NULL,
    status      ENUM('new','contacted','trial_booked','enrolled','closed') NOT NULL DEFAULT 'new',
    ip_address  VARCHAR(45)  NULL,
    user_agent  VARCHAR(255) NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;