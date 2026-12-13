<?php
$pageTitle = 'Learning Path';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';

// Fetch Active Path (Default to first one for now)
try {
    $path = fetchOne("SELECT * FROM learning_paths ORDER BY id ASC LIMIT 1");
} catch (PDOException $e) {
    if ($e->getCode() == '42S02' || strpos($e->getMessage(), '1146') !== false) {
        // Table doesn't exist, run seeder logic inline but suppress output
        ob_start();
        require_once __DIR__ . '/../database/seed_path.php';
        ob_end_clean();

        // Retry fetch
        $path = fetchOne("SELECT * FROM learning_paths ORDER BY id ASC LIMIT 1");
    } else {
        throw $e;
    }
}

if (!isset($path) || !$path) {
    echo "<div class='container py-8'><h3>No Learning Path Found. Please contact admin.</h3></div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$levels = fetchAll("SELECT * FROM path_levels WHERE path_id = ? ORDER BY level_order ASC", [$path['id']]);

// Fetch User Progress
$sessionId = getSessionId();
$completedModules = fetchAll("SELECT module_id FROM user_path_progress WHERE session_id = ? AND is_completed = 1", [$sessionId]);
$completedModuleIds = array_column($completedModules, 'module_id');

// Determine current active module (first incomplete one)
// We need all modules flattened
$allModulesOrdered = [];
foreach ($levels as $l) {
    $mods = fetchAll("SELECT * FROM path_modules WHERE level_id = ? ORDER BY module_order ASC", [$l['id']]);
    foreach ($mods as $m) {
        $allModulesOrdered[] = $m;
    }
}

$currentModuleId = null;
foreach ($allModulesOrdered as $m) {
    if (!in_array($m['id'], $completedModuleIds)) {
        $currentModuleId = $m['id'];
        break;
    }
}
if (!$currentModuleId && count($allModulesOrdered) > 0) {
    // All done
    $currentModuleId = 'CHECK_ALL';
}

// Calculate Progress
$totalModules = count($allModulesOrdered);
$completedCount = count($completedModuleIds);
$progressPercent = $totalModules > 0 ? round(($completedCount / $totalModules) * 100) : 0;
?>

<div class="path-header">
    <div class="container">
        <div class="path-info">
            <span class="badge badge-primary">
                <?php echo ucfirst($path['difficulty_level']); ?>
            </span>
            <h1 class="path-title">
                <?php echo htmlspecialchars($path['title']); ?>
            </h1>
            <p class="path-desc">
                <?php echo htmlspecialchars($path['description']); ?>
            </p>

            <div class="path-progress-bar">
                <div class="progress">
                    <div class="progress-bar" role="progressbar" style="width: <?php echo $progressPercent; ?>%"></div>
                </div>
                <span class="progress-text">
                    <?php echo $progressPercent; ?>% Completed
                </span>
            </div>
        </div>
    </div>
</div>

<div class="container py-8">
    <div class="learning-path-map">
        <?php foreach ($levels as $index => $level): ?>
            <div class="path-level">
                <div class="level-marker">
                    <div class="level-number">
                        <?php echo $level['level_order']; ?>
                    </div>
                    <div class="level-line"></div>
                </div>

                <div class="level-content">
                    <h2 class="level-title">
                        <?php echo htmlspecialchars($level['title']); ?>
                    </h2>
                    <p class="level-desc">
                        <?php echo htmlspecialchars($level['description']); ?>
                    </p>

                    <div class="modules-list">
                        <?php
                        $modules = fetchAll("SELECT * FROM path_modules WHERE level_id = ? ORDER BY module_order ASC", [$level['id']]);
                        foreach ($modules as $module):
                            $isCompleted = in_array($module['id'], $completedModuleIds);
                            $isLocked = !$isCompleted && $module['id'] != $currentModuleId && $currentModuleId != 'CHECK_ALL';
                            $isActive = $module['id'] == $currentModuleId;

                            // Define Icon & Link based on type
                            $icon = 'fa-circle';
                            $link = '#';
                            $btnText = 'Start';

                            switch ($module['module_type']) {
                                case 'vocab':
                                    $icon = 'fa-spell-check';
                                    $link = "vocabulary.php?category={$module['reference_id']}";
                                    $btnText = 'Learn Words';
                                    break;
                                case 'grammar':
                                    // Need to get slug? Or link by ID? Let's assume grammar.php supports ID or we need to look it up.
                                    // For simplicity, let's link to grammar detail if possible.
                                    // Actually grammar.php expects slug. Let's fetch slug.
                                    $slug = fetchOne("SELECT slug FROM grammar WHERE id = ?", [$module['reference_id']])['slug'] ?? '';
                                    $link = "grammar-detail.php?slug=$slug";
                                    $icon = 'fa-book';
                                    $btnText = 'Read Grammar';
                                    break;
                                case 'quiz':
                                    $icon = 'fa-question-circle';
                                    $link = "quiz.php";
                                    $btnText = 'Take Quiz';
                                    break;
                                case 'reading':
                                    $icon = 'fa-book-open';
                                    $link = "reading.php";
                                    $btnText = 'Read';
                                    break;
                                case 'checkpoint':
                                    $icon = 'fa-flag-checkered';
                                    $link = "simulation.php"; // Or special quiz
                                    $btnText = 'Final Exam';
                                    break;
                            }

                            // If linking wrapper to mark completion, we might need an intermediate step or handle valid completion in corresponding pages.
                            // For MVP, we'll auto-mark completion when clicking "Start" for reading/grammar, 
                            // but for Quizzes we should ideally wait for result.
                            // Here: simple JS tracker on click for non-graded types.
                            ?>
                            <div
                                class="module-card <?php echo $isCompleted ? 'completed' : ($isLocked ? 'locked' : 'active'); ?>">
                                <div class="module-status-icon">
                                    <?php if ($isCompleted): ?>
                                        <i class="fas fa-check"></i>
                                    <?php elseif ($isLocked): ?>
                                        <i class="fas fa-lock"></i>
                                    <?php else: ?>
                                        <i class="fas fa-play"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="module-info">
                                    <div class="module-type">
                                        <?php echo ucfirst($module['module_type']); ?>
                                    </div>
                                    <h3 class="module-title">
                                        <?php echo htmlspecialchars($module['title']); ?>
                                    </h3>
                                </div>

                                <div class="module-action">
                                    <?php if ($isLocked): ?>
                                        <span class="btn btn-sm btn-disabled">Locked</span>
                                    <?php else: ?>
                                        <a href="<?php echo $link; ?>"
                                            onclick="markProgress(<?php echo $module['id']; ?>, '<?php echo $module['module_type']; ?>')"
                                            class="btn btn-sm <?php echo $isCompleted ? 'btn-outline' : 'btn-primary'; ?>">
                                            <?php echo $isCompleted ? 'Review' : $btnText; ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
    .path-header {
        background: linear-gradient(135deg, var(--primary-600), var(--primary-800));
        color: white;
        padding: 60px 0;
        margin-bottom: 40px;
    }

    .path-title {
        font-size: 2.5rem;
        font-weight: 800;
        margin: 10px 0;
    }

    .path-desc {
        font-size: 1.1rem;
        opacity: 0.9;
        max-width: 600px;
    }

    .path-progress-bar {
        margin-top: 30px;
        max-width: 400px;
    }

    .progress {
        height: 10px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 8px;
    }

    .progress-bar {
        height: 100%;
        background: #4ade80;
        transition: width 0.5s ease;
    }

    .progress-text {
        font-size: 0.9rem;
        font-weight: 600;
    }

    .badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        background: rgba(255, 255, 255, 0.2);
    }

    /* Timeline Map */
    .learning-path-map {
        position: relative;
        padding-left: 20px;
    }

    .path-level {
        display: flex;
        gap: 30px;
        margin-bottom: 60px;
        position: relative;
    }

    .level-marker {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 50px;
        flex-shrink: 0;
    }

    .level-number {
        width: 50px;
        height: 50px;
        background: var(--bg-card);
        border: 4px solid var(--primary-500);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.2rem;
        color: var(--primary-600);
        z-index: 2;
    }

    .level-line {
        flex-grow: 1;
        width: 4px;
        background: var(--border-light);
        margin-top: 10px;
        min-height: 50px;
    }

    .path-level:last-child .level-line {
        display: none;
    }

    .level-content {
        flex-grow: 1;
    }

    .level-title {
        font-size: 1.5rem;
        margin-bottom: 10px;
        color: var(--text-primary);
    }

    .level-desc {
        color: var(--text-secondary);
        margin-bottom: 25px;
    }

    /* Modules */
    .modules-list {
        display: grid;
        gap: 15px;
    }

    .module-card {
        display: flex;
        align-items: center;
        gap: 20px;
        background: var(--bg-card);
        padding: 20px;
        border-radius: 16px;
        border: 1px solid var(--border-light);
        transition: all 0.3s;
    }

    .module-card.locked {
        opacity: 0.6;
        background: var(--bg-tertiary);
    }

    .module-card.active {
        border-color: var(--primary-500);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.1);
        transform: scale(1.01);
    }

    .module-card.completed {
        border-color: var(--success-500);
    }

    .module-status-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-tertiary);
        color: var(--text-tertiary);
    }

    .module-card.active .module-status-icon {
        background: var(--primary-100);
        color: var(--primary-600);
    }

    .module-card.completed .module-status-icon {
        background: var(--success-100);
        color: var(--success-600);
    }

    .module-info {
        flex-grow: 1;
    }

    .module-type {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-tertiary);
        margin-bottom: 4px;
        font-weight: 700;
    }

    .module-title {
        margin: 0;
        font-size: 1.1rem;
        color: var(--text-primary);
    }

    [data-theme="dark"] .module-card {
        border-color: var(--border-medium);
    }

    [data-theme="dark"] .module-card.active {
        border-color: var(--primary-500);
    }

    [data-theme="dark"] .module-card.locked {
        background: #1e293b;
    }

    [data-theme="dark"] .module-status-icon {
        background: #334155;
    }

    .btn-disabled {
        background: var(--bg-tertiary);
        color: var(--text-tertiary);
        cursor: not-allowed;
    }
</style>

<script>
    function markProgress(moduleId, type) {
        // For 'static' content like grammar reading or vocab drill start, mark complete immediately
        // For quizzes, we usually wait for result, but for MVP let's auto-complete on start to unlock next
        // In production, this should be handled by the quiz completion API exclusively.

        if (type !== 'quiz' && type !== 'checkpoint') {
            fetch('<?php echo BASE_URL; ?>/process/update_path_progress.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ module_id: moduleId, completed: true })
            });
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>