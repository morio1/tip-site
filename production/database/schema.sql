-- Import into an empty MySQL 8 / MariaDB 10.6 database using phpMyAdmin.
SET NAMES utf8mb4;
CREATE TABLE staff (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','director','finance','programme','membership','communications','auditor') NOT NULL,
 active BOOLEAN NOT NULL DEFAULT TRUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference CHAR(24) NOT NULL UNIQUE,
 kind ENUM('join','partner','sponsor','invite','volunteer','contact') NOT NULL,
 full_name VARCHAR(120) NOT NULL, email VARCHAR(254) NOT NULL, phone VARCHAR(30),
 organisation VARCHAR(180), subject VARCHAR(180), message TEXT NOT NULL,
 status ENUM('new','review','assigned','contacted','awaiting','approved','rejected','completed') DEFAULT 'new' NOT NULL,
 assigned_to BIGINT UNSIGNED NULL, follow_up_at DATE NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (assigned_to) REFERENCES staff(id), INDEX(status,follow_up_at)
) ENGINE=InnoDB;
CREATE TABLE request_notes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_id BIGINT UNSIGNED NOT NULL,
 staff_id BIGINT UNSIGNED NOT NULL, note TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES requests(id), FOREIGN KEY(staff_id) REFERENCES staff(id)
) ENGINE=InnoDB;
CREATE TABLE donations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference CHAR(24) NOT NULL UNIQUE,
 project VARCHAR(180) NOT NULL, amount_kes DECIMAL(12,2) NOT NULL,
 donor_name VARCHAR(120), donor_email VARCHAR(254), phone VARCHAR(30),
 method ENUM('mpesa','bank') NOT NULL, status ENUM('pending','confirmed','failed','cancelled') NOT NULL DEFAULT 'pending',
 provider_reference VARCHAR(120) UNIQUE, bank_reference VARCHAR(120) UNIQUE,
 verified_by BIGINT UNSIGNED, verified_at DATETIME, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(verified_by) REFERENCES staff(id), INDEX(status,created_at), CHECK(amount_kes > 0)
) ENGINE=InnoDB;
CREATE TABLE audit_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, staff_id BIGINT UNSIGNED NOT NULL,
 action VARCHAR(80) NOT NULL, object_ref VARCHAR(80) NOT NULL, detail JSON NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(staff_id) REFERENCES staff(id)
) ENGINE=InnoDB;
CREATE TABLE rate_limits (
 bucket CHAR(64) PRIMARY KEY, hits INT UNSIGNED NOT NULL DEFAULT 1, expires_at DATETIME NOT NULL,
 INDEX(expires_at)
) ENGINE=InnoDB;
