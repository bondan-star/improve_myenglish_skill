<?php
/**
 * Log Activity API
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/Gamification.php';

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? '';
$points = intval($input['points'] ?? 0);

if (empty($type)) {
    echo json_encode(['success' => false, 'message' => 'Invalid activity type']);
    exit;
}

$success = Gamification::logActivity($type, $points);
$challengeResult = Gamification::updateChallengeProgress($type, 1);

echo json_encode(['success' => $success, 'xp_earned' => $points, 'challenge' => $challengeResult]);
