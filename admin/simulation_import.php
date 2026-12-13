<?php
/**
 * Admin Exam Simulator CSV Import
 */

$pageTitle = 'Import Simulation Materials';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error uploading file';
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $message = 'File must be in CSV format';
    } else {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle); // Skip header

        $currentSimId = null;
        $currentSecId = null;
        $simsImported = 0;
        $secsImported = 0;
        $qsImported = 0;

        try {
            getConnection()->beginTransaction();
            while (($row = fgetcsv($handle)) !== false) {
                // Format: SimTitle, SimDesc, SimType, SimDiff, SimDur, SecTitle, SecContent, QText, QType, QOptions (pipe |), QCorrect
                if (count($row) < 11)
                    continue;

                $s_title = trim($row[0]);
                $s_desc = trim($row[1]);
                $s_type = trim($row[2]) ?: 'IELTS';
                $s_diff = trim($row[3]) ?: 'Intermediate';
                $s_dur = intval($row[4]) ?: 60;

                $sec_title = trim($row[5]);
                $sec_content = trim($row[6]);

                $q_text = trim($row[7]);
                $q_type = trim($row[8]) ?: 'multiple_choice';
                $q_opts_raw = trim($row[9]);
                $q_correct = trim($row[10]);

                // 1. Create Simulation if title present
                if ($s_title) {
                    query(
                        "INSERT INTO simulations (title, description, type, difficulty, duration_minutes) VALUES (?, ?, ?, ?, ?)",
                        [$s_title, $s_desc, $s_type, $s_diff, $s_dur]
                    );
                    $currentSimId = lastInsertId();
                    $simsImported++;
                    $currentSecId = null; // Reset section for new sim
                }

                // 2. Create Section if title present (belongs to currentSimId)
                if ($currentSimId && $sec_title) {
                    query(
                        "INSERT INTO simulation_sections (simulation_id, title, content_data) VALUES (?, ?, ?)",
                        [$currentSimId, $sec_title, $sec_content]
                    );
                    $currentSecId = lastInsertId();
                    $secsImported++;
                }

                // 3. Create Question if text present (belongs to currentSecId)
                if ($currentSecId && $q_text) {
                    $opts_array = array_map('trim', explode('|', $q_opts_raw));
                    $opts_json = json_encode(array_filter($opts_array));

                    query(
                        "INSERT INTO simulation_questions (section_id, question_text, question_type, options, correct_answer) VALUES (?, ?, ?, ?, ?)",
                        [$currentSecId, $q_text, $q_type, $opts_json, $q_correct]
                    );
                    $qsImported++;
                }
            }
            getConnection()->commit();
            $message = "Import Success: $simsImported tests, $secsImported sections, and $qsImported questions added.";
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
    <a href="simulations.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Back to Simulations</a>
    <h1 style="margin-top: 1rem; font-weight: 800;">Bulk Import Mock Tests</h1>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>" style="margin-bottom: 2rem;">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check' : 'exclamation'; ?>-circle"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card no-premium">
    <div class="card-header" style="background: var(--bg-secondary);">
        <h3 class="card-title">Upload Simulator CSV</h3>
    </div>
    <div class="card-body" style="padding: 2rem;">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group" style="margin-bottom: 2rem;">
                <label class="form-label" style="font-weight: 700;">Simulation CSV File *</label>
                <div style="border: 2px dashed var(--border-medium); padding: 3.5rem; text-align: center; border-radius: 16px; cursor: pointer; background: var(--bg-primary); transition: all 0.3s;"
                    onmouseover="this.style.borderColor='var(--primary-500)'"
                    onmouseout="this.style.borderColor='var(--border-medium)'"
                    onclick="document.getElementById('file-input').click()">
                    <i class="fas fa-upload"
                        style="font-size: 3.5rem; color: var(--primary-500); margin-bottom: 1.5rem;"></i>
                    <p id="file-name"
                        style="margin: 0; color: var(--text-secondary); font-weight: 600; font-size: 1.1rem;">Click or
                        drop your CSV file here</p>
                    <input type="file" name="csv_file" id="file-input" style="display: none;" accept=".csv" required
                        onchange="updateFileName(this)">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg no-premium"
                style="width: 100%; font-weight: 800; padding: 1rem; border-radius: 12px; font-size: 1.1rem; box-shadow: var(--shadow-md);">
                <i class="fas fa-cloud-upload-alt"></i> Process & Import Data
            </button>
        </form>
    </div>
</div>

<div class="card no-premium" style="margin-top: 2.5rem; overflow: hidden;">
    <div class="card-header" style="background: var(--bg-tertiary); padding: 1.5rem 2rem;">
        <h3 class="card-title" style="margin: 0; font-weight: 800;"><i class="fas fa-table"
                style="margin-right: 10px; color: var(--primary-500);"></i> CSV Column Structure</h3>
    </div>
    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead style="background: var(--bg-primary);">
                    <tr>
                        <th style="padding: 1rem; border-bottom: 2px solid var(--border-light); text-align: left;">
                            Simulation Columns</th>
                        <th style="padding: 1rem; border-bottom: 2px solid var(--border-light); text-align: left;">
                            Section Columns</th>
                        <th style="padding: 1rem; border-bottom: 2px solid var(--border-light); text-align: left;">
                            Question Columns</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 1rem; vertical-align: top; border-right: 1px solid var(--border-light);">
                            1. <strong>SimTitle</strong><br>
                            2. <strong>SimDesc</strong><br>
                            3. <strong>SimType</strong> (IELTS/TOEFL)<br>
                            4. <strong>SimDiff</strong> (Beginner..)<br>
                            5. <strong>SimDur</strong> (Mins)
                        </td>
                        <td style="padding: 1rem; vertical-align: top; border-right: 1px solid var(--border-light);">
                            6. <strong>SecTitle</strong><br>
                            7. <strong>SecContent</strong> (HTML or Text)
                        </td>
                        <td style="padding: 1rem; vertical-align: top;">
                            8. <strong>QText</strong><br>
                            9. <strong>QType</strong> (multiple_choice..)<br>
                            10. <strong>QOptions</strong> (Choice1|Choice2|..)<br>
                            11. <strong>QCorrect</strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="padding: 2rem; background: var(--bg-primary); border-top: 1px solid var(--border-light);">
            <h4 style="font-weight: 800; margin-bottom: 1rem;">How to fill the CSV:</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <ul style="padding-left: 1.2rem; line-height: 1.8; color: var(--text-secondary); font-weight: 500;">
                    <li>Rows 2+ can leave <strong>Sim info</strong> empty to stay in the same Test.</li>
                    <li>Rows can leave <strong>Section info</strong> empty to stay in the same Section.</li>
                    <li>Options must be separated by pipe symbol <strong>'|'</strong>.</li>
                </ul>
                <div
                    style="background: var(--bg-primary); padding: 1rem; border-radius: 8px; border: 1px solid var(--border-light); font-family: monospace; font-size: 0.8rem;">
                    Ex: "Test 1","Desc","IELTS","Hard",60,"Reading 1","Text...","Q1?","multiple_choice","A|B|C|D","A"
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function updateFileName(input) {
        const fileName = input.files[0] ? input.files[0].name : "Click or drop your CSV file here";
        document.getElementById('file-name').textContent = fileName;
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>