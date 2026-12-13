<?php
$pageTitle = 'Vocabulary';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Get categories
// Get categories
$categories = fetchAll("SELECT c.*, 
                        (SELECT COUNT(*) FROM vocabularies v WHERE v.category_id = c.id AND v.is_active = 1) as vocab_count 
                        FROM vocab_categories c 
                        WHERE c.is_active = 1 
                        ORDER BY c.name");

// Get filters
$categoryId = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build query
$sql = "SELECT v.*, c.name as category_name, c.color as category_color, c.icon as category_icon 
        FROM vocabularies v 
        JOIN vocab_categories c ON v.category_id = c.id 
        WHERE v.is_active = 1 AND c.is_active = 1";
$countSql = "SELECT COUNT(*) as total FROM vocabularies v 
             JOIN vocab_categories c ON v.category_id = c.id 
             WHERE v.is_active = 1 AND c.is_active = 1";
$params = [];

if ($categoryId) {
    $sql .= " AND v.category_id = ?";
    $countSql .= " AND v.category_id = ?";
    $params[] = $categoryId;
}

if ($search) {
    $sql .= " AND (v.word_en LIKE ? OR v.word_id LIKE ?)";
    $countSql .= " AND (v.word_en LIKE ? OR v.word_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get total count
$totalResult = fetchOne($countSql, $params);
$total = $totalResult['total'] ?? 0;
$totalPages = ceil($total / $perPage);

// Get vocabulary
$sql .= " ORDER BY v.created_at DESC, v.id DESC LIMIT $perPage OFFSET $offset";
$vocabularies = fetchAll($sql, $params);

// Get user favorites
$sessionId = getSessionId();
$favorites = fetchAll("SELECT vocab_id FROM favorites WHERE session_id = ?", [$sessionId]);
$favoriteIds = array_column($favorites, 'vocab_id');

// Admin check
$isAdmin = isAdmin();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Vocabulary</span>
            </nav>
            <h1 class="page-title">Vocabulary</h1>
            <p class="page-subtitle">Pelajari kosakata bahasa Inggris dengan audio pronunciation</p>
        </div>
    </div>
</div>

<!-- Add Speech CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/speech.css?v=<?php echo time(); ?>">

<div class="container">
    <!-- Speech Feedback Area -->
    <div id="speech-feedback" class="speech-feedback"
        style="position: fixed; top: 100px; left: 50%; transform: translateX(-50%); z-index: 1000; box-shadow: var(--shadow-xl);">
        <i class="fas fa-check-circle"></i>
        <span class="feedback-msg">Perfect!</span>
        <span class="speech-result-text">"original"</span>
    </div>

    <!-- Search & Filter -->
    <div class="search-bar">
        <div class="search-input-wrapper">
            <i class="fas fa-search"></i>
            <input type="text" class="search-input" placeholder="Cari vocabulary..."
                value="<?php echo htmlspecialchars($search); ?>" id="search-input">
        </div>
        <select class="filter-select" id="category-filter">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $cat['vocab_count']; ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Results Info -->
    <div style="margin-bottom: var(--spacing-6); color: var(--text-secondary);">
        Menampilkan <?php echo count($vocabularies); ?> dari <?php echo $total; ?> vocabulary
        <?php if ($categoryId): ?>
            dalam kategori <strong><?php
            $catName = array_filter($categories, fn($c) => $c['id'] == $categoryId);
            echo htmlspecialchars(reset($catName)['name'] ?? '');
            ?></strong>
        <?php endif; ?>
    </div>

    <!-- Vocabulary Grid -->
    <?php if (empty($vocabularies)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-spell-check"></i>
            </div>
            <h3>Tidak ada vocabulary ditemukan</h3>
            <p>Coba ubah filter atau kata kunci pencarian Anda</p>
        </div>
    <?php else: ?>
        <div class="vocab-grid">
            <?php foreach ($vocabularies as $vocab): ?>
                <div class="card vocab-card animate-fade-in-up" data-word="<?php echo htmlspecialchars($vocab['word_en']); ?>"
                    style="position: relative;">
                    <span class="vocab-category-badge"
                        style="background: <?php echo htmlspecialchars($vocab['category_color']); ?>20; color: <?php echo htmlspecialchars($vocab['category_color']); ?>;">
                        <i class="<?php echo htmlspecialchars($vocab['category_icon']); ?>"></i>
                        <?php echo htmlspecialchars($vocab['category_name']); ?>
                    </span>

                    <h3 class="vocab-word"><?php echo htmlspecialchars($vocab['word_en']); ?>
                    </h3>

                    <?php if (!empty($vocab['pronunciation'])): ?>
                        <p class="vocab-pronunciation"><?php echo htmlspecialchars($vocab['pronunciation']); ?></p>
                    <?php endif; ?>

                    <p class="vocab-meaning">
                        <?php echo htmlspecialchars($vocab['word_id']); ?>
                    </p>

                    <?php if (!empty($vocab['example_sentence'])): ?>
                        <p class="vocab-example">
                            "<?php echo htmlspecialchars($vocab['example_sentence']); ?>"</p>
                    <?php endif; ?>

                    <div class="vocab-actions">
                        <button class="audio-btn" data-word="<?php echo htmlspecialchars($vocab['word_en']); ?>"
                            title="Play pronunciation">
                            <i class="fas fa-volume-up"></i>
                        </button>

                        <button class="mic-btn vocab-mic-btn" data-word="<?php echo htmlspecialchars($vocab['word_en']); ?>"
                            title="Practice Pronunciation">
                            <i class="fas fa-microphone"></i>
                        </button>

                        <button class="favorite-btn <?php echo in_array($vocab['id'], $favoriteIds) ? 'active' : ''; ?>"
                            data-vocab-id="<?php echo $vocab['id']; ?>" title="Add to favorites">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="pagination-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"
                        class="pagination-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="pagination-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="<?php echo BASE_URL; ?>/assets/js/speech.js?v=<?php echo time(); ?>"></script>
<script>
    document.getElementById('search-input').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            updateFilters();
        }
    });

    document.getElementById('category-filter').addEventListener('change', function () {
        updateFilters();
    });

    function updateFilters() {
        const search = document.getElementById('search-input').value;
        const category = document.getElementById('category-filter').value;

        const params = new URLSearchParams();
        if (search) params.set('search', search);
        if (category) params.set('category', category);

        window.location.search = params.toString();
    }

    // Vocabulary Speech Logic
    document.addEventListener('DOMContentLoaded', () => {
        const micBtns = document.querySelectorAll('.vocab-mic-btn');
        const feedbackArea = document.getElementById('speech-feedback');
        let feedbackTimeout;

        micBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const word = btn.dataset.word;
                
                // Position feedback near the button/card
                const card = btn.closest('.vocab-card');
                const cardRect = card.getBoundingClientRect();
                
                // Reset styling to be absolute/fixed relative to viewport for better positioning
                feedbackArea.style.position = 'absolute';
                feedbackArea.style.left = (cardRect.left + (cardRect.width / 2)) + 'px';
                feedbackArea.style.top = (window.scrollY + cardRect.bottom + 10) + 'px'; // 10px below card
                feedbackArea.style.transform = 'translateX(-50%)';
                feedbackArea.style.zIndex = '1000';
                feedbackArea.style.width = 'auto';
                feedbackArea.style.minWidth = '200px';

                if (window.PronunciationChecker) {
                    window.PronunciationChecker.start(word, btn, (result) => {
                        showFeedback(result);
                    });
                }
            });
        });

        function showFeedback(result) {
            if (!feedbackArea) return;

            const msgSpan = feedbackArea.querySelector('.feedback-msg');
            const textSpan = feedbackArea.querySelector('.speech-result-text');
            const icon = feedbackArea.querySelector('i');

            msgSpan.innerText = result.feedback;
            textSpan.innerText = `"${result.text}"`;

            feedbackArea.className = `speech-feedback active ${result.accuracy}`;

            if (result.accuracy === 'excellent') icon.className = 'fas fa-check-circle';
            else if (result.accuracy === 'good') icon.className = 'fas fa-star';
            else icon.className = 'fas fa-exclamation-circle';

            clearTimeout(feedbackTimeout);
            feedbackTimeout = setTimeout(() => {
                feedbackArea.classList.remove('active');
            }, 4000);
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>