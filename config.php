<?php
$host = "localhost";   // biasanya "localhost"
$user = "root";        // user MySQL
$pass = "";            // password MySQL (kosong default di XAMPP)
$db   = "ecommerce_db"; // nama database

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
