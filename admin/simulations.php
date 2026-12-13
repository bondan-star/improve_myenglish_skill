<?php
/**
 * Admin Mock Test (Simulations) Management
 */

$pageTitle = 'Exam Simulator';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Handle Simulation form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_simulation'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = $_POST['type'] ?? 'GENERAL';
    $difficulty = $_POST['difficulty'] ?? 'Intermediate';
    $duration = intval($_POST['duration_minutes'] ?? 0);

    if (!$title || !$duration) {
        setFlash('error', 'Title and Duration are required');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE simulations SET title = ?, description = ?, type = ?, difficulty = ?, duration_minutes = ? WHERE id = ?",
                    [$title, $description, $type, $difficulty, $duration, $id]
                );
                setFlash('success', 'Simulation updated successfully');
            } else {
                query(
                    "INSERT INTO simulations (title, description, type, difficulty, duration_minutes) VALUES (?, ?, ?, ?, ?)",
                    [$title, $description, $type, $difficulty, $duration]
                );
                setFlash('success', 'Simulation added successfully');
            }
            header('Location: simulations.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM simulations WHERE id = ?", [$id]);
        setFlash('success', 'Simulation deleted successfully');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: simulations.php');
    exit;
}

// Get data for views
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM simulations WHERE id = ?", [$id]);
}

$simulations = fetchAll("SELECT s.*, 
    (SELECT COUNT(*) FROM simulation_sections WHERE simulation_id = s.id) as section_count,
    (SELECT COUNT(*) FROM simulation_questions q JOIN simulation_sections sec ON q.section_id = sec.id WHERE sec.simulation_id = s.id) as question_count 
    FROM simulations s ORDER BY created_at DESC");

require_once __DIR__ . '/includes/header.php';
?>

<div class="no-premium"
    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-weight: 700;">Manage Exam Simulator</h2>
        <p style="color: var(--text-secondary);">Create and manage IELTS, TOEFL, and general English mock tests.</p>
    </div>
    <?php if ($action !== 'add' && $action !== 'edit'): ?>
        <div style="display: flex; gap: 10px;">
            <a href="simulation_import.php" class="btn btn-secondary"><i class="fas fa-file-import"></i> Import CSV</a>
            <a href="?action=add" class="btn btn-primary no-premium"><i class="fas fa-plus"></i> New Simulation</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card no-premium" style="max-width: 800px;">
        <div class="card-header">
            <h3 class="card-title">
                <?php echo $action === 'edit' ? 'Edit Simulation' : 'Create New Simulation'; ?>
            </h3>
            <a href="simulations.php" class="btn btn-sm btn-secondary no-premium">Cancel</a>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="save_simulation" value="1">

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label">Simulation Title *</label>
                    <input type="text" name="title" class="form-input" required
                        placeholder="e.g. IELTS Academic Reading Practice 1"
                        value="<?php echo htmlspecialchars($editData['title'] ?? ''); ?>">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label">Test Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="IELTS" <?php echo ($editData['type'] ?? '') === 'IELTS' ? 'selected' : ''; ?>>IELTS
                            </option>
                            <option value="TOEFL" <?php echo ($editData['type'] ?? '') === 'TOEFL' ? 'selected' : ''; ?>>TOEFL
                            </option>
                            <option value="GENERAL" <?php echo ($editData['type'] ?? 'GENERAL') === 'GENERAL' ? 'selected' : ''; ?>>General</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Difficulty *</label>
                        <select name="difficulty" class="form-select" required>
                            <option value="Beginner" <?php echo ($editData['difficulty'] ?? '') === 'Beginner' ? 'selected' : ''; ?>>Beginner</option>
                            <option value="Intermediate" <?php echo ($editData['difficulty'] ?? 'Intermediate') === 'Intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                            <option value="Advanced" <?php echo ($editData['difficulty'] ?? '') === 'Advanced' ? 'selected' : ''; ?>>Advanced</option>
                            <option value="Expert" <?php echo ($editData['difficulty'] ?? '') === 'Expert' ? 'selected' : ''; ?>>Expert</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Duration (Minutes) *</label>
                        <input type="number" name="duration_minutes" class="form-input" required min="1"
                            value="<?php echo htmlspecialchars($editData['duration_minutes'] ?? '60'); ?>">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-textarea" rows="4"
                        placeholder="Briefly describe what this test covers..."><?php echo htmlspecialchars($editData['description'] ?? ''); ?></textarea>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Simulation</button>
                    <a href="simulations.php" class="btn btn-secondary no-premium">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Simulation Test</th>
                    <th>Type & Level</th>
                    <th>Stats</th>
                    <th>Duration</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($simulations)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 3rem; color: var(--text-tertiary);">
                            <i class="fas fa-file-alt"
                                style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.3;"></i>
                            No simulations found. Create your first mock test!
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($simulations as $sim): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 700; font-size: 1.05rem; color: var(--text-primary);">
                                <?php echo htmlspecialchars($sim['title']); ?>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--text-tertiary); margin-top: 4px;">
                                Created:
                                <?php echo date('d M Y, H:i', strtotime($sim['created_at'])); ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background: <?php
                            echo $sim['type'] === 'IELTS' ? 'rgba(34, 197, 94, 0.1)' : ($sim['type'] === 'TOEFL' ? 'rgba(59, 130, 246, 0.1)' : 'rgba(107, 114, 128, 0.1)');
                            ?>; color: <?php
                            echo $sim['type'] === 'IELTS' ? '#16a34a' : ($sim['type'] === 'TOEFL' ? '#2563eb' : '#4b5563');
                            ?>; font-weight: 700; margin-right: 5px;">
                                <?php echo $sim['type']; ?>
                            </span>
                            <span class="badge badge-<?php
                            echo strtolower($sim['difficulty']) === 'beginner' ? 'success' : (strtolower($sim['difficulty']) === 'advanced' ? 'error' : 'warning');
                            ?>">
                                <?php echo $sim['difficulty']; ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 15px;">
                                <div title="Sections">
                                    <i class="fas fa-layer-group" style="color: var(--text-tertiary);"></i>
                                    <span style="font-weight: 600;">
                                        <?php echo $sim['section_count']; ?>
                                    </span>
                                </div>
                                <div title="Questions">
                                    <i class="fas fa-question-circle" style="color: var(--text-tertiary);"></i>
                                    <span style="font-weight: 600;">
                                        <?php echo $sim['question_count']; ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <i class="far fa-clock" style="color: var(--text-tertiary);"></i>
                            <span style="font-weight: 500;">
                                <?php echo $sim['duration_minutes']; ?> min
                            </span>
                        </td>
                        <td class="table-actions">
                            <a href="simulation_details.php?id=<?php echo $sim['id']; ?>"
                                class="btn btn-sm btn-primary no-premium" title="Manage Questions">
                                <i class="fas fa-list-ol"></i> Manage Q&A
                            </a>
                            <a href="?action=edit&id=<?php echo $sim['id']; ?>" class="btn btn-sm btn-secondary no-premium"
                                title="Edit Info">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?action=delete&id=<?php echo $sim['id']; ?>" class="btn btn-sm btn-danger"
                                onclick="return confirm('WARNING: Are you sure you want to delete this simulation? This will remove all sections and questions.')"
                                title="Delete">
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