<?php
$pageTitle = 'Leaderboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/Gamification.php';

$period = isset($_GET['period']) ? $_GET['period'] : 'all';
$limit = 10;

$leaderboard = Gamification::getLeaderboard($limit, $period);

// Split into Top 3 and Others
$top3 = array_slice($leaderboard, 0, 3);
$others = array_slice($leaderboard, 3);

require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/leaderboard.css?v=<?php echo time(); ?>">

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb">
                <a href="index.php">Home</a>
                <i class="fas fa-chevron-right"></i>
                <span class="breadcrumb-current">Leaderboard</span>
            </div>
            <h1 class="page-title">Hall of Fame</h1>
            <p class="page-subtitle">Para pembelajar terbaik dengan semangat pantang menyerah.</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="leaderboard-container">
        <!-- Period Selector -->
        <div class="period-selector card">
            <a href="?period=all" class="period-btn <?php echo $period === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-globe"></i> Semua Waktu
            </a>
            <a href="?period=month" class="period-btn <?php echo $period === 'month' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Bulan Ini
            </a>
            <a href="?period=week" class="period-btn <?php echo $period === 'week' ? 'active' : ''; ?>">
                <i class="fas fa-bolt"></i> Minggu Ini
            </a>
        </div>

        <?php if (empty($leaderboard)): ?>
            <div class="empty-state card">
                <div class="empty-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <h3>Belum ada data peringkat</h3>
                <p>Mulai belajar sekarang untuk menjadi yang pertama di papan peringkat!</p>
                <a href="vocabulary.php" class="btn btn-primary">Mulai Belajar</a>
            </div>
        <?php else: ?>
            <!-- Podium Section -->
            <div class="podium-section">
                <?php
                // Podium order: 2, 1, 3
                $podiumOrder = [1, 0, 2];
                foreach ($podiumOrder as $index):
                    if (!isset($top3[$index]))
                        continue;
                    $user = $top3[$index];
                    $rank = $index + 1;
                    $xp = $period === 'all' ? $user['total_xp'] : $user['period_xp'];
                    ?>
                    <div class="podium-item rank-<?php echo $rank; ?>">
                        <div class="podium-avatar-wrapper">
                            <div class="podium-avatar">
                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                <div class="podium-badge">
                                    <i class="fas fa-crown"></i>
                                </div>
                            </div>
                        </div>
                        <div class="podium-info">
                            <h3 class="podium-name"><?php echo htmlspecialchars($user['username']); ?></h3>
                            <div class="podium-xp"><?php echo number_format($xp); ?> XP</div>
                            <?php if ($user['streak_count'] > 0): ?>
                                <div class="podium-streak">
                                    <i class="fas fa-fire"></i> <?php echo $user['streak_count']; ?> day streak
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="podium-base">
                            <span class="rank-number"><?php echo $rank; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Table Section -->
            <?php if (!empty($others)): ?>
                <div class="rank-list card">
                    <?php foreach ($others as $i => $user):
                        $rank = $i + 4;
                        $xp = $period === 'all' ? $user['total_xp'] : $user['period_xp'];
                        ?>
                        <div class="rank-item">
                            <div class="rank-position"><?php echo $rank; ?></div>
                            <div class="rank-user">
                                <div class="rank-avatar">
                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                </div>
                                <div class="rank-info">
                                    <h4 class="rank-name"><?php echo htmlspecialchars($user['username']); ?></h4>
                                    <?php if ($user['streak_count'] > 0): ?>
                                        <span class="rank-streak">
                                            <i class="fas fa-fire"></i> <?php echo $user['streak_count']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="rank-xp">
                                <strong><?php echo number_format($xp); ?></strong>
                                <span>XP</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>