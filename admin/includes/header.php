<?php
require_once dirname(__DIR__) . '/../config/session.php';
require_once dirname(__DIR__) . '/../config/database.php';
requireAdmin();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Ensure Oxford category exists for menu
$oxfordCatName = "The Oxford 5000™ (American English)";
$oxfordId = '';
try {
    // Robust check 
    $oxfordCat = fetchOne("SELECT id FROM vocab_categories WHERE name LIKE '%The Oxford 5000%' LIMIT 1");
    if (!$oxfordCat) {
        $slug = 'oxford-5000-american-english';
        // Check if slug exists to avoid unique constraint error
        $slugCheck = fetchOne("SELECT id FROM vocab_categories WHERE slug = ?", [$slug]);
        if (!$slugCheck) {
            query("INSERT INTO vocab_categories (name, slug, is_active) VALUES (?, ?, 1)", [$oxfordCatName, $slug]);
            $oxfordId = lastInsertId();
        } else {
            $oxfordId = $slugCheck['id'];
        }
    } else {
        $oxfordId = $oxfordCat['id'];
    }
} catch (Exception $e) {
    // Silent fail
}

// Ensure IELTS category exists for menu
$ieltsCatName = "IELTS Cambridge 19 Academic";
$ieltsId = '';
try {
    $ieltsCat = fetchOne("SELECT id FROM vocab_categories WHERE name LIKE '%IELTS Cambridge 19 Academic%' OR id = 13 LIMIT 1");
    if (!$ieltsCat) {
        $slug = 'ielts-cambridge-19-academic';
        $slugCheck = fetchOne("SELECT id FROM vocab_categories WHERE slug = ?", [$slug]);
        if (!$slugCheck) {
            query("INSERT INTO vocab_categories (name, slug, is_active) VALUES (?, ?, 1)", [$ieltsCatName, $slug]);
            $ieltsId = lastInsertId();
        } else {
            $ieltsId = $slugCheck['id'];
        }
    } else {
        $ieltsId = $ieltsCat['id'];
    }
} catch (Exception $e) {
    // Silent fail
}

