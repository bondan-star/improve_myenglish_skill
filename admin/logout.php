<?php
/**
 * Admin Logout
 */

require_once __DIR__ . '/../config/session.php';

// Clear admin session
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);

setFlash('success', 'Anda telah logout');
header('Location: login.php');
exit;
