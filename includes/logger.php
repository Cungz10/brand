<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class Logger {
    private static $instance = null;
    private $logPath;
    private $conn;
    
    private function __construct($conn) {
        $this->conn = $conn;
        $this->logPath = APP_PATH . '/logs';
        
        if (!file_exists($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }
    
    public static function getInstance($conn = null) {
        if (self::$instance === null) {
            self::$instance = new self($conn);
        }
        return self::$instance;
    }
    
    public function logRequest() {
        $data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'method' => $_SERVER['REQUEST_METHOD'],
            'url' => $_SERVER['REQUEST_URI'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'user_id' => $_SESSION['user_id'] ?? null,
            'referrer' => $_SERVER['HTTP_REFERER'] ?? null,
            'status' => http_response_code()
        ];
        
        // Log to file
        $logFile = $this->logPath . '/requests_' . date('Y-m-d') . '.log';
        $logEntry = json_encode($data) . "\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND);
        
        // Log to database
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO request_logs (
                    user_id, ip_address, method, 
                    url, user_agent, referrer, 
                    status_code, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->bind_param(
                "isssssi",
                $data['user_id'],
                $data['ip'],
                $data['method'],
                $data['url'],
                $data['user_agent'],
                $data['referrer'],
                $data['status']
            );
            
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Failed to log request to database: " . $e->getMessage());
        }
    }
    
    public function logError($error, $context = []) {
        $data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'error' => $error instanceof Exception ? $error->getMessage() : $error,
            'trace' => $error instanceof Exception ? $error->getTraceAsString() : debug_backtrace(),
            'context' => $context,
            'ip' => $_SERVER['REMOTE_ADDR'],
            'url' => $_SERVER['REQUEST_URI'],
            'user_id' => $_SESSION['user_id'] ?? null
        ];
        
        // Log to file
        $logFile = $this->logPath . '/errors_' . date('Y-m-d') . '.log';
        $logEntry = json_encode($data) . "\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND);
        
        // Log to database
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO error_logs (
                    user_id, error_message, error_trace,
                    context, ip_address, url, 
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $contextJson = json_encode($context);
            $trace = is_string($data['trace']) ? $data['trace'] : json_encode($data['trace']);
            
            $stmt->bind_param(
                "isssss",
                $data['user_id'],
                $data['error'],
                $trace,
                $contextJson,
                $data['ip'],
                $data['url']
            );
            
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Failed to log error to database: " . $e->getMessage());
        }
    }
    
    public function logActivity($action, $details = []) {
        if (!isset($_SESSION['user_id'])) {
            return;
        }
        
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO activity_logs (
                    user_id, action, details, 
                    ip_address, created_at
                ) VALUES (?, ?, ?, ?, NOW())
            ");
            
            $detailsJson = json_encode($details);
            
            $stmt->bind_param(
                "isss",
                $_SESSION['user_id'],
                $action,
                $detailsJson,
                $_SERVER['REMOTE_ADDR']
            );
            
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}
?>
