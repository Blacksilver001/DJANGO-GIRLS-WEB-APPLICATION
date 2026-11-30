-- Django Girls Sierra Leone — Community & Organisation Management Platform
-- Continuation of Assignment 1 (djangogirls_auth) for DCOMP207 Final Project

CREATE DATABASE IF NOT EXISTS djangogirls_platform
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE djangogirls_platform;

-- 1. Users / Members Table
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('member', 'mentor', 'admin') NOT NULL DEFAULT 'member',
  status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  skill_level ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  interests VARCHAR(255) NOT NULL DEFAULT 'Python & Django,HTML & CSS',
  bio TEXT NULL,
  location VARCHAR(100) NOT NULL DEFAULT 'Freetown, Sierra Leone',
  avatar VARCHAR(255) NULL,
  github_url VARCHAR(255) NULL,
  is_mentor_available TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Events & Workshops Table
CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  category ENUM('Workshop', 'Training Session', 'Meetup', 'Hackathon') NOT NULL DEFAULT 'Workshop',
  track_tag VARCHAR(80) NOT NULL DEFAULT 'Python & Django',
  event_date DATETIME NOT NULL,
  location VARCHAR(150) NOT NULL,
  host_name VARCHAR(100) NOT NULL,
  capacity INT UNSIGNED NOT NULL DEFAULT 40,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Event Registrations & Participation Tracking
CREATE TABLE IF NOT EXISTS event_registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  participation_status ENUM('registered', 'attended', 'completed', 'cancelled') NOT NULL DEFAULT 'registered',
  registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_user (event_id, user_id),
  CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Resources & Learning Materials
CREATE TABLE IF NOT EXISTS resources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  summary TEXT NOT NULL,
  content_body TEXT NULL,
  resource_type ENUM('Tutorial', 'Video', 'Guide', 'Starter Kit') NOT NULL DEFAULT 'Tutorial',
  track_tag VARCHAR(80) NOT NULL DEFAULT 'Python & Django',
  difficulty ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  external_url VARCHAR(255) NULL,
  duration_minutes INT UNSIGNED NOT NULL DEFAULT 30,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Member Training Progress on Resources
