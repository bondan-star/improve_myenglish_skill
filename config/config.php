<?php
// Base URL Configuration
$scriptPath = dirname($_SERVER['SCRIPT_NAME']);

if (!defined('BASE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];

    if ($host === 'localhost' || $host === '127.0.0.1') {
        define('BASE_URL', '/improve_myenglish_skill');
    } else {
        define('BASE_URL', '');
    }
}

// AI Configuration
define('GEMINI_API_KEY', 'AIzaSyCB2L4KUQ0k9UyvHMztf_ka7bewP1xARSY');
?>