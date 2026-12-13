<?php
$pageTitle = 'Synonyms';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$search = $_GET['search'] ?? '';

// Fetch Data for Grid
$sql = "SELECT * FROM synonyms WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (word LIKE ? OR synonyms LIKE ? OR meaning LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY word ASC";
$synonymsList = fetchAll($sql, $params);

// Fetch All Data for Quiz Distractors
$allData = fetchAll("SELECT word, synonyms, meaning FROM synonyms");

// Prepare Quiz Questions (15 max)
$quizQuestions = [];
if (count($allData) >= 5) {
    shuffle($allData);
    $quizPool = array_slice($allData, 0, 15);
    foreach ($quizPool as $item) {
        $correctSyns = array_map('trim', explode(',', $item['synonyms']));
        shuffle($correctSyns);
        $targetCorrect = array_slice($correctSyns, 0, 3);

        $distractors = [];
        $otherEntries = array_filter($allData, fn($x) => $x['word'] !== $item['word']);
        shuffle($otherEntries);
        foreach ($otherEntries as $oe) {
            if (count($distractors) >= 6)
                break;
            $oeSyns = array_map('trim', explode(',', $oe['synonyms']));
            $distractors[] = $oeSyns[array_rand($oeSyns)];
        }

        $options = array_merge($targetCorrect, $distractors);
        $options = array_unique($options);
        while (count($options) < 8) {
            $pool = ['fast', 'happy', 'sad', 'big', 'small', 'smart', 'brave', 'calm'];
            $options[] = $pool[array_rand($pool)];
            $options = array_unique($options);
        }
        shuffle($options);

        $quizQuestions[] = [
            'word' => $item['word'],
            'meaning' => $item['meaning'],
            'correct' => $targetCorrect,
            'options' => $options
        ];
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/synonyms.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/speech.css?v=<?php echo time(); ?>">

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
        background: linear-gradient(90deg, var(--quiz-primary), var(--quiz-secondary));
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
        border: 2px solid var(--quiz-primary);
        margin-bottom: 15px;
    }

    .target-word {
        font-size: 3rem;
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
        padding: 20px;
        border-radius: 16px;
        font-size: 1.2rem;
        font-weight: 700;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        color: var(--text-primary);
    }

    .option-card.selected {
        background: var(--quiz-primary);
        color: white;
        border-color: var(--quiz-primary);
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
        padding: 20px;
    }

    [data-theme="dark"] .feedback-overlay {
        background: rgba(15, 23, 42, 0.95);
    }

    .btn-quiz-submit {
        background: linear-gradient(135deg, var(--quiz-primary), var(--quiz-secondary));
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 12px;
        font-weight: 700;
        cursor: pointer;
    }
</style>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Synonyms</span>
            </nav>
            <h1 class="page-title">Synonyms Explorer</h1>
            <p class="page-subtitle">Perkaya kosakata Anda dengan padanan kata (Sinonim)</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="search-section animate-fade-in-up">
        <div class="search-field">
            <h3 style="margin-bottom: 0.5rem; font-size: 1.1rem;">Cari Kata</h3>
            <div class="search-input-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" class="search-input" id="search-input" placeholder="e.g. Big, Happy..."
                    value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        <div style="display: flex; align-items: flex-end; gap: 10px;">
            <button class="btn btn-primary" id="btn-search" onclick="doSearch()" style="height: 48px;">Cari
                Synonyms</button>
            <button class="btn btn-secondary" id="btn-toggle-learn" onclick="toggleMode('learn')" style="height: 48px;">
                <i class="fas fa-graduation-cap"></i> Mode Belajar
            </button>
            <button class="btn btn-accent" id="btn-toggle-challenge" onclick="toggleMode('challenge')"
                style="height: 48px; min-width: 140px; border-radius: 12px; border: none; background: linear-gradient(135deg, #a855f7, #ec4899); color: white; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-trophy"></i> Tantangan
            </button>
        </div>
    </div>

    <!-- Grid View -->
    <div id="grid-view">
        <?php if (empty($synonymsList)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fas fa-search"></i></div>
                <h3>Kata tidak ditemukan</h3>
            </div>
        <?php else: ?>
            <div class="synonyms-grid">
                <?php foreach ($synonymsList as $item):
                    $syns = array_map('trim', explode(',', $item['synonyms']));
                    ?>
                    <div class="synonym-card animate-fade-in-up" onclick="this.classList.toggle('flipped')">
                        <div class="synonym-card-inner">
                            <div class="synonym-card-front">
                                <h2 class="synonym-word"><?php echo htmlspecialchars($item['word']); ?></h2>
                                <div class="flip-icon"><i class="fas fa-hand-pointer"></i> Tap to flip</div>
                            </div>
                            <div class="synonym-card-back">
                                <h3 style="color: white; margin-bottom: 0.5rem;">Synonyms</h3>
                                <p class="synonym-meaning"
                                    style="font-size: 0.9rem; color: rgba(255, 255, 255, 0.9); font-style: italic; margin-bottom: 1rem;">
                                    <?php echo htmlspecialchars($item['meaning']); ?>
                                </p>
                                <div class="synonym-list">
                                    <?php foreach ($syns as $syn): ?><span
                                            class="synonym-tag"><?php echo htmlspecialchars($syn); ?></span><?php endforeach; ?>
                                </div>
                                <div class="synonym-actions">
                                    <button class="synonym-btn"
                                        onclick="event.stopPropagation(); speak('<?php echo addslashes($item['word']); ?>');"><i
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
    <div id="learn-view" class="synonym-learning-container">
        <div class="synonym-card" id="learning-card" style="max-width: 400px; margin: auto;"
            onclick="this.classList.toggle('flipped')">
            <div class="synonym-card-inner">
                <div class="synonym-card-front">
                    <h2 class="synonym-word" id="fc-word">---</h2>
                    <div class="flip-icon"><i class="fas fa-hand-pointer"></i> Tap to flip</div>
                </div>
                <div class="synonym-card-back">
                    <div class="synonym-list" id="fc-synonyms-list"></div>
                    <p class="synonym-meaning" id="fc-meaning">---</p>
                    <button class="synonym-btn" id="fc-audio" onclick="event.stopPropagation();"><i
                            class="fas fa-volume-up"></i></button>
                </div>
            </div>
        </div>
        <div class="flashcard-nav">
            <button class="btn btn-secondary" onclick="prevCard()"><i class="fas fa-chevron-left"></i></button>
            <span class="nav-counter"><span id="current-idx">1</span> / <?php echo count($synonymsList); ?></span>
            <button class="btn btn-primary" onclick="nextCard()"><i class="fas fa-chevron-right"></i></button>
        </div>
    </div>

    <!-- Challenge View -->
    <div id="challenge-view" class="synonym-quiz-container">
        <div class="quiz-progress-bar">
            <div id="progress-fill" class="quiz-progress-fill"></div>
        </div>
        <div id="quiz-content">
            <div class="question-header">
                <div class="target-word-box">
                    <h2 id="target-word" class="target-word">Loding...</h2>
                </div>
                <p class="instruction-text">Pilih 3 sinonim yang tepat</p>
            </div>
            <div id="options-grid" class="options-grid"></div>
            <div class="quiz-footer">
                <div class="instruction-text">Terpilih: <span id="selected-count">0</span> / 3</div>
                <button id="submit-quiz-btn" class="btn-quiz-submit" disabled onclick="submitQuiz()">Konfirmasi</button>
            </div>
        </div>
        <div id="feedback-overlay" class="feedback-overlay">
            <div id="feedback-icon" style="font-size: 4rem; margin-bottom: 1rem;"></div>
            <h2 id="feedback-title" style="font-weight: 900; margin-bottom: 0.5rem;"></h2>
            <p id="feedback-msg" style="color: var(--text-secondary); margin-bottom: 1.5rem;"></p>
            <button class="btn-quiz-submit" onclick="nextQuizQuestion()">Lanjut</button>
        </div>
    </div>
</div>

<script>
    const synonymsData = <?php echo json_encode($synonymsList); ?>;
    const quizQuestions = <?php echo json_encode($quizQuestions); ?>;
    let currentMode = 'grid';
    let currentIdx = 0;
    let quizIdx = 0;
    let quizScore = 0;
    let selectedOptions = [];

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

    // Flashcard Logic
    function updateFlashcard() {
        if (synonymsData.length === 0) return;
        const item = synonymsData[currentIdx];
        document.getElementById('fc-word').textContent = item.word;
        document.getElementById('fc-meaning').textContent = item.meaning || '';
        const list = document.getElementById('fc-synonyms-list');
        list.innerHTML = item.synonyms.split(',').map(s => `<span class="synonym-tag">${s.trim()}</span>`).join('');
        document.getElementById('current-idx').textContent = currentIdx + 1;
        document.getElementById('learning-card').classList.remove('flipped');
        document.getElementById('fc-audio').onclick = (e) => { e.stopPropagation(); speak(item.word); };
    }
    function nextCard() { currentIdx = (currentIdx + 1) % synonymsData.length; updateFlashcard(); }
    function prevCard() { currentIdx = (currentIdx - 1 + synonymsData.length) % synonymsData.length; updateFlashcard(); }

    // Quiz Logic
    function startQuiz() {
        if (quizQuestions.length === 0) {
            alert('Data tidak cukup untuk tantangan.');
            toggleMode('grid');
            return;
        }
        quizIdx = 0; quizScore = 0;
        loadQuizQuestion();
    }
    function loadQuizQuestion() {
        const q = quizQuestions[quizIdx];
        selectedOptions = [];
        document.getElementById('target-word').innerText = q.word.toUpperCase();
        document.getElementById('selected-count').innerText = '0';
        document.getElementById('submit-quiz-btn').disabled = true;
        document.getElementById('feedback-overlay').style.display = 'none';
        document.getElementById('progress-fill').style.width = `${(quizIdx / quizQuestions.length) * 100}%`;

        const grid = document.getElementById('options-grid');
        grid.innerHTML = '';
        q.options.forEach(opt => {
            const card = document.createElement('div');
            card.className = 'option-card'; card.innerText = opt;
            card.onclick = () => {
                if (card.classList.contains('selected')) {
                    card.classList.remove('selected');
                    selectedOptions = selectedOptions.filter(o => o !== opt);
                } else if (selectedOptions.length < 3) {
                    card.classList.add('selected');
                    selectedOptions.push(opt);
                }
                document.getElementById('selected-count').innerText = selectedOptions.length;
                document.getElementById('submit-quiz-btn').disabled = selectedOptions.length < 3;
            };
            grid.appendChild(card);
        });
    }
    function submitQuiz() {
        const q = quizQuestions[quizIdx];
        const cards = document.querySelectorAll('.option-card');
        let correctCount = 0;
        selectedOptions.forEach(o => { if (q.correct.includes(o)) correctCount++; });

        cards.forEach(c => {
            if (q.correct.includes(c.innerText)) c.classList.add('correct');
            else if (selectedOptions.includes(c.innerText)) c.classList.add('wrong');
        });

        const isWin = correctCount === 3;
        if (isWin) quizScore += 10;

        const overlay = document.getElementById('feedback-overlay');
        document.getElementById('feedback-title').innerText = isWin ? 'Bagus!' : 'Kurang Tepat';
        document.getElementById('feedback-icon').innerHTML = isWin ? '<i class="fas fa-check-circle" style="color:var(--quiz-success)"></i>' : '<i class="fas fa-times-circle" style="color:var(--quiz-error)"></i>';
        document.getElementById('feedback-msg').innerText = isWin ? 'Semua sinonim ditemukan.' : `Jawaban benar: ${q.correct.join(', ')}`;
        overlay.style.display = 'flex';
    }
    function nextQuizQuestion() {
        quizIdx++;
        if (quizIdx < quizQuestions.length) loadQuizQuestion();
        else showFinalScore();
    }
    function showFinalScore() {
        document.getElementById('challenge-view').innerHTML = `<div style="text-align:center; padding:50px;">
            <i class="fas fa-trophy" style="font-size:5rem; color:#fbbf24; margin-bottom:1rem;"></i>
            <h2>Kuis Selesai!</h2>
            <div style="font-size:4rem; font-weight:900; color:var(--quiz-primary);">${quizScore}</div>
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