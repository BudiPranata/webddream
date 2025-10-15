<?php // Nama File: dashboard.php
require 'config.php';

// Proteksi halaman, jika belum login atau sesi tidak lengkap, tendang ke index.php
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !isset($_SESSION['nama_lengkap'])) {
    session_destroy(); // Pastikan sesi bersih jika tidak lengkap
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
$nama_lengkap = $_SESSION['nama_lengkap'];
$user_id = $_SESSION['user_id'];
$id_cabang_karyawan = $_SESSION['id_cabang'] ?? null;
$shift_karyawan = $_SESSION['shift'] ?? ''; // Mengambil data shift dari session

// Ambil nama cabang tempat karyawan bertugas
$nama_cabang_karyawan = ''; 
if ($role == 'karyawan' && $id_cabang_karyawan) {
    $stmt = mysqli_prepare($conn, "SELECT nama_cabang FROM cabang WHERE id_cabang = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_cabang_karyawan);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($cabang_row = mysqli_fetch_assoc($result)) {
        $nama_cabang_karyawan = $cabang_row['nama_cabang'];
    }
}


// =======================================================
// =================== LOGIKA PROSES FORM & API ============
// =======================================================

// Cek untuk request API dari karyawan
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    $api_data = json_decode(file_get_contents('php://input'), true);
    if (isset($api_data['proses_pesanan'])) {
        $items = $api_data['items'];
        $total_harga = $api_data['total'];
        
        mysqli_begin_transaction($conn);
        try {
            $stmt1 = mysqli_prepare($conn, "INSERT INTO penjualan (id_user, id_cabang, total_harga) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt1, "iii", $user_id, $id_cabang_karyawan, $total_harga);
            mysqli_stmt_execute($stmt1);
            $id_penjualan_baru = mysqli_insert_id($conn);

            $stmt2 = mysqli_prepare($conn, "INSERT INTO detail_penjualan (id_penjualan, id_menu, quantity, subtotal) VALUES (?, ?, ?, ?)");
            foreach ($items as $item) {
                $id_menu = (int)$item['id'];
                $quantity = (int)$item['qty'];
                $subtotal = (int)$item['subtotal'];
                mysqli_stmt_bind_param($stmt2, "iiii", $id_penjualan_baru, $id_menu, $quantity, $subtotal);
                mysqli_stmt_execute($stmt2);
            }
            mysqli_commit($conn);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Pesanan berhasil diproses!']);
        } catch (mysqli_sql_exception $exception) {
            mysqli_rollback($conn);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Gagal memproses pesanan: ' . $exception->getMessage()]);
        }
        exit();
    }
}


$pesan_sukses = '';
$pesan_error = '';

// Ambil pesan sukses dari session jika ada, lalu hapus
if (isset($_SESSION['pesan_sukses'])) {
    $pesan_sukses = $_SESSION['pesan_sukses'];
    unset($_SESSION['pesan_sukses']);
}
// Ambil pesan error dari session jika ada, lalu hapus
if (isset($_SESSION['pesan_error'])) {
    $pesan_error = $_SESSION['pesan_error'];
    unset($_SESSION['pesan_error']);
}

// Proses Tambah Menu
if (isset($_POST['tambah_menu'])) {
    $nama_menu = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga = (int)$_POST['harga'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    $query = "INSERT INTO menu (nama_menu, kategori, harga, status) VALUES ('$nama_menu', '$kategori', $harga, '$status')";
    
    // Menggunakan try...catch untuk proses menu (Tambah)
    try {
        if (mysqli_query($conn, $query)) {
            $_SESSION['pesan_sukses'] = "Menu baru berhasil ditambahkan!";
        } else {
             $_SESSION['pesan_error'] = "Gagal menambahkan menu: " . mysqli_error($conn);
        }
    } catch (mysqli_sql_exception $e) {
        // Tangkap exception data truncated atau error lainnya
        if (strpos($e->getMessage(), 'Data truncated') !== false) {
             $_SESSION['pesan_error'] = "Gagal menambahkan menu: Nilai status tidak valid atau terlalu panjang untuk kolom database.";
        } else {
            $_SESSION['pesan_error'] = "Gagal menambahkan menu: " . $e->getMessage();
        }
    }
    
    header("Location: dashboard.php?tab=menu"); exit();
}

// Proses Edit Menu
if (isset($_POST['edit_menu'])) {
    $id_menu = (int)$_POST['id_menu'];
    $nama_menu = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga = (int)$_POST['harga'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    $query = "UPDATE menu SET nama_menu='$nama_menu', kategori='$kategori', harga=$harga, status='$status' WHERE id_menu=$id_menu";
    
    // Menggunakan try...catch untuk proses menu (Edit)
    try {
        if (mysqli_query($conn, $query)) {
            $_SESSION['pesan_sukses'] = "Menu berhasil diperbarui!";
        } else {
            $_SESSION['pesan_error'] = "Gagal memperbarui menu: " . mysqli_error($conn);
        }
    } catch (mysqli_sql_exception $e) {
        // Tangkap exception data truncated atau error lainnya
        if (strpos($e->getMessage(), 'Data truncated') !== false) {
             $_SESSION['pesan_error'] = "Gagal memperbarui menu: Nilai status tidak valid atau terlalu panjang untuk kolom database.";
        } else {
            $_SESSION['pesan_error'] = "Gagal memperbarui menu: " . $e->getMessage();
        }
    }
    
    header("Location: dashboard.php?tab=menu"); exit();
}




// Proses Tambah Karyawan
if (isset($_POST['tambah_karyawan'])) {
    $nama_lengkap_new = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username_new = mysqli_real_escape_string($conn, $_POST['username']);
    $password_new = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $id_cabang_new = (int)$_POST['id_cabang'];

    $query = "INSERT INTO users (nama_lengkap, username, password, role, id_cabang) VALUES ('$nama_lengkap_new', '$username_new', '$password_new', 'karyawan', $id_cabang_new)";
    
    // FIX: Menggunakan try...catch untuk menangani mysqli_sql_exception
    try {
        if (mysqli_query($conn, $query)) {
            $_SESSION['pesan_sukses'] = "Karyawan baru berhasil ditambahkan!";
        } else {
             // Ini dijalankan jika exception tidak diaktifkan, namun query gagal
             $_SESSION['pesan_error'] = "Gagal menambahkan karyawan: " . mysqli_error($conn);
        }
    } catch (mysqli_sql_exception $e) {
        // Tangkap exception, lalu periksa kodenya
        if ($e->getCode() == 1062) { // 1062 adalah kode untuk Duplicate entry
            $_SESSION['pesan_error'] = "Gagal menambahkan karyawan: Username **{$username_new}** sudah digunakan. Mohon gunakan username lain.";
        } else {
            $_SESSION['pesan_error'] = "Gagal menambahkan karyawan: " . $e->getMessage();
        }
    }
    
    header("Location: dashboard.php?tab=karyawan"); 
    exit();
}

// Proses Edit Karyawan
if (isset($_POST['edit_karyawan'])) {
    $id_user_edit = (int)$_POST['id_user'];
    $nama_lengkap_edit = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username_edit = mysqli_real_escape_string($conn, $_POST['username']);
    $id_cabang_edit = (int)$_POST['id_cabang'];

    $query = "UPDATE users SET nama_lengkap='$nama_lengkap_edit', username='$username_edit', id_cabang=$id_cabang_edit WHERE id_user=$id_user_edit";
    
    // FIX: Menggunakan try...catch untuk menangani mysqli_sql_exception
    try {
        if (mysqli_query($conn, $query)) {
            $_SESSION['pesan_sukses'] = "Data karyawan berhasil diperbarui!";
        } else {
             // Ini dijalankan jika exception tidak diaktifkan, namun query gagal
             $_SESSION['pesan_error'] = "Gagal memperbarui data karyawan: " . mysqli_error($conn);
        }
    } catch (mysqli_sql_exception $e) {
        // Tangkap exception, lalu periksa kodenya
        if ($e->getCode() == 1062) { // 1062 adalah kode untuk Duplicate entry
            $_SESSION['pesan_error'] = "Gagal memperbarui data karyawan: Username **{$username_edit}** sudah digunakan oleh pengguna lain.";
        } else {
            $_SESSION['pesan_error'] = "Gagal memperbarui data karyawan: " . $e->getMessage();
        }
    }
    
    header("Location: dashboard.php?tab=karyawan"); exit();
}

// Proses Hapus Karyawan (Soft Delete)
if (isset($_GET['action']) && $_GET['action'] == 'hapus_karyawan') {
    $id_user_hapus = (int)$_GET['id'];
    $query = "UPDATE users SET status = 'nonaktif' WHERE id_user = ?";
    $stmt_hapus = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt_hapus, 'i', $id_user_hapus);
    if (mysqli_stmt_execute($stmt_hapus)) {
        $_SESSION['pesan_sukses'] = "Karyawan berhasil dinonaktifkan.";
    } else {
        $_SESSION['pesan_error'] = "Gagal menonaktifkan karyawan.";
    }
    header("Location: dashboard.php?tab=karyawan"); exit();
}

// LOGIKA FILTER DAN DATA LAPORAN
$filter_tgl_mulai = $_GET['tgl_mulai'] ?? '';
$filter_tgl_selesai = $_GET['tgl_selesai'] ?? '';
$filter_cabang = $_GET['id_cabang'] ?? '';
$filter_karyawan = $_GET['id_karyawan'] ?? '';

// Base WHERE clause
$where_clauses = [];
$params = [];
$types = '';
if (!empty($filter_tgl_mulai)) { $where_clauses[] = "DATE(p.waktu_pesan) >= ?"; $params[] = $filter_tgl_mulai; $types .= 's'; }
if (!empty($filter_tgl_selesai)) { $where_clauses[] = "DATE(p.waktu_pesan) <= ?"; $params[] = $filter_tgl_selesai; $types .= 's'; }
if (!empty($filter_cabang)) { $where_clauses[] = "p.id_cabang = ?"; $params[] = $filter_cabang; $types .= 'i'; }
if (!empty($filter_karyawan)) { $where_clauses[] = "p.id_user = ?"; $params[] = $filter_karyawan; $types .= 'i'; }
$where_sql = !empty($where_clauses) ? " WHERE " . implode(' AND ', $where_clauses) : "";

// Data untuk Tabel Laporan
$sql_penjualan = "SELECT p.*, u.nama_lengkap, c.nama_cabang FROM penjualan p LEFT JOIN users u ON p.id_user = u.id_user JOIN cabang c ON p.id_cabang = c.id_cabang" . $where_sql . " ORDER BY p.waktu_pesan DESC";
$stmt_penjualan = mysqli_prepare($conn, $sql_penjualan);
if (!empty($params)) { mysqli_stmt_bind_param($stmt_penjualan, $types, ...$params); }
mysqli_stmt_execute($stmt_penjualan);
$penjualan_result = mysqli_stmt_get_result($stmt_penjualan);

// Data untuk Ringkasan
$total_omset = 0;
$total_transaksi = 0;
$sql_ringkasan = "SELECT SUM(p.total_harga) as total_omset, COUNT(p.id_penjualan) as total_transaksi FROM penjualan p" . $where_sql;
$stmt_ringkasan = mysqli_prepare($conn, $sql_ringkasan);
if (!empty($params)) { mysqli_stmt_bind_param($stmt_ringkasan, $types, ...$params); }
mysqli_stmt_execute($stmt_ringkasan);
$ringkasan_result = mysqli_stmt_get_result($stmt_ringkasan);
if ($row = mysqli_fetch_assoc($ringkasan_result)) {
    $total_omset = $row['total_omset'] ?? 0;
    $total_transaksi = $row['total_transaksi'] ?? 0;
}

// Data Menu Terlaris
$menu_terlaris = [];
$sql_menu_terlaris = "SELECT m.nama_menu, SUM(dp.quantity) as total_qty FROM detail_penjualan dp JOIN menu m ON dp.id_menu = m.id_menu JOIN penjualan p ON dp.id_penjualan = p.id_penjualan" . $where_sql . " GROUP BY m.nama_menu ORDER BY total_qty DESC LIMIT 5";
$stmt_menu_terlaris = mysqli_prepare($conn, $sql_menu_terlaris);
if (!empty($params)) { mysqli_stmt_bind_param($stmt_menu_terlaris, $types, ...$params); }
mysqli_stmt_execute($stmt_menu_terlaris);
$menu_terlaris_result = mysqli_stmt_get_result($stmt_menu_terlaris);
while($row = mysqli_fetch_assoc($menu_terlaris_result)) { $menu_terlaris[] = $row; }

// Data untuk Grafik Penjualan per Cabang
$chart_labels = [];
$chart_data = [];
$sql_chart = "SELECT c.nama_cabang, SUM(p.total_harga) as total_omset FROM penjualan p JOIN cabang c ON p.id_cabang = c.id_cabang" . $where_sql . " GROUP BY c.nama_cabang ORDER BY total_omset DESC";
$stmt_chart = mysqli_prepare($conn, $sql_chart);
if (!empty($params)) { mysqli_stmt_bind_param($stmt_chart, $types, ...$params); }
mysqli_stmt_execute($stmt_chart);
$chart_result = mysqli_stmt_get_result($stmt_chart);
while($row = mysqli_fetch_assoc($chart_result)) {
    $chart_labels[] = $row['nama_cabang'];
    $chart_data[] = $row['total_omset'];
}


// Fungsi untuk logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - POS Ayam Geprek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#"></i>Ayam Geprek</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($nama_lengkap); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="?action=logout"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        
        <?php if ($pesan_sukses): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $pesan_sukses ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        <?php if ($pesan_error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $pesan_error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if ($role == 'admin'): ?>
            <!-- TAMPILAN ADMIN -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white"><h4 class="mb-0">Dashboard Admin</h4></div>
                <div class="card-body">
                    <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                        <li class="nav-item" role="presentation"><button class="nav-link" id="pills-ringkasan-tab" data-bs-toggle="pill" data-bs-target="#pills-ringkasan">Ringkasan Penjualan</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" id="pills-laporan-tab" data-bs-toggle="pill" data-bs-target="#pills-laporan">Laporan Penjualan</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" id="pills-menu-tab" data-bs-toggle="pill" data-bs-target="#pills-menu">Manajemen Menu</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" id="pills-karyawan-tab" data-bs-toggle="pill" data-bs-target="#pills-karyawan">Manajemen Karyawan</button></li>
                    </ul>
                       <div class="tab-content" id="pills-tabContent">
                        <div class="tab-pane fade" id="pills-ringkasan">
                            <h5>Ringkasan Progres Penjualan</h5>
                            <form class="row g-3 align-items-end mb-4" method="GET">
                                <input type="hidden" name="tab" value="ringkasan">
                                <div class="col-md-3"><label>Dari Tanggal</label><input type="date" name="tgl_mulai" class="form-control" value="<?= htmlspecialchars($filter_tgl_mulai) ?>"></div>
                                <div class="col-md-3"><label>Sampai Tanggal</label><input type="date" name="tgl_selesai" class="form-control" value="<?= htmlspecialchars($filter_tgl_selesai) ?>"></div>
                                <div class="col-md-2"><label>Cabang</label><select class="form-select" name="id_cabang"><option value="">Semua Cabang</option><?php $cabang_q_f1 = mysqli_query($conn, "SELECT * FROM cabang"); while($c = mysqli_fetch_assoc($cabang_q_f1)) { $selected = ($c['id_cabang'] == $filter_cabang) ? 'selected' : ''; echo "<option value='{$c['id_cabang']}' $selected>".htmlspecialchars($c['nama_cabang'])."</option>"; }?></select></div>
                                <div class="col-md-2"><label>Karyawan</label><select class="form-select" name="id_karyawan"><option value="">Semua Karyawan</option><?php $karyawan_q_f1 = mysqli_query($conn, "SELECT id_user, nama_lengkap FROM users WHERE role='karyawan' AND status = 'aktif'"); while($k = mysqli_fetch_assoc($karyawan_q_f1)) { $selected = ($k['id_user'] == $filter_karyawan) ? 'selected' : ''; echo "<option value='{$k['id_user']}' $selected>".htmlspecialchars($k['nama_lengkap'])."</option>"; }?></select></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
                            </form>
                            <hr>
                            <div class="row g-4">
                                <div class="col-md-4"><div class="card text-center h-100"><div class="card-body"><h6 class="card-subtitle mb-2 text-muted">Total Omzet</h6><h4 class="card-title">Rp <?= number_format($total_omset) ?></h4></div></div></div>
                                <div class="col-md-4"><div class="card text-center h-100"><div class="card-body"><h6 class="card-subtitle mb-2 text-muted">Jumlah Transaksi</h6><h4 class="card-title"><?= number_format($total_transaksi) ?></h4></div></div></div>
                                <div class="col-md-4"><div class="card h-100"><div class="card-body"><h6 class="card-subtitle mb-2 text-muted text-center">Menu Terlaris</h6><ul class="list-group list-group-flush"><?php if(empty($menu_terlaris)): ?><li class="list-group-item text-center">Tidak ada data</li><?php else: foreach($menu_terlaris as $menu): ?><li class="list-group-item d-flex justify-content-between align-items-center"><?= htmlspecialchars($menu['nama_menu']) ?><span class="badge bg-primary rounded-pill"><?= $menu['total_qty'] ?></span></li><?php endforeach; endif; ?></ul></div></div></div>
                                <div class="col-md-12 mt-4">
                                    <div class="card">
                                        <div class="card-header">Grafik Penjualan per Cabang</div>
                                        <div class="card-body">
                                            <div style="position: relative; height: 40vh;">
                                                <canvas id="chartPenjualanCabang"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="pills-laporan">
                            <h5>Filter Data Penjualan</h5>
                             <form class="row g-3 align-items-end mb-2" method="GET">
                                <input type="hidden" name="tab" value="laporan">
                                <div class="col-md-3"><label>Dari Tanggal</label><input type="date" name="tgl_mulai" class="form-control" value="<?= htmlspecialchars($filter_tgl_mulai) ?>"></div>
                                <div class="col-md-3"><label>Sampai Tanggal</label><input type="date" name="tgl_selesai" class="form-control" value="<?= htmlspecialchars($filter_tgl_selesai) ?>"></div>
                                <div class="col-md-2"><label>Cabang</label><select class="form-select" name="id_cabang"><option value="">Semua Cabang</option><?php $cabang_q = mysqli_query($conn, "SELECT * FROM cabang"); while($c = mysqli_fetch_assoc($cabang_q)) { $selected = ($c['id_cabang'] == $filter_cabang) ? 'selected' : ''; echo "<option value='{$c['id_cabang']}' $selected>".htmlspecialchars($c['nama_cabang'])."</option>"; }?></select></div>
                                <div class="col-md-2"><label>Karyawan</label><select class="form-select" name="id_karyawan"><option value="">Semua Karyawan</option><?php $karyawan_q_filter = mysqli_query($conn, "SELECT id_user, nama_lengkap FROM users WHERE role='karyawan' AND status = 'aktif'"); while($k = mysqli_fetch_assoc($karyawan_q_filter)) { $selected = ($k['id_user'] == $filter_karyawan) ? 'selected' : ''; echo "<option value='{$k['id_user']}' $selected>".htmlspecialchars($k['nama_lengkap'])."</option>"; }?></select></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
                            </form>
                             <div class="d-flex gap-2 mb-4">
                                <form action="export.php" method="GET" target="_blank">
                                    <input type="hidden" name="tgl_mulai" value="<?= htmlspecialchars($filter_tgl_mulai) ?>">
                                    <input type="hidden" name="tgl_selesai" value="<?= htmlspecialchars($filter_tgl_selesai) ?>">
                                    <input type="hidden" name="id_cabang" value="<?= htmlspecialchars($filter_cabang) ?>">
                                    <input type="hidden" name="id_karyawan" value="<?= htmlspecialchars($filter_karyawan) ?>">
                                    <button type="submit" class="btn btn-success"><i class="bi bi-download"></i> Unduh Laporan (Sesuai Filter)</button>
                                </form>
                                <a href="export.php?tgl_mulai=<?= date('Y-m-d') ?>&tgl_selesai=<?= date('Y-m-d') ?>" class="btn btn-info text-white" target="_blank"><i class="bi bi-download"></i> Unduh Laporan Hari Ini</a>
                            </div>
                            <hr>
                            <h5>Data Penjualan</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark"><tr><th>Waktu</th><th>Kasir</th><th>Cabang</th><th>Total</th><th>Aksi</th></tr></thead>
                                    <tbody>
                                        <?php mysqli_data_seek($penjualan_result, 0); // Reset pointer result set ?>
                                        <?php while($p = mysqli_fetch_assoc($penjualan_result)): ?>
                                        <tr class="align-middle">
                                            <td><?= date('d M Y, H:i', strtotime($p['waktu_pesan'])) ?></td>
                                            <td><?= htmlspecialchars($p['nama_lengkap'] ?? 'Karyawan Dihapus') ?></td>
                                            <td><?= htmlspecialchars($p['nama_cabang']) ?></td>
                                            <td>Rp <?= number_format($p['total_harga']) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info text-white" type="button" data-bs-toggle="collapse" data-bs-target="#detail-<?= $p['id_penjualan'] ?>">
                                                    <i class="bi bi-eye"></i> Detail
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="detail-<?= $p['id_penjualan'] ?>">
                                            <td colspan="5">
                                                <div class="p-3 bg-light border">
                                                    <h6>Detail Pesanan #<?= $p['id_penjualan'] ?></h6>
                                                    <?php
                                                    $id_penjualan_detail = $p['id_penjualan'];
                                                    $sql_detail_inline = "SELECT dp.quantity, m.nama_menu, m.harga 
                                                                             FROM detail_penjualan dp 
                                                                             JOIN menu m ON dp.id_menu = m.id_menu 
                                                                             WHERE dp.id_penjualan = ?";
                                                    $stmt_detail = mysqli_prepare($conn, $sql_detail_inline);
                                                    mysqli_stmt_bind_param($stmt_detail, 'i', $id_penjualan_detail);
                                                    mysqli_stmt_execute($stmt_detail);
                                                    $result_detail = mysqli_stmt_get_result($stmt_detail);
                                                    ?>
                                                    <table class="table table-sm table-bordered mb-0">
                                                        <thead class="table-secondary">
                                                            <tr><th>Nama Menu</th><th>Harga Satuan</th><th>Jumlah</th><th class="text-end">Subtotal</th></tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php while($detail = mysqli_fetch_assoc($result_detail)): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($detail['nama_menu']) ?></td>
                                                                <td>Rp <?= number_format($detail['harga']) ?></td>
                                                                <td><?= $detail['quantity'] ?></td>
                                                                <td class="text-end">Rp <?= number_format($detail['harga'] * $detail['quantity']) ?></td>
                                                            </tr>
                                                            <?php endwhile; mysqli_stmt_close($stmt_detail); ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                        <?php if(mysqli_num_rows($penjualan_result) == 0): ?>
                                            <tr><td colspan="5" class="text-center">Tidak ada data yang cocok dengan filter.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="pills-menu">
                            <h5>Daftar Menu</h5>
                            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#tambahMenuModal"><i class="bi bi-plus-circle"></i> Tambah Menu</button>
                            <div class="table-responsive"><table class="table table-striped table-hover"><thead class="table-dark"><tr><th>Nama Menu</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php $menu_q = mysqli_query($conn, "SELECT * FROM menu WHERE status != 'dihapus' ORDER BY nama_menu"); while($m = mysqli_fetch_assoc($menu_q)) { ?><tr><td><?= htmlspecialchars($m['nama_menu']) ?></td><td><?= ucfirst($m['kategori']) ?></td><td>Rp <?= number_format($m['harga']) ?></td><td><span class="badge bg-<?= $m['status'] == 'tersedia' ? 'success' : 'danger' ?>"><?= ucfirst($m['status']) ?></span></td><td><button class="btn btn-sm btn-warning btn-edit-menu" data-bs-toggle="modal" data-bs-target="#editMenuModal" data-id="<?= $m['id_menu'] ?>" data-nama="<?= htmlspecialchars($m['nama_menu']) ?>" data-kategori="<?= $m['kategori'] ?>" data-harga="<?= $m['harga'] ?>" data-status="<?= $m['status'] ?>"><i class="bi bi-pencil-square"></i></a></td></tr><?php } ?></tbody></table></div>
                        </div>
                        <div class="tab-pane fade" id="pills-karyawan">
                            <h5>Daftar Karyawan</h5>
                             <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#tambahKaryawanModal"><i class="bi bi-person-plus"></i> Tambah Karyawan</button>
                            <div class="table-responsive"><table class="table table-striped table-hover"><thead class="table-dark"><tr><th>Nama Lengkap</th><th>Username</th><th>Cabang Default</th><th>Aksi</th></tr></thead><tbody><?php $karyawan_q = mysqli_query($conn, "SELECT u.*, c.nama_cabang FROM users u JOIN cabang c ON u.id_cabang = c.id_cabang WHERE u.role='karyawan' AND u.status = 'aktif' ORDER BY u.nama_lengkap"); while($k = mysqli_fetch_assoc($karyawan_q)) { ?><tr><td><?= htmlspecialchars($k['nama_lengkap']) ?></td><td><?= htmlspecialchars($k['username']) ?></td><td><?= htmlspecialchars($k['nama_cabang']) ?></td><td><button class="btn btn-sm btn-warning btn-edit-karyawan" data-bs-toggle="modal" data-bs-target="#editKaryawanModal" data-id="<?= $k['id_user'] ?>" data-nama="<?= htmlspecialchars($k['nama_lengkap']) ?>" data-username="<?= htmlspecialchars($k['username']) ?>" data-cabang="<?= $k['id_cabang'] ?>"><i class="bi bi-pencil-square"></i></button> <a href="?action=hapus_karyawan&id=<?= $k['id_user'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menonaktifkan karyawan ini?')"><i class="bi bi-trash"></i></a></td></tr><?php } ?></tbody></table></div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- TAMPILAN KARYAWAN -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">Halaman Kasir</h4>
                <div class="d-flex gap-2">
                    <?php if (!empty($nama_cabang_karyawan)): ?>
                        <span class="badge bg-primary fs-6"><i class="bi bi-geo-alt-fill"></i> Bertugas di: <?= htmlspecialchars($nama_cabang_karyawan); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($shift_karyawan)): ?>
                        <span class="badge bg-info fs-6"><i class="bi bi-clock-fill"></i> Shift: <?= htmlspecialchars($shift_karyawan); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Pilih Menu</h5>
                            <input type="text" id="searchInput" class="form-control form-control-sm w-50" placeholder="Cari menu...">
                        </div>
                        <div class="card-body" style="max-height: 75vh; overflow-y: auto;">
                            <div class="row g-3">
                                <?php $menu_query = mysqli_query($conn, "SELECT * FROM menu WHERE status = 'tersedia' ORDER BY kategori, nama_menu"); while ($item = mysqli_fetch_assoc($menu_query)) { ?>
                                <div class="col-md-6 col-lg-4 card-menu-col">
                                    <div class="card h-100 card-menu" data-id="<?= $item['id_menu'] ?>" data-nama="<?= htmlspecialchars($item['nama_menu']) ?>" data-harga="<?= $item['harga'] ?>">
                                        <div class="card-body text-center d-flex flex-column">
                                            <h5 class="card-title"><?= htmlspecialchars($item['nama_menu']) ?></h5>
                                            <p class="card-text text-muted">Rp <?= number_format($item['harga']) ?></p>
                                            <button class="btn btn-sm btn-outline-warning w-100 stretched-link mt-auto">Tambah</button>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5"><div class="card border-0 shadow-sm sticky-top"><div class="card-header bg-dark text-white"><h5 class="mb-0">Pesanan Saat Ini</h5></div><div class="card-body"><div id="keranjang-pesanan" class="table-responsive"><table class="table"><thead><tr><th>Menu</th><th>Qty</th><th class="text-end">Subtotal</th><th></th></tr></thead><tbody id="keranjang-body"><tr id="keranjang-kosong"><td colspan="4" class="text-center text-muted">Keranjang masih kosong.</td></tr></tbody></table></div><hr><div class="d-flex justify-content-between fs-5 fw-bold"><span>TOTAL</span><span id="total-harga">Rp 0</span></div><div class="d-grid mt-3"><button id="btn-proses-pesanan" class="btn btn-success btn-lg"><i class="bi bi-cash-coin"></i> Proses Pesanan</button></div></div></div></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($role == 'admin'): ?>
    <!-- MODAL UNTUK ADMIN -->
    <div class="modal fade" id="tambahMenuModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Tambah Menu Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form method="POST"><div class="mb-3"><label>Nama Menu</label><input type="text" name="nama_menu" class="form-control" required></div><div class="mb-3"><label>Kategori</label><select name="kategori" class="form-select" required><option value="makanan">Makanan</option><option value="minuman">Minuman</option><option value="lainnya">Lainnya</option></select></div><div class="mb-3"><label>Harga</label><input type="number" name="harga" class="form-control" required></div><div class="mb-3"><label>Status</label><select name="status" class="form-select" required><option value="tersedia">Tersedia</option><option value="habis">Habis</option></select></div><button type="submit" name="tambah_menu" class="btn btn-primary">Simpan Menu</button></form></div></div></div></div>
    <div class="modal fade" id="editMenuModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Edit Menu</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form method="POST"><input type="hidden" name="id_menu" id="edit-id-menu"><div class="mb-3"><label>Nama Menu</label><input type="text" name="nama_menu" id="edit-nama-menu" class="form-control" required></div><div class="mb-3"><label>Kategori</label><select name="kategori" id="edit-kategori-menu" class="form-select" required><option value="makanan">Makanan</option><option value="minuman">Minuman</option><option value="lainnya">Lainnya</option></select></div><div class="mb-3"><label>Harga</label><input type="number" name="harga" id="edit-harga-menu" class="form-control" required></div><div class="mb-3"><label>Status</label><select name="status" id="edit-status-menu" class="form-select" required><option value="tersedia">Tersedia</option><option value="habis">Habis</option></select></div><button type="submit" name="edit_menu" class="btn btn-primary">Simpan Perubahan</button></form></div></div></div></div>
    <div class="modal fade" id="tambahKaryawanModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Tambah Karyawan Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form method="POST"><div class="mb-3"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" required></div><div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control" required></div><div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div><div class="mb-3"><label>Cabang Default</label><select name="id_cabang" class="form-select" required><?php $cabang_q_modal = mysqli_query($conn, "SELECT * FROM cabang"); while($c = mysqli_fetch_assoc($cabang_q_modal)) { echo "<option value='{$c['id_cabang']}'>".htmlspecialchars($c['nama_cabang'])."</option>"; } ?></select></div><button type="submit" name="tambah_karyawan" class="btn btn-primary">Simpan Karyawan</button></form></div></div></div></div>
    <div class="modal fade" id="editKaryawanModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Edit Karyawan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form method="POST"><input type="hidden" name="id_user" id="edit-id-user"><div class="mb-3"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" id="edit-nama-karyawan" class="form-control" required></div><div class="mb-3"><label>Username</label><input type="text" name="username" id="edit-username-karyawan" class="form-control" required></div><div class="mb-3"><label>Cabang Default</label><select name="id_cabang" id="edit-cabang-karyawan" class="form-select" required><?php $cabang_q_modal2 = mysqli_query($conn, "SELECT * FROM cabang"); while($c = mysqli_fetch_assoc($cabang_q_modal2)) { echo "<option value='{$c['id_cabang']}'>".htmlspecialchars($c['nama_cabang'])."</option>"; } ?></select></div><p class="text-muted small">Kosongkan password jika tidak ingin mengubahnya.</p><button type="submit" name="edit_karyawan" class="btn btn-primary">Simpan Perubahan</button></form></div></div></div></div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Logika untuk mengaktifkan tab yang benar setelah redirect atau filter
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab') || 'ringkasan';
        const tabElement = document.querySelector(`#pills-${tab}-tab`);
        if (tabElement) {
            new bootstrap.Tab(tabElement).show();
        }

        <?php if ($role == 'admin'): ?>
        // Logika untuk memperbarui URL di address bar saat tab diklik (tanpa me-refresh halaman)
        document.querySelectorAll('#pills-tab button[data-bs-toggle="pill"]').forEach(tabEl => {
            tabEl.addEventListener('shown.bs.tab', event => {
                const newTab = event.target.id.replace('-tab', '').replace('pills-', '');
                const newUrl = `${window.location.pathname}?tab=${newTab}`;
                window.history.replaceState({ path: newUrl }, '', newUrl);
            });
        });

        // Script untuk mengisi modal edit menu
        const editMenuModal = document.getElementById('editMenuModal');
        if(editMenuModal) {
            editMenuModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                document.getElementById('edit-id-menu').value = button.dataset.id;
                document.getElementById('edit-nama-menu').value = button.dataset.nama;
                document.getElementById('edit-kategori-menu').value = button.dataset.kategori;
                document.getElementById('edit-harga-menu').value = button.dataset.harga;
                document.getElementById('edit-status-menu').value = button.dataset.status;
            });
        }

        // Script untuk mengisi modal edit karyawan
        const editKaryawanModal = document.getElementById('editKaryawanModal');
        if(editKaryawanModal) {
            editKaryawanModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                document.getElementById('edit-id-user').value = button.dataset.id;
                document.getElementById('edit-nama-karyawan').value = button.dataset.nama;
                document.getElementById('edit-username-karyawan').value = button.dataset.username;
                document.getElementById('edit-cabang-karyawan').value = button.dataset.cabang;
            });
        }

        // Script untuk Chart.js
        const ctx = document.getElementById('chartPenjualanCabang');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [{
                        label: 'Total Omzet per Cabang',
                        data: <?= json_encode($chart_data) ?>,
                        backgroundColor: 'rgba(255, 193, 7, 0.5)',
                        borderColor: 'rgba(255, 193, 7, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value, index, values) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }
        <?php endif; ?>
    });
    </script>
    
    <?php if ($role == 'karyawan'): ?>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Script untuk pencarian menu
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const filter = this.value.toLowerCase().trim();
                const menuCols = document.querySelectorAll('.card-menu-col');
                
                menuCols.forEach(col => {
                    const menuName = col.querySelector('.card-menu').dataset.nama.toLowerCase();
                    if (menuName.includes(filter)) {
                        col.style.display = '';
                    } else {
                        col.style.display = 'none';
                    }
                });
            });
        }

        const keranjang = {};
        const keranjangBody = document.getElementById('keranjang-body');
        const keranjangKosong = document.getElementById('keranjang-kosong');
        const totalHargaEl = document.getElementById('total-harga');
        const btnProses = document.getElementById('btn-proses-pesanan');

        document.querySelectorAll('.card-menu').forEach(card => {
            card.addEventListener('click', () => {
                const id = card.dataset.id;
                keranjang[id] ? keranjang[id].qty++ : keranjang[id] = { id: id, nama: card.dataset.nama, harga: parseInt(card.dataset.harga), qty: 1 };
                renderKeranjang();
            });
        });
        
        function renderKeranjang() {
            keranjangBody.innerHTML = '';
            let total = 0;
            if (Object.keys(keranjang).length === 0) {
                keranjangBody.appendChild(keranjangKosong);
                btnProses.disabled = true;
            } else {
                 btnProses.disabled = false;
                 for (const id in keranjang) {
                    const item = keranjang[id];
                    const subtotal = item.harga * item.qty;
                    total += subtotal;
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td>${item.nama}</td><td class="d-flex align-items-center"><button class="btn btn-sm btn-secondary btn-qty" data-id="${id}" data-op="-1">-</button><span class="mx-2">${item.qty}</span><button class="btn btn-sm btn-secondary btn-qty" data-id="${id}" data-op="1">+</button></td><td class="text-end">Rp ${subtotal.toLocaleString('id-ID')}</td><td><button class="btn btn-sm btn-danger btn-hapus" data-id="${id}"><i class="bi bi-trash"></i></button></td>`;
                    keranjangBody.appendChild(tr);
                }
            }
            totalHargaEl.textContent = `Rp ${total.toLocaleString('id-ID')}`;
        }

        keranjangBody.addEventListener('click', (e) => {
            const target = e.target.closest('button');
            if (!target) return;
            const id = target.dataset.id;
            if (target.classList.contains('btn-qty')) {
                keranjang[id].qty += parseInt(target.dataset.op);
                if (keranjang[id].qty === 0) delete keranjang[id];
            } else if (target.classList.contains('btn-hapus')) {
                delete keranjang[id];
            }
            renderKeranjang();
        });

        btnProses.addEventListener('click', async () => {
            if (Object.keys(keranjang).length === 0) return alert('Keranjang kosong!');
            // NOTE: Penggunaan 'confirm' di sini adalah untuk demo. Dalam aplikasi nyata, gunakan modal kustom.
            if (!confirm('Apakah Anda yakin ingin memproses pesanan ini?')) return;

            const itemsToProcess = Object.values(keranjang).map(item => ({ id: item.id, qty: item.qty, subtotal: item.qty * item.harga }));
            const totalHarga = itemsToProcess.reduce((sum, item) => sum + item.subtotal, 0);

            try {
                const response = await fetch('dashboard.php', { method: 'POST', headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body: JSON.stringify({ proses_pesanan: true, items: itemsToProcess, total: totalHarga, }), });
                const result = await response.json();
                // NOTE: Penggunaan 'alert' di sini adalah untuk demo. Dalam aplikasi nyata, gunakan modal kustom.
                alert(result.message);
                if (result.status === 'success') {
                    Object.keys(keranjang).forEach(key => delete keranjang[key]);
                    renderKeranjang();
                }
            } catch (error) {
                // NOTE: Penggunaan 'alert' di sini adalah untuk demo. Dalam aplikasi nyata, gunakan modal kustom.
                alert('Terjadi kesalahan koneksi.');
                console.error('Error:', error);
            }
        });
        renderKeranjang();
    });
    </script>
    <?php endif; ?>
</body>
</html>