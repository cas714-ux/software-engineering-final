<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$db = getDB();
$session_id = $_SESSION['cart_session_id'];

switch ($action) {

    case 'add':
        $product_id = (int)($_POST['product_id'] ?? 0);
        $size = $_POST['size'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 1);

        if (!$product_id || !$size) {
            echo json_encode(['success' => false, 'error' => 'Missing product or size']);
            break;
        }

        // Check stock
        $stmt = $db->prepare("SELECT stock FROM product_sizes WHERE product_id=? AND size=?");
        $stmt->bind_param('is', $product_id, $size);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row || $row['stock'] < $quantity) {
            echo json_encode(['success' => false, 'error' => 'Not enough stock']);
            break;
        }

        // Upsert cart item
        $stmt = $db->prepare("
            INSERT INTO cart_sessions (session_id, product_id, size, quantity)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + ?
        ");
        $stmt->bind_param('sisii', $session_id, $product_id, $size, $quantity, $quantity);
        $stmt->execute();

        echo json_encode(['success' => true, 'cart_count' => getCartCount($db, $session_id)]);
        break;

    case 'remove':
        $product_id = (int)($_POST['product_id'] ?? 0);
        $size = $_POST['size'] ?? '';
        $stmt = $db->prepare("DELETE FROM cart_sessions WHERE session_id=? AND product_id=? AND size=?");
        $stmt->bind_param('sis', $session_id, $product_id, $size);
        $stmt->execute();
        echo json_encode(['success' => true, 'cart' => getCart($db, $session_id)]);
        break;

    case 'update':
        $product_id = (int)($_POST['product_id'] ?? 0);
        $size = $_POST['size'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 1);
        if ($quantity <= 0) {
            $stmt = $db->prepare("DELETE FROM cart_sessions WHERE session_id=? AND product_id=? AND size=?");
            $stmt->bind_param('sis', $session_id, $product_id, $size);
        } else {
            $stmt = $db->prepare("UPDATE cart_sessions SET quantity=? WHERE session_id=? AND product_id=? AND size=?");
            $stmt->bind_param('isis', $quantity, $session_id, $product_id, $size);
        }
        $stmt->execute();
        echo json_encode(['success' => true, 'cart' => getCart($db, $session_id)]);
        break;

    case 'get':
        echo json_encode(['success' => true, 'cart' => getCart($db, $session_id), 'count' => getCartCount($db, $session_id)]);
        break;

    default:
        echo json_encode(['error' => 'Unknown action']);
}

function getCartCount($db, $session_id) {
    $stmt = $db->prepare("SELECT COALESCE(SUM(quantity),0) as cnt FROM cart_sessions WHERE session_id=?");
    $stmt->bind_param('s', $session_id);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_assoc()['cnt'];
}

function getCart($db, $session_id) {
    $stmt = $db->prepare("
        SELECT cs.product_id, cs.size, cs.quantity,
               p.name, p.price, p.image_url
        FROM cart_sessions cs
        JOIN products p ON p.id = cs.product_id
        WHERE cs.session_id = ?
    ");
    $stmt->bind_param('s', $session_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $subtotal = 0;
    foreach ($rows as &$r) {
        $r['line_total'] = (float)$r['price'] * $r['quantity'];
        $subtotal += $r['line_total'];
    }
    return ['items' => $rows, 'subtotal' => round($subtotal, 2)];
}
?>
