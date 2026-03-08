<?php
// setup_database.php
// Run this script once to set up the database

// Database configuration
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "realtime_quiz";

try {
    // Connect to MySQL server
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");
    
    // Create tables
    $sql = "
    -- Create Users Table
    CREATE TABLE IF NOT EXISTS `users` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `username` VARCHAR(50) UNIQUE NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `full_name` VARCHAR(100) NOT NULL,
        `role` ENUM('admin', 'teacher', 'student') NOT NULL,
        `department` VARCHAR(50),
        `reg_number` VARCHAR(20),
        `year_of_study` INT,
        `section` CHAR(1),
        `avatar` VARCHAR(255),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );
    
    -- Create Questions Table
    CREATE TABLE IF NOT EXISTS `questions` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `question_text` TEXT NOT NULL,
        `question_type` ENUM('mcq', 'true_false', 'short_answer') DEFAULT 'mcq',
        `category` VARCHAR(50),
        `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
        `points` INT DEFAULT 10,
        `teacher_id` INT,
        `explanation` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    -- Create Question Options Table
    CREATE TABLE IF NOT EXISTS `question_options` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `question_id` INT NOT NULL,
        `option_text` TEXT NOT NULL,
        `option_letter` CHAR(1),
        `is_correct` BOOLEAN DEFAULT FALSE,
        FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
    );
    
    -- Create Quizzes Table
    CREATE TABLE IF NOT EXISTS `quizzes` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `title` VARCHAR(200) NOT NULL,
        `description` TEXT,
        `category` VARCHAR(50),
        `teacher_id` INT NOT NULL,
        `duration_minutes` INT DEFAULT 30,
        `total_points` INT DEFAULT 100,
        `is_active` BOOLEAN DEFAULT TRUE,
        `quiz_code` VARCHAR(10) UNIQUE,
        `start_time` DATETIME,
        `end_time` DATETIME,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    );
    
    -- Create Quiz Questions Table
    CREATE TABLE IF NOT EXISTS `quiz_questions` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `quiz_id` INT NOT NULL,
        `question_id` INT NOT NULL,
        `question_order` INT,
        FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
    );
    
    -- Create Quiz Sessions Table
    CREATE TABLE IF NOT EXISTS `quiz_sessions` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `quiz_id` INT NOT NULL,
        `session_code` VARCHAR(10) UNIQUE NOT NULL,
        `status` ENUM('waiting', 'active', 'paused', 'ended') DEFAULT 'waiting',
        `current_question` INT DEFAULT 0,
        `start_time` DATETIME,
        `end_time` DATETIME,
        FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
    );
    
    -- Create Quiz Participants Table
    CREATE TABLE IF NOT EXISTS `quiz_participants` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `session_id` INT NOT NULL,
        `student_id` INT NOT NULL,
        `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `score` INT DEFAULT 0,
        `completed` BOOLEAN DEFAULT FALSE,
        FOREIGN KEY (`session_id`) REFERENCES `quiz_sessions`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    );
    
    -- Create Student Answers Table
    CREATE TABLE IF NOT EXISTS `student_answers` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `participant_id` INT NOT NULL,
        `question_id` INT NOT NULL,
        `answer_text` TEXT,
        `option_id` INT,
        `is_correct` BOOLEAN,
        `points_earned` INT DEFAULT 0,
        `answered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`participant_id`) REFERENCES `quiz_participants`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
    );
    ";
    
    $pdo->exec($sql);
    
    // Insert demo data
    $demoData = "
    -- Insert demo admin (password: admin123)
    INSERT IGNORE INTO `users` (`username`, `password`, `email`, `full_name`, `role`, `department`) VALUES
    ('admin', 'admin123', 'admin@university.edu', 'System Administrator', 'admin', 'Computer Science');
    
    -- Insert demo teachers (password: teacher123)
    INSERT IGNORE INTO `users` (`username`, `password`, `email`, `full_name`, `role`, `department`) VALUES
    ('teacher1', 'teacher123', 'teacher1@university.edu', 'Dr. John Smith', 'teacher', 'Computer Science'),
    ('teacher2', 'teacher123', 'teacher2@university.edu', 'Prof. Jane Doe', 'teacher', 'Information Technology');
    
    -- Insert demo students (password: student123)
    INSERT IGNORE INTO `users` (`username`, `password`, `email`, `full_name`, `role`, `department`, `reg_number`, `year_of_study`, `section`) VALUES
    ('student1', 'student123', 'student1@university.edu', 'Alice Johnson', 'student', 'Computer Science', 'CS/2023/001', 3, 'A'),
    ('student2', 'student123', 'student2@university.edu', 'Bob Williams', 'student', 'Computer Science', 'CS/2023/002', 3, 'A'),
    ('student3', 'student123', 'student3@university.edu', 'Charlie Brown', 'student', 'Information Technology', 'IT/2023/001', 2, 'B');
    
    -- Insert demo questions
    INSERT IGNORE INTO `questions` (`question_text`, `category`, `difficulty`, `points`, `teacher_id`, `explanation`) VALUES
    ('What does HTML stand for?', 'web', 'easy', 10, 2, 'Hyper Text Markup Language'),
    ('Which protocol is used for secure web browsing?', 'networking', 'medium', 10, 2, 'HTTPS uses SSL/TLS for security'),
    ('What is the time complexity of binary search?', 'algorithms', 'medium', 15, 2, 'Binary search divides search space in half each time');
    
    -- Insert question options
    INSERT IGNORE INTO `question_options` (`question_id`, `option_text`, `option_letter`, `is_correct`) VALUES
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
    
    -- Insert demo quiz
    INSERT IGNORE INTO `quizzes` (`title`, `description`, `category`, `teacher_id`, `duration_minutes`, `quiz_code`, `is_active`) VALUES
    ('Computer Science Fundamentals', 'Basic computer science concepts quiz', 'general', 2, 30, 'CS101', 1),
    ('Web Development Quiz', 'Test your web development knowledge', 'web', 2, 45, 'WEB202', 1);
    ";
    
    $pdo->exec($demoData);
    
    echo "<h1>Database Setup Complete!</h1>";
    echo "<p>Database '$dbname' has been created and populated with demo data.</p>";
    echo "<h3>Demo Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin / admin123</li>";
    echo "<li><strong>Teacher:</strong> teacher1 / teacher123</li>";
    echo "<li><strong>Student:</strong> student1 / student123</li>";
    echo "</ul>";
    echo "<p><a href='index.php'>Go to Login Page</a></p>";
    
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>