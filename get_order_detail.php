<?php
include 'config.php';
header('Content-Type: application/json');

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id > 0) {
    $result = mysqli_query($conn, "SELECT * FROM order_detail WHERE order_id = $order_id");
    $details = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $details[] = $row;
    }
    echo json_encode($details);
} else {
    echo json_encode([]);
}
?>