// Ensure AWL category exists for menu
$awlCatName = "Academic Word List (AWL)";
$awlId = '';
try {
    $awlCat = fetchOne("SELECT id FROM vocab_categories WHERE name LIKE '%Academic Word List%' LIMIT 1");
    if (!$awlCat) {
        $slug = 'academic-word-list-awl';
        $slugCheck = fetchOne("SELECT id FROM vocab_categories WHERE slug = ?", [$slug]);
        if (!$slugCheck) {
            $icon = 'fas fa-graduation-cap';
            query("INSERT INTO vocab_categories (name, slug, icon, is_active) VALUES (?, ?, ?, 1)", [$awlCatName, $slug, $icon]);
            $awlId = lastInsertId();
        } else {
            $awlId = $slugCheck['id'];
        }
    } else {
        $awlId = $awlCat['id'];
    }
} catch (Exception $e) {
    // Silent fail
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - Admin' : 'Admin Dashboard'; ?> - English Learning</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/components.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/utilities.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/smooth-animations.css?v=<?php echo time(); ?>">
    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
    </script>

    <style>
        /* Liquid Glass Admin Layout */
        .admin-layout {
            display: flex;
            min-height: 100vh;
            /* Allow liquid background from style.css to show through */
            background: transparent;
        }

        .admin-sidebar {
            width: 260px;
            /* Glass Sidebar */
            background: var(--bg-card);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border-right: var(--glass-border);
            padding: var(--spacing-6);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 50;
            box-shadow: var(--glass-shadow);
        }

        [data-theme="dark"] .admin-sidebar {
            background: rgba(15, 23, 42, 0.6);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Custom Scrollbar for Sidebar */
        .admin-sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .admin-sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .admin-sidebar::-webkit-scrollbar-thumb {
            background: var(--border-medium);
            border-radius: 10px;
        }

        .admin-sidebar::-webkit-scrollbar-thumb:hover {
            background: var(--primary-400);
        }

        .admin-main {
            flex: 1;
            margin-left: 260px;
            /* Transparent to show liquid background */
            background: transparent;
            min-height: 100vh;
        }

        .admin-header {
            /* Glass Header */
            background: var(--bg-card);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border-bottom: var(--glass-border);
            padding: var(--spacing-4) var(--spacing-6);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            margin-bottom: var(--spacing-6);
            border-radius: 0 0 var(--radius-xl) var(--radius-xl);
            margin-left: var(--spacing-6);
            margin-right: var(--spacing-6);
            margin-top: var(--spacing-4);
            box-shadow: var(--glass-shadow);
        }

        /* Adjust header for clean layout */
        .admin-header h1 {
            color: var(--text-primary) !important;
            margin: 0;
            font-size: 1.5rem;
        }

        [data-theme="dark"] .admin-header {
            background: rgba(30, 41, 59, 0.6);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .admin-content {
            padding: 0 var(--spacing-6) var(--spacing-6) var(--spacing-6);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
            margin-bottom: var(--spacing-8);
            text-decoration: none;
            color: var(--text-primary);
        }

        .sidebar-logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-500), var(--primary-700));
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-1);
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
            padding: var(--spacing-3) var(--spacing-4);
            color: var(--text-secondary);
            border-radius: var(--radius-md);
            transition: all var(--transition-fast);
            text-decoration: none;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: var(--bg-card-hover);
            color: var(--primary-600);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            font-weight: 600;
        }

        [data-theme="dark"] .sidebar-link {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        [data-theme="dark"] .sidebar-link:hover,
        [data-theme="dark"] .sidebar-link.active {
            background: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        [data-theme="dark"] .sidebar-link i:not(.fa-chevron-down) {
            opacity: 0.8;
        }

        .sidebar-link i {
            width: 20px;
            text-align: center;
        }

        .sidebar-section {
            font-size: var(--font-size-xs);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-tertiary);
            margin: var(--spacing-6) 0 var(--spacing-2) var(--spacing-4);
        }

        [data-theme="dark"] .sidebar-section {
            color: #64748b;
            /* Muted but visible slate */
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }

            .admin-sidebar.show {
                transform: translateX(0);
            }

            .admin-main {
                margin-left: 0;
            }
        }



        /* Theme Toggle Icon Visibility in Admin */
        .admin-header .theme-toggle {
            color: #f59e0b !important;
            /* Amber color for visibility */
            background: rgba(0, 0, 0, 0.05);
            border-radius: 50%;
        }

        [data-theme="dark"] .admin-header .theme-toggle {
            color: #fbbf24 !important;
            /* Brighter gold for dark mode */
            background: rgba(255, 255, 255, 0.1);
        }

        .admin-header .theme-toggle i {
            font-size: 1.2rem;
            filter: drop-shadow(0 0 2px rgba(0, 0, 0, 0.1));
        }
    </style>
</head>

