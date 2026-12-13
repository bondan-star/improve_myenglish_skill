<?php
/**
 * Session Configuration
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate unique session ID for guests
function getSessionId()
{
    if (!isset($_SESSION['guest_id'])) {
        $_SESSION['guest_id'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['guest_id'];
}

// Check if user is logged in as admin
function isAdmin()
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Get admin ID
function getAdminId()
{
    return $_SESSION['admin_id'] ?? null;
}

// Get admin username
function getAdminUsername()
{
    return $_SESSION['admin_username'] ?? 'Admin';
}

// Redirect if not admin
function requireAdmin()
{
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

// Flash messages
function setFlash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

function getFlash($type)
{
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

function hasFlash($type)
{
    return isset($_SESSION['flash'][$type]);
}
?>