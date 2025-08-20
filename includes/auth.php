<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class Auth {
    private static $instance = null;
    private $conn;

    private function __construct($conn) {
        $this->conn = $conn;
    }

    public static function getInstance($conn = null) {
        if (self::$instance === null) {
            self::$instance = new self($conn);
        }
        return self::$instance;
    }

    public function loginUser($username, $password) {
        try {
            $stmt = $this->conn->prepare("
                SELECT * FROM user 
                WHERE (username = ? OR email = ?) 
                AND (locked_until IS NULL OR locked_until < NOW())
                LIMIT 1
            ");
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if (!$user) {
                throw new Exception("Invalid credentials");
            }

            // Check for too many failed attempts
            if ($user['failed_attempts'] >= 5 && $user['locked_until'] > date('Y-m-d H:i:s')) {
                throw new Exception("Account is temporarily locked. Please try again later.");
            }

            if (!verify_password($password, $user['password_hash'])) {
                // Increment failed attempts
                $this->incrementFailedAttempts('user', $user['id']);
                throw new Exception("Invalid credentials");
            }

            // Reset failed attempts on successful login
            $this->resetFailedAttempts('user', $user['id']);

            // Update last login
            $stmt = $this->conn->prepare("
                UPDATE user 
                SET last_login = NOW(),
                    failed_attempts = 0,
                    locked_until = NULL
                WHERE id = ?
            ");
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();

            // Remove sensitive data
            unset($user['password_hash']);
            unset($user['reset_token']);
            unset($user['verification_token']);

            return $user;

        } catch (Exception $e) {
            error_log("Login error for user $username: " . $e->getMessage());
            throw $e;
        }
    }

    public function loginAdmin($username, $password) {
        try {
            $stmt = $this->conn->prepare("
                SELECT * FROM admin 
                WHERE username = ? 
                AND (locked_until IS NULL OR locked_until < NOW())
                LIMIT 1
            ");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();

            if (!$admin) {
                throw new Exception("Invalid credentials");
            }

            // Stricter rules for admin login
            if ($admin['failed_attempts'] >= 3 && $admin['locked_until'] > date('Y-m-d H:i:s')) {
                throw new Exception("Account is temporarily locked. Please try again later.");
            }

            if (!verify_password($password, $admin['password_hash'])) {
                // Increment failed attempts
                $this->incrementFailedAttempts('admin', $admin['id']);
                throw new Exception("Invalid credentials");
            }

            // Reset failed attempts on successful login
            $this->resetFailedAttempts('admin', $admin['id']);

            // Update last login
            $stmt = $this->conn->prepare("
                UPDATE admin 
                SET last_login = NOW(),
                    failed_attempts = 0,
                    locked_until = NULL
                WHERE id = ?
            ");
            $stmt->bind_param("i", $admin['id']);
            $stmt->execute();

            // Remove sensitive data
            unset($admin['password_hash']);

            return $admin;

        } catch (Exception $e) {
            error_log("Admin login error for user $username: " . $e->getMessage());
            throw $e;
        }
    }

    private function incrementFailedAttempts($table, $id) {
        $stmt = $this->conn->prepare("
            UPDATE $table 
            SET failed_attempts = failed_attempts + 1,
                locked_until = CASE 
                    WHEN failed_attempts + 1 >= ? THEN DATE_ADD(NOW(), INTERVAL ? MINUTE)
                    ELSE NULL 
                END
            WHERE id = ?
        ");
        
        $max_attempts = ($table === 'admin') ? 3 : 5;
        $lockout_minutes = ($table === 'admin') ? 30 : 15;
        
        $stmt->bind_param("iii", $max_attempts, $lockout_minutes, $id);
        $stmt->execute();
    }

    private function resetFailedAttempts($table, $id) {
        $stmt = $this->conn->prepare("
            UPDATE $table 
            SET failed_attempts = 0,
                locked_until = NULL
            WHERE id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    public function registerUser($data) {
        try {
            $this->conn->begin_transaction();

            // Check for existing user
            $stmt = $this->conn->prepare("
                SELECT id FROM user 
                WHERE username = ? OR email = ? 
                LIMIT 1
            ");
            $stmt->bind_param("ss", $data['username'], $data['email']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception('Username atau email sudah terdaftar');
            }

            // Create verification token
            $verification_token = bin2hex(random_bytes(32));

            // Create user
            $stmt = $this->conn->prepare("
                INSERT INTO user (
                    username, email, password_hash, nama, 
                    alamat, no_hp, verification_token, 
                    created_at, last_password_change
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");

            $password_hash = hash_password($data['password']);
            $stmt->bind_param(
                "sssssss",
                $data['username'],
                $data['email'],
                $password_hash,
                $data['nama'],
                $data['alamat'],
                $data['no_hp'],
                $verification_token
            );

            if (!$stmt->execute()) {
                throw new Exception('Failed to create user');
            }

            // TODO: Send verification email
            // $this->sendVerificationEmail($data['email'], $verification_token);

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function logout() {
        session_destroy();
        return true;
    }
}
?>
