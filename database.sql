-- Freetown Innovation Hub (FIH) Community & Membership Platform
-- Extends Assignment 1 database fih_portal_db without dropping existing users.
-- Safe to re-run: uses IF NOT EXISTS / INSERT IGNORE patterns.

CREATE DATABASE IF NOT EXISTS fih_portal_db
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE fih_portal_db;

-- Original Assignment 1 users table (preserved)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Profile, role and status columns (MariaDB 10.4+)
ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('member','admin') NOT NULL DEFAULT 'member';
ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(40) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS occupation VARCHAR(150) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS organisation VARCHAR(150) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS location VARCHAR(150) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS interests VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login DATETIME NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE users ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP;

CREATE INDEX IF NOT EXISTS idx_users_role ON users (role);
CREATE INDEX IF NOT EXISTS idx_users_active ON users (is_active);

-- Promote the original member account to administrator without changing credentials
UPDATE users SET role = 'admin' WHERE id = 1 AND role = 'member';

CREATE TABLE IF NOT EXISTS resource_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  slug VARCHAR(140) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  summary VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  location VARCHAR(200) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  capacity INT NOT NULL DEFAULT 40,
  created_by INT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_events_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_events_starts (starts_at),
  INDEX idx_events_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  user_id INT NOT NULL,
  status ENUM('registered','cancelled','attended') NOT NULL DEFAULT 'registered',
  registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_user (event_id, user_id),
  CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_reg_status (status),
  INDEX idx_reg_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resources (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  file_size INT NOT NULL DEFAULT 0,
  created_by INT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_cat FOREIGN KEY (category_id) REFERENCES resource_categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_res_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_res_pub (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resource_downloads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  resource_id INT NOT NULL,
  user_id INT NOT NULL,
  downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_res_user (resource_id, user_id),
  CONSTRAINT fk_dl_res FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_dl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS discussions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_disc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_disc_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  discussion_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cmt_disc FOREIGN KEY (discussion_id) REFERENCES discussions(id) ON DELETE CASCADE,
  CONSTRAINT fk_cmt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cmt_parent FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE,
  INDEX idx_cmt_disc (discussion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mentorship_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mentee_id INT NOT NULL,
  mentor_id INT NULL,
  topic VARCHAR(180) NOT NULL,
  goals TEXT NOT NULL,
  status ENUM('pending','accepted','declined','completed') NOT NULL DEFAULT 'pending',
  admin_notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ment_mentee FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ment_mentor FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_ment_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  created_by INT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ann_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_ann_pub (is_published, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(40) NULL,
  entity_id INT NULL,
  details VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_log_created (created_at),
  INDEX idx_log_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO resource_categories (id, name, slug, description) VALUES
  (1, 'Professional Development', 'professional-development', 'Career skills for the Freetown tech community'),
  (2, 'Workshops & Events', 'workshops-events', 'Guides that complement FIH sessions'),
  (3, 'Community Engagement', 'community-engagement', 'How members collaborate and give back'),
  (4, 'Mentorship', 'mentorship', 'Materials for mentors and mentees');

INSERT IGNORE INTO events (id, title, slug, summary, description, location, starts_at, ends_at, capacity, created_by, is_published) VALUES
  (1, 'Community Onboarding Evening', 'community-onboarding-evening',
   'Meet fellow members and learn how FIH programmes work.',
   'An evening briefing for new and returning members covering membership, workshops, discussion spaces and mentorship. Come ready to introduce yourself and share what you hope to learn this season.',
   'FIH Community Room, Freetown', '2026-12-04 17:30:00', '2026-12-04 19:30:00', 50, 1, 1),
  (2, 'Practical Web Skills Workshop', 'practical-web-skills-workshop',
   'Hands-on session on accessible, secure PHP web applications.',
   'Members work through form validation, sessions and database safety using examples from the FIH member portal. Bring a laptop. Suitable for intermediate learners.',
   'FIH Learning Lab, Freetown', '2026-12-11 10:00:00', '2026-12-11 13:00:00', 28, 1, 1),
  (3, 'Mentorship Matching Circle', 'mentorship-matching-circle',
   'Structured introductions between mentors and mentees.',
   'A facilitated circle where members outline learning goals and experienced practitioners share how they support others. Requests submitted in the portal are reviewed afterwards.',
   'FIH Community Room, Freetown', '2026-12-18 16:00:00', '2026-12-18 18:00:00', 32, 1, 1);

INSERT IGNORE INTO resources (id, category_id, title, description, file_path, original_name, mime_type, file_size, created_by, is_published) VALUES
  (1, 1, 'Member Handbook', 'Orientation notes for FIH members covering community values, programmes and how to use this portal.', 'uploads/resources/member-handbook.txt', 'member-handbook.txt', 'text/plain', 0, 1, 1),
  (2, 2, 'Workshop Preparation Checklist', 'What to bring and how to prepare for FIH technical workshops.', 'uploads/resources/workshop-checklist.txt', 'workshop-checklist.txt', 'text/plain', 0, 1, 1),
  (3, 4, 'Mentorship Conversation Guide', 'Suggested questions and boundaries for mentor and mentee meetings.', 'uploads/resources/mentorship-guide.txt', 'mentorship-guide.txt', 'text/plain', 0, 1, 1);

INSERT IGNORE INTO discussions (id, user_id, title, body) VALUES
  (1, 1, 'Welcome to the FIH member community',
   'Use this space to introduce yourself, share what you are working on, and ask questions about upcoming workshops. Keep the conversation constructive and respectful.');

INSERT IGNORE INTO announcements (id, title, body, created_by, is_published) VALUES
  (1, 'Portal upgrade complete',
   'The FIH member portal now includes events, resources, discussions, mentorship requests and an administrator workspace. Existing accounts remain valid.',
   1, 1),
  (2, 'December programme open',
   'Onboarding, the web skills workshop and the mentorship circle are open for registration. Spaces are limited by venue capacity.',
   1, 1);
