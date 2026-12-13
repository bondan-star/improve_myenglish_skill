<?php
/**
 * Admin Dashboard
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

// Get stats
$totalVocab = fetchOne("SELECT COUNT(*) as count FROM vocabularies")['count'] ?? 0;
$totalGrammar = fetchOne("SELECT COUNT(*) as count FROM grammar")['count'] ?? 0;
$totalCategories = fetchOne("SELECT COUNT(*) as count FROM vocab_categories")['count'] ?? 0;
$totalQuizzes = fetchOne("SELECT COUNT(*) as count FROM quiz_results")['count'] ?? 0;
$totalNotes = fetchOne("SELECT COUNT(*) as count FROM notes")['count'] ?? 0;
// Add counts for new sections
$totalPDFs = fetchOne("SELECT COUNT(*) as count FROM resources")['count'] ?? 0;
$totalReadings = 0;
try {
    $totalReadings = fetchOne("SELECT COUNT(*) as count FROM reading_passages")['count'] ?? 0;
} catch (Exception $e) {
    // Table might not exist yet if fix_reading_tables.php wasn't run or failed
}
$totalSynonyms = 0;
try {
    $totalSynonyms = fetchOne("SELECT COUNT(*) as count FROM synonyms")['count'] ?? 0;
} catch (Exception $e) {
}

// Recent vocabulary
$recentVocab = fetchAll("SELECT v.*, c.name as category_name, c.color as category_color, c.icon as category_icon 
                         FROM vocabularies v 
                         JOIN vocab_categories c ON v.category_id = c.id 
                         ORDER BY v.created_at DESC LIMIT 5");

// Recent grammar
$recentGrammar = fetchAll("SELECT * FROM grammar ORDER BY created_at DESC LIMIT 5");

// Quiz stats
$quizStats = fetchOne("SELECT AVG(percentage) as avg_score, COUNT(*) as total FROM quiz_results");

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/intro_animation.php';
?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, var(--cat-vocab), #d97706);">
            <i class="fas fa-spell-check"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalVocab); ?></h3>
            <p>Total Vocabulary</p>
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, var(--cat-grammar), #0f766e);">
            <i class="fas fa-book"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalGrammar); ?></h3>
            <p>Materi Grammar</p>
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
            <i class="fas fa-folder"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalCategories); ?></h3>
            <p>Kategori</p>
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #ec4899, #db2777);">
            <i class="fas fa-gamepad"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalQuizzes); ?></h3>
            <p>Quiz Diselesaikan</p>
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
            <i class="fas fa-pen-nib"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalNotes); ?></h3>
            <p>Writing Practice</p>
        </div>
    </div>

    <!-- New Card: PDF Resources -->
    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #b91c1c);">
            <i class="fas fa-file-pdf"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalPDFs); ?></h3>
            <p>PDF Resources</p>
        </div>
    </div>

    <!-- New Card: Reading Comprehension -->
    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, var(--cat-reading), #4338ca);">
            <i class="fas fa-book-reader"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalReadings); ?></h3>
            <p>Reading Texts</p>
        </div>
    </div>

    <!-- New Card: Synonyms -->
    <div class="card stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f472b6, #db2777);">
            <i class="fas fa-random"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo number_format($totalSynonyms); ?></h3>
            <p>Synonyms</p>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-6); margin-top: var(--spacing-6);">
    <!-- Recent Vocabulary -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Vocabulary Terbaru</h3>
            <a href="vocabulary.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>
        <div class="table-container" style="border: none;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Word</th>
                        <th>Meaning</th>
                        <th>Category</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentVocab as $vocab): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($vocab['word_en']); ?></strong></td>
                            <td><?php echo htmlspecialchars($vocab['word_id']); ?></td>
                            <td>
                                <span class="vocab-category-badge"
                                    style="background: <?php echo htmlspecialchars($vocab['category_color']); ?>20; color: <?php echo htmlspecialchars($vocab['category_color']); ?>; border: 1px solid <?php echo htmlspecialchars($vocab['category_color']); ?>40; margin-bottom: 0;">
                                    <i
                                        class="<?php echo htmlspecialchars($vocab['category_icon'] ?: 'fas fa-folder'); ?>"></i>
                                    <?php echo htmlspecialchars($vocab['category_name']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Grammar -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Grammar Terbaru</h3>
            <a href="grammar.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>
        <div class="table-container" style="border: none;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Difficulty</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentGrammar as $grammar): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($grammar['title']); ?></strong></td>
                            <td>
                                <span
                                    class="badge badge-<?php echo $grammar['difficulty'] === 'beginner' ? 'success' : ($grammar['difficulty'] === 'intermediate' ? 'warning' : 'error'); ?>">
                                    <?php echo ucfirst($grammar['difficulty']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card" style="margin-top: var(--spacing-6);">
    <div class="card-header">
        <h3 class="card-title">Quick Actions</h3>
    </div>
    <div style="display: flex; gap: var(--spacing-3); flex-wrap: wrap;">
        <a href="vocabulary.php?action=add" class="btn btn-primary no-premium">
            <i class="fas fa-plus"></i> Tambah Vocabulary
        </a>
        <a href="grammar.php?action=add" class="btn btn-success no-premium">
            <i class="fas fa-plus"></i> Tambah Grammar
        </a>
        <a href="categories.php?action=add" class="btn btn-secondary no-premium">
            <i class="fas fa-plus"></i> Tambah Kategori
        </a>
        <a href="import.php" class="btn btn-secondary">
            <i class="fas fa-file-import"></i> Import CSV
        </a>
        <a href="synonyms.php?action=add" class="btn btn-secondary no-premium">
            <i class="fas fa-plus"></i> Tambah Synonym
        </a>
        <a href="export.php" class="btn btn-secondary">
            <i class="fas fa-file-export"></i> Export CSV
        </a>
    </div>
</div>

<style>
    @media (max-width: 768px) {
        div[style*="grid-template-columns: 1fr 1fr"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>