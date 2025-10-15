<?php
require_once 'config.php';

if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}

if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    set_flash_message('ID Pesanan tidak valid.', 'danger');
    redirect('pesanan_saya.php');
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['id'];


// --- Logika untuk Navbar ---
$total_cart_items = 0;
$is_member = false;

// Ambil detail membership
    $user_membership_details_nav = get_user_membership_details($user_id, $conn);
    if ($user_membership_details_nav && $user_membership_details_nav['membership_status'] == 'approved') {
        $is_member = true;
    }

// Mengambil detail pesanan, memastikan pesanan milik pengguna yang sedang login
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    set_flash_message('Pesanan tidak ditemukan.', 'danger');
    redirect('pesanan_saya.php');
}

// Mendefinisikan urutan status pesanan
$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Completed'];
$current_status = $order['status'];
$current_status_index = array_search($current_status, $statuses);

// Menangani status di luar alur normal (misalnya 'Cancelled')
if ($current_status_index === false) {
    $current_status_index = -1; 
}
// Ambil jumlah item keranjang
    $cart_stmt_nav = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    if ($cart_stmt_nav) {
        $cart_stmt_nav->bind_param("i", $user_id);
        $cart_stmt_nav->execute();
        $cart_result_nav = $cart_stmt_nav->get_result()->fetch_assoc();
        $total_cart_items = $cart_result_nav['total'] ?? 0;
    }

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan #<?php echo htmlspecialchars($order_id); ?> - Jaya Accu</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .tracking-timeline {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            padding-top: 2rem;
            padding-bottom: 2rem;
        }
        .tracking-timeline::before {
            content: '';
            position: absolute;
            top: calc(2.5rem - 2px); /* Pusatkan garis di tengah ikon */
            left: 8%;
            right: 8%;
            height: 4px;
            background-color: #e0e0e0;
            z-index: 1;
        }
        .timeline-step {
            position: relative;
            z-index: 2;
            width: 18%;
            text-align: center;
        }
        .step-icon {
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
            background-color: #e0e0e0;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            border: 4px solid #f8f9fa; /* Warna background body */
            font-size: 1.5rem;
            transition: background-color 0.3s;
        }
        .step-label {
            font-weight: 500;
            color: #6c757d;
        }
        /* Status Selesai dan Aktif */
        .timeline-step.completed .step-icon {
            background-color: #198754; /* Bootstrap success */
        }
        .timeline-step.active .step-icon {
            background-color: #0d6efd; /* Bootstrap primary */
        }
        .timeline-step.active .step-label {
            font-weight: bold;
            color: #0d6efd;
        }
    </style>
</head>
<body class="bg-light">

    <!-- Navbar -->
   <nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top">
        <div class="container">
            <img src="assets/logo.ico"><a class="navbar-brand ms-2 fw-bold fst-italic text-primary" href="index.php"><span class="text-danger">Jaya</span> Accu</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item me-2"><a class="nav-link" href="index.php">Beranda</a></li>
                    <?php if (isset($_SESSION['loggedin'])): ?>
                        
                        <li class="nav-item me-2"><a class="nav-link" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items ?></span></a></li>
                        <li class="nav-item me-2"><a class="nav-link active" href="pesanan_saya.php">Pesanan Saya</a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item me-4"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="login.php#register">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0">Lacak Pesanan #<?php echo htmlspecialchars($order_id); ?></h3>
            </div>
            <div class="card-body p-4 p-md-5">
                <h5 class="mb-4">Status Saat Ini: <span class="badge bg-success fs-6"><?php echo htmlspecialchars($current_status); ?></span></h5>
                
                <div class="tracking-timeline">
                    <!--  -->
                    <div class="timeline-step <?php echo ($current_status_index >= 0) ? 'completed' : ''; ?> <?php echo ($current_status == 'Pending') ? 'active' : ''; ?>">
                        <div class="step-icon"><i class="bi bi-receipt"></i></div>
                        <div class="step-label">Pesanan Dibuat</div>
                    </div>
                    
                    <div class="timeline-step <?php echo ($current_status_index >= 1) ? 'completed' : ''; ?> <?php echo ($current_status == 'Processing') ? 'active' : ''; ?>">
                        <div class="step-icon"><i class="bi bi-wallet2"></i></div>
                        <div class="step-label">Diproses</div>
                    </div>

                    <div class="timeline-step <?php echo ($current_status_index >= 2) ? 'completed' : ''; ?> <?php echo ($current_status == 'Shipped') ? 'active' : ''; ?>">
                        <div class="step-icon"><i class="bi bi-truck"></i></div>
                        <div class="step-label">Dikirim</div>
                    </div>

                    <div class="timeline-step <?php echo ($current_status_index >= 3) ? 'completed' : ''; ?> <?php echo ($current_status == 'Delivered') ? 'active' : ''; ?>">
                        <div class="step-icon"><i class="bi bi-box-seam"></i></div>
                        <div class="step-label">Tiba</div>
                    </div>
                    
                    <div class="timeline-step <?php echo ($current_status_index >= 4) ? 'completed' : ''; ?> <?php echo ($current_status == 'Completed') ? 'active' : ''; ?>">
                        <div class="step-icon"><i class="bi bi-check-circle-fill"></i></div>
                        <div class="step-label">Selesai</div>
                    </div>
                </div>

                <div class="mt-4 text-center">
                    <a href="pesanan_saya.php" class="btn btn-outline-primary"><i class="bi bi-arrow-left"></i> Kembali ke Riwayat Pesanan</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>