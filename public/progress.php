<?php
$pageTitle = 'Progress';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$sessionId = getSessionId();

// 1. Get quiz stats
$statsRes = fetchOne("SELECT 
                    COUNT(*) as total_quizzes,
                    AVG(percentage) as avg_score,
                    MAX(percentage) as best_score,
                    SUM(total) as total_questions
                   FROM quiz_results 
                   WHERE session_id = ?", [$sessionId]);
$stats = $statsRes ?: ['total_quizzes' => 0, 'avg_score' => 0, 'best_score' => 0, 'total_questions' => 0];

// 2. Get Recent Results
// 2. Get Recent Results (Expanded to include other activities if logged in Log Activity)
$recentResults = fetchAll("SELECT qr.id, qr.score, qr.total, qr.percentage, qr.quiz_date as date, 'quiz' as type, 
                           COALESCE(c.name, 'General Quiz') as title, 
                           COALESCE(c.color, '#6366f1') as color 
                           FROM quiz_results qr 
                           LEFT JOIN vocab_categories c ON qr.category_id = c.id 
                           WHERE qr.session_id = ? 
                           UNION ALL
                           SELECT id, xp_earned as score, 0 as total, 100 as percentage, created_at as date, activity_type as type, 
                           description as title, '#8b5cf6' as color
                           FROM xp_transactions 
                           WHERE session_id = ? AND activity_type != 'quiz'
                           ORDER BY date DESC 
                           LIMIT 15", [$sessionId, $sessionId]) ?: [];

// 3. Get Chart Data
$range = $_GET['range'] ?? 'all';
$dateCondition = "";
$rangeLabel = "Semua Waktu";

switch ($range) {
    case 'today':
        $dateCondition = "AND qr.quiz_date >= CURDATE()";
        $rangeLabel = "Hari Ini";
        break;
    case 'week':
        $dateCondition = "AND qr.quiz_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $rangeLabel = "7 Hari Terakhir";
        break;
    case 'month':
        $dateCondition = "AND qr.quiz_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $rangeLabel = "30 Hari Terakhir";
        break;
}

$chartData = fetchAll("SELECT c.name as label, c.color, 
                        COALESCE(AVG(qr.percentage), 0) as value,
                        COUNT(qr.id) as quiz_count
                       FROM vocab_categories c 
                       LEFT JOIN quiz_results qr ON c.id = qr.category_id 
                            AND qr.session_id = ? $dateCondition
                       WHERE c.is_active = 1
                       GROUP BY c.id 
                       ORDER BY c.name ASC", [$sessionId]) ?: [];

// 4. Get Favorites
$favoritesRes = fetchOne("SELECT COUNT(*) as count FROM favorites WHERE session_id = ?", [$sessionId]);
$favoritesCount = $favoritesRes['count'] ?? 0;

// 5. Get Gamification Data
require_once __DIR__ . '/../config/gamification.php';
$userProgress = getUserProgress($sessionId);
$xpProgress = getXPProgress($sessionId);
$recentXP = getRecentXPTransactions($sessionId, 5);
$userAchievements = getUserAchievements($sessionId);

// 6. Get Comprehensive Activity Stats
$activityStats = fetchOne("SELECT 
    (SELECT COUNT(*) FROM xp_transactions WHERE session_id = ? AND activity_type = 'speaking') as speaking_count,
    (SELECT COUNT(*) FROM xp_transactions WHERE session_id = ? AND activity_type = 'flashcard') as flashcard_count,
    (SELECT COUNT(*) FROM xp_transactions WHERE session_id = ? AND activity_type = 'writing') as writing_count,
    (SELECT COUNT(*) FROM xp_transactions WHERE session_id = ? AND activity_type = 'reading') as reading_count
    ", [$sessionId, $sessionId, $sessionId, $sessionId]);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Progress</span>
            </nav>
            <h1 class="page-title">Progress Belajar</h1>
            <p class="page-subtitle">Pantau perkembangan belajar Anda</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="stats-grid">
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #6366f1, #4f46e5);"><i
                    class="fas fa-gamepad"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_quizzes'] ?? 0); ?></h3>
                <p>Total Quiz</p>
            </div>
        </div>
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #22c55e, #16a34a);"><i
                    class="fas fa-percentage"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['avg_score'] ?? 0, 1); ?>%</h3>
                <p>Rata-rata Skor</p>
            </div>
        </div>
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);"><i
                    class="fas fa-trophy"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['best_score'] ?? 0, 1); ?>%</h3>
                <p>Skor Tertinggi</p>
            </div>
        </div>
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #ec4899, #db2777);"><i
                    class="fas fa-heart"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($favoritesCount); ?></h3>
                <p>Favorites</p>
            </div>
        </div>

        <!-- New Activity Stat Cards -->
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f97316, #ea580c);"><i
                    class="fas fa-microphone"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($activityStats['speaking_count'] ?? 0); ?></h3>
                <p>Speaking</p>
            </div>
        </div>
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);"><i
                    class="fas fa-clone"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($activityStats['flashcard_count'] ?? 0); ?></h3>
                <p>Flashcards</p>
            </div>
        </div>
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #06b6d4, #0891b2);"><i
                    class="fas fa-pen-nib"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($activityStats['writing_count'] ?? 0); ?></h3>
                <p>Writing</p>
            </div>
        </div>
        <div class="card stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);"><i
                    class="fas fa-book-open"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($activityStats['reading_count'] ?? 0); ?></h3>
                <p>Reading</p>
            </div>
        </div>

        <!-- XP & Level Card -->
        <div class="card stat-card" style="position: relative; overflow: hidden;">
            <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);"><i
                    class="fas fa-star"></i></div>
            <div class="stat-info">
                <h3>Level <?php echo $xpProgress['current_level']; ?></h3>
                <p><?php echo number_format($xpProgress['total_xp']); ?> XP</p>
                <div
                    style="margin-top: 8px; background: rgba(139, 92, 246, 0.1); height: 6px; border-radius: 10px; overflow: hidden;">
                    <div
                        style="height: 100%; width: <?php echo $xpProgress['progress_percentage']; ?>%; background: linear-gradient(90deg, #8b5cf6, #a78bfa); transition: width 0.5s;">
                    </div>
                </div>
                <small style="font-size: 0.7rem; color: var(--text-tertiary); margin-top: 4px; display: block;">
                    <?php echo number_format($xpProgress['xp_in_level']); ?> /
                    <?php echo number_format($xpProgress['xp_for_next_level']); ?> XP
                </small>
            </div>
        </div>

        <!-- Daily Streak Card -->
        <div class="card stat-card" style="position: relative; overflow: hidden;">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f97316, #ea580c);">
                <i class="fas fa-fire" style="animation: flicker 1.5s infinite;"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $userProgress['current_streak']; ?> Hari</h3>
                <p>Streak Saat Ini</p>
                <?php if ($userProgress['longest_streak'] > 0): ?>
                    <small style="font-size: 0.7rem; color: var(--text-tertiary); margin-top: 4px; display: block;">
                        🏆 Terbaik: <?php echo $userProgress['longest_streak']; ?> hari
                    </small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- XP Progress & Achievements Section -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: var(--spacing-6); margin-top: var(--spacing-6);">
        <!-- Recent XP Transactions -->
        <div class="card" style="padding: 25px; border: 1px solid var(--border-light); border-radius: 16px;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <i class="fas fa-bolt" style="color: var(--warning-500); font-size: 1.2rem;"></i>
                <h3 style="margin: 0; font-weight: 800; color: var(--text-primary);">Aktivitas XP Terbaru</h3>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php if (empty($recentXP)): ?>
                    <p style="text-align: center; color: var(--text-tertiary); padding: 20px;">Belum ada aktivitas</p>
                <?php else:
                    foreach ($recentXP as $xp): ?>
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: var(--bg-tertiary); border-radius: 10px;">
                            <div>
                                <div style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;">
                                    <?php echo htmlspecialchars($xp['description'] ?: ucfirst($xp['activity_type'])); ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-tertiary); margin-top: 2px;">
                                    <?php echo date('d M Y, H:i', strtotime($xp['created_at'])); ?>
                                </div>
                            </div>
                            <div style="font-weight: 800; color: var(--success-500); font-size: 1.1rem;">
                                +<?php echo $xp['xp_earned']; ?> XP
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Achievements -->
        <div class="card" style="padding: 25px; border: 1px solid var(--border-light); border-radius: 16px;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <i class="fas fa-trophy" style="color: var(--warning-500); font-size: 1.2rem;"></i>
                <h3 style="margin: 0; font-weight: 800; color: var(--text-primary);">Pencapaian</h3>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; max-height: 300px; overflow-y: auto;">
                <?php if (empty($userAchievements)): ?>
                    <p style="text-align: center; color: var(--text-tertiary); padding: 20px; font-size: 0.85rem;">
                        Selesaikan quiz untuk mendapatkan pencapaian!
                    </p>
                <?php else:
                    foreach ($userAchievements as $achievement): ?>
                        <div
                            style="display: flex; align-items: center; gap: 12px; padding: 10px; background: var(--bg-tertiary); border-radius: 10px;">
                            <div
                                style="width: 40px; height: 40px; background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                                <i class="<?php echo $achievement['icon']; ?>"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="font-weight: 700; font-size: 0.85rem; color: var(--text-primary);">
                                    <?php echo htmlspecialchars($achievement['name']); ?>
                                </div>
                                <div style="font-size: 0.7rem; color: var(--text-tertiary);">
                                    <?php echo date('d M Y', strtotime($achievement['earned_at'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <div class="analysis-section"
        style="margin-top: var(--spacing-8); display: grid; grid-template-columns: 1.2fr 0.8fr; gap: var(--spacing-6);">
        <div class="card analysis-card"
            style="padding: 30px; position: relative; background: var(--bg-card); border: 1px solid var(--border-light); border-radius: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                <div>
                    <h3 style="margin:0; font-weight: 800; color: var(--text-primary);">Analisis Kemampuan</h3>
                    <p style="margin:5px 0 0 0; font-size: 0.85rem; color: var(--text-tertiary);">Visualisasi kekuatan
                        per kategori</p>
                </div>
                <div
                    style="display: flex; background: var(--bg-tertiary); padding: 4px; border-radius: 12px; gap: 4px;">
                    <?php foreach (['all' => 'Semua', 'week' => '7 Hari', 'month' => '30 Hari'] as $k => $v): ?>
                        <a href="?range=<?php echo $k; ?>"
                            style="padding: 6px 12px; font-size: 0.75rem; font-weight: 700; border-radius: 8px; text-decoration: none; <?php echo ($range === $k) ? 'background: var(--primary-600); color: white;' : 'color: var(--text-tertiary);'; ?>"><?php echo $v; ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div style="height: 320px; position: relative;">
                <canvas id="categoryRadarChart"></canvas>
            </div>
        </div>

        <div class="card"
            style="padding: 30px; border: 1px solid var(--border-light); border-radius: 16px; background: var(--bg-card);">
            <h3 style="margin: 0 0 20px 0; font-weight: 800; color: var(--text-primary);">Detail Performa</h3>
            <div style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <?php
                    $top = $chartData;
                    usort($top, function ($a, $b) {
                        return (float) $b['value'] <=> (float) $a['value'];
                    });
                    foreach ($top as $item):
                        $v = (float) $item['value'];
                        $c = $item['color'] ?: '#6366f1';
                        ?>
                        <div>
                            <div
                                style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 5px;">
                                <span style="font-weight: 700;"><?php echo htmlspecialchars($item['label']); ?></span>
                                <span style="font-weight: 800; color: <?php echo $c; ?>;"><?php echo round($v); ?>%</span>
                            </div>
                            <div
                                style="height: 6px; background: var(--bg-tertiary); border-radius: 10px; overflow: hidden;">
                                <div
                                    style="height: 100%; width: <?php echo $v; ?>%; background: <?php echo $c; ?>; border-radius: 10px;">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card"
        style="margin-top: var(--spacing-8); border: 1px solid var(--border-light); border-radius: 16px; overflow: hidden; background: var(--bg-card);">
        <div
            style="padding: 20px 30px; border-bottom: 1px solid var(--border-light); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-history" style="color: var(--primary-500);"></i>
            <h3 style="margin: 0; font-weight: 800; color: var(--text-primary);">Aktivitas Terbaru</h3>
        </div>
        <div style="width: 100%; overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse;">
                <thead style="background: var(--bg-tertiary);">
                    <tr>
                        <th
                            style="padding: 15px 30px; text-align: left; font-size: 0.8rem; color: var(--text-tertiary);">
                            TANGGAL</th>
                        <th
                            style="padding: 15px 30px; text-align: left; font-size: 0.8rem; color: var(--text-tertiary);">
                            KATEGORI</th>
                        <th
                            style="padding: 15px 30px; text-align: center; font-size: 0.8rem; color: var(--text-tertiary);">
                            SKOR</th>
                        <th
                            style="padding: 15px 30px; text-align: right; font-size: 0.8rem; color: var(--text-tertiary);">
                            PERFORMA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentResults)): ?>
                        <tr>
                            <td colspan="4" style="padding: 40px; text-align: center; color: var(--text-tertiary);">Belum
                                ada riwayat kuis</td>
                        </tr>
                    <?php else:
                        foreach ($recentResults as $r):
                            $pc = $r['percentage'];
                            // Better color logic
                            $clr = $pc >= 80 ? 'var(--success-500)' : ($pc >= 60 ? 'var(--warning-500)' : 'var(--error-500)');
                            if ($r['type'] !== 'quiz')
                                $clr = 'var(--primary-500)';

                            $displayScore = ($r['type'] === 'quiz') ? "{$r['score']}/{$r['total']}" : "+{$r['score']} XP";
                            $displayPerf = ($r['type'] === 'quiz') ? number_format($pc, 0) . "%" : ucfirst($r['type']);
                            ?>
                            <tr style="border-bottom: 1px solid var(--border-light);">
                                <td style="padding: 15px 30px; font-size: 0.9rem;">
                                    <?php echo date('d M Y, H:i', strtotime($r['date'])); ?>
                                </td>
                                <td style="padding: 15px 30px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div
                                            style="width: 8px; height: 8px; border-radius: 50%; background: <?php echo $r['color']; ?>;">
                                        </div><span
                                            style="font-weight: 600;"><?php echo htmlspecialchars($r['title']); ?></span>
                                    </div>
                                </td>
                                <td style="padding: 15px 30px; text-align: center; font-weight: 700;">
                                    <?php echo $displayScore; ?>
                                </td>
                                <td style="padding: 15px 30px; text-align: right;">
                                    <div style="font-weight: 800; color: <?php echo $clr; ?>;">
                                        <?php echo $displayPerf; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('categoryRadarChart');
        if (!ctx) return;
        const cData = <?php echo json_encode($chartData) ?: '[]'; ?>;
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const gridColor = isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.05)';

        new Chart(ctx, {
            type: 'radar',
            data: {
                labels: cData.map(i => i.label),
                datasets: [{
                    data: cData.map(i => parseFloat(i.value) || 0),
                    backgroundColor: 'rgba(99, 102, 241, 0.2)',
                    borderColor: '#6366f1',
                    borderWidth: 2,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { r: { suggestedMin: 0, suggestedMax: 100, ticks: { display: false }, grid: { color: gridColor }, angleLines: { color: gridColor } } },
                plugins: { legend: { display: false } }
            }
        });

        // Handle Theme Change - Update chart colors dynamically without reload
        const updateChartTheme = () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const gridColor = isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.05)';
            const textColor = isDark ? '#94a3b8' : '#64748b';

            if (window.radarChart) {
                window.radarChart.options.scales.r.grid.color = gridColor;
                window.radarChart.options.scales.r.angleLines.color = gridColor;
                window.radarChart.options.scales.r.pointLabels.color = textColor;
                window.radarChart.update('none'); // Update without animation
            }
        };

        // Store chart instance globally for theme updates
        window.radarChart = new Chart(ctx, {
            type: 'radar',
            data: {
                labels: cData.map(i => i.label),
                datasets: [{
                    data: cData.map(i => parseFloat(i.value) || 0),
                    backgroundColor: 'rgba(99, 102, 241, 0.2)',
                    borderColor: '#6366f1',
                    borderWidth: 2,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { r: { suggestedMin: 0, suggestedMax: 100, ticks: { display: false }, grid: { color: gridColor }, angleLines: { color: gridColor }, pointLabels: { color: isDark ? '#94a3b8' : '#64748b' } } },
                plugins: { legend: { display: false } }
            }
        });

        // Observe theme changes and update chart
        const obs = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.attributeName === 'data-theme') {
                    updateChartTheme();
                }
            });
        });
        obs.observe(document.documentElement, { attributes: true });
    });
</script>

<style>
    @media (max-width: 992px) {
        .analysis-section {
            grid-template-columns: 1fr !important;
        }
    }

    div[style*="overflow-x: auto"]::-webkit-scrollbar {
        height: 6px;
    }

    div[style*="overflow-x: auto"]::-webkit-scrollbar-thumb {
        background: var(--border-light);
        border-radius: 10px;
    }

    div[style*="overflow-y: auto"]::-webkit-scrollbar {
        width: 6px;
    }

    div[style*="overflow-y: auto"]::-webkit-scrollbar-track {
        background: var(--bg-tertiary);
        border-radius: 10px;
    }

    div[style*="overflow-y: auto"]::-webkit-scrollbar-thumb {
        background: var(--border-medium);
        border-radius: 10px;
    }

    div[style*="overflow-y: auto"]::-webkit-scrollbar-thumb:hover {
        background: var(--primary-400);
    }

    /* Fire flicker animation */
    @keyframes flicker {

        0%,
        100% {
            opacity: 1;
            transform: scale(1);
        }

        50% {
            opacity: 0.8;
            transform: scale(1.1);
        }
    }

    /* Responsive gamification sections */
    @media (max-width: 768px) {
        div[style*="grid-template-columns: 2fr 1fr"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>