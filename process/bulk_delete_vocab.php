<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);
$action = $data['action'] ?? '';

if ($action === 'delete_selected') {
    $ids = $data['ids'] ?? [];
    if (empty($ids)) {
        echo json_encode(['success' => false, 'message' => 'No items selected']);
        exit;
    }

    // Sanitize IDs
    $ids = array_map('intval', $ids);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $sql = "DELETE FROM vocabularies WHERE id IN ($placeholders)";

    try {
        query($sql, $ids);
        echo json_encode(['success' => true, 'message' => 'Selected items deleted successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }

} elseif ($action === 'delete_all_category') {
    $categoryId = $data['category_id'] ?? null;

    if (!$categoryId) {
        echo json_encode(['success' => false, 'message' => 'Category ID required']);
        exit;
    }

    try {
        query("DELETE FROM vocabularies WHERE category_id = ?", [$categoryId]);
        echo json_encode(['success' => true, 'message' => 'All vocabularies in category deleted']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
