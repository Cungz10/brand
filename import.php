<?php
include 'config.php';
header('Content-Type: text/html; charset=utf-8');

// Admin session check
session_start();
if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized access");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    // File validation
    $file = $_FILES['file'];
    $allowed_types = ['text/csv', 'application/csv', 'application/vnd.ms-excel'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if ($file['size'] > $max_size) {
        die("File terlalu besar (max 5MB)");
    }

    if (!in_array($file['type'], $allowed_types)) {
        die("Format file tidak valid (harus CSV)");
    }

    try {
        $conn->begin_transaction();
        
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            throw new Exception("Gagal membuka file");
        }

        $row = 0;
        $imported = 0;
        $stmt = $conn->prepare("INSERT INTO produk (nama, deskripsi, harga, stok, gambar) VALUES (?, ?, ?, ?, ?)");

        while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
            $row++;
            if ($row == 1) continue; // skip header

            // Validate data
            if (count($data) != 5) {
                throw new Exception("Format data invalid pada baris $row");
            }

            $harga = filter_var($data[2], FILTER_VALIDATE_FLOAT);
            $stok = filter_var($data[3], FILTER_VALIDATE_INT);
            
            if ($harga === false || $stok === false) {
                throw new Exception("Harga/stok tidak valid pada baris $row");
            }

            $stmt->bind_param("ssdis", $data[0], $data[1], $harga, $stok, $data[4]);
            if ($stmt->execute()) {
                $imported++;
            }
        }

        fclose($handle);
        $conn->commit();
        echo "<p>Import selesai. $imported produk berhasil diimport.</p>";
        
    } catch (Exception $e) {
        if (isset($handle)) fclose($handle);
        $conn->rollback();
        die("Error: " . $e->getMessage());
    }
        if (mysqli_query($conn, $sql)) $imported++;
    }
    fclose($handle);
    echo "<p>Import selesai. $imported produk berhasil diimport.</p>";
} else {
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Import Produk — ComeTooSee</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .import-box { max-width: 400px; margin: 4rem auto; background: var(--bg-secondary); padding: 2rem; border-radius: 12px; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Import Produk (CSV)</h1>
    <div class="import-box">
      <form method="post" enctype="multipart/form-data">
        <input type="file" name="file" accept=".csv" required><br><br>
        <button class="btn" type="submit">Import</button>
      </form>
      <p>Format CSV: <br>nama,deskripsi,harga,stok,gambar</p>
    </div>
  </div>
</body>
</html>
<?php } ?>
