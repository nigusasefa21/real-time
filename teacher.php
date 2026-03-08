<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
validateSession('teacher');

$database = new Database();
$db = $database->getConnection();

$teacher_id = $_SESSION['user_id'];

// Get teacher's quizzes
$query = "SELECT * FROM quizzes WHERE teacher_id = :teacher_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->execute();
$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get question bank
$question_query = "SELECT * FROM questions WHERE teacher_id = :teacher_id ORDER BY created_at DESC";
$question_stmt = $db->prepare($question_query);
$question_stmt->bindParam(':teacher_id', $teacher_id);
$question_stmt->execute();
$questions = $question_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Real-Time Quiz System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-chalkboard-teacher"></i> Teacher</h3>
            </div>
            <nav class="sidebar-nav">
                <a href="teacher.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="create_quiz.php" class="nav-item">
                    <i class="fas fa-plus-circle"></i>
                    <span>Create Quiz</span>
                </a>
                <a href="question_bank.php" class="nav-item">
                    <i class="fas fa-question-circle"></i>
                    <span>Question Bank</span>
                </a>
                <a href="active_sessions.php" class="nav-item">
                    <i class="fas fa-play-circle"></i>
                    <span>Active Sessions</span>
                </a>
                <a href="results.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Results</span>
                </a>
                <a href="logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </div>
        
        <div class="main-content">
            <div class="header">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h3><?php echo $_SESSION['full_name']; ?></h3>
                        <p><?php echo $_SESSION['department']; ?> - Teacher</p>
                    </div>
                </div>
                <div>
                    <button class="btn btn-primary" onclick="location.href='create_quiz.php'">
                        <i class="fas fa-plus"></i> Create New Quiz
                    </button>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-poll" style="color: var(--primary); font-size: 2.5rem;"></i>
                    <h3><?php echo count($quizzes); ?></h3>
                    <p>Total Quizzes</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-question-circle" style="color: var(--success); font-size: 2.5rem;"></i>
                    <h3><?php echo count($questions); ?></h3>
                    <p>Questions in Bank</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users" style="color: var(--warning); font-size: 2.5rem;"></i>
                    <h3>42</h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <h2 style="margin: 30px 0 20px 0;">Recent Quizzes</h2>
            <div class="quiz-grid">
                <?php foreach (array_slice($quizzes, 0, 3) as $quiz): ?>
                <div class="quiz-card">
                    <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($quiz['description'], 0, 100)) . '...'; ?></p>
                    <div style="margin: 20px 0;">
                        <p><strong>Code:</strong> <?php echo $quiz['quiz_code']; ?></p>
                        <p><strong>Duration:</strong> <?php echo $quiz['duration_minutes']; ?> minutes</p>
                        <p><strong>Status:</strong> 
                            <span style="color: <?php echo $quiz['is_active'] ? 'var(--success)' : 'var(--danger)'; ?>">
                                <?php echo $quiz['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </p>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-primary btn-sm" onclick="location.href='quiz_session.php?id=<?php echo $quiz['id']; ?>'">
                            <i class="fas fa-play"></i> Start
                        </button>
                        <button class="btn btn-success btn-sm" onclick="location.href='edit_quiz.php?id=<?php echo $quiz['id']; ?>'">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="all_quizzes.php" class="btn">
                    <i class="fas fa-list"></i> View All Quizzes
                </a>
            </div>
        </div>
    </div>
</body>
</html>