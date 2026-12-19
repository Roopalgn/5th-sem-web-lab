-- In phpMyAdmin, select the database created in the hosting control panel,
-- then import this file. Do not add CREATE DATABASE or USE statements here.

CREATE TABLE IF NOT EXISTS members (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  usn VARCHAR(30) NOT NULL,
  study_year TINYINT UNSIGNED NOT NULL,
  about TEXT NULL,
  file_name VARCHAR(80) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_members_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_clubs (
  member_id INT UNSIGNED NOT NULL,
  club_name VARCHAR(80) NOT NULL,
  PRIMARY KEY (member_id, club_name),
  CONSTRAINT fk_member_clubs_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
