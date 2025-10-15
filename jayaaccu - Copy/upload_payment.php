<?php
require_once 'config.php';

if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}

// Pastikan ada order_id yang valid di URL
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    set_flash_message('ID Pesanan tidak valid.', 'danger');
    redirect('pesanan_saya.php');
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['id'];

// Verifikasi bahwa order ini milik user yang sedang login
$stmt = $conn->prepare(
    "SELECT o.id, o.total_amount, o.status FROM orders o 
     WHERE o.id = ? AND o.user_id = ?"
);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    set_flash_message('Pesanan tidak ditemukan atau Anda tidak memiliki akses.', 'danger');
    redirect('pesanan_saya.php');
}

// PERUBAHAN: Memeriksa status pesanan. Hanya pesanan dengan status 'Pending' yang bisa diunggah bukti bayarnya.
// Ini mencegah pengguna mengunggah ulang bukti untuk pesanan yang sudah diproses.
if ($order['status'] !== 'Pending') {
     set_flash_message('Anda tidak dapat mengunggah bukti untuk pesanan ini karena statusnya bukan "Pending".', 'warning');
     redirect('pesanan_saya.php');
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unggah Bukti Pembayaran - Jaya Accu</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Konfirmasi Pembayaran</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php display_flash_message(); ?>
                        
                        <div class="alert alert-info">
                            <h5 class="alert-heading">Detail Pesanan #<?php echo htmlspecialchars($order['id']); ?></h5>
                            <p>Total yang harus dibayar: <strong>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></p>
                            <hr>
                            <p class="mb-0">Silakan transfer ke rekening berikut dan unggah bukti transfer Anda.</p>
                            <ul class="list-unstyled mt-2">
                                <li><strong>Bank BCA:</strong> 123-456-7890 (a.n. Jaya Accu)</li>
                                <li><strong>Bank Mandiri:</strong> 098-765-4321 (a.n. Jaya Accu)</li>
                            </ul>
                        </div>
                        
                        <!-- PENTING: Penambahan enctype="multipart/form-data" -->
                        <form action="api.php" method="POST" enctype="multipart/form-data">
                            
                            <!-- Input tersembunyi untuk memberi tahu api.php aksi apa yang harus dilakukan -->
                            <input type="hidden" name="action" value="upload_payment_proof">
                            
                            <!-- Input tersembunyi untuk ID pesanan -->
                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order_id); ?>">
                            
                            <div class="mb-3">
                                <label for="payment_proof" class="form-label">Pilih Bukti Transfer (JPG, PNG, PDF)</label>
                                <input class="form-control" type="file" id="payment_proof" name="payment_proof" required>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-upload"></i> Kirim Konfirmasi
                                </button>
                                <a href="pesanan_saya.php" class="btn btn-outline-secondary">Kembali ke Pesanan Saya</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>