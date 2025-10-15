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

// Mengambil semua data pesanan
$orders = $conn->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - Admin Panel</title>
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
                    <li class="nav-item"><a class="nav-link active ms-3" href="admin_pesanan.php">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link ms-3" href="admin_produk.php">Produk</a></li>
                    <li class="nav-item">
                        <a class="nav-link ms-3" href="admin_pesan.php ">
                            Pesan <?php if ($total_unread_messages > 0): ?><span class="badge bg-danger rounded-pill"><?= $total_unread_messages ?></span><?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_laporan.php">Laporan</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_garansi.php">Garansi</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_datamaster.php">Data Master</a></li>
                </ul>
                <ul class="navbar-nav "><li class="nav-item "><a class="nav-link me-4 fw-bold text-danger" href="logout.php">Logout</a></li></ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4">Manajemen Pesanan</h2>
        <?php display_flash_message(); ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal Pesan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($orders && $orders->num_rows > 0): ?>
                                <?php while ($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $order['id'] ?></td>
                                    <td><?= htmlspecialchars($order['username']) ?></td>
                                    <td>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars($order['status']) ?></span></td>
                                    <td><?= date('d M Y H:i', strtotime($order['order_date'])) ?></td>
                                    <td>
                                        <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal" data-order-id="<?= $order['id'] ?>">
                                            <i class="bi bi-eye"></i> Detail
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada pesanan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Detail Pesanan -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pesanan #<span id="detailOrderId"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailModalBody">
                    <p class="text-center">Memuat detail...</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const detailModal = document.getElementById('detailModal');
        detailModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            const modalTitle = detailModal.querySelector('.modal-title #detailOrderId');
            const modalBody = detailModal.querySelector('#detailModalBody');
            
            modalTitle.textContent = orderId;
            modalBody.innerHTML = '<p class="text-center">Memuat detail...</p>';

            fetch(`api.php?action=get_order_details&id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const order = data.order;
                        const items = data.items;
                        let itemsHtml = '';
                        items.forEach(item => {
                            itemsHtml += `
                                <div class="row mb-2 align-items-center">
                                    <div class="col-2"><img src="${item.image_url || 'https://placehold.co/100'}" class="img-fluid rounded"></div>
                                    <div class="col-6">${item.brand_name} ${item.type_name}</div>
                                    <div class="col-2 text-center">x ${item.quantity}</div>
                                    <div class="col-2 text-end">Rp ${parseInt(item.price).toLocaleString('id-ID')}</div>
                                </div>`;
                        });

                        const proofHtml = order.payment_proof 
                            ? `<p><strong>Bukti Bayar:</strong> <a href="${order.payment_proof}" target="_blank" class="btn btn-sm btn-outline-primary">Lihat Gambar</a></p>` 
                            : '<p><strong>Bukti Bayar:</strong> <span class="badge bg-warning text-dark">Belum diunggah</span></p>';

                        const timelineHtml = `
                            <h6>Linimasa Pesanan:</h6>
                            <ul class="list-group list-group-flush">
                                ${order.order_date ? `<li class="list-group-item"><b>Dipesan:</b> ${new Date(order.order_date).toLocaleString('id-ID')}</li>` : ''}
                                ${order.processing_date ? `<li class="list-group-item"><b>Diproses:</b> ${new Date(order.processing_date).toLocaleString('id-ID')}</li>` : ''}
                                ${order.shipped_date ? `<li class="list-group-item"><b>Dikirim:</b> ${new Date(order.shipped_date).toLocaleString('id-ID')}</li>` : ''}
                                ${order.delivered_date ? `<li class="list-group-item"><b>Tiba:</b> ${new Date(order.delivered_date).toLocaleString('id-ID')}</li>` : ''}
                                ${order.completed_date ? `<li class="list-group-item"><b>Selesai:</b> ${new Date(order.completed_date).toLocaleString('id-ID')}</li>` : ''}
                            </ul>`;

                        modalBody.innerHTML = `
                            <h6>Informasi Pelanggan:</h6>
                            <p><strong>Nama:</strong> ${order.customer_name}<br>
                               <strong>Telepon:</strong> ${order.phone}<br>
                               <strong>Alamat:</strong> ${order.address}
                            </p>
                            <hr>
                            <h6>Item yang Dipesan:</h6>
                            ${itemsHtml}
                            <hr>
                            ${proofHtml}
                            <hr>
                            ${timelineHtml}
                            <hr>
                            <h6>Ubah Status Pesanan:</h6>
                            <form action="api.php" method="POST">
                                <input type="hidden" name="action" value="update_order_status">
                                <input type="hidden" name="order_id" value="${order.id}">
                                <div class="input-group">
                                    <select name="status" class="form-select">
                                        <option value="Pending" ${order.status==='Pending'?'selected':''}>Pending</option>
                                        <option value="Processing" ${order.status==='Processing'?'selected':''}>Processing</option>
                                        <option value="Shipped" ${order.status==='Shipped'?'selected':''}>Shipped</option>
                                        <option value="Delivered" ${order.status==='Delivered'?'selected':''}>Delivered</option>
                                        <option value="Completed" ${order.status==='Completed'?'selected':''}>Completed</option>
                                        <option value="Cancelled" ${order.status==='Cancelled'?'selected':''}>Cancelled</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </form>`;
                    } else {
                        modalBody.innerHTML = `<p class="text-center text-danger">${data.error || 'Gagal memuat data.'}</p>`;
                    }
                })
                .catch(error => {
                    modalBody.innerHTML = `<p class="text-center text-danger">Terjadi kesalahan saat mengambil data.</p>`;
                });
        });
    });
    </script>
</body>
</html>