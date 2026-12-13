<?php
$pageTitle = 'Idiom Challenge';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Fetch all idioms
$allData = fetchAll("SELECT phrase, meaning, example FROM idioms");

if (count($allData) < 4) {
    require_once __DIR__ . '/../includes/header.php';
    echo '<div class="container" style="padding: 100px 0; text-align: center;">
            <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #fbbf24; margin-bottom: 2rem;"></i>
            <h2>Data tidak cukup</h2>
            <p>Anda perlu setidaknya 4 idiom di database untuk memulai kuis ini.</p>
            <a href="idioms.php" class="btn btn-primary">Kembali</a>
          </div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Prepare questions
$questions = [];
shuffle($allData);
$limitedData = array_slice($allData, 0, 15); // 15 questions per session

foreach ($limitedData as $item) {
    $correctMeaning = $item['meaning'];

    // Build distractor pool (meanings from other idioms entries)
    $distractors = [];
    $otherEntries = array_filter($allData, fn($x) => $x['phrase'] !== $item['phrase']);
    shuffle($otherEntries);

    foreach ($otherEntries as $oe) {
        if (count($distractors) >= 7)
            break;
        $distractors[] = $oe['meaning'];
    }

    // Combine and shuffle options
    $options = array_merge([$correctMeaning], $distractors);
    $options = array_unique($options);

    // Fill up to 8 if necessary (though with enough data it should be fine)
    while (count($options) < 8) {
        $options[] = "Contoh arti pengalih untuk idiom ini.";
        $options = array_unique($options);
    }
    shuffle($options);

    $questions[] = [
        'word' => $item['phrase'],
        'example' => $item['example'],
        'correct' => [$correctMeaning], // Array format to reuse UI logic if needed
        'options' => $options
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    :root {
        --quiz-primary: #6366f1;
        --quiz-secondary: #8b5cf6;
        --quiz-success: #10b981;
        --quiz-error: #ef4444;
    }

    .idiom-quiz-container {
        max-width: 900px;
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
        font-size: 2.5rem;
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
        font-size: 1.1rem;
        font-weight: 600;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        color: var(--text-primary);
        user-select: none;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 80px;
    }

    .option-card:hover {
        transform: translateY(-3px);
        border-color: var(--quiz-primary);
        box-shadow: 0 10px 20px rgba(99, 102, 241, 0.1);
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

    .btn-submit {
        background: linear-gradient(135deg, var(--quiz-primary), var(--quiz-secondary));
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s;
        box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
    }

    .btn-submit:hover:not(:disabled) {
        transform: scale(1.05);
        box-shadow: 0 15px 30px rgba(99, 102, 241, 0.5);
    }

    .btn-submit:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .feedback-overlay {
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.95);
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 10;
        text-align: center;
        padding: 40px;
        backdrop-filter: blur(5px);
    }

    [data-theme="dark"] .feedback-overlay {
        background: rgba(15, 23, 42, 0.95);
    }

    .feedback-icon {
        font-size: 5rem;
        margin-bottom: 1.5rem;
    }

    @media (max-width: 768px) {
        .options-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container" style="padding: 40px 0;">
    <div style="text-align: center; margin-bottom: 2rem; position: relative;">
        <h1 style="font-weight: 900; margin: 0;">Idiom Discovery</h1>
        <a href="idioms.php" class="btn btn-secondary"
            style="position: absolute; right: 0; top: 50%; transform: translateY(-50%);">
            <i class="fas fa-times"></i> Tutup Kuis
        </a>
    </div>

    <div class="idiom-quiz-container">
        <div class="quiz-progress-wrapper">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span id="current-step" class="instruction-text">Soal 1 dari 15</span>
                <span id="target-count" class="instruction-text" style="color: var(--quiz-primary);">Pilih arti yang
                    benar</span>
            </div>
            <div class="quiz-progress-bar">
                <div id="progress-fill" class="quiz-progress-fill"></div>
            </div>
        </div>

        <div id="quiz-content" class="animate-fade-in">
            <div class="question-header">
                <div class="target-word-box">
                    <h2 id="target-word" class="target-word">Loding...</h2>
                </div>
                <p id="target-example" style="font-style: italic; color: var(--text-secondary); margin-top: 10px;"></p>
                <p class="instruction-text">Apa arti dari idiom di atas?</p>
            </div>

            <div id="options-grid" class="options-grid">
                <!-- Options injected by JS -->
            </div>

            <div class="quiz-footer">
                <div id="selection-status" class="instruction-text">Status: <span id="status-text">Belum memilih</span>
                </div>
                <button id="submit-btn" class="btn-submit" disabled>Konfirmasi Jawaban</button>
            </div>
        </div>

        <div id="feedback-overlay" class="feedback-overlay">
            <div id="feedback-icon" class="feedback-icon"></div>
            <h2 id="feedback-title" style="font-size: 2.5rem; font-weight: 900; margin-bottom: 1rem;"></h2>
            <p id="feedback-msg" style="font-size: 1.2rem; color: var(--text-secondary); margin-bottom: 2rem;"></p>
            <button id="next-q-btn" class="btn-submit">Lanjut ke Idiom Berikutnya</button>
        </div>
    </div>
</div>

<script>
    const questions = <?php echo json_encode($questions); ?>;
    let currentIdx = 0;
    let score = 0;
    let selectedOption = null;

    const elements = {
        grid: document.getElementById('options-grid'),
        targetWord: document.getElementById('target-word'),
        targetExample: document.getElementById('target-example'),
        statusText: document.getElementById('status-text'),
        submitBtn: document.getElementById('submit-btn'),
        progressFill: document.getElementById('progress-fill'),
        currentStep: document.getElementById('current-step'),
        feedbackOverlay: document.getElementById('feedback-overlay'),
        nextBtn: document.getElementById('next-q-btn')
    };

    function loadQuestion() {
        const q = questions[currentIdx];
        selectedOption = null;

        elements.targetWord.innerText = q.word;
        elements.targetExample.innerText = q.example ? `Example: "${q.example}"` : '';
        elements.statusText.innerText = 'Belum memilih';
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
            card.onclick = () => selectOption(card, opt);
            elements.grid.appendChild(card);
        });
    }

    function selectOption(card, opt) {
        // Clear previous selections
        const cards = elements.grid.querySelectorAll('.option-card');
        cards.forEach(c => c.classList.remove('selected'));

        card.classList.add('selected');
        selectedOption = opt;
        elements.statusText.innerText = 'Terpilih';
        elements.submitBtn.disabled = false;
    }

    elements.submitBtn.onclick = () => {
        const q = questions[currentIdx];
        const cards = elements.grid.querySelectorAll('.option-card');

        const isWin = q.correct.includes(selectedOption);
        if (isWin) score += 10;

        cards.forEach(card => {
            const opt = card.innerText;
            if (q.correct.includes(opt)) {
                card.classList.add('correct');
            } else if (opt === selectedOption && !isWin) {
                card.classList.add('wrong');
            }
        });

        showFeedback(isWin, q.correct[0]);
    };

    function showFeedback(isWin, correctAnswer) {
        const title = document.getElementById('feedback-title');
        const icon = document.getElementById('feedback-icon');
        const msg = document.getElementById('feedback-msg');

        if (isWin) {
            title.innerText = 'Bagus Sekali!';
            icon.innerHTML = '<i class="fas fa-check-circle" style="color: var(--quiz-success);"></i>';
            msg.innerText = 'Jawaban Anda benar.';
        } else {
            title.innerText = 'Kurang Tepat';
            icon.innerHTML = '<i class="fas fa-times-circle" style="color: var(--quiz-error);"></i>';
            msg.innerText = `Arti yang benar adalah: "${correctAnswer}"`;
        }

        elements.feedbackOverlay.style.display = 'flex';
        elements.nextBtn.innerText = currentIdx === questions.length - 1 ? 'Lihat Hasil Akhir' : 'Lanjut ke Idiom Berikutnya';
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
        const container = document.querySelector('.idiom-quiz-container');
        const totalPossible = questions.length * 10;
        const rank = score > totalPossible * 0.8 ? 'Native Speaker' : (score > totalPossible * 0.5 ? 'Advanced' : 'Beginner');

        container.innerHTML = `
            <div style="text-align: center; padding: 40px 0;">
                <i class="fas fa-trophy" style="font-size: 6rem; color: #fbbf24; margin-bottom: 2rem;"></i>
                <h2 style="font-size: 3rem; font-weight: 900;">Kuis Selesai!</h2>
                <div style="font-size: 5rem; font-weight: 900; color: var(--quiz-primary); margin-bottom: 1rem;">${score}</div>
                <p style="font-size: 1.5rem; color: var(--text-secondary); margin-bottom: 2rem;">Peringkat Anda: <strong>${rank}</strong></p>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button onclick="location.reload()" class="btn btn-primary btn-lg" style="padding: 15px 30px; border-radius: 12px; font-weight: 700;">Main Lagi</button>
                    <a href="idioms.php" class="btn btn-secondary btn-lg" style="padding: 15px 30px; border-radius: 12px; font-weight: 700; display: flex; align-items: center;">Keluar</a>
                </div>
            </div>
        `;
    }

    loadQuestion();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>