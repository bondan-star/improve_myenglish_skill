<?php
$pageTitle = 'Synonym Challenge';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Fetch all synonyms to create a pool for distractors
$allData = fetchAll("SELECT word, synonyms, meaning FROM synonyms");

if (count($allData) < 5) {
    require_once __DIR__ . '/../includes/header.php';
    echo '<div class="container" style="padding: 100px 0; text-align: center;">
            <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #fbbf24; margin-bottom: 2rem;"></i>
            <h2>Data tidak cukup</h2>
            <p>Anda perlu setidaknya 5 kata di database untuk memulai kuis ini.</p>
            <a href="synonyms.php" class="btn btn-primary">Kembali</a>
          </div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Prepare questions
$questions = [];
shuffle($allData);
$limitedData = array_slice($allData, 0, 15); // 15 questions per session

foreach ($limitedData as $item) {
    $correctSyns = array_map('trim', explode(',', $item['synonyms']));

    // We need at least 1 correct synonym, but user asked for 3. 
    // If database has more, we pick random 3. If less, we take what's there.
    shuffle($correctSyns);
    $targetCorrect = array_slice($correctSyns, 0, 3);

    // Build distractor pool (words from other synonyms entries)
    $distractors = [];
    $otherEntries = array_filter($allData, fn($x) => $x['word'] !== $item['word']);
    shuffle($otherEntries);

    foreach ($otherEntries as $oe) {
        if (count($distractors) >= 6)
            break;
        $oeSyns = array_map('trim', explode(',', $oe['synonyms']));
        $distractors[] = $oeSyns[array_rand($oeSyns)];
    }

    // Combine and shuffle options
    $options = array_merge($targetCorrect, $distractors);
    $options = array_unique($options);
    // Ensure we have exactly 8 options for a clean grid
    while (count($options) < 8) {
        $distractorsPool = ['fast', 'happy', 'sad', 'big', 'small', 'smart', 'brave', 'calm'];
        $options[] = $distractorsPool[array_rand($distractorsPool)];
        $options = array_unique($options);
    }
    shuffle($options);

    $questions[] = [
        'word' => $item['word'],
        'meaning' => $item['meaning'],
        'correct' => $targetCorrect,
        'options' => $options
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    :root {
        --quiz-primary: #8b5cf6;
        --quiz-secondary: #ec4899;
        --quiz-success: #10b981;
        --quiz-error: #ef4444;
    }

    .synonym-quiz-container {
        max-width: 800px;
        margin: 40px auto;
        min-height: 600px;
        background: var(--bg-card);
        border-radius: 24px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1);
        padding: 40px;
        border: 1px solid var(--border-light);
        position: relative;
        overflow: hidden;
    }

    .quiz-progress-wrapper {
        margin-bottom: 30px;
    }

    .quiz-progress-bar {
        height: 8px;
        background: var(--bg-tertiary);
        border-radius: 10px;
        overflow: hidden;
    }

    .quiz-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--quiz-primary), var(--quiz-secondary));
        width: 0%;
        transition: width 0.3s ease;
    }

    .question-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .target-word-box {
        display: inline-block;
        padding: 15px 40px;
        background: var(--bg-secondary);
        border-radius: 20px;
        border: 2px solid var(--quiz-primary);
        margin-bottom: 15px;
    }

    .target-word {
        font-size: 3.5rem;
        font-weight: 900;
        color: var(--text-primary);
        margin: 0;
        letter-spacing: -1px;
    }

    .instruction-text {
        font-size: 1.1rem;
        color: var(--text-secondary);
        font-weight: 500;
    }

    .options-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
        margin-bottom: 30px;
    }

    .option-card {
        background: var(--bg-primary);
        border: 2px solid var(--border-light);
        padding: 20px;
        border-radius: 16px;
        font-size: 1.25rem;
        font-weight: 700;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        color: var(--text-primary);
        user-select: none;
    }

    .option-card:hover {
        transform: translateY(-3px);
        border-color: var(--quiz-primary);
        box-shadow: 0 10px 20px rgba(139, 92, 246, 0.1);
    }

    .option-card.selected {
        background: var(--quiz-primary);
        color: white;
        border-color: var(--quiz-primary);
        transform: scale(0.98);
    }

    .option-card.correct {
        background: var(--quiz-success) !important;
        color: white !important;
        border-color: var(--quiz-success) !important;
    }

    .option-card.wrong {
        background: var(--quiz-error) !important;
        color: white !important;
        border-color: var(--quiz-error) !important;
    }

    .quiz-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 30px;
    }

    .score-badge {
        font-weight: 800;
        font-size: 1.2rem;
        color: var(--quiz-primary);
        background: rgba(139, 92, 246, 0.1);
        padding: 8px 16px;
        border-radius: 12px;
    }

    .btn-submit {
        background: linear-gradient(135deg, var(--quiz-primary), var(--quiz-secondary));
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s;
        box-shadow: 0 10px 20px rgba(139, 92, 246, 0.3);
    }

    .btn-submit:hover:not(:disabled) {
        transform: scale(1.05);
        box-shadow: 0 15px 30px rgba(139, 92, 246, 0.5);
    }

    .btn-submit:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .feedback-overlay {
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.9);
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 10;
        text-align: center;
        backdrop-filter: blur(5px);
    }

    [data-theme="dark"] .feedback-overlay {
        background: rgba(15, 23, 42, 0.9);
    }

    .feedback-icon {
        font-size: 5rem;
        margin-bottom: 1.5rem;
    }

    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-10px);
        }

        75% {
            transform: translateX(10px);
        }
    }

    .shake {
        animation: shake 0.4s ease-in-out;
    }
