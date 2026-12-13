<?php
require_once __DIR__ . '/../config/database.php';

$slug = $_GET['slug'] ?? '';

if (!$slug) {
    header('Location: grammar.php');
    exit;
}

$grammar = fetchOne("SELECT * FROM grammar WHERE slug = ? AND is_active = 1", [$slug]);

if (!$grammar) {
    header('Location: grammar.php');
    exit;
}

$pageTitle = $grammar['title'];

// Get previous and next grammar based on order_no
$currentOrder = $grammar['order_no'];
$prevGrammar = fetchOne("SELECT slug, title FROM grammar WHERE is_active = 1 AND order_no < ? ORDER BY order_no DESC LIMIT 1", [$currentOrder]);
$nextGrammar = fetchOne("SELECT slug, title FROM grammar WHERE is_active = 1 AND order_no > ? ORDER BY order_no ASC LIMIT 1", [$currentOrder]);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <a href="<?php echo BASE_URL; ?>/public/grammar.php">Grammar</a>
                <span>/</span>
                <span class="breadcrumb-current"><?php echo htmlspecialchars($grammar['title']); ?></span>
            </nav>
            <h1 class="page-title"><?php echo htmlspecialchars($grammar['title']); ?></h1>
            <p class="page-subtitle">
                <span
                    class="badge badge-<?php echo $grammar['difficulty'] === 'beginner' ? 'success' : ($grammar['difficulty'] === 'intermediate' ? 'warning' : 'error'); ?>">
                    <?php echo ucfirst($grammar['difficulty']); ?>
                </span>
            </p>
        </div>
    </div>
</div>

<div class="container">
    <div style="max-width: 800px; margin: 0 auto;">
        <!-- Grammar Content -->
        <div class="grammar-content animate-fade-in-up">
            <?php echo $grammar['content']; ?>
        </div>

        <!-- Examples Section -->
        <?php if (!empty($grammar['example'])): ?>
            <div class="grammar-examples animate-fade-in-up" style="animation-delay: 0.1s;">
                <h4><i class="fas fa-lightbulb"></i> Contoh Kalimat</h4>
                <?php echo $grammar['example']; ?>
            </div>
        <?php endif; ?>

        <!-- Navigation -->
        <div
            style="display: flex; justify-content: space-between; margin-top: var(--spacing-8); gap: var(--spacing-4); flex-wrap: wrap;">
            <?php if ($prevGrammar): ?>
                <a href="grammar-detail.php?slug=<?php echo htmlspecialchars($prevGrammar['slug']); ?>"
                    class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> <?php echo htmlspecialchars($prevGrammar['title']); ?>
                </a>
            <?php else: ?>
                <div></div>
            <?php endif; ?>

            <?php if ($nextGrammar): ?>
                <a href="grammar-detail.php?slug=<?php echo htmlspecialchars($nextGrammar['slug']); ?>"
                    class="btn btn-primary">
                    <?php echo htmlspecialchars($nextGrammar['title']); ?> <i class="fas fa-arrow-right"></i>
                </a>
            <?php endif; ?>
        </div>

        <!-- Back to List -->
        <div style="text-align: center; margin-top: var(--spacing-8);">
            <a href="grammar.php" class="btn btn-secondary">
                <i class="fas fa-list"></i> Kembali ke Daftar Grammar
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>