<?php
/**
 * Admin Writing Practice (Notes)
 */

$pageTitle = 'Writing Practice';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (!$title || !$content) {
        setFlash('error', 'Judul dan Konten harus diisi');
    } else {
        try {
            if ($action === 'edit' && $id) {
                query(
                    "UPDATE notes SET title = ?, content = ? WHERE id = ?",
                    [$title, $content, $id]
                );
                setFlash('success', 'Catatan berhasil diupdate');
            } else {
                query(
                    "INSERT INTO notes (title, content) VALUES (?, ?)",
                    [$title, $content]
                );
                setFlash('success', 'Catatan berhasil ditambahkan');
            }
            header('Location: notes.php');
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        query("DELETE FROM notes WHERE id = ?", [$id]);
        setFlash('success', 'Catatan berhasil dihapus');
    } catch (Exception $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header('Location: notes.php');
    exit;
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id) {
    $editData = fetchOne("SELECT * FROM notes WHERE id = ?", [$id]);
}

// Search
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM notes WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$notesList = fetchAll($sql, $params);

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .notes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: var(--spacing-6);
        margin-top: var(--spacing-6);
    }

    .note-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: transform var(--transition-normal);
    }

    .note-card:hover {
        transform: translateY(-4px);
    }

    .note-preview {
        flex: 1;
        color: var(--text-secondary);
        font-size: var(--font-size-sm);
        display: -webkit-box;
        -webkit-line-clamp: 4;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin: var(--spacing-4) 0;
        line-height: 1.6;
    }

    .note-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: auto;
        padding-top: var(--spacing-4);
        border-top: 1px solid var(--border-light);
        font-size: var(--font-size-xs);
        color: var(--text-tertiary);
    }

    .editor-container {
        max-width: 900px;
        margin: 0 auto;
    }

    .writing-area {
        min-height: 400px;
        font-family: 'Inter', sans-serif;
        font-size: 1.1rem;
        line-height: 1.8;
        padding: var(--spacing-6);
        border: 2px solid var(--border-light);
        border-radius: var(--radius-lg);
        background: var(--bg-card);
        color: var(--text-primary);
        width: 100%;
        resize: vertical;
        outline: none;
        transition: border-color var(--transition-fast);
    }

    .writing-area:focus {
        border-color: var(--primary-500);
    }

    .stats-bar {
        display: flex;
        gap: var(--spacing-6);
        background: var(--bg-secondary);
        padding: var(--spacing-3) var(--spacing-6);
        border-radius: var(--radius-full);
        margin-top: var(--spacing-4);
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
        width: fit-content;
    }
