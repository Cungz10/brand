<?php
header('Content-Type: application/json');
require 'config.php';

// For development convenience allow passing user_id to fetch pending order.
// Production should enforce session-based auth.
$user_id = intval($_GET['user_id'] ?? 0);
if ($user_id <= 0) {
    echo json_encode([]);
    exit;
}

// Prepared statement untuk ambil order
$stmt = $conn->prepare("SELECT * FROM orders WHERE status='pending' AND user_id=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo json_encode([]);
    exit;
}

$order_id = $order['id'];
$stmt = $conn->prepare("SELECT od.id, od.produk_id, od.qty as quantity, od.harga as price,
                              p.nama as title, p.gambar as img, od.size, od.color
                       FROM order_detail od
                       JOIN produk p ON od.produk_id = p.id
                       WHERE od.order_id=?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
