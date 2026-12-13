<?php
/**
 * Midtrans Configuration
 * Payment Gateway Integration
 */

// Midtrans Credentials
// IMPORTANT: Ganti dengan kredensial Midtrans Anda yang sebenarnya
define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-YOUR_SERVER_KEY_HERE');
define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-YOUR_CLIENT_KEY_HERE');
define('MIDTRANS_IS_PRODUCTION', false); // Set true untuk production

// Midtrans API URL
define(
    'MIDTRANS_API_URL',
    MIDTRANS_IS_PRODUCTION
    ? 'https://app.midtrans.com/snap/v1/transactions'
    : 'https://app.sandbox.midtrans.com/snap/v1/transactions'
);

// Snap URL
define(
    'MIDTRANS_SNAP_URL',
    MIDTRANS_IS_PRODUCTION
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js'
);

/**
 * Create Midtrans Transaction
 */
function createMidtransTransaction($orderData)
{
    $url = MIDTRANS_API_URL;

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode == 201) {
        return json_decode($response, true);
    }

    return false;
}

/**
 * Generate Order ID
 */
function generateOrderId($prefix = 'SUB')
{
    return $prefix . '-' . date('YmdHis') . '-' . rand(1000, 9999);
}
