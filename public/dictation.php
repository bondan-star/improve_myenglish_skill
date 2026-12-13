<?php
$pageTitle = 'Listening Dictation';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';

// Fetch random sentences for dictation
// Ensure we pick items that actually have example sentences
$dictationItems = fetchAll("SELECT id, word_en, example_sentence, word_id 
                            FROM vocabularies 
                            WHERE is_active = 1 
                            AND example_sentence IS NOT NULL 
                            AND example_sentence != '' 
                            ORDER BY RAND() 
                            LIMIT 5");
?>

<div class="container">
    <div class="page-header">
        <div class="page-header-content">
            <h1 class="page-title">Listening Dictation</h1>
            <p class="page-subtitle">Dengarkan kalimatnya dan ketik ulang dengan tepat</p>
        </div>
    </div>

    <!-- Dictation Area -->
    <div class="dictation-container glass-card">
        <div class="dictation-progress">
            Soal <span id="current-index">1</span> dari <span id="total-items">
                <?php echo count($dictationItems); ?>
            </span>
        </div>

        <div class="dictation-content">
            <button id="btn-play-audio" class="btn btn-audio-lg">
                <i class="fas fa-volume-up"></i>
                <span>Putar Audio</span>
            </button>

            <div class="audio-hint">Klik tombol di atas untuk mendengarkan kalimat</div>

            <div class="input-area">
                <textarea id="user-input" class="form-textarea dictation-input"
                    placeholder="Ketik apa yang Anda dengar di sini..." rows="3"></textarea>
            </div>

            <div class="dictation-controls">
                <button id="btn-check" class="btn btn-primary btn-lg">
                    <i class="fas fa-check"></i> Periksa Jawaban
                </button>
                <button id="btn-next" class="btn btn-secondary btn-lg" style="display: none;">
                    Lanjut <i class="fas fa-arrow-right"></i>
                </button>
            </div>

            <div id="feedback-area" class="feedback-area">
                <!-- Feedback will be injected here -->
            </div>

            <!-- Hidden Help for 'Stuck' users -->
            <button id="btn-hint" class="btn-text-sm" style="margin-top: 1rem;">
                <i class="fas fa-life-ring"></i> Butuh bantuan? Tampilkan 1 kata
            </button>
            <div id="hint-text" class="hint-text"></div>
        </div>
    </div>
</div>

<style>
    .dictation-container {
        max-width: 600px;
        margin: 0 auto var(--spacing-8);
        padding: var(--spacing-8);
        border-radius: var(--radius-2xl);
        text-align: center;
        /* Glassmorphism */
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.5);
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.1);
    }

    [data-theme="dark"] .dictation-container {
        background: rgba(15, 23, 42, 0.8);
        border-color: rgba(99, 102, 241, 0.2);
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.5);
        color: #FFFFFF;
    }

    [data-theme="dark"] .dictation-progress {
        color: #94a3b8;
    }

    .btn-audio-lg {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
        color: white;
        border: none;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: var(--spacing-2);
        font-size: 1rem;
        box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        margin: 0 auto var(--spacing-4);
    }

    [data-theme="dark"] .btn-audio-lg {
        background: #334155;
        color: #38bdf8;
        /* Sky Blue for Speaker */
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        border: 1px solid rgba(56, 189, 248, 0.2);
    }

    [data-theme="dark"] .btn-audio-lg:hover {
        background: #38bdf8;
        color: #0f172a;
        box-shadow: 0 0 20px rgba(56, 189, 248, 0.5);
    }

    .btn-audio-lg i {
        font-size: 2.5rem;
    }

    .btn-audio-lg:hover {
        transform: scale(1.05);
        box-shadow: 0 15px 30px rgba(99, 102, 241, 0.4);
    }

    .btn-audio-lg.playing {
        animation: pulse 1s infinite;
        background: linear-gradient(135deg, var(--success-500), var(--success-600));
    }

    [data-theme="dark"] .btn-audio-lg.playing {
        background: #10b981;
        color: white;
    }

    .audio-hint {
        color: var(--text-tertiary);
        margin-bottom: var(--spacing-8);
        font-style: italic;
    }

    [data-theme="dark"] .audio-hint {
        color: #94a3b8;
    }

    .dictation-input {
        font-size: 1.25rem;
        padding: var(--spacing-6);
        border-radius: var(--radius-xl);
        text-align: center;
        border: 2px solid var(--border-medium);
        background: rgba(255, 255, 255, 0.5);
        margin-bottom: var(--spacing-6);
        resize: none;
    }

    .dictation-input:focus {
        background: rgba(255, 255, 255, 0.9);
        border-color: var(--primary-500);
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
    }

    [data-theme="dark"] .dictation-input {
        background: rgba(15, 23, 42, 0.5);
        color: #FFFFFF;
        border-color: rgba(99, 102, 241, 0.3);
    }

    [data-theme="dark"] .dictation-input:focus {
        background: rgba(15, 23, 42, 0.8);
        border-color: #FFFFFF;
    }

    .feedback-area {
        min-height: 20px;
        /* Reduced min-height since it starts empty */
        padding: var(--spacing-6);
        border-radius: var(--radius-lg);
        background: transparent;
        margin-top: var(--spacing-6);
        font-size: 1.1rem;
        transition: all 0.3s ease;
        opacity: 0;
        transform: translateY(10px);
        display: none;
        /* Hidden by default */
    }

    .feedback-area.show {
        opacity: 1;
        transform: translateY(0);
        display: block;
    }

    .feedback-area.correct {
        background: rgba(34, 197, 94, 0.15);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        color: var(--success-700);
        border: 1px solid rgba(34, 197, 94, 0.3);
    }

    .feedback-area.incorrect {
        background: rgba(239, 68, 68, 0.15);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        color: var(--error-700);
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    [data-theme="dark"] .feedback-area.correct {
        color: #4ade80;
        border-color: rgba(74, 222, 128, 0.3);
    }

    [data-theme="dark"] .feedback-area.incorrect {
        color: #f87171;
        border-color: rgba(248, 113, 113, 0.3);
    }

    .diff-correct {
        color: var(--success-600);
        font-weight: bold;
    }

    .diff-missing {
        color: var(--error-600);
        text-decoration: line-through;
        opacity: 0.7;
    }

    .diff-added {
        color: var(--warning-600);
        font-style: italic;
    }

    .btn-text-sm {
        background: none;
        border: none;
        color: var(--text-tertiary);
        cursor: pointer;
        font-size: 0.9rem;
        text-decoration: underline;
    }

    [data-theme="dark"] .btn-text-sm {
        color: #94a3b8;
    }

    .hint-text {
        margin-top: 10px;
        font-weight: 600;
        color: var(--primary-600);
        opacity: 0;
        transition: opacity 0.3s;
    }

    [data-theme="dark"] .hint-text {
        color: #fbbf24;
    }

    .hint-text.show {
        opacity: 1;
    }
</style>

<script>
    const items = <?php echo json_encode($dictationItems); ?>;
    let currentIndex = 0;

    const elements = {
        index: document.getElementById('current-index'),
        btnPlay: document.getElementById('btn-play-audio'),
        input: document.getElementById('user-input'),
        btnCheck: document.getElementById('btn-check'),
        btnNext: document.getElementById('btn-next'),
        feedback: document.getElementById('feedback-area'),
        btnHint: document.getElementById('btn-hint'),
        hintText: document.getElementById('hint-text')
    };

    function loadItem(index) {
        if (index >= items.length) {
            finishSession();
            return;
        }

        elements.index.textContent = index + 1;
        elements.input.value = '';
        elements.input.disabled = false;
        elements.input.focus();
        elements.feedback.classList.remove('show', 'correct', 'incorrect');
        elements.btnCheck.style.display = 'inline-flex';
        elements.btnNext.style.display = 'none';
        elements.hintText.classList.remove('show');
        elements.hintText.textContent = '';

        // Auto play audio (optional, maybe better requires click)
    }

    function playAudio(text) {
        if (!text) return;

        elements.btnPlay.classList.add('playing');
        const onEnd = () => elements.btnPlay.classList.remove('playing');

        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(text, null, 'en-US', onEnd);
        } else {
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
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

            utterance.onend = onEnd;
            utterance.onerror = onEnd;

            window.speechSynthesis.speak(utterance);
        }
    }

    function checkAnswer() {
        const item = items[currentIndex];
        const correctText = item.example_sentence.trim();
        const userText = elements.input.value.trim();

        if (!userText) {
            alert("Silakan ketik jawaban Anda terlebih dahulu.");
            return;
        }

        // Normalize for comparison (remove punctuation, lower case)
        const normalize = (str) => str.toLowerCase().replace(/[.,\/#!$%\^&\*;:{}=\-_`~()]/g, "").replace(/\s{2,}/g, " ");

        const isCorrect = normalize(correctText) === normalize(userText);

        elements.feedback.classList.add('show');

        if (isCorrect) {
            elements.feedback.className = 'feedback-area show correct';
            elements.feedback.innerHTML = `
                <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-check-circle"></i></div>
                <div><strong>Luar biasa!</strong> Jawaban Anda tepat.</div>
                <div style="margin-top:5px; font-size:0.9em; opacity:0.8;">"${correctText}"</div>
                <div style="font-weight:bold; color:var(--primary-600); margin-top:10px;">(+20 XP)</div>
            `;
            elements.input.disabled = true;
            elements.btnCheck.style.display = 'none';
            elements.btnNext.style.display = 'inline-flex';

            // Log XP
            fetch('<?php echo BASE_URL; ?>/process/log_activity.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: 'dictation', points: 20 })
            });

        } else {
            elements.feedback.className = 'feedback-area show incorrect';
            // Simple Diff Visualization could be complex, for now show Correct vs Your Answer
            elements.feedback.innerHTML = `
                <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-times-circle"></i></div>
                <div><strong>Kurang tepat.</strong></div>
                <div style="margin-top:15px; text-align:left; background:rgba(0,0,0,0.05); padding:10px; border-radius:8px;">
                    <div style="margin-bottom:5px;"><small>Jawaban Benar:</small><br><strong style="color:var(--success-600);">${correctText}</strong></div>
                    <div><small>Jawaban Anda:</small><br><span style="color:var(--error-600);">${userText}</span></div>
                </div>
                <div style="margin-top:10px;">Dengarkan lagi dan perbaiki!</div>
            `;

            // Allow retry without reloading page context completely, just keep button there
            // But maybe we want them to fix it? 
            // If strictly dictation, usually they see the right answer and move on OR retry.
            // Let's allow retry by NOT disabling input.
        }
    }

    function finishSession() {
        document.querySelector('.dictation-container').innerHTML = `
            <h2><i class="fas fa-flag-checkered" style="color: var(--primary-500); font-size: 3rem; margin-bottom: 20px;"></i><br>Sesi Selesai!</h2>
            <p>Anda telah menyelesaikan latihan dikte 5 soal.</p>
            <button onclick="location.reload()" class="btn btn-primary btn-lg" style="margin-top: 20px;">Latihan Lagi</button>
            <a href="index.php" class="btn btn-secondary btn-lg" style="margin-top: 10px;">Kembali ke Home</a>
        `;
    }

    elements.btnPlay.addEventListener('click', () => {
        playAudio(items[currentIndex].example_sentence);
    });

    elements.btnCheck.addEventListener('click', checkAnswer);

    elements.btnNext.addEventListener('click', () => {
        currentIndex++;
        loadItem(currentIndex);
    });

    elements.btnHint.addEventListener('click', () => {
        const words = items[currentIndex].example_sentence.split(' ');
        const randomWord = words[Math.floor(Math.random() * words.length)];
        elements.hintText.textContent = `Hint: Ada kata "${randomWord}"`;
        elements.hintText.classList.add('show');
    });

    // Start
    loadItem(0);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>