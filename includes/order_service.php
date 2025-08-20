<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class OrderService {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function createOrder($userId, $data) {
        try {
            $this->conn->begin_transaction();

            // Validate user
            $stmt = $this->conn->prepare("SELECT id FROM user WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new Exception("Invalid user");
            }

            // Create order
            $stmt = $this->conn->prepare("
                INSERT INTO orders (
                    user_id, nama_customer, email, no_hp, 
                    alamat, total, status, payment, 
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
            ");

            $stmt->bind_param(
                "issssds",
                $userId,
                $data['nama'],
                $data['email'],
                $data['no_hp'],
                $data['alamat'],
                $data['total'],
                $data['payment']
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to create order");
            }

            $orderId = $stmt->insert_id;

            // Add order items
            foreach ($data['items'] as $item) {
                // Validate product exists and has enough stock
                $stmt = $this->conn->prepare("
                    SELECT id, stok, harga 
                    FROM produk 
                    WHERE id = ? AND stok >= ? 
                    LIMIT 1
                ");
                $stmt->bind_param("ii", $item['id'], $item['qty']);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();

                if (!$product) {
                    throw new Exception("Product not available or insufficient stock");
                }

                // Create order detail
                $stmt = $this->conn->prepare("
                    INSERT INTO order_detail (
                        order_id, produk_id, qty, 
                        harga, size, color
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "iiidss",
                    $orderId,
                    $item['id'],
                    $item['qty'],
                    $item['price'],
                    $item['size'] ?? null,
                    $item['color'] ?? null
                );

                if (!$stmt->execute()) {
                    throw new Exception("Failed to add order item");
                }

                // Update stock
                $stmt = $this->conn->prepare("
                    UPDATE produk 
                    SET stok = stok - ? 
                    WHERE id = ?
                ");
                $stmt->bind_param("ii", $item['qty'], $item['id']);
                $stmt->execute();
            }

            $this->conn->commit();
            return $orderId;

        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function updateOrderItem($orderId, $itemId, $quantity, $userId) {
        try {
            $this->conn->begin_transaction();

            // Verify ownership
            $stmt = $this->conn->prepare("
                SELECT od.*, o.user_id, p.stok 
                FROM order_detail od 
                JOIN orders o ON od.order_id = o.id 
                JOIN produk p ON od.produk_id = p.id 
                WHERE od.id = ? AND o.user_id = ? 
                LIMIT 1
            ");
            $stmt->bind_param("ii", $itemId, $userId);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();

            if (!$item) {
                throw new Exception("Order item not found");
            }

            if ($quantity <= 0) {
                // Delete item
                $stmt = $this->conn->prepare("DELETE FROM order_detail WHERE id = ?");
                $stmt->bind_param("i", $itemId);
                $stmt->execute();

                // Return stock
                $stmt = $this->conn->prepare("
                    UPDATE produk 
                    SET stok = stok + ? 
                    WHERE id = ?
                ");
                $stmt->bind_param("ii", $item['qty'], $item['produk_id']);
                $stmt->execute();
            } else {
                // Check stock for increase
                if ($quantity > $item['qty']) {
                    $additional = $quantity - $item['qty'];
                    if ($item['stok'] < $additional) {
                        throw new Exception("Insufficient stock");
                    }
                    
                    // Decrease stock
                    $stmt = $this->conn->prepare("
                        UPDATE produk 
                        SET stok = stok - ? 
                        WHERE id = ?
                    ");
                    $stmt->bind_param("ii", $additional, $item['produk_id']);
                    $stmt->execute();
                } else {
                    // Return stock for decrease
                    $decrease = $item['qty'] - $quantity;
                    $stmt = $this->conn->prepare("
                        UPDATE produk 
                        SET stok = stok + ? 
                        WHERE id = ?
                    ");
                    $stmt->bind_param("ii", $decrease, $item['produk_id']);
                    $stmt->execute();
                }

                // Update quantity
                $stmt = $this->conn->prepare("
                    UPDATE order_detail 
                    SET qty = ? 
                    WHERE id = ?
                ");
                $stmt->bind_param("ii", $quantity, $itemId);
                $stmt->execute();
            }

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function getOrder($orderId, $userId) {
        $stmt = $this->conn->prepare("
            SELECT o.*, 
                   od.id as item_id, 
                   od.produk_id,
                   od.qty,
                   od.harga,
                   od.size,
                   od.color,
                   p.nama as product_name,
                   p.gambar as product_image
            FROM orders o
            JOIN order_detail od ON o.id = od.order_id
            JOIN produk p ON od.produk_id = p.id
            WHERE o.id = ? AND o.user_id = ?
        ");
        $stmt->bind_param("ii", $orderId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $order = null;
        $items = [];
        
        while ($row = $result->fetch_assoc()) {
            if ($order === null) {
                $order = [
                    'id' => $row['id'],
                    'status' => $row['status'],
                    'total' => $row['total'],
                    'payment' => $row['payment'],
                    'created_at' => $row['created_at'],
                    'items' => []
                ];
            }
            
            $items[] = [
                'id' => $row['item_id'],
                'product_id' => $row['produk_id'],
                'quantity' => $row['qty'],
                'price' => $row['harga'],
                'size' => $row['size'],
                'color' => $row['color'],
                'name' => $row['product_name'],
                'image' => $row['product_image']
            ];
        }
        
        if ($order) {
            $order['items'] = $items;
        }
        
        return $order;
    }
}
