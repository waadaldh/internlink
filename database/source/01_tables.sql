-- =============================================================
-- InternLink - Internship Application Management System
-- 1) Database and tables
-- =============================================================
DROP DATABASE IF EXISTS internlink;
CREATE DATABASE internlink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE internlink;

-- users: every account (student, company, admin)
CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','company','admin') NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- students: extra data for users with role = student
CREATE TABLE students (
  user_id        INT PRIMARY KEY,
  student_number VARCHAR(20) NOT NULL UNIQUE,
  major          VARCHAR(60) NOT NULL,
  gpa            DECIMAL(3,2) NOT NULL,
  CONSTRAINT fk_students_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- opportunities: internships published by companies (main entity)
CREATE TABLE opportunities (
  opportunity_id INT AUTO_INCREMENT PRIMARY KEY,
  company_id     INT NOT NULL,
  position       VARCHAR(100) NOT NULL,
  city           VARCHAR(60) NOT NULL,
  min_gpa        DECIMAL(3,2) NOT NULL,
  deadline       DATE NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_opportunities_company FOREIGN KEY (company_id)
    REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- applications: a student's application to an opportunity
CREATE TABLE applications (
  application_id INT AUTO_INCREMENT PRIMARY KEY,
  opportunity_id INT NOT NULL,
  student_id     INT NOT NULL,
  cv_file        VARCHAR(255) NOT NULL,
  note           TEXT NULL,
  status         ENUM('Submitted','Under Review','Accepted','Rejected') NOT NULL DEFAULT 'Submitted',
  company_note   TEXT NULL,
  applied_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_application UNIQUE (opportunity_id, student_id),
  CONSTRAINT fk_applications_opportunity FOREIGN KEY (opportunity_id)
    REFERENCES opportunities(opportunity_id) ON DELETE CASCADE,
  CONSTRAINT fk_applications_student FOREIGN KEY (student_id)
    REFERENCES students(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
