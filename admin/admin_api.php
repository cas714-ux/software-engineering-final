<?php
header('Content-Type: application/json');
require_once '../php/config.php';

// Block access if not logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$db = getDB();
$action = $_GET['action'] ?? 'get';

if ($action === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status   = $_POST['status'] ?? '';
    $allowed  = ['pending','processing','shipped','delivered','cancelled'];
    if ($order_id && in_array($status, $allowed)) {
        $stmt = $db->prepare("UPDATE orders SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $order_id);
        $stmt->execute();
    }
    echo json_encode(['success' => true]); exit;
}

// Stats
$stats = [];
$row = $db->query("SELECT COUNT(*) as total, COALESCE(SUM(total),0) as revenue FROM orders")->fetch_assoc();
$stats['total_orders'] = (int)$row['total'];
$stats['revenue']      = (float)$row['revenue'];
$stats['pending']      = (int)$db->query("SELECT COUNT(*) as c FROM orders WHERE status='pending'")->fetch_assoc()['c'];
$stats['units_sold']   = (int)$db->query("SELECT COALESCE(SUM(quantity),0) as c FROM order_items")->fetch_assoc()['c'];

// Inventory
$inventory = $db->query("
    SELECT size, stock FROM product_sizes WHERE product_id=1
    ORDER BY FIELD(size,'XS','S','M','L','XL','XXL')
")->fetch_all(MYSQLI_ASSOC);

// Orders with customer info and items summary
$orders = $db->query("
    SELECT o.id, o.status, o.total, o.created_at,
           c.first_name, c.last_name, c.email,
           GROUP_CONCAT(oi.quantity,'× ',oi.size SEPARATOR ', ') as items
    FROM orders o
    JOIN customers c ON c.id = o.customer_id
    JOIN order_items oi ON oi.order_id = o.id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);

echo json_encode(['stats' => $stats, 'inventory' => $inventory, 'orders' => $orders]);
?>