</style>

<div class="container" style="padding: 40px 0;">
    <div style="text-align: center; margin-bottom: 2rem; position: relative;">
        <h1 style="font-weight: 900; margin: 0;">Synonym Discovery</h1>
        <a href="synonyms.php" class="btn btn-secondary"
            style="position: absolute; right: 0; top: 50%; transform: translateY(-50%);">
            <i class="fas fa-times"></i> Tutup Kuis
        </a>
    </div>

    <div class="synonym-quiz-container">
        <div class="quiz-progress-wrapper">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span id="current-step" class="instruction-text">Soal 1 dari 15</span>
                <span id="target-count" class="instruction-text" style="color: var(--quiz-primary);">Pilih 3
                    sinonim</span>
            </div>
            <div class="quiz-progress-bar">
                <div id="progress-fill" class="quiz-progress-fill"></div>
            </div>
        </div>

        <div id="quiz-content" class="animate-fade-in">
            <div class="question-header">
                <div class="target-word-box">
                    <h2 id="target-word" class="target-word">ADD</h2>
                </div>
                <p id="target-meaning" style="font-style: italic; color: var(--text-secondary);"></p>
                <p class="instruction-text">Temukan 3 kata yang memiliki arti yang sama</p>
            </div>

            <div id="options-grid" class="options-grid">
                <!-- Options injected by JS -->
            </div>

            <div class="quiz-footer">
                <div id="selection-status" class="instruction-text">Terpilih: <span id="selected-count">0</span> / 3
                </div>
                <button id="submit-btn" class="btn-submit" disabled>Konfirmasi Jawaban</button>
            </div>
        </div>

        <div id="feedback-overlay" class="feedback-overlay">
            <div id="feedback-icon" class="feedback-icon"></div>
            <h2 id="feedback-title" style="font-size: 2.5rem; font-weight: 900; margin-bottom: 1rem;"></h2>
            <p id="feedback-msg" style="font-size: 1.2rem; color: var(--text-secondary); margin-bottom: 2rem;"></p>
            <button id="next-q-btn" class="btn-submit">Lanjut ke Kata Berikutnya</button>
        </div>
    </div>
</div>

