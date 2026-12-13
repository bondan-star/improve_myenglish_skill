<?php
/**
 * Admin Resource (PDF) Management
 */

$pageTitle = 'PDF Resources';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$filterCategory = $_GET['category'] ?? '';

$pdfCategories = [
    'article' => [
        'label' => 'Articles',
        'icon' => 'fas fa-newspaper',
        'color' => '#3b82f6'
    ],
    'vocabulary' => [
        'label' => 'Vocabulary',
        'icon' => 'fas fa-spell-check',
        'color' => '#10b981'
    ],
    'toefl' => [
        'label' => 'TOEFL Prep',
        'icon' => 'fas fa-graduation-cap',
        'color' => '#f59e0b'
    ],
    'ielts' => [
        'label' => 'IELTS Prep',
        'icon' => 'fas fa-certificate',
        'color' => '#ef4444'
    ]
];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? 'article');

    if (!$title) {
        setFlash('error', 'Judul harus diisi');
    } else {
        try {
            if ($action === 'add') {
                if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['pdf_file'];
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                    if ($ext !== 'pdf') {
                        setFlash('error', 'Hanya file PDF yang diperbolehkan');
                    } else {
                        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.]+/', '_', $file['name']);
                        $uploadDir = __DIR__ . '/../uploads/resources/';

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0777, true);
                        }

                        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                            query(
                                "INSERT INTO resources (title, file_path, file_size, description, category) VALUES (?, ?, ?, ?, ?)",
                                [$title, 'uploads/resources/' . $filename, $file['size'], $description, $category]
                            );
                            setFlash('success', 'File PDF berhasil diunggah ke kategori ' . ($pdfCategories[$category]['label'] ?? $category));
                            header('Location: resources.php?category=' . $category);
                            exit;
                        } else {
                            setFlash('error', 'Gagal memindahkan file yang diunggah');
                        }
                    }
                } else {
                    setFlash('error', 'Silakan pilih file PDF');
                }
            } elseif ($action === 'edit' && $id) {
                // Update title, description, and category
                query(
                    "UPDATE resources SET title = ?, description = ?, category = ? WHERE id = ?",
                    [$title, $description, $category, $id]
                );

                // If a new file is uploaded
                if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['pdf_file'];
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                    if ($ext === 'pdf') {
                        // Delete old file
                        $oldFile = fetchOne("SELECT file_path FROM resources WHERE id = ?", [$id]);
                        if ($oldFile && file_exists(__DIR__ . '/../' . $oldFile['file_path'])) {
                            unlink(__DIR__ . '/../' . $oldFile['file_path']);
                        }

                        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.]+/', '_', $file['name']);
                        if (move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/resources/' . $filename)) {
                            query(
                                "UPDATE resources SET file_path = ?, file_size = ? WHERE id = ?",
                                ['uploads/resources/' . $filename, $file['size'], $id]
                            );
                        }
                    }
                }

                setFlash('success', 'Resource berhasil diperbarui');
                header('Location: resources.php?category=' . $category);
                exit;
            }
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        $resource = fetchOne("SELECT file_path, category FROM resources WHERE id = ?", [$id]);
        $cat = $resource['category'] ?? '';
        if ($resource && file_exists(__DIR__ . '/../' . $resource['file_path'])) {
            unlink(__DIR__ . '/../' . $resource['file_path']);
        }
        query("DELETE FROM resources WHERE id = ?", [$id]);
        setFlash('success', 'Resource berhasil dihapus');
        header('Location: resources.php' . ($cat ? '?category=' . $cat : ''));
        exit;
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM resources WHERE id = ?", [$id]);
}

