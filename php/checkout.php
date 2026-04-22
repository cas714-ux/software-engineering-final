<?php
header('Content-Type: application/json');
require_once 'config.php';

$db = getDB();
$session_id = $_SESSION['cart_session_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'POST required']); exit;
}

// Collect & sanitize inputs
$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name']  ?? '');
$email      = trim($_POST['email']      ?? '');
$phone      = trim($_POST['phone']      ?? '');
$address    = trim($_POST['address']    ?? '');
$city       = trim($_POST['city']       ?? '');
$state      = trim($_POST['state']      ?? '');
$zip        = trim($_POST['zip']        ?? '');
$country    = trim($_POST['country']    ?? 'US');

if (!$first_name || !$last_name || !$email || !$address || !$city || !$zip) {
    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email address.']); exit;
}

// Load cart
$stmt = $db->prepare("
    SELECT cs.product_id, cs.size, cs.quantity, p.price, p.name
    FROM cart_sessions cs JOIN products p ON p.id=cs.product_id
    WHERE cs.session_id=?
");
$stmt->bind_param('s', $session_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($items)) {
    echo json_encode(['success' => false, 'error' => 'Your cart is empty.']); exit;
}

// Validate stock & compute totals
$subtotal = 0;
foreach ($items as $item) {
    $s = $db->prepare("SELECT stock FROM product_sizes WHERE product_id=? AND size=?");
    $s->bind_param('is', $item['product_id'], $item['size']);
    $s->execute();
    $stock = (int)$s->get_result()->fetch_assoc()['stock'];
    if ($stock < $item['quantity']) {
        echo json_encode(['success' => false, 'error' => "Insufficient stock for size {$item['size']}"]); exit;
    }
    $subtotal += $item['price'] * $item['quantity'];
}

$shipping = $subtotal >= 100 ? 0 : 8.99;
$total = $subtotal + $shipping;

// Begin transaction
$db->begin_transaction();
try {
    // Upsert customer
    $stmt = $db->prepare("
        INSERT INTO customers (first_name,last_name,email,phone,address,city,state,zip,country)
        VALUES (?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            first_name=VALUES(first_name), last_name=VALUES(last_name),
            phone=VALUES(phone), address=VALUES(address),
            city=VALUES(city), state=VALUES(state), zip=VALUES(zip)
    ");
    $stmt->bind_param('sssssssss',$first_name,$last_name,$email,$phone,$address,$city,$state,$zip,$country);
    $stmt->execute();

    $customer_id = $db->insert_id ?: $db->query("SELECT id FROM customers WHERE email='".mysqli_real_escape_string($db,$email)."'")->fetch_assoc()['id'];

    $shipping_address = "$address, $city, $state $zip, $country";

    // Create order
    $stmt = $db->prepare("INSERT INTO orders (customer_id,subtotal,shipping,total,shipping_address) VALUES (?,?,?,?,?)");
    $stmt->bind_param('iddds', $customer_id, $subtotal, $shipping, $total, $shipping_address);
    $stmt->execute();
    $order_id = $db->insert_id;

    // Insert order items & decrement stock
    foreach ($items as $item) {
        $stmt = $db->prepare("INSERT INTO order_items (order_id,product_id,size,quantity,unit_price) VALUES (?,?,?,?,?)");
        $stmt->bind_param('iisd', $order_id, $item['product_id'], $item['size'], $item['quantity'], $item['price']);
        $stmt->execute();

        $stmt = $db->prepare("UPDATE product_sizes SET stock=stock-? WHERE product_id=? AND size=?");
        $stmt->bind_param('iis', $item['quantity'], $item['product_id'], $item['size']);
        $stmt->execute();
    }

    // Clear cart
    $stmt = $db->prepare("DELETE FROM cart_sessions WHERE session_id=?");
    $stmt->bind_param('s', $session_id);
    $stmt->execute();

    $db->commit();
    echo json_encode(['success' => true, 'order_id' => $order_id, 'total' => number_format($total,2)]);

} catch (Exception $e) {
    $db->rollback();
    echo json_encode(['success' => false, 'error' => 'Order failed. Please try again.']);
}
?>
