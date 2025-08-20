<?php
// Seed users (run from CLI or browser)
require_once __DIR__ . '/../includes/config.php';

function create_user($conn, $username, $email, $password, $nama = '') {
    $password_hash = hash_password($password);
    $stmt = $conn->prepare("INSERT INTO user (username, email, password_hash, nama, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param('ssss', $username, $email, $password_hash, $nama);
    if ($stmt->execute()) {
        echo "Created user: $username\n";
        return $stmt->insert_id;
    } else {
        echo "Failed to create user $username: " . $stmt->error . "\n";
        return false;
    }
}

// Create example user & admin
$u1 = create_user($conn, 'demo', 'demo@local', 'password123', 'Demo User');
$u2 = create_user($conn, 'admin', 'admin@local', 'adminpass', 'Admin User');

echo "Done.\n";
?>
