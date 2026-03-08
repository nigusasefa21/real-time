const WebSocket = require('ws');
const mysql = require('mysql2/promise');

// Create WebSocket server
const wss = new WebSocket.Server({ port: 8080 });

// Database connection
const dbConfig = {
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'realtime_quiz'
};

let dbConnection;

async function initDatabase() {
    try {
        dbConnection = await mysql.createConnection(dbConfig);
        console.log('Database connected');
    } catch (error) {
        console.error('Database connection failed:', error);
    }
}

// Store active connections
const clients = new Map();
const quizSessions = new Map();

wss.on('connection', (ws) => {
    console.log('New client connected');
    
    ws.on('message', async (message) => {
        try {
            const data = JSON.parse(message);
            await handleMessage(ws, data);
        } catch (error) {
            console.error('Error processing message:', error);
            ws.send(JSON.stringify({
                type: 'error',
                message: 'Invalid message format'
            }));
        }
    });
    
    ws.on('close', () => {
        console.log('Client disconnected');
        // Remove client from all sessions
        for (const [sessionId, session] of quizSessions.entries()) {
            if (session.teacher === ws) {
                delete quizSessions[sessionId];
                broadcastToSession(sessionId, {
                    type: 'quiz_ended',
                    message: 'Teacher disconnected'
                });
            } else if (session.students.has(ws)) {
                session.students.delete(ws);
                broadcastToSession(sessionId, {
                    type: 'student_left',
                    studentId: clients.get(ws)?.userId
                });
            }
        }
        clients.delete(ws);
    });
});

async function handleMessage(ws, data) {
    switch (data.type) {
        case 'login':
            await handleLogin(ws, data);
            break;
            
        case 'create_quiz':
            await handleCreateQuiz(ws, data);
            break;
            
        case 'join_quiz':
            await handleJoinQuiz(ws, data);
            break;
            
        case 'start_quiz':
            await handleStartQuiz(ws, data);
            break;
            
        case 'next_question':
            await handleNextQuestion(ws, data);
            break;
            
        case 'submit_answer':
            await handleSubmitAnswer(ws, data);
            break;
            
        case 'get_leaderboard':
            await handleGetLeaderboard(ws, data);
            break;
    }
}

async function handleLogin(ws, data) {
    clients.set(ws, {
        userId: data.userId,
        role: data.role,
        name: data.name
    });
    
    ws.send(JSON.stringify({
        type: 'login_success',
        message: `Logged in as ${data.role}`
    }));
}

async function handleCreateQuiz(ws, data) {
    const sessionCode = generateSessionCode();
    
    quizSessions.set(sessionCode, {
        teacher: ws,
        students: new Map(),
        quiz: data.quiz,
        status: 'waiting',
        currentQuestion: 0,
        scores: new Map()
    });
    
    ws.send(JSON.stringify({
        type: 'quiz_created',
        sessionCode: sessionCode,
        message: 'Quiz created successfully'
    }));
}

async function handleJoinQuiz(ws, data) {
    const session = quizSessions.get(data.session_code);
    
    if (!session) {
        ws.send(JSON.stringify({
            type: 'error',
            message: 'Invalid session code'
        }));
        return;
    }
    
    if (session.status !== 'waiting') {
        ws.send(JSON.stringify({
            type: 'error',
            message: 'Quiz already started'
        }));
        return;
    }
    
    const clientInfo = clients.get(ws);
    session.students.set(ws, {
        userId: data.student_id,
        name: data.student_name,
        score: 0
    });
    
    // Notify teacher
    session.teacher.send(JSON.stringify({
        type: 'student_joined',
        studentId: data.student_id,
        studentName: data.student_name,
        totalStudents: session.students.size
    }));
    
    // Welcome student
    ws.send(JSON.stringify({
        type: 'join_success',
        sessionCode: data.session_code,
        quizTitle: session.quiz.title,
        message: 'Joined quiz successfully. Waiting for teacher to start...'
    }));
}

