<?php
$pageTitle = 'Education Games';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <h1 class="page-title">Educational Games</h1>
            <p class="page-subtitle">Belajar Bahasa Inggris sambil Bermain</p>
        </div>
    </div>
</div>

<div class="container" style="padding-bottom: 80px;">
    <div class="games-grid">
        <!-- Word Scramble -->
        <a href="game_scramble.php" class="card game-card">
            <div class="game-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="fas fa-random"></i>
            </div>
            <div class="game-content">
                <h3>Word Scramble</h3>
                <p>Susun kembali huruf-huruf acak menjadi kata bahasa Inggris yang benar.</p>
                <span class="btn-text">Main Sekarang <i class="fas fa-arrow-right"></i></span>
            </div>
        </a>

        <!-- Spelling Bee -->
        <a href="game_spelling.php" class="card game-card">
            <div class="game-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                <i class="fas fa-spell-check"></i>
            </div>
            <div class="game-content">
                <h3>Spelling Bee</h3>
                <p>Dengarkan pengucapannya dan ketik ejaan yang tepat.</p>
                <span class="btn-text">Main Sekarang <i class="fas fa-arrow-right"></i></span>
            </div>
        </a>

        <!-- Crossword / Teka Teki Silang -->
        <a href="game_crossword.php" class="card game-card">
            <div class="game-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="fas fa-border-all"></i>
            </div>
            <div class="game-content">
                <h3>Crossword Puzzle</h3>
                <p>Isi teka-teki silang berdasarkan petunjuk arti kata.</p>
                <span class="btn-text">Main Sekarang <i class="fas fa-arrow-right"></i></span>
            </div>
        </a>
    </div>
</div>

<style>
    .games-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin-top: 30px;
    }

    .game-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 40px 30px;
        border-radius: 24px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        height: 100%;
        border: 1px solid var(--border-light);
        position: relative;
        overflow: hidden;
    }

    .game-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px -5px rgba(0, 0, 0, 0.1);
        border-color: var(--primary-200);
    }

    [data-theme="dark"] .game-card:hover {
        box-shadow: 0 20px 40px -5px rgba(0, 0, 0, 0.3);
        border-color: var(--primary-800);
    }

    .game-icon {
        width: 80px;
        height: 80px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 2.5rem;
        margin-bottom: 24px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
    }

    .game-card:hover .game-icon {
        transform: scale(1.1) rotate(5deg);
    }

    .game-content h3 {
        font-size: 1.5rem;
        color: var(--text-primary);
        margin-bottom: 12px;
        font-weight: 800;
    }

    .game-content p {
        color: var(--text-secondary);
        font-size: 1rem;
        margin-bottom: 24px;
        line-height: 1.6;
    }

    .btn-text {
        color: var(--primary-600);
        font-weight: 700;
        font-size: 0.95rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .game-card:hover .btn-text {
        text-decoration: underline;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>