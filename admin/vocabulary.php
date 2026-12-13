<?php
/**
 * Admin Vocabulary Management
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$pageTitle = 'Vocabulary';
$filterCategory = $_GET['category'] ?? '';

// Basic lookup to update title if specific category selected
if ($filterCategory) {
    $catName = fetchOne("SELECT name FROM vocab_categories WHERE id = ?", [$filterCategory]);
    if ($catName) {
        $pageTitle = $catName['name'];
    }
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Get categories for dropdown
// Get categories for dropdown
try {
    $categories = fetchAll("SELECT * FROM vocab_categories WHERE is_active = 1 ORDER BY name");
    if (!is_array($categories)) {
        $categories = [];
    } else {
        // Check context to restrict dropdown (Oxford 5000 Exclusivity)
        $restrictId = $_GET['category'] ?? $_GET['category_id'] ?? null;

        // If editing, try to get category from DB if not in GET
        if (!$restrictId && isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
            $vocabCheck = fetchOne("SELECT category_id FROM vocabularies WHERE id = ?", [intval($_GET['id'])]);
            if ($vocabCheck)
                $restrictId = $vocabCheck['category_id'];
        }

        if ($restrictId) {
            // Find if this ID is Oxford 5000 or AWL
            $isRestricted = false;
            foreach ($categories as $cat) {
                // Check for Oxford 5000, IELTS (13), or AWL associated with the ID
                if (
                    $cat['id'] == $restrictId && (
                        stripos($cat['name'], 'Oxford 5000') !== false ||
                        stripos($cat['name'], 'Academic Word List') !== false ||
                        $cat['id'] == 13
                    )
                ) {
                    $isRestricted = true;
                    break;
                }
            }

            if ($isRestricted) {
                $categories = array_filter($categories, function ($c) use ($restrictId) {
                    return $c['id'] == $restrictId;
                });
            }
        }
    }
} catch (Exception $e) {
    $categories = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = intval($_POST['category_id'] ?? 0);
    $word_en = trim($_POST['word_en'] ?? '');
    $word_id = trim($_POST['word_id'] ?? '');
    $pronunciation = trim($_POST['pronunciation'] ?? '');
    $example_sentence = trim($_POST['example_sentence'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (!$word_en || !$word_id || !$category_id) {
        setFlash('error', 'Word EN, Word ID, dan Category harus diisi');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE vocabularies SET category_id = ?, word_en = ?, word_id = ?, pronunciation = ?, example_sentence = ?, is_active = ? WHERE id = ?",
                    [$category_id, $word_en, $word_id, $pronunciation, $example_sentence, $is_active, $id]
                );
                setFlash('success', 'Vocabulary berhasil diupdate');
            } else {
                query(
                    "INSERT INTO vocabularies (category_id, word_en, word_id, pronunciation, example_sentence, is_active) VALUES (?, ?, ?, ?, ?, ?)",
                    [$category_id, $word_en, $word_id, $pronunciation, $example_sentence, $is_active]
                );
                setFlash('success', 'Vocabulary berhasil ditambahkan');
            }
            header('Location: vocabulary.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM vocabularies WHERE id = ?", [$id]);
        setFlash('success', 'Vocabulary berhasil dihapus');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: vocabulary.php');
    exit;
}

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    if ($action === 'delete_selected') {
        $ids = $_POST['ids'] ?? [];
        if (!empty($ids)) {
            try {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                query("DELETE FROM vocabularies WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' vocabulary berhasil dihapus');
            } catch (Exception $e) {
                setFlash('error', 'Error: ' . $e->getMessage());
            }
        } else {
            setFlash('error', 'Pilih minimal satu vocabulary untuk dihapus');
        }
    } elseif ($action === 'delete_all') {
        try {
            query("DELETE FROM vocabularies");
            setFlash('success', 'Semua vocabulary berhasil dihapus');
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
    header('Location: vocabulary.php');
    exit;
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM vocabularies WHERE id = ?", [$id]);
}

// Filter by category (already init at top for title)
$search = $_GET['search'] ?? '';

$sql = "SELECT v.*, c.name as category_name, c.color as category_color, c.icon as category_icon 
        FROM vocabularies v 
        LEFT JOIN vocab_categories c ON v.category_id = c.id WHERE 1=1";
$params = [];

if ($filterCategory !== '') {
    $sql .= " AND v.category_id = ?";
    $params[] = $filterCategory;
}

if ($search) {
    $sql .= " AND (v.word_en LIKE ? OR v.word_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY v.created_at DESC";
$vocabList = fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title"><?php echo $action === 'edit' ? 'Edit Vocabulary' : 'Tambah Vocabulary'; ?></h3>
            <a href="vocabulary.php" class="btn btn-sm btn-secondary no-premium">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Category *</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Pilih Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($editData['category_id'] ?? $_GET['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-4);">
                <div class="form-group">
                    <label class="form-label">Word (English) *</label>
                    <input type="text" name="word_en" class="form-input" required
                        value="<?php echo htmlspecialchars($editData['word_en'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Arti (Indonesia) *</label>
                    <input type="text" name="word_id" class="form-input" required
                        value="<?php echo htmlspecialchars($editData['word_id'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Pronunciation</label>
                <input type="text" name="pronunciation" class="form-input" placeholder="e.g. /kæt/"
                    value="<?php echo htmlspecialchars($editData['pronunciation'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Example Sentence</label>
                <textarea name="example_sentence" class="form-textarea"
                    rows="3"><?php echo htmlspecialchars($editData['example_sentence'] ?? ''); ?></textarea>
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
                <a href="vocabulary.php" class="btn btn-secondary no-premium">Batal</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6); flex-wrap: wrap; gap: var(--spacing-4);">
        <form method="GET" style="display: flex; gap: var(--spacing-3); flex-wrap: wrap;">
            <input type="text" name="search" class="form-input" placeholder="Cari vocabulary..."
                value="<?php echo htmlspecialchars($search); ?>" style="width: 200px;">
            <select name="category" class="form-select" style="width: auto; min-width: 180px;"
                onchange="this.form.submit()">
                <?php if (!$restrictId): ?>
                    <option value="" <?php echo ($filterCategory === '' || $filterCategory === null) ? 'selected' : ''; ?>>Semua
                        Kategori</option>
                <?php endif; ?>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $filterCategory == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary" style="min-height: 48px; padding: 0 20px;"><i
                    class="fas fa-search"></i></button>
        </form>
        <div style="display: flex; gap: var(--spacing-3);">
            <form method="POST" id="bulkDeleteForm" style="display: inline;">
                <input type="hidden" name="bulk_action" value="delete_selected" id="bulkActionInput">
                <button type="button" class="btn btn-danger" id="btnDeleteSelected" disabled>
                    <i class="fas fa-trash-alt"></i> Hapus Terpilih
                </button>
                <button type="button" class="btn btn-danger" onclick="confirmDeleteAll()"
                    style="background-color: #dc3545; border-color: #dc3545;">
                    <i class="fas fa-dumpster"></i> Hapus Semua
                </button>
            </form>
            <a href="?action=add<?php echo $filterCategory ? '&category_id=' . $filterCategory : ''; ?>"
                class="btn btn-primary no-premium">
                <i class="fas fa-plus"></i> Tambah Vocabulary
            </a>
        </div>
    </div>

    <p style="color: var(--text-secondary); margin-bottom: var(--spacing-4);">Total: <?php echo count($vocabList); ?>
        vocabulary</p>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px;"><input type="checkbox" id="selectAll"></th>
                    <th>#</th>
                    <th>Word (EN)</th>
                    <th>Arti (ID)</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vocabList as $i => $vocab): ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="<?php echo $vocab['id']; ?>" class="vocab-checkbox">
                        </td>
                        <td><?php echo $i + 1; ?></td>
                        <td>
                            <strong style="color: var(--text-primary); display: block; margin-bottom: 4px;">
                                <?php echo htmlspecialchars($vocab['word_en']); ?>
                            </strong>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <?php if ($vocab['pronunciation']): ?>
                                    <small
                                        style="color: var(--text-tertiary); font-family: monospace; background: var(--bg-tertiary); padding: 2px 6px; border-radius: 4px;">
                                        <?php echo htmlspecialchars($vocab['pronunciation']); ?>
                                    </small>
                                <?php endif; ?>
                                <button onclick="playAudio('<?php echo htmlspecialchars(addslashes($vocab['word_en'])); ?>')"
                                    style="border:none; background:none; cursor:pointer; color:var(--primary-500); padding: 0;"
                                    title="Listen">
                                    <i class="fas fa-volume-up"></i>
                                </button>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($vocab['word_id']); ?></td>
                        <td>
                            <?php if ($vocab['category_name']): ?>
                                <span class="vocab-category-badge"
                                    style="background: <?php echo htmlspecialchars($vocab['category_color']); ?>20; color: <?php echo htmlspecialchars($vocab['category_color']); ?>; border: 1px solid <?php echo htmlspecialchars($vocab['category_color']); ?>40; margin-bottom: 0;">
                                    <i class="<?php echo htmlspecialchars($vocab['category_icon'] ?: 'fas fa-folder'); ?>"></i>
                                    <?php echo htmlspecialchars($vocab['category_name']); ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Uncategorized</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $vocab['is_active'] ? 'success' : 'error'; ?>">
                                <?php echo $vocab['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="?action=edit&id=<?php echo $vocab['id']; ?>" class="btn btn-sm btn-primary no-premium"
                                    title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $vocab['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Hapus vocabulary ini?')" title="Delete">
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

<script>
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.vocab-checkbox');
    const btnDeleteSelected = document.getElementById('btnDeleteSelected');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    const bulkActionInput = document.getElementById('bulkActionInput');

    function updateDeleteButton() {
        const checkedCount = document.querySelectorAll('.vocab-checkbox:checked').length;
        btnDeleteSelected.disabled = checkedCount === 0;
        btnDeleteSelected.innerHTML = `<i class="fas fa-trash-alt"></i> Hapus Terpilih (${checkedCount})`;
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateDeleteButton();
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateDeleteButton);
    });

    btnDeleteSelected.addEventListener('click', function () {
        if (confirm('Hapus vocabulary yang dipilih?')) {
            // Move checkboxes into the form or just clone them
            checkboxes.forEach(cb => {
                if (cb.checked) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'ids[]';
                    hidden.value = cb.value;
                    bulkDeleteForm.appendChild(hidden);
                }
            });
            bulkActionInput.value = 'delete_selected';
            bulkDeleteForm.submit();
        }
    });

    function confirmDeleteAll() {
        if (confirm('PERINGATAN: Hapus SEMUA vocabulary? Tindakan ini tidak dapat dibatalkan!')) {
            bulkActionInput.value = 'delete_all';
            bulkDeleteForm.submit();
        }
    }

    function playAudio(text) {
        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(text);
        } else if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';
            utterance.rate = 0.8;
            utterance.pitch = 1.1;

            const voices = window.speechSynthesis.getVoices();
            let voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Google') && v.name.includes('US'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Zira'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && (v.name.includes('Aria') || v.name.includes('Jenny') || v.name.includes('Natural')));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Female'));
            if (!voice) voice = voices.find(v => v.lang.includes('en-US') && !v.name.includes('David') && !v.name.includes('Mark') && !v.name.includes('Male'));

            if (voice) utterance.voice = voice;

            window.speechSynthesis.speak(utterance);
        } else {
            alert('Browser Anda tidak mendukung Text-to-Speech');
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>