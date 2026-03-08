<?php
function redirectToDashboard() {
    if (isset($_SESSION['role'])) {
        switch ($_SESSION['role']) {
            case 'admin':
                header('Location: admin.php');
                exit();
            case 'teacher':
                header('Location: teacher.php');
                exit();
            case 'student':
                header('Location: student.php');
                exit();
            default:
                header('Location: index.php');
                exit();
        }
    }
}

function getActiveQuizzes() {
    global $db;
    $query = "SELECT q.*, u.full_name as teacher_name 
              FROM quizzes q 
              JOIN users u ON q.teacher_id = u.id 
              WHERE q.is_active = 1 
              AND (q.end_time IS NULL OR q.end_time > NOW())
              ORDER BY q.created_at DESC";
    return $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalStudents() {
    global $db;
    $query = "SELECT COUNT(*) as count FROM users WHERE role = 'student'";
    $result = $db->query($query)->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getTotalTeachers() {
    global $db;
    $query = "SELECT COUNT(*) as count FROM users WHERE role = 'teacher'";
    $result = $db->query($query)->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getTotalQuizzes() {
    global $db;
    $query = "SELECT COUNT(*) as count FROM quizzes";
    $result = $db->query($query)->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getTotalQuestions() {
    global $db;
    $query = "SELECT COUNT(*) as count FROM questions";
    $result = $db->query($query)->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function generateQuizCode() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

function validateSession($requiredRole = null) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit();
    }
    
    if ($requiredRole && $_SESSION['role'] != $requiredRole) {
        header('Location: index.php');
        exit();
    }
    
    return true;
}

function showError($message) {
    echo '<div class="alert alert-error">';
    echo '<i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($message);
    echo '</div>';
}

function showSuccess($message) {
    echo '<div class="alert alert-success">';
    echo '<i class="fas fa-check-circle"></i> ' . htmlspecialchars($message);
    echo '</div>';
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>