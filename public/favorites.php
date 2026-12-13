<?php
$pageTitle = 'Favorites';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$sessionId = getSessionId();

// Get favorites
$favorites = fetchAll("SELECT v.*, c.name as category_name, c.color as category_color, c.icon as category_icon 
                       FROM favorites f 
                       JOIN vocabularies v ON f.vocab_id = v.id 
                       JOIN vocab_categories c ON v.category_id = c.id 
                       WHERE f.session_id = ? AND v.is_active = 1 
                       ORDER BY f.created_at DESC", [$sessionId]);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Favorites</span>
            </nav>
            <h1 class="page-title">Vocabulary Favorit</h1>
            <p class="page-subtitle">Daftar vocabulary yang Anda tandai sebagai favorit</p>
        </div>
    </div>
</div>

<div class="container">
    <?php if (empty($favorites)): ?>
        <div class="favorites-empty">
            <div class="favorites-empty-icon">
                <i class="fas fa-heart"></i>
            </div>
            <h3>Belum ada vocabulary favorit</h3>
            <p>Tandai vocabulary sebagai favorit untuk mempelajarinya nanti</p>
            <a href="vocabulary.php" class="btn btn-primary">
                <i class="fas fa-spell-check"></i> Jelajahi Vocabulary
            </a>
        </div>
    <?php else: ?>

        <!-- Quick Stats -->
        <div style="margin-bottom: var(--spacing-6); color: var(--text-secondary);">
            <i class="fas fa-heart" style="color: var(--error-500);"></i>
            Anda memiliki <strong><?php echo count($favorites); ?></strong> vocabulary favorit
        </div>

        <!-- Favorites Grid -->
        <div class="vocab-grid">
            <?php foreach ($favorites as $vocab): ?>
                <div class="card vocab-card animate-fade-in-up" data-word="<?php echo htmlspecialchars($vocab['word_en']); ?>">
                    <span class="vocab-category-badge"
                        style="background: <?php echo htmlspecialchars($vocab['category_color']); ?>20; color: <?php echo htmlspecialchars($vocab['category_color']); ?>;">
                        <i class="<?php echo htmlspecialchars($vocab['category_icon']); ?>"></i>
                        <?php echo htmlspecialchars($vocab['category_name']); ?>
                    </span>

                    <h3 class="vocab-word"><?php echo htmlspecialchars($vocab['word_en']); ?></h3>

                    <?php if (!empty($vocab['pronunciation'])): ?>
                        <p class="vocab-pronunciation"><?php echo htmlspecialchars($vocab['pronunciation']); ?></p>
                    <?php endif; ?>

                    <p class="vocab-meaning"><?php echo htmlspecialchars($vocab['word_id']); ?></p>

                    <?php if (!empty($vocab['example_sentence'])): ?>
                        <p class="vocab-example">"<?php echo htmlspecialchars($vocab['example_sentence']); ?>"</p>
                    <?php endif; ?>

                    <div class="vocab-actions">
                        <button class="audio-btn" data-word="<?php echo htmlspecialchars($vocab['word_en']); ?>"
                            title="Play pronunciation">
                            <i class="fas fa-volume-up"></i>
                        </button>
                        <button class="favorite-btn active" data-vocab-id="<?php echo $vocab['id']; ?>"
                            title="Remove from favorites">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>