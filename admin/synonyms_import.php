<?php
/**
 * Admin Synonyms CSV Import
 */

$pageTitle = 'Import Synonyms';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error uploading file';
        $messageType = 'error';
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $message = 'File must be in CSV format';
        $messageType = 'error';
    } else {
        // Detect delimiter
        $delimiters = [',', ';', "\t", '|'];
        $delimiter = ',';
        $handle = fopen($file['tmp_name'], 'r');
        $firstLine = fgets($handle);
        rewind($handle);

        foreach ($delimiters as $d) {
            if (substr_count($firstLine, $d) > 1) {
                $delimiter = $d;
                break;
            }
        }

        // Read Header
        $header = fgetcsv($handle, 0, $delimiter);

        // Remove BOM from header[0] if present
        if ($header && isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $imported = 0;
        $errors = 0;
        $rowsProcessed = 0;
        $firstRowParsed = null;

        try {
            getConnection()->beginTransaction();
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowsProcessed++;
                $rowLog = "Row $rowsProcessed: ";

                // Handle BOM on first row first col
                if ($rowsProcessed === 1 && isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
                }

                // Fallback: If 1 column found, it might be a quoting issue or wrong delimiter
                if (count($row) === 1 && !empty($row[0])) {
                    // unexpected single column. Check if it contains the delimiter
                    if (strpos($row[0], $delimiter) !== false) {
                        // User might have quoted the whole line? or parser failed.
                        // Try `str_getcsv` on the content
                        $newRow = str_getcsv($row[0], $delimiter);
                        if (count($newRow) > 1) {
                            $row = $newRow;
                            if ($rowsProcessed <= 5)
                                $debugLog[] = $rowLog . "Reparsed from single col";
                        }
                    } elseif (strpos($row[0], ';') !== false) {
                        // Maybe it was semicolon but we detected comma?
                        $newRow = str_getcsv($row[0], ';');
                        if (count($newRow) > 1) {
                            $row = $newRow;
                            if ($rowsProcessed <= 5)
                                $debugLog[] = $rowLog . "Reparsed using semicolon";
                        }
                    }
                }

                // Skip simple empty rows
                if (empty($row) || (count($row) === 1 && empty(trim($row[0])))) {
                    if ($rowsProcessed <= 5)
                        $debugLog[] = $rowLog . "Skipped (Empty)";
                    continue;
                }

                // Check Header
                if ($rowsProcessed === 1) {
                    $firstCol = trim($row[0]);
                    // Relaxed header check
                    if (strcasecmp($firstCol, 'Word') === 0) {
                        if ($rowsProcessed <= 5)
                            $debugLog[] = $rowLog . "Skipped (Header detected: '$firstCol')";
                        continue;
                    }
                }

                if (count($row) < 2) {
                    if ($rowsProcessed <= 5)
                        $debugLog[] = $rowLog . "Skipped (Col count < 2: " . count($row) . " - Content: " . htmlspecialchars(substr(print_r($row, true), 0, 50)) . ")";
                    continue;
                }

                $word = isset($row[0]) ? trim($row[0]) : '';
                $pronunciation = isset($row[1]) ? trim($row[1]) : '';
                // If pronunciation implies a synonym list (commas inside), and column 3 is empty, maybe strict formatting failed?
                // But let's stick to simple mapping first.

                $synonyms = isset($row[2]) ? trim($row[2]) : '';
                $meaning = isset($row[3]) ? trim($row[3]) : '';

                if ($word) {
                    // Try to insert
                    try {
                        query(
                            "INSERT INTO synonyms (word, synonyms, pronunciation, meaning, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)",
                            [$word, $synonyms, $pronunciation, $meaning]
                        );
                        $imported++;
                        if ($rowsProcessed <= 5)
                            $debugLog[] = $rowLog . "Inserted '$word'";
                    } catch (Exception $ex) {
                        if ($rowsProcessed <= 5)
                            $debugLog[] = $rowLog . "Insert Error: " . $ex->getMessage();
                    }
                } else {
                    if ($rowsProcessed <= 5)
                        $debugLog[] = $rowLog . "Skipped (Word empty)";
                }
            }
            getConnection()->commit();

            if ($imported > 0) {
                $message = "Import successful! $imported synonyms added.";
                $messageType = 'success';
            } else {
                $message = "No data imported. Processed $rowsProcessed row(s).<br>";
                $message .= "<strong>Debug Log (First 5 Rows):</strong><br>";
                $message .= implode("<br>", $debugLog);
                $messageType = 'warning';
            }

        } catch (Exception $e) {
            getConnection()->rollBack();
            $message = 'Import failed: ' . $e->getMessage();
            $messageType = 'error';
        }
        fclose($handle);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="synonyms.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Back to Synonyms</a>
    <h1 style="margin-top: 1rem; font-weight: 800;">Batch Import Synonyms</h1>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>" style="margin-bottom: 2rem;">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check' : 'exclamation'; ?>-circle"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card no-premium">
    <div class="card-header" style="background: var(--bg-secondary);">
        <h3 class="card-title">Upload Synonyms CSV</h3>
    </div>
    <div class="card-body" style="padding: 2rem;">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group" style="margin-bottom: 2rem;">
                <label class="form-label" style="font-weight: 700;">Select CSV File *</label>
                <div style="border: 2px dashed var(--border-medium); padding: 3rem; text-align: center; border-radius: 12px; cursor: pointer; background: var(--bg-primary);"
                    onclick="document.getElementById('file-input').click()">
                    <i class="fas fa-file-csv"
                        style="font-size: 3rem; color: var(--primary-500); margin-bottom: 1rem;"></i>
                    <p id="file-name" style="margin: 0; color: var(--text-secondary); font-weight: 500;">Click to browse
                        or drag and drop your CSV file here</p>
                    <input type="file" name="csv_file" id="file-input" style="display: none;" accept=".csv" required
                        onchange="updateFileName(this)">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg no-premium"
                style="width: 100%; font-weight: 800; padding: 1rem;">
                <i class="fas fa-file-import"></i> Start Import Process
            </button>
        </form>
    </div>
</div>

<div class="card no-premium" style="margin-top: var(--spacing-6);">
    <div class="card-header" style="background: var(--bg-secondary); border-bottom: 1px solid var(--border-light);">
        <h3 class="card-title"><i class="fas fa-info-circle"></i> CSV Format Guide</h3>
    </div>
    <div class="card-body">
        <p style="margin-bottom: 1rem;">Prepare your CSV file with these columns in the exact order:</p>
        <div
            style="background: var(--bg-tertiary); padding: 1.5rem; border-radius: 12px; font-family: 'Courier New', monospace; overflow-x: auto; font-size: 0.9rem; line-height: 1.6;">
            <strong>Word, Pronunciation, Synonyms, Meaning</strong><br>
            "Big", "/bɪɡ/", "Large, Giant, Enormous, Vast", "Besar"<br>
            "Happy", "/ˈhæpi/", "Glad, Joyful, Cheerful", "Bahagia"
        </div>

        <div style="margin-top: 1.5rem; display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h4 style="font-weight: 700; margin-bottom: 10px;">Rules:</h4>
                <ul style="padding-left: 1.2rem; line-height: 1.8; color: var(--text-secondary);">
                    <li>First row must be the header (ignored).</li>
                    <li><strong>Synonyms</strong>: Separate multiple synonyms with commas.</li>
                </ul>
            </div>
            <div
                style="background: var(--bg-tertiary); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-light);">
                <h4 style="font-weight: 700; margin-bottom: 10px; color: var(--primary-500);">Pro Tip:</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; line-height: 1.6;">You can export your data
                    from Google Sheets or Excel as a .CSV file before uploading it here. Make sure UTF-8 encoding is
                    used for
                    special characters.</p>
            </div>
        </div>
    </div>
</div>

<script>
    function updateFileName(input) {
        const fileName = input.files[0] ? input.files[0].name : "Click to browse or drag and drop your CSV file here";
        document.getElementById('file-name').textContent = fileName;
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>