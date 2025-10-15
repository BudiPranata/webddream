<?php
require_once 'config.php';

if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}

$user_id = $_SESSION['id'];

// --- Logika untuk Navbar ---
$total_cart_items = 0;
$is_member = false;
$user_membership_details_nav = get_user_membership_details($user_id, $conn);
if ($user_membership_details_nav && $user_membership_details_nav['membership_status'] == 'approved') {
    $is_member = true;
}
$cart_stmt_nav = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
if ($cart_stmt_nav) {
    $cart_stmt_nav->bind_param("i", $user_id);
    $cart_stmt_nav->execute();
    $cart_result_nav = $cart_stmt_nav->get_result()->fetch_assoc();
    $total_cart_items = $cart_result_nav['total'] ?? 0;
}


// Query utama untuk mengambil daftar pesanan
$sql_orders = "SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC";
$stmt_orders = $conn->prepare($sql_orders);

if ($stmt_orders === false) {
    die("Error preparing statement for orders: " . htmlspecialchars($conn->error));
}

$stmt_orders->bind_param("i", $user_id);
$stmt_orders->execute();
$orders = $stmt_orders->get_result();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Jaya Accu</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top">
        <div class="container">
            <img src="assets/logo.ico"><a class="navbar-brand ms-2 fw-bold fst-italic text-primary" href="index.php"><span class="text-danger">Jaya</span> Accu</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item me-2"><a class="nav-link" href="index.php">Beranda</a></li>
                   
                    <li class="nav-item me-2"><a class="nav-link" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items ?></span></a></li>
                    <li class="nav-item me-2"><a class="nav-link active" href="pesanan_saya.php">Pesanan Saya</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                    <li class="nav-item me-4"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4">Riwayat Pesanan Anda</h1>
        <?php display_flash_message(); ?>

        <?php if ($orders->num_rows > 0): ?>
            <?php while ($order = $orders->fetch_assoc()): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <strong>Pesanan #<?= htmlspecialchars($order['id']) ?></strong>
                            <small class="text-muted d-block">Tanggal: <?= date('d M Y, H:i', strtotime($order['order_date'])) ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary fs-6"><?= htmlspecialchars($order['status']) ?></span>
                            <strong class="ms-3 d-block d-sm-inline-block mt-1 mt-sm-0">Total: Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong>
                        </div>
                    </div>
                    <div class="card-body">
                        <h6>Detail Produk:</h6>
                        <?php
                        $sql_items = "SELECT oi.quantity, oi.price, p.image_url, b.name as brand_name, t.name as type_name
                                      FROM order_items oi
                                      JOIN products p ON oi.product_id = p.id
                                      JOIN brands b ON p.brand_id = b.id
                                      JOIN types t ON p.type_id = t.id
                                      WHERE oi.order_id = ?";
                        $stmt_items = $conn->prepare($sql_items);
                        
                        if ($stmt_items === false) {
                            echo "<div class='alert alert-danger'>Error memuat detail produk: " . htmlspecialchars($conn->error) . "</div>";
                        } else {
                            $stmt_items->bind_param("i", $order['id']);
                            $stmt_items->execute();
                            $items = $stmt_items->get_result();

                            while ($item = $items->fetch_assoc()):
                        ?>
                        <div class="row mb-2 align-items-center">
                            <div class="col-2 col-md-1"><img src="<?= htmlspecialchars($item['image_url'] ?? 'https://placehold.co/100x100') ?>" class="img-fluid rounded"></div>
                            <div class="col-10 col-md-7"><?= htmlspecialchars($item['brand_name'] . ' ' . $item['type_name']) ?></div>
                            <div class="col-6 col-md-2">x <?= $item['quantity'] ?></div>
                            <div class="col-6 col-md-2 text-end">Rp <?= number_format($item['price'], 0, ',', '.') ?></div>
                        </div>
                        <?php 
                            endwhile; 
                            $stmt_items->close();
                        }
                        ?>
                    </div>
                    <div class="card-footer bg-light text-end">
                        <?php if ($order['status'] == 'Pending'): ?>
                            <a href="upload_payment.php?order_id=<?= $order['id'] ?>" class="btn btn-success">Konfirmasi Pembayaran</a>
                        <?php endif; ?>
                        
                        <?php if (in_array($order['status'], ['Processing', 'Shipped', 'Delivered'])): ?>
                            <a href="lacak_pesanan.php?order_id=<?= $order['id'] ?>" class="btn btn-info">Lacak Pesanan</a>
                        <?php endif; ?>

                        <?php if (in_array($order['status'], ['Shipped', 'Delivered'])): ?>
                            <a href="api.php?action=confirm_delivery&order_id=<?= $order['id'] ?>" class="btn btn-primary" onclick="return confirm('Apakah Anda yakin pesanan ini sudah sampai?')">Pesanan Diterima</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <p class="mb-0">Anda belum memiliki riwayat pesanan.</p>
                <a href="index.php" class="btn btn-primary mt-3">Mulai Belanja</a>
            </div>
        <?php endif; ?>
    </div>

    <footer class="bg-black text-white text-center p-3 mt-5">
        <p class="mb-0">&copy; <?= date('Y') ?> Digital Dream 2025. All Rights Reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>