<?php
require_once 'config.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    redirect('login.php');
}

// Mengambil data untuk badge notifikasi pesan
$unread_stmt = $conn->prepare("SELECT COUNT(*) as total_unread FROM chat_messages WHERE receiver_id = ? AND is_read = 0");
$total_unread_messages = 0;
if ($unread_stmt) {
    $admin_id = $_SESSION['id'];
    $unread_stmt->bind_param("i", $admin_id);
    $unread_stmt->execute();
    $unread_result = $unread_stmt->get_result()->fetch_assoc();
    $total_unread_messages = $unread_result['total_unread'] ?? 0;
    $unread_stmt->close();
}


// Ambil semua klaim garansi
$claims_sql = "SELECT wc.*, u.username, b.name as brand_name, t.name as type_name, o.order_date
               FROM warranty_claims wc
               JOIN users u ON wc.user_id = u.id
               JOIN order_items oi ON wc.order_item_id = oi.id
               JOIN orders o ON oi.order_id = o.id
               JOIN products p ON oi.product_id = p.id
               JOIN brands b ON p.brand_id = b.id
               JOIN types t ON p.type_id = t.id
               ORDER BY wc.claim_date DESC";
$claims = $conn->query($claims_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Garansi - Admin Panel</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand ms-5" href="admin_pesanan.php">Admin Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link ms-3" href="admin_pesanan.php">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link ms-3" href="admin_produk.php">Produk</a></li>
                    <li class="nav-item">
                        <a class="nav-link ms-3" href="admin_pesan.php ">
                            Pesan <?php if ($total_unread_messages > 0): ?><span class="badge bg-danger rounded-pill"><?= $total_unread_messages ?></span><?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_laporan.php">Laporan</a></li>
                    <li class="nav-item ms-3"><a class="nav-link active" href="admin_garansi.php">Garansi</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_datamaster.php">Data Master</a></li>
                </ul>
                <ul class="navbar-nav "><li class="nav-item "><a class="nav-link me-4 fw-bold text-danger" href="logout.php">Logout</a></li></ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4">Manajemen Klaim Garansi</h2>
        <?php display_flash_message(); ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal Klaim</th>
                                <th>Pengguna & Produk</th>
                                <th>Alasan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($claims->num_rows > 0): ?>
                                <?php while($claim = $claims->fetch_assoc()): ?>
                                <tr>
                                    <td><?= date('d M Y, H:i', strtotime($claim['claim_date'])) ?></td>
                                    <td>
                                        <?= htmlspecialchars($claim['username']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($claim['brand_name'] . ' ' . $claim['type_name']) ?></small>
                                    </td>
                                    <td><?= nl2br(htmlspecialchars($claim['reason'])) ?></td>
                                    <td>
                                        <?php
                                            $status_map = [
                                                'pending' => ['class' => 'bg-warning text-dark', 'text' => 'Menunggu Persetujuan'],
                                                'approved' => ['class' => 'bg-info text-dark', 'text' => 'Disetujui (Menunggu Dikirim Pembeli)'],
                                                'rejected' => ['class' => 'bg-danger', 'text' => 'Ditolak'],
                                                'shipped_to_seller' => ['class' => 'bg-primary', 'text' => 'Dikirim ke Penjual'],
                                                'received_by_seller' => ['class' => 'bg-success', 'text' => 'Diterima Penjual'],
                                                'shipped_to_customer' => ['class' => 'bg-primary', 'text' => 'Perbaikan Dikirim'],
                                                'completed' => ['class' => 'bg-dark', 'text' => 'Selesai']
                                            ];
                                            $status_info = $status_map[$claim['status']] ?? ['class' => 'bg-secondary', 'text' => 'Unknown'];
                                        ?>
                                        <span class="badge <?= $status_info['class'] ?>"><?= $status_info['text'] ?></span>
                                    </td>
                                    <td>
                                        <?php if ($claim['status'] == 'pending'): ?>
                                            <a href="api.php?action=approve_warranty&id=<?= $claim['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Setujui klaim ini?')">Setujui</a>
                                            <a href="api.php?action=reject_warranty&id=<?= $claim['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tolak klaim ini?')">Tolak</a>
                                        <?php elseif ($claim['status'] == 'shipped_to_seller'): ?>
                                            <a href="api.php?action=receive_from_customer&id=<?= $claim['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi barang garansi sudah diterima?')">Barang Diterima</a>
                                        <?php elseif ($claim['status'] == 'received_by_seller'): ?>
                                            <a href="api.php?action=ship_repaired_to_customer&id=<?= $claim['id'] ?>" class="btn btn-sm btn-primary" onclick="return confirm('Konfirmasi barang perbaikan sudah dikirim kembali ke pelanggan?')">Kirim Perbaikan</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center text-muted">Belum ada klaim garansi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>