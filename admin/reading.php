<?php
/**
 * Admin Reading Comprehension Management
 */

$pageTitle = 'Reading Comprehension';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

// Auto-fix for missing created_at column in reading_passages
try {
    $conn = getConnection();
    $cols = $conn->query("DESCRIBE reading_passages")->fetchAll();
    $hasCreated = false;
    foreach ($cols as $c) {
        if (strtolower($c['Field']) === 'created_at')
            $hasCreated = true;
    }
    if (!$hasCreated) {
        $conn->exec("ALTER TABLE reading_passages ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
    } else {
        $conn->exec("ALTER TABLE reading_passages MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        $conn->exec("UPDATE reading_passages SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL OR created_at = '0000-00-00 00:00:00'");
    }
} catch (Exception $e) { /* ignore */
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Handle Passage form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_passage'])) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'beginner';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (!$title || !$content) {
        setFlash('error', 'Title and Content are required');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE reading_passages SET title = ?, content = ?, difficulty = ?, is_active = ? WHERE id = ?",
                    [$title, $content, $difficulty, $is_active, $id]
                );
                setFlash('success', 'Passage updated successfully');
            } else {
                query(
                    "INSERT INTO reading_passages (title, content, difficulty, is_active) VALUES (?, ?, ?, ?)",
                    [$title, $content, $difficulty, $is_active]
                );
                setFlash('success', 'Passage added successfully');
            }
            header('Location: reading.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle Question form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_question'])) {
    $passage_id = intval($_POST['passage_id'] ?? 0);
    $question_id = intval($_POST['question_id'] ?? 0);
    $question_text = trim($_POST['question'] ?? '');
    $opt_a = trim($_POST['option_a'] ?? '');
    $opt_b = trim($_POST['option_b'] ?? '');
    $opt_c = trim($_POST['option_c'] ?? '');
    $opt_d = trim($_POST['option_d'] ?? '');
    $correct = $_POST['correct_option'] ?? 'A';

    if (!$question_text || !$opt_a || !$opt_b) {
        setFlash('error', 'Question and at least two options are required');
    } else {
        try {
            if ($question_id) {
                query(
                    "UPDATE reading_questions SET question = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ? WHERE id = ?",
                    [$question_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct, $question_id]
                );
                setFlash('success', 'Question updated successfully');
            } else {
                query(
                    "INSERT INTO reading_questions (passage_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$passage_id, $question_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct]
                );
                setFlash('success', 'Question added successfully');
            }
            header('Location: reading.php?action=questions&id=' . $passage_id);
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete_passage' && $id) {
    try {
        query("DELETE FROM reading_passages WHERE id = ?", [$id]);
        setFlash('success', 'Passage deleted successfully');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: reading.php');
    exit;
}

if ($action === 'delete_question' && $id) {
    $passage_id = intval($_GET['passage_id'] ?? 0);
    try {
        query("DELETE FROM reading_questions WHERE id = ?", [$id]);
        setFlash('success', 'Question deleted successfully');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: reading.php?action=questions&id=' . $passage_id);
    exit;
}

// Get data for views
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM reading_passages WHERE id = ?", [$id]);
}

$questions = [];
$currentPassage = null;
if ($action === 'questions' && $id) {
    $currentPassage = fetchOne("SELECT * FROM reading_passages WHERE id = ?", [$id]);
    $questions = fetchAll("SELECT * FROM reading_questions WHERE passage_id = ? ORDER BY id ASC", [$id]);
}

$editQuestion = null;
if ($action === 'edit_question' && $id) {
    $editQuestion = fetchOne("SELECT * FROM reading_questions WHERE id = ?", [$id]);
    $currentPassage = fetchOne("SELECT * FROM reading_passages WHERE id = ?", [$editQuestion['passage_id']]);
}

$passages = fetchAll("SELECT p.*, (SELECT COUNT(*) FROM reading_questions WHERE passage_id = p.id) as question_count 
             FROM reading_passages p 
             ORDER BY p.created_at DESC, p.id DESC");

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Passage Form -->
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title">
                <?php echo $action === 'edit' ? 'Edit Passage' : 'New Passage'; ?>
            </h3>
            <a href="reading.php" class="btn btn-sm btn-secondary no-premium"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="save_passage" value="1">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-input" required
                        value="<?php echo htmlspecialchars($editData['title'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Difficulty *</label>
                    <select name="difficulty" class="form-select" required>
                        <option value="beginner" <?php echo ($editData['difficulty'] ?? '') === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                        <option value="intermediate" <?php echo ($editData['difficulty'] ?? '') === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                        <option value="advanced" <?php echo ($editData['difficulty'] ?? '') === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Content *</label>
                    <textarea name="content" class="form-textarea" rows="12"
                        required><?php echo htmlspecialchars($editData['content'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="is_active" value="1" <?php echo ($editData['is_active'] ?? 1) ? 'checked' : ''; ?>>
                        Active
                    </label>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary no-premium"><i class="fas fa-save"></i> Save
                        Passage</button>
                    <a href="reading.php" class="btn btn-secondary no-premium">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'questions' || $action === 'edit_question'): ?>
    <!-- questions Management -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Questions for:
                <?php echo htmlspecialchars($currentPassage['title']); ?>
            </h3>
            <a href="reading.php" class="btn btn-sm btn-secondary no-premium"><i class="fas fa-arrow-left"></i> Back to
                Passages</a>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: 1fr 400px; gap: 30px;">
                <!-- List of Questions -->
                <div>
                    <?php if (empty($questions) && $action === 'questions'): ?>
                        <div style="text-align: center; padding: 40px; background: var(--bg-tertiary); border-radius: 12px;">
                            <i class="fas fa-question-circle"
                                style="font-size: 3rem; color: var(--text-tertiary); margin-bottom: 15px;"></i>
                            <p>No questions added yet for this passage.</p>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ($questions as $i => $q): ?>
                                <div class="card no-premium" style="padding: 20px; border: 1px solid var(--border-light);">
                                    <div
                                        style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                                        <h4 style="font-weight: 700;">
                                            <?php echo ($i + 1) . '. ' . htmlspecialchars($q['question']); ?>
                                        </h4>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="?action=edit_question&id=<?php echo $q['id']; ?>"
                                                class="btn btn-sm btn-secondary no-premium"><i class="fas fa-edit"></i></a>
                                            <a href="?action=delete_question&id=<?php echo $q['id']; ?>&passage_id=<?php echo $currentPassage['id']; ?>"
                                                class="btn btn-sm btn-danger" onclick="return confirm('Delete question?')"><i
                                                    class="fas fa-trash"></i></a>
                                        </div>
                                    </div>
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 5px; font-size: 0.9rem;">
                                        <div
                                            style="<?php echo $q['correct_option'] === 'A' ? 'color: var(--success-600); font-weight: 700;' : 'color: var(--text-secondary);'; ?>">
                                            A:
                                            <?php echo htmlspecialchars($q['option_a']); ?>
                                        </div>
                                        <div
                                            style="<?php echo $q['correct_option'] === 'B' ? 'color: var(--success-600); font-weight: 700;' : 'color: var(--text-secondary);'; ?>">
                                            B:
                                            <?php echo htmlspecialchars($q['option_b']); ?>
                                        </div>
                                        <div
                                            style="<?php echo $q['correct_option'] === 'C' ? 'color: var(--success-600); font-weight: 700;' : 'color: var(--text-secondary);'; ?>">
                                            C:
                                            <?php echo htmlspecialchars($q['option_c']); ?>
                                        </div>
                                        <div
                                            style="<?php echo $q['correct_option'] === 'D' ? 'color: var(--success-600); font-weight: 700;' : 'color: var(--text-secondary);'; ?>">
                                            D:
                                            <?php echo htmlspecialchars($q['option_d']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Add/Edit Question Form -->
                <div class="card no-premium"
                    style="padding: 24px; background: var(--bg-tertiary); position: sticky; top: 20px;">
                    <h4 style="margin-bottom: 20px;">
                        <?php echo $editQuestion ? 'Edit Question' : 'Add New Question'; ?>
                    </h4>
                    <form method="POST">
                        <input type="hidden" name="save_question" value="1">
                        <input type="hidden" name="passage_id" value="<?php echo $currentPassage['id']; ?>">
                        <input type="hidden" name="question_id" value="<?php echo $editQuestion['id'] ?? 0; ?>">

                        <div class="form-group">
                            <label class="form-label">Question Text *</label>
                            <textarea name="question" class="form-textarea" rows="3"
                                required><?php echo htmlspecialchars($editQuestion['question'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option A *</label>
                            <input type="text" name="option_a" class="form-input" required
                                value="<?php echo htmlspecialchars($editQuestion['option_a'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option B *</label>
                            <input type="text" name="option_b" class="form-input" required
                                value="<?php echo htmlspecialchars($editQuestion['option_b'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option C</label>
                            <input type="text" name="option_c" class="form-input"
                                value="<?php echo htmlspecialchars($editQuestion['option_c'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option D</label>
                            <input type="text" name="option_d" class="form-input"
                                value="<?php echo htmlspecialchars($editQuestion['option_d'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Correct Option *</label>
                            <select name="correct_option" class="form-select" required>
                                <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                                    <option value="<?php echo $opt; ?>" <?php echo ($editQuestion['correct_option'] ?? '') === $opt ? 'selected' : ''; ?>>
                                        Option
                                        <?php echo $opt; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 20px;">
                            <button type="submit" class="btn btn-primary w-full no-premium">
                                <?php echo $editQuestion ? 'Update Question' : 'Add Question'; ?>
                            </button>
                            <?php if ($editQuestion): ?>
                                <a href="?action=questions&id=<?php echo $currentPassage['id']; ?>"
                                    class="btn btn-secondary no-premium">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Passage List View -->
    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <p style="color: var(--text-secondary);">Manage your interactive reading passages and comprehension quizzes.</p>
        <div style="display: flex; gap: 10px;">
            <a href="reading_import.php" class="btn btn-secondary"><i class="fas fa-file-import"></i> Import CSV</a>
            <a href="?action=add" class="btn btn-primary no-premium"><i class="fas fa-plus"></i> New Passage</a>
        </div>
    </div>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Passage Title</th>
                    <th>Difficulty</th>
                    <th>Questions</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($passages as $p): ?>
                    <tr>
                        <td>
                            <strong style="font-size: 1.1rem;">
                                <?php echo htmlspecialchars($p['title']); ?>
                            </strong>
                            <div style="font-size: 0.8rem; color: var(--text-tertiary); margin-top: 4px;">
                                Created: <?php
                                $dateStr = $p['created_at'] ?? '';
                                $timestamp = strtotime($dateStr);
                                if ($timestamp && $dateStr !== '0000-00-00 00:00:00') {
                                    echo date('d M Y', $timestamp);
                                } else {
                                    // Fallback to today for new records if database failed to set default
                                    echo date('d M Y');
                                }
                                ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?php
                            echo $p['difficulty'] === 'beginner' ? 'success' : ($p['difficulty'] === 'intermediate' ? 'warning' : 'error');
                            ?>">
                                <?php echo ucfirst($p['difficulty']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge" style="background: var(--bg-tertiary); color: var(--text-primary);">
                                <?php echo $p['question_count']; ?> Questions
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $p['is_active'] ? 'success' : 'error'; ?>">
                                <?php echo $p['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td class="table-actions">
                            <a href="?action=questions&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline no-premium"
                                title="Manage Questions" style="color: var(--primary-600); border-color: var(--primary-200);">
                                <i class="fas fa-tasks"></i> Questions
                            </a>
                            <a href="?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-secondary no-premium"
                                title="Edit Passage">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?action=delete_passage&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger"
                                title="Delete" onclick="return confirm('Delete this passage and all its questions?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>