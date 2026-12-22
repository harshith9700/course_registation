-- Run this ONLY if you already imported the ORIGINAL online_course_db.sql.
-- It adds the new course columns and the admin account without deleting your data.
-- Run it once. If you have no data worth keeping, it is simpler to
-- DROP DATABASE online_course_db; and import online_course_db.sql again.

USE online_course_db;

ALTER TABLE courses
    ADD COLUMN category VARCHAR(50) NOT NULL DEFAULT 'Development' AFTER description,
    ADD COLUMN level VARCHAR(30) NOT NULL DEFAULT 'Beginner' AFTER category,
    ADD COLUMN lessons TEXT NULL AFTER fee;

-- Redundant indexes (UNIQUE email / unique_enrollment already cover them)
DROP INDEX idx_user_email ON users;
DROP INDEX idx_enrollment_user ON enrollments;

-- Default administrator (password: Admin@123 - change after first login)
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Administrator', 'admin@learnsphere.com', '$2y$10$frqNMAKUAp82uH25ARpGNOLMsqu7MkyjmgQNRhUioiZzrJ7nPmUke', 'admin');