</style>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div style="display: grid; grid-template-columns: 1fr 320px; gap: var(--spacing-8); align-items: flex-start;">
        <!-- Editor Column -->
        <div class="editor-container no-premium" style="margin: 0; max-width: none;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-6);">
                <h2 style="font-size: var(--font-size-2xl); font-weight: 700;">
                    <?php echo $action === 'edit' ? 'Edit Your Writing' : 'Start New Practice'; ?>
                </h2>
                <a href="notes.php" class="btn btn-secondary no-premium">
                    <i class="fas fa-times"></i> Close
                </a>
            </div>

            <form method="POST">
                <div class="form-group">
                    <input type="text" name="title" class="form-input" placeholder="Enter a title for your writing..."
                        style="font-size: var(--font-size-xl); font-weight: 600; padding: var(--spacing-4);"
                        value="<?php echo htmlspecialchars($editData['title'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <textarea name="content" id="writingArea" class="writing-area"
                        placeholder="Start writing in English here..."><?php echo htmlspecialchars($editData['content'] ?? ''); ?></textarea>
                </div>

                <div class="stats-bar">
                    <span><i class="fas fa-font"></i> <strong id="wordCount">0</strong> words</span>
                    <span><i class="fas fa-align-left"></i> <strong id="charCount">0</strong> characters</span>
                </div>

                <div style="display: flex; gap: var(--spacing-4); margin-top: var(--spacing-8);">
                    <button type="submit" class="btn btn-primary btn-lg no-premium"
                        style="padding: var(--spacing-3) var(--spacing-8);">
                        <i class="fas fa-save"></i> Save My Practice
                    </button>
                    <a href="notes.php" class="btn btn-secondary btn-lg no-premium">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Sidebar Column -->
        <div class="sidebar">
            <div class="card tips-card no-premium"
                style="margin-bottom: 24px; background: var(--primary-50); border: 1px solid var(--primary-100); padding: 24px;">
                <h4 style="color: var(--primary-700); margin-bottom: 15px; font-weight: 700;">
                    <i class="fas fa-lightbulb"></i> Tips Writing
                </h4>
                <ul
                    style="padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; font-size: 0.9rem; color: #1e293b;">
                    <li><i class="fas fa-check" style="color: var(--primary-600); margin-right: 8px;"></i> Gunakan
                        <strong>Simple Present</strong> untuk fakta.
                    </li>
                    <li><i class="fas fa-check" style="color: var(--primary-600); margin-right: 8px;"></i> Pakai
                        <strong>Connective Words</strong> (However, Furthermore).
                    </li>
                    <li><i class="fas fa-check" style="color: var(--primary-600); margin-right: 8px;"></i> Coba gunakan
                        vocabulary baru yang Anda pelajari.</li>
                </ul>
            </div>

            <div class="card no-premium" style="padding: 24px;">
                <h4 style="margin-bottom: 15px; font-weight: 700;">Target Hari Ini</h4>
                <div class="progress-bar-small"
                    style="height: 8px; background: var(--bg-tertiary); border-radius: 4px; overflow: hidden; margin-bottom: 10px;">
                    <div id="targetProgress"
                        style="width: 0%; height: 100%; background: var(--success-500); transition: width 0.3s;"></div>
                </div>
                <p style="font-size: 0.85rem; color: var(--text-secondary);">
                    Target: <span id="currentWords">0</span> / 100 kata
                </p>
                <div class="writing-info-badge"
                    style="margin-top: 15px; font-size: 0.85rem; background: var(--primary-50); color: var(--primary-700); padding: 10px; border-radius: 8px;">
                    <i class="fas fa-info-circle"></i> Selesaikan tulisan untuk mencapai target harian Anda.
                </div>
            </div>

            <style>
                [data-theme="dark"] .tips-card {
                    background: rgba(99, 102, 241, 0.1) !important;
                    border-color: rgba(99, 102, 241, 0.2) !important;
                }

                [data-theme="dark"] .tips-card h4 {
                    color: var(--primary-500) !important;
                }

                [data-theme="dark"] .tips-card ul {
                    color: var(--text-secondary) !important;
                }

                [data-theme="dark"] .writing-info-badge {
                    background: rgba(99, 102, 241, 0.1) !important;
                    color: var(--primary-100) !important;
                }

                @media (max-width: 1100px) {
                    div[style*="grid-template-columns: 1fr 320px"] {
                        grid-template-columns: 1fr !important;
                    }
                }
            </style>
        </div>
    </div>

    <script>
        const writingArea = document.getElementById('writingArea');
        const wordCount = document.getElementById('wordCount');
        const charCount = document.getElementById('charCount');
        const currentWordsSpan = document.getElementById('currentWords');
        const targetProgress = document.getElementById('targetProgress');

        function updateStats() {
            const text = writingArea.value.trim();
            const words = text ? text.split(/\s+/).length : 0;
            const chars = text.length;

            wordCount.textContent = words;
            charCount.textContent = chars;
            currentWordsSpan.textContent = words;

            // Update progress bar (target 100 words)
            const progress = Math.min(100, (words / 100) * 100);
            targetProgress.style.width = progress + '%';

            if (progress >= 100) {
                targetProgress.style.background = 'var(--success-500)';
            } else {
                targetProgress.style.background = 'var(--primary-500)';
            }
        }

        writingArea.addEventListener('input', updateStats);
        updateStats(); // Initial count
    </script>

