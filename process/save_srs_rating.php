<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/SRS.php';
require_once __DIR__ . '/../includes/Gamification.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$vocabId = isset($_POST['vocab_id']) ? (int) $_POST['vocab_id'] : 0;
$rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;

if (!$vocabId) {
    echo json_encode(['success' => false, 'message' => 'Invalid vocabulary ID']);
    exit;
}

try {
    // Save SRS Progress
    $result = SRS::updateProgress($vocabId, $rating);

    // XP Calculation
    $xpGained = 0;
    if ($rating >= 1) {
        // Base XP for review
        $xp = 2; // Hard
        if ($rating == 2)
            $xp = 3; // Good
        if ($rating == 3)
            $xp = 5; // Easy

        $xpGained = Gamification::addXP('flashcard_review', $xp);

        // Check Daily Challenge
        $challengeResult = null;
        $vocab = fetchOne("SELECT category_id FROM vocabularies WHERE id = ?", [$vocabId]);
        if ($vocab) {
            $challengeResult = Gamification::updateChallengeProgress('vocab_review', 1, ['category_id' => $vocab['category_id']]);
        }
    }

    echo json_encode([
        'success' => true,
        'next_review' => $result['next_review'],
        'interval_days' => $result['interval'],
        'xp_gained' => $xpGained,
        'challenge' => $challengeResult ?? null
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
