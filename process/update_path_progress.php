<?php
/**
 * API to update learning path progress
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$moduleId = intval($input['module_id'] ?? 0);
$completed = $input['completed'] ?? false;
$sessionId = getSessionId();

if (!$moduleId) {
    echo json_encode(['success' => false, 'message' => 'Invalid module ID']);
    exit;
}

try {
    // Check if progress exists
    $exists = fetchOne("SELECT id FROM user_path_progress WHERE session_id = ? AND module_id = ?", [$sessionId, $moduleId]);

    if ($exists) {
        if ($completed) {
            query("UPDATE user_path_progress SET is_completed = 1 WHERE id = ?", [$exists['id']]);
        }
    } else {
        query(
            "INSERT INTO user_path_progress (session_id, module_id, is_completed) VALUES (?, ?, ?)",
            [$sessionId, $moduleId, $completed ? 1 : 0]
        );

        // Award XP only for first time interaction/completion handled here if needed
        // Ideally XP is handled in central gamification logic
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
