<?php
/**
 * Public Writing Practice - AI Assistant Integrated
 */
$pageTitle = 'Writing Practice AI';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/Gamification.php';

$sessionId = getSessionId();

// Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_practice'])) {
    $title = trim($_POST['title'] ?? 'Untitled Practice');
    $content = trim($_POST['content'] ?? '');
    $score = intval($_POST['hidden_score'] ?? 0);

    if ($content) {
        query("INSERT INTO notes (title, content) VALUES (?, ?)", [$title, $content]);

        // Gamification: Give XP for practicing
        $xpPoints = 20;
        if ($score >= 80)
            $xpPoints += 10;
        Gamification::logActivity('writing_practice', $xpPoints);

        setFlash('success', "Practice saved! +$xpPoints XP earned.");
        header('Location: writing.php');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Add Specialized CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/writing.css?v=<?php echo time(); ?>">

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">AI Writing</span>
            </nav>
            <h1 class="page-title">AI Writing Assistant</h1>
            <p class="page-subtitle">Tulis, Analisis, dan Tingkatkan kemampuan menulis Anda dengan AI</p>
        </div>
    </div>
</div>

<div class="container writing-container">
    <div style="display: grid; grid-template-columns: 1fr 340px; gap: 40px;">
        <!-- Editor Area -->
        <div class="main-editor-section">
            <div class="card editor-wrapper animate-fade-in-up">
                <!-- Loading Overlay -->
                <div class="ai-loading-overlay" id="aiLoading">
                    <div class="ai-pulse"></div>
                    <h3 style="margin: 0; color: var(--primary-600);">AI Sedang Menganalisis...</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">Memeriksa tata bahasa dan gaya penulisan
                    </p>
                </div>

                <div style="padding: 30px;">
                    <form method="POST" id="writingForm">
                        <div style="display: flex; flex-direction: column; gap: 15px; margin-bottom: 25px;">
                            <div style="display: flex; gap: 15px; align-items: stretch;">
                                <input type="text" name="title" id="writingTitle" class="form-input"
                                    placeholder="Ketik Judul Tugas atau Pilih Topik..."
                                    style="font-size: 1.25rem; font-weight: 700; border: 1px solid var(--border-light); border-left: 5px solid var(--primary-500); border-radius: 12px; padding: 12px 20px; background: var(--bg-secondary); flex: 1; color: var(--text-primary); transition: all 0.3s ease;"
                                    required>

                                <select id="promptSelector" class="form-select"
                                    style="width: auto; min-width: 240px; border-radius: 12px; background: var(--bg-secondary); border: 1px solid var(--border-light);">
                                    <option value="">Pilih Topik Latihan</option>
                                    <option value="IELTS Task 2: Environment">IELTS Task 2: Environment</option>
                                    <option value="Describe your hometown">Describe your hometown</option>
                                    <option value="The importance of learning English">The importance of learning
                                        English
                                    </option>
                                    <option value="Advantages of Remote Work">Advantages of Remote Work</option>
                                </select>
                            </div>
                        </div>

                        <div id="promptDisplay"
                            style="display: none; background: linear-gradient(135deg, var(--primary-50), transparent); padding: 20px; border-radius: 16px; margin-bottom: 25px; border-left: 5px solid var(--primary-500); box-shadow: var(--shadow-sm);">
                            <strong
                                style="display: block; margin-bottom: 8px; font-size: 0.75rem; color: var(--primary-600); text-transform: uppercase; letter-spacing: 1px; font-weight: 800;">
                                <i class="fas fa-lightbulb"></i> Topic Prompt</strong>
                            <p id="promptText"
                                style="margin: 0; font-size: 1rem; color: var(--text-primary); font-style: italic; line-height: 1.6;">
                            </p>
                        </div>

                        <textarea name="content" id="writingArea"
                            placeholder="Tulis esai Anda di sini... Minimal 10 kata untuk dianalisis."
                            style="width: 100%; min-height: 500px; border: none; outline: none; font-size: 1.15rem; line-height: 1.8; resize: none; background: transparent; color: var(--text-primary);"></textarea>

                        <input type="hidden" name="hidden_score" id="hiddenScore" value="0">
                        <input type="hidden" name="save_practice" value="1">

                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border-light);">
                            <div class="stats"
                                style="display: flex; gap: 20px; color: var(--text-tertiary); font-size: 0.9rem; font-weight: 600;">
                                <span><i class="fas fa-font" style="color: #6366f1;"></i> <span id="wordCount">0</span>
                                    words</span>
                                <span><i class="fas fa-clock" style="color: #ec4899;"></i> <span id="readTime">0</span>
                                    min read</span>
                            </div>
                            <div style="display: flex; gap: 12px;">
                                <button type="button" id="btnAnalyze" class="btn btn-secondary"
                                    style="border: 2px solid var(--primary-500); color: var(--primary-600);">
                                    <i class="fas fa-robot"></i> Analisis AI
                                </button>
                                <button type="submit" class="btn btn-primary" id="btnSubmit">
                                    <i class="fas fa-save"></i> Simpan Latihan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Feedback & Info Sidebar -->
        <div class="sidebar">
            <!-- AI Results Panel -->
            <div id="aiResults" class="ai-feedback-panel card"
                style="padding: 24px; border: 1px solid var(--primary-200);">
                <div class="ai-score-card">
                    <div class="score-circle">
                        <span id="finalScore">0</span>
                    </div>
                    <div class="score-label">Overall Proficiency</div>
                </div>

                <div class="feedback-stats">
                    <div class="feedback-stat" style="margin-bottom: 12px;">
                        <div class="stat-header">
                            <span>Grammar</span>
                            <span id="scoreGrammarText">0%</span>
                        </div>
                        <div class="stat-bar">
                            <div id="barGrammar" class="stat-fill" style="width: 0%"></div>
                        </div>
                    </div>
                    <div class="feedback-stat" style="margin-bottom: 12px;">
                        <div class="stat-header">
                            <span>Vocabulary</span>
                            <span id="scoreVocabText">0%</span>
                        </div>
                        <div class="stat-bar">
                            <div id="barVocab" class="stat-fill" style="width: 0%"></div>
                        </div>
                    </div>
                    <div class="feedback-stat">
                        <div class="stat-header">
                            <span>Coherence</span>
                            <span id="scoreCoherenceText">0%</span>
                        </div>
                        <div class="stat-bar">
                            <div id="barCoherence" class="stat-fill" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 25px;">
                    <h5 style="margin-bottom: 15px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-comment-dots" style="color: #8b5cf6;"></i> AI Suggestions
                    </h5>
                    <div id="suggestionsList" class="suggestions-list">
                        <!-- suggestions via JS -->
                    </div>
                </div>
            </div>

            <!-- Pre-analysis Info -->
            <div id="preAnalysisUI">
                <div class="card" style="padding: 24px; margin-bottom: 24px; background: var(--bg-card);">
                    <h4 style="margin-bottom: 15px;"><i class="fas fa-star" style="color: #f59e0b;"></i> Goal Tracker
                    </h4>
                    <div class="progress-bar-small"
                        style="height: 10px; background: var(--bg-tertiary); border-radius: 5px; overflow: hidden; margin-bottom: 10px;">
                        <div id="targetProgress"
                            style="width: 0%; height: 100%; background: var(--primary-500); transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
                        </div>
                    </div>
                    <p style="font-size: 0.9rem; color: var(--text-secondary);">
                        Target: <span id="currentWords">0</span> / 150 kata per hari
                    </p>
                </div>

                <div class="card tips-card">
                    <h4><i class="fas fa-lightbulb" style="color: #facc15;"></i> IELTS Writing Tips</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Gunakan <b>Transition Words</b> (e.g., Moreover, Conversely).
                        </li>
                        <li><i class="fas fa-check"></i> Pastikan ada <b>Introduction, Body, & Conclusion</b>.</li>
                        <li><i class="fas fa-check"></i> Hindari pengulangan kata yang sama.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const writingArea = document.getElementById('writingArea');
    const wordCountSpan = document.getElementById('wordCount');
    const readTimeSpan = document.getElementById('readTime');
    const targetProgress = document.getElementById('targetProgress');
    const currentWordsSpan = document.getElementById('currentWords');
    const btnAnalyze = document.getElementById('btnAnalyze');
    const aiLoading = document.getElementById('aiLoading');
    const aiResults = document.getElementById('aiResults');
    const preAnalysisUI = document.getElementById('preAnalysisUI');
    const promptSelector = document.getElementById('promptSelector');
    const promptDisplay = document.getElementById('promptDisplay');
    const promptText = document.getElementById('promptText');
    const writingTitle = document.getElementById('writingTitle');

    // Prompts Data
    const prompts = {
        "IELTS Task 2: Environment": "Some people think that environmental problems are too big for individuals to solve. To what extent do you agree or disagree?",
        "Describe your hometown": "Describe the town or city where you grew up. What were the most interesting features and how has it changed over time?",
        "The importance of learning English": "English is the global language of business and technology. Discuss why learning English is essential in the 21st century.",
        "Advantages of Remote Work": "Working from home has become common. Discuss the benefits and drawbacks for both employees and employers."
    };

    promptSelector.onchange = () => {
        const selected = promptSelector.value;
        if (selected && prompts[selected]) {
            promptDisplay.style.display = 'block';
            promptText.innerText = prompts[selected];
            writingTitle.value = selected;
        } else {
            promptDisplay.style.display = 'none';
        }
    };

    writingArea.addEventListener('input', () => {
        const text = writingArea.value.trim();
        const words = text ? text.split(/\s+/).length : 0;
        wordCountSpan.innerText = words;
        currentWordsSpan.innerText = words;
        readTimeSpan.innerText = Math.max(1, Math.ceil(words / 200));

        const progress = Math.min(100, (words / 150) * 100);
        targetProgress.style.width = progress + '%';
        targetProgress.style.background = progress >= 100 ? '#10b981' : 'var(--primary-500)';
    });

    btnAnalyze.onclick = async () => {
        const content = writingArea.value.trim();
        if (content.length < 50) {
            alert('Tulis setidaknya 50 karakter untuk analisis yang akurat.');
            return;
        }

        // Show loading
        aiLoading.style.display = 'flex';
        aiResults.classList.remove('active');

        try {
            const formData = new FormData();
            formData.append('content', content);

            const response = await fetch('<?php echo BASE_URL; ?>/process/analyze_writing.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                // Simulate taking time to analyze
                setTimeout(() => {
                    renderResults(result.data);
                    aiLoading.style.display = 'none';
                }, 1500);
            } else {
                alert('Analysis error: ' + result.message);
                aiLoading.style.display = 'none';
            }
        } catch (e) {
            console.error(e);
            aiLoading.style.display = 'none';
        }
    };

    function renderResults(data) {
        aiResults.classList.add('active');
        preAnalysisUI.style.display = 'none';

        // Animate Score
        animateValue('finalScore', 0, data.score, 1000);
        animateValue('scoreGrammarText', 0, data.stats.grammar, 1000, '%');
        animateValue('scoreVocabText', 0, data.stats.vocabulary, 1000, '%');
        animateValue('scoreCoherenceText', 0, data.stats.coherence, 1000, '%');

        document.getElementById('barGrammar').style.width = data.stats.grammar + '%';
        document.getElementById('barVocab').style.width = data.stats.vocabulary + '%';
        document.getElementById('barCoherence').style.width = data.stats.coherence + '%';

        document.getElementById('hiddenScore').value = data.score;

        // Render Suggestions
        const list = document.getElementById('suggestionsList');
        list.innerHTML = '';

        data.suggestions.forEach(s => {
            const item = document.createElement('div');
            item.className = `suggestion-item ${s.type}`;
            item.innerHTML = `
                <div class="suggestion-header">
                    <i class="fas ${s.type === 'error' ? 'fa-times-circle' : (s.type === 'warning' ? 'fa-exclamation-triangle' : 'fa-check-circle')}"></i>
                    ${s.title}
                </div>
                <div style="color: var(--text-secondary);">${s.message}</div>
            `;
            list.appendChild(item);
        });
    }

    function animateValue(id, start, end, duration, suffix = '') {
        const obj = document.getElementById(id);
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const val = Math.floor(progress * (end - start) + start);
            obj.innerHTML = val + suffix;
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>