<?php
// Prevent PHP errors from being displayed
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Make sure nothing is output before our JSON response
ob_start();

// Set JSON response header early
header('Content-Type: application/json; charset=utf-8');

// Set error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Handle all types of errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("Error [$errno] $errstr on line $errline in file $errfile");
    return false;
});

// Handle fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null) {
        error_log("Fatal Error: " . print_r($error, true));
        ob_end_clean(); // Clear any previous output
        echo json_encode([
            'success' => false,
            'message' => 'Fatal server error occurred',
            'debug' => $error['message'] // Only in development
        ]);
    }
});

// Define constants and include files
define('APP_PATH', __DIR__);

try {
    // Load required files
    $requiredFiles = [
        'includes/config.php',
        'includes/security.php',
        'includes/response.php',
        'includes/logger.php'
    ];

    foreach ($requiredFiles as $file) {
        if (!file_exists($file)) {
            throw new Exception("Required file not found: $file");
        }
        require_once $file;
    }

    // Test database connection
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception("Database connection not established");
    }
    
    // Log successful initialization
    error_log("Login.php initialized successfully");
    
} catch (Exception $e) {
    error_log("Initialization error: " . $e->getMessage());
    die(json_encode([
        'success' => false,
        'message' => 'Server configuration error',
        'debug' => $e->getMessage() // Only in development
    ]));
}

// Rate limiting
$ip = $_SERVER['REMOTE_ADDR'];
RateLimit::check("login_attempts:$ip", 5, 300); // 5 attempts per 5 minutes

// Input validation
$input = SecurityMiddleware::validateRequest();
$validator = new Validator($input);
$validator
    ->required('username')
    ->required('password')
    ->max('username', 50)
    ->max('password', 72);

if (!$validator->passes()) {
    Response::validation($validator->getErrors());
}

try {
    try {
        $stmt = $conn->prepare("SELECT * FROM user WHERE (username = ? OR email = ?) LIMIT 1");
        $stmt->bind_param("ss", $input['username'], $input['username']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    } catch (mysqli_sql_exception $dbEx) {
        // Database schema might not be initialized
        error_log("Database query error: " . $dbEx->getMessage());
        Response::serverError('Database tables not initialized. Please run migrations or import SQL.');
    }

    if ($user && verify_password($input['password'], $user['password_hash'])) {
        // Start secure session
        SecurityMiddleware::init();
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = 'user';
        
        // Remove sensitive data
        unset($user['password_hash']);
        unset($user['reset_token']);
        unset($user['verification_token']);
        
        // Log successful login
        Logger::getInstance($conn)->logActivity('login_success', [
            'username' => $user['username'],
            'ip' => $ip
        ]);
        
        // Return user data
        Response::success([
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'nama' => $user['nama'],
                'email' => $user['email'],
                'alamat' => $user['alamat'],
                'no_hp' => $user['no_hp']
            ]
        ], 'Login berhasil');
        
    } else {
        // Log failed attempt
        Logger::getInstance($conn)->logActivity('login_failed', [
            'username' => $input['username'],
            'ip' => $ip
        ]);
        
        Response::error('Username atau password salah', 401);
    }
    
} catch (Exception $e) {
    // Log the error
    try {
        Logger::getInstance($conn)->logError($e);
    } catch (Exception $logError) {
        error_log("Login error: " . $e->getMessage());
        error_log("Logging error: " . $logError->getMessage());
    }
    
    Response::serverError('Terjadi kesalahan saat login');
}
