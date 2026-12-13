<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$packageType = $_POST['package'] ?? '';
$paymentMethod = $_POST['payment_method'] ?? '';
$userId = $_SESSION['user_id'] ?? null;
$sessionId = getSessionId();

// Verify payment method
if (!in_array($paymentMethod, ['dana', 'ovo', 'gopay'])) {
    echo json_encode(['success' => false, 'message' => 'Metode pembayaran tidak valid']);
    exit;
}

// Package pricing
$packages = [
    'monthly' => [
        'name' => 'Paket Bulanan',
        'price' => 49000
    ],
    'yearly' => [
        'name' => 'Paket Tahunan',
        'price' => 399000
    ],
    'family' => [
        'name' => 'Paket Keluarga',
        'price' => 89000
    ]
];

if (!isset($packages[$packageType])) {
    echo json_encode(['success' => false, 'message' => 'Paket tidak valid']);
    exit;
}

$package = $packages[$packageType];
$amount = $package['price'];
$orderId = 'SUB-' . date('YmdHis') . '-' . rand(1000, 9999);

// Create order in database
try {
    // Check if table exists, create if not (fail-safe)
    $checkTable = fetchOne("SHOW TABLES LIKE 'subscription_orders'");
    if (!$checkTable) {
        // Fallback: This should ideally be handled by database setup script
        // But we add it here just in case to prevent errors
        $sql = "CREATE TABLE IF NOT EXISTS subscription_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(100) UNIQUE NOT NULL,
            user_id INT NULL,
            session_id VARCHAR(255) NULL,
            package_type ENUM('monthly', 'yearly', 'family') NOT NULL,
            amount INT NOT NULL,
            status ENUM('pending', 'success', 'failed', 'expired') DEFAULT 'pending',
            payment_type VARCHAR(50) NULL,
            transaction_id VARCHAR(255) NULL,
            paid_at DATETIME NULL,
            expires_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        query($sql);
    }

    query(
        "INSERT INTO subscription_orders 
        (order_id, user_id, session_id, package_type, amount, status, payment_type, created_at) 
        VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())",
        [$orderId, $userId, $sessionId, $packageType, $amount, $paymentMethod]
    );

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'message' => 'Order created successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
