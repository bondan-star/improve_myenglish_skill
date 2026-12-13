<?php
$pageTitle = 'Flashcards';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/SRS.php';

$categoryId = isset($_GET['category']) ? $_GET['category'] : null;
$category = null;
$words = [];

if ($categoryId === 'review') {
    $category = ['name' => 'Review Harian', 'id' => 'review'];
    $words = SRS::getDueCards(50);
} else if ($categoryId) {
    $categoryId = (int) $categoryId;
    $category = fetchOne("SELECT * FROM vocab_categories WHERE id = ? AND is_active = 1", [$categoryId]);
    if ($category) {
        $words = fetchAll("SELECT * FROM vocabularies WHERE category_id = ? AND is_active = 1 ORDER BY RAND()", [$categoryId]);
    }
} else {
    $categories = fetchAll("SELECT c.*, COUNT(v.id) as vocab_count 
                           FROM vocab_categories c 
                           JOIN vocabularies v ON c.id = v.category_id 
                           WHERE c.is_active = 1 AND v.is_active = 1
                           GROUP BY c.id 
                           ORDER BY c.name");

    // Count due cards
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $sessionId = getSessionId();
    $dueCount = fetchOne("SELECT COUNT(*) as count FROM vocabularies v
                         LEFT JOIN vocab_progress vp ON v.id = vp.vocab_id AND (vp.user_id = ? OR vp.session_id = ?)
                         WHERE v.is_active = 1 
                         AND (vp.next_review_date IS NULL OR vp.next_review_date <= CURRENT_DATE)",
        [$userId, $sessionId]
    )['count'] ?? 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Add Flashcard CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/speech.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/flashcards.css?v=<?php echo time(); ?>">

<!-- Page Header (Matches Quiz Page) -->
<?php if (!$categoryId): ?>
    <div class="page-header reveal">
        <div class="container">
            <div class="page-header-content">
                <nav class="breadcrumb">
                    <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                    <span>/</span>
                    <span class="breadcrumb-current">Flashcards</span>
                </nav>
                <h1 class="page-title">Flashcards Practice</h1>
                <p class="page-subtitle">Hafalkan kosakata dengan metode Spaced Repetition System (SRS)</p>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="container py-8">
    <?php if (!$categoryId): ?>
        <!-- Category Selection -->
        <div class="section-header reveal">
            <h2 class="section-title">Pilih Kategori</h2>
            <p class="section-description">
                Pilih deck kartu yang ingin Anda pelajari hari ini
            </p>
        </div>

        <div class="category-grid reveal">
            <!-- Special Review Card -->
            <div class="card category-card" style="border: 1px solid var(--primary-500); background: var(--bg-card);">
                <div class="category-icon"
                    style="background: linear-gradient(135deg, #6366f1, #8b5cf6); box-shadow: 0 8px 15px rgba(99, 102, 241, 0.3);">
                    <i class="fas fa-bolt"></i>
                </div>
                <h3 class="category-name">Review Harian</h3>
                <p class="category-count"><?php echo $dueCount; ?> Kata perlu diulang</p>
                <div style="margin-top: var(--spacing-4); width: 100%;">
                    <a href="?category=review" class="btn btn-primary" style="width: 100%; border-radius: 16px;">
                        Mulai Review
                    </a>
                </div>
            </div>

            <?php foreach ($categories as $index => $cat): ?>
                <div class="card category-card reveal-up stagger-delay-<?php echo ($index % 4) + 1; ?>">
                    <div class="category-icon" style="background: <?php echo htmlspecialchars($cat['color']); ?>;">
                        <i class="<?php echo htmlspecialchars($cat['icon']); ?>"></i>
                    </div>
                    <h3 class="category-name">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </h3>
                    <p class="category-count">
                        <?php echo $cat['vocab_count']; ?> Vocabulary
                    </p>
                    <div style="margin-top: var(--spacing-4); width: 100%;">
                        <a href="?category=<?php echo $cat['id']; ?>" class="btn btn-practice-blue"
                            style="width: 100%; border-radius: 16px;">
                            Mulai Latihan
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- Gameplay -->
        <div id="flashcards-game" class="reveal-up">
            <div class="section-header" style="margin-bottom: 30px;">
                <div style="display: flex; align-items: center; justify-content: center; gap: 15px;">
                    <a href="flashcards.php" class="btn btn-secondary btn-sm" title="Back to categories">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h1 class="section-title" style="margin: 0;">
                        <?php echo htmlspecialchars($category['name']); ?>
                    </h1>
                </div>
            </div>

            <div class="fc-progress">
                <div class="fc-progress-bar">
                    <div class="fc-progress-fill" style="width: 0%"></div>
                </div>
                <div class="fc-progress-text">Loading...</div>
            </div>

            <div class="fc-game-layout">
                <div class="fc-card-scene">
                    <div class="flashcard" id="flashcard">
                        <div class="flashcard-front">
                            <!-- Content via JS -->
                            <div class="flip-icon">
                                <i class="fas fa-hand-pointer"></i> Tap to flip
                            </div>
                        </div>
                        <div class="flashcard-back">
                            <!-- Content via JS -->
                            <div class="flip-icon">
                                <i class="fas fa-hand-pointer"></i> Tap to flip
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Speech & SRS Area -->
                <div class="fc-controls-area">
                    <div id="speech-feedback" class="speech-feedback">
                        <i class="fas fa-check-circle"></i>
                        <span class="feedback-msg">Perfect!</span>
                        <span class="speech-result-text">"original"</span>
                    </div>

                    <!-- SRS Rating Controls (Reserved Space) -->
                    <div class="srs-wrapper">
                        <div class="srs-controls" id="srs-controls">
                            <button class="srs-btn btn-again" data-rating="0">
                                <i class="fas fa-redo"></i> Again
                                <span>&lt; 1m</span>
                            </button>
                            <button class="srs-btn btn-hard" data-rating="1">
                                <i class="fas fa-tired"></i> Hard
                                <span>2d</span>
                            </button>
                            <button class="srs-btn btn-good" data-rating="2">
                                <i class="fas fa-smile"></i> Good
                                <span>4d</span>
                            </button>
                            <button class="srs-btn btn-easy" data-rating="3">
                                <i class="fas fa-laugh-beam"></i> Easy
                                <span>7d</span>
                            </button>
                        </div>
                    </div>

                    <div class="flashcard-controls">
                        <button class="fc-btn" id="fc-prev" title="Previous (Arrow Left)">
                            <i class="fas fa-chevron-left"></i>
                        </button>

                        <button class="mic-btn" id="fc-mic" title="Practice Speaking (V)">
                            <i class="fas fa-microphone"></i>
                            <div class="mic-wave"><span></span><span></span><span></span><span></span><span></span></div>
                        </button>

                        <button class="fc-btn primary" id="fc-audio" title="Listen (A)">
                            <i class="fas fa-volume-up"></i>
                        </button>
                        <button class="fc-btn" id="fc-next" title="Next (Arrow Right / Space)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 30px; color: var(--text-tertiary); font-size: 0.9rem;">
                    <p><i class="fas fa-keyboard"></i> Tips: <b>Space</b> to flip, <b>V</b> to record voice, <b>A</b> to
                        listen.</p>
                </div>
            </div>
        </div>

        <!-- Initialize Flashcards -->
        <script src="<?php echo BASE_URL; ?>/assets/js/speech.js?v=<?php echo time(); ?>"></script>
        <script src="<?php echo BASE_URL; ?>/assets/js/flashcards.js?v=<?php echo time(); ?>"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const words = <?php echo json_encode($words); ?>;
                Flashcards.init(words);
            });
        </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>