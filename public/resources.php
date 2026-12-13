<?php
/**
 * Public Resource Library (PDF Downloads)
 */
$pageTitle = 'Library';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$filterCategory = $_GET['category'] ?? '';

$pdfCategories = [
    'article' => [
        'label' => 'Articles',
        'icon' => 'fas fa-newspaper',
        'color' => '#3b82f6',
        'desc' => 'Bacaan artikel menarik untuk melatih kemampuan reading Anda.'
    ],
    'vocabulary' => [
        'label' => 'Vocabulary',
        'icon' => 'fas fa-spell-check',
        'color' => '#10b981',
        'desc' => 'Daftar kosakata tematik lengkap dengan definisi dan contoh.'
    ],
    'toefl' => [
        'label' => 'TOEFL Prep',
        'icon' => 'fas fa-graduation-cap',
        'color' => '#f59e0b',
        'desc' => 'Bahan persiapan tes TOEFL untuk skor maksimal.'
    ],
    'ielts' => [
        'label' => 'IELTS Prep',
        'icon' => 'fas fa-certificate',
        'color' => '#ef4444',
        'desc' => 'Materi khusus persiapan ujian IELTS Academic & General.'
    ]
];

// Get resources
$sql = "SELECT * FROM resources";
$params = [];
if ($filterCategory && isset($pdfCategories[$filterCategory])) {
    $sql .= " WHERE category = ?";
    $params[] = $filterCategory;
}
$sql .= " ORDER BY created_at DESC";
$resources = fetchAll($sql, $params);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Library</span>
            </nav>
            <h1 class="page-title">Resource Library</h1>
            <p class="page-subtitle">Download materi belajar eksklusif dalam format PDF</p>
        </div>
    </div>
</div>

<div class="container" style="padding-bottom: var(--spacing-16);">
    <!-- Category Filter Tabs -->
    <div class="category-tabs"
        style="display: flex; gap: 10px; margin-bottom: 40px; overflow-x: auto; padding-bottom: 15px;">
        <a href="resources.php" class="lib-tab <?php echo !$filterCategory ? 'active' : ''; ?>">
            <i class="fas fa-th-large"></i> Semua
        </a>
        <?php foreach ($pdfCategories as $key => $cat): ?>
            <a href="?category=<?php echo $key; ?>" class="lib-tab <?php echo $filterCategory === $key ? 'active' : ''; ?>">
                <i class="<?php echo $cat['icon']; ?>"></i>
                <?php echo $cat['label']; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Category Header Info -->
    <?php if ($filterCategory && isset($pdfCategories[$filterCategory])): ?>
        <div class="card"
            style="margin-bottom: 30px; border-left: 5px solid <?php echo $pdfCategories[$filterCategory]['color']; ?>;">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div class="cat-big-icon"
                    style="background: <?php echo $pdfCategories[$filterCategory]['color']; ?>15; color: <?php echo $pdfCategories[$filterCategory]['color']; ?>; width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="<?php echo $pdfCategories[$filterCategory]['icon']; ?>"></i>
                </div>
                <div>
                    <h2 style="margin: 0; font-size: 1.5rem;">
                        <?php echo $pdfCategories[$filterCategory]['label']; ?>
                    </h2>
                    <p style="margin: 5px 0 0 0; color: var(--text-secondary);">
                        <?php echo $pdfCategories[$filterCategory]['desc']; ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Resources Grid -->
    <div class="resource-grid"
        style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px;">
        <?php if (empty($resources)): ?>
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 60px;">
                <i class="fas fa-folder-open"
                    style="font-size: 4rem; color: var(--text-tertiary); margin-bottom: 20px;"></i>
                <h3>Belum Ada Materi Tersedia</h3>
                <p style="color: var(--text-secondary);">Materi untuk kategori ini akan segera ditambahkan. Kembali lagi
                    nanti!</p>
                <a href="resources.php" class="btn btn-primary" style="margin-top: 20px;">Lihat Kategori Lain</a>
            </div>
        <?php else: ?>
            <?php foreach ($resources as $res): ?>
                <div class="card res-card animate-fade-in-up"
                    style="display: flex; flex-direction: column; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); border: 1px solid var(--border-light); overflow: hidden;">

                    <div class="res-badge"
                        style="position: absolute; top: 15px; right: 15px; background: <?php echo $pdfCategories[$res['category']]['color'] ?? '#64748b'; ?>; color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; z-index: 2;">
                        PDF
                    </div>

                    <div class="res-content" style="padding: 25px;">
                        <div
                            style="color: <?php echo $pdfCategories[$res['category']]['color'] ?? '#64748b'; ?>; margin-bottom: 15px; font-size: 1.3rem;">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h3 style="margin-bottom: 10px; font-size: 1.15rem; line-height: 1.4;">
                            <?php echo htmlspecialchars($res['title']); ?>
                        </h3>
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 20px; line-height: 1.6;">
                            <?php echo htmlspecialchars($res['description'] ?: 'Tidak ada deskripsi tersedia untuk materi ini.'); ?>
                        </p>

                        <div
                            style="margin-top: auto; display: flex; align-items: center; justify-content: space-between; padding-top: 20px; border-top: 1px dashed var(--border-light);">
                            <div style="font-size: 0.8rem; color: var(--text-tertiary);">
                                <i class="fas fa-hdd"></i>
                                <?php echo round($res['file_size'] / 1024 / 1024, 2); ?> MB
                            </div>
                            <div class="res-actions">
                                <button
                                    onclick="viewPDF('<?php echo BASE_URL . '/' . $res['file_path']; ?>', '<?php echo addslashes(htmlspecialchars($res['title'])); ?>')"
                                    class="action-btn view-btn" title="Preview Materi">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="<?php echo BASE_URL . '/' . $res['file_path']; ?>"
                                    download="<?php echo htmlspecialchars($res['title']); ?>.pdf"
                                    class="action-btn download-btn-compact" title="Download PDF">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</div>

