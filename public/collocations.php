<?php
$pageTitle = 'English Collocations';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$search = $_GET['search'] ?? '';

// Self-healing: Ensure table exists
try {
    $conn = getConnection();
    $conn->exec("CREATE TABLE IF NOT EXISTS collocations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        collocation VARCHAR(255) NOT NULL,
        meaning TEXT NOT NULL,
        example TEXT,
        category VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {
    // Silent fail
}

// Fetch Data for Grid
$sql = "SELECT * FROM collocations WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (collocation LIKE ? OR meaning LIKE ? OR example LIKE ? OR category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY collocation ASC";
$collocationsList = fetchAll($sql, $params);

// Fetch All Data for Quiz Distractors
$allData = fetchAll("SELECT collocation, meaning, example FROM collocations");

// Prepare Quiz Questions (15 max)
$quizQuestions = [];
if (count($allData) >= 4) {
    shuffle($allData);
    $quizPool = array_slice($allData, 0, 15);
    foreach ($quizPool as $item) {
        $correctMeaning = $item['meaning'];
        $distractors = [];
        $otherEntries = array_filter($allData, fn($x) => $x['collocation'] !== $item['collocation']);
        shuffle($otherEntries);
        foreach ($otherEntries as $oe) {
            if (count($distractors) >= 7)
                break;
            $distractors[] = $oe['meaning'];
        }
        $options = array_merge([$correctMeaning], $distractors);
        $options = array_unique($options);
        while (count($options) < 8) {
            $options[] = "Contoh arti pengalih lainnya.";
            $options = array_unique($options);
        }
        shuffle($options);

        $quizQuestions[] = [
            'word' => $item['collocation'],
            'example' => $item['example'],
            'correct' => [$correctMeaning],
            'options' => $options
        ];
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/idioms.css?v=<?php echo time(); ?>">

<style>
    :root {
        --quiz-phi: #6366f1;
        --quiz-sigma: #8b5cf6;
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
        display: none;
    }

    .quiz-progress-bar {
        height: 8px;
        background: var(--bg-tertiary);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 30px;
    }

    .quiz-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #a855f7, #ec4899);
        width: 0%;
        transition: width 0.3s ease;
    }

    .question-header {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-bottom: 30px;
    }

    .target-word-box {
        display: inline-block;
        padding: 15px 40px;
        background: var(--bg-secondary);
        border-radius: 20px;
        border: 2px solid #a855f7;
        margin-bottom: 15px;
    }

    .target-phrase {
        font-size: 2.5rem;
        font-weight: 900;
        color: var(--text-primary);
        margin: 0;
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
        padding: 15px 20px;
        border-radius: 16px;
        font-size: 1rem;
        font-weight: 600;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 70px;
    }

    .option-card.selected {
        background: #a855f7;
        color: white;
        border-color: #a855f7;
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
        backdrop-filter: blur(5px);
        padding: 40px;
    }

    [data-theme="dark"] .feedback-overlay {
        background: rgba(15, 23, 42, 0.95);
    }

    .btn-quiz-submit {
        background: linear-gradient(135deg, #a855f7, #ec4899);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    @media (max-width: 768px) {
        .options-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Collocations</span>
            </nav>
            <h1 class="page-title">English Collocations</h1>
            <p class="page-subtitle">Pelajari pasangan kata yang alami untuk berbicara seperti penutur asli</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="search-section animate-fade-in-up">
        <div class="search-field">
            <h3 style="margin-bottom: 0.5rem; font-size: 1.1rem;">Cari Collocation</h3>
            <div class="search-input-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" class="search-input" id="search-input" placeholder="e.g. make a decision..."
                    value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        <div style="display: flex; align-items: flex-end; gap: 10px;">
            <button class="btn btn-primary" onclick="doSearch()" style="height: 48px;">Cari</button>
            <button class="btn btn-secondary" id="btn-toggle-learn" onclick="toggleMode('learn')" style="height: 48px;">
                <i class="fas fa-graduation-cap"></i> Mode Belajar
            </button>
            <button class="btn btn-accent" id="btn-toggle-challenge" onclick="toggleMode('challenge')"
                style="height: 48px; border-radius: 12px; background: linear-gradient(135deg, #a855f7, #ec4899); color: white; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; border: none; padding: 0 20px;">
                <i class="fas fa-trophy"></i> Tantangan
            </button>
        </div>
    </div>

    <!-- Grid Layout -->
    <div id="grid-view">
        <?php if (empty($collocationsList)): ?>
            <div class="empty-state">
                <h3>Collocation tidak ditemukan</h3>
            </div>
        <?php else: ?>
            <div class="idioms-grid">
                <?php foreach ($collocationsList as $i => $item): ?>
                    <div class="idiom-flip-card animate-fade-in-up" onclick="this.classList.toggle('flipped')">
                        <div class="idiom-flip-card-inner">
                            <div class="idiom-flip-card-front">
                                <h2 class="idiom-phrase-large">
                                    <?php echo htmlspecialchars($item['collocation']); ?>
                                </h2>
                                <div class="flip-icon"><i class="fas fa-hand-pointer"></i> Tap to flip</div>
                            </div>
                            <div class="idiom-flip-card-back">
                                <p class="idiom-meaning-text">
                                    <?php echo htmlspecialchars($item['meaning']); ?>
                                </p>
                                <?php if ($item['example']): ?>
                                    <p class="idiom-example-text" style="font-size: 0.9rem; margin-top: 5px;">
                                        "
                                        <?php echo htmlspecialchars($item['example']); ?>"
                                    </p>
                                <?php endif; ?>
                                <div class="card-actions">
                                    <button class="action-btn"
                                        onclick="event.stopPropagation(); speak('<?php echo addslashes($item['collocation']); ?>');"><i
                                            class="fas fa-volume-up"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Learn View -->
    <div id="learn-view" class="idiom-learning-container" style="display:none;">
        <div class="idiom-flip-card" id="learning-card" style="max-width:500px; margin:auto; height:350px;"
            onclick="this.classList.toggle('flipped')">
            <div class="idiom-flip-card-inner">
                <div class="idiom-flip-card-front">
                    <h2 class="idiom-phrase-large" id="fc-phrase">---</h2>
                    <div class="flip-icon"><i class="fas fa-hand-pointer"></i> Tap to flip</div>
                </div>
                <div class="idiom-flip-card-back">
                    <p class="idiom-meaning-text" id="fc-meaning">---</p>
                    <p class="idiom-example-text" id="fc-example">---</p>
                    <button class="action-btn" id="fc-audio" onclick="event.stopPropagation();"><i
                            class="fas fa-volume-up"></i></button>
                </div>
            </div>
        </div>
        <div class="flashcard-nav">
            <button class="btn btn-secondary" onclick="prevCard()"><i class="fas fa-chevron-left"></i></button>
            <span class="nav-counter"><span id="current-idx">1</span> /
                <?php echo count($collocationsList); ?>
            </span>
            <button class="btn btn-primary" onclick="nextCard()"><i class="fas fa-chevron-right"></i></button>
        </div>
    </div>

    <!-- Challenge View -->
    <div id="challenge-view" class="idiom-quiz-container">
        <div class="quiz-progress-bar">
            <div id="progress-fill" class="quiz-progress-fill"></div>
        </div>
        <div id="quiz-content">
            <div class="question-header">
                <div class="target-word-box">
                    <h2 id="target-phrase" class="target-phrase">Loding...</h2>
                </div>
                <p id="target-example" style="font-style: italic; color: var(--text-secondary); margin-bottom: 20px;">
                </p>
                <p class="instruction-text">Apa arti dari collocation di atas?</p>
            </div>
            <div id="options-grid" class="options-grid"></div>
            <div class="quiz-footer">
                <div class="instruction-text">Status: <span id="status-text">Belum memilih</span></div>
                <button id="submit-quiz-btn" class="btn-quiz-submit" disabled onclick="submitQuiz()">Konfirmasi</button>
            </div>
        </div>
        <div id="feedback-overlay" class="feedback-overlay">
            <div id="feedback-icon" style="font-size: 5rem; margin-bottom: 1rem;"></div>
            <h2 id="feedback-title" style="font-weight: 900; margin-bottom: 1rem;"></h2>
            <p id="feedback-msg" style="color: var(--text-secondary); margin-bottom: 2rem;"></p>
            <button class="btn-quiz-submit" onclick="nextQuizQuestion()">Lanjut</button>
        </div>
    </div>
</div>

<script>
    const collocationsData = <?php echo json_encode($collocationsList); ?>;
    const quizQuestions = <?php echo json_encode($quizQuestions); ?>;
    let currentMode = 'grid';
    let currentIdx = 0;
    let quizIdx = 0;
    let quizScore = 0;
    let selectedOption = null;

    function toggleMode(mode) {
        if (currentMode === mode) currentMode = 'grid';
        else currentMode = mode;

        document.getElementById('grid-view').style.display = currentMode === 'grid' ? 'block' : 'none';
        document.getElementById('learn-view').style.display = currentMode === 'learn' ? 'block' : 'none';
        document.getElementById('challenge-view').style.display = currentMode === 'challenge' ? 'block' : 'none';

        const btnLearn = document.getElementById('btn-toggle-learn');
        const btnChallenge = document.getElementById('btn-toggle-challenge');

        btnLearn.innerHTML = currentMode === 'learn' ? '<i class="fas fa-th"></i> Mode Daftar' : '<i class="fas fa-graduation-cap"></i> Mode Belajar';
        btnChallenge.innerHTML = currentMode === 'challenge' ? '<i class="fas fa-th"></i> Mode Daftar' : '<i class="fas fa-trophy"></i> Tantangan';

        if (currentMode === 'learn') updateFlashcard();
        if (currentMode === 'challenge') startQuiz();
    }

    function updateFlashcard() {
        if (collocationsData.length === 0) return;
        const item = collocationsData[currentIdx];
        document.getElementById('fc-phrase').textContent = item.collocation;
        document.getElementById('fc-meaning').textContent = item.meaning;
        document.getElementById('fc-example').textContent = item.example ? `"${item.example}"` : "";
        document.getElementById('current-idx').textContent = currentIdx + 1;
        document.getElementById('learning-card').classList.remove('flipped');
        document.getElementById('fc-audio').onclick = (e) => { e.stopPropagation(); speak(item.collocation); };
    }
    function nextCard() { currentIdx = (currentIdx + 1) % collocationsData.length; updateFlashcard(); }
    function prevCard() { currentIdx = (currentIdx - 1 + collocationsData.length) % collocationsData.length; updateFlashcard(); }

    function startQuiz() {
        if (quizQuestions.length === 0) { alert('Data tidak cukup.'); toggleMode('grid'); return; }
        quizIdx = 0; quizScore = 0; loadQuizQuestion();
    }
    function loadQuizQuestion() {
        const q = quizQuestions[quizIdx];
        selectedOption = null;
        document.getElementById('target-phrase').innerText = q.word;
        document.getElementById('target-example').innerText = q.example ? `Example: "${q.example}"` : '';
        document.getElementById('status-text').innerText = 'Belum memilih';
        document.getElementById('submit-quiz-btn').disabled = true;
        document.getElementById('feedback-overlay').style.display = 'none';
        document.getElementById('progress-fill').style.width = `${(quizIdx / quizQuestions.length) * 100}%`;

        const grid = document.getElementById('options-grid');
        grid.innerHTML = '';
        q.options.forEach(opt => {
            const card = document.createElement('div');
            card.className = 'option-card'; card.innerText = opt;
            card.onclick = () => {
                document.querySelectorAll('.option-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                selectedOption = opt;
                document.getElementById('status-text').innerText = 'Terpilih';
                document.getElementById('submit-quiz-btn').disabled = false;
            };
            grid.appendChild(card);
        });
    }
    function submitQuiz() {
        const q = quizQuestions[quizIdx];
        const isWin = q.correct.includes(selectedOption);
        if (isWin) quizScore += 10;
        document.querySelectorAll('.option-card').forEach(c => {
            if (q.correct.includes(c.innerText)) c.classList.add('correct');
            else if (c.innerText === selectedOption) c.classList.add('wrong');
        });
        const overlay = document.getElementById('feedback-overlay');
        document.getElementById('feedback-title').innerText = isWin ? 'Bagus Sekali!' : 'Kurang Tepat';
        document.getElementById('feedback-icon').innerHTML = isWin ? '<i class="fas fa-check-circle" style="color:var(--quiz-success)"></i>' : '<i class="fas fa-times-circle" style="color:var(--quiz-error)"></i>';
        document.getElementById('feedback-msg').innerText = isWin ? 'Jawaban Anda benar.' : `Arti yang benar: "${q.correct[0]}"`;
        overlay.style.display = 'flex';
    }
    function nextQuizQuestion() {
        quizIdx++;
        if (quizIdx < quizQuestions.length) loadQuizQuestion();
        else showFinalScore();
    }
    function showFinalScore() {
        document.getElementById('challenge-view').innerHTML = `<div style="text-align:center; padding:50px;">
            <i class="fas fa-trophy" style="font-size:6rem; color:#fbbf24; margin-bottom:1rem;"></i>
            <h2>Kuis Selesai!</h2>
            <div style="font-size:5rem; font-weight:900; color:#a855f7;">${quizScore}</div>
            <button class="btn-quiz-submit" style="margin-top:2rem;" onclick="location.reload()">Selesai</button>
        </div>`;
    }

    function doSearch() {
        const val = document.getElementById('search-input').value;
        const url = new URL(window.location.href);
        if (val) url.searchParams.set('search', val); else url.searchParams.delete('search');
        window.location.href = url.toString();
    }
    function speak(text) {
        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(text);
        } else if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.lang = 'en-US';
            u.rate = 0.8;
            u.pitch = 1.1;

            const voices = window.speechSynthesis.getVoices();
            let voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Google') && v.name.includes('US'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Zira'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && (v.name.includes('Aria') || v.name.includes('Jenny') || v.name.includes('Natural')));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Female'));
            if (!voice) voice = voices.find(v => v.lang.includes('en-US') && !v.name.includes('David') && !v.name.includes('Mark') && !v.name.includes('Male'));

            if (voice) u.voice = voice;

            window.speechSynthesis.speak(u);
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>