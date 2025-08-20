-- Minimal schema untuk testing auth & orders
-- Jalankan di database ecommerce_db

CREATE TABLE IF NOT EXISTS `user` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama` VARCHAR(150),
  `alamat` TEXT,
  `no_hp` VARCHAR(32),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `last_login` DATETIME DEFAULT NULL,
  `failed_attempts` INT DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `verification_token` VARCHAR(128) DEFAULT NULL,
  `reset_token` VARCHAR(128) DEFAULT NULL,
  `reset_token_expires` DATETIME DEFAULT NULL,
  `last_password_change` DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `produk` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(200),
  `deskripsi` TEXT,
  `harga` DECIMAL(10,2),
  `stok` INT DEFAULT 0,
  `gambar` VARCHAR(512),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `nama_customer` VARCHAR(200),
  `email` VARCHAR(200),
  `no_hp` VARCHAR(32),
  `alamat` TEXT,
  `total` DECIMAL(12,2) DEFAULT 0,
  `status` VARCHAR(32) DEFAULT 'pending',
  `payment` VARCHAR(64) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES `user`(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_detail` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `qty` INT DEFAULT 1,
  `harga` DECIMAL(10,2),
  `size` VARCHAR(32) DEFAULT NULL,
  `color` VARCHAR(64) DEFAULT NULL,
  FOREIGN KEY (order_id) REFERENCES `orders`(id) ON DELETE CASCADE,
  FOREIGN KEY (produk_id) REFERENCES `produk`(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `action` VARCHAR(100),
  `details` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `error_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `error_message` TEXT,
  `error_trace` MEDIUMTEXT,
  `context` TEXT,
  `ip_address` VARCHAR(45),
  `url` VARCHAR(255),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `request_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `ip_address` VARCHAR(45),
  `method` VARCHAR(10),
  `url` VARCHAR(255),
  `user_agent` VARCHAR(255),
  `referrer` VARCHAR(255),
  `status_code` INT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample products (taken from product.json)
INSERT INTO `produk` (nama, deskripsi, harga, stok, gambar) VALUES
('Essential Oversized Tee', 'Basic yang gak basic. Cotton combed 30s premium dengan cutting oversized yang pas di badan.', 149000, 25, 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=400&h=500&fit=crop&crop=center'),
('ComeTooSee Signature Hoodie', 'Hoodie andalan dengan embroidered logo di chest. Fleece lining yang hangat, hood dengan drawstring.', 299000, 18, 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=400&h=500&fit=crop&crop=center'),
('Minimalist Cap', 'Topi baseball cap dengan logo subtle di depan. 6-panel construction, adjustable strap.', 89000, 42, 'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?w=400&h=500&fit=crop&crop=center'),
('Street Cargo Pants', 'Cargo pants dengan utility pockets yang fungsional. Tapered fit dengan adjustable hem.', 349000, 15, 'https://images.unsplash.com/photo-1594633312681-425c7b97ccd1?w=400&h=500&fit=crop&crop=center'),
('Logo Crewneck', 'Crewneck sweatshirt dengan printed logo besar di chest. French terry fabric yang soft dan warm.', 249000, 22, 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=400&h=500&fit=crop&crop=center'),
('Urban Joggers', 'Celana jogger dengan elastic waistband dan cuffs. Side pockets + back pocket.', 199000, 28, 'https://images.unsplash.com/photo-1594633312681-425c7b97ccd1?w=400&h=500&fit=crop&crop=center');
