-- LearnSphere - Online Course Registration database
-- Import this file once (phpMyAdmin > Import, or: mysql -u root < online_course_db.sql).
-- It is safe to run again: nothing is dropped and nothing is duplicated.
-- Upgrading an OLD copy of the database? Run upgrade_existing_db.sql instead.

CREATE DATABASE IF NOT EXISTS online_course_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE online_course_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL UNIQUE,
    description TEXT,
    category VARCHAR(50) NOT NULL DEFAULT 'Development',
    level VARCHAR(30) NOT NULL DEFAULT 'Beginner',
    duration VARCHAR(50) NOT NULL,
    fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    lessons TEXT COMMENT 'one lesson title per line',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',

    UNIQUE KEY unique_enrollment (user_id, course_id),
    KEY idx_enrollment_course (course_id),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample courses (same catalogue the website shows). INSERT IGNORE + UNIQUE title = no duplicates on re-import.
INSERT IGNORE INTO courses (title, description, category, level, duration, fee, lessons) VALUES
('Python Programming: From Zero to Hero', 'Learn Python fundamentals and build useful real-world projects.', 'Development', 'Beginner', '8 weeks', 1499.00,
 'Getting started with Python\nVariables, data types & operators\nConditions and loops\nFunctions and modules\nCollections and file handling\nBuild a mini project'),
('Data Analytics with SQL & Power BI', 'Turn raw data into clear insights, reports, and dashboards.', 'Data', 'Beginner', '6 weeks', 1299.00,
 'Data analytics foundations\nSQL queries and joins\nData cleaning\nPower BI fundamentals\nBuild interactive dashboards'),
('UI/UX Design Essentials', 'Design intuitive digital experiences from research to prototype.', 'Design', 'All levels', '5 weeks', 999.00,
 'Design thinking\nUser research and personas\nWireframing\nVisual design systems\nPrototyping in Figma'),
('Web Development with HTML, CSS & JS', 'Create responsive websites and add interactions with JavaScript.', 'Development', 'Beginner', '7 weeks', 1399.00,
 'How the web works\nHTML structure\nCSS layouts and responsive design\nJavaScript basics\nDOM and events\nPublish your website'),
('Digital Marketing Fundamentals', 'Understand content, social media, SEO, and campaign measurement.', 'Business', 'Beginner', '4 weeks', 899.00,
 'Marketing foundations\nContent strategy\nSocial media marketing\nSEO basics\nCampaign analytics'),
('Machine Learning Foundations', 'Explore core ML concepts and train your first predictive models.', 'Data', 'Intermediate', '9 weeks', 1999.00,
 'ML overview\nPython for ML\nData preparation\nRegression and classification\nModel evaluation\nMini ML project');

-- Default administrator account.
--   email:    admin@learnsphere.com
--   password: Admin@123      <-- CHANGE THIS after your first login
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Administrator', 'admin@learnsphere.com', '$2y$10$frqNMAKUAp82uH25ARpGNOLMsqu7MkyjmgQNRhUioiZzrJ7nPmUke', 'admin');
