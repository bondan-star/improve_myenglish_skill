<?php
$pageTitle = 'Home';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Get Word of the Day
function getWordOfDay()
{
    $today = date('Y-m-d');

    // Check if we have a word for today
    $wod = fetchOne("SELECT w.*, v.word_en, v.word_id, v.pronunciation, c.name as category_name 
                     FROM word_of_day w 
                     JOIN vocabularies v ON w.vocab_id = v.id 
                     JOIN vocab_categories c ON v.category_id = c.id 
                     WHERE w.display_date = ?", [$today]);

    if (!$wod) {
        // Get a random vocabulary that hasn't been used recently
        $vocab = fetchOne("SELECT v.*, c.name as category_name 
                          FROM vocabularies v 
                          JOIN vocab_categories c ON v.category_id = c.id 
                          WHERE v.is_active = 1 
                          ORDER BY RAND() 
                          LIMIT 1");

        if ($vocab) {
            // Insert as word of the day
            query("INSERT INTO word_of_day (vocab_id, display_date) VALUES (?, ?)", [$vocab['id'], $today]);
            return $vocab;
        }
    }

    return $wod;
}

// Get categories with vocab count (fixed subquery for accuracy AND active check)
// Using explicit subquery ensures we get the count of active vocabulary per category.
$categories = fetchAll("SELECT c.*, 
                        (SELECT COUNT(*) FROM vocabularies v WHERE v.category_id = c.id AND v.is_active = 1) as vocab_count 
                        FROM vocab_categories c 
                        WHERE c.is_active = 1 
                        ORDER BY c.name");

// Get recent grammar
$recentGrammar = fetchAll("SELECT * FROM grammar WHERE is_active = 1 ORDER BY created_at DESC LIMIT 4");

// Get word of the day
$wordOfDay = getWordOfDay();

// Get stats
// Use simple COUNT(*). If is_active check fails to match user expectations, we can remove it, 
// but logically it should be there.
// If user sees 11,252 active items, and 1586 new ones. Total should be ~13k.
$totalVocab = fetchOne("SELECT COUNT(*) as count FROM vocabularies WHERE is_active = 1")['count'] ?? 0;
$totalGrammar = fetchOne("SELECT COUNT(*) as count FROM grammar WHERE is_active = 1")['count'] ?? 0;
// $totalQuizzes = fetchOne("SELECT COUNT(*) as count FROM quiz_results WHERE session_id = ?", [getSessionId()])['count'] ?? 0; 
// Fix for potential session issue if not logged in
$sessId = getSessionId();
$totalQuizzes = 0;
if ($sessId) {
    $totalQuizzes = fetchOne("SELECT COUNT(*) as count FROM quiz_results WHERE session_id = ?", [$sessId])['count'] ?? 0;
}

// Additional stats
$totalNotes = fetchOne("SELECT COUNT(*) as count FROM notes")['count'] ?? 0;
$totalResources = fetchOne("SELECT COUNT(*) as count FROM resources")['count'] ?? 0;
$totalReading = 0;
try {
    $totalReading = fetchOne("SELECT COUNT(*) as count FROM reading_passages")['count'] ?? 0;
} catch (Exception $e) {
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/Gamification.php';

$dailyChallenges = Gamification::getDailyChallenges();
?>

<style>
    @keyframes progress-shine {
        0% {
            transform: translateX(-100%);
        }

        100% {
            transform: translateX(100%);
        }
    }

    .challenge-item {
        position: relative;
        z-index: 1;
    }

    .challenge-item::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.05), transparent);
        pointer-events: none;
        z-index: -1;
    }

    [data-theme="dark"] .challenge-item::after {
        background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.1), transparent);
    }
</style>

