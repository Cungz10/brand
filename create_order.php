
<?php
header('Content-Type: application/json');
require 'config.php';

// Accept JSON body or form-encoded POST
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$user_id = intval($input['user_id'] ?? 0);
$product_id = intval($input['product_id'] ?? ($input['productId'] ?? 0));
$quantity = intval($input['quantity'] ?? ($input['qty'] ?? 1));

$nama_customer = mysqli_real_escape_string($conn, $input['nama'] ?? '');
$email = mysqli_real_escape_string($conn, $input['email'] ?? '');
$alamat = mysqli_real_escape_string($conn, $input['alamat'] ?? '');
$no_hp = mysqli_real_escape_string($conn, $input['no_hp'] ?? '');
$payment = mysqli_real_escape_string($conn, $input['payment'] ?? '');
$total = floatval($input['total'] ?? 0);
$items = $input['items'] ?? [];

// Simple add-to-cart flow (from shop page)
if ($user_id > 0 && $product_id > 0) {
    // find existing pending order for user
    $stmt = $conn->prepare("SELECT id FROM orders WHERE user_id=? AND status='pending' ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $order = $res->fetch_assoc();

    if ($order) {
        $order_id = $order['id'];
    } else {
        // create minimal pending order
        $stmt = $conn->prepare("INSERT INTO orders (user_id, nama_customer, email, no_hp, alamat, total, status, payment) VALUES (?, '', '', '', '', 0, 'pending', '')");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $order_id = $stmt->insert_id;
    }

    // check if same produk already in order_detail
    $stmt = $conn->prepare("SELECT id, qty FROM order_detail WHERE order_id=? AND produk_id=? LIMIT 1");
    $stmt->bind_param("ii", $order_id, $product_id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        $newQty = $existing['qty'] + max(1, $quantity);
        $stmt = $conn->prepare("UPDATE order_detail SET qty=? WHERE id=?");
        $stmt->bind_param("ii", $newQty, $existing['id']);
        $ok = $stmt->execute();
    } else {
        // get product price
        $res = mysqli_query($conn, "SELECT harga FROM produk WHERE id=" . intval($product_id) . " LIMIT 1");
        $row = mysqli_fetch_assoc($res);
        $price = $row ? floatval($row['harga']) : 0;

        $stmt = $conn->prepare("INSERT INTO order_detail (order_id, produk_id, qty, harga) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiid", $order_id, $product_id, $quantity, $price);
        $ok = $stmt->execute();
    }

    // update order total
    $res = mysqli_query($conn, "SELECT SUM(qty * harga) as total FROM order_detail WHERE order_id=" . intval($order_id));
    $row = mysqli_fetch_assoc($res);
    $totalVal = $row ? floatval($row['total']) : 0;
    $stmt = $conn->prepare("UPDATE orders SET total=? WHERE id=?");
    $stmt->bind_param("di", $totalVal, $order_id);
    $stmt->execute();

    if (!empty($ok)) {
        echo json_encode(["success" => true, "order_id" => $order_id]);
    } else {
        echo json_encode(["success" => false, "msg" => "Gagal menambahkan ke keranjang"]);
    }
    exit;
}

// Full checkout flow (expect items etc.)
if ($user_id <= 0 || !$nama_customer || !$email || !$alamat || !$no_hp || !$items || count($items) == 0) {
    echo json_encode(["success" => false, "msg" => "Data kurang lengkap"]);
    exit;
}

// Buat order baru
$stmt = $conn->prepare("INSERT INTO orders (user_id, nama_customer, email, no_hp, alamat, total, status, payment) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)");
$stmt->bind_param("issssds", $user_id, $nama_customer, $email, $no_hp, $alamat, $total, $payment);
$stmt->execute();
$order_id = $stmt->insert_id;

// Simpan semua item ke order_detail
$success = true;
foreach ($items as $item) {
    $produk_id = intval($item['id'] ?? 0);
    $qty = intval($item['qty'] ?? 1);
    $harga = floatval($item['price'] ?? 0);
    if ($produk_id > 0 && $qty > 0) {
        $stmt2 = $conn->prepare("INSERT INTO order_detail (order_id, produk_id, qty, harga) VALUES (?, ?, ?, ?)");
        $stmt2->bind_param("iiid", $order_id, $produk_id, $qty, $harga);
        if (!$stmt2->execute()) $success = false;
    }
}

if ($success) {
    echo json_encode(["success" => true, "order_id" => $order_id]);
} else {
    echo json_encode(["success" => false, "msg" => "Gagal simpan order detail"]);
}