<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a href="<?php echo BASE_URL; ?>/admin/" class="sidebar-logo">
                <div class="sidebar-logo-icon">
                    <i class="fas fa-graduation-cap" style="color: #f59e0b;"></i>
                </div>
                <span style="font-weight: 700;">Admin Panel</span>
            </a>

            <nav class="sidebar-menu">
                <a href="<?php echo BASE_URL; ?>/admin/"
                    class="sidebar-link <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                    <i class="fas fa-home" style="color: #3b82f6;"></i> Dashboard
                </a>

                <div class="sidebar-section">Content</div>

                <a href="<?php echo BASE_URL; ?>/admin/grammar.php"
                    class="sidebar-link <?php echo $currentPage === 'grammar' ? 'active' : ''; ?>">
                    <i class="fas fa-book" style="color: var(--cat-grammar);"></i> Grammar
                </a>
                <a href="javascript:void(0)"
                    class="sidebar-link <?php echo $currentPage === 'vocabulary' ? 'active' : ''; ?>" id="vocab-toggle">
                    <i class="fas fa-spell-check" style="color: var(--cat-vocab);"></i>
                    <span>Vocabulary</span>
                    <i class="fas fa-chevron-down" id="vocab-arrow"
                        style="margin-left: auto; font-size: 0.8em; transition: transform 0.3s ease; <?php echo $currentPage === 'vocabulary' ? 'transform: rotate(180deg);' : ''; ?>"></i>
                </a>

                <div id="vocab-submenu"
                    style="margin-left: var(--spacing-4); display: flex; flex-direction: column; gap: 2px; border-left: 2px solid var(--primary-500) !important; padding-left: var(--spacing-2); overflow: hidden; transition: all 0.3s ease; <?php echo $currentPage === 'vocabulary' ? 'max-height: 300px; opacity: 1; margin-top: var(--spacing-2);' : 'max-height: 0; opacity: 0; margin-top: 0;'; ?>">
                    <a href="<?php echo BASE_URL; ?>/admin/vocabulary.php"
                        class="sidebar-link <?php echo ($currentPage === 'vocabulary' && !isset($_GET['category'])) ? 'active' : ''; ?>"
                        style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                        <i class="fas fa-list" style="font-size: 0.9em; color: #38bdf8;"></i> All Vocabulary
                    </a>
                    <?php if ($oxfordId): ?>
                        <a href="<?php echo BASE_URL; ?>/admin/vocabulary.php?category=<?php echo $oxfordId; ?>"
                            class="sidebar-link <?php echo ($currentPage === 'vocabulary' && ($_GET['category'] ?? '') == $oxfordId) ? 'active' : ''; ?>"
                            style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                            <i class="fas fa-book" style="font-size: 0.9em; color: #8b5cf6;"></i> The Oxford 5000™ (American
                            English)
                        </a>
                    <?php endif; ?>
                    <?php if ($ieltsId): ?>
                        <a href="<?php echo BASE_URL; ?>/admin/vocabulary.php?category=<?php echo $ieltsId; ?>"
                            class="sidebar-link <?php echo ($currentPage === 'vocabulary' && ($_GET['category'] ?? '') == $ieltsId) ? 'active' : ''; ?>"
                            style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                            <i class="fas fa-book-open" style="font-size: 0.9em; color: #10b981;"></i> IELTS Cambridge 19
                            Academic
                        </a>
                    <?php endif; ?>
                    <?php if ($awlId): ?>
                        <a href="<?php echo BASE_URL; ?>/admin/vocabulary.php?category=<?php echo $awlId; ?>"
                            class="sidebar-link <?php echo ($currentPage === 'vocabulary' && ($_GET['category'] ?? '') == $awlId) ? 'active' : ''; ?>"
                            style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                            <i class="fas fa-graduation-cap" style="font-size: 0.9em; color: #f59e0b;"></i> Academic Word
                            List (AWL)
                        </a>
                    <?php endif; ?>
                </div>
                <a href="<?php echo BASE_URL; ?>/admin/categories.php"
                    class="sidebar-link <?php echo $currentPage === 'categories' ? 'active' : ''; ?>">
                    <i class="fas fa-folder" style="color: #6366f1;"></i> Categories
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/synonyms.php"
                    class="sidebar-link <?php echo $currentPage === 'synonyms' ? 'active' : ''; ?>">
                    <i class="fas fa-random" style="color: #f472b6;"></i> Synonyms
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/idioms.php"
                    class="sidebar-link <?php echo $currentPage === 'idioms' ? 'active' : ''; ?>">
                    <i class="fas fa-quote-left" style="color: #10b981;"></i> Idioms
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/phrasal_verbs.php"
                    class="sidebar-link <?php echo $currentPage === 'phrasal_verbs' ? 'active' : ''; ?>">
                    <i class="fas fa-sign-in-alt" style="color: #10b981;"></i> Phrasal Verbs
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/collocations.php"
                    class="sidebar-link <?php echo $currentPage === 'collocations' ? 'active' : ''; ?>">
                    <i class="fas fa-link" style="color: #f59e0b;"></i> Collocations
                </a>
                <a href="javascript:void(0)"
                    class="sidebar-link <?php echo $currentPage === 'resources' ? 'active' : ''; ?>" id="pdf-toggle"
                    style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: var(--spacing-3);">
                        <i class="fas fa-file-pdf" style="color: #ef4444;"></i> PDF Resources
                    </div>
                    <i class="fas fa-chevron-down" id="pdf-arrow"
                        style="font-size: 0.8em; transition: transform 0.3s ease; <?php echo $currentPage === 'resources' ? 'transform: rotate(180deg);' : ''; ?>"></i>
                </a>

                <div id="pdf-submenu"
                    style="margin-left: var(--spacing-4); display: flex; flex-direction: column; gap: 2px; border-left: 2px solid var(--primary-500) !important; padding-left: var(--spacing-2); overflow: hidden; transition: all 0.3s ease; <?php echo $currentPage === 'resources' ? 'max-height: 300px; opacity: 1; margin-top: var(--spacing-2);' : 'max-height: 0; opacity: 0; margin-top: 0;'; ?>">
                    <a href="<?php echo BASE_URL; ?>/admin/resources.php"
                        class="sidebar-link <?php echo ($currentPage === 'resources' && (!isset($_GET['category']) || $_GET['category'] === '')) ? 'active' : ''; ?>"
                        style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                        <i class="fas fa-th-large" style="font-size: 0.9em; color: #7c3aed;"></i> Semua PDF
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/resources.php?category=article"
                        class="sidebar-link <?php echo ($currentPage === 'resources' && ($_GET['category'] ?? '') === 'article') ? 'active' : ''; ?>"
                        style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                        <i class="fas fa-newspaper" style="font-size: 0.9em; color: #ec4899;"></i> Artikel
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/resources.php?category=vocabulary"
                        class="sidebar-link <?php echo ($currentPage === 'resources' && ($_GET['category'] ?? '') === 'vocabulary') ? 'active' : ''; ?>"
                        style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                        <i class="fas fa-spell-check" style="font-size: 0.9em; color: #84cc16;"></i> Vocabulary
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/resources.php?category=toefl"
                        class="sidebar-link <?php echo ($currentPage === 'resources' && ($_GET['category'] ?? '') === 'toefl') ? 'active' : ''; ?>"
                        style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                        <i class="fas fa-graduation-cap" style="font-size: 0.9em; color: #f97316;"></i> TOEFL
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/resources.php?category=ielts"
                        class="sidebar-link <?php echo ($currentPage === 'resources' && ($_GET['category'] ?? '') === 'ielts') ? 'active' : ''; ?>"
                        style="padding: var(--spacing-2) var(--spacing-3); font-size: 0.9em;">
                        <i class="fas fa-certificate" style="font-size: 0.9em; color: #eab308;"></i> IELTS
                    </a>
                </div>

                <a href="<?php echo BASE_URL; ?>/admin/reading.php"
                    class="sidebar-link <?php echo $currentPage === 'reading' ? 'active' : ''; ?>">
                    <i class="fas fa-book-open" style="color: var(--cat-reading);"></i> Reading Comp
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/simulations.php"
                    class="sidebar-link <?php echo in_array($currentPage, ['simulations', 'simulation_details']) ? 'active' : ''; ?>">
                    <i class="fas fa-vial" style="color: #10b981;"></i> Exam Simulator
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/notes.php"
                    class="sidebar-link <?php echo $currentPage === 'notes' ? 'active' : ''; ?>">
                    <i class="fas fa-pen-nib" style="color: #06b6d4;"></i> Writing Practice
                </a>

                <div class="sidebar-section">Data</div>

                <a href="<?php echo BASE_URL; ?>/admin/import.php"
                    class="sidebar-link <?php echo $currentPage === 'import' ? 'active' : ''; ?>">
                    <i class="fas fa-file-import" style="color: #8b5cf6;"></i> Import CSV
                </a>
                <a href="<?php echo BASE_URL; ?>/admin/export.php"
                    class="sidebar-link <?php echo $currentPage === 'export' ? 'active' : ''; ?>">
                    <i class="fas fa-file-export" style="color: #6366f1;"></i> Export CSV
                </a>

                <div class="sidebar-section">Website</div>

                <a href="<?php echo BASE_URL; ?>/public/" class="sidebar-link" target="_blank">
                    <i class="fas fa-external-link-alt" style="color: #22d3ee;"></i> Lihat Website
                </a>
            </nav>
        </aside>

        <div class="admin-main">
            <header class="admin-header">
                <div>
                    <h1 style="font-size: var(--font-size-xl); font-weight: 700;">
                        <?php echo $pageTitle ?? 'Dashboard'; ?>
                    </h1>
                </div>
                <div style="display: flex; align-items: center; gap: var(--spacing-4);">
                    <button class="theme-toggle" title="Toggle Dark Mode">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div style="display: flex; align-items: center; gap: var(--spacing-2);">
                        <span style="color: var(--text-secondary);">Hi,
                            <?php echo htmlspecialchars(getAdminUsername()); ?></span>
                        <a href="logout.php" class="btn btn-sm btn-secondary">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </header>

            <main class="admin-content">
                <?php if (hasFlash('success')): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars(getFlash('success')); ?>
                    </div>
                <?php endif; ?>

                <?php if (hasFlash('error')): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars(getFlash('error')); ?>
                    </div>
                <?php endif; ?>