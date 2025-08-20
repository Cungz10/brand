<?php
include 'config.php';
header('Content-Type: application/json');

$result = mysqli_query($conn, "SELECT * FROM produk ORDER BY id DESC");
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $products[] = [
        'id' => $row['id'],
        'title' => $row['nama'],
        'price' => (int)$row['harga'],
        'img' => $row['gambar'],
        'category' => '', // Optional: add category column if needed
        'description' => $row['deskripsi'],
        'sizes' => ['S','M','L','XL','XXL'], // Default, or fetch from another table
        'colors' => ['Black','White','Red'], // Default, or fetch from another table
        'stock' => (int)$row['stok'],
        'featured' => false // Optional: add featured column if needed
    ];
}
echo json_encode($products);
?>
