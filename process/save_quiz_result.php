<?php
/**
 * Save Quiz Result API
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

$categoryId = intval($_POST['category_id'] ?? 0);
$mode = $_POST['mode'] ?? '';
$score = intval($_POST['score'] ?? 0);
$total = intval($_POST['total'] ?? 0);
$percentage = floatval($_POST['percentage'] ?? 0);
$timeTaken = intval($_POST['time_taken'] ?? 0);

if (!$categoryId || !$mode || !$total) {
    $response['message'] = 'Invalid quiz data';
    echo json_encode($response);
    exit;
}

// Validate mode
if (!in_array($mode, ['en_to_id', 'id_to_en'])) {
    $response['message'] = 'Invalid quiz mode';
    echo json_encode($response);
    exit;
}

try {
    $sessionId = getSessionId();

    query("INSERT INTO quiz_results (session_id, category_id, mode, score, total, percentage, time_taken) 
           VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$sessionId, $categoryId, $mode, $score, $total, $percentage, $timeTaken]
    );

    $response['success'] = true;
    $response['message'] = 'Quiz result saved successfully.';
    $response['result_id'] = lastInsertId();

    // Gamification: Award XP and update streak
    require_once __DIR__ . '/../config/gamification.php';

    // Get category name
    $category = fetchOne("SELECT name FROM vocab_categories WHERE id = ?", [$categoryId]);
    $categoryName = $category['name'] ?? 'Unknown';

    // Award XP based on performance
    $xpResult = awardQuizXP($sessionId, $score, $total, $categoryName);
    $response['xp'] = $xpResult;

    // Update daily streak
    $streakResult = updateDailyStreak($sessionId);
    $response['streak'] = $streakResult;

    // Check for new achievements
    $newAchievements = checkAchievements($sessionId);
    if (!empty($newAchievements)) {
        $response['new_achievements'] = $newAchievements;
    }

    // Update Challenge (existing system)
    if (file_exists(__DIR__ . '/../includes/Gamification.php')) {
        require_once __DIR__ . '/../includes/Gamification.php';
        $challengeResult = Gamification::updateChallengeProgress('quiz_correct', $score);
        if ($challengeResult) {
            $response['challenge'] = $challengeResult;
        }
    }
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