async function handleStartQuiz(ws, data) {
    const session = quizSessions.get(data.session_code);
    
    if (!session || session.teacher !== ws) {
        ws.send(JSON.stringify({
            type: 'error',
            message: 'Unauthorized'
        }));
        return;
    }
    
    session.status = 'active';
    
    // Start first question
    await handleNextQuestion(ws, {
        session_code: data.session_code,
        question_index: 0
    });
    
    // Notify all students
    broadcastToSession(data.session_code, {
        type: 'quiz_started',
        quiz: session.quiz,
        message: 'Quiz started!'
    });
}

async function handleNextQuestion(ws, data) {
    const session = quizSessions.get(data.session_code);
    
    if (!session || session.teacher !== ws) {
        return;
    }
    
    const question = session.quiz.questions[data.question_index];
    if (!question) {
        // Quiz ended
        session.status = 'ended';
        broadcastToSession(data.session_code, {
            type: 'quiz_ended',
            results: await calculateResults(data.session_code)
        });
        return;
    }
    
    session.currentQuestion = data.question_index;
    
    // Broadcast question to all students
    broadcastToSession(data.session_code, {
        type: 'question_active',
        question: question,
        index: data.question_index + 1,
        total: session.quiz.questions.length,
        timeLimit: 30
    });
    
    // Start timer
    let timeLeft = 30;
    const timer = setInterval(() => {
        timeLeft--;
        broadcastToSession(data.session_code, {
            type: 'timer_update',
            timeLeft: timeLeft
        });
        
        if (timeLeft <= 0) {
            clearInterval(timer);
            // Auto proceed to next question
            handleNextQuestion(ws, {
                session_code: data.session_code,
                question_index: data.question_index + 1
            });
        }
    }, 1000);
    
    // Store timer reference
    session.timer = timer;
}

async function handleSubmitAnswer(ws, data) {
    const session = findSessionByStudent(ws);
    if (!session) return;
    
    const student = session.students.get(ws);
    if (!student) return;
    
    // Calculate score
    const isCorrect = data.is_correct;
    const points = isCorrect ? 10 : 0;
    
    // Update student score
    student.score += points;
    session.scores.set(student.userId, student.score);
    
    // Save to database
    try {
        await dbConnection.execute(
            'INSERT INTO student_answers (participant_id, question_id, option_id, is_correct, points_earned) VALUES (?, ?, ?, ?, ?)',
            [data.participant_id, data.question_id, data.option_id, isCorrect, points]
        );
        
        await dbConnection.execute(
            'UPDATE quiz_participants SET score = score + ? WHERE id = ?',
            [points, data.participant_id]
        );
    } catch (error) {
        console.error('Error saving answer:', error);
    }
    
    // Broadcast updated leaderboard
    broadcastLeaderboard(session);
}

async function broadcastLeaderboard(session) {
    const leaderboard = Array.from(session.students.values())
        .sort((a, b) => b.score - a.score)
        .map((student, index) => ({
            rank: index + 1,
            name: student.name,
            score: student.score
        }));
    
    broadcastToSession(session[Symbol.for('code')], {
        type: 'leaderboard_update',
        leaderboard: leaderboard
    });
}

function broadcastToSession(sessionCode, message) {
    const session = quizSessions.get(sessionCode);
    if (!session) return;
    
    // Send to teacher
    session.teacher.send(JSON.stringify(message));
    
    // Send to all students
    session.students.forEach((student, ws) => {
        ws.send(JSON.stringify(message));
    });
}

function findSessionByStudent(ws) {
    for (const [code, session] of quizSessions.entries()) {
        if (session.students.has(ws)) {
            session[Symbol.for('code')] = code;
            return session;
        }
    }
    return null;
}

function generateSessionCode() {
    return Math.random().toString(36).substr(2, 6).toUpperCase();
}

async function calculateResults(sessionCode) {
    const session = quizSessions.get(sessionCode);
    if (!session) return null;
    
    const results = [];
    session.students.forEach((student) => {
        results.push({
            studentId: student.userId,
            name: student.name,
            score: student.score,
            total: session.quiz.questions.length * 10,
            percentage: Math.round((student.score / (session.quiz.questions.length * 10)) * 100)
        });
    });
    
    return results.sort((a, b) => b.score - a.score);
}

// Initialize server
initDatabase().then(() => {
    console.log('WebSocket server running on port 8080');
});