<?php
/**
 * Toggle Favorite API
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$response = ['success' => false, 'message' => '', 'is_favorite' => false];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

$vocabId = intval($_POST['vocab_id'] ?? 0);

if (!$vocabId) {
    $response['message'] = 'Invalid vocabulary ID';
    echo json_encode($response);
    exit;
}

try {
    $sessionId = getSessionId();

    // Check if already favorite
    $existing = fetchOne("SELECT id FROM favorites WHERE session_id = ? AND vocab_id = ?", [$sessionId, $vocabId]);

    if ($existing) {
        // Remove from favorites
        query("DELETE FROM favorites WHERE session_id = ? AND vocab_id = ?", [$sessionId, $vocabId]);
        $response['success'] = true;
        $response['message'] = 'Dihapus dari favorit';
        $response['is_favorite'] = false;
    } else {
        // Add to favorites
        query("INSERT INTO favorites (session_id, vocab_id) VALUES (?, ?)", [$sessionId, $vocabId]);
        $response['success'] = true;
        $response['message'] = 'Ditambahkan ke favorit';
        $response['is_favorite'] = true;
    }
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
