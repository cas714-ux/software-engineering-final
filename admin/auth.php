<?php
header('Content-Type: application/json');
require_once '../php/config.php';

// ============================================
// CHANGE THESE CREDENTIALS
// ============================================
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'void2025'); // change this to your own password
// ============================================

$action = $_GET['action'] ?? 'login';

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'check') {
    echo json_encode(['logged_in' => isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true]);
    exit;
}

// Login
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (!$username || !$password) {
    echo json_encode(['success' => false, 'error' => 'Please enter username and password']);
    exit;
}

if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user'] = $username;
    echo json_encode(['success' => true]);
} else {
    // Small delay to prevent brute force
    sleep(1);
    echo json_encode(['success' => false, 'error' => 'Invalid username or password']);
}
?>
