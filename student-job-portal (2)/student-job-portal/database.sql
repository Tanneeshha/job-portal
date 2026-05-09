-- ============================================================
-- Student Job Portal - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS student_job_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_job_portal;

-- ============================================================
-- TABLE: users
-- Stores students, employers, and admins
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    role        ENUM('student','employer','admin') NOT NULL DEFAULT 'student',
    status      ENUM('active','banned') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: jobs
-- Posted by employers
-- ============================================================
CREATE TABLE IF NOT EXISTS jobs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    employer_id  INT NOT NULL,
    title        VARCHAR(150) NOT NULL,
    description  TEXT NOT NULL,
    type         ENUM('Full-Time','Part-Time','Internship','Contract') NOT NULL DEFAULT 'Full-Time',
    location     VARCHAR(100) NOT NULL,
    deadline     DATE NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: applications
-- Student job applications
-- ============================================================
CREATE TABLE IF NOT EXISTS applications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    job_id      INT NOT NULL,
    student_id  INT NOT NULL,
    cover_note  TEXT,
    status      ENUM('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
    applied_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id)     REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (job_id, student_id)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA - Demo Users
-- Password for all demo users: password123
-- ============================================================

INSERT INTO users (name, email, password, role, status) VALUES
('Admin User',         'admin@portal.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',    'active'),
('Ayesha Khan',        'ayesha@uni.edu',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',  'active'),
('Omar Raza',          'omar@uni.edu',          '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',  'active'),
('TechSoft HR',        'hr@techsoft.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 'active'),
('DataViz Solutions',  'hr@dataviz.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 'active'),
('Spam Jobs Inc',      'spam@fakejobs.net',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 'banned');

-- ============================================================
-- SEED DATA - Demo Jobs
-- ============================================================

INSERT INTO jobs (employer_id, title, description, type, location, deadline) VALUES
(4, 'Junior Web Developer',
 'We are looking for a motivated junior web developer skilled in HTML, CSS, JavaScript and PHP. You will work with our dev team to build and maintain web applications.',
 'Full-Time', 'Karachi, Pakistan', DATE_ADD(CURDATE(), INTERVAL 30 DAY)),

(4, 'Intern — QA Tester',
 'Join our quality assurance team. Responsibilities include writing test cases, executing manual tests, and reporting bugs. Freshers welcome.',
 'Internship', 'Remote', DATE_ADD(CURDATE(), INTERVAL 20 DAY)),

(5, 'Data Science Intern',
 'Work alongside our data science team to analyze datasets, build dashboards, and help derive insights. Knowledge of Python and SQL preferred.',
 'Internship', 'Lahore, Pakistan', DATE_ADD(CURDATE(), INTERVAL 25 DAY)),

(5, 'Backend Developer',
 'Looking for a backend developer proficient in PHP/MySQL or Node.js. Will handle API development, database design, and server-side logic.',
 'Part-Time', 'Islamabad, Pakistan', DATE_ADD(CURDATE(), INTERVAL 15 DAY));

-- ============================================================
-- SEED DATA - Demo Applications
-- ============================================================

INSERT INTO applications (job_id, student_id, cover_note, status) VALUES
(1, 2, 'I am a final-year CS student with experience in HTML, CSS, JavaScript, and PHP. I am eager to join your team and contribute meaningfully.', 'Accepted'),
(3, 2, 'I have studied data science and worked on two university projects involving Python and pandas. I am passionate about analytics.', 'Pending'),
(2, 3, 'I am passionate about software quality. I have done manual testing in my university projects and I am ready to learn more.', 'Pending');
