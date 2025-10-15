<?php
require_once 'config.php';
if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}

$user_id = $_SESSION['id'];
// Ambil data pendaftaran user saat ini
$stmt = $conn->prepare("SELECT store_name, owner_name, ktp_image_path, membership_status, membership_type_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

// Failsafe jika data user tidak ditemukan
if (!$user_data) {
    set_flash_message('error', 'Terjadi kesalahan pada sesi Anda. Silakan login kembali.');
    redirect('logout.php');
}
$status = $user_data['membership_status'];

// --- Logika untuk Navbar ---
$total_cart_items = 0;
$is_member = false;

$cart_stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
if ($cart_stmt) {
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result()->fetch_assoc();
    $total_cart_items = $cart_result['total'] ?? 0;
}
if ($user_data['membership_status'] == 'approved') {
    $is_member = true;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership - Jaya Accu</title>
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
                   
                    <li class="nav-item me-2"><a class="nav-link" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items ?></span></a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="pesanan_saya.php">Pesanan Saya</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                    <li class="nav-item me-4"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="text-center mb-5">
            <h1 class="display-5">Program Membership Bengkel</h1>
            <p class="lead text-muted">Daftarkan usaha Anda untuk mendapatkan harga spesial. Gratis!</p>
        </div>

        <?php display_flash_message(); ?>

        <div class="card shadow-sm col-lg-8 mx-auto">
            <div class="card-body p-4">
                <?php if ($status == 'approved'): ?>
                    <div class="alert alert-success text-center">
                        <h4><i class="bi bi-check-circle-fill"></i> Pendaftaran Anda Telah Disetujui!</h4>
                        <p>Anda kini dapat menikmati harga spesial sesuai dengan tipe membership Anda saat berbelanja.</p>
                        <a href="index.php" class="btn btn-primary mt-2">Mulai Belanja</a>
                    </div>
                <?php elseif ($status == 'pending'): ?>
                    <div class="alert alert-info text-center">
                        <h4><i class="bi bi-hourglass-split"></i> Pendaftaran Anda Sedang Ditinjau</h4>
                        <p>Terima kasih telah mendaftar. Tim kami akan segera memvalidasi data Anda. Mohon tunggu konfirmasi dari admin.</p>
                    </div>
                <?php elseif ($status == 'rejected'): ?>
                     <div class="alert alert-danger text-center">
                        <h4><i class="bi bi-x-circle-fill"></i> Pendaftaran Anda Ditolak</h4>
                        <p>Mohon maaf, pendaftaran Anda belum dapat kami setujui. Silakan hubungi admin via chat untuk informasi lebih lanjut atau daftar ulang dengan data yang benar.</p>
                        <a href="api.php?action=reset_membership_application" class="btn btn-warning mt-2" onclick="return confirm('Ini akan menghapus data pendaftaran Anda sebelumnya. Anda yakin ingin mendaftar ulang?')">Daftar Ulang</a>
                    </div>
                <?php else: // Status 'none' atau yang lainnya ?>
                    <h4 class="card-title mb-4">Formulir Pendaftaran</h4>
                    <form action="api.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="apply_for_membership">
                        <div class="mb-3">
                            <label for="store_name" class="form-label">Nama Toko / Bengkel</label>
                            <input type="text" class="form-control" id="store_name" name="store_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="owner_name" class="form-label">Nama Pemilik</label>
                            <input type="text" class="form-control" id="owner_name" name="owner_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="ktp_image" class="form-label">Upload Foto KTP</label>
                            <input class="form-control" type="file" id="ktp_image" name="ktp_image" accept="image/jpeg, image/png" required>
                            <div class="form-text">Pastikan foto KTP terlihat jelas. Maksimal 2MB.</div>
                        </div>
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">Kirim Pendaftaran</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <footer class="bg-black text-white text-center p-3 mt-5">
        <p class="mb-0">&copy; <?= date('Y') ?> Digital Dream 2025. All Rights Reserved.</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>