<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class ProductService {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllProducts($page = 1, $limit = 12) {
        $offset = ($page - 1) * $limit;
        
        $stmt = $this->conn->prepare("
            SELECT SQL_CALC_FOUND_ROWS 
                   id, nama, deskripsi, harga, 
                   stok, gambar 
            FROM produk 
            WHERE stok > 0 
            ORDER BY created_at DESC 
            LIMIT ?, ?
        ");
        
        $stmt->bind_param("ii", $offset, $limit);
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $total = $this->conn->query("SELECT FOUND_ROWS()")->fetch_row()[0];
        
        return [
            'products' => $products,
            'total' => $total,
            'pages' => ceil($total / $limit),
            'current_page' => $page
        ];
    }

    public function getProduct($id) {
        $stmt = $this->conn->prepare("
            SELECT id, nama, deskripsi, harga, 
                   stok, gambar 
            FROM produk 
            WHERE id = ? AND stok > 0 
            LIMIT 1
        ");
        
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function searchProducts($query, $page = 1, $limit = 12) {
        $offset = ($page - 1) * $limit;
        $search = "%$query%";
        
        $stmt = $this->conn->prepare("
            SELECT SQL_CALC_FOUND_ROWS 
                   id, nama, deskripsi, harga, 
                   stok, gambar 
            FROM produk 
            WHERE (nama LIKE ? OR deskripsi LIKE ?) 
            AND stok > 0 
            ORDER BY 
                CASE 
                    WHEN nama LIKE ? THEN 1 
                    WHEN nama LIKE ? THEN 2 
                    ELSE 3 
                END,
                nama ASC 
            LIMIT ?, ?
        ");
        
        $exact = "$query%";
        $stmt->bind_param("ssssii", $search, $search, $exact, $search, $offset, $limit);
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $total = $this->conn->query("SELECT FOUND_ROWS()")->fetch_row()[0];
        
        return [
            'products' => $products,
            'total' => $total,
            'pages' => ceil($total / $limit),
            'current_page' => $page,
            'query' => $query
        ];
    }

    public function addProduct($data) {
        try {
            // Validate image
            if (!empty($data['gambar'])) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $ext = strtolower(pathinfo($data['gambar'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    throw new Exception("Invalid image format");
                }
            }

            $stmt = $this->conn->prepare("
                INSERT INTO produk (
                    nama, deskripsi, harga, 
                    stok, gambar, created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                "ssdis",
                $data['nama'],
                $data['deskripsi'],
                $data['harga'],
                $data['stok'],
                $data['gambar']
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to add product");
            }

            return $stmt->insert_id;

        } catch (Exception $e) {
            throw $e;
        }
    }

    public function updateProduct($id, $data) {
        try {
            $this->conn->begin_transaction();

            // Check if product exists
            $stmt = $this->conn->prepare("SELECT id FROM produk WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new Exception("Product not found");
            }

            // Validate image if provided
            if (!empty($data['gambar'])) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $ext = strtolower(pathinfo($data['gambar'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    throw new Exception("Invalid image format");
                }
            }

            // Update product
            $sql = "UPDATE produk SET ";
            $params = [];
            $types = "";
            $updates = [];

            if (isset($data['nama'])) {
                $updates[] = "nama = ?";
                $params[] = $data['nama'];
                $types .= "s";
            }
            if (isset($data['deskripsi'])) {
                $updates[] = "deskripsi = ?";
                $params[] = $data['deskripsi'];
                $types .= "s";
            }
            if (isset($data['harga'])) {
                $updates[] = "harga = ?";
                $params[] = $data['harga'];
                $types .= "d";
            }
            if (isset($data['stok'])) {
                $updates[] = "stok = ?";
                $params[] = $data['stok'];
                $types .= "i";
            }
            if (isset($data['gambar'])) {
                $updates[] = "gambar = ?";
                $params[] = $data['gambar'];
                $types .= "s";
            }

            if (empty($updates)) {
                throw new Exception("No fields to update");
            }

            $sql .= implode(", ", $updates);
            $sql .= " WHERE id = ?";
            $params[] = $id;
            $types .= "i";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$params);

            if (!$stmt->execute()) {
                throw new Exception("Failed to update product");
            }

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function deleteProduct($id) {
        try {
            $this->conn->begin_transaction();

            // Check if product exists
            $stmt = $this->conn->prepare("
                SELECT id 
                FROM produk 
                WHERE id = ? 
                LIMIT 1
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new Exception("Product not found");
            }

            // Check if product is used in any orders
            $stmt = $this->conn->prepare("
                SELECT id 
                FROM order_detail 
                WHERE produk_id = ? 
                LIMIT 1
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                throw new Exception("Cannot delete product that has been ordered");
            }

            // Delete product
            $stmt = $this->conn->prepare("DELETE FROM produk WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete product");
            }

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