<!-- Hero Section -->
<section class="hero" style="padding-bottom: 80px;">
    <div class="container">
        <div class="hero-content">
            <div class="hero-text">
                <div class="hero-badge">
                    <i class="fas fa-sparkles"></i>
                    <span>Belajar Bahasa Inggris dengan Mudah</span>
                </div>
                <h1 class="hero-title">
                    Master Your <span>English</span> Skills Today
                </h1>
                <p class="hero-description">
                    Tingkatkan kemampuan Grammar dan Vocabulary Anda dengan materi terstruktur,
                    quiz interaktif, dan fitur audio pronunciation.
                </p>
                <div class="hero-buttons">
                    <a href="vocabulary.php" class="btn btn-white btn-lg">
                        <i class="fas fa-play"></i> Mulai Belajar
                    </a>
                    <a href="quiz.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-gamepad"></i> Main Quiz
                    </a>
                </div>
            </div>

            <?php if ($wordOfDay): ?>
                <div class="hero-visual">
                    <div class="hanging-string"></div>
                    <div class="hero-card nametag-card" data-word="<?php echo htmlspecialchars($wordOfDay['word_en']); ?>">
                        <div class="card-clip"></div>
                        <div class="wod-header">
                            <span class="wod-badge">
                                <i class="fas fa-crown"></i> Word of the Day
                            </span>
                        </div>
                        <div class="wod-body">
                            <div class="wod-word"><?php echo htmlspecialchars($wordOfDay['word_en']); ?></div>
                            <?php if (!empty($wordOfDay['pronunciation'])): ?>
                                <div class="wod-pronunciation"><?php echo htmlspecialchars($wordOfDay['pronunciation']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="wod-meaning"><?php echo htmlspecialchars($wordOfDay['word_id']); ?></div>
                        </div>
                        <div class="wod-footer">
                            <button class="wod-play-btn mini-audio"
                                data-word="<?php echo htmlspecialchars($wordOfDay['word_en']); ?>"
                                title="Play pronunciation">
                                <i class="fas fa-volume-up"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section style="margin-top: -20px; position: relative; z-index: 20; margin-bottom: 40px;">
    <div class="container">
        <div class="stats-grid">
            <a href="vocabulary.php" class="card stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--cat-vocab), #d97706);">
                    <i class="fas fa-spell-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalVocab); ?></h3>
                    <p>Vocabulary</p>
                </div>
            </a>
            <a href="grammar.php" class="card stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--cat-grammar), #0f766e);">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalGrammar); ?></h3>
                    <p>Materi Grammar</p>
                </div>
            </a>

            <a href="resources.php" class="card stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                    <i class="fas fa-book-reader"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalResources); ?></h3>
                    <p>Library</p>
                </div>
            </a>

            <a href="reading.php" class="card stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--cat-reading), #4338ca);">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalReading); ?></h3>
                    <p>Reading Texts</p>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- Daily Challenges Section -->
