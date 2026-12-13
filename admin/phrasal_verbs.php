<?php
/**
 * Admin Phrasal Verbs Management
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$pageTitle = 'Phrasal Verbs Management';
$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Self-healing: Ensure table exists
try {
    $conn = getConnection();
    $conn->exec("CREATE TABLE IF NOT EXISTS phrasal_verbs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        verb VARCHAR(255) NOT NULL,
        meaning TEXT NOT NULL,
        example TEXT,
        category VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {
    // Silent fail
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_pv'])) {
    $verb = trim($_POST['verb'] ?? '');
    $meaning = trim($_POST['meaning'] ?? '');
    $example = trim($_POST['example'] ?? '');
    $category = trim($_POST['category'] ?? '');

    if (!$verb || !$meaning) {
        setFlash('error', 'Verb dan Meaning harus diisi');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE phrasal_verbs SET verb = ?, meaning = ?, example = ?, category = ? WHERE id = ?",
                    [$verb, $meaning, $example, $category, $id]
                );
                setFlash('success', 'Phrasal Verb berhasil diupdate');
            } else {
                query(
                    "INSERT INTO phrasal_verbs (verb, meaning, example, category) VALUES (?, ?, ?, ?)",
                    [$verb, $meaning, $example, $category]
                );
                setFlash('success', 'Phrasal Verb berhasil ditambahkan');
            }
            header('Location: phrasal_verbs.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM phrasal_verbs WHERE id = ?", [$id]);
        setFlash('success', 'Phrasal Verb berhasil dihapus');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: phrasal_verbs.php');
    exit;
}

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $bulk_action = $_POST['bulk_action'];
    if ($bulk_action === 'delete_selected') {
        $ids = $_POST['ids'] ?? [];
        if (!empty($ids)) {
            try {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                query("DELETE FROM phrasal_verbs WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' phrasal verbs berhasil dihapus');
            } catch (Exception $e) {
                setFlash('error', 'Error: ' . $e->getMessage());
            }
        } else {
            setFlash('error', 'Pilih minimal satu phrasal verb untuk dihapus');
        }
    } elseif ($bulk_action === 'delete_all') {
        try {
            query("DELETE FROM phrasal_verbs");
            setFlash('success', 'Semua phrasal verbs berhasil dihapus');
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
    header('Location: phrasal_verbs.php');
    exit;
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM phrasal_verbs WHERE id = ?", [$id]);
}

// Search
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM phrasal_verbs WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (verb LIKE ? OR meaning LIKE ? OR example LIKE ? OR category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$pvList = fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title">
                <?php echo $action === 'edit' ? 'Edit Phrasal Verb' : 'Tambah Phrasal Verb Baru'; ?>
            </h3>
            <a href="phrasal_verbs.php" class="btn btn-sm btn-secondary no-premium">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="save_pv" value="1">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-4);">
                    <div class="form-group">
                        <label class="form-label">Phrasal Verb *</label>
                        <input type="text" name="verb" class="form-input" required placeholder="e.g. Call off"
                            value="<?php echo htmlspecialchars($editData['verb'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <input type="text" name="category" class="form-input" placeholder="e.g. General, Work"
                            value="<?php echo htmlspecialchars($editData['category'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Meaning (Arti) *</label>
                    <textarea name="meaning" class="form-textarea" rows="2" required
                        placeholder="Apa arti phrasal verb ini dalam bahasa Indonesia?"><?php echo htmlspecialchars($editData['meaning'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Example Usage (Contoh Kalimat)</label>
                    <textarea name="example" class="form-textarea" rows="3"
                        placeholder="Contoh penggunaan dalam kalimat..."><?php echo htmlspecialchars($editData['example'] ?? ''); ?></textarea>
                </div>

                <div style="display: flex; gap: var(--spacing-3); margin-top: var(--spacing-4);">
                    <button type="submit" class="btn btn-primary no-premium">
                        <i class="fas fa-save"></i> Simpan Phrasal Verb
                    </button>
                    <a href="phrasal_verbs.php" class="btn btn-secondary no-premium">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6); flex-wrap: wrap; gap: var(--spacing-4);">
        <form method="GET" style="display: flex; gap: var(--spacing-3); flex-wrap: wrap;">
            <input type="text" name="search" class="form-input" placeholder="Cari phrasal verbs..."
                value="<?php echo htmlspecialchars($search); ?>" style="width: 200px;">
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
            <a href="phrasal_verbs_import.php" class="btn btn-secondary">
                <i class="fas fa-file-upload"></i> Import CSV
            </a>
            <a href="?action=add" class="btn btn-primary no-premium">
                <i class="fas fa-plus"></i> Tambah Phrasal Verb
            </a>
        </div>
    </div>

    <p style="color: var(--text-secondary); margin-bottom: var(--spacing-4);">Total:
        <?php echo count($pvList); ?>
        phrasal verbs
    </p>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px;"><input type="checkbox" id="selectAll"></th>
                    <th style="width: 60px;">#</th>
                    <th>Phrasal Verb</th>
                    <th>Meaning (Arti)</th>
                    <th>Example (Contoh)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pvList)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-tertiary);">Belum ada data
                            phrasal verbs.
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($pvList as $i => $item): ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="<?php echo $item['id']; ?>" class="pv-checkbox">
                        </td>
                        <td>
                            <?php echo $i + 1; ?>
                        </td>
                        <td>
                            <strong style="color: var(--text-primary); display: block; margin-bottom: 4px;">
                                <?php echo htmlspecialchars($item['verb']); ?>
                            </strong>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <button onclick="playAudio('<?php echo htmlspecialchars(addslashes($item['verb'])); ?>')"
                                    style="border:none; background:none; cursor:pointer; color:var(--primary-500); padding: 0;"
                                    title="Dengarkan Pengucapan">
                                    <i class="fas fa-volume-up"></i>
                                </button>
                                <?php if ($item['category']): ?>
                                    <small
                                        style="background: var(--bg-tertiary); padding: 2px 6px; border-radius: 4px; color: var(--text-tertiary); font-size: 0.8rem;">
                                        <i class="fas fa-tag"></i>
                                        <?php echo htmlspecialchars($item['category']); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div style="color: var(--text-secondary); line-height: 1.5; font-size: 0.95rem;">
                                <?php echo htmlspecialchars($item['meaning']); ?>
                            </div>
                        </td>
                        <td style="font-style: italic; color: var(--text-tertiary); font-size: 0.9rem;">
                            "
                            <?php echo htmlspecialchars($item['example']); ?>"
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary no-premium"
                                    title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Hapus phrasal verb ini?')" title="Hapus">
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
    const checkboxes = document.querySelectorAll('.pv-checkbox');
    const btnDeleteSelected = document.getElementById('btnDeleteSelected');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    const bulkActionInput = document.getElementById('bulkActionInput');

    function updateDeleteButton() {
        const checkedCount = document.querySelectorAll('.pv-checkbox:checked').length;
        if (btnDeleteSelected) {
            btnDeleteSelected.disabled = checkedCount === 0;
            btnDeleteSelected.innerHTML = `<i class="fas fa-trash-alt"></i> Hapus Terpilih (${checkedCount})`;
        }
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

    if (btnDeleteSelected) {
        btnDeleteSelected.addEventListener('click', function () {
            if (confirm('Hapus phrasal verbs yang dipilih?')) {
                const selectedIds = [];
                checkboxes.forEach(cb => {
                    if (cb.checked) {
                        selectedIds.push(cb.value);
                    }
                });

                if (selectedIds.length > 0) {
                    selectedIds.forEach(id => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = id;
                        bulkDeleteForm.appendChild(input);
                    });
                    bulkActionInput.value = 'delete_selected';
                    bulkDeleteForm.submit();
                }
            }
        });
    }

    function confirmDeleteAll() {
        if (confirm('PERINGATAN: Hapus SEMUA phrasal verbs? Tindakan ini tidak dapat dibatalkan!')) {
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
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>