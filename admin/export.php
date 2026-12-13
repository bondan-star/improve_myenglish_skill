<?php
/**
 * Admin Export CSV
 */

$pageTitle = 'Export CSV';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

// Get categories
$categories = fetchAll("SELECT c.*, COUNT(v.id) as vocab_count 
                        FROM vocab_categories c 
                        LEFT JOIN vocabularies v ON c.id = v.category_id 
                        GROUP BY c.id 
                        ORDER BY c.name");

// Handle export
if (isset($_GET['download'])) {
    $type = $_GET['download'];
    $category_id = intval($_GET['category'] ?? 0);

    header('Content-Type: text/csv');

    if ($type === 'vocabulary') {
        $filename = 'vocabulary';
        if ($category_id) {
            $cat = fetchOne("SELECT name FROM vocab_categories WHERE id = ?", [$category_id]);
            $filename .= '_' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $cat['name'] ?? 'all'));
        }
        $filename .= '_' . date('Y-m-d') . '.csv';
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        // Send UTF-8 BOM for Excel
        echo "\xEF\xBB\xBF";
        // Tell Excel to use semicolon as separator
        echo "sep=;\n";

        $output = fopen('php://output', 'w');
        fputcsv($output, ['word_en', 'word_id', 'pronunciation', 'example_sentence', 'category'], ';');

        $sql = "SELECT v.*, c.name as category_name FROM vocabularies v 
                JOIN vocab_categories c ON v.category_id = c.id";
        $params = [];

        if ($category_id) {
            $sql .= " WHERE v.category_id = ?";
            $params[] = $category_id;
        }

        $sql .= " ORDER BY c.name, v.word_en";
        $vocabs = fetchAll($sql, $params);

        foreach ($vocabs as $vocab) {
            fputcsv($output, [
                $vocab['word_en'],
                $vocab['word_id'],
                $vocab['pronunciation'],
                $vocab['example_sentence'],
                $vocab['category_name']
            ], ';');
        }

        fclose($output);
        exit;
    }

    if ($type === 'grammar') {
        header('Content-Disposition: attachment; filename="grammar_' . date('Y-m-d') . '.csv"');

        // Send UTF-8 BOM for Excel
        echo "\xEF\xBB\xBF";
        // Tell Excel to use semicolon as separator
        echo "sep=;\n";

        $output = fopen('php://output', 'w');
        fputcsv($output, ['title', 'slug', 'difficulty', 'content', 'example'], ';');

        $grammars = fetchAll("SELECT * FROM grammar ORDER BY title");

        foreach ($grammars as $grammar) {
            fputcsv($output, [
                $grammar['title'],
                $grammar['slug'],
                $grammar['difficulty'],
                $grammar['content'],
                $grammar['example']
            ], ';');
        }

        fclose($output);
        exit;
    }

    if ($type === 'categories') {
        header('Content-Disposition: attachment; filename="categories_' . date('Y-m-d') . '.csv"');

        // Send UTF-8 BOM for Excel
        echo "\xEF\xBB\xBF";
        // Tell Excel to use semicolon as separator
        echo "sep=;\n";

        $output = fopen('php://output', 'w');
        fputcsv($output, ['name', 'slug', 'description', 'icon', 'color'], ';');

        $cats = fetchAll("SELECT * FROM vocab_categories ORDER BY name");

        foreach ($cats as $cat) {
            fputcsv($output, [
                $cat['name'],
                $cat['slug'],
                $cat['description'],
                $cat['icon'],
                $cat['color']
            ], ';');
        }

        fclose($output);
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card no-premium">
    <div class="card-header">
        <h3 class="card-title">Export Data ke CSV</h3>
    </div>

    <div class="card-body">
        <p style="margin-bottom: var(--spacing-6);">Pilih data yang ingin di-export sebagai file CSV untuk backup:</p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-6);">
            <!-- Vocabulary Export -->
            <div class="card no-premium" style="border: 2px solid var(--border-light);">
                <h4 style="margin-bottom: var(--spacing-4);"><i class="fas fa-spell-check"
                        style="color: var(--primary-500);"></i> Vocabulary</h4>

                <form method="GET">
                    <input type="hidden" name="download" value="vocabulary">

                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="category" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $cat['vocab_count']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary no-premium" style="width: 100%;">
                        <i class="fas fa-download"></i> Download Vocabulary
                    </button>
                </form>
            </div>

            <!-- Grammar Export -->
            <div class="card no-premium" style="border: 2px solid var(--border-light);">
                <h4 style="margin-bottom: var(--spacing-4);"><i class="fas fa-book"
                        style="color: var(--success-500);"></i> Grammar</h4>

                <p style="color: var(--text-secondary); margin-bottom: var(--spacing-4);">
                    Export semua materi grammar yang tersedia
                </p>

                <a href="?download=grammar" class="btn btn-success no-premium" style="width: 100%;">
                    <i class="fas fa-download"></i> Download Grammar
                </a>
            </div>

            <!-- Categories Export -->
            <div class="card" style="border: 2px solid var(--border-light);">
                <h4 style="margin-bottom: var(--spacing-4);"><i class="fas fa-folder"
                        style="color: var(--warning-500);"></i> Categories</h4>

                <p style="color: var(--text-secondary); margin-bottom: var(--spacing-4);">
                    Export daftar kategori vocabulary
                </p>

                <a href="?download=categories" class="btn btn-secondary no-premium" style="width: 100%;">
                    <i class="fas fa-download"></i> Download Categories
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>