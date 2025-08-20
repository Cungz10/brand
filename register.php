<?php
define('APP_PATH', __DIR__);
require_once 'includes/config.php';
require_once 'includes/security.php';

header('Content-Type: application/json');

// Rate limiting
$ip = $_SERVER['REMOTE_ADDR'];
RateLimit::check("register_attempts:$ip", 3, 3600); // 3 attempts per hour

// Input validation
$input = SecurityMiddleware::validateRequest();
$validator = new Validator($input);
$validator
    ->required('username')->min('username', 3)->max('username', 50)
    ->required('email')->email('email')->max('email', 100)
    ->required('password')->min('password', 8)->max('password', 72)
    ->required('nama')->max('nama', 100)
    ->required('alamat')->max('alamat', 255)
    ->required('no_hp')->max('no_hp', 20);

if (!$validator->passes()) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'errors' => $validator->getErrors()
    ]);
    exit;
}

try {
    // Start transaction
    $conn->begin_transaction();

    // Check for existing user
    $stmt = $conn->prepare("SELECT id FROM user WHERE username = ? OR email = ? LIMIT 1");
    $stmt->bind_param("ss", $input['username'], $input['email']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception('Username atau email sudah terdaftar');
    }

    // Create user
    $stmt = $conn->prepare("INSERT INTO user (username, email, password_hash, nama, alamat, no_hp, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $password_hash = hash_password($input['password']);
    $stmt->bind_param("ssssss", 
        $input['username'],
        $input['email'],
        $password_hash,
        $input['nama'],
        $input['alamat'],
        $input['no_hp']
    );

    if (!$stmt->execute()) {
        throw new Exception('Gagal menyimpan data user');
    }

    // Commit transaction
    $conn->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
