<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$packageType = $_POST['package'] ?? '';
$userId = $_SESSION['user_id'] ?? null;
$sessionId = getSessionId();

// Package pricing
$packages = [
    'monthly' => [
        'name' => 'Paket Bulanan',
        'price' => 49000,
        'duration' => 30
    ],
    'yearly' => [
        'name' => 'Paket Tahunan',
        'price' => 399000,
        'duration' => 365
    ],
    'family' => [
        'name' => 'Paket Keluarga',
        'price' => 89000,
        'duration' => 30
    ]
];

if (!isset($packages[$packageType])) {
    echo json_encode(['success' => false, 'message' => 'Invalid package']);
    exit;
}

$package = $packages[$packageType];
$orderId = generateOrderId('SUB');

// Get user info
$userName = 'Guest User';
$userEmail = 'guest@example.com';
$userPhone = '08123456789';

if ($userId) {
    $user = fetchOne("SELECT username, email FROM users WHERE id = ?", [$userId]);
    if ($user) {
        $userName = $user['username'];
        $userEmail = $user['email'];
    }
}

// Prepare Midtrans transaction data
$transactionData = [
    'transaction_details' => [
        'order_id' => $orderId,
        'gross_amount' => $package['price']
    ],
    'item_details' => [
        [
            'id' => $packageType,
            'price' => $package['price'],
            'quantity' => 1,
            'name' => $package['name']
        ]
    ],
    'customer_details' => [
        'first_name' => $userName,
        'email' => $userEmail,
        'phone' => $userPhone
    ],
    'enabled_payments' => [
        'credit_card',
        'bca_va',
        'bni_va',
        'bri_va',
        'permata_va',
        'other_va',
        'gopay',
        'shopeepay',
        'qris'
    ],
    'callbacks' => [
        'finish' => BASE_URL . '/public/payment_success.php?order_id=' . $orderId
    ]
];

// Create transaction in Midtrans
$snapResponse = createMidtransTransaction($transactionData);

if ($snapResponse && isset($snapResponse['token'])) {
    // Save order to database
    try {
        query(
            "INSERT INTO subscription_orders (order_id, user_id, session_id, package_type, amount, status, created_at) 
             VALUES (?, ?, ?, ?, ?, 'pending', NOW())",
            [$orderId, $userId, $sessionId, $packageType, $package['price']]
        );

        echo json_encode([
            'success' => true,
            'snap_token' => $snapResponse['token'],
            'order_id' => $orderId
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save order: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create payment transaction'
    ]);
}
