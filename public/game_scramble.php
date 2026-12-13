<?php
$pageTitle = 'Word Scramble';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';

// Fetch random words
$words = fetchAll("SELECT word_en, word_id, example_sentence FROM vocabularies WHERE is_active = 1 ORDER BY RAND() LIMIT 10");
?>

<div class="container py-8">
    <div class="game-container glass-panel">
        <div class="game-header">
            <a href="games.php" class="back-btn"><i class="fas fa-arrow-left"></i> Games</a>
            <div class="score-board">
                <span>Score: <b id="score">0</b></span>
                <span>Level: <b id="level">1/10</b></span>
            </div>
        </div>

        <div id="game-area" class="text-center">
            <div class="scramble-box">
                <h2 id="scrambled-word" class="scrambled-text">LOADING...</h2>
            </div>

            <p class="hint-text">Hint: <span id="hint-meaning">...</span></p>

            <div class="input-area">
                <input type="text" id="user-input" class="game-input" placeholder="Type answer..." autocomplete="off">
                <button id="submit-btn" class="btn btn-primary btn-game">Check</button>
            </div>

            <div id="feedback" class="feedback-msg"></div>

            <button id="next-btn" class="btn btn-secondary btn-game" style="display: none;">Next Word <i
                    class="fas fa-arrow-right"></i></button>
        </div>

        <div id="end-screen" style="display: none; text-align: center;">
            <div class="trophy-icon"><i class="fas fa-trophy"></i></div>
            <h2>Game Over!</h2>
            <p>Your Final Score: <b id="final-score" style="font-size: 1.5rem; color: var(--primary-500);">0</b></p>
            <div class="action-buttons">
                <button onclick="location.reload()" class="btn btn-primary">Play Again</button>
                <a href="games.php" class="btn btn-outline">Exit</a>
            </div>
        </div>
    </div>
</div>

<style>
    .game-container {
        max-width: 600px;
        margin: 0 auto;
        padding: 40px;
        border-radius: 24px;
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        box-shadow: var(--shadow-xl);
    }

    .game-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 40px;
    }

    .back-btn {
        color: var(--text-secondary);
        text-decoration: none;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .score-board {
        display: flex;
        gap: 20px;
        font-size: 1.1rem;
        color: var(--text-primary);
        background: var(--bg-tertiary);
        padding: 8px 16px;
        border-radius: 12px;
    }

    .scramble-box {
        background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
        padding: 40px;
        border-radius: 20px;
        margin-bottom: 24px;
        box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
        transform: rotate(-1deg);
    }

    .scrambled-text {
        color: white;
        font-size: 3rem;
        font-family: monospace;
        letter-spacing: 5px;
        margin: 0;
        text-shadow: 2px 2px 0 rgba(0, 0, 0, 0.1);
        text-transform: uppercase;
    }

    .hint-text {
        color: var(--text-tertiary);
        font-size: 1.1rem;
        margin-bottom: 30px;
        font-style: italic;
    }

    .game-input {
        width: 100%;
        padding: 16px;
        font-size: 1.5rem;
        text-align: center;
        border: 2px solid var(--border-medium);
        border-radius: 12px;
        background: var(--bg-input);
        color: var(--text-primary);
        letter-spacing: 2px;
        transition: all 0.3s;
        text-transform: uppercase;
    }

    .game-input:focus {
        border-color: var(--primary-500);
        outline: none;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
    }

    .btn-game {
        width: 100%;
        margin-top: 20px;
        padding: 16px;
        font-size: 1.1rem;
    }

    .feedback-msg {
        height: 30px;
        margin: 15px 0;
        font-weight: 700;
        transition: all 0.3s;
    }

    .feedback-msg.correct {
        color: var(--success-500);
    }

    .feedback-msg.wrong {
        color: var(--error-500);
    }

    .trophy-icon {
        font-size: 5rem;
        color: #f59e0b;
        margin-bottom: 20px;
        animation: bounce 2s infinite;
    }

    @keyframes bounce {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-10px);
        }
    }
</style>

<script>
    const gameData = <?php echo json_encode($words); ?>;
    let currentLevel = 0;
    let score = 0;

    // Elements
    const scrambledEl = document.getElementById('scrambled-word');
    const hintEl = document.getElementById('hint-meaning');
    const inputEl = document.getElementById('user-input');
    const feedbackEl = document.getElementById('feedback');
    const scoreEl = document.getElementById('score');
    const levelEl = document.getElementById('level');
    const submitBtn = document.getElementById('submit-btn');
    const nextBtn = document.getElementById('next-btn');

    function scrambleWord(word) {
        const arr = word.split('');
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        // Ensure it's not same as original
        if (arr.join('') === word && word.length > 1) return scrambleWord(word);
        return arr.join(' ');
    }

    function loadLevel() {
        if (currentLevel >= gameData.length) {
            endGame();
            return;
        }

        const data = gameData[currentLevel];
        scrambledEl.textContent = scrambleWord(data.word_en.toUpperCase());
        hintEl.textContent = data.word_id;

        levelEl.textContent = `${currentLevel + 1}/${gameData.length}`;
        inputEl.value = '';
        inputEl.disabled = false;
        inputEl.focus();
        feedbackEl.textContent = '';
        feedbackEl.className = 'feedback-msg';

        submitBtn.style.display = 'block';
        nextBtn.style.display = 'none';
    }

    function checkAnswer() {
        const userAnswer = inputEl.value.trim().toLowerCase();
        const correctAnswer = gameData[currentLevel].word_en.toLowerCase();

        if (userAnswer === correctAnswer) {
            // Correct
            score += 10;
            scoreEl.textContent = score;
            feedbackEl.textContent = 'Awesome! Correct!';
            feedbackEl.className = 'feedback-msg correct';
            inputEl.disabled = true;
            submitBtn.style.display = 'none';
            nextBtn.style.display = 'block';
            playSound('success');

            // Save XP if logged in
            if (window.BASE_URL) {
                fetch(`${window.BASE_URL}/process/log_activity.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ type: 'quiz', points: 10 }) // Treat as quiz XP for now
                });
            }
        } else {
            // Wrong
            feedbackEl.textContent = 'Try again!';
            feedbackEl.className = 'feedback-msg wrong';
            inputEl.classList.add('shake');
            setTimeout(() => inputEl.classList.remove('shake'), 500);
            playSound('error');
        }
    }

    function endGame() {
        document.getElementById('game-area').style.display = 'none';
        document.getElementById('end-screen').style.display = 'block';
        document.getElementById('final-score').textContent = score;
    }

    submitBtn.addEventListener('click', checkAnswer);
    nextBtn.addEventListener('click', () => {
        currentLevel++;
        loadLevel();
    });

    inputEl.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') checkAnswer();
    });

    // Helper: Play simple sounds
    function playSound(type) {
        // Implementation for sound effects
    }

    // Start
    loadLevel();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>