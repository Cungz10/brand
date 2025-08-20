<?php
header('Content-Type: application/json');
require 'config.php';

session_start();
$order_id = intval($_POST['order_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 0);
$user_id = intval($_POST['user_id'] ?? 0);

// Validasi input
if ($order_id <= 0 || $user_id <= 0 || !isset($_SESSION['user_id']) || $_SESSION['user_id'] != $user_id) {
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

// Verify order belongs to user
$stmt = $conn->prepare("SELECT od.id FROM order_detail od 
                       JOIN orders o ON od.order_id = o.id 
                       WHERE od.id = ? AND o.user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    echo json_encode(["success" => false, "message" => "Order not found"]);
    exit;
}

// Update or delete based on quantity
if ($quantity <= 0) {
    $stmt = $conn->prepare("DELETE FROM order_detail WHERE id = ?");
    $stmt->bind_param("i", $order_id);
} else {
    $stmt = $conn->prepare("UPDATE order_detail SET qty = ? WHERE id = ?");
    $stmt->bind_param("ii", $quantity, $order_id);
}

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Update failed"]);
}
