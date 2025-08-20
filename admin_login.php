<?php
include 'config.php';
header('Content-Type: application/json');

// Data dari frontend
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['success' => false, 'msg' => 'No data']);
    exit;
}

// Prepared statement untuk mencegah SQL injection
$stmt = $conn->prepare("SELECT * FROM admin WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $data['username']);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

if ($admin && password_verify($data['password'], $admin['password_hash'])) {
    session_start();
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    
    // Remove sensitive data
    unset($admin['password_hash']);
    echo json_encode(['success' => true, 'admin' => $admin]);
} else {
    echo json_encode(['success' => false, 'msg' => 'Username atau password salah']);
}
?>
