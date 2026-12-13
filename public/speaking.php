<?php
$pageTitle = 'Speaking Practice';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';

// Fetch random words for practice
$practiceWords = fetchAll("SELECT id, word_en, word_id, pronunciation, example_sentence 
                           FROM vocabularies 
                           WHERE is_active = 1 
                           ORDER BY RAND() 
                           LIMIT 10");
?>

<div class="container">
    <div class="page-header">
        <div class="page-header-content">
            <h1 class="page-title">Speaking Practice</h1>
            <p class="page-subtitle">Latih pengucapan Anda dengan teknologi Speech Recognition</p>
        </div>
    </div>

    <!-- Practice Area -->
    <div class="speaking-container glass-card">
        <div class="speaking-progress">
            Kata <span id="current-index">1</span> dari <span id="total-words">
                <?php echo count($practiceWords); ?>
            </span>
        </div>

        <div id="word-display-area">
            <!-- Content will be injected via JS -->
        </div>

        <div class="speaking-controls">
            <button id="btn-listen" class="btn btn-secondary btn-lg" title="Dengarkan Contoh">
                <i class="fas fa-volume-up"></i> Dengarkan
            </button>

            <button id="btn-mic" class="btn btn-mic">
                <i class="fas fa-microphone"></i>
            </button>
            <div class="mic-status" id="mic-status">Klik mic untuk mulai berbicara</div>

            <button id="btn-next" class="btn btn-primary btn-lg" style="display: none;">
                Lanjut <i class="fas fa-arrow-right"></i>
            </button>
        </div>

        <div id="feedback-area" class="feedback-area">
            <!-- Feedback will appear here -->
        </div>
    </div>

    <!-- Tips Section -->
    <div class="speaking-tips">
        <div class="card">
            <h3><i class="fas fa-lightbulb"></i> Tips</h3>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 10px;"><i class="fas fa-check-circle" style="color: var(--success-500);"></i>
                    Pastikan Anda berada di ruangan yang hening.</li>
                <li style="margin-bottom: 10px;"><i class="fas fa-check-circle" style="color: var(--success-500);"></i>
                    Ucapkan kata dengan jelas dan lantang.</li>
                <li style="margin-bottom: 10px;"><i class="fas fa-check-circle" style="color: var(--success-500);"></i>
                    Izinkan browser mengakses mikrofon Anda.</li>
                <li><i class="fas fa-info-circle" style="color: var(--primary-500);"></i> Fitur ini bekerja paling baik
                    di browser Google Chrome atau Microsoft Edge.</li>
            </ul>
        </div>
    </div>
</div>

<style>
    .speaking-container {
        max-width: 600px;
        margin: 0 auto var(--spacing-8);
        padding: var(--spacing-8);
        border-radius: var(--radius-2xl);
        text-align: center;
        /* Glassmorphism Effect */
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.5);
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .speaking-container {
        background: rgba(15, 23, 42, 0.8);
        border-color: rgba(99, 102, 241, 0.2);
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.5);
        color: #FFFFFF;
    }

    [data-theme="dark"] .speaking-progress {
        color: #94a3b8;
    }

    .target-word {
        font-size: 4rem;
        font-weight: 800;
        color: var(--primary-600);
        margin-bottom: var(--spacing-2);
        line-height: 1.1;
    }

    [data-theme="dark"] .target-word {
        color: #FFFFFF;
    }

    .target-phonetic {
        font-size: 1.5rem;
        color: var(--text-tertiary);
        margin-bottom: var(--spacing-4);
        font-family: monospace;
    }

    [data-theme="dark"] .target-phonetic {
        color: #94a3b8;
    }

    .target-meaning {
        font-size: 1.25rem;
        color: var(--text-secondary);
        margin-bottom: var(--spacing-8);
    }

    [data-theme="dark"] .target-meaning {
        color: #FFFFFF;
    }

    .speaking-controls {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: var(--spacing-4);
        margin-bottom: var(--spacing-6);
    }

    .btn-mic {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
        color: white;
        font-size: 3rem;
        border: none;
        cursor: pointer;
        box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    [data-theme="dark"] .btn-mic {
        background: #334155;
        color: #fbbf24;
        /* Amber for Mic */
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        border: 1px solid rgba(251, 191, 36, 0.2);
    }

    [data-theme="dark"] .btn-mic:hover {
        background: #fbbf24;
        color: #0f172a;
        box-shadow: 0 0 20px rgba(251, 191, 36, 0.5);
    }

    [data-theme="dark"] #btn-listen {
        background: #334155;
        color: #38bdf8;
        /* Sky Blue for Speaker */
        border: 1px solid rgba(56, 189, 248, 0.2);
    }

    [data-theme="dark"] #btn-listen:hover {
        background: #38bdf8;
        color: #0f172a;
    }

    [data-theme="dark"] .mic-status {
        color: #94a3b8 !important;
    }

    .btn-mic.listening {
        background: linear-gradient(135deg, var(--error-500), var(--error-600));
        box-shadow: 0 0 0 10px rgba(239, 68, 68, 0.2);
        animation: pulse-mic 1.5s infinite;
    }

    [data-theme="dark"] .btn-mic.listening {
        background: #ef4444;
        color: white;
    }

    @keyframes pulse-mic {
        0% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4);
        }

        70% {
            transform: scale(1.1);
            box-shadow: 0 0 0 20px rgba(239, 68, 68, 0);
        }

        100% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
        }
    }

    /* Feedback Animations */
    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        20% {
            transform: translateX(-10px);
        }

        40% {
            transform: translateX(10px);
        }

        60% {
            transform: translateX(-10px);
        }

        80% {
            transform: translateX(10px);
        }
    }

    @keyframes pulse-success {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.1);
        }

        100% {
            transform: scale(1);
        }
    }

    .feedback-area {
        min-height: 60px;
        padding: var(--spacing-4);
        border-radius: var(--radius-lg);
        background: transparent;
        margin-top: var(--spacing-6);
        font-size: 1.1rem;
        transition: all 0.3s ease;
        opacity: 0;
        transform: translateY(10px);
    }

    .feedback-area.show {
        opacity: 1;
        transform: translateY(0);
    }

    .feedback-area.correct {
        background: rgba(34, 197, 94, 0.15);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        color: var(--success-700);
        border: 1px solid rgba(34, 197, 94, 0.3);
        animation: pulse-success 0.5s ease;
    }

    .feedback-area.incorrect {
        background: rgba(239, 68, 68, 0.15);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        color: var(--error-700);
        border: 1px solid rgba(239, 68, 68, 0.3);
        animation: shake 0.5s ease-in-out;
    }

    /* Dark Mode Text Adjustments */
    [data-theme="dark"] .feedback-area.correct {
        color: #4ade80;
        border-color: rgba(74, 222, 128, 0.3);
    }

    [data-theme="dark"] .feedback-area.incorrect {
        color: #f87171;
        border-color: rgba(248, 113, 113, 0.3);
    }

    /* Overlay Icon Animation */
    .overlay-feedback {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) scale(0);
        font-size: 8rem;
        z-index: 1000;
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        pointer-events: none;
    }

    .overlay-feedback.show {
        transform: translate(-50%, -50%) scale(1);
    }

    .overlay-feedback.correct {
        color: var(--success-500);
    }

    .overlay-feedback.incorrect {
        color: var(--error-500);
    }

    .speaking-tips {
        max-width: 600px;
        margin: 0 auto;
    }

    [data-theme="dark"] .speaking-tips .card {
        background: rgba(15, 23, 42, 0.6);
        color: #FFFFFF;
        border-color: rgba(99, 102, 241, 0.2);
    }
