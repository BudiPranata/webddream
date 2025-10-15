<?php
require_once 'config.php';

if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}

// Ambil item dari SESSION
$selected_items = $_SESSION['checkout_items'] ?? [];

// Hapus session setelah dibaca agar tidak dipakai lagi
if (isset($_SESSION['checkout_items'])) {
    unset($_SESSION['checkout_items']);
}

if (empty($selected_items)) {
    set_flash_message('error', 'Tidak ada item yang dipilih untuk checkout. Silakan pilih kembali dari keranjang.');
    redirect('keranjang.php');
}

$user_id = $_SESSION['id'];
$total_price = 0;
$checkout_products = [];

// Ambil detail membership pengguna saat ini
$user_membership_details = get_user_membership_details($user_id, $conn);

// Buat placeholder (?) sebanyak item yang dipilih
$placeholders = implode(',', array_fill(0, count($selected_items), '?'));

// Query SQL yang diperbarui untuk mengambil kolom 'prices'
$sql = "SELECT 
            p.id as product_id, p.stock, p.image_url, p.prices,
            c.quantity,
            b.name as brand_name,
            t.name as type_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN brands b ON p.brand_id = b.id
        JOIN types t ON p.type_id = t.id
        WHERE c.user_id = ? AND c.product_id IN ($placeholders)";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Kesalahan dalam mempersiapkan query SQL: " . htmlspecialchars($conn->error));
}

// Bind parameter secara dinamis
$types = 'i' . str_repeat('i', count($selected_items));
$params = array_merge([$user_id], $selected_items);
$stmt->bind_param($types, ...$params);

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Kalkulasi harga menggunakan fungsi baru dari config.php
    $row['user_price'] = get_price_for_product($row['prices'], $user_membership_details);
    $checkout_products[] = $row;
    $total_price += $row['user_price'] * $row['quantity'];
}

if (empty($checkout_products)) {
    set_flash_message('error', 'Produk yang dipilih tidak valid.');
    redirect('keranjang.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Jaya Accu</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-black">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-car-front-fill"></i> Jaya Accu</a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row g-5">
            <div class="col-md-5 col-lg-4 order-md-last">
                <h4 class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-primary">Ringkasan Pesanan</span>
                    <span class="badge bg-primary rounded-pill"><?= count($checkout_products) ?></span>
                </h4>
                <ul class="list-group mb-3">
                    <?php foreach ($checkout_products as $product): ?>
                    <li class="list-group-item d-flex justify-content-between lh-sm">
                        <div>
                            <h6 class="my-0"><?= htmlspecialchars($product['brand_name']) . ' ' . htmlspecialchars($product['type_name']) ?></h6>
                            <small class="text-muted">Jumlah: <?= $product['quantity'] ?></small>
                        </div>
                        <span class="text-muted">Rp <?= number_format($product['user_price'] * $product['quantity'], 0, ',', '.') ?></span>
                    </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between bg-light">
                        <span>Total (IDR)</span>
                        <strong>Rp <?= number_format($total_price, 0, ',', '.') ?></strong>
                    </li>
                </ul>
            </div>
            <div class="col-md-7 col-lg-8">
                <h4 class="mb-3">Alamat Pengiriman</h4>
                <form action="api.php" method="POST">
                    <input type="hidden" name="action" value="place_order">
                    <?php foreach ($selected_items as $item_id): ?>
                        <input type="hidden" name="selected_items[]" value="<?= htmlspecialchars($item_id) ?>">
                    <?php endforeach; ?>

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="customer_name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                        </div>
                        <div class="col-12">
                            <label for="phone" class="form-label">Nomor Telepon</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Alamat Lengkap</label>
                            <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                        </div>
                    </div>
                    <hr class="my-4">
                    <button class="w-100 btn btn-primary btn-lg" type="submit">Buat Pesanan & Lanjut Pembayaran</button>
                </form>
            </div>
        </div>
    </div>

    <footer class="bg-black text-white text-center p-3 mt-5">
        <p class="mb-0">&copy; <?= date('Y') ?> Digital Dream 2025. All Rights Reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>