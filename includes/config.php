<?php
// Prevent direct access
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

// Database configuration
$db_config = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'ecommerce_db'
];

// Security configuration
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_NAME', 'CROWDARK_SESSION');
define('PASSWORD_PEPPER', 'change_this_in_production');

// Connect to database with error handling
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Set mysqli to throw exceptions
    
    $conn = new mysqli(
        $db_config['host'],
        $db_config['user'],
        $db_config['pass'],
        $db_config['name']
    );
    
    // Set charset
    $conn->set_charset("utf8mb4");
    
    // Test connection
    $conn->query("SELECT 1");
    
} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Could not connect to database. Please try again later.");
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';");

// Session security
ini_set('session.cookie_httponly', 1);
// Only enable cookie_secure when using HTTPS to avoid breaking local dev (XAMPP)
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
ini_set('session.cookie_secure', $isSecure ? 1 : 0);
ini_set('session.use_only_cookies', 1);
// Use Lax by default for better UX in local/testing; can be changed to Strict in production
ini_set('session.cookie_samesite', 'Lax');

// CSRF Protection
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed');
    }
    return true;
}

// Input sanitization
function sanitize_input($data) {
    global $conn;
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

// Database helpers
function db_select($query, $params = [], $types = '') {
    global $conn;
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function db_query($query, $params = [], $types = '') {
    global $conn;
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    return $stmt->execute();
}

// Authentication helpers
function hash_password($password) {
    // Use defined constant PASSWORD_PEPPER if set
    $pepper = defined('PASSWORD_PEPPER') ? PASSWORD_PEPPER : '';
    // Use PASSWORD_DEFAULT for compatibility across PHP versions; Argon2 if available will be chosen
    return password_hash($password . $pepper, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    $pepper = defined('PASSWORD_PEPPER') ? PASSWORD_PEPPER : '';
    return password_verify($password . $pepper, $hash);
}
?>