<section style="margin-top: 0; position: relative; z-index: 10; margin-bottom: 40px;">
    <div class="container">
        <div class="glass-card" style="padding: 25px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3
                    style="margin: 0; font-size: 1.5rem; display: flex; align-items: center; gap: 12px; color: var(--text-primary);">
                    <i class="fas fa-fire-alt" style="color: #f59e0b; font-size: 1.8rem;"></i>
                    <span style="font-weight: 800; letter-spacing: -0.5px;">Daily Challenges</span>
                </h3>
                <span
                    style="font-size: 0.9rem; color: var(--text-tertiary); font-weight: 500;"><?php echo date('d M Y'); ?></span>
            </div>

            <div class="challenges-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
                <?php foreach ($dailyChallenges as $c):
                    $percent = min(100, ($c['current_count'] / $c['target_count']) * 100);
                    $isDone = $c['is_completed'];

                    // Premium Icon Logic
                    $icon = 'fa-star';
                    $iconColor = 'var(--primary-500)';
                    $iconBg = 'rgba(99, 102, 241, 0.1)';

                    if ($c['challenge_type'] == 'vocab_review') {
                        $icon = 'fa-swatchbook';
                        $iconColor = '#ec4899'; // Pink
                        $iconBg = 'rgba(236, 72, 153, 0.1)';
                    } else if ($c['challenge_type'] == 'speaking_practice') {
                        $icon = 'fa-microphone-lines';
                        $iconColor = '#8b5cf6'; // Violet
                        $iconBg = 'rgba(139, 92, 246, 0.1)';
                    } else if ($c['challenge_type'] == 'reading_completion') {
                        $icon = 'fa-book-open-reader';
                        $iconColor = '#06b6d4'; // Cyan
                        $iconBg = 'rgba(6, 182, 212, 0.1)';
                    } else if ($c['challenge_type'] == 'quiz_correct') {
                        $icon = 'fa-bolt';
                        $iconColor = '#f59e0b'; // Amber
                        $iconBg = 'rgba(245, 158, 11, 0.1)';
                    }
                    ?>
                    <div class="challenge-item <?php echo $isDone ? 'completed' : ''; ?>"
                        style="background: var(--bg-card); padding: 24px; border-radius: 20px; position: relative; overflow: hidden; box-shadow: var(--shadow-sm); cursor: pointer;">

                        <?php if ($isDone): ?>
                            <div
                                style="position: absolute; right: -25px; top: 12px; background: linear-gradient(135deg, var(--success-500), var(--success-600)); color: white; padding: 4px 30px; transform: rotate(45deg); font-size: 0.75rem; font-weight: 800; z-index: 10; box-shadow: 0 4px 10px rgba(34, 197, 94, 0.3);">
                                COMPLETED</div>
                        <?php endif; ?>

                        <div style="display: flex; flex-direction: column; gap: 20px; position: relative; z-index: 1;">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between;">
                                <div
                                    style="width: 52px; height: 52px; border-radius: 16px; background: <?php echo $iconBg; ?>; display: flex; align-items: center; justify-content: center; color: <?php echo $iconColor; ?>; font-size: 1.5rem; transition: all 0.3s ease; box-shadow: inset 0 0 0 1px <?php echo str_replace('0.1', '0.2', $iconBg); ?>;">
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div style="text-align: right;">
                                    <div
                                        style="font-weight: 800; color: var(--warning-500); font-size: 1rem; margin-bottom: 2px;">
                                        +<?php echo $c['reward_xp']; ?></div>
                                    <div
                                        style="font-size: 0.7rem; font-weight: 700; color: var(--text-tertiary); text-transform: uppercase; letter-spacing: 0.5px;">
                                        EXPERIENCE</div>
                                </div>
                            </div>

                            <div style="flex: 1;">
                                <h4
                                    style="color: var(--text-primary); font-size: 1.05rem; line-height: 1.4; margin-bottom: 16px; font-weight: 700; min-height: 2.8em; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?php echo htmlspecialchars($c['description']); ?>
                                </h4>

                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <div
                                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                                        <span
                                            style="font-size: 0.85rem; font-weight: 700; color: <?php echo $isDone ? 'var(--success-600)' : 'var(--primary-600)'; ?>;">
                                            <?php echo $isDone ? 'Goal Reached!' : 'Current Progress'; ?>
                                        </span>
                                        <span
                                            style="font-size: 0.9rem; font-weight: 800; color: var(--text-primary);"><?php echo $c['current_count']; ?>
                                            <span style="color: var(--text-tertiary); font-weight: 500;">/
                                                <?php echo $c['target_count']; ?></span></span>
                                    </div>
                                    <div
                                        style="height: 10px; background: var(--bg-tertiary); border-radius: 5px; overflow: hidden; border: 1px solid var(--border-light); position: relative;">
                                        <div
                                            style="height: 100%; width: <?php echo $percent; ?>%; background: linear-gradient(90deg, <?php echo $iconColor; ?>, <?php echo $iconColor; ?>dd); border-radius: 5px; transition: width 0.8s cubic-bezier(0.34, 1.56, 0.64, 1); position: relative;">
                                            <div
                                                style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); animation: progress-shine 2s infinite;">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Decorative background icon -->
                        <i class="fas <?php echo $icon; ?>"
                            style="position: absolute; right: -10px; bottom: -10px; font-size: 5rem; opacity: 0.03; transform: rotate(-15deg); pointer-events: none;"></i>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>


