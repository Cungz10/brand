<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class SecurityMiddleware {
    public static function init() {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Regenerate session ID periodically
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }

        // Check for session hijacking
        if (!isset($_SESSION['user_agent'])) {
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        } else if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            session_destroy();
            die('Session authentication failed');
        }
    }

    public static function requireAuth() {
        self::init();
        if (!isset($_SESSION['user_id'])) {
            if (self::isApiRequest()) {
                http_response_code(401);
                echo json_encode(['error' => 'Unauthorized']);
                exit;
            } else {
                header('Location: /login.html');
                exit;
            }
        }
    }

    public static function requireAdmin() {
        self::init();
        if (!isset($_SESSION['admin_id'])) {
            if (self::isApiRequest()) {
                http_response_code(403);
                echo json_encode(['error' => 'Forbidden']);
                exit;
            } else {
                header('Location: /admin_login.html');
                exit;
            }
        }
    }

    public static function isApiRequest() {
        return (
            isset($_SERVER['HTTP_ACCEPT']) && 
            strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
        ) || 
        (isset($_SERVER['CONTENT_TYPE']) && 
         strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
    }

    public static function validateRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (self::isApiRequest()) {
                $input = json_decode(file_get_contents('php://input'), true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid JSON']);
                    exit;
                }
                return $input;
            } else {
                // Validate CSRF token for regular form submissions
                if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
                    die('CSRF validation failed');
                }
                return $_POST;
            }
        }
        return $_GET;
    }
}

// Rate limiting using file-based storage
class RateLimit {
    private static $storageDir;
    
    private static function init() {
        self::$storageDir = APP_PATH . '/tmp/rate_limits';
        if (!file_exists(self::$storageDir)) {
            mkdir(self::$storageDir, 0777, true);
        }
    }

    private static function cleanOldFiles() {
        if (!is_dir(self::$storageDir)) return;
        
        foreach (scandir(self::$storageDir) as $file) {
            if ($file === '.' || $file === '..') continue;
            $filePath = self::$storageDir . '/' . $file;
            if (filemtime($filePath) < time() - 3600) {
                unlink($filePath);
            }
        }
    }

    public static function check($key, $limit = 60, $window = 60) {
        try {
            self::init();
            
            // Clean old files periodically (1% chance)
            if (rand(1, 100) === 1) {
                self::cleanOldFiles();
            }

            $key = preg_replace('/[^a-zA-Z0-9]/', '_', $key);
            $filePath = self::$storageDir . '/' . $key;
            
            $current = 1;
            $timestamp = time();
            
            if (file_exists($filePath)) {
                $data = json_decode(file_get_contents($filePath), true) ?: [];
                
                // Remove attempts outside the window
                $data = array_filter($data, function($time) use ($timestamp, $window) {
                    return $time > ($timestamp - $window);
                });
                
                $current = count($data) + 1;
                
                if ($current > $limit) {
                    http_response_code(429);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Too many attempts. Please try again later.'
                    ]);
                    exit;
                }
            }
            
            // Add new attempt
            $data[] = $timestamp;
            file_put_contents($filePath, json_encode($data));
            
            return true;
            
        } catch (Exception $e) {
            error_log("Rate limit error: " . $e->getMessage());
            // Fail open if file system has issues
            return true;
        }
    }
}

// Input validation
class Validator {
    private $errors = [];
    private $data;

    public function __construct($data) {
        $this->data = $data;
    }

    public function required($field, $message = null) {
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field] = $message ?? "Field $field is required";
        }
        return $this;
    }

    public function email($field, $message = null) {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?? "Invalid email format";
        }
        return $this;
    }

    public function min($field, $length, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $length) {
            $this->errors[$field] = $message ?? "Field $field must be at least $length characters";
        }
        return $this;
    }

    public function max($field, $length, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $length) {
            $this->errors[$field] = $message ?? "Field $field must be at most $length characters";
        }
        return $this;
    }

    public function numeric($field, $message = null) {
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = $message ?? "Field $field must be numeric";
        }
        return $this;
    }

    public function passes() {
        return empty($this->errors);
    }

    public function getErrors() {
        return $this->errors;
    }
}
?>
