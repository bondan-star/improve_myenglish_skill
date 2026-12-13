<?php
/**
 * Admin Grammar Management
 */

$pageTitle = 'Grammar';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $slug = trim($_POST['slug'] ?? '');
    $content = $_POST['content'] ?? '';
    $example = $_POST['example'] ?? '';
    $difficulty = $_POST['difficulty'] ?? 'beginner';
    $order_no = intval($_POST['order_no'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Generate slug if empty
    if (!$slug) {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
    }

    if (!$title) {
        setFlash('error', 'Title harus diisi');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE grammar SET title = ?, category = ?, slug = ?, content = ?, example = ?, difficulty = ?, order_no = ?, is_active = ? WHERE id = ?",
                    [$title, $category, $slug, $content, $example, $difficulty, $order_no, $is_active, $id]
                );
                setFlash('success', 'Grammar berhasil diupdate');
            } else {
                query(
                    "INSERT INTO grammar (title, category, slug, content, example, difficulty, order_no, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [$title, $category, $slug, $content, $example, $difficulty, $order_no, $is_active]
                );
                setFlash('success', 'Grammar berhasil ditambahkan');
            }
            header('Location: grammar.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM grammar WHERE id = ?", [$id]);
        setFlash('success', 'Grammar berhasil dihapus');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: grammar.php');
    exit;
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM grammar WHERE id = ?", [$id]);
}

// Get all grammar - ORDER BY ID ASC to match public page structure
$grammarList = fetchAll("SELECT * FROM grammar ORDER BY id ASC");

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title"><?php echo $action === 'edit' ? 'Edit Grammar' : 'Tambah Grammar'; ?></h3>
            <a href="grammar.php" class="btn btn-sm btn-secondary no-premium">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-4);">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-input" required
                        value="<?php echo htmlspecialchars($editData['title'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Category *</label>
                    <select name="category" class="form-select" required>
                        <?php
                        $categories = ['Past Tense', 'Present Tense', 'Future Tense', 'Past Future Tense', 'Others', 'General'];
                        $currentCat = $editData['category'] ?? 'General';
                        foreach ($categories as $cat):
                            ?>
                            <option value="<?php echo $cat; ?>" <?php echo $currentCat === $cat ? 'selected' : ''; ?>>
                                <?php echo $cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Slug</label>
                    <input type="text" name="slug" class="form-input" placeholder="auto-generated"
                        value="<?php echo htmlspecialchars($editData['slug'] ?? ''); ?>">
                    <p class="form-hint">Kosongkan untuk generate otomatis</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Order No</label>
                    <input type="number" name="order_no" class="form-input"
                        value="<?php echo htmlspecialchars($editData['order_no'] ?? '0'); ?>">
                    <p class="form-hint">Urutan tampilan (kecil ke besar)</p>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Difficulty *</label>
                <select name="difficulty" class="form-select" required>
                    <option value="beginner" <?php echo ($editData['difficulty'] ?? '') === 'beginner' ? 'selected' : ''; ?>>
                        Beginner</option>
                    <option value="intermediate" <?php echo ($editData['difficulty'] ?? '') === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                    <option value="advanced" <?php echo ($editData['difficulty'] ?? '') === 'advanced' ? 'selected' : ''; ?>>
                        Advanced</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Content (HTML)</label>
                <textarea name="content" class="form-textarea"
                    rows="10"><?php echo htmlspecialchars($editData['content'] ?? ''); ?></textarea>
                <p class="form-hint">Gunakan tag HTML seperti &lt;h3&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;li&gt;, &lt;strong&gt;
                </p>
            </div>

            <div class="form-group">
                <label class="form-label">Examples (HTML)</label>
                <textarea name="example" class="form-textarea"
                    rows="6"><?php echo htmlspecialchars($editData['example'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label style="display: flex; align-items: center; gap: var(--spacing-2); cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" <?php echo ($editData['is_active'] ?? 1) ? 'checked' : ''; ?>>
                    <span>Active</span>
                </label>
            </div>

            <div style="display: flex; gap: var(--spacing-3);">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
                <a href="grammar.php" class="btn btn-secondary no-premium">Batal</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6);">
        <p style="color: var(--text-secondary);">Total: <?php echo count($grammarList); ?> materi grammar</p>
        <a href="?action=add" class="btn btn-primary no-premium">
            <i class="fas fa-plus"></i> Tambah Grammar
        </a>
    </div>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Category</th>
                    <th>Title</th>
                    <th>Difficulty</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grammarList as $i => $grammar): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td>
                            <span
                                class="badge badge-primary"><?php echo htmlspecialchars($grammar['category'] ?? 'General'); ?></span>
                        </td>
                        <td><strong><?php echo htmlspecialchars($grammar['title']); ?></strong></td>
                        <td>
                            <span
                                class="badge badge-<?php echo $grammar['difficulty'] === 'beginner' ? 'success' : ($grammar['difficulty'] === 'intermediate' ? 'warning' : 'error'); ?>">
                                <?php echo ucfirst($grammar['difficulty']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $grammar['is_active'] ? 'success' : 'error'; ?>">
                                <?php echo $grammar['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($grammar['created_at'])); ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="<?php echo BASE_URL; ?>/public/grammar-detail.php?slug=<?php echo $grammar['slug']; ?>"
                                    class="btn btn-sm btn-secondary" target="_blank" title="Preview">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?action=edit&id=<?php echo $grammar['id']; ?>"
                                    class="btn btn-sm btn-primary no-premium" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $grammar['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Hapus grammar ini?')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>