-- ============================================================
-- Oxford Academy - Tuition Centre Management System
-- Database Schema
-- Normalized to Third Normal Form (3NF)
-- ============================================================

CREATE DATABASE IF NOT EXISTS oxford_academy
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE oxford_academy;

-- ------------------------------------------------------------
-- Table: users
-- Stores login credentials for all three roles.
-- linked_id points to teachers.id or students.id depending on role.
-- Admins have linked_id = NULL.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT            AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)    NOT NULL UNIQUE,
    password_hash VARCHAR(255)   NOT NULL,
    role          ENUM('admin', 'teacher', 'student') NOT NULL,
    linked_id     INT            DEFAULT NULL,
    is_active     TINYINT(1)     NOT NULL DEFAULT 1,
    created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Table: classes
-- A class represents a grade-level group (e.g., Grade 10 Science).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS classes (
    id          INT           AUTO_INCREMENT PRIMARY KEY,
    class_name  VARCHAR(100)  NOT NULL,
    grade_level VARCHAR(20)   NOT NULL,
    description VARCHAR(255)  DEFAULT NULL,
    is_active   TINYINT(1)    NOT NULL DEFAULT 1,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Table: subjects
-- A subject is a single discipline (e.g., Mathematics, Science).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subjects (
    id           INT           AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100)  NOT NULL,
    description  VARCHAR(255)  DEFAULT NULL,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Table: class_subjects
-- Links which subjects are taught in which class.
-- One class can have many subjects; one subject can belong to many classes.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS class_subjects (
    id         INT  AUTO_INCREMENT PRIMARY KEY,
    class_id   INT  NOT NULL,
    subject_id INT  NOT NULL,
    UNIQUE KEY uq_class_subject (class_id, subject_id),
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Table: students
-- Stores full student profiles as required by the client.
-- student_code is the unique ID visible to students (e.g., OXF2024001).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id             INT           AUTO_INCREMENT PRIMARY KEY,
    student_code   VARCHAR(20)   NOT NULL UNIQUE,
    full_name      VARCHAR(150)  NOT NULL,
    date_of_birth  DATE          DEFAULT NULL,
    address        TEXT          DEFAULT NULL,
    guardian_name  VARCHAR(150)  DEFAULT NULL,
    guardian_phone VARCHAR(20)   DEFAULT NULL,
    guardian_email VARCHAR(100)  DEFAULT NULL,
    enrolled_date  DATE          NOT NULL,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Table: student_classes
-- Records which students are enrolled in which classes.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS student_classes (
    id            INT   AUTO_INCREMENT PRIMARY KEY,
    student_id    INT   NOT NULL,
    class_id      INT   NOT NULL,
    enrolled_date DATE  NOT NULL,
    UNIQUE KEY uq_student_class (student_id, class_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Table: teachers
-- Stores teacher profiles separately from login credentials.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teachers (
    id          INT           AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(150)  NOT NULL,
    phone       VARCHAR(20)   DEFAULT NULL,
    email       VARCHAR(100)  DEFAULT NULL,
    address     TEXT          DEFAULT NULL,
    joined_date DATE          NOT NULL,
    is_active   TINYINT(1)    NOT NULL DEFAULT 1,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Table: teacher_assignments
-- Records which teacher handles which class and subject combination.
-- A teacher can be assigned to multiple class-subject pairs.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teacher_assignments (
    id         INT  AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT  NOT NULL,
    class_id   INT  NOT NULL,
    subject_id INT  NOT NULL,
    UNIQUE KEY uq_teacher_assignment (teacher_id, class_id, subject_id),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Table: attendance
-- Records daily attendance per student per class per subject.
-- The unique key prevents a teacher from marking the same student twice
-- for the same class, subject, and date.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendance (
    id              INT      AUTO_INCREMENT PRIMARY KEY,
    student_id      INT      NOT NULL,
    class_id        INT      NOT NULL,
    subject_id      INT      NOT NULL,
    teacher_id      INT      NOT NULL,
    attendance_date DATE     NOT NULL,
    status          ENUM('present', 'absent') NOT NULL,
    marked_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_attendance (student_id, class_id, subject_id, attendance_date),
    FOREIGN KEY (student_id) REFERENCES students(id)  ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)   ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id)  ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)  ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Table: fee_structures
-- Configures the monthly fee amount per class.
-- Admin can update this; effective_from tracks when the rate changed.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_structures (
    id             INT            AUTO_INCREMENT PRIMARY KEY,
    class_id       INT            NOT NULL,
    monthly_amount DECIMAL(10,2)  NOT NULL,
    effective_from DATE           NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Table: fee_payments
-- Records each individual student payment.
-- payment_month is stored as YYYY-MM (e.g., 2024-11) so that
-- overdue detection can compare months without complex date math.
-- receipt_number is unique to prevent duplicate receipt entries.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_payments (
    id             INT            AUTO_INCREMENT PRIMARY KEY,
    student_id     INT            NOT NULL,
    class_id       INT            NOT NULL,
    amount_paid    DECIMAL(10,2)  NOT NULL,
    payment_date   DATE           NOT NULL,
    receipt_number VARCHAR(30)    NOT NULL UNIQUE,
    payment_month  VARCHAR(7)     NOT NULL,
    recorded_by    INT            NOT NULL,
    notes          TEXT           DEFAULT NULL,
    created_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)  REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)    REFERENCES classes(id)  ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id)    ON DELETE RESTRICT
);

-- ------------------------------------------------------------
-- Table: grading_criteria
-- Defines the grade boundaries used when auto-calculating grades.
-- Example: 75.00 to 89.99 = grade A
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS grading_criteria (
    id             INT            AUTO_INCREMENT PRIMARY KEY,
    grade_label    VARCHAR(5)     NOT NULL,
    min_percentage DECIMAL(5,2)   NOT NULL,
    max_percentage DECIMAL(5,2)   NOT NULL
);

-- ------------------------------------------------------------
-- Table: examinations
-- One exam is tied to one class and one subject.
-- total_marks is used to calculate the student's percentage later.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS examinations (
    id          INT           AUTO_INCREMENT PRIMARY KEY,
    exam_name   VARCHAR(150)  NOT NULL,
    class_id    INT           NOT NULL,
    subject_id  INT           NOT NULL,
    exam_date   DATE          NOT NULL,
    total_marks INT           NOT NULL,
    created_by  INT           NOT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)  REFERENCES classes(id)  ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE RESTRICT
);

-- ------------------------------------------------------------
-- Table: results
-- Stores marks for each student per examination.
-- grade is calculated by PHP and stored here for fast retrieval.
-- The unique key prevents entering marks twice for the same student
-- in the same examination.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS results (
    id             INT            AUTO_INCREMENT PRIMARY KEY,
    examination_id INT            NOT NULL,
    student_id     INT            NOT NULL,
    marks_obtained DECIMAL(6,2)   NOT NULL,
    grade          VARCHAR(5)     DEFAULT NULL,
    entered_by     INT            NOT NULL,
    entered_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_result (examination_id, student_id),
    FOREIGN KEY (examination_id) REFERENCES examinations(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id)     REFERENCES students(id)     ON DELETE CASCADE,
    FOREIGN KEY (entered_by)     REFERENCES users(id)        ON DELETE RESTRICT
);

-- ============================================================
-- Default seed data
-- ============================================================

-- Default grading scale (Sri Lanka O/L and A/L standard)
INSERT INTO grading_criteria (grade_label, min_percentage, max_percentage) VALUES
('A+',  90.00, 100.00),
('A',   75.00,  89.99),
('B',   65.00,  74.99),
('C',   55.00,  64.99),
('D',   40.00,  54.99),
('F',    0.00,  39.99);
