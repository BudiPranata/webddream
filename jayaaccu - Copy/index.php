<?php
require_once 'config.php';

// Mengambil semua kategori untuk ditampilkan di halaman utama
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
}


// --- Logika untuk Navbar ---
$total_cart_items = 0;
$is_member = false;

if (isset($_SESSION['loggedin'])) {
    $user_id = $_SESSION['id'];
    // Ambil detail membership
    $user_membership_details_nav = get_user_membership_details($user_id, $conn);
    if ($user_membership_details_nav && $user_membership_details_nav['membership_status'] == 'approved') {
        $is_member = true;
    }
    // Ambil jumlah item keranjang
    $cart_stmt_nav = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    if ($cart_stmt_nav) {
        $cart_stmt_nav->bind_param("i", $user_id);
        $cart_stmt_nav->execute();
        $cart_result_nav = $cart_stmt_nav->get_result()->fetch_assoc();
        $total_cart_items = $cart_result_nav['total'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jaya Accu - Solusi Kebutuhan Aki Anda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <style>
        .category-card-link {
            text-decoration: none;
            color: inherit;
        }
        .category-card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 8px 8px 20px rgba(255, 0, 0, 0.12);
        }
        .category-card img {
            height: 200px;
            object-fit: cover;
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top shadow-lg">
        <div class="container">
            <img src="assets/logo.ico"><a class="navbar-brand ms-2 fw-bold fst-italic text-primary" href="index.php"><span class="text-danger">Jaya</span> Accu</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item me-2"><a class="nav-link active" href="index.php">Beranda</a></li>
                    <?php if (isset($_SESSION['loggedin'])): ?>
                       
                        <li class="nav-item me-2"><a class="nav-link" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items ?></span></a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="pesanan_saya.php">Pesanan Saya</a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                        <li class="nav-item me-4"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                        <li class="nav-item "><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login / Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="text-center mb-5">
            <h1 class="display-4">Pilih Kategori Aki</h1>
            <p class="lead text-muted">Kami menyediakan berbagai jenis aki untuk segala kebutuhan Anda.</p>
        </div>
        
        <?php display_flash_message(); ?>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 justify-content-center">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $category): ?>
                    <div class="col">
                        <a href="produk_kategori.php?id=<?= $category['id'] ?>" class="category-card-link">
                            <div class="card category-card h-100">
                                <img src="<?= htmlspecialchars($category['image_url'] ?? 'https://placehold.co/600x400') ?>" class="card-img-top" alt="<?= htmlspecialchars($category['name']) ?>">
                                <div class="card-body text-center">
                                    <h4 class="card-title"><?= htmlspecialchars($category['name']) ?></h4>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning text-center">Belum ada kategori yang tersedia.</div>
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