// Get resources based on filter
$sql = "SELECT * FROM resources";
$params = [];
if ($filterCategory) {
    $sql .= " WHERE category = ?";
    $params[] = $filterCategory;
}
$sql .= " ORDER BY created_at DESC";
$resourcesList = fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .category-tabs {
        display: flex;
        gap: var(--spacing-2);
        margin-bottom: var(--spacing-6);
        overflow-x: auto;
        padding-bottom: var(--spacing-2);
    }

    .category-tab {
        display: flex;
        align-items: center;
        gap: var(--spacing-2);
        padding: var(--spacing-2) var(--spacing-6);
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-full);
        color: var(--text-secondary);
        font-weight: 600;
        transition: all var(--transition-fast);
        white-space: nowrap;
        text-decoration: none;
        box-shadow: var(--shadow-sm);
    }

    .category-tab:hover {
        background: var(--bg-tertiary);
        color: var(--text-primary);
        transform: translateY(-1px);
        box-shadow: var(--shadow-md);
    }

    .category-tab.active {
        background: var(--primary-600);
        border-color: var(--primary-600);
        color: white;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .table th:nth-child(2) {
        width: 35%;
    }

    .table th:nth-child(3) {
        width: 15%;
    }

    .table th:nth-child(4) {
        width: 25%;
    }

    .table th:nth-child(5) {
        width: 20%;
    }

    .table tr {
        transition: background-color 0.2s ease;
    }

    .table tr:hover {
        background-color: var(--bg-tertiary) !important;
    }

    [data-theme="dark"] .table tr:hover {
        background-color: rgba(255, 255, 255, 0.03) !important;
    }
</style>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title">
                <?php echo $action === 'edit' ? 'Edit PDF Resource' : 'Upload PDF Baru'; ?>
            </h3>
            <a href="resources.php<?php echo $filterCategory ? '?category=' . $filterCategory : ''; ?>"
                class="btn btn-sm btn-secondary no-premium">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">Kategori *</label>
                <select name="category" class="form-select" required>
                    <?php foreach ($pdfCategories as $key => $cat): ?>
                        <option value="<?php echo $key; ?>" <?php echo ($editData['category'] ?? $filterCategory ?? 'article') === $key ? 'selected' : ''; ?>>
                            <?php echo $cat['label']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Judul Resource *</label>
                <input type="text" name="title" class="form-input" required
                    value="<?php echo htmlspecialchars($editData['title'] ?? ''); ?>"
                    placeholder="Contoh: Modul Grammar Lengkap">
            </div>

            <div class="form-group">
                <label class="form-label">File PDF
                    <?php echo $action === 'add' ? '*' : '(Kosongkan jika tidak ingin mengganti)'; ?>
                </label>
                <input type="file" name="pdf_file" class="form-input" accept=".pdf" <?php echo $action === 'add' ? 'required' : ''; ?>>
                <?php if ($action === 'edit' && !empty($editData['file_path'])): ?>
                    <p class="form-hint" style="margin-top: 5px;">File saat ini:
                        <?php echo basename($editData['file_path']); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi (Opsional)</label>
                <textarea name="description" class="form-textarea"
                    rows="4"><?php echo htmlspecialchars($editData['description'] ?? ''); ?></textarea>
            </div>

            <div style="display: flex; gap: var(--spacing-3);">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
                <a href="resources.php<?php echo $filterCategory ? '?category=' . $filterCategory : ''; ?>"
                    class="btn btn-secondary no-premium">Batal</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <div class="category-tabs">
        <a href="resources.php" class="category-tab <?php echo !$filterCategory ? 'active' : ''; ?>">
            <i class="fas fa-th-large"></i> Semua PDF
        </a>
        <?php foreach ($pdfCategories as $key => $cat): ?>
            <a href="?category=<?php echo $key; ?>"
                class="category-tab <?php echo $filterCategory === $key ? 'active' : ''; ?>">
                <i class="<?php echo $cat['icon']; ?>"></i> <?php echo $cat['label']; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6);">
        <div>
            <h2 style="font-size: var(--font-size-2xl); font-weight: 700;">
                <?php echo $filterCategory ? $pdfCategories[$filterCategory]['label'] : 'Semua PDF Resources'; ?>
            </h2>
            <p style="color: var(--text-secondary);">
                Total: <?php echo count($resourcesList); ?> file PDF ditemukan
            </p>
        </div>
        <a href="?action=add<?php echo $filterCategory ? '&category=' . $filterCategory : ''; ?>"
            class="btn btn-primary no-premium">
            <i class="fas fa-plus"></i> Upload PDF Baru
        </a>
    </div>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Judul & Deskripsi</th>
                    <th>Kategori</th>
                    <th>Info File</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resourcesList as $i => $resource): ?>
                    <tr>
                        <td>
                            <?php echo $i + 1; ?>
                        </td>
                        <td>
                            <strong>
                                <?php echo htmlspecialchars($resource['title']); ?>
                            </strong>
                            <?php if ($resource['description']): ?>
                                <p style="font-size: 0.85em; color: var(--text-tertiary); margin-top: 4px; max-width: 400px;">
                                    <?php echo htmlspecialchars($resource['description']); ?>
                                </p>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge"
                                style="background: <?php echo $pdfCategories[$resource['category']]['color'] ?? '#64748b'; ?>20; color: <?php echo $pdfCategories[$resource['category']]['color'] ?? '#64748b'; ?>;">
                                <i
                                    class="<?php echo $pdfCategories[$resource['category']]['icon'] ?? 'fas fa-file-pdf'; ?>"></i>
                                <?php echo $pdfCategories[$resource['category']]['label'] ?? ucfirst($resource['category']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="file-info-col" style="display: flex; flex-direction: column; gap: 8px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div
                                        style="width: 32px; height: 32px; background: var(--primary-50); color: var(--primary-600); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                                        <i class="fas fa-hdd"></i>
                                    </div>
                                    <div style="display: flex; flex-direction: column;">
                                        <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-primary);">
                                            <?php echo round($resource['file_size'] / 1024 / 1024, 2); ?> MB
                                        </span>
                                        <span
                                            style="font-size: 0.7rem; color: var(--text-tertiary); text-transform: uppercase; letter-spacing: 0.5px;">Ukuran
                                            File</span>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div
                                        style="width: 32px; height: 32px; background: var(--bg-tertiary); color: var(--text-secondary); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div style="display: flex; flex-direction: column;">
                                        <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-secondary);">
                                            <?php echo date('d M Y', strtotime($resource['created_at'])); ?>
                                        </span>
                                        <span
                                            style="font-size: 0.7rem; color: var(--text-tertiary); text-transform: uppercase; letter-spacing: 0.5px;">Tanggal
                                            Upload</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="<?php echo BASE_URL . '/' . $resource['file_path']; ?>"
                                    class="btn btn-sm btn-secondary" target="_blank" title="Preview">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?action=edit&id=<?php echo $resource['id']; ?>&category=<?php echo $filterCategory; ?>"
                                    class="btn btn-sm btn-primary no-premium" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $resource['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Hapus file ini?')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($resourcesList)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px;">
                            <i class="fas fa-folder-open"
                                style="font-size: 3rem; color: var(--text-tertiary); margin-bottom: 20px; display: block;"></i>
                            Belum ada file PDF di kategori ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>