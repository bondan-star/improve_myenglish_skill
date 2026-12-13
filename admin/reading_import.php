<?php
/**
 * Admin Reading Comprehension CSV Import
 */

$pageTitle = 'Import Reading Materials';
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
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle); // Skip header row

        $currentPassageId = null;
        $passagesImported = 0;
        $questionsImported = 0;
        $errors = 0;

        try {
            getConnection()->beginTransaction();
            while (($row = fgetcsv($handle)) !== false) {
                // Format: Title, Content, Difficulty, Question, OptA, OptB, OptC, OptD, Correct
                if (count($row) < 9)
                    continue;

                $p_title = trim($row[0]);
                $p_content = trim($row[1]);
                $p_diff = strtolower(trim($row[2])) ?: 'beginner';
                $q_text = trim($row[3]);
                $q_a = trim($row[4]);
                $q_b = trim($row[5]);
                $q_c = trim($row[6]);
                $q_d = trim($row[7]);
                $q_correct = strtoupper(trim($row[8]));

                // If title is provided, create a new passage
                if ($p_title && $p_content) {
                    query(
                        "INSERT INTO reading_passages (title, content, difficulty, is_active, created_at) VALUES (?, ?, ?, 1, CURRENT_TIMESTAMP)",
                        [$p_title, $p_content, $p_diff]
                    );
                    $currentPassageId = lastInsertId();
                    $passagesImported++;
                }

                // If we have a passage and a question, insert it
                if ($currentPassageId && $q_text && $q_a && $q_b) {
                    query(
                        "INSERT INTO reading_questions (passage_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$currentPassageId, $q_text, $q_a, $q_b, $q_c, $q_d, $q_correct]
                    );
                    $questionsImported++;
                }
            }
            getConnection()->commit();
            $message = "Import successful! $passagesImported passages and $questionsImported questions added.";
            $messageType = 'success';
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
    <a href="reading.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Back to Reading</a>
    <h1 style="margin-top: 1rem; font-weight: 800;">Batch Import Reading Materials</h1>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>" style="margin-bottom: 2rem;">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check' : 'exclamation'; ?>-circle"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card no-premium">
    <div class="card-header" style="background: var(--bg-secondary);">
        <h3 class="card-title">Upload Reading CSV</h3>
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
            <strong>PassageTitle, PassageContent, Difficulty, Question, OptionA, OptionB, OptionC, OptionD,
                CorrectOption</strong><br>
            "Title 1", "Passive Content here...", "intermediate", "What is...?", "A answer", "B answer", "C answer", "D
            answer", "A"<br>
            "", "", "", "Next question for same story?", "A ans", "B ans", "C ans", "D ans", "B"
        </div>

        <div style="margin-top: 1.5rem; display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h4 style="font-weight: 700; margin-bottom: 10px;">Rules:</h4>
                <ul style="padding-left: 1.2rem; line-height: 1.8; color: var(--text-secondary);">
                    <li>First row must be the header (ignored).</li>
                    <li>To add multiple questions to <strong>the same passage</strong>, leave the first 3 columns empty
                        for the subsequent rows.</li>
                    <li><strong>Difficulty:</strong> beginner, intermediate, or advanced.</li>
                    <li><strong>CorrectOption:</strong> Must be A, B, C, or D.</li>
                </ul>
            </div>
            <div
                style="background: var(--bg-tertiary); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-light);">
                <h4 style="font-weight: 700; margin-bottom: 10px; color: var(--primary-500);">Pro Tip:</h4>
                <p style="color: var(--text-secondary); font-size: 0.9rem; line-height: 1.6;">You can export your data
                    from
                    Google Sheets or Excel as a .CSV file before uploading it here. Make sure UTF-8 encoding is used for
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