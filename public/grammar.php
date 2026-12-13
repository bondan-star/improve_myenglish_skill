<?php
$pageTitle = 'Grammar';
require_once __DIR__ . '/../config/database.php';

// Get all grammar materials
$difficulty = $_GET['difficulty'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM grammar WHERE is_active = 1";
$params = [];

if ($difficulty) {
    $sql .= " AND difficulty = ?";
    $params[] = $difficulty;
}

if ($search) {
    $sql .= " AND (title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY id ASC";
$grammarList = fetchAll($sql, $params);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Grammar</span>
            </nav>
            <h1 class="page-title">Materi Grammar</h1>
            <p class="page-subtitle">Pelajari berbagai materi grammar bahasa Inggris</p>
        </div>
    </div>
</div>

<div class="container">
    <!-- Search & Filter -->
    <div class="search-bar">
        <div class="search-input-wrapper">
            <i class="fas fa-search"></i>
            <input type="text" class="search-input" placeholder="Cari materi grammar..."
                value="<?php echo htmlspecialchars($search); ?>" id="search-input">
        </div>
        <select class="filter-select" id="difficulty-filter">
            <option value="">Semua Level</option>
            <option value="beginner" <?php echo $difficulty === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
            <option value="intermediate" <?php echo $difficulty === 'intermediate' ? 'selected' : ''; ?>>Intermediate
            </option>
            <option value="advanced" <?php echo $difficulty === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
        </select>
    </div>

    <!-- Grammar List -->
    <?php if (empty($grammarList)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-book-open"></i>
            </div>
            <h3>Tidak ada materi ditemukan</h3>
            <p>Coba ubah filter atau kata kunci pencarian Anda</p>
        </div>
    <?php else: ?>
        <?php
        // Group by Category
        $groupedGrammar = [];
        foreach ($grammarList as $item) {
            $cat = $item['category'] ?? 'General';
            $groupedGrammar[$cat][] = $item;
        }

        // Define Category Order and Icons
        $categoryMeta = [
            'Past Tense' => ['icon' => 'fa-history', 'label' => 'Past Tense (Masa Lampau)'],
            'Present Tense' => ['icon' => 'fa-clock', 'label' => 'Present Tense (Masa Sekarang)'],
            'Future Tense' => ['icon' => 'fa-rocket', 'label' => 'Future Tense (Masa Depan)'],
            'Past Future Tense' => ['icon' => 'fa-undo', 'label' => 'Past Future Tense'],
            'Others' => ['icon' => 'fa-star', 'label' => 'Materi Tambahan (Bonus)'],
            'General' => ['icon' => 'fa-book', 'label' => 'Materi Lainnya']
        ];

        $globalCounter = 1;
        ?>

        <?php foreach ($categoryMeta as $catKey => $meta): ?>
            <?php if (!empty($groupedGrammar[$catKey])): ?>
                <div class="grammar-category-section reveal">
                    <h3 class="grammar-category-title">
                                    <i class="fas <?php echo $meta['icon']; ?>"></i>
                        <?php echo $meta['label']; ?>
                    </h3>

                    <div class="grammar-list">
                        <?php foreach ($groupedGrammar[$catKey] as $grammar): ?>
                                            <a href="grammar-detail.php?slug=<?php echo htmlspecialchars($grammar['slug']); ?>"
                            class="card grammar-card reveal">
                            <div class="grammar-number">
                                <?php echo $globalCounter++; ?>
                            </div>
                            <div class="grammar-info">
                                <h3 class="grammar-title">
                                    <?php echo htmlspecialchars($grammar['title']); ?></h3>
                                                    <span class="grammar-difficulty <?php echo htmlspecialchars($grammar['difficulty']); ?>">
                                    <?php echo ucfirst($grammar['difficulty']); ?>
                                    </span>
                            </div>
                            <i class="fas fa-chevron-right" style="color: var(--text-tertiary);"></i>
                                </a>
                        <?php endforeach; ?>
                </div>
                    </div>
                <?php endif; ?>
        <?php endforeach; ?>

        <!-- Handle any categories not in metadata -->
        <?php foreach ($groupedGrammar as $catKey => $items): ?>
            <?php if (!isset($categoryMeta[$catKey])): ?>
                <div class="grammar-category-section reveal">
                    <h3 class="grammar-category-title">
                        <i class="fas fa-folder"></i>
                        <?php echo htmlspecialchars($catKey); ?>
                    </h3>
                    <div class="grammar-list">
                        <?php foreach ($items as $grammar): ?>
                                            <a href="grammar-detail.php?slug=<?php echo htmlspecialchars($grammar['slug']); ?>"
                            class="card grammar-card reveal">
                            <div class="grammar-number">
                                <?php echo $globalCounter++; ?>
                            </div>
                            <div class="grammar-info">
                                <h3 class="grammar-title">
                                    <?php echo htmlspecialchars($grammar['title']); ?></h3>
                                                    <span class="grammar-difficulty <?php echo htmlspecialchars($grammar['difficulty']); ?>">
                                    <?php echo ucfirst($grammar['difficulty']); ?>
                                    </span>
                            </div>
                            <i class="fas fa-chevron-right" style="color: var(--text-tertiary);"></i>
                                </a>
                        <?php endforeach; ?>
                </div>
                    </div>
                <?php endif; ?>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<script>
    document.getElementById('search-input').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            updateFilters();
        }
    });

    document.getElementById('difficulty-filter').addEventListener('change', function () {
        updateFilters();
    });

    function updateFilters() {
        const search = document.getElementById('search-input').value;
        const difficulty = document.getElementById('difficulty-filter').value;

        const params = new URLSearchParams();
        if (search) params.set('search', search);
        if (difficulty) params.set('difficulty', difficulty);

        window.location.search = params.toString();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>