CREATE TABLE IF NOT EXISTS resource_progress (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('in_progress', 'completed') NOT NULL DEFAULT 'in_progress',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_resource_user (resource_id, user_id),
  CONSTRAINT fk_prog_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_prog_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Community Forum Topics
CREATE TABLE IF NOT EXISTS forum_topics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  category ENUM('General', 'Python & Django', 'HTML & CSS', 'Help & Debugging', 'Project Showcase') NOT NULL DEFAULT 'General',
  body TEXT NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_topic_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Community Forum Replies
CREATE TABLE IF NOT EXISTS forum_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  helpful_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reply_topic FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  CONSTRAINT fk_reply_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Mentorship Connections
CREATE TABLE IF NOT EXISTS mentorship_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mentee_id INT UNSIGNED NOT NULL,
  mentor_id INT UNSIGNED NOT NULL,
  focus_area VARCHAR(100) NOT NULL,
  goal_message TEXT NOT NULL,
  status ENUM('pending', 'active', 'completed', 'declined') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_mentee FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_mentor FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- Seed Data (Demo password for all seeded accounts is: password)
-- Bcrypt hash below corresponds to plain-text "password"
-- ============================================================================
INSERT INTO users (id, full_name, email, password, role, status, skill_level, interests, bio, location, github_url, is_mentor_available) VALUES
(1, 'Michelle Kamanda', 'admin@djangogirlssl.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 'Advanced', 'Python & Django,UI/UX Design,Career & Mentorship', 'Community Lead and Software Engineering student coordinating Django Girls workshops across Sierra Leone.', 'Freetown, Sierra Leone', 'https://github.com/djangogirlssl', 1),
(2, 'Aminata Sesay', 'aminata.mentor@djangogirlssl.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', 'active', 'Advanced', 'Python & Django,Databases & SQL,JavaScript & APIs', 'Backend Python & Django developer mentoring first-time women coders in Freetown and Bo.', 'Freetown, Sierra Leone', 'https://github.com/aminatasesay', 1),
(3, 'Mariama Koroma', 'mariama.mentor@djangogirlssl.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', 'active', 'Intermediate', 'HTML & CSS,UI/UX Design,Career & Mentorship', 'Product designer and frontend coach passionate about accessible web interfaces.', 'Bo, Sierra Leone', 'https://github.com/mariamakoroma', 1),
(4, 'Fatmata Conteh', 'fatmata@djangogirlssl.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', 'active', 'Beginner', 'Python & Django,HTML & CSS', 'Building my first personal blog with Django and learning responsive CSS.', 'Freetown, Sierra Leone', NULL, 0),
(5, 'Zainab Bangura', 'zainab@djangogirlssl.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', 'active', 'Intermediate', 'Databases & SQL,Python & Django,JavaScript & APIs', 'Exploring SQL queries, REST APIs, and data-driven community apps.', 'Makeni, Sierra Leone', NULL, 0);

INSERT INTO events (id, title, description, category, track_tag, event_date, location, host_name, capacity, created_by) VALUES
(1, 'Django Girls Freetown One-Day Workshop', 'Hands-on beginner workshop where participants build and deploy their very first Django web application with guided coach support.', 'Workshop', 'Python & Django', '2026-12-12 09:30:00', 'Limkokwing Innovation Hub, Freetown', 'Michelle Kamanda & Coaches', 45, 1),
(2, 'HTML, CSS & Liquid Glass UI Clinic', 'Practical frontend design clinic covering flexbox, CSS grid, typography, and modern translucent card interfaces.', 'Training Session', 'HTML & CSS', '2026-12-19 14:00:00', 'Online (Google Meet) & Freetown Lab', 'Mariama Koroma', 60, 1),
(3, 'Relational Databases & SQL Bootcamp', 'Learn how to design normalised tables, ERDs, foreign keys, and safe prepared queries for real web apps.', 'Training Session', 'Databases & SQL', '2027-01-09 10:00:00', 'Fourah Bay Tech Hub, Freetown', 'Aminata Sesay', 35, 2),
(4, 'Sierra Leone Women in Tech Buildathon', 'Team up with mentors and peers for a 1-day community sprint building open solutions for local education and health.', 'Hackathon', 'Career & Mentorship', '2027-01-24 09:00:00', 'Freetown City Hall Tech Space', 'Django Girls SL Team', 50, 1);

INSERT INTO event_registrations (event_id, user_id, participation_status) VALUES
(1, 4, 'registered'),
(1, 5, 'attended'),
(2, 4, 'registered'),
(3, 5, 'registered');

INSERT INTO resources (id, title, summary, content_body, resource_type, track_tag, difficulty, external_url, duration_minutes, created_by) VALUES
(1, 'Django Girls Official Tutorial (SL Edition)', 'Step-by-step introduction to Python, virtual environments, Django models, views, and templates.', 'Follow this structured guide to set up Python, create your first Django project, configure SQLite/MySQL, and publish your blog online. Practice each checkpoint and mark complete once your local server renders your posts.', 'Tutorial', 'Python & Django', 'Beginner', 'https://tutorial.djangogirls.org/en/', 90, 1),
(2, 'Modern CSS Flexbox & Glassmorphism Guide', 'Learn clean card layouts, responsive grids, accessible contrast, and frosted glass CSS cards.', 'Covers display: flex, CSS Grid repeat(auto-fit, minmax()), custom properties (:root), and backdrop-filter: blur() for crisp, lightweight layouts without heavy frameworks.', 'Guide', 'HTML & CSS', 'Beginner', 'https://developer.mozilla.org/en-US/docs/Learn/CSS', 45, 3),
(3, 'Designing Entity Relationship Diagrams (ERD)', 'How to map users, events, resources, and mentorship links before writing CREATE TABLE SQL.', 'Start by identifying entities, primary keys, and 1-to-many or many-to-many junction tables. Apply 3rd Normal Form and foreign key constraints to keep community data consistent.', 'Guide', 'Databases & SQL', 'Intermediate', 'https://www.mysql.com/products/workbench/', 40, 2),
(4, 'UI/UX Wireframing for Community Platforms', 'Create low-fidelity wireframes, mood boards, and readable typography hierarchies.', 'Good UX reduces friction for first-time learners. Define clear primary CTAs, consistent spacing scales, and accessible color contrast ratios (>= 4.5:1).', 'Video', 'UI/UX Design', 'Beginner', 'https://www.figma.com/resource-library/wireframing/', 35, 3),
(5, 'Building Secure PHP & MySQL Forms Starter Kit', 'Reference checklist for password_hash(), PDO prepared statements, CSRF tokens, and sessions.', 'Always validate server-side, escape HTML output with htmlspecialchars(), regenerate session IDs after login, and store salted bcrypt password hashes.', 'Starter Kit', 'JavaScript & APIs', 'Intermediate', 'https://www.php.net/manual/en/book.pdo.php', 50, 1);

INSERT INTO resource_progress (resource_id, user_id, status) VALUES
(1, 4, 'in_progress'),
(2, 4, 'completed'),
(1, 5, 'completed'),
(3, 5, 'in_progress');

INSERT INTO forum_topics (id, user_id, title, category, body, is_pinned) VALUES
(1, 1, 'Welcome to the Django Girls Sierra Leone Community Board!', 'General', 'Introduce yourself below! Share what track you are learning right now, what city you are joining from, and what project you hope to build this semester.', 1),
(2, 4, 'Tips for setting up my first Python virtual environment on Windows?', 'Help & Debugging', 'Hi everyone! I tried running python -m venv myvenv in PowerShell and got an activation script warning. How did you fix it during the last meetup?', 0),
(3, 5, 'Showcase: Community Resource Tracker Prototype', 'Project Showcase', 'I built a small dashboard card component tracking completed SQL exercises. Would love feedback on the layout and database schema!', 0);

INSERT INTO forum_replies (topic_id, user_id, body, helpful_count) VALUES
(1, 4, 'Hello everyone! I am Fatmata from Freetown, excited to learn Python & Django and HTML/CSS this cohort.', 3),
(2, 2, 'Run `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned` in PowerShell once, or use Command Prompt (`myvenv\\Scripts\\activate.bat`). Happy to walk through it at Saturday workshop!', 5),
(3, 3, 'Clean typography and clear status badges! Try adding a filter pill for Beginner vs Intermediate tracks.', 2);

INSERT INTO mentorship_requests (mentee_id, mentor_id, focus_area, goal_message, status) VALUES
(4, 2, 'Python & Django', 'I would love weekly guidance as I complete the Django Girls tutorial and deploy my first app.', 'active'),
(5, 3, 'UI/UX Design', 'Looking for feedback on structuring my portfolio wireframes and CSS layout.', 'pending');
