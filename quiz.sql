-- Create Database
CREATE DATABASE IF NOT EXISTS realtime_quiz;
USE realtime_quiz;

-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    department VARCHAR(50),
    reg_number VARCHAR(20),
    year_of_study INT,
    section CHAR(1),
    avatar VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Departments Table
CREATE TABLE departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(10) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT
);

-- Questions Table
CREATE TABLE questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question_text TEXT NOT NULL,
    question_type ENUM('mcq', 'true_false', 'short_answer') DEFAULT 'mcq',
    category VARCHAR(50),
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    points INT DEFAULT 10,
    teacher_id INT,
    explanation TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Question Options Table
CREATE TABLE question_options (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    option_letter CHAR(1),
    is_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- Quizzes Table
CREATE TABLE quizzes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    teacher_id INT NOT NULL,
    duration_minutes INT DEFAULT 30,
    total_points INT DEFAULT 100,
    is_active BOOLEAN DEFAULT TRUE,
    quiz_code VARCHAR(10) UNIQUE,
    start_time DATETIME,
    end_time DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Quiz Questions Mapping
CREATE TABLE quiz_questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id INT NOT NULL,
    question_id INT NOT NULL,
    question_order INT,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- Quiz Sessions Table
CREATE TABLE quiz_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id INT NOT NULL,
    session_code VARCHAR(10) UNIQUE NOT NULL,
    status ENUM('waiting', 'active', 'paused', 'ended') DEFAULT 'waiting',
    current_question INT DEFAULT 0,
    start_time DATETIME,
    end_time DATETIME,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

-- Quiz Participants Table
CREATE TABLE quiz_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id INT NOT NULL,
    student_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    score INT DEFAULT 0,
    completed BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (session_id) REFERENCES quiz_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Student Answers Table
CREATE TABLE student_answers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    participant_id INT NOT NULL,
    question_id INT NOT NULL,
    answer_text TEXT,
    option_id INT,
    is_correct BOOLEAN,
    points_earned INT DEFAULT 0,
    answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (participant_id) REFERENCES quiz_participants(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    FOREIGN KEY (option_id) REFERENCES question_options(id) ON DELETE SET NULL
);

-- Insert Sample Data
INSERT INTO departments (code, name, description) VALUES
('CS', 'Computer Science', 'Department of Computer Science'),
('IT', 'Information Technology', 'Department of Information Technology'),
('SE', 'Software Engineering', 'Department of Software Engineering');

-- Insert Admin User (password: admin123)
INSERT INTO users (username, password, email, full_name, role, department) VALUES
('admin', '$2y$10$YourHashedPasswordHere', 'admin@university.edu', 'System Administrator', 'admin', 'CS');

-- Insert Sample Teachers (password: teacher123)
INSERT INTO users (username, password, email, full_name, role, department) VALUES
('teacher1', '$2y$10$YourHashedPasswordHere', 'teacher1@university.edu', 'Dr. John Smith', 'teacher', 'CS'),
('teacher2', '$2y$10$YourHashedPasswordHere', 'teacher2@university.edu', 'Prof. Jane Doe', 'teacher', 'IT');

-- Insert Sample Students (password: student123)
INSERT INTO users (username, password, email, full_name, role, department, reg_number, year_of_study, section) VALUES
('student1', '$2y$10$YourHashedPasswordHere', 'student1@university.edu', 'Alice Johnson', 'student', 'CS', 'CS/2023/001', 3, 'A'),
('student2', '$2y$10$YourHashedPasswordHere', 'student2@university.edu', 'Bob Williams', 'student', 'CS', 'CS/2023/002', 3, 'A'),
('student3', '$2y$10$YourHashedPasswordHere', 'student3@university.edu', 'Charlie Brown', 'student', 'IT', 'IT/2023/001', 2, 'B');

-- Insert Sample Questions
INSERT INTO questions (question_text, category, difficulty, points, teacher_id, explanation) VALUES
('What does HTML stand for?', 'web', 'easy', 10, 2, 'Hyper Text Markup Language'),
('Which protocol is used for secure web browsing?', 'networking', 'medium', 10, 2, 'HTTPS uses SSL/TLS for security'),
('What is the time complexity of binary search?', 'algorithms', 'medium', 15, 2, 'Binary search divides search space in half each time');

-- Insert Question Options
INSERT INTO question_options (question_id, option_text, option_letter, is_correct) VALUES
(1, 'Hyper Text Markup Language', 'A', 1),
(1, 'High Text Machine Language', 'B', 0),
(1, 'Hyper Transfer Markup Language', 'C', 0),
(1, 'High Tech Modern Language', 'D', 0),
(2, 'HTTP', 'A', 0),
(2, 'FTP', 'B', 0),
(2, 'HTTPS', 'C', 1),
(2, 'SMTP', 'D', 0),
(3, 'O(1)', 'A', 0),
(3, 'O(n)', 'B', 0),
(3, 'O(log n)', 'C', 1),
(3, 'O(n²)', 'D', 0);