<!-- Features Section -->
<section style="padding: var(--spacing-16) 0;">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Fitur Pembelajaran</h2>
            <p class="section-description">
                Berbagai fitur untuk membantu Anda belajar bahasa Inggris dengan efektif
            </p>
        </div>

        <div class="feature-grid">
            <div class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #6366f1, #4f46e5);">
                    <i class="fas fa-book"></i>
                </div>
                <h3 class="feature-title">Materi Grammar</h3>
                <p class="feature-description">
                    Pelajari berbagai materi grammar dari tingkat dasar hingga lanjut dengan penjelasan lengkap dan
                    contoh kalimat.
                </p>
            </div>

            <div class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #22c55e, #16a34a);">
                    <i class="fas fa-spell-check"></i>
                </div>
                <h3 class="feature-title">Vocabulary Lengkap</h3>
                <p class="feature-description">
                    Koleksi vocabulary yang dikelompokkan berdasarkan kategori untuk memudahkan pembelajaran.
                </p>
            </div>

            <a href="ai_chat.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #6366f1, #a855f7);">
                    <i class="fas fa-robot"></i>
                </div>
                <h3 class="feature-title">AI Partner</h3>
                <p class="feature-description">
                    Praktek dialog bahasa Inggris secara natural dengan AI Partner yang interaktif.
                </p>
            </a>

            <div class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    <i class="fas fa-volume-up"></i>
                </div>
                <h3 class="feature-title">Audio Pronunciation</h3>
                <p class="feature-description">
                    Dengarkan cara pengucapan yang benar untuk setiap vocabulary dengan fitur text-to-speech.
                </p>
            </div>

            <div class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #ec4899, #db2777);">
                    <i class="fas fa-gamepad"></i>
                </div>
                <h3 class="feature-title">Quiz Interaktif</h3>
                <p class="feature-description">
                    Uji kemampuan vocabulary Anda dengan quiz interaktif yang acak dan menyenangkan.
                </p>
            </div>

            <div class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                    <i class="fas fa-heart"></i>
                </div>
                <h3 class="feature-title">Favorites</h3>
                <p class="feature-description">
                    Tandai vocabulary favorit Anda untuk dipelajari kembali nanti.
                </p>
            </div>



            <div class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #06b6d4, #0891b2);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3 class="feature-title">Progress Tracking</h3>
                <p class="feature-description">
                    Pantau perkembangan belajar Anda dengan statistik dan grafik progress.
                </p>
            </div>

            <a href="flashcards.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                    <i class="fas fa-clone"></i>
                </div>
                <h3 class="feature-title">Flashcards</h3>
                <p class="feature-description">
                    Hafalkan kosakata dengan lebih mudah menggunakan metode flashcards yang efektif.
                </p>
            </a>

            <a href="writing.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    <i class="fas fa-pen-nib"></i>
                </div>
                <h3 class="feature-title">Writing Practice</h3>
                <p class="feature-description">
                    Latih kemampuan menulis dan struktur kalimat Anda dengan editor yang memantau jumlah kata.
                </p>
            </a>

            <a href="resources.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #14b8a6, #0d9488);">
                    <i class="fas fa-book-reader"></i>
                </div>
                <h3 class="feature-title">Resource Library</h3>
                <p class="feature-description">
                    Akses berbagai file PDF eksklusif mulai dari artikel, vocabulary, hingga materi persiapan
                    TOEFL/IELTS.
                </p>
            </a>

            <a href="reading.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #6366f1, #a855f7);">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3 class="feature-title">Reading Comp</h3>
                <p class="feature-description">
                    Tingkatkan pemahaman bacaan Anda dengan teks interaktif dan quiz pemahaman yang menyenangkan.
                </p>
            </a>

            <a href="speaking.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #f97316, #ea580c);">
                    <i class="fas fa-microphone"></i>
                </div>
                <h3 class="feature-title">Speaking Practice</h3>
                <p class="feature-description">
                    Latih pengucapan bahasa Inggris Anda dengan teknologi feedback AI real-time.
                </p>
            </a>

            <a href="dictation.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #8b5cf6, #6d28d9);">
                    <i class="fas fa-headphones"></i>
                </div>
                <h3 class="feature-title">Listening Dictation</h3>
                <p class="feature-description">
                    Tajamkan pendengaran Anda dengan mendikte kalimat bahasa Inggris secara akurat.
                </p>
            </a>

            <a href="simulation.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                    <i class="fas fa-stopwatch-20"></i>
                </div>
                <h3 class="feature-title">Exam Simulator</h3>
                <p class="feature-description">
                    Simulator tes IELTS & TOEFL dengan timer dan format soal yang mirip dengan ujian asli.
                </p>
            </a>

            <a href="audio_match.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #06b6d4, #0891b2);">
                    <i class="fas fa-headphones-alt"></i>
                </div>
                <h3 class="feature-title">Audio Match Game</h3>
                <p class="feature-description">
                    Latih pendengaran dengan game mencocokkan audio dan artinya - seperti di Duolingo!
                </p>
            </a>

            <a href="leaderboard.php" class="card feature-card">
                <div class="feature-icon" style="background: linear-gradient(135deg, #eab308, #ca8a04);">
                    <i class="fas fa-trophy"></i>
                </div>
                <h3 class="feature-title">Leaderboard & XP</h3>
                <p class="feature-description">
                    Lihat peringkat Anda dan kumpulkan XP untuk menjadi yang terbaik di Hall of Fame.
                </p>
            </a>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section style="padding: var(--spacing-16) 0;">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Kategori Vocabulary</h2>
            <p class="section-description">
                Pilih kategori yang ingin Anda pelajari
            </p>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a href="vocabulary.php?category=<?php echo $category['id']; ?>" class="card category-card">
                    <div class="category-icon" style="background: <?php echo htmlspecialchars($category['color']); ?>;">
                        <i class="<?php echo htmlspecialchars($category['icon']); ?>"></i>
                    </div>
                    <h3 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p class="category-count"><?php echo $category['vocab_count']; ?> kata</p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Recent Grammar Section -->
