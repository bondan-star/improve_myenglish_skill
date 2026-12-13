<?php
/**
 * Admin Import CSV
 */

$pageTitle = 'Import CSV';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$message = '';
$messageType = '';

// Get categories for mapping
$categories = fetchAll("SELECT * FROM vocab_categories ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    $category_id = intval($_POST['category_id'] ?? 0);

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error uploading file';
        $messageType = 'error';
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $message = 'File harus berformat CSV';
        $messageType = 'error';
    } elseif (!$category_id) {
        $message = 'Pilih kategori terlebih dahulu';
        $messageType = 'error';
    } else {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle); // Skip header row

        $imported = 0;
        $errors = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 2) {
                $word_en = trim($row[0] ?? '');
                $word_id = trim($row[1] ?? '');
                $pronunciation = trim($row[2] ?? '');
                $example = trim($row[3] ?? '');

                if ($word_en && $word_id) {
                    try {
                        query(
                            "INSERT INTO vocabularies (category_id, word_en, word_id, pronunciation, example_sentence, is_active) VALUES (?, ?, ?, ?, ?, 1)",
                            [$category_id, $word_en, $word_id, $pronunciation, $example]
                        );
                        $imported++;
                    } catch (Exception $e) {
                        $errors++;
                    }
                }
            }
        }

        fclose($handle);

        if ($imported > 0) {
            $message = "Berhasil import $imported vocabulary" . ($errors > 0 ? " ($errors gagal)" : "");
            $messageType = 'success';
        } else {
            $message = 'Tidak ada data yang berhasil diimport';
            $messageType = 'error';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check' : 'exclamation'; ?>-circle"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card no-premium">
    <div class="card-header">
        <h3 class="card-title">Import Vocabulary dari CSV</h3>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label class="form-label">Kategori *</label>
            <select name="category_id" class="form-select" required>
                <option value="">Pilih Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">File CSV *</label>
            <input type="file" name="csv_file" class="form-input" accept=".csv" required>
            <p class="form-hint">Format: word_en, word_id, pronunciation (optional), example (optional)</p>
        </div>

        <button type="submit" class="btn btn-primary no-premium">
            <i class="fas fa-file-import"></i> Import
        </button>
    </form>
</div>

<div class="card no-premium" style="margin-top: var(--spacing-6);">
    <div class="card-header">
        <h3 class="card-title">Format CSV</h3>
    </div>
    <div class="card-body">
        <p>File CSV harus memiliki format berikut:</p>
        <div
            style="background: var(--bg-tertiary); padding: var(--spacing-4); border-radius: var(--radius-md); font-family: monospace; margin-top: var(--spacing-4);">
            word_en,word_id,pronunciation,example<br>
            Cat,Kucing,/kæt/,The cat is sleeping<br>
            Dog,Anjing,/dɔːɡ/,My dog is friendly<br>
            Bird,Burung,/bɜːrd/,The bird is singing
        </div>
        <p style="margin-top: var(--spacing-4);"><strong>Catatan:</strong></p>
        <ul style="margin-left: var(--spacing-6); list-style: disc;">
            <li>Baris pertama (header) akan diabaikan</li>
            <li>Kolom word_en dan word_id wajib diisi</li>
            <li>Kolom pronunciation dan example opsional</li>
        </ul>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>