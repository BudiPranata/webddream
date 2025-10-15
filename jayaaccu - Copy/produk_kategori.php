<?php
require_once 'config.php';

// Validasi ID Kategori dari URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    set_flash_message('error', 'Kategori tidak valid.');
    redirect('index.php');
}
$category_id = $_GET['id'];

// Ambil nama kategori untuk judul halaman
$category_stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
$category_stmt->bind_param("i", $category_id);
$category_stmt->execute();
$category_result = $category_stmt->get_result();
if ($category_result->num_rows === 0) {
    set_flash_message('error', 'Kategori tidak ditemukan.');
    redirect('index.php');
}
$category = $category_result->fetch_assoc();
$category_name = $category['name'];

// Ambil detail membership pengguna saat ini (jika login)
$user_membership_details = null;
if (isset($_SESSION['loggedin'])) {
    $user_membership_details = get_user_membership_details($_SESSION['id'], $conn);
}

// Query untuk mengambil produk dalam kategori ini
$sql = "SELECT p.id, p.stock, p.image_url, p.prices, b.name as brand_name, t.name as type_name
        FROM products p 
        JOIN brands b ON p.brand_id = b.id 
        JOIN types t ON p.type_id = t.id 
        WHERE p.category_id = ?";

$stmt_products = $conn->prepare($sql);
if ($stmt_products === false) {
    die("Error preparing statement for products: " . htmlspecialchars($conn->error));
}
$stmt_products->bind_param("i", $category_id);
$stmt_products->execute();
$products = $stmt_products->get_result();

// --- Logika untuk Navbar ---
$total_cart_items = 0;
$is_member = false;
if (isset($_SESSION['loggedin'])) {
    $user_id_for_nav = $_SESSION['id'];
    $cart_stmt_nav = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    if ($cart_stmt_nav) {
        $cart_stmt_nav->bind_param("i", $user_id_for_nav);
        $cart_stmt_nav->execute();
        $cart_result_nav = $cart_stmt_nav->get_result()->fetch_assoc();
        $total_cart_items = $cart_result_nav['total'] ?? 0;
    }
    if ($user_membership_details && $user_membership_details['membership_status'] == 'approved') {
        $is_member = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori: <?= htmlspecialchars($category_name) ?> - Jaya Accu</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top">
        <div class="container">
            <img src="assets/logo.ico"><a class="navbar-brand ms-2 fw-bold fst-italic text-primary" href="index.php"><span class="text-danger">Jaya</span> Accu</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item me-2"><a class="nav-link" href="index.php">Beranda</a></li>
                    <?php if (isset($_SESSION['loggedin'])): ?>
                        
                        <li class="nav-item me-2"><a class="nav-link" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items ?></span></a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="pesanan_saya.php">Pesanan Saya</a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                        <li class="nav-item me-4"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="login.php#register">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4">Kategori: <?= htmlspecialchars($category_name) ?></h1>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            <?php if ($products->num_rows > 0): ?>
                <?php while ($product = $products->fetch_assoc()): ?>
                    <?php
                        $prices = json_decode($product['prices'], true);
                        $user_price = get_price_for_product($product['prices'], $user_membership_details);
                        $regular_price = $prices['regular'] ?? 0;
                    ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm">
                            <img src="<?= htmlspecialchars($product['image_url'] ?? 'https://placehold.co/600x400') ?>" class="card-img-top" alt="Gambar Produk" style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($product['brand_name'] . ' ' . $product['type_name']) ?></h5>
                                <h4 class="text-primary fw-bold">Rp <?= number_format($user_price, 0, ',', '.') ?></h4>
                                <?php if ($is_member && $regular_price > $user_price): ?>
                                    <p class="card-text text-muted small text-decoration-line-through">Rp <?= number_format($regular_price, 0, ',', '.') ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0 p-3">
                                <?php if ($product['stock'] > 0): ?>
                                    <form action="api.php" method="POST">
                                        <input type="hidden" name="action" value="add_to_cart">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <div class="input-group">
                                            <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?= $product['stock'] ?>">
                                            <button type="submit" class="btn btn-primary"><i class="bi bi-cart-plus"></i></button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100" disabled>Stok Habis</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <p class="mb-0">Belum ada produk untuk kategori ini.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <footer class="bg-black text-white text-center p-3 mt-5">
        <p class="mb-0">&copy; <?= date('Y') ?> Digital Dream 2025. All Rights Reserved.</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>