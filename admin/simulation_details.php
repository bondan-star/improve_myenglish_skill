<?php
/**
 * Admin Simulation Details Management (Sections & Questions)
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$simId = intval($_GET['id'] ?? 0);
if (!$simId) {
    header('Location: simulations.php');
    exit;
}

$simulation = fetchOne("SELECT * FROM simulations WHERE id = ?", [$simId]);
if (!$simulation) {
    header('Location: simulations.php');
    exit;
}

$pageTitle = 'Manage Simulation: ' . htmlspecialchars($simulation['title']);
$action = $_GET['action'] ?? '';
$id = intval($_GET['id_item'] ?? 0); // Reuse id for section/question

// --- HANDLE SECTION FORM ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_section'])) {
    $sec_title = trim($_POST['sec_title'] ?? '');
    $sec_content = trim($_POST['sec_content'] ?? '');
    $sec_id = intval($_POST['sec_id'] ?? 0);

    if (!$sec_title) {
        setFlash('error', 'Section Title is required');
    } else {
        try {
            if ($sec_id) {
                query(
                    "UPDATE simulation_sections SET title = ?, content_data = ? WHERE id = ?",
                    [$sec_title, $sec_content, $sec_id]
                );
                setFlash('success', 'Section updated successfully');
            } else {
                query(
                    "INSERT INTO simulation_sections (simulation_id, title, content_data) VALUES (?, ?, ?)",
                    [$simId, $sec_title, $sec_content]
                );
                setFlash('success', 'Section added successfully');
            }
            header('Location: simulation_details.php?id=' . $simId);
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// --- HANDLE QUESTION FORM ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_question'])) {
    $q_section_id = intval($_POST['q_section_id'] ?? 0);
    $q_id = intval($_POST['q_id'] ?? 0);
    $q_text = trim($_POST['q_text'] ?? '');
    $q_type = $_POST['q_type'] ?? 'multiple_choice';
    $q_correct = trim($_POST['q_correct'] ?? '');

    $opts = [];
    if (isset($_POST['opts']) && is_array($_POST['opts'])) {
        foreach ($_POST['opts'] as $opt) {
            if (trim($opt) !== '')
                $opts[] = trim($opt);
        }
    }
    $options_json = json_encode($opts);

    if (!$q_text || !$q_section_id || ($q_type !== 'short_answer' && count($opts) < 2)) {
        setFlash('error', 'Question text and at least 2 options are required');
    } else {
        try {
            if ($q_id) {
                query(
                    "UPDATE simulation_questions SET question_text = ?, question_type = ?, options = ?, correct_answer = ? WHERE id = ?",
                    [$q_text, $q_type, $options_json, $q_correct, $q_id]
                );
                setFlash('success', 'Question updated');
            } else {
                query(
                    "INSERT INTO simulation_questions (section_id, question_text, question_type, options, correct_answer) VALUES (?, ?, ?, ?, ?)",
                    [$q_section_id, $q_text, $q_type, $options_json, $q_correct]
                );
                setFlash('success', 'Question added');
            }
            header('Location: simulation_details.php?id=' . $simId . '#section-' . $q_section_id);
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// --- HANDLE DELETE ---
if ($action === 'delete_section' && $id) {
    query("DELETE FROM simulation_sections WHERE id = ? AND simulation_id = ?", [$id, $simId]);
    setFlash('success', 'Section deleted');
    header('Location: simulation_details.php?id=' . $simId);
    exit;
}

if ($action === 'delete_question' && $id) {
    query("DELETE FROM simulation_questions WHERE id = ?", [$id]);
    setFlash('success', 'Question deleted');
    header('Location: simulation_details.php?id=' . $simId);
    exit;
}

// Data fetching
$sections = fetchAll("SELECT * FROM simulation_sections WHERE simulation_id = ? ORDER BY display_order ASC, id ASC", [$simId]);
foreach ($sections as &$sec) {
    $sec['questions'] = fetchAll("SELECT * FROM simulation_questions WHERE section_id = ? ORDER BY display_order ASC, id ASC", [$sec['id']]);
}
unset($sec);

require_once __DIR__ . '/includes/header.php';
?>

<style>
    /* Modal Styles */
    .modal-backdrop-custom {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        z-index: 10000;
        display: none;
        /* Controlled by .active class */
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-backdrop-custom.active {
        display: flex;
    }

    .modal-card.no-premium {
        animation: none !important;
        transform: none !important;
    }

    .modal-card {
        background: var(--bg-card);
        border-radius: 20px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        width: 100%;
        max-width: 700px;
        max-height: 90vh;
        overflow-y: auto;
        border: 1px solid var(--border-light);
        animation: modalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes modalFadeIn {
        from {
            opacity: 0;
            transform: translateY(20px) scale(0.95);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* Section Layout */
    .section-container.no-premium:hover {
        transform: none !important;
        box-shadow: var(--shadow-sm) !important;
    }

    .section-container {
        margin-bottom: 3rem;
        background: var(--bg-card);
        border-radius: 18px;
        border: 1px solid var(--border-light);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .section-header {
        background: var(--bg-secondary);
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .section-title-group h3 {
        margin: 0;
        font-size: 1.4rem;
        font-weight: 800;
        color: var(--text-primary);
    }

    .section-badge {
        display: inline-block;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--primary-600);
        background: var(--primary-50);
        padding: 4px 12px;
        border-radius: 20px;
        margin-bottom: 8px;
    }

    /* Question Table */
    .q-table {
        width: 100%;
        border-collapse: collapse;
    }

    .q-table th {
        background: var(--bg-tertiary);
        padding: 1.25rem 1.5rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 800;
        color: var(--text-tertiary);
        text-transform: uppercase;
        border-bottom: 1px solid var(--border-light);
        letter-spacing: 0.5px;
    }

    .q-table td {
        padding: 2rem 1.5rem;
        border-bottom: 1px solid var(--border-light);
        vertical-align: top;
    }

    .q-row:last-child td {
        border-bottom: none;
    }

    .q-row:hover {
        background: rgba(99, 102, 241, 0.015);
    }

    .q-text-admin {
        font-weight: 700;
        font-size: 1.1rem;
        color: var(--text-primary);
        line-height: 1.5;
        margin-bottom: 12px;
    }

    .q-type-badge {
        background: var(--bg-secondary);
        color: var(--primary-600);
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border: 1px solid var(--primary-100);
    }

    .q-options-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 10px;
        margin-top: 15px;
    }

    .q-option-pill {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        background: var(--bg-primary);
        border: 1px solid var(--border-light);
        padding: 6px 12px;
        border-radius: 10px;
        font-size: 0.85rem;
        color: var(--text-secondary);
        transition: all 0.2s;
    }

    .q-option-pill:hover {
        border-color: var(--primary-300);
        background: var(--bg-secondary);
    }

    .q-option-letter {
        color: var(--primary-500);
        font-weight: 800;
        min-width: 15px;
    }

    .q-answer-box {
        background: var(--success-50);
        color: var(--success-700);
        border: 1px solid var(--success-200);
        padding: 8px 14px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.9rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        line-height: 1.4;
    }

    /* Buttons */
    .btn-action-group {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }

    /* Dark Mode Overrides */
    [data-theme="dark"] .q-answer-box {
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        border-color: rgba(34, 197, 94, 0.3);
    }

    [data-theme="dark"] .q-table td {
        color: var(--text-secondary);
    }

    [data-theme="dark"] .q-option-pill {
        background: rgba(255, 255, 255, 0.03);
    }

    [data-theme="dark"] .q-text-admin {
        color: #f8fafc;
    }

    [data-theme="dark"] .q-table th {
        background: rgba(255, 255, 255, 0.02);
    }

    [data-theme="dark"] .form-input,
    [data-theme="dark"] .form-textarea,
    [data-theme="dark"] .form-select {
        background: rgba(0, 0, 0, 0.2);
        color: #f1f5f9;
        border-color: var(--border-light);
    }

    [data-theme="dark"] ::placeholder {
        color: #64748b;
        opacity: 0.8;
    }
</style>

<div style="margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: flex-end;">
    <div>
        <a href="simulations.php" class="btn btn-sm btn-secondary no-premium" style="margin-bottom: 1rem;"><i
                class="fas fa-arrow-left"></i> Back to Simulations</a>
        <h1 style="font-weight: 800; font-size: 2.2rem;"><?php echo htmlspecialchars($simulation['title']); ?></h1>
        <div style="display: flex; gap: 15px; margin-top: 5px; color: var(--text-tertiary); font-weight: 500;">
            <span><i class="fas fa-certificate"></i> <?php echo $simulation['type']; ?></span>
            <span><i class="fas fa-signal"></i> <?php echo $simulation['difficulty']; ?></span>
            <span><i class="far fa-clock"></i> <?php echo $simulation['duration_minutes']; ?> mins</span>
        </div>
    </div>
    <button onclick="openSectionModal()" class="btn btn-primary no-premium"
        style="padding: 0.8rem 1.5rem; font-weight: 700;"><i class="fas fa-plus-circle"></i> Add New Section</button>
</div>

<?php if (empty($sections)): ?>
    <div class="card" style="text-align: center; padding: 6rem 2rem; border-style: dashed; border-width: 2px;">
        <div
            style="width: 80px; height: 80px; background: var(--bg-tertiary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
            <i class="fas fa-layer-group" style="font-size: 2rem; color: var(--text-tertiary);"></i>
        </div>
        <h3 style="font-weight: 800;">No Sections Found</h3>
        <p class="text-secondary" style="max-width: 400px; margin: 0 auto 2rem;">Build your test by adding sections. Each
            section can contain reading passages, audios, or instructions.</p>
        <button onclick="openSectionModal()" class="btn btn-primary btn-lg">Create First Section</button>
    </div>
<?php else: ?>
    <?php foreach ($sections as $index => $sec): ?>
        <div class="section-container no-premium" id="section-<?php echo $sec['id']; ?>">
            <div class="section-header">
                <div class="section-title-group">
                    <span class="section-badge">Section <?php echo $index + 1; ?></span>
                    <h3><?php echo htmlspecialchars($sec['title']); ?></h3>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button onclick="openQuestionModal(<?php echo $sec['id']; ?>)" class="btn btn-primary btn-sm no-premium"><i
                            class="fas fa-plus"></i> Add Question</button>
                    <button onclick='openSectionModal(<?php echo htmlspecialchars(json_encode($sec), ENT_QUOTES, "UTF-8"); ?>)'
                        class="btn btn-secondary btn-sm no-premium"><i class="fas fa-edit"></i> Edit</button>
                    <a href="?id=<?php echo $simId; ?>&action=delete_section&id_item=<?php echo $sec['id']; ?>"
                        class="btn btn-danger btn-sm" onclick="return confirm('Full section delete?')"><i
                            class="fas fa-trash"></i></a>
                </div>
            </div>

            <div class="section-content-details">
                <table class="q-table">
                    <thead>
                        <tr>
                            <th style="width: 60px; text-align: center;">#</th>
                            <th>Question Content</th>
                            <th style="width: 220px;">Key / Correct Answer</th>
                            <th style="width: 140px; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sec['questions'])): ?>
                            <tr>
                                <td colspan="4"
                                    style="text-align: center; padding: 4rem; color: var(--text-tertiary); font-style: italic;">No
                                    questions added yet. Click "+ Add Question" to start.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($sec['questions'] as $qi => $q): ?>
                            <tr class="q-row">
                                <td style="text-align: center; font-weight: 800; color: var(--text-tertiary);">
                                    <?php echo $qi + 1; ?>
                                </td>
                                <td>
                                    <div class="q-text-admin"><?php echo htmlspecialchars($q['question_text']); ?></div>
                                    <div>
                                        <span class="q-type-badge"><?php echo str_replace('_', ' ', $q['question_type']); ?></span>
                                    </div>
                                    <div class="q-options-grid">
                                        <?php
                                        $opts = json_decode($q['options'], true);
                                        if ($opts):
                                            foreach ($opts as $oi => $opt):
                                                ?>
                                                <div class="q-option-pill">
                                                    <span class="q-option-letter"><?php echo chr(65 + $oi); ?></span>
                                                    <span><?php echo htmlspecialchars($opt); ?></span>
                                                </div>
                                            <?php endforeach; endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="q-answer-box">
                                        <i class="fas fa-check-circle"></i>
                                        <?php echo htmlspecialchars($q['correct_answer']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-action-group">
                                        <button
                                            onclick='openQuestionModal(<?php echo $sec['id']; ?>, <?php echo htmlspecialchars(json_encode($q), ENT_QUOTES, "UTF-8"); ?>)'
                                            class="btn btn-sm btn-secondary no-premium"><i class="fas fa-edit"></i></button>
                                        <a href="?id=<?php echo $simId; ?>&action=delete_question&id_item=<?php echo $q['id']; ?>"
                                            class="btn btn-sm btn-danger" onclick="return confirm('Delete question?')"><i
                                                class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- MODALS -->
<div id="sectionModal" class="modal-backdrop-custom">
    <div class="modal-card no-premium">
        <div
            style="padding: 1.5rem 2rem; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; background: var(--bg-secondary);">
            <h3 id="sectionModalTitle" style="margin: 0; font-weight: 800;">Add Section</h3>
            <button onclick="closeModal('sectionModal')"
                style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-tertiary);"><i
                    class="fas fa-times"></i></button>
        </div>
        <div style="padding: 2rem;">
            <form method="POST">
                <input type="hidden" name="save_section" value="1">
                <input type="hidden" name="sec_id" id="modal_sec_id" value="0">
                <div class="form-group">
                    <label class="form-label" style="font-weight: 700; margin-bottom: 8px; display: block;">Section
                        Title *</label>
                    <input type="text" name="sec_title" id="modal_sec_title" class="form-input" required
                        placeholder="e.g. Reading Passage 1">
                </div>
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label class="form-label" style="font-weight: 700; margin-bottom: 8px; display: block;">Passage /
                        Instructions Content</label>
                    <textarea name="sec_content" id="modal_sec_content" class="form-textarea" rows="10"
                        placeholder="Paste the text content here..."></textarea>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1; font-weight: 700;">Save
                        Changes</button>
                    <button type="button" onclick="closeModal('sectionModal')" class="btn btn-secondary no-premium"
                        style="flex: 1; font-weight: 700;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="questionModal" class="modal-backdrop-custom">
    <div class="modal-card no-premium">
        <div
            style="padding: 1.5rem 2rem; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; background: var(--bg-secondary);">
            <h3 id="questionModalTitle" style="margin: 0; font-weight: 800;">Add Question</h3>
            <button onclick="closeModal('questionModal')"
                style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-tertiary);"><i
                    class="fas fa-times"></i></button>
        </div>
        <div style="padding: 2rem;">
            <form method="POST">
                <input type="hidden" name="save_question" value="1">
                <input type="hidden" name="q_id" id="modal_q_id" value="0">
                <input type="hidden" name="q_section_id" id="modal_q_section_id" value="0">

                <div class="form-group">
                    <label class="form-label" style="font-weight: 700; margin-bottom: 8px; display: block;">Question
                        Text *</label>
                    <textarea name="q_text" id="modal_q_text" class="form-textarea" rows="3" required
                        placeholder="Question text goes here..."></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label" style="font-weight: 700; margin-bottom: 8px; display: block;">Question
                            Type</label>
                        <select name="q_type" id="modal_q_type" class="form-select" onchange="toggleOptionInputs()">
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="true_false">True / False</option>
                            <option value="short_answer">Short Answer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="font-weight: 700; margin-bottom: 8px; display: block;">Correct
                            Answer Key *</label>
                        <input type="text" name="q_correct" id="modal_q_correct" class="form-input" required
                            placeholder="A, B, C or exact text">
                    </div>
                </div>

                <div id="options-container" style="margin-top: 2rem;">
                    <label class="form-label" style="font-weight: 700; margin-bottom: 12px; display: block;">Answer
                        Options</label>
                    <div id="options-list" style="display: flex; flex-direction: column; gap: 12px;"></div>
                    <button type="button" onclick="addOptionInput()" class="btn btn-sm btn-secondary"
                        style="margin-top: 15px; font-weight: 700;">
                        <i class="fas fa-plus"></i> Add Option
                    </button>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 2.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1; font-weight: 700;">Save
                        Question</button>
                    <button type="button" onclick="closeModal('questionModal')" class="btn btn-secondary no-premium"
                        style="flex: 1; font-weight: 700;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openSectionModal(data = null) {
        const modal = document.getElementById('sectionModal');
        const title = document.getElementById('sectionModalTitle');
        const idInput = document.getElementById('modal_sec_id');
        const titleInput = document.getElementById('modal_sec_title');
        const contentInput = document.getElementById('modal_sec_content');

        if (data) {
            title.innerText = 'Edit Section';
            idInput.value = data.id;
            titleInput.value = data.title;
            contentInput.value = data.content_data;
        } else {
            title.innerText = 'Add New Section';
            idInput.value = 0;
            titleInput.value = '';
            contentInput.value = '';
        }
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function openQuestionModal(sectionId, data = null) {
        const modal = document.getElementById('questionModal');
        const title = document.getElementById('questionModalTitle');
        const qIdInput = document.getElementById('modal_q_id');
        const secIdInput = document.getElementById('modal_q_section_id');
        const textInput = document.getElementById('modal_q_text');
        const typeInput = document.getElementById('modal_q_type');
        const correctInput = document.getElementById('modal_q_correct');
        const optList = document.getElementById('options-list');

        secIdInput.value = sectionId;
        optList.innerHTML = '';

        if (data) {
            title.innerText = 'Edit Question';
            qIdInput.value = data.id;
            textInput.value = data.question_text;
            typeInput.value = data.question_type;
            correctInput.value = data.correct_answer;
            const opts = JSON.parse(data.options || '[]');
            opts.forEach(val => addOptionInput(val));
        } else {
            title.innerText = 'Add New Question';
            qIdInput.value = 0;
            textInput.value = '';
            typeInput.value = 'multiple_choice';
            correctInput.value = '';
            for (let i = 0; i < 4; i++) addOptionInput();
        }

        toggleOptionInputs();
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function addOptionInput(val = '') {
        const optList = document.getElementById('options-list');
        const count = optList.children.length;
        const label = String.fromCharCode(65 + count);

        const div = document.createElement('div');
        div.style.display = 'flex';
        div.style.gap = '12px';
        div.style.alignItems = 'center';
        div.innerHTML = `
            <span style="font-weight: 800; color: var(--primary-500); width: 20px;">${label}</span>
            <input type="text" name="opts[]" class="form-input" value="${val}" placeholder="Enter option text...">
            <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; color:var(--error-500); cursor:pointer;"><i class="fas fa-trash"></i></button>
        `;
        optList.appendChild(div);
    }

    function toggleOptionInputs() {
        const type = document.getElementById('modal_q_type').value;
        const container = document.getElementById('options-container');
        const optList = document.getElementById('options-list');

        if (type === 'short_answer') {
            container.style.display = 'none';
        } else if (type === 'true_false') {
            container.style.display = 'block';
            optList.innerHTML = '';
            addOptionInput('True');
            addOptionInput('False');
            container.querySelectorAll('button').forEach(b => b.style.display = 'none');
        } else {
            container.style.display = 'block';
            container.querySelectorAll('button').forEach(b => b.style.display = 'inline-block');
        }
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    window.onclick = function (event) {
        if (event.target.classList.contains('modal-backdrop-custom')) {
            closeModal(event.target.id);
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>