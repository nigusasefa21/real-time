<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        case 'get_questions':
            if ($method === 'GET') {
                $teacher_id = $_GET['teacher_id'] ?? null;
                $category = $_GET['category'] ?? null;
                $difficulty = $_GET['difficulty'] ?? null;
                
                $query = "SELECT q.*, 
                         GROUP_CONCAT(CONCAT(o.option_letter, ': ', o.option_text) SEPARATOR '|') as options,
                         GROUP_CONCAT(o.is_correct SEPARATOR '|') as correct_options
                         FROM questions q
                         LEFT JOIN question_options o ON q.id = o.question_id";
                
                $conditions = [];
                $params = [];
                
                if ($teacher_id) {
                    $conditions[] = "q.teacher_id = :teacher_id";
                    $params[':teacher_id'] = $teacher_id;
                }
                
                if ($category) {
                    $conditions[] = "q.category = :category";
                    $params[':category'] = $category;
                }
                
                if ($difficulty) {
                    $conditions[] = "q.difficulty = :difficulty";
                    $params[':difficulty'] = $difficulty;
                }
                
                if (count($conditions) > 0) {
                    $query .= " WHERE " . implode(" AND ", $conditions);
                }
                
                $query .= " GROUP BY q.id ORDER BY q.created_at DESC";
                
                $stmt = $db->prepare($query);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                $stmt->execute();
                
                $questions = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $options = explode('|', $row['options']);
                    $corrects = explode('|', $row['correct_options']);
                    
                    $formattedOptions = [];
                    foreach ($options as $index => $option) {
                        list($letter, $text) = explode(': ', $option, 2);
                        $formattedOptions[] = [
                            'letter' => $letter,
                            'text' => $text,
                            'is_correct' => (bool)$corrects[$index]
                        ];
                    }
                    
                    $questions[] = [
                        'id' => $row['id'],
                        'question_text' => $row['question_text'],
                        'category' => $row['category'],
                        'difficulty' => $row['difficulty'],
                        'points' => $row['points'],
                        'options' => $formattedOptions,
                        'explanation' => $row['explanation']
                    ];
                }
                
                echo json_encode([
                    'success' => true,
                    'questions' => $questions,
                    'count' => count($questions)
                ]);
            }
            break;
            
        case 'create_quiz':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                // Validate data
                if (!isset($data['title'], $data['teacher_id'], $data['questions'])) {
                    throw new Exception('Missing required fields');
                }
                
                $db->beginTransaction();
                
                // Create quiz
                $quiz_code = generateQuizCode();
                $quiz_query = "INSERT INTO quizzes (title, description, category, teacher_id, 
                              duration_minutes, total_points, quiz_code, start_time, is_active) 
                              VALUES (:title, :description, :category, :teacher_id, 
                              :duration, :total_points, :quiz_code, :start_time, :is_active)";
                
                $quiz_stmt = $db->prepare($quiz_query);
                $quiz_stmt->execute([
                    ':title' => $data['title'],
                    ':description' => $data['description'] ?? '',
                    ':category' => $data['category'] ?? 'general',
                    ':teacher_id' => $data['teacher_id'],
                    ':duration' => $data['duration'] ?? 30,
                    ':total_points' => $data['total_points'] ?? 100,
                    ':quiz_code' => $quiz_code,
                    ':start_time' => $data['start_time'] ?? date('Y-m-d H:i:s'),
                    ':is_active' => $data['is_active'] ?? true
                ]);
                
                $quiz_id = $db->lastInsertId();
                
                // Add questions to quiz
                foreach ($data['questions'] as $index => $question_id) {
                    $qq_query = "INSERT INTO quiz_questions (quiz_id, question_id, question_order) 
                                 VALUES (:quiz_id, :question_id, :order)";
                    $qq_stmt = $db->prepare($qq_query);
                    $qq_stmt->execute([
                        ':quiz_id' => $quiz_id,
                        ':question_id' => $question_id,
                        ':order' => $index + 1
                    ]);
                }
                
                // Create quiz session
                $session_code = generateQuizCode();
                $session_query = "INSERT INTO quiz_sessions (quiz_id, session_code, status) 
                                  VALUES (:quiz_id, :session_code, 'waiting')";
                $session_stmt = $db->prepare($session_query);
                $session_stmt->execute([
                    ':quiz_id' => $quiz_id,
                    ':session_code' => $session_code
                ]);
                
                $db->commit();
                
                echo json_encode([
                    'success' => true,
                    'quiz_id' => $quiz_id,
                    'quiz_code' => $quiz_code,
                    'session_code' => $session_code,
                    'message' => 'Quiz created successfully'
                ]);
            }
            break;
            
        case 'join_quiz':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                // Find active session with given code
                $query = "SELECT s.*, q.title 
                         FROM quiz_sessions s 
                         JOIN quizzes q ON s.quiz_id = q.id 
                         WHERE s.session_code = :code 
                         AND s.status IN ('waiting', 'active')";
                
                $stmt = $db->prepare($query);
                $stmt->execute([':code' => $data['session_code']]);
                $session = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$session) {
                    throw new Exception('Invalid session code or session not active');
                }
                
                // Check if student already joined
                $check_query = "SELECT id FROM quiz_participants 
                               WHERE session_id = :session_id AND student_id = :student_id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->execute([
                    ':session_id' => $session['id'],
                    ':student_id' => $data['student_id']
                ]);
                
                if ($check_stmt->rowCount() === 0) {
                    // Add participant
                    $participant_query = "INSERT INTO quiz_participants (session_id, student_id, joined_at) 
                                         VALUES (:session_id, :student_id, NOW())";
                    $participant_stmt = $db->prepare($participant_query);
                    $participant_stmt->execute([
                        ':session_id' => $session['id'],
                        ':student_id' => $data['student_id']
                    ]);
                }
                
                // Get quiz questions
                $questions_query = "SELECT q.* 
                                   FROM quiz_questions qq 
                                   JOIN questions q ON qq.question_id = q.id 
                                   WHERE qq.quiz_id = :quiz_id 
                                   ORDER BY qq.question_order";
                
                $questions_stmt = $db->prepare($questions_query);
                $questions_stmt->execute([':quiz_id' => $session['quiz_id']]);
                $questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get question options
                foreach ($questions as &$question) {
                    $options_query = "SELECT * FROM question_options 
                                     WHERE question_id = :question_id 
                                     ORDER BY option_letter";
                    $options_stmt = $db->prepare($options_query);
                    $options_stmt->execute([':question_id' => $question['id']]);
                    $question['options'] = $options_stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode([
                    'success' => true,
                    'session' => $session,
                    'questions' => $questions,
                    'participant_id' => $db->lastInsertId()
                ]);
            }
            break;
            
        case 'submit_answer':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                // Check if answer already exists
                $check_query = "SELECT id FROM student_answers 
                               WHERE participant_id = :participant_id 
                               AND question_id = :question_id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->execute([
                    ':participant_id' => $data['participant_id'],
                    ':question_id' => $data['question_id']
                ]);
                
                if ($check_stmt->rowCount() > 0) {
                    // Update existing answer
                    $query = "UPDATE student_answers 
                             SET answer_text = :answer_text, 
                                 option_id = :option_id,
                                 answered_at = NOW() 
                             WHERE participant_id = :participant_id 
                             AND question_id = :question_id";
                } else {
                    // Insert new answer
                    $query = "INSERT INTO student_answers 
                             (participant_id, question_id, answer_text, option_id, answered_at) 
                             VALUES (:participant_id, :question_id, :answer_text, :option_id, NOW())";
                }
                
                $stmt = $db->prepare($query);
                $stmt->execute([
                    ':participant_id' => $data['participant_id'],
                    ':question_id' => $data['question_id'],
                    ':answer_text' => $data['answer_text'] ?? null,
                    ':option_id' => $data['option_id'] ?? null
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Answer submitted successfully'
                ]);
            }
            break;
            
        case 'get_leaderboard':
            if ($method === 'GET') {
                $session_id = $_GET['session_id'];
                
                $query = "SELECT u.full_name, u.username, qp.score, 
                         RANK() OVER (ORDER BY qp.score DESC) as rank
                         FROM quiz_participants qp 
                         JOIN users u ON qp.student_id = u.id 
                         WHERE qp.session_id = :session_id 
                         ORDER BY qp.score DESC";
                
                $stmt = $db->prepare($query);
                $stmt->execute([':session_id' => $session_id]);
                $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'leaderboard' => $leaderboard
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'error' => 'Invalid action'
            ]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>