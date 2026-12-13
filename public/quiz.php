<?php
$pageTitle = 'Quiz';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Get categories with vocab count
$categories = fetchAll("SELECT c.*, COUNT(v.id) as vocab_count 
                        FROM vocab_categories c 
                        JOIN vocabularies v ON c.id = v.category_id AND v.is_active = 1 
                        WHERE c.is_active = 1 
                        GROUP BY c.id 
                        HAVING vocab_count > 0 
                        ORDER BY c.name");

// Check if starting quiz
$categoryId = $_GET['category'] ?? '';
$mode = $_GET['mode'] ?? '';
$quizStarted = false;
$vocabularies = [];

if ($categoryId && $mode) {
    // Get all vocabularies from category
    $vocabularies = fetchAll("SELECT id, word_en, word_id, pronunciation 
                              FROM vocabularies 
                              WHERE category_id = ? AND is_active = 1 
                              ORDER BY RAND()", [$categoryId]);

    if (!empty($vocabularies)) {
        $quizStarted = true;
    }
}

$extraScripts = '<script src="' . BASE_URL . '/assets/js/quiz.js?v=' . time() . '"></script>';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Quiz</span>
            </nav>
            <h1 class="page-title">Quiz Vocabulary</h1>
            <p class="page-subtitle">Uji kemampuan vocabulary Anda dengan quiz interaktif</p>
        </div>
    </div>
</div>

<div class="container">
    <?php if (!$quizStarted): ?>
        <!-- Category Selection -->
        <div class="section-header">
            <h2 class="section-title">Pilih Kategori</h2>
            <p class="section-description">
                Pilih kategori vocabulary yang ingin Anda quiz
            </p>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <div class="card category-card" style="cursor: default;">
                    <div class="category-icon" style="background: <?php echo htmlspecialchars($category['color']); ?>;">
                        <i class="<?php echo htmlspecialchars($category['icon']); ?>"></i>
                    </div>
                    <h3 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p class="category-count"><?php echo $category['vocab_count']; ?> kata</p>

                    <div
                        style="display: flex; flex-direction: column; gap: var(--spacing-4); margin-top: var(--spacing-4); width: 100%;">
                        <div style="display: flex; flex-direction: column; gap: var(--spacing-3); text-align: center;">
                            <span
                                style="font-size: 0.9rem; font-weight: 800; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.1em;">Text
                                Input</span>
                            <div style="display: flex; gap: var(--spacing-3); justify-content: center; align-items: center;">
                                <a href="?category=<?php echo $category['id']; ?>&mode=en_to_id"
                                    class="btn btn-sm btn-practice-blue" style="flex: 1; border-radius: 16px;">
                                    EN → ID
                                </a>
                                <a href="?category=<?php echo $category['id']; ?>&mode=id_to_en"
                                    class="btn btn-sm btn-practice-rose" style="flex: 1; border-radius: 16px;">
                                    ID → EN
                                </a>
                            </div>
                        </div>

                        <div
                            style="display: flex; flex-direction: column; gap: var(--spacing-3); text-align: center; margin-top: var(--spacing-2);">
                            <span
                                style="font-size: 0.9rem; font-weight: 800; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.1em;">Multiple
                                Choice</span>
                            <div style="display: flex; gap: var(--spacing-3); justify-content: center; align-items: center;">
                                <a href="?category=<?php echo $category['id']; ?>&mode=en_to_id_mc"
                                    class="btn btn-sm btn-practice-purple" style="flex: 1; border-radius: 16px;">
                                    EN → ID
                                </a>
                                <a href="?category=<?php echo $category['id']; ?>&mode=id_to_en_mc"
                                    class="btn btn-sm btn-practice-amber" style="flex: 1; border-radius: 16px;">
                                    ID → EN
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- Back Button & Info -->
        <div
            style="margin-bottom: var(--spacing-6); display: flex; align-items: center; justify-content: space-between; gap: var(--spacing-4); flex-wrap: wrap;">
            <a href="quiz.php" class="btn btn-secondary"
                style="padding: var(--spacing-2) var(--spacing-4); font-size: var(--font-size-sm); border-radius: var(--radius-md);">
                <i class="fas fa-arrow-left"></i> Kembali ke Kategori
            </a>

            <?php
            $modeLabel = '';
            switch ($mode) {
                case 'en_to_id':
                    $modeLabel = 'Text: EN → ID';
                    break;
                case 'id_to_en':
                    $modeLabel = 'Text: ID → EN';
                    break;
                case 'en_to_id_mc':
                    $modeLabel = 'MCQ: EN → ID';
                    break;
                case 'id_to_en_mc':
                    $modeLabel = 'MCQ: ID → EN';
                    break;
            }
            ?>
            <div
                style="display: flex; align-items: center; gap: var(--spacing-2); background: var(--bg-tertiary); padding: var(--spacing-1) var(--spacing-3); border-radius: var(--radius-full); border: 1px solid var(--border-light);">
                <span style="width: 8px; height: 8px; background: var(--primary-500); border-radius: 50%;"></span>
                <span
                    style="font-size: 0.75rem; font-weight: 700; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em;"><?php echo $modeLabel; ?></span>
            </div>
        </div>

        <!-- Quiz Container -->
        <div class="quiz-container" id="quiz-container">
            <div style="text-align: center; padding: var(--spacing-8);">
                <div class="spinner" style="margin: 0 auto;"></div>
                <p style="margin-top: var(--spacing-4);">Memuat quiz...</p>
            </div>
        </div>

        <script>
            // Initialize quiz with vocabulary data
            document.addEventListener('DOMContentLoaded', function () {
                const vocabularies = <?php echo json_encode($vocabularies); ?>;
                const mode = '<?php echo $mode; ?>';

                if (vocabularies.length > 0) {
                    Quiz.init(vocabularies, mode);
                }
            });
        </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>