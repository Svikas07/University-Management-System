-- =====================================================
-- UNIVERSITY MANAGEMENT SYSTEM - DATABASE SCHEMA
-- =====================================================
-- Database: university_management
-- Author: University Management System
-- Description: Complete database schema for University Management System
-- =====================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS university_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE university_management;

-- =====================================================
-- 1. USER MANAGEMENT MODULE TABLES
-- =====================================================

-- Users Table (Base table for all user types)
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'faculty', 'student') NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    password_reset_token VARCHAR(255),
    password_reset_expires DATETIME,
    login_attempts INT DEFAULT 0,
    locked_until DATETIME,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- User Profiles Table
CREATE TABLE user_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    country VARCHAR(50),
    postal_code VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    profile_image VARCHAR(255),
    bio TEXT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB;

-- System Logs Table
CREATE TABLE system_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- =====================================================
-- 2. DEPARTMENT & COURSE MODULE TABLES
-- =====================================================

-- Departments Table
CREATE TABLE departments (
    department_id INT PRIMARY KEY AUTO_INCREMENT,
    department_code VARCHAR(10) UNIQUE NOT NULL,
    department_name VARCHAR(100) NOT NULL,
    description TEXT,
    head_of_department INT,
    established_year INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (head_of_department) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_department_code (department_code),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Programs Table (Degree Programs)
CREATE TABLE programs (
    program_id INT PRIMARY KEY AUTO_INCREMENT,
    program_code VARCHAR(20) UNIQUE NOT NULL,
    program_name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    degree_type ENUM('bachelor', 'master', 'phd', 'diploma', 'certificate') NOT NULL,
    duration_years INT NOT NULL,
    total_credits INT NOT NULL,
    description TEXT,
    eligibility_criteria TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE CASCADE,
    INDEX idx_program_code (program_code),
    INDEX idx_department_id (department_id)
) ENGINE=InnoDB;

-- Courses Table
CREATE TABLE courses (
    course_id INT PRIMARY KEY AUTO_INCREMENT,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    credits INT NOT NULL DEFAULT 3,
    semester INT NOT NULL,
    description TEXT,
    syllabus TEXT,
    max_students INT DEFAULT 60,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE CASCADE,
    INDEX idx_course_code (course_code),
    INDEX idx_department_id (department_id),
    INDEX idx_semester (semester)
) ENGINE=InnoDB;

-- Course Prerequisites Table
CREATE TABLE course_prerequisites (
    prerequisite_id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT NOT NULL,
    prerequisite_course_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    FOREIGN KEY (prerequisite_course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    UNIQUE KEY unique_prerequisite (course_id, prerequisite_course_id)
) ENGINE=InnoDB;

-- =====================================================
-- 3. STUDENT MANAGEMENT MODULE TABLES
-- =====================================================

-- Students Table
CREATE TABLE students (
    student_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    student_code VARCHAR(20) UNIQUE NOT NULL,
    enrollment_number VARCHAR(30) UNIQUE NOT NULL,
    program_id INT NOT NULL,
    admission_date DATE NOT NULL,
    expected_graduation DATE,
    current_semester INT DEFAULT 1,
    academic_status ENUM('active', 'probation', 'suspended', 'graduated', 'dropped') DEFAULT 'active',
    guardian_name VARCHAR(100),
    guardian_phone VARCHAR(20),
    guardian_email VARCHAR(100),
    guardian_relationship VARCHAR(30),
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    previous_education TEXT,
    previous_institution VARCHAR(100),
    previous_gpa DECIMAL(3,2),
    scholarship_status ENUM('none', 'partial', 'full') DEFAULT 'none',
    scholarship_details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (program_id) REFERENCES programs(program_id) ON DELETE RESTRICT,
    INDEX idx_student_code (student_code),
    INDEX idx_enrollment (enrollment_number),
    INDEX idx_program_id (program_id),
    INDEX idx_academic_status (academic_status)
) ENGINE=InnoDB;

-- Student Enrollment History Table
CREATE TABLE student_enrollment_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    program_id INT NOT NULL,
    semester INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    enrollment_date DATE NOT NULL,
    completion_status ENUM('ongoing', 'completed', 'withdrawn') DEFAULT 'ongoing',
    gpa DECIMAL(3,2),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (program_id) REFERENCES programs(program_id) ON DELETE RESTRICT,
    INDEX idx_student_id (student_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB;

-- =====================================================
-- 4. FACULTY MANAGEMENT MODULE TABLES
-- =====================================================

-- Faculty Table
CREATE TABLE faculty (
    faculty_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    faculty_code VARCHAR(20) UNIQUE NOT NULL,
    department_id INT NOT NULL,
    designation ENUM('professor', 'associate_professor', 'assistant_professor', 'lecturer', 'visiting_faculty') NOT NULL,
    joining_date DATE NOT NULL,
    specialization TEXT,
    qualifications TEXT,
    experience_years INT DEFAULT 0,
    research_interests TEXT,
    publications TEXT,
    office_room VARCHAR(20),
    office_hours VARCHAR(100),
    employment_type ENUM('full_time', 'part_time', 'contract') DEFAULT 'full_time',
    status ENUM('active', 'on_leave', 'retired', 'terminated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE RESTRICT,
    INDEX idx_faculty_code (faculty_code),
    INDEX idx_department_id (department_id),
    INDEX idx_designation (designation)
) ENGINE=InnoDB;

-- Faculty Course Assignments Table
CREATE TABLE faculty_course_assignments (
    assignment_id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL,
    course_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    section VARCHAR(10) DEFAULT 'A',
    max_students INT DEFAULT 60,
    schedule_day ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday') NOT NULL,
    schedule_time_start TIME NOT NULL,
    schedule_time_end TIME NOT NULL,
    room_number VARCHAR(20),
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    INDEX idx_faculty_id (faculty_id),
    INDEX idx_course_id (course_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB;

-- Faculty Workload Table
CREATE TABLE faculty_workload (
    workload_id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    teaching_hours INT DEFAULT 0,
    research_hours INT DEFAULT 0,
    administrative_hours INT DEFAULT 0,
    total_hours INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id) ON DELETE CASCADE,
    UNIQUE KEY unique_workload (faculty_id, academic_year, semester)
) ENGINE=InnoDB;

-- =====================================================
-- 5. ATTENDANCE MANAGEMENT MODULE TABLES
-- =====================================================

-- Course Enrollments Table (Student-Course Registration)
CREATE TABLE course_enrollments (
    enrollment_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    faculty_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('enrolled', 'completed', 'dropped', 'withdrawn') DEFAULT 'enrolled',
    grade VARCHAR(5),
    grade_points DECIMAL(3,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id) ON DELETE RESTRICT,
    UNIQUE KEY unique_enrollment (student_id, course_id, academic_year, semester),
    INDEX idx_student_id (student_id),
    INDEX idx_course_id (course_id)
) ENGINE=InnoDB;

-- Attendance Records Table
CREATE TABLE attendance_records (
    attendance_id INT PRIMARY KEY AUTO_INCREMENT,
    enrollment_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    remarks VARCHAR(255),
    marked_by INT NOT NULL,
    marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES course_enrollments(enrollment_id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_enrollment_id (enrollment_id),
    INDEX idx_attendance_date (attendance_date),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Attendance Alerts Table
CREATE TABLE attendance_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    alert_type ENUM('low_attendance', 'critical_attendance') NOT NULL,
    attendance_percentage DECIMAL(5,2) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB;

-- =====================================================
-- 6. EXAMINATION & GRADING MODULE TABLES
-- =====================================================

-- Exam Types Table
CREATE TABLE exam_types (
    exam_type_id INT PRIMARY KEY AUTO_INCREMENT,
    type_name VARCHAR(50) NOT NULL,
    weightage DECIMAL(5,2) NOT NULL,
    description TEXT
) ENGINE=InnoDB;

-- Exams Table
CREATE TABLE exams (
    exam_id INT PRIMARY KEY AUTO_INCREMENT,
    exam_name VARCHAR(100) NOT NULL,
    course_id INT NOT NULL,
    exam_type_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    exam_date DATE NOT NULL,
    exam_time_start TIME,
    exam_time_end TIME,
    venue VARCHAR(100),
    max_marks DECIMAL(5,2) NOT NULL,
    passing_marks DECIMAL(5,2) NOT NULL,
    status ENUM('scheduled', 'ongoing', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    FOREIGN KEY (exam_type_id) REFERENCES exam_types(exam_type_id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_course_id (course_id),
    INDEX idx_exam_date (exam_date),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Hall Tickets Table
CREATE TABLE hall_tickets (
    hall_ticket_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    exam_id INT NOT NULL,
    hall_ticket_number VARCHAR(30) UNIQUE NOT NULL,
    seat_number VARCHAR(20),
    venue VARCHAR(100),
    issue_date DATE,
    status ENUM('generated', 'downloaded', 'printed') DEFAULT 'generated',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(exam_id) ON DELETE CASCADE,
    UNIQUE KEY unique_hall_ticket (student_id, exam_id),
    INDEX idx_hall_ticket_number (hall_ticket_number)
) ENGINE=InnoDB;

-- Marks Table
CREATE TABLE marks (
    mark_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    exam_id INT NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    grade VARCHAR(5),
    grade_points DECIMAL(3,2),
    remarks TEXT,
    is_published BOOLEAN DEFAULT FALSE,
    published_at TIMESTAMP NULL,
    published_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(exam_id) ON DELETE CASCADE,
    FOREIGN KEY (published_by) REFERENCES users(user_id) ON DELETE SET NULL,
    UNIQUE KEY unique_mark (student_id, exam_id),
    INDEX idx_student_id (student_id),
    INDEX idx_is_published (is_published)
) ENGINE=InnoDB;

-- Grading Scale Table
CREATE TABLE grading_scale (
    grade_id INT PRIMARY KEY AUTO_INCREMENT,
    grade VARCHAR(5) UNIQUE NOT NULL,
    min_marks DECIMAL(5,2) NOT NULL,
    max_marks DECIMAL(5,2) NOT NULL,
    grade_points DECIMAL(3,2) NOT NULL,
    description VARCHAR(50)
) ENGINE=InnoDB;

-- Semester Results Table (SGPA)
CREATE TABLE semester_results (
    result_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    total_credits INT NOT NULL,
    earned_credits INT NOT NULL,
    sgpa DECIMAL(3,2) NOT NULL,
    status ENUM('pass', 'fail', 'incomplete') NOT NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    UNIQUE KEY unique_semester_result (student_id, academic_year, semester),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB;

-- CGPA History Table
CREATE TABLE cgpa_history (
    cgpa_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    cgpa DECIMAL(3,2) NOT NULL,
    total_credits_earned INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB;

-- =====================================================
-- 7. FEE MANAGEMENT MODULE TABLES
-- =====================================================

-- Fee Categories Table
CREATE TABLE fee_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(50) NOT NULL,
    description TEXT
) ENGINE=InnoDB;

-- Fee Structures Table
CREATE TABLE fee_structures (
    fee_structure_id INT PRIMARY KEY AUTO_INCREMENT,
    program_id INT NOT NULL,
    category_id INT NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    semester INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    late_fee_per_day DECIMAL(8,2) DEFAULT 0.00,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(program_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES fee_categories(category_id) ON DELETE RESTRICT,
    INDEX idx_program_id (program_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB;

-- Student Fee Records Table
CREATE TABLE student_fees (
    student_fee_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    fee_structure_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    balance_amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    paid_date DATE,
    status ENUM('pending', 'partial', 'paid', 'overdue', 'waived') DEFAULT 'pending',
    late_fee DECIMAL(8,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (fee_structure_id) REFERENCES fee_structures(fee_structure_id) ON DELETE RESTRICT,
    INDEX idx_student_id (student_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Fee Payments Table
CREATE TABLE fee_payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    student_fee_id INT NOT NULL,
    receipt_number VARCHAR(30) UNIQUE NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'check', 'bank_transfer', 'online', 'card') NOT NULL,
    transaction_id VARCHAR(100),
    payment_date DATE NOT NULL,
    collected_by INT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_fee_id) REFERENCES student_fees(student_fee_id) ON DELETE RESTRICT,
    FOREIGN KEY (collected_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_receipt_number (receipt_number),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB;

-- Fee Receipts Table
CREATE TABLE fee_receipts (
    receipt_id INT PRIMARY KEY AUTO_INCREMENT,
    payment_id INT NOT NULL,
    receipt_number VARCHAR(30) UNIQUE NOT NULL,
    student_id INT NOT NULL,
    receipt_data JSON NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    downloaded_at TIMESTAMP NULL,
    FOREIGN KEY (payment_id) REFERENCES fee_payments(payment_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    INDEX idx_receipt_number (receipt_number)
) ENGINE=InnoDB;

-- =====================================================
-- INSERT DEFAULT DATA
-- =====================================================

-- Insert Default Admin User (password: admin123)
INSERT INTO users (username, email, password_hash, role, status) VALUES 
('admin', 'admin@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

-- Insert Default User Profile for Admin
INSERT INTO user_profiles (user_id, first_name, last_name, phone) VALUES 
(1, 'System', 'Administrator', '+1-000-000-0000');

-- Insert Default Exam Types
INSERT INTO exam_types (type_name, weightage, description) VALUES 
('Mid Term', 30.00, 'Mid semester examination'),
('Final Exam', 50.00, 'End semester examination'),
('Quiz', 10.00, 'Regular quizzes'),
('Assignment', 10.00, 'Assignments and projects');

-- Insert Default Grading Scale
INSERT INTO grading_scale (grade, min_marks, max_marks, grade_points, description) VALUES 
('A+', 90.00, 100.00, 4.00, 'Outstanding'),
('A', 80.00, 89.99, 3.75, 'Excellent'),
('A-', 75.00, 79.99, 3.50, 'Very Good'),
('B+', 70.00, 74.99, 3.25, 'Good'),
('B', 65.00, 69.99, 3.00, 'Above Average'),
('B-', 60.00, 64.99, 2.75, 'Average'),
('C+', 55.00, 59.99, 2.50, 'Below Average'),
('C', 50.00, 54.99, 2.25, 'Satisfactory'),
('D', 45.00, 49.99, 2.00, 'Pass'),
('F', 0.00, 44.99, 0.00, 'Fail');

-- Insert Default Fee Categories
INSERT INTO fee_categories (category_name, description) VALUES 
('Tuition Fee', 'Regular tuition fees'),
('Examination Fee', 'Examination and evaluation fees'),
('Library Fee', 'Library access and services'),
('Laboratory Fee', 'Lab equipment and materials'),
('Sports Fee', 'Sports facilities and activities'),
('Transportation Fee', 'Transportation services'),
('Hostel Fee', 'Accommodation fees'),
('Miscellaneous', 'Other miscellaneous fees');

-- Insert Sample Departments
INSERT INTO departments (department_code, department_name, description, established_year, status) VALUES 
('CSE', 'Computer Science and Engineering', 'Department of Computer Science and Engineering', 1990, 'active'),
('ECE', 'Electronics and Communication Engineering', 'Department of Electronics and Communication', 1992, 'active'),
('MECH', 'Mechanical Engineering', 'Department of Mechanical Engineering', 1985, 'active'),
('CIVIL', 'Civil Engineering', 'Department of Civil Engineering', 1980, 'active'),
('BUSINESS', 'Business Administration', 'Department of Business Administration', 1995, 'active'),
('SCIENCE', 'Applied Sciences', 'Department of Applied Sciences', 1975, 'active');

-- Insert Sample Programs
INSERT INTO programs (program_code, program_name, department_id, degree_type, duration_years, total_credits, status) VALUES 
('BTECH-CSE', 'Bachelor of Technology in Computer Science', 1, 'bachelor', 4, 160, 'active'),
('BTECH-ECE', 'Bachelor of Technology in Electronics', 2, 'bachelor', 4, 160, 'active'),
('BTECH-MECH', 'Bachelor of Technology in Mechanical Engineering', 3, 'bachelor', 4, 160, 'active'),
('BTECH-CIVIL', 'Bachelor of Technology in Civil Engineering', 4, 'bachelor', 4, 160, 'active'),
('MBA', 'Master of Business Administration', 5, 'master', 2, 80, 'active'),
('BBA', 'Bachelor of Business Administration', 5, 'bachelor', 3, 120, 'active'),
('MSC-CS', 'Master of Science in Computer Science', 1, 'master', 2, 80, 'active'),
('PHD-CSE', 'PhD in Computer Science', 1, 'phd', 5, 0, 'active');

-- Insert Sample Courses
INSERT INTO courses (course_code, course_name, department_id, credits, semester, description, max_students, status) VALUES 
('CS101', 'Introduction to Programming', 1, 4, 1, 'Fundamentals of programming using C language', 60, 'active'),
('CS102', 'Data Structures', 1, 4, 2, 'Basic data structures and algorithms', 60, 'active'),
('CS201', 'Object Oriented Programming', 1, 4, 3, 'OOP concepts using Java/C++', 60, 'active'),
('CS202', 'Database Management Systems', 1, 4, 4, 'Database design and SQL', 60, 'active'),
('CS301', 'Operating Systems', 1, 4, 5, 'OS concepts and implementation', 60, 'active'),
('CS302', 'Computer Networks', 1, 4, 6, 'Network protocols and architecture', 60, 'active'),
('EC101', 'Digital Electronics', 2, 4, 1, 'Digital logic and circuit design', 60, 'active'),
('EC201', 'Signals and Systems', 2, 4, 3, 'Signal processing fundamentals', 60, 'active'),
('ME101', 'Engineering Mechanics', 3, 4, 1, 'Statics and dynamics', 60, 'active'),
('CE101', 'Engineering Drawing', 4, 3, 1, 'Technical drawing and CAD', 60, 'active'),
('BUS101', 'Principles of Management', 5, 3, 1, 'Management fundamentals', 60, 'active'),
('MATH101', 'Engineering Mathematics I', 6, 4, 1, 'Calculus and linear algebra', 60, 'active'),
('MATH102', 'Engineering Mathematics II', 6, 4, 2, 'Differential equations and transforms', 60, 'active'),
('PHY101', 'Engineering Physics', 6, 3, 1, 'Physics for engineers', 60, 'active'),
('CHEM101', 'Engineering Chemistry', 6, 3, 1, 'Chemistry for engineers', 60, 'active');

-- Insert Course Prerequisites
INSERT INTO course_prerequisites (course_id, prerequisite_course_id) VALUES 
(2, 1),  -- CS102 requires CS101
(3, 2),  -- CS201 requires CS102
(4, 3),  -- CS202 requires CS201
(5, 3),  -- CS301 requires CS201
(6, 5);  -- CS302 requires CS301

-- Log the database creation
INSERT INTO system_logs (user_id, action, description, ip_address) VALUES 
(1, 'DATABASE_INIT', 'University Management System database initialized', '127.0.0.1');
