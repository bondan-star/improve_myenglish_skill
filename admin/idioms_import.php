<?php
/**
 * Admin Idioms CSV Import v1.5 Premium
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$pageTitle = 'Import Idioms (v1.5)';
$message = '';
$messageType = '';
$debugLog = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error uploading file';
        $messageType = 'error';
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $message = 'File must be in CSV format';
        $messageType = 'error';
    } else {
        // Read file
        $content = file_get_contents($file['tmp_name']);

        // Detect encoding
        $detected = mb_detect_encoding($content, ['UTF-8', 'UTF-16', 'UTF-16LE', 'UTF-16BE', 'WINDOWS-1252', 'ISO-8859-1'], true);
        if ($detected && $detected !== 'UTF-8') {
            $content = mb_convert_encoding($content, 'UTF-8', $detected);
        }

        // Strip BOM
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Replace smart quotes (curly quotes) with standard quotes
        $content = str_replace(["\xe2\x80\x9c", "\xe2\x80\x9d", "\xe2\x80\x98", "\xe2\x80\x99"], ['"', '"', "'", "'"], $content);
        // Also standard 1-byte smart quotes if any
        $content = str_replace(["\x93", "\x94", "\x91", "\x92"], ['"', '"', "'", "'"], $content);

        $tempHandle = fopen('php://temp', 'r+');
        fwrite($tempHandle, $content);
        rewind($tempHandle);

        // Detect delimiter
        $sampleRows = [];
        while (($line = fgets($tempHandle)) !== false && count($sampleRows) < 10) {
            $line = trim($line);
            if ($line !== '')
                $sampleRows[] = $line;
        }
        rewind($tempHandle);

        $delimiters = [',', ';', "\t", '|'];
        $delimiter = ',';
        $maxCols = 0;
        if (!empty($sampleRows)) {
            foreach ($delimiters as $d) {
                $cols = count(str_getcsv($sampleRows[0], $d));
                if ($cols > $maxCols) {
                    $maxCols = $cols;
                    $delimiter = $d;
                }
            }
        }

        $imported = 0;
        $rowsProcessed = 0;

        try {
            $db = getConnection();
            $db->beginTransaction();

            while (($row = fgetcsv($tempHandle, 0, $delimiter)) !== false) {
                $rowsProcessed++;

                // Skip empty rows
                if (empty($row) || (count($row) === 1 && $row[0] === null))
                    continue;
                if (count($row) === 1 && trim($row[0] ?? '') === '')
                    continue;

                // Skip header (Phrase, Meaning...)
                if ($rowsProcessed === 1) {
                    $firstCol = strtolower(trim($row[0] ?? ''));
                    if ($firstCol === 'phrase' || $firstCol === 'idiom')
                        continue;
                }

                // Fallback: If fgetcsv found 1 col but we see commas, maybe it's a quoting error
                if (count($row) === 1 && strpos($row[0], $delimiter) !== false) {
                    $fallback = str_getcsv($row[0], $delimiter);
                    if (count($fallback) > 1) {
                        $row = $fallback;
                    }
                }

                $phrase = isset($row[0]) ? trim($row[0]) : '';
                $meaning = isset($row[1]) ? trim($row[1]) : '';
                $example = isset($row[2]) ? trim($row[2]) : '';
                $category = isset($row[3]) ? trim($row[3]) : '';

                if ($phrase && $meaning) {
                    try {
                        $stmt = $db->prepare("INSERT INTO idioms (phrase, meaning, example, category, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
                        $stmt->execute([$phrase, $meaning, $example, $category]);
                        $imported++;
                    } catch (Exception $ex) {
                        $debugLog[] = "Baris $rowsProcessed ($phrase): Error - " . $ex->getMessage();
                    }
                } else {
                    $snippet = htmlspecialchars(substr(implode("|", (array) $row), 0, 100));
                    $debugLog[] = "Baris $rowsProcessed: Format kolom tidak sesuai. Delimiter: '$delimiter'. Data: $snippet";
                }
            }
            $db->commit();

            if ($imported > 0) {
                $message = "Import berhasil! $imported idioms telah ditambahkan.";
                if (!empty($debugLog)) {
                    $message .= "<br><small>Catatan: " . count($debugLog) . " baris dilewati.</small>";
                    $message .= "<br><br><strong>Info Debug:</strong><br>" . implode("<br>", array_slice($debugLog, 0, 10));
                    $messageType = 'warning';
                } else {
                    setFlash('success', $message);
                    header('Location: idioms.php');
                    exit;
                }
            } else {
                $message = "Tidak ada data yang diimport. Periksa format CSV Anda.";
                $messageType = 'warning';
                if (!empty($debugLog)) {
                    $message .= "<br><br><strong>Info Debug:</strong><br>" . implode("<br>", array_slice($debugLog, 0, 10));
                }
            }

        } catch (Exception $e) {
            if (isset($db) && $db->inTransaction())
                $db->rollBack();
            $message = 'Import gagal: ' . $e->getMessage();
            $messageType = 'error';
        }
        fclose($tempHandle);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="idioms.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Idioms</a>
    <h1 style="margin-top: 1rem; font-weight: 800;">Batch Import Idioms</h1>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>" style="margin-bottom: 2rem;">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check' : 'exclamation'; ?>-circle"></i>
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="card no-premium">
    <div class="card-header" style="background: var(--bg-secondary);">
        <h3 class="card-title">Upload Idioms CSV</h3>
    </div>
    <div class="card-body" style="padding: 2rem;">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group" style="margin-bottom: 2rem;">
                <label class="form-label" style="font-weight: 700;">Pilih File CSV *</label>
                <div style="border: 2px dashed var(--border-medium); padding: 3rem; text-align: center; border-radius: 12px; cursor: pointer; background: var(--bg-primary);"
                    onclick="document.getElementById('file-input').click()">
                    <i class="fas fa-file-csv"
                        style="font-size: 3rem; color: var(--primary-500); margin-bottom: 1rem;"></i>
                    <p id="file-name" style="margin: 0; color: var(--text-secondary); font-weight: 500;">Klik untuk
                        mencari atau seret file CSV ke sini</p>
                    <input type="file" name="csv_file" id="file-input" style="display: none;" accept=".csv" required
                        onchange="updateFileName(this)">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg no-premium"
                style="width: 100%; font-weight: 800; padding: 1rem;">
                <i class="fas fa-file-import"></i> Mulai Proses Import
            </button>
        </form>
    </div>
</div>

<div class="card no-premium" style="margin-top: var(--spacing-6);">
    <div class="card-header" style="background: var(--bg-secondary); border-bottom: 1px solid var(--border-light);">
        <h3 class="card-title"><i class="fas fa-info-circle"></i> Panduan Format CSV</h3>
    </div>
    <div class="card-body">
        <p style="margin-bottom: 1rem;">Siapkan file CSV Anda dengan kolom-kolom berikut dalam urutan yang tepat:</p>
        <div
            style="background: var(--bg-tertiary); padding: 1.5rem; border-radius: 12px; font-family: 'Courier New', monospace; overflow-x: auto; font-size: 0.9rem; line-height: 1.6;">
            <strong>Phrase, Meaning, Example, Category</strong><br>
            "Piece of cake", "Sesuatu yang sangat mudah", "The test was a piece of cake.", "General"<br>
            "Break a leg", "Semoga beruntung", "Break a leg on your show!", "General"
        </div>

        <div style="margin-top: 1.5rem; display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h4 style="font-weight: 700; margin-bottom: 10px;">Aturan:</h4>
                <ul style="padding-left: 1.2rem; line-height: 1.8; color: var(--text-secondary);">
                    <li>Baris pertama harus berupa header (Phrase, Meaning, dst).</li>
                    <li>Gunakan tanda kutip ganda (`"`) jika teks mengandung tanda koma.</li>
                    <li>Sangat disarankan tidak ada spasi setelah tanda koma pemisah.</li>
                </ul>
            </div>
            <div
                style="background: var(--bg-tertiary); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-light);">
                <h4 style="font-weight: 700; margin-bottom: 10px; color: var(--primary-500);">Tips:</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; line-height: 1.6;">Anda bisa mengekspor data
                    dari Google Sheets atau Excel sebagai file .CSV sebelum diunggah di sini. Pastikan menggunakan
                    encoding UTF-8 agar karakter spesial terbaca benar.</p>
            </div>
        </div>
    </div>
</div>

<script>
    function updateFileName(input) {
        const fileName = input.files[0] ? input.files[0].name : "Klik untuk mencari atau seret file CSV ke sini";
        document.getElementById('file-name').textContent = fileName;
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>