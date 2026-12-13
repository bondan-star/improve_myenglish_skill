<?php
$pageTitle = 'Spelling Bee';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';

// Fetch random words
$words = fetchAll("SELECT word_en, word_id, pronunciation, example_sentence FROM vocabularies WHERE is_active = 1 ORDER BY RAND() LIMIT 10");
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

            <div class="bee-character">
                <i class="fas fa-forumbee"></i>
            </div>

            <button id="play-audio-btn" class="btn-audio-lg pulse-anim">
                <i class="fas fa-volume-up"></i>
            </button>
            <p class="listen-text">Tap to listen</p>

            <p class="hint-text">Definition: <span id="hint-meaning">...</span></p>

            <div class="input-area">
                <input type="text" id="user-input" class="game-input" placeholder="Type what you hear..."
                    autocomplete="off">
                <button id="submit-btn" class="btn btn-primary btn-game">Check Spelling</button>
            </div>

            <div id="feedback" class="feedback-msg"></div>

            <button id="next-btn" class="btn btn-secondary btn-game" style="display: none;">Next Word <i
                    class="fas fa-arrow-right"></i></button>
        </div>

        <div id="end-screen" style="display: none; text-align: center;">
            <div class="trophy-icon"><i class="fas fa-trophy"></i></div>
            <h2>Spelling Bee Champion!</h2>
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

    .bee-character {
        font-size: 4rem;
        color: #f59e0b;
        margin-bottom: 20px;
        animation: float 3s ease-in-out infinite;
    }

    .btn-audio-lg {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
        color: white;
        font-size: 3rem;
        border: none;
        cursor: pointer;
        box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        transition: transform 0.2s;
        margin-bottom: 10px;
    }

    .btn-audio-lg:active {
        transform: scale(0.95);
    }

    .pulse-anim {
        animation: pulse-shadow 2s infinite;
    }

    @keyframes pulse-shadow {
        0% {
            box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4);
        }

        70% {
            box-shadow: 0 0 0 20px rgba(99, 102, 241, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(99, 102, 241, 0);
        }
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-10px);
        }
    }

    .hint-text {
        color: var(--text-tertiary);
        font-size: 1.1rem;
        margin-bottom: 30px;
        margin-top: 20px;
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
        letter-spacing: 1px;
        transition: all 0.3s;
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
    }
</style>

<script>
    const gameData = <?php echo json_encode($words); ?>;
    let currentLevel = 0;
    let score = 0;

    // Elements
    const audioBtn = document.getElementById('play-audio-btn');
    const hintEl = document.getElementById('hint-meaning');
    const inputEl = document.getElementById('user-input');
    const feedbackEl = document.getElementById('feedback');
    const scoreEl = document.getElementById('score');
    const levelEl = document.getElementById('level');
    const submitBtn = document.getElementById('submit-btn');
    const nextBtn = document.getElementById('next-btn');

    function loadLevel() {
        if (currentLevel >= gameData.length) {
            endGame();
            return;
        }

        const data = gameData[currentLevel];
        hintEl.textContent = data.word_id; // Using User native language translation as hint

        levelEl.textContent = `${currentLevel + 1}/${gameData.length}`;
        inputEl.value = '';
        inputEl.disabled = false;
        inputEl.focus();
        feedbackEl.textContent = '';
        feedbackEl.className = 'feedback-msg';

        submitBtn.style.display = 'block';
        nextBtn.style.display = 'none';

        // Auto play audio once
        setTimeout(playWordAudio, 500);
    }

    function playWordAudio() {
        if (!gameData[currentLevel]) return;
        const word = gameData[currentLevel].word_en;

        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(word);
        } else if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(word);
            utterance.lang = 'en-US';
            utterance.rate = 0.8;
            utterance.pitch = 1.1;

            const voices = window.speechSynthesis.getVoices();
            let voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Google') && v.name.includes('US'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Zira'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && (v.name.includes('Aria') || v.name.includes('Jenny') || v.name.includes('Natural')));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Female'));
            if (!voice) voice = voices.find(v => v.lang.includes('en-US') && !v.name.includes('David') && !v.name.includes('Mark') && !v.name.includes('Male'));

            if (voice) utterance.voice = voice;

            window.speechSynthesis.speak(utterance);
        } else {
            console.warn('TTS not supported');
        }
    }

    function checkAnswer() {
        const userAnswer = inputEl.value.trim().toLowerCase();
        const correctAnswer = gameData[currentLevel].word_en.toLowerCase();

        if (userAnswer === correctAnswer) {
            // Correct
            score += 10;
            scoreEl.textContent = score;
            feedbackEl.textContent = 'Spelling Correct!';
            feedbackEl.className = 'feedback-msg correct';
            inputEl.disabled = true;
            submitBtn.style.display = 'none';
            nextBtn.style.display = 'block';

            // Save XP if logged in
            if (window.BASE_URL) {
                fetch(`${window.BASE_URL}/process/log_activity.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ type: 'dictation', points: 10 }) // Treat as dictation
                });
            }
        } else {
            // Wrong
            feedbackEl.textContent = 'Incorrect. Listen closer!';
            feedbackEl.className = 'feedback-msg wrong';
            inputEl.classList.add('shake');
            setTimeout(() => inputEl.classList.remove('shake'), 500);
        }
    }

    function endGame() {
        document.getElementById('game-area').style.display = 'none';
        document.getElementById('end-screen').style.display = 'block';
        document.getElementById('final-score').textContent = score;
    }

    audioBtn.addEventListener('click', playWordAudio);
    submitBtn.addEventListener('click', checkAnswer);
    nextBtn.addEventListener('click', () => {
        currentLevel++;
        loadLevel();
    });

    inputEl.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') checkAnswer();
    });

    // Start
    loadLevel();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>