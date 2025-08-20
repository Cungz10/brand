-- Security updates for database

-- Update admin table to use proper password hashing
ALTER TABLE admin
ADD COLUMN password_hash VARCHAR(255) AFTER username,
ADD COLUMN last_login DATETIME,
ADD COLUMN failed_attempts INT DEFAULT 0,
ADD COLUMN locked_until DATETIME;

-- Update user table with additional security fields
ALTER TABLE user 
ADD COLUMN email_verified TINYINT(1) DEFAULT 0,
ADD COLUMN verification_token VARCHAR(64),
ADD COLUMN reset_token VARCHAR(64),
ADD COLUMN reset_token_expires DATETIME,
ADD COLUMN failed_attempts INT DEFAULT 0,
ADD COLUMN locked_until DATETIME,
ADD COLUMN last_password_change DATETIME;

-- Add indexes for performance
CREATE INDEX idx_user_email ON user(email);
CREATE INDEX idx_user_username ON user(username);
CREATE INDEX idx_orders_user_id ON orders(user_id);
CREATE INDEX idx_order_detail_order_id ON order_detail(order_id);

-- Add foreign key constraints
ALTER TABLE orders
ADD CONSTRAINT fk_orders_user
FOREIGN KEY (user_id) REFERENCES user(id)
ON DELETE RESTRICT
ON UPDATE CASCADE;

ALTER TABLE order_detail
ADD CONSTRAINT fk_order_detail_order
FOREIGN KEY (order_id) REFERENCES orders(id)
ON DELETE CASCADE
ON UPDATE CASCADE,
ADD CONSTRAINT fk_order_detail_product
FOREIGN KEY (produk_id) REFERENCES produk(id)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- Create logging tables
CREATE TABLE request_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED,
    ip_address VARCHAR(45) NOT NULL,
    method VARCHAR(10) NOT NULL,
    url VARCHAR(255) NOT NULL,
    user_agent VARCHAR(255),
    referrer VARCHAR(255),
    status_code SMALLINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_request_logs_user (user_id),
    INDEX idx_request_logs_ip (ip_address),
    INDEX idx_request_logs_created (created_at),
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE error_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED,
    error_message TEXT NOT NULL,
    error_trace TEXT,
    context JSON,
    ip_address VARCHAR(45) NOT NULL,
    url VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_error_logs_user (user_id),
    INDEX idx_error_logs_created (created_at),
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(255) NOT NULL,
    details JSON,
    ip_address VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_activity_logs_user (user_id),
    INDEX idx_activity_logs_action (action),
    INDEX idx_activity_logs_created (created_at),
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create cleanup procedure
DELIMITER //
CREATE PROCEDURE cleanup_logs()
BEGIN
    -- Keep request logs for 30 days
    DELETE FROM request_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Keep error logs for 90 days
    DELETE FROM error_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
    
    -- Keep activity logs for 180 days
    DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 180 DAY);
END //
DELIMITER ;

-- Create cleanup event (runs daily at 3 AM)
CREATE EVENT cleanup_logs_event
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_DATE + INTERVAL 3 HOUR
DO CALL cleanup_logs();