<?php if (!empty($recentGrammar)): ?>
    <section style="padding: var(--spacing-16) 0;">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Materi Grammar Terbaru</h2>
                <p class="section-description">
                    Pelajari materi grammar yang baru ditambahkan
                </p>
            </div>

            <div class="grammar-list">
                <?php foreach ($recentGrammar as $i => $grammar): ?>
                    <a href="grammar-detail.php?slug=<?php echo htmlspecialchars($grammar['slug']); ?>"
                        class="card grammar-card">
                        <div class="grammar-number"><?php echo $i + 1; ?></div>
                        <div class="grammar-info">
                            <h3 class="grammar-title"><?php echo htmlspecialchars($grammar['title']); ?></h3>
                            <span class="grammar-difficulty <?php echo htmlspecialchars($grammar['difficulty']); ?>">
                                <?php echo ucfirst($grammar['difficulty']); ?>
                            </span>
                        </div>
                        <i class="fas fa-chevron-right" style="color: var(--text-tertiary);"></i>
                    </a>
                <?php endforeach; ?>
            </div>

            <div style="text-align: center; margin-top: var(--spacing-8);">
                <a href="grammar.php" class="btn btn-primary">
                    Lihat Semua Materi <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
    <script>
        // Hanging Nametag Interactivity
        const card = document.querySelector('.nametag-card');
        const string = document.querySelector('.hanging-string');
        const visualArea = document.querySelector('.hero-visual');

        if (card && string) {
            let isDragging = false;
            let startX, startY;
            let currentX = 0, currentY = 0;
            let rotation = 0;
            let velocityX = 0;
            let lastX = 0;

            function updateString() {
                const rect = card.getBoundingClientRect();
                const visualRect = visualArea.getBoundingClientRect();

                const clipX = (rect.left + rect.width / 2) - visualRect.left;
                const clipY = rect.top - visualRect.top - 5; // Moved down from -15 to be closer to the clip hole

                const stringTopX = visualRect.width / 2;
                const stringTopY = 0;

                const dx = clipX - stringTopX;
                const dy = clipY - stringTopY;
                const distance = Math.sqrt(dx * dx + dy * dy);
                const angle = Math.atan2(dy, dx) * (180 / Math.PI);

                string.style.height = `${distance}px`;
                string.style.transform = `translateX(-50%) rotate(${angle - 90}deg)`;
            }

            card.addEventListener('mousedown', (e) => {
                isDragging = true;
                card.style.transition = 'none';
                string.style.transition = 'none';
                startX = e.clientX - currentX;
                startY = e.clientY - currentY;
                lastX = e.clientX;
            });

            window.addEventListener('mousemove', (e) => {
                if (!isDragging) return;
                currentX = e.clientX - startX;
                currentY = e.clientY - startY;
                velocityX = e.clientX - lastX;
                lastX = e.clientX;
                // Increased rotation limit and responsiveness for "rotate as you wish"
                rotation = Math.max(-45, Math.min(45, velocityX * 1.5));
                card.style.transform = `translate(${currentX}px, ${currentY}px) rotate(${rotation}deg)`;
                updateString();
            });

            window.addEventListener('mouseup', () => {
                if (!isDragging) return;
                isDragging = false;
                // Smooth return to center with elastic feel
                card.style.transition = 'transform 1.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
                string.style.transition = 'all 1.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
                currentX = 0; currentY = 0; rotation = 0;
                card.style.transform = `translate(0, 0) rotate(0deg)`;

                const startTime = performance.now();
                function animate() {
                    updateString();
                    if (performance.now() - startTime < 1500) requestAnimationFrame(animate);
                }
                requestAnimationFrame(animate);
            });

            card.addEventListener('touchstart', (e) => {
                isDragging = true;
                card.style.transition = 'none';
                string.style.transition = 'none';
                startX = e.touches[0].clientX - currentX;
                startY = e.touches[0].clientY - currentY;
                lastX = e.touches[0].clientX;
            });

            window.addEventListener('touchmove', (e) => {
                if (!isDragging) return;
                currentX = e.touches[0].clientX - startX;
                currentY = e.touches[0].clientY - startY;
                velocityX = e.touches[0].clientX - lastX;
                lastX = e.touches[0].clientX;
                rotation = Math.max(-45, Math.min(45, velocityX * 1.5));
                card.style.transform = `translate(${currentX}px, ${currentY}px) rotate(${rotation}deg)`;
                updateString();
            });

            window.addEventListener('touchend', () => {
                if (!isDragging) return;
                isDragging = false;
                card.style.transition = 'transform 1.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
                string.style.transition = 'all 1.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
                currentX = 0; currentY = 0; rotation = 0;
                card.style.transform = `translate(0, 0) rotate(0deg)`;
                const startTime = performance.now();
                function animate() {
                    updateString();
                    if (performance.now() - startTime < 1500) requestAnimationFrame(animate);
                }
                requestAnimationFrame(animate);
            });

            window.addEventListener('load', () => {
                updateString();
                // Persistent loop to keep string attached during CSS animation
                function loop() {
                    updateString();
                    requestAnimationFrame(loop);
                }
                requestAnimationFrame(loop);
            });
            window.addEventListener('resize', updateString);
            setTimeout(updateString, 500);
        }
    </script>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <!-- Updated via Agent: <?php echo date('Y-m-d H:i:s'); ?> -->