</style>

<script src="<?php echo BASE_URL; ?>/assets/js/speech.js?v=<?php echo time(); ?>"></script>
<script>
    const practiceData = <?php echo json_encode($practiceWords); ?>;
    let currentIndex = 0;

    // Elements
    const wordDisplay = document.getElementById('word-display-area');
    const currentIndexEl = document.getElementById('current-index');
    const totalWordsEl = document.getElementById('total-words');
    const btnMic = document.getElementById('btn-mic');
    const btnNext = document.getElementById('btn-next');
    const btnListen = document.getElementById('btn-listen');
    const feedbackArea = document.getElementById('feedback-area');
    const micStatus = document.getElementById('mic-status');

    // Create overlay icon element
    const overlayIcon = document.createElement('div');
    overlayIcon.className = 'overlay-feedback';
    document.body.appendChild(overlayIcon);

    document.addEventListener('DOMContentLoaded', () => {
        loadWord(0);

        // Initialize PronunciationChecker
        if (window.PronunciationChecker) {
            // Optional: customize UI update if needed, but we'll use the callback
        }
    });

    function loadWord(index) {
        if (index >= practiceData.length) {
            finishSession();
            return;
        }

        currentIndex = index;
        const item = practiceData[index];
        currentIndexEl.textContent = index + 1;

        // Reset UI
        feedbackArea.className = 'feedback-area';
        feedbackArea.innerHTML = 'Klik <i class="fas fa-microphone"></i> dan ucapkan kata di atas';
        feedbackArea.classList.remove('show', 'correct', 'incorrect');

        micStatus.textContent = "Klik mic untuk mulai berbicara";
        micStatus.style.color = "var(--text-tertiary)";
        btnMic.classList.remove('listening');
        btnNext.style.display = 'none';

        // Build Word Display
        let html = `
            <div class="target-word" data-word="${item.word_en}">${item.word_en}</div>
            <div class="target-phonetic">${item.pronunciation || ''}</div>
            <div class="target-meaning">${item.word_id}</div>
        `;
        wordDisplay.innerHTML = html;
    }

    // Mic Button Handler
    btnMic.addEventListener('click', () => {
        const currentWord = practiceData[currentIndex].word_en;

        // Use Global PronunciationChecker
        if (window.PronunciationChecker) {
            window.PronunciationChecker.start(currentWord, btnMic, (result) => {
                handleSpeechResult(result);
            });
        } else {
            alert('Speech Recognition module not loaded. Please refresh.');
        }
    });

    function handleSpeechResult(result) {
        // Stop listening animation handled by speech.js, just update text status
        micStatus.textContent = "Klik mic untuk mulai berbicara";

        const feedbackClass = result.accuracy === 'excellent' || result.accuracy === 'good' ? 'correct' : 'incorrect';
        const isCorrect = feedbackClass === 'correct';

        feedbackArea.className = `feedback-area show ${feedbackClass}`;

        let message = `Anda mengucapkan: "<strong>${result.text}</strong>"`;

        if (isCorrect) {
            feedbackArea.innerHTML = `<i class="fas fa-check-circle"></i> ${result.feedback} ${message} <span style="font-weight:bold; color:var(--primary-600); margin-left:5px;">(+10 XP)</span>`;

            btnNext.style.display = 'inline-flex';

            // Overlay Animation
            overlayIcon.className = 'overlay-feedback correct show';
            overlayIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
            setTimeout(() => overlayIcon.classList.remove('show'), 1500);

            // Log XP
            logXP(10);

        } else {
            feedbackArea.innerHTML = `<i class="fas fa-times-circle"></i> ${result.feedback} ${message}.<br><strong>Silakan coba lagi!</strong>`;

            // Overlay Animation
            overlayIcon.className = 'overlay-feedback incorrect show';
            overlayIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
            setTimeout(() => overlayIcon.classList.remove('show'), 1500);
        }
    }

    // Listen Button Handler
    btnListen.addEventListener('click', () => {
        const item = practiceData[currentIndex];

        // Use Global AudioPlayer if available (Robust, Race-condition free, Duolingo-style)
        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(item.word_en, btnListen);
        } else {
            // Minimal Fallback
            console.warn('AudioPlayer global not found. Using native fallback.');
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(item.word_en);
            u.lang = 'en-US';
            u.rate = 0.85;
            window.speechSynthesis.speak(u);
        }
    });

    btnNext.addEventListener('click', () => {
        loadWord(currentIndex + 1);
    });

    function logXP(amount) {
        fetch('<?php echo BASE_URL; ?>/process/log_activity.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: 'speaking_practice', points: amount })
        }).then(res => res.json()).catch(console.error);
    }

    function finishSession() {
        document.querySelector('.speaking-container').innerHTML = `
            <h2><i class="fas fa-trophy" style="color: var(--warning-500); font-size: 3rem; margin-bottom: 20px;"></i><br>Sesi Selesai!</h2>
            <p>Anda telah menyelesaikan latihan speaking hari ini.</p>
            <button onclick="location.reload()" class="btn btn-primary btn-lg" style="margin-top: 20px;">Latihan Lagi</button>
            <a href="index.php" class="btn btn-secondary btn-lg" style="margin-top: 10px;">Kembali ke Home</a>
        `;
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>