<?php else: ?>
    <div
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-8); flex-wrap: wrap; gap: var(--spacing-4);">
        <div>
            <h2 style="font-size: var(--font-size-2xl); font-weight: 700;">My English Writings</h2>
            <p style="color: var(--text-secondary);">Keep practicing to improve your English writing skills.</p>
        </div>
        <div style="display: flex; gap: var(--spacing-3);">
            <form method="GET" style="display: flex; gap: var(--spacing-2);">
                <input type="text" name="search" class="form-input" placeholder="Search notes..."
                    value="<?php echo htmlspecialchars($search); ?>" style="width: 250px;">
                <button type="submit" class="btn btn-secondary"><i class="fas fa-search"></i></button>
            </form>
            <a href="?action=add" class="btn btn-primary no-premium">
                <i class="fas fa-plus"></i> New Practice
            </a>
        </div>
    </div>

    <?php if (empty($notesList)): ?>
        <div class="card" style="text-align: center; padding: var(--spacing-16);">
            <div style="font-size: 4rem; color: var(--text-tertiary); margin-bottom: var(--spacing-6);">
                <i class="fas fa-pen-fancy"></i>
            </div>
            <h3 style="font-size: var(--font-size-xl); margin-bottom: var(--spacing-2);">No writings yet</h3>
            <p style="color: var(--text-secondary); margin-bottom: var(--spacing-8);">Start your first English writing practice
                today!</p>
            <a href="?action=add" class="btn btn-primary no-premium">
                <i class="fas fa-plus"></i> Create First Note
            </a>
        </div>
    <?php else: ?>
        <div class="notes-grid">
            <?php foreach ($notesList as $note): ?>
                <div class="card note-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <h3 style="font-weight: 700; font-size: var(--font-size-lg);">
                            <?php echo htmlspecialchars($note['title']); ?>
                        </h3>
                        <div class="dropdown" style="position: relative;">
                            <button class="btn btn-sm btn-secondary" onclick="toggleDropdown(<?php echo $note['id']; ?>)">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div id="dropdown-<?php echo $note['id']; ?>" class="dropdown-menu"
                                style="display: none; position: absolute; right: 0; top: 100%; background: var(--bg-card); border: 1px solid #000000; border-radius: var(--radius-md); box-shadow: var(--shadow-lg); z-index: 10; min-width: 120px; padding: var(--spacing-2);">
                                <a href="?action=edit&id=<?php echo $note['id']; ?>" class="sidebar-link no-premium"
                                    style="padding: var(--spacing-2) var(--spacing-4);">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="?action=delete&id=<?php echo $note['id']; ?>" class="sidebar-link"
                                    style="padding: var(--spacing-2) var(--spacing-4); color: var(--error-600);"
                                    onclick="return confirm('Hapus catatan ini?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="note-preview">
                        <?php echo nl2br(htmlspecialchars($note['content'])); ?>
                    </div>
                    <div class="note-meta">
                        <span>
                            <i class="far fa-calendar-alt"></i>
                            <?php echo date('d M Y', strtotime($note['created_at'])); ?>
                        </span>
                        <span>
                            <?php
                            $wordCount = str_word_count(strip_tags($note['content']));
                            echo "$wordCount words";
                            ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <script>
        function toggleDropdown(id) {
            const menu = document.getElementById('dropdown-' + id);
            const allMenus = document.querySelectorAll('.dropdown-menu');

            allMenus.forEach(m => {
                if (m.id !== 'dropdown-' + id) {
                    m.style.display = 'none';
                }
            });

            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Close dropdowns when clicking outside
        window.addEventListener('click', function (e) {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');
            }
        });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>