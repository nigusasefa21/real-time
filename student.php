<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: index.php');
    exit();
}

// Connect to database
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $student_id = $_SESSION['user_id'];
    
    // Get available quizzes
    $query = "SELECT q.*, u.full_name as teacher_name 
              FROM quizzes q 
              JOIN users u ON q.teacher_id = u.id 
              WHERE q.is_active = 1 
              ORDER BY q.created_at DESC 
              LIMIT 6";
    $stmt = $db->query($query);
    $available_quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get student's quiz history
    $history_query = "SELECT q.title, qp.score, qp.completed, qp.joined_at 
                     FROM quiz_participants qp 
                     JOIN quiz_sessions qs ON qp.session_id = qs.id 
                     JOIN quizzes q ON qs.quiz_id = q.id 
                     WHERE qp.student_id = :student_id 
                     ORDER BY qp.joined_at DESC 
                     LIMIT 5";
    $history_stmt = $db->prepare($history_query);
    $history_stmt->bindParam(':student_id', $student_id);
    $history_stmt->execute();
    $quiz_history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Real-Time Quiz System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f5f7fb;
            min-height: 100vh;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: #1e293b;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            color: #667eea;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            gap: 15px;
            border-left: 4px solid transparent;
        }
        
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #667eea;
        }
        
        .nav-item.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #667eea;
        }
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 30px;
        }
        
        .header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .user-details h3 {
            margin-bottom: 5px;
            color: #1e293b;
        }
        
        .user-details p {
            color: #64748b;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            text-align: center;
            border-top: 4px solid #667eea;
        }
        
        .stat-card i {
            font-size: 2.5rem;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .stat-card h3 {
            font-size: 2.5rem;
            margin: 15px 0 10px;
            color: #1e293b;
        }
        
        .stat-card p {
            color: #64748b;
            font-size: 1.1rem;
        }
        
        .section-title {
            margin: 40px 0 25px 0;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .quiz-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .quiz-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 5px solid #667eea;
        }
        
        .quiz-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        
        .quiz-card h4 {
            color: #1e293b;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .quiz-card p {
            color: #64748b;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .quiz-meta {
            display: flex;
            justify-content: space-between;
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 20px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .history-table {
            width: 100%;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .history-table th {
            background: #f8fafc;
            padding: 20px;
            text-align: left;
            font-weight: 600;
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .history-table td {
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
            color: #64748b;
        }
        
        .history-table tr:hover {
            background: #f8fafc;
        }
        
        .score-badge {
            background: #d1fae5;
            color: #065f46;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h3 span,
            .nav-item span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quiz-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-brain"></i> <span>Real-Time Quiz</span></h3>
                <small>Student Portal</small>
            </div>
            <nav class="sidebar-nav">
                <a href="student.php" class="nav-item active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="join_quiz.php" class="nav-item">
                    <i class="fas fa-key"></i>
                    <span>Join Quiz</span>
                </a>
                <a href="my_results.php" class="nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>My Results</span>
                </a>
                <a href="leaderboard.php" class="nav-item">
                    <i class="fas fa-trophy"></i>
                    <span>Leaderboard</span>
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
                    <div class="user-details">
                        <h3><?php echo htmlspecialchars($_SESSION['full_name']); ?></h3>
                        <p>
                            <?php 
                            echo htmlspecialchars($_SESSION['reg_number'] ?? 'N/A'); 
                            echo ' - Year ' . ($_SESSION['year'] ?? 'N/A');
                            echo ', Section ' . ($_SESSION['section'] ?? 'N/A');
                            ?>
                        </p>
                    </div>
                </div>
                <div>
                    <a href="join_quiz.php" class="btn btn-primary">
                        <i class="fas fa-key"></i> Join Quiz
                    </a>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error" style="margin-bottom: 30px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-gamepad"></i>
                    <h3><?php echo count($available_quizzes); ?></h3>
                    <p>Available Quizzes</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-history"></i>
                    <h3><?php echo count($quiz_history); ?></h3>
                    <p>Quizzes Taken</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-star"></i>
                    <h3>
                        <?php 
                        $total_score = 0;
                        foreach ($quiz_history as $attempt) {
                            $total_score += $attempt['score'];
                        }
                        echo count($quiz_history) > 0 ? round($total_score / count($quiz_history)) : 0;
                        ?>
                    </h3>
                    <p>Average Score</p>
                </div>
            </div>
            
            <h2 class="section-title">
                <i class="fas fa-list-alt"></i> Available Quizzes
            </h2>
            
            <?php if (count($available_quizzes) > 0): ?>
                <div class="quiz-grid">
                    <?php foreach ($available_quizzes as $quiz): ?>
                    <div class="quiz-card">
                        <h4><?php echo htmlspecialchars($quiz['title']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($quiz['description'] ?? 'No description', 0, 100)) . '...'; ?></p>
                        
                        <div class="quiz-meta">
                            <span><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($quiz['teacher_name']); ?></span>
                            <span><i class="fas fa-clock"></i> <?php echo $quiz['duration_minutes']; ?> min</span>
                        </div>
                        
                        <a href="join_quiz.php?code=<?php echo $quiz['quiz_code']; ?>" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Join Quiz
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="quiz-card" style="text-align: center; padding: 50px;">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                    <h4 style="color: #64748b;">No Available Quizzes</h4>
                    <p>There are no active quizzes at the moment. Please check back later.</p>
                </div>
            <?php endif; ?>
            
            <h2 class="section-title">
                <i class="fas fa-history"></i> Recent Attempts
            </h2>
            
            <?php if (count($quiz_history) > 0): ?>
                <div class="history-table">
                    <table style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Quiz Title</th>
                                <th>Score</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quiz_history as $attempt): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($attempt['title']); ?></td>
                                <td>
                                    <span class="score-badge">
                                        <?php echo $attempt['score']; ?> pts
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $attempt['completed'] ? 'status-completed' : 'status-pending'; ?>">
                                        <?php echo $attempt['completed'] ? 'Completed' : 'In Progress'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($attempt['joined_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="quiz-card" style="text-align: center; padding: 50px;">
                    <i class="fas fa-history" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                    <h4 style="color: #64748b;">No Quiz History</h4>
                    <p>You haven't taken any quizzes yet. Join a quiz to get started!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Real-time notification for new quizzes
            function checkForNewQuizzes() {
                fetch('api/check_new_quizzes.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.has_new_quizzes) {
                            showNotification('New quiz available! Refresh to see it.', 'info');
                        }
                    });
            }
            
            // Check every 30 seconds
            setInterval(checkForNewQuizzes, 30000);
            
            function showNotification(message, type) {
                // Create notification element
                const notification = document.createElement('div');
                notification.className = `notification notification-${type}`;
                notification.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                `;
                
                // Add to body
                document.body.appendChild(notification);
                
                // Position notification
                notification.style.position = 'fixed';
                notification.style.top = '20px';
                notification.style.right = '20px';
                notification.style.padding = '15px 20px';
                notification.style.borderRadius = '10px';
                notification.style.color = 'white';
                notification.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
                notification.style.zIndex = '1000';
                notification.style.display = 'flex';
                notification.style.alignItems = 'center';
                notification.style.gap = '10px';
                notification.style.animation = 'slideInRight 0.3s ease';
                
                if (type === 'success') {
                    notification.style.background = '#10b981';
                } else if (type === 'error') {
                    notification.style.background = '#ef4444';
                } else {
                    notification.style.background = '#3b82f6';
                }
                
                // Remove after 5 seconds
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }, 5000);
            }
            
            // Add CSS animations
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>