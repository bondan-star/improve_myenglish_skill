<?php
/**
 * Midtrans Payment Notification Handler
 * This file receives payment notifications from Midtrans
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/midtrans.php';

// Get notification from Midtrans
$json = file_get_contents('php://input');
$notification = json_decode($json, true);

// Log notification for debugging
error_log("Midtrans Notification: " . $json);

if (!$notification) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid notification']);
    exit;
}

// Extract data
$orderId = $notification['order_id'] ?? '';
$transactionStatus = $notification['transaction_status'] ?? '';
$fraudStatus = $notification['fraud_status'] ?? '';
$paymentType = $notification['payment_type'] ?? '';
$transactionId = $notification['transaction_id'] ?? '';

if (!$orderId) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Order ID missing']);
    exit;
}

// Verify signature (optional but recommended for production)
// $signatureKey = hash('sha512', $orderId . $notification['status_code'] . $notification['gross_amount'] . MIDTRANS_SERVER_KEY);
// if ($signatureKey !== $notification['signature_key']) {
//     http_response_code(403);
//     echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
//     exit;
// }

// Get order from database
$order = fetchOne("SELECT * FROM subscription_orders WHERE order_id = ?", [$orderId]);

if (!$order) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Order not found']);
    exit;
}

// Determine order status based on transaction status
$orderStatus = 'pending';
$paidAt = null;
$expiresAt = null;

if ($transactionStatus == 'capture') {
    if ($fraudStatus == 'accept') {
        $orderStatus = 'success';
        $paidAt = date('Y-m-d H:i:s');
    }
} else if ($transactionStatus == 'settlement') {
    $orderStatus = 'success';
    $paidAt = date('Y-m-d H:i:s');
} else if ($transactionStatus == 'pending') {
    $orderStatus = 'pending';
} else if ($transactionStatus == 'deny' || $transactionStatus == 'cancel' || $transactionStatus == 'expire') {
    $orderStatus = 'failed';
} else if ($transactionStatus == 'refund') {
    $orderStatus = 'failed';
}

// Calculate expiration date
if ($orderStatus === 'success') {
    $packageDurations = [
        'monthly' => 30,
        'yearly' => 365,
        'family' => 30
    ];

    $duration = $packageDurations[$order['package_type']] ?? 30;
    $expiresAt = date('Y-m-d H:i:s', strtotime("+{$duration} days"));
}

// Update order status
try {
    query(
        "UPDATE subscription_orders 
         SET status = ?, payment_type = ?, transaction_id = ?, paid_at = ?, expires_at = ?, updated_at = NOW()
         WHERE order_id = ?",
        [$orderStatus, $paymentType, $transactionId, $paidAt, $expiresAt, $orderId]
    );

    // If payment successful, create/update user subscription
    if ($orderStatus === 'success' && $order['user_id']) {
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime($expiresAt));

        // Check if user already has active subscription
        $existingSub = fetchOne(
            "SELECT * FROM user_subscriptions WHERE user_id = ? AND is_active = 1",
            [$order['user_id']]
        );

        if ($existingSub) {
            // Extend existing subscription
            query(
                "UPDATE user_subscriptions 
                 SET end_date = ?, package_type = ?, order_id = ?, updated_at = NOW()
                 WHERE id = ?",
                [$endDate, $order['package_type'], $orderId, $existingSub['id']]
            );
        } else {
            // Create new subscription
            query(
                "INSERT INTO user_subscriptions (user_id, package_type, start_date, end_date, order_id, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)",
                [$order['user_id'], $order['package_type'], $startDate, $endDate, $orderId]
            );
        }
    }

    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Notification processed']);

} catch (Exception $e) {
    error_log("Error processing notification: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
