class RealTimeQuiz {
    constructor() {
        this.socket = null;
        this.currentQuiz = null;
        this.currentQuestionIndex = 0;
        this.timerInterval = null;
        this.timeLeft = 0;
        this.participantId = null;
    }

    // Initialize WebSocket connection
    initSocket() {
        this.socket = new WebSocket('ws://localhost:8080'); // Replace with your WebSocket server
        
        this.socket.onopen = () => {
            console.log('Connected to WebSocket server');
            this.showNotification('Connected to quiz server', 'success');
        };

        this.socket.onmessage = (event) => {
            const data = JSON.parse(event.data);
            this.handleSocketMessage(data);
        };

        this.socket.onclose = () => {
            console.log('Disconnected from WebSocket server');
            this.showNotification('Disconnected. Reconnecting...', 'warning');
            // Attempt to reconnect after 5 seconds
            setTimeout(() => this.initSocket(), 5000);
        };

        this.socket.onerror = (error) => {
            console.error('WebSocket error:', error);
            this.showNotification('Connection error', 'error');
        };
    }

    // Handle incoming WebSocket messages
    handleSocketMessage(data) {
        switch (data.type) {
            case 'quiz_started':
                this.onQuizStarted(data.quiz);
                break;
                
            case 'question_active':
                this.displayQuestion(data.question, data.index, data.total);
                break;
                
            case 'timer_update':
                this.updateTimer(data.timeLeft);
                break;
                
            case 'answer_submitted':
                this.onAnswerSubmitted(data);
                break;
                
            case 'leaderboard_update':
                this.updateLeaderboard(data.leaderboard);
                break;
                
            case 'quiz_ended':
                this.onQuizEnded(data.results);
                break;
        }
    }