<script>
    const questions = <?php echo json_encode($questions); ?>;
    let currentIdx = 0;
    let score = 0;
    let selectedOptions = [];

    const elements = {
        grid: document.getElementById('options-grid'),
        targetWord: document.getElementById('target-word'),
        targetMeaning: document.getElementById('target-meaning'),
        selectedCount: document.getElementById('selected-count'),
        submitBtn: document.getElementById('submit-btn'),
        progressFill: document.getElementById('progress-fill'),
        currentStep: document.getElementById('current-step'),
        feedbackOverlay: document.getElementById('feedback-overlay'),
        nextBtn: document.getElementById('next-q-btn')
    };

    function loadQuestion() {
        const q = questions[currentIdx];
        selectedOptions = [];

        elements.targetWord.innerText = q.word.toUpperCase();
        elements.targetMeaning.innerText = q.meaning ? `"${q.meaning}"` : '';
        elements.selectedCount.innerText = '0';
        elements.submitBtn.disabled = true;
        elements.feedbackOverlay.style.display = 'none';
        elements.currentStep.innerText = `Soal ${currentIdx + 1} dari ${questions.length}`;
        elements.progressFill.style.width = `${((currentIdx) / questions.length) * 100}%`;

        // Render options
        elements.grid.innerHTML = '';
        q.options.forEach(opt => {
            const card = document.createElement('div');
            card.className = 'option-card';
            card.innerText = opt;
            card.onclick = () => toggleOption(card, opt);
            elements.grid.appendChild(card);
        });
    }

    function toggleOption(card, opt) {
        if (card.classList.contains('selected')) {
            card.classList.remove('selected');
            selectedOptions = selectedOptions.filter(x => x !== opt);
        } else {
            if (selectedOptions.length >= 3) return;
            card.classList.add('selected');
            selectedOptions.push(opt);
        }

        elements.selectedCount.innerText = selectedOptions.length;
        elements.submitBtn.disabled = selectedOptions.length < 3;
    }

    elements.submitBtn.onclick = () => {
        const q = questions[currentIdx];
        const cards = elements.grid.querySelectorAll('.option-card');

        let correctCount = 0;
        selectedOptions.forEach(opt => {
            if (q.correct.includes(opt)) correctCount++;
        });

        // Show all correct ones in the grid
        cards.forEach(card => {
            const opt = card.innerText;
            if (q.correct.includes(opt)) {
                card.classList.add('correct');
            } else if (selectedOptions.includes(opt) && !q.correct.includes(opt)) {
                card.classList.add('wrong');
            }
        });

        const isWin = correctCount === 3;
        if (isWin) score += 10;

        showFeedback(isWin, q.correct);
    };

    function showFeedback(isWin, correctAnswers) {
        const title = document.getElementById('feedback-title');
        const icon = document.getElementById('feedback-icon');
        const msg = document.getElementById('feedback-msg');

        if (isWin) {
            title.innerText = 'Luar Biasa!';
            icon.innerHTML = '<i class="fas fa-check-circle" style="color: var(--quiz-success);"></i>';
            msg.innerText = 'Anda menemukan semua sinonim dengan sempurna.';
            score += 5; // Bonus
        } else {
            title.innerText = 'Kurang Tepat';
            icon.innerHTML = '<i class="fas fa-times-circle" style="color: var(--quiz-error);"></i>';
            msg.innerText = `Jawaban yang benar adalah: ${correctAnswers.join(', ')}`;
        }

        elements.feedbackOverlay.style.display = 'flex';
        elements.nextBtn.innerText = currentIdx === questions.length - 1 ? 'Lihat Hasil Akhir' : 'Lanjut ke Kata Berikutnya';
    }

    elements.nextBtn.onclick = () => {
        if (currentIdx < questions.length - 1) {
            currentIdx++;
            loadQuestion();
        } else {
            showFinalResult();
        }
    };

    function showFinalResult() {
        const container = document.querySelector('.synonym-quiz-container');
        const totalPossible = questions.length * 15;
        const rank = score > totalPossible * 0.8 ? 'Grandmaster' : (score > totalPossible * 0.5 ? 'Expert' : 'Learner');

        container.innerHTML = `
            <div style="text-align: center; padding: 40px 0;">
                <i class="fas fa-trophy" style="font-size: 6rem; color: #fbbf24; margin-bottom: 2rem;"></i>
                <h2 style="font-size: 3rem; font-weight: 900;">Kuis Selesai!</h2>
                <div style="font-size: 5rem; font-weight: 900; color: var(--quiz-primary); margin-bottom: 1rem;">${score}</div>
                <p style="font-size: 1.5rem; color: var(--text-secondary); margin-bottom: 2rem;">Peringkat Anda: <strong>${rank}</strong></p>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button onclick="location.reload()" class="btn btn-primary btn-lg">Main Lagi</button>
                    <a href="synonyms.php" class="btn btn-secondary btn-lg">Keluar</a>
                </div>
            </div>
        `;
    }

    loadQuestion();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>