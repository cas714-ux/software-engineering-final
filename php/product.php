<?php
header('Content-Type: application/json');
require_once 'config.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 1);

$stmt = $db->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo json_encode(['error' => 'Product not found']); exit;
}

$stmt = $db->prepare("SELECT size, stock FROM product_sizes WHERE product_id=? ORDER BY FIELD(size,'XS','S','M','L','XL','XXL')");
$stmt->bind_param('i', $id);
$stmt->execute();
$sizes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$product['sizes'] = $sizes;
echo json_encode($product);
?>