    // Start a new quiz
    startQuiz(quizId) {
        fetch(`/api/quiz_api.php?action=start_quiz&quiz_id=${quizId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.currentQuiz = data.quiz;
                    this.showNotification('Quiz started!', 'success');
                    
                    // Send WebSocket message
                    this.socket.send(JSON.stringify({
                        type: 'quiz_start',
                        quiz_id: quizId,
                        session_code: data.session_code
                    }));
                }
            })
            .catch(error => {
                console.error('Error starting quiz:', error);
                this.showNotification('Failed to start quiz', 'error');
            });
    }

    // Join a quiz session
    joinQuiz(sessionCode, studentId) {
        fetch('/api/quiz_api.php?action=join_quiz', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                session_code: sessionCode,
                student_id: studentId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.currentQuiz = data.session;
                this.participantId = data.participant_id;
                this.showNotification('Joined quiz successfully!', 'success');
                
                // Send WebSocket message
                this.socket.send(JSON.stringify({
                    type: 'join_quiz',
                    session_code: sessionCode,
                    student_id: studentId,
                    participant_id: this.participantId
                }));
            }
        })
        .catch(error => {
            console.error('Error joining quiz:', error);
            this.showNotification('Failed to join quiz', 'error');
        });
    }

    // Submit an answer
    submitAnswer(questionId, selectedOption, isCorrect) {
        const answerData = {
            participant_id: this.participantId,
            question_id: questionId,
            option_id: selectedOption.id,
            answer_text: selectedOption.text,
            is_correct: isCorrect
        };

        // Send via WebSocket for real-time updates
        this.socket.send(JSON.stringify({
            type: 'submit_answer',
            ...answerData
        }));

        // Also save to database via API
        fetch('/api/quiz_api.php?action=submit_answer', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(answerData)
        });
    }

    // Display a question
    displayQuestion(question, index, total) {
        const questionContainer = document.getElementById('question-container');
        if (!questionContainer) return;

        questionContainer.innerHTML = `
            <div class="question-box">
                <div class="question-header">
                    <span class="question-number">Question ${index + 1} of ${total}</span>
                    <span class="question-points">${question.points} points</span>
                </div>
                
                <h2 class="question-text">${question.question_text}</h2>
                
                <div class="timer" id="timer">30</div>
                
                <div class="options-grid">
                    ${question.options.map((option, i) => `
                        <button class="option-btn" data-option="${i}" onclick="quiz.selectOption(${i})">
                            <span class="option-label">${option.letter}</span>
                            <span class="option-text">${option.text}</span>
                        </button>
                    `).join('')}
                </div>
                
                <div class="question-actions">
                    <button class="btn" onclick="quiz.previousQuestion()" ${index === 0 ? 'disabled' : ''}>
                        <i class="fas fa-arrow-left"></i> Previous
                    </button>
                    <button class="btn btn-primary" onclick="quiz.nextQuestion()">
                        ${index === total - 1 ? 'Finish Quiz' : 'Next'} <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        `;

        this.startTimer(30); // Start 30-second timer
    }

    // Select an option
    selectOption(optionIndex) {
        const optionBtns = document.querySelectorAll('.option-btn');
        optionBtns.forEach(btn => btn.classList.remove('selected'));
        optionBtns[optionIndex].classList.add('selected');
        
        const currentQuestion = this.currentQuiz.questions[this.currentQuestionIndex];
        const selectedOption = currentQuestion.options[optionIndex];
        const isCorrect = selectedOption.is_correct;
        
        this.submitAnswer(currentQuestion.id, selectedOption, isCorrect);
    }

    // Start timer for current question
    startTimer(seconds) {
        this.timeLeft = seconds;
        const timerElement = document.getElementById('timer');
        
        if (this.timerInterval) {
            clearInterval(this.timerInterval);
        }
        
        this.timerInterval = setInterval(() => {
            this.timeLeft--;
            if (timerElement) {
                timerElement.textContent = this.timeLeft;
                
                // Change color based on time left
                if (this.timeLeft <= 10) {
                    timerElement.style.color = '#f87171'; // Red for low time
                } else if (this.timeLeft <= 20) {
                    timerElement.style.color = '#fbbf24'; // Yellow for medium time
                } else {
                    timerElement.style.color = '#4ade80'; // Green for plenty of time
                }
            }
            
            if (this.timeLeft <= 0) {
                clearInterval(this.timerInterval);
                this.nextQuestion(); // Auto-proceed to next question
            }
        }, 1000);
    }

    // Update timer display
    updateTimer(timeLeft) {
        this.timeLeft = timeLeft;
        const timerElement = document.getElementById('timer');
        if (timerElement) {
            timerElement.textContent = timeLeft;
        }
    }

    // Move to next question
    nextQuestion() {
        if (this.currentQuestionIndex < this.currentQuiz.questions.length - 1) {
            this.currentQuestionIndex++;
            this.displayQuestion(
                this.currentQuiz.questions[this.currentQuestionIndex],
                this.currentQuestionIndex,
                this.currentQuiz.questions.length
            );
        } else {
            this.finishQuiz();
        }
    }

    // Move to previous question
    previousQuestion() {
        if (this.currentQuestionIndex > 0) {
            this.currentQuestionIndex--;
            this.displayQuestion(
                this.currentQuiz.questions[this.currentQuestionIndex],
                this.currentQuestionIndex,
                this.currentQuiz.questions.length
            );
        }
    }

    // Finish the quiz
    finishQuiz() {
        clearInterval(this.timerInterval);
        
        fetch(`/api/quiz_api.php?action=finish_quiz&participant_id=${this.participantId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.showResults(data.results);
                }
            });
    }

    // Show quiz results
    showResults(results) {
        const container = document.getElementById('quiz-container');
        container.innerHTML = `
            <div class="results-box">
                <h2><i class="fas fa-trophy"></i> Quiz Completed!</h2>
                <div class="score-display">
                    <div class="score-circle">
                        <span class="score-value">${results.score}</span>
                        <span class="score-total">/ ${results.total_points}</span>
                    </div>
                    <p class="score-percentage">${results.percentage}%</p>
                </div>
                
                <div class="results-details">
                    <h3>Performance Summary</h3>
                    <div class="stats-grid">
                        <div class="stat">
                            <i class="fas fa-check-circle"></i>
                            <span>Correct: ${results.correct_answers}</span>
                        </div>
                        <div class="stat">
                            <i class="fas fa-times-circle"></i>
                            <span>Incorrect: ${results.incorrect_answers}</span>
                        </div>
                        <div class="stat">
                            <i class="fas fa-clock"></i>
                            <span>Time: ${results.time_taken}</span>
                        </div>
                    </div>
                </div>
                
                <div class="results-actions">
                    <button class="btn btn-primary" onclick="location.href='leaderboard.php?session_id=${results.session_id}'">
                        <i class="fas fa-trophy"></i> View Leaderboard
                    </button>
                    <button class="btn" onclick="location.href='student.php'">
                        <i class="fas fa-home"></i> Back to Dashboard
                    </button>
                </div>
            </div>
        `;
    }

    // Update leaderboard display
    updateLeaderboard(leaderboard) {
        const leaderboardElement = document.getElementById('leaderboard');
        if (!leaderboardElement) return;

        leaderboardElement.innerHTML = `
            <div class="leaderboard-header">
                <h3><i class="fas fa-trophy"></i> Live Leaderboard</h3>
                <span>Updated: Just now</span>
            </div>
            <div class="leaderboard-list">
                ${leaderboard.map((player, index) => `
                    <div class="leaderboard-item ${player.is_current ? 'current-user' : ''}">
                        <div class="player-rank rank-${index + 1}">${index + 1}</div>
                        <div class="player-info">
                            <div class="player-name">${player.full_name}</div>
                            <div class="player-id">${player.username}</div>
                        </div>
                        <div class="player-score">${player.score} pts</div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    // Show notification
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;
        
        // Add to notification container
        const container = document.getElementById('notification-container') || document.body;
        container.appendChild(notification);
        
        // Remove after 5 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    }

    // Event handlers
    onQuizStarted(quiz) {
        console.log('Quiz started:', quiz);
        this.showNotification(`Quiz "${quiz.title}" has started!`, 'success');
    }

    onAnswerSubmitted(data) {
        console.log('Answer submitted:', data);
        // Update UI based on answer submission
    }

    onQuizEnded(results) {
        console.log('Quiz ended:', results);
        this.showNotification('Quiz has ended! View your results.', 'info');
        this.showResults(results);
    }
}

