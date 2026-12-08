-- Campus Maintenance Request System (CMRS) - database setup
-- Import this file in phpMyAdmin (Import tab). It creates the database and 3 tables.

CREATE DATABASE IF NOT EXISTS cmrs_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cmrs_db;

CREATE TABLE IF NOT EXISTS users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    phone      VARCHAR(20)  NOT NULL,
    role       ENUM('USER','ADMIN','TECHNICIAN') NOT NULL DEFAULT 'USER',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maintenance_requests (
    request_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    technician_id INT NULL,
    category      VARCHAR(50)  NOT NULL,
    description   TEXT         NOT NULL,
    building      VARCHAR(100) NOT NULL,
    room_number   VARCHAR(30)  NOT NULL,
    priority      ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    status        ENUM('Pending','Assigned','In Progress','Completed','Rejected') NOT NULL DEFAULT 'Pending',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_req_user (user_id),
    INDEX idx_req_tech (technician_id),
    INDEX idx_req_status (status),
    CONSTRAINT fk_req_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_req_tech FOREIGN KEY (technician_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    updated_by INT NOT NULL,
    old_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NOT NULL,
    remarks    TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hist_req (request_id),
    CONSTRAINT fk_hist_req  FOREIGN KEY (request_id) REFERENCES maintenance_requests(request_id) ON DELETE CASCADE,
    CONSTRAINT fk_hist_user FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NOTE: No administrator is created here on purpose (no default password).
-- Create the first admin by opening http://localhost/cmrs/setup_admin.php once, then delete that file.
