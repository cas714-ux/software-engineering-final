<?php
// ============================================
// Database Configuration
// ============================================
define('DB_HOST', 'sql5.freesqldatabase.com');
define('DB_USER', 'sql5824047');       // XAMPP default
define('DB_PASS', 'cmy6fqDKuJ');           // XAMPP default (empty)
define('DB_NAME', 'sql5824047');

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(['error' => 'Database connection failed']));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate cart session ID
if (!isset($_SESSION['cart_session_id'])) {
    $_SESSION['cart_session_id'] = bin2hex(random_bytes(16));
}
?>
