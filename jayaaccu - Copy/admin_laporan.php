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

// Logika Filter Tanggal
$filter_all = isset($_GET['filter']) && $_GET['filter'] === 'all';
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// Base SQL queries
$summary_sql_base = "SELECT p.id, b.name as brand_name, t.name as type_name, SUM(oi.quantity) as total_quantity_sold, SUM(oi.quantity * oi.price) as total_revenue FROM order_items oi JOIN orders o ON oi.order_id = o.id JOIN products p ON oi.product_id = p.id JOIN brands b ON p.brand_id = b.id JOIN types t ON p.type_id = t.id";
$log_sql_base = "SELECT o.id as order_id, o.order_date, u.username, b.name as brand_name, t.name as type_name, oi.quantity, oi.price FROM order_items oi JOIN orders o ON oi.order_id = o.id JOIN users u ON o.user_id = u.id JOIN products p ON oi.product_id = p.id JOIN brands b ON p.brand_id = b.id JOIN types t ON p.type_id = t.id";

// Where clauses
$where_clause = " WHERE o.status NOT IN ('Pending', 'Cancelled')";
$params = [];
$types = "";

if (!$filter_all) {
    $start_date = $start_date ?: date('Y-m-01');
    $end_date = $end_date ?: date('Y-m-t');
    $end_date_for_query = $end_date . ' 23:59:59';
    $where_clause .= " AND o.order_date BETWEEN ? AND ?";
    $params = [$start_date, $end_date_for_query];
    $types = "ss";
}

// Finalize queries
$summary_sql = $summary_sql_base . $where_clause . " GROUP BY p.id, b.name, t.name ORDER BY total_quantity_sold DESC";
$log_sql = $log_sql_base . $where_clause . " ORDER BY o.order_date DESC";

// Execute summary query
$summary_stmt = $conn->prepare($summary_sql);
if (!$filter_all) {
    $summary_stmt->bind_param($types, ...$params);
}
$summary_stmt->execute();
$sales_data = $summary_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Execute log query
$log_stmt = $conn->prepare($log_sql);
if (!$filter_all) {
    $log_stmt->bind_param($types, ...$params);
}
$log_stmt->execute();
$transaction_log = $log_stmt->get_result()->fetch_all(MYSQLI_ASSOC);


// Menyiapkan data untuk Chart.js dan total pendapatan
$chart_labels = [];
$chart_data = [];
$grand_total_revenue = 0;
foreach ($sales_data as $sale) {
    $chart_labels[] = $sale['brand_name'] . ' ' . $sale['type_name'];
    $chart_data[] = $sale['total_quantity_sold'];
    $grand_total_revenue += $sale['total_revenue'];
}

// Kosongkan tanggal jika filter semua
if ($filter_all) {
    $start_date = '';
    $end_date = '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Admin Panel</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <li class="nav-item ms-3"><a class="nav-link active" href="admin_laporan.php">Laporan</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_garansi.php">Garansi</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_datamaster.php">Data Master</a></li>
                </ul>
                <ul class="navbar-nav "><li class="nav-item "><a class="nav-link me-4 fw-bold text-danger" href="logout.php">Logout</a></li></ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4">Laporan Penjualan</h2>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="admin_laporan.php" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label">Dari Tanggal</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label">Sampai Tanggal</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2">
                         <a href="admin_laporan.php?filter=all" class="btn btn-secondary w-100">Semua Tanggal</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Kartu Total Pendapatan -->
        <div class="card shadow-sm mb-4 bg-success text-white">
            <div class="card-body text-center">
                <h5 class="card-title">Total Pendapatan Terkumpul</h5>
                <h2 class="display-5 fw-bold">Rp <?= number_format($grand_total_revenue, 0, ',', '.') ?></h2>
                <small>
                    <?php if ($filter_all): ?>
                        Dari semua waktu
                    <?php else: ?>
                        Berdasarkan filter tanggal yang dipilih
                    <?php endif; ?>
                </small>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5>Grafik Produk Terlaris</h5></div>
            <div class="card-body">
                <div style="position: relative; height: 400px; width: 100%;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5>Ringkasan Penjualan Produk</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr><th>No</th><th>Nama Produk</th><th>Total Unit Terjual</th><th>Total Pendapatan</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sales_data)): ?>
                                <tr><td colspan="4" class="text-center text-muted">Tidak ada data penjualan pada rentang tanggal ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($sales_data as $index => $sale): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($sale['brand_name'] . ' ' . $sale['type_name']) ?></td>
                                        <td><?= $sale['total_quantity_sold'] ?> unit</td>
                                        <td>Rp <?= number_format($sale['total_revenue'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tabel Log Transaksi Penjualan -->
        <div class="card shadow-sm">
            <div class="card-header"><h5>Log Transaksi Penjualan</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Waktu Transaksi</th>
                                <th>Pelanggan</th>
                                <th>Produk</th>
                                <th>Jml</th>
                                <th>Harga Satuan</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transaction_log)): ?>
                                <tr><td colspan="7" class="text-center text-muted">Tidak ada transaksi pada rentang tanggal ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($transaction_log as $log): ?>
                                    <tr>
                                        <td>#<?= $log['order_id'] ?></td>
                                        <td><?= date('d M Y, H:i', strtotime($log['order_date'])) ?></td>
                                        <td><?= htmlspecialchars($log['username']) ?></td>
                                        <td><?= htmlspecialchars($log['brand_name'] . ' ' . $log['type_name']) ?></td>
                                        <td><?= $log['quantity'] ?></td>
                                        <td>Rp <?= number_format($log['price'], 0, ',', '.') ?></td>
                                        <td>Rp <?= number_format($log['price'] * $log['quantity'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('salesChart').getContext('2d');
            const salesChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_slice($chart_labels, 0, 10)) ?>, // Batasi 10 produk teratas
                    datasets: [{
                        label: 'Jumlah Unit Terjual',
                        data: <?= json_encode(array_slice($chart_data, 0, 10)) ?>,
                        backgroundColor: 'rgba(54, 162, 235, 0.6)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        title: {
                            display: true,
                            text: '10 Produk Terlaris'
                        }
                    }
                }
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>