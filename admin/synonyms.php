<?php
/**
 * Admin Synonyms Management
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$pageTitle = 'Synonyms';

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Auto-create table if not exists (Self-healing)
try {
    query("SELECT 1 FROM synonyms LIMIT 1");
} catch (Exception $e) {
    query("CREATE TABLE IF NOT EXISTS synonyms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        word VARCHAR(255) NOT NULL,
        synonyms TEXT NOT NULL,
        pronunciation VARCHAR(255),
        meaning VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $word = trim($_POST['word'] ?? '');
    $synonyms = trim($_POST['synonyms'] ?? '');
    $pronunciation = trim($_POST['pronunciation'] ?? '');
    $meaning = trim($_POST['meaning'] ?? '');

    if (!$word || !$synonyms) {
        setFlash('error', 'Word dan Synonyms harus diisi');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE synonyms SET word = ?, synonyms = ?, pronunciation = ?, meaning = ? WHERE id = ?",
                    [$word, $synonyms, $pronunciation, $meaning, $id]
                );
                setFlash('success', 'Synonyms berhasil diupdate');
            } else {
                query(
                    "INSERT INTO synonyms (word, synonyms, pronunciation, meaning) VALUES (?, ?, ?, ?)",
                    [$word, $synonyms, $pronunciation, $meaning]
                );
                setFlash('success', 'Synonyms berhasil ditambahkan');
            }
            header('Location: synonyms.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM synonyms WHERE id = ?", [$id]);
        setFlash('success', 'Synonyms berhasil dihapus');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: synonyms.php');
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
                query("DELETE FROM synonyms WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' synonyms berhasil dihapus');
            } catch (Exception $e) {
                setFlash('error', 'Error: ' . $e->getMessage());
            }
        } else {
            setFlash('error', 'Pilih minimal satu synonyms untuk dihapus');
        }
    } elseif ($action === 'delete_all') {
        try {
            query("DELETE FROM synonyms");
            setFlash('success', 'Semua synonyms berhasil dihapus');
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
    header('Location: synonyms.php');
    exit;
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM synonyms WHERE id = ?", [$id]);
}

// Filter
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM synonyms WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (word LIKE ? OR synonyms LIKE ? OR meaning LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$synonymsList = fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card no-premium">
        <div class="card-header">
            <h3 class="card-title">
                <?php echo $action === 'edit' ? 'Edit Synonyms' : 'Tambah Synonyms'; ?>
            </h3>
            <a href="synonyms.php" class="btn btn-sm btn-secondary no-premium">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-4);">
                <div class="form-group">
                    <label class="form-label">Word *</label>
                    <input type="text" name="word" class="form-input" required placeholder="e.g. Big"
                        value="<?php echo htmlspecialchars($editData['word'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Pronunciation</label>
                    <input type="text" name="pronunciation" class="form-input" placeholder="e.g. /big/"
                        value="<?php echo htmlspecialchars($editData['pronunciation'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Synonyms * (pisahkan dengan koma)</label>
                <textarea name="synonyms" class="form-textarea" required rows="3"
                    placeholder="e.g. large, giant, enormous, vast"><?php echo htmlspecialchars($editData['synonyms'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Meaning (Arti)</label>
                <input type="text" name="meaning" class="form-input" placeholder="e.g. Besar"
                    value="<?php echo htmlspecialchars($editData['meaning'] ?? ''); ?>">
            </div>

            <div style="display: flex; gap: var(--spacing-3);">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
                <a href="synonyms.php" class="btn btn-secondary no-premium">Batal</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="no-premium"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6); flex-wrap: wrap; gap: var(--spacing-4);">
        <form method="GET" style="display: flex; gap: var(--spacing-3); flex-wrap: wrap;">
            <input type="text" name="search" class="form-input" placeholder="Cari synonyms..."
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
            <a href="synonyms_import.php" class="btn btn-secondary">
                <i class="fas fa-file-upload"></i> Import CSV
            </a>
            <a href="?action=add" class="btn btn-primary no-premium">
                <i class="fas fa-plus"></i> Tambah Synonyms
            </a>
        </div>
    </div>

    <p style="color: var(--text-secondary); margin-bottom: var(--spacing-4);">Total:
        <?php echo count($synonymsList); ?>
        synonyms
    </p>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px;"><input type="checkbox" id="selectAll"></th>
                    <th>#</th>
                    <th>Word</th>
                    <th>Synonyms</th>
                    <th>Meaning</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($synonymsList as $i => $item): ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="<?php echo $item['id']; ?>" class="synonyms-checkbox">
                        </td>
                        <td>
                            <?php echo $i + 1; ?>
                        </td>
                        <td>
                            <strong style="color: var(--text-primary); display: block; margin-bottom: 4px;">
                                <?php echo htmlspecialchars($item['word']); ?>
                            </strong>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <?php if ($item['pronunciation']): ?>
                                    <small
                                        style="color: var(--text-tertiary); font-family: monospace; background: var(--bg-tertiary); padding: 2px 6px; border-radius: 4px;">
                                        <?php echo htmlspecialchars($item['pronunciation']); ?>
                                    </small>
                                <?php endif; ?>
                                <button onclick="playAudio('<?php echo htmlspecialchars(addslashes($item['word'])); ?>')"
                                    style="border:none; background:none; cursor:pointer; color:var(--primary-500); padding: 0;"
                                    title="Listen to Word">
                                    <i class="fas fa-volume-up"></i>
                                </button>
                            </div>
                        </td>
                        <td>
                            <div style="margin-bottom: 4px;">
                                <?php echo htmlspecialchars($item['synonyms']); ?>
                            </div>
                            <button onclick="playAudio('<?php echo htmlspecialchars(addslashes($item['synonyms'])); ?>')"
                                style="border:none; background:none; cursor:pointer; color:var(--text-tertiary); font-size: 0.9em; display: flex; align-items: center; gap: 4px;"
                                title="Listen to Synonyms">
                                <i class="fas fa-volume-up"></i> <small>Listen Synonyms</small>
                            </button>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($item['meaning']); ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary no-premium"
                                    title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Hapus synonyms ini?')" title="Delete">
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
    const checkboxes = document.querySelectorAll('.synonyms-checkbox');
    const btnDeleteSelected = document.getElementById('btnDeleteSelected');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    const bulkActionInput = document.getElementById('bulkActionInput');

    function updateDeleteButton() {
        const checkedCount = document.querySelectorAll('.synonyms-checkbox:checked').length;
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
        if (confirm('Hapus synonyms yang dipilih?')) {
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
        if (confirm('PERINGATAN: Hapus SEMUA synonyms? Tindakan ini tidak dapat dibatalkan!')) {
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