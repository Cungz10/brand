<?php
include 'config.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    $result = mysqli_query($conn, "SELECT * FROM produk WHERE id = $id LIMIT 1");
    $row = mysqli_fetch_assoc($result);
    if ($row) {
        $product = [
            'id' => $row['id'],
            'title' => $row['nama'],
            'price' => (int)$row['harga'],
            'img' => $row['gambar'],
            'category' => '',
            'description' => $row['deskripsi'],
            'sizes' => ['S','M','L','XL','XXL'],
            'colors' => ['Black','White','Red'],
            'stock' => (int)$row['stok'],
            'featured' => false
        ];
        echo json_encode($product);
    } else {
        echo json_encode(null);
    }
} else {
    echo json_encode(null);
}
?>
