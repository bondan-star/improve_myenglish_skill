<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Belajar bahasa Inggris dengan mudah - Grammar, Vocabulary, dan Quiz interaktif">
    <title>
        <?php echo isset($pageTitle) ? $pageTitle . ' - English Learning' : 'English Learning - Belajar Bahasa Inggris'; ?>
    </title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Styles -->
    <!-- Core Styles -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/components.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/utilities.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/performance-boost.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/smooth-animations.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/ai_assistant.css?v=<?php echo time(); ?>">
    <!-- PWA -->
    <link rel="manifest" href="<?php echo BASE_URL; ?>/manifest.json">
    <meta name="theme-color" content="#6366f1">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>/assets/img/icons/icon-192.png">


    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
        window.BASE_URL = BASE_URL;

        // Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?php echo BASE_URL; ?>/sw.js')
                    .then(reg => console.log('SW Registered'))
                    .catch(err => console.log('SW Registration Failed: ', err));
            });
        }
    </script>
</head>

<body>
    <div class="page-wrapper">
        <?php
        // Only show intro on public pages, not admin
        if (strpos($_SERVER['PHP_SELF'], '/admin/') === false) {
            require_once __DIR__ . '/../includes/intro_animation.php';
        }
        ?>
        <header class="header">
            <div class="container">
                <div class="header-content">
                    <a href="<?php echo BASE_URL; ?>/public/" class="logo">
                        <div class="logo-icon">
                            <i class="fas fa-graduation-cap" style="color: #f59e0b;"></i>
                        </div>
                        <span>English Learning</span>
                    </a>

                    <nav class="nav-menu">
                        <a href="<?php echo BASE_URL; ?>/public/"
                            class="nav-link <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i>
                            <span>Home</span>
                        </a>

                        <!-- Learning Dropdown -->
                        <div class="nav-item-dropdown">
                            <a href="#"
                                class="nav-link <?php echo in_array($currentPage, ['grammar', 'vocabulary', 'resources', 'reading']) ? 'active' : ''; ?>">
                                <i class="fas fa-book-open"></i>
                                <span>Learning</span>
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <div class="nav-dropdown">
                                <a href="<?php echo BASE_URL; ?>/public/grammar.php"
                                    class="dropdown-link <?php echo $currentPage === 'grammar' ? 'active' : ''; ?>">
                                    <i class="fas fa-book" style="color: var(--cat-grammar);"></i> Grammar
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/vocabulary.php"
                                    class="dropdown-link <?php echo $currentPage === 'vocabulary' ? 'active' : ''; ?>">
                                    <i class="fas fa-spell-check" style="color: var(--cat-vocab);"></i> Vocabulary
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/reading.php"
                                    class="dropdown-link <?php echo $currentPage === 'reading' ? 'active' : ''; ?>">
                                    <i class="fas fa-book-open" style="color: var(--cat-reading);"></i> Reading
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/resources.php"
                                    class="dropdown-link <?php echo $currentPage === 'resources' ? 'active' : ''; ?>">
                                    <i class="fas fa-book-reader" style="color: var(--cat-library);"></i> Library
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/synonyms.php"
                                    class="dropdown-link <?php echo $currentPage === 'synonyms' ? 'active' : ''; ?>">
                                    <i class="fas fa-random" style="color: #f472b6;"></i> Synonyms
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/idioms.php"
                                    class="dropdown-link <?php echo $currentPage === 'idioms' ? 'active' : ''; ?>">
                                    <i class="fas fa-quote-left" style="color: #10b981;"></i> Idioms
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/phrasal_verbs.php"
                                    class="dropdown-link <?php echo $currentPage === 'phrasal_verbs' ? 'active' : ''; ?>">
                                    <i class="fas fa-sign-in-alt" style="color: #10b981;"></i> Phrasal Verbs
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/collocations.php"
                                    class="dropdown-link <?php echo $currentPage === 'collocations' ? 'active' : ''; ?>">
                                    <i class="fas fa-link" style="color: #f59e0b;"></i> Collocations
                                </a>
                                <div style="height: 1px; background: var(--border-light); margin: 5px 0;"></div>
                                <a href="<?php echo BASE_URL; ?>/public/learning_path.php"
                                    class="dropdown-link <?php echo $currentPage === 'learning_path' ? 'active' : ''; ?>">
                                    <i class="fas fa-map-signs" style="color: #6366f1;"></i> Learning Path
                                </a>
                            </div>
                        </div>

                        <!-- Practice Dropdown -->
                        <div class="nav-item-dropdown">
                            <a href="#"
                                class="nav-link <?php echo in_array($currentPage, ['flashcards', 'quiz', 'writing', 'speaking', 'dictation']) ? 'active' : ''; ?>">
                                <i class="fas fa-pills"></i>
                                <span>Practice</span>
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <div class="nav-dropdown">
                                <a href="<?php echo BASE_URL; ?>/public/flashcards.php"
                                    class="dropdown-link <?php echo $currentPage === 'flashcards' ? 'active' : ''; ?>">
                                    <i class="fas fa-clone" style="color: #f43f5e;"></i> Flashcards
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/quiz.php"
                                    class="dropdown-link <?php echo $currentPage === 'quiz' ? 'active' : ''; ?>">
                                    <i class="fas fa-gamepad" style="color: #8b5cf6;"></i> Quiz
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/audio_match.php"
                                    class="dropdown-link <?php echo $currentPage === 'audio_match' ? 'active' : ''; ?>">
                                    <i class="fas fa-ear-listen" style="color: #38bdf8;"></i> Audio Match
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/writing.php"
                                    class="dropdown-link <?php echo $currentPage === 'writing' ? 'active' : ''; ?>">
                                    <i class="fas fa-pen-nib" style="color: #06b6d4;"></i> Writing
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/ai_chat.php"
                                    class="dropdown-link <?php echo $currentPage === 'ai_chat' ? 'active' : ''; ?>">
                                    <i class="fas fa-robot" style="color: #ec4899;"></i> AI Partner
                                </a>

                                <a href="<?php echo BASE_URL; ?>/public/speaking.php"
                                    class="dropdown-link <?php echo $currentPage === 'speaking' ? 'active' : ''; ?>">
                                    <i class="fas fa-microphone" style="color: #f59e0b;"></i> Speaking
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/dictation.php"
                                    class="dropdown-link <?php echo $currentPage === 'dictation' ? 'active' : ''; ?>">
                                    <i class="fas fa-headphones" style="color: #3b82f6;"></i> Dictation
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/simulation.php"
                                    class="dropdown-link <?php echo $currentPage === 'simulation' ? 'active' : ''; ?>">
                                    <i class="fas fa-vial" style="color: #10b981;"></i> Mock Test
                                </a>
                                <div style="height: 1px; background: var(--border-light); margin: 5px 0;"></div>
                                <a href="<?php echo BASE_URL; ?>/public/games.php"
                                    class="dropdown-link <?php echo $currentPage === 'games' ? 'active' : ''; ?>">
                                    <i class="fas fa-gamepad" style="color: #f59e0b;"></i> Educational Games
                                </a>
                            </div>
                        </div>

                        <!-- User Section Dropdown -->
                        <div class="nav-item-dropdown">
                            <a href="#"
                                class="nav-link <?php echo in_array($currentPage, ['favorites', 'progress', 'subscribe']) ? 'active' : ''; ?>">
                                <i class="fas fa-user-circle"></i>
                                <span>My Progress</span>
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <div class="nav-dropdown">
                                <a href="<?php echo BASE_URL; ?>/public/progress.php"
                                    class="dropdown-link <?php echo $currentPage === 'progress' ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-line" style="color: var(--cat-progress);"></i> Progress
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/leaderboard.php"
                                    class="dropdown-link <?php echo $currentPage === 'leaderboard' ? 'active' : ''; ?>">
                                    <i class="fas fa-trophy" style="color: #eab308;"></i> Leaderboard
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/favorites.php"
                                    class="dropdown-link <?php echo $currentPage === 'favorites' ? 'active' : ''; ?>">
                                    <i class="fas fa-heart" style="color: #ef4444;"></i> Favorites
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/subscribe.php"
                                    class="dropdown-link <?php echo $currentPage === 'subscribe' ? 'active' : ''; ?>">
                                    <i class="fas fa-crown" style="color: #a855f7;"></i> Subscribe
                                </a>
                            </div>
                        </div>

                        <a href="<?php echo BASE_URL; ?>/admin/" class="nav-link">
                            <i class="fas fa-user-shield"></i>
                            <span>Admin</span>
                        </a>
                    </nav>

                    <?php
                    // Fetch Gamification Stats
                    require_once __DIR__ . '/../includes/Gamification.php';
                    $userStats = Gamification::getUserStats();
                    ?>

                    <div class="nav-actions" style="display: flex; align-items: center; gap: 1rem; margin-left: auto;">

                        <!-- Gamification Stats -->
                        <div class="gamification-stats" style="display: flex; gap: 1rem; margin-right: 0.5rem;">
                            <div class="stat-item" title="Daily Streak"
                                style="display: flex; align-items: center; gap: 5px; color: var(--text-secondary); font-weight: 600;">
                                <i class="fas fa-fire" style="color: #f97316;"></i>
                                <span><?php echo $userStats['streak_count']; ?></span>
                            </div>
                            <div class="stat-item" title="Total XP"
                                style="display: flex; align-items: center; gap: 5px; color: var(--text-secondary); font-weight: 600;">
                                <i class="fas fa-star" style="color: #eab308;"></i>
                                <span><?php echo number_format($userStats['total_xp']); ?> XP</span>
                            </div>
                        </div>


                        <button id="showQRCode" class="pwa-install-btn" title="Show QR Code"
                            style="background: var(--bg-tertiary); color: var(--text-primary); border: 1px solid var(--border-light);">
                            <i class="fas fa-qrcode"></i>
                        </button>
                        <button id="installApp" class="pwa-install-btn" title="Install App"
                            style="display: none; background: var(--primary-500); color: white;">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="theme-toggle" title="Toggle Dark Mode">
                            <i class="fas fa-moon"></i>
                        </button>
                        <div class="mobile-menu-toggle">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- QR Code Modal -->
        <div class="modal-backdrop" id="qrModalBackdrop"></div>
        <div id="qrModal" class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Bagikan Aplikasi</h3>
                <button class="modal-close"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" style="text-align: center;">
                <p style="margin-bottom: var(--spacing-4);">Scan kode QR ini untuk membuka website di perangkat lain
                    atau menginstalnya.</p>
                <div id="qrcode-container"
                    style="display: inline-block; padding: 20px; background: white; border-radius: var(--radius-lg);">
                </div>
                <div style="margin-top: var(--spacing-4);">
                    <p style="font-size: var(--font-size-sm); color: var(--text-tertiary);">URL:</p>
                    <code id="qr-url-text"
                        style="display: block; padding: 10px; background: var(--bg-tertiary); border-radius: var(--radius-md); font-size: var(--font-size-xs); word-break: break-all; margin-top: 5px;"></code>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary modal-close">Tutup</button>
            </div>
        </div>

        <main class="main-content animate-fade-in">