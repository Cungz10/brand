<?php
header('Content-Type: application/json');
require 'config.php';

session_start();
$order_id = intval($_POST['order_id'] ?? 0);
$user_id = intval($_POST['user_id'] ?? 0);

// Validasi session dan input
if ($order_id <= 0 || $user_id <= 0 || !isset($_SESSION['user_id']) || $_SESSION['user_id'] != $user_id) {
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

try {
    // Start transaction
    $conn->begin_transaction();

    // Verify order belongs to user
    $stmt = $conn->prepare("SELECT od.id FROM order_detail od 
                           JOIN orders o ON od.order_id = o.id 
                           WHERE od.id = ? AND o.user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    
    if (!$stmt->get_result()->fetch_assoc()) {
        throw new Exception("Order not found");
    }

    // Delete order detail
    $stmt = $conn->prepare("DELETE FROM order_detail WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    if (!$stmt->execute()) {
        throw new Exception("Failed to delete order");
    }

    // Commit transaction
    $conn->commit();
    echo json_encode(["success" => true]);

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