// Initialize global quiz object
const quiz = new RealTimeQuiz();

// Initialize when document is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize WebSocket connection
    quiz.initSocket();
    
    // Auto-refresh available quizzes every 30 seconds
    setInterval(() => {
        if (window.location.pathname.includes('student.php')) {
            fetchAvailableQuizzes();
        }
    }, 30000);
});

// Helper function to fetch available quizzes
function fetchAvailableQuizzes() {
    fetch('/api/quiz_api.php?action=get_quizzes')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateQuizzesList(data.quizzes);
            }
        });
}

// Update quizzes list in UI
function updateQuizzesList(quizzes) {
    const container = document.getElementById('available-quizzes');
    if (!container) return;

    container.innerHTML = quizzes.map(quiz => `
        <div class="quiz-card">
            <h3>${quiz.title}</h3>
            <p>${quiz.description.substring(0, 100)}...</p>
            <div class="quiz-meta">
                <span><i class="fas fa-clock"></i> ${quiz.duration_minutes} min</span>
                <span><i class="fas fa-question-circle"></i> ${quiz.question_count} questions</span>
                <span><i class="fas fa-user-graduate"></i> ${quiz.teacher_name}</span>
            </div>
            <button class="btn btn-primary" onclick="location.href='join_quiz.php?code=${quiz.quiz_code}'">
                <i class="fas fa-sign-in-alt"></i> Join Quiz
            </button>
        </div>
    `).join('');
}