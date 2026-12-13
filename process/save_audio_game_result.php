<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/Gamification.php';

header('Content-Type: application/json');

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input data');
    }

    $categoryId = $input['category_id'] ?? null;
    $mode = $input['mode'] ?? null;
    $score = $input['score'] ?? 0;
    $total = $input['total'] ?? 0;
    $percentage = $input['percentage'] ?? 0;
    $timeTaken = $input['time_taken'] ?? 0;

    if (!$categoryId || !$mode) {
        throw new Exception('Missing required fields');
    }

    // Validate mode
    if (!in_array($mode, ['en_to_id', 'id_to_en'])) {
        throw new Exception('Invalid mode');
    }

    $sessionId = getSessionId();

    // Save to database
    $sql = "INSERT INTO audio_game_results 
            (session_id, category_id, mode, score, total, percentage, time_taken) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    query($sql, [
        $sessionId,
        $categoryId,
        $mode,
        $score,
        $total,
        $percentage,
        $timeTaken
    ]);

    // Award XP using Gamification system
    $xpEarned = $score * 10; // 10 XP per correct answer

    if ($xpEarned > 0) {
        Gamification::addXP('quiz', $xpEarned);
    }

    // Update daily challenge if exists
    try {
        $today = date('Y-m-d');
        $challenge = fetchOne(
            "SELECT * FROM user_daily_challenges 
             WHERE session_id = ? 
             AND challenge_date = ? 
             AND challenge_type = 'quiz_correct' 
             AND is_completed = 0",
            [$sessionId, $today]
        );

        if ($challenge) {
            $newCount = $challenge['current_count'] + $score;
            $isCompleted = $newCount >= $challenge['target_count'] ? 1 : 0;

            query(
                "UPDATE user_daily_challenges 
                 SET current_count = ?, is_completed = ? 
                 WHERE id = ?",
                [$newCount, $isCompleted, $challenge['id']]
            );

            // Award challenge XP if completed
            if ($isCompleted && !$challenge['is_completed']) {
                Gamification::addXP('challenge_complete', $challenge['reward_xp']);
            }
        }
    } catch (Exception $e) {
        // Ignore challenge update errors
        error_log("Challenge update error: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Results saved successfully',
        'xp_earned' => $xpEarned
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
