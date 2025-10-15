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


// Ambil item yang bisa diklaim (berdasarkan tanggal pesanan selesai)
$eligible_items_sql = "SELECT 
                            oi.id as order_item_id, 
                            o.completed_date, 
                            b.name as brand_name, 
                            t.name as type_name,
                            p.warranty_days
                        FROM order_items oi
                        JOIN orders o ON oi.order_id = o.id
                        JOIN products p ON oi.product_id = p.id
                        JOIN brands b ON p.brand_id = b.id
                        JOIN types t ON p.type_id = t.id
                        WHERE o.user_id = ? AND o.status = 'Completed' 
                        AND o.completed_date IS NOT NULL
                        AND DATE_ADD(o.completed_date, INTERVAL p.warranty_days DAY) >= CURDATE()
                        ORDER BY o.completed_date DESC";
$eligible_stmt = $conn->prepare($eligible_items_sql);
$eligible_stmt->bind_param("i", $user_id);
$eligible_stmt->execute();
$eligible_items = $eligible_stmt->get_result();

// Ambil riwayat klaim
$claims_history_sql = "SELECT wc.*, b.name as brand_name, t.name as type_name 
                       FROM warranty_claims wc
                       JOIN order_items oi ON wc.order_item_id = oi.id
                       JOIN products p ON oi.product_id = p.id
                       JOIN brands b ON p.brand_id = b.id
                       JOIN types t ON p.type_id = t.id
                       WHERE wc.user_id = ? ORDER BY wc.claim_date DESC";
$claims_stmt = $conn->prepare($claims_history_sql);
$claims_stmt->bind_param("i", $user_id);
$claims_stmt->execute();
$claims_history = $claims_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klaim Garansi - Jaya Accu</title>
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
                    <li class="nav-item me-2"><a class="nav-link active" href="garansi.php">Klaim Garansi</a></li>
                    <li class="nav-item me-4"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4">Klaim Garansi</h1>
        <?php display_flash_message(); ?>

        <div class="card shadow-sm mb-5">
            <div class="card-header"><h5>Ajukan Klaim Baru</h5></div>
            <div class="card-body">
                <p class="text-muted">Pilih produk dari pesanan "Completed" yang masih dalam masa garansi untuk mengajukan klaim.</p>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Produk</th><th>Tanggal Pembelian</th><th>Garansi Berakhir</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if($eligible_items->num_rows > 0): ?>
                                <?php while($item = $eligible_items->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['brand_name'] . ' ' . $item['type_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($item['completed_date'])) ?></td>
                                    <td><?= date('d M Y', strtotime($item['completed_date'] . ' + ' . $item['warranty_days'] . ' days')) ?></td>
                                    <td><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#claimModal" data-item-id="<?= $item['order_item_id'] ?>" data-product-name="<?= htmlspecialchars($item['brand_name'] . ' ' . $item['type_name']) ?>">Ajukan Klaim</button></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted">Tidak ada produk yang bisa diklaim saat ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
             <div class="card-header"><h5>Riwayat & Status Klaim Anda</h5></div>
             <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>Produk</th><th>Tanggal Klaim</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php if($claims_history->num_rows > 0): ?>
                                <?php while($claim = $claims_history->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($claim['brand_name'] . ' ' . $claim['type_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($claim['claim_date'])) ?></td>
                                    <td><?= nl2br(htmlspecialchars($claim['reason'])) ?></td>
                                    <td>
                                        <?php
                                            $status_map = [
                                                'pending' => ['class' => 'bg-warning text-dark', 'text' => 'Menunggu Persetujuan'],
                                                'approved' => ['class' => 'bg-info text-dark', 'text' => 'Disetujui, Kirim Barang'],
                                                'rejected' => ['class' => 'bg-danger', 'text' => 'Ditolak'],
                                                'shipped_to_seller' => ['class' => 'bg-primary', 'text' => 'Dikirim ke Penjual'],
                                                'received_by_seller' => ['class' => 'bg-secondary', 'text' => 'Diterima Penjual'],
                                                'shipped_to_customer' => ['class' => 'bg-primary', 'text' => 'Perbaikan Dikirim'],
                                                'completed' => ['class' => 'bg-success', 'text' => 'Selesai']
                                            ];
                                            $status_info = $status_map[$claim['status']] ?? ['class' => 'bg-dark', 'text' => 'Unknown'];
                                        ?>
                                        <span class="badge <?= $status_info['class'] ?>"><?= $status_info['text'] ?></span>
                                    </td>
                                    <td>
                                        <?php if ($claim['status'] == 'approved'): ?>
                                            <a href="api.php?action=ship_to_seller&id=<?= $claim['id'] ?>" class="btn btn-sm btn-primary" onclick="return confirm('Konfirmasi bahwa Anda akan mengirimkan barang ini ke penjual?')">Kirim ke Penjual</a>
                                        <?php elseif ($claim['status'] == 'shipped_to_customer'): ?>
                                            <a href="api.php?action=complete_warranty_claim&id=<?= $claim['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi barang garansi sudah Anda terima?')">Barang Diterima</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                 <tr><td colspan="5" class="text-center text-muted">Anda belum pernah mengajukan klaim.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
             </div>
        </div>
    </div>

    <!-- Modal Klaim -->
    <div class="modal fade" id="claimModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="api.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Formulir Klaim Garansi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="submit_warranty_claim">
                        <input type="hidden" name="order_item_id" id="modal_order_item_id">
                        <div class="mb-3">
                            <label class="form-label">Produk</label>
                            <input type="text" id="modal_product_name" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="reason" class="form-label">Alasan Klaim</label>
                            <textarea name="reason" id="reason" class="form-control" rows="4" required placeholder="Jelaskan masalah pada aki Anda secara detail..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const claimModal = document.getElementById('claimModal');
        if (claimModal) {
            claimModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                const itemId = button.getAttribute('data-item-id');
                const productName = button.getAttribute('data-product-name');
                const modalOrderItemIdInput = claimModal.querySelector('#modal_order_item_id');
                const modalProductNameInput = claimModal.querySelector('#modal_product_name');
                
                if(modalOrderItemIdInput) modalOrderItemIdInput.value = itemId;
                if(modalProductNameInput) modalProductNameInput.value = productName;
            });
        }
    </script>
</body>
</html>