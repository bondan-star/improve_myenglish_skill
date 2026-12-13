<?php
/**
 * Admin Categories Management
 */

$pageTitle = 'Categories';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fas fa-folder');
    $color = $_POST['color'] ?? '#6366f1';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Generate slug if empty
    if (!$slug) {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
    }

    if (!$name) {
        setFlash('error', 'Name harus diisi');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE vocab_categories SET name = ?, slug = ?, description = ?, icon = ?, color = ?, is_active = ? WHERE id = ?",
                    [$name, $slug, $description, $icon, $color, $is_active, $id]
                );
                setFlash('success', 'Category berhasil diupdate');
            } else {
                query(
                    "INSERT INTO vocab_categories (name, slug, description, icon, color, is_active) VALUES (?, ?, ?, ?, ?, ?)",
                    [$name, $slug, $description, $icon, $color, $is_active]
                );
                setFlash('success', 'Category berhasil ditambahkan');
            }
            header('Location: categories.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM vocab_categories WHERE id = ?", [$id]);
        setFlash('success', 'Category berhasil dihapus');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: categories.php');
    exit;
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM vocab_categories WHERE id = ?", [$id]);
}

// Get all categories with vocab count (using subquery for accuracy)
$categoryList = fetchAll("SELECT c.*, 
                          (SELECT COUNT(*) FROM vocabularies v WHERE v.category_id = c.id) as vocab_count 
                          FROM vocab_categories c 
                          ORDER BY c.name");

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title"><?php echo $action === 'edit' ? 'Edit Category' : 'Tambah Category'; ?></h3>
            <a href="categories.php" class="btn btn-sm btn-secondary no-premium">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-4);">
                <div class="form-group">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" class="form-input" required
                        value="<?php echo htmlspecialchars($editData['name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Slug</label>
                    <input type="text" name="slug" class="form-input" placeholder="auto-generated"
                        value="<?php echo htmlspecialchars($editData['slug'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-textarea"
                    rows="2"><?php echo htmlspecialchars($editData['description'] ?? ''); ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-4);">
                <div class="form-group">
                    <label class="form-label">Icon (Font Awesome class)</label>
                    <input type="text" name="icon" class="form-input" placeholder="fas fa-folder"
                        value="<?php echo htmlspecialchars($editData['icon'] ?? 'fas fa-folder'); ?>">
                    <p class="form-hint">Contoh: fas fa-paw, fas fa-utensils, fas fa-car</p>
                </div>

                <div class="form-group">
                    <label class="form-label">Color</label>
                    <input type="color" name="color" class="form-input" style="height: 42px; padding: 4px;"
                        value="<?php echo htmlspecialchars($editData['color'] ?? '#6366f1'); ?>">
                </div>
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
                <a href="categories.php" class="btn btn-secondary no-premium">Batal</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6);">
        <p style="color: var(--text-secondary);">Total: <?php echo count($categoryList); ?> kategori</p>
        <a href="?action=add" class="btn btn-primary no-premium">
            <i class="fas fa-plus"></i> Tambah Category
        </a>
    </div>

    <div class="category-grid">
        <?php foreach ($categoryList as $cat): ?>
            <div class="card category-card" style="cursor: default;">
                <div class="category-icon" style="background: <?php echo htmlspecialchars($cat['color']); ?>;">
                    <i class="<?php echo htmlspecialchars($cat['icon']); ?>"></i>
                </div>
                <h3 class="category-name"><?php echo htmlspecialchars($cat['name']); ?></h3>
                <p class="category-count"><?php echo $cat['vocab_count']; ?> vocabulary</p>

                <div style="display: flex; gap: var(--spacing-2); margin-top: var(--spacing-4);">
                    <a href="?action=edit&id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-primary no-premium">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="vocabulary.php?action=add&category_id=<?php echo $cat['id']; ?>"
                        class="btn btn-sm btn-success no-premium" title="Tambah Vocabulary">
                        <i class="fas fa-plus"></i>
                    </a>
                    <a href="?action=delete&id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-danger"
                        onclick="return confirm('Hapus kategori ini? Semua vocabulary di dalamnya akan ikut terhapus!')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>