<!-- PDF View Modal -->
<div id="pdfModal" class="pdf-modal">
    <div class="pdf-modal-content">
        <div class="pdf-modal-header">
            <h3 id="pdfTitle">Materi PDF</h3>
            <div class="pdf-modal-actions">
                <a id="pdfDownloadLink" href="#" download class="btn-icon" title="Download">
                    <i class="fas fa-download"></i>
                </a>
                <button onclick="closePDF()" class="btn-icon close-btn" title="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="pdf-modal-body">
            <iframe id="pdfFrame" src="" frameborder="0"></iframe>
        </div>
    </div>
</div>

<script>
    function viewPDF(url, title) {
        const modal = document.getElementById('pdfModal');
        const frame = document.getElementById('pdfFrame');
        const titleEl = document.getElementById('pdfTitle');
        const downloadLink = document.getElementById('pdfDownloadLink');

        titleEl.textContent = title;
        downloadLink.href = url;
        downloadLink.download = title + '.pdf';
        frame.src = url;

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closePDF() {
        const modal = document.getElementById('pdfModal');
        const frame = document.getElementById('pdfFrame');

        modal.classList.remove('active');
        frame.src = '';
        document.body.style.overflow = '';
    }

    // Close modal on click outside
    document.getElementById('pdfModal').addEventListener('click', function (e) {
        if (e.target === this) closePDF();
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.getElementById('pdfModal').classList.contains('active')) {
            closePDF();
        }
    });
</script>

<style>
    .lib-tab {
        padding: 10px 24px;
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: 100px;
        color: var(--text-secondary);
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .lib-tab:hover {
        background: var(--bg-tertiary);
        color: var(--text-primary);
    }

    .lib-tab.active {
        background: var(--primary-600);
        color: white;
        border-color: var(--primary-600);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
    }



    .res-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .action-btn {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        border: none;
        cursor: pointer;
    }

    .view-btn {
        background: var(--primary-50);
        color: var(--primary-600);
    }

    .view-btn:hover {
        background: var(--primary-600);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
    }

    .download-btn-compact {
        background: var(--bg-tertiary);
        color: var(--text-primary);
        border: 1px solid var(--border-light);
    }

    .download-btn-compact:hover {
        background: var(--primary-600);
        color: white;
        border-color: var(--primary-600);
        transform: translateY(-2px);
    }

    /* Modal Styles */
    .pdf-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.8);
        backdrop-filter: blur(8px);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        padding: 20px;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .pdf-modal.active {
        display: flex;
        opacity: 1;
    }

    .pdf-modal-content {
        background: var(--bg-card);
        width: 100%;
        max-width: 1000px;
        height: 90vh;
        border-radius: 20px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        transform: scale(0.95);
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .pdf-modal.active .pdf-modal-content {
        transform: scale(1);
    }

    .pdf-modal-header {
        padding: 15px 25px;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--bg-secondary);
    }

    .pdf-modal-header h3 {
        margin: 0;
        font-size: 1.1rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 70%;
        color: var(--text-primary);
    }

    .pdf-modal-actions {
        display: flex;
        gap: 10px;
    }

    .btn-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        background: var(--bg-tertiary);
        color: var(--text-primary);
        text-decoration: none;
        border: none;
    }

    .btn-icon:hover {
        background: var(--primary-600);
        color: white;
    }

    .pdf-modal-body {
        flex: 1;
        background: #525659;
    }

    .pdf-modal-body iframe {
        width: 100%;
        height: 100%;
    }

    /* Dark Mode Adjustments */
    [data-theme="dark"] .pdf-modal-header {
        background: rgba(30, 41, 59, 0.7);
    }

    @media (max-width: 768px) {
        .pdf-modal-content {
            height: 95vh;
            border-radius: 15px;
            margin: 10px;
        }

        .pdf-modal {
            padding: 10px;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>