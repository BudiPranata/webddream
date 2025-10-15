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

// 1. Ambil pendaftar yang masih 'pending'
$applications_stmt = $conn->prepare("SELECT id, username, email, store_name, owner_name, ktp_image_path FROM users WHERE membership_status = 'pending'");
$applications_stmt->execute();
$applications = $applications_stmt->get_result();

// 2. Ambil riwayat member (approved/rejected)
$history_stmt = $conn->prepare("
    SELECT u.id, u.username, u.email, u.store_name, u.membership_status, mt.name as type_name, u.membership_type_id
    FROM users u
    LEFT JOIN membership_types mt ON u.membership_type_id = mt.id
    WHERE u.membership_status IN ('approved', 'rejected')
    ORDER BY u.username ASC
");
$history_stmt->execute();
$history = $history_stmt->get_result();


// 3. Ambil semua tipe membership untuk dropdown
$types_stmt = $conn->query("SELECT * FROM membership_types ORDER BY name ASC");
$membership_types = $types_stmt->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Membership - Admin Panel</title>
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
                    <li class="nav-item"><a class="nav-link  ms-3" href="admin_produk.php">Produk</a></li>
                    <li class="nav-item"><a class="nav-link active ms-3" href="admin_membership.php">Membership</a></li>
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
        <!-- Bagian Validasi Pendaftaran -->
        <h2 class="mb-4">Validasi Pendaftaran Membership</h2>
        <?php display_flash_message(); ?>
        <div class="card shadow-sm mb-5">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Pengguna</th>
                                <th>Toko & Pemilik</th>
                                <th>KTP</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($applications->num_rows > 0): ?>
                                <?php while($app = $applications->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($app['username']) ?> <br><small class="text-muted"><?= htmlspecialchars($app['email']) ?></small></td>
                                    <td><?= htmlspecialchars($app['store_name']) ?> <br><small class="text-muted"><?= htmlspecialchars($app['owner_name']) ?></small></td>
                                    <td><a href="<?= htmlspecialchars($app['ktp_image_path']) ?>" target="_blank" class="btn btn-sm btn-outline-info">Lihat KTP</a></td>
                                    <td>
                                        <form action="api.php" method="POST" class="d-inline-flex">
                                            <input type="hidden" name="action" value="approve_membership">
                                            <input type="hidden" name="user_id" value="<?= $app['id'] ?>">
                                            <select name="membership_type_id" class="form-select form-select-sm me-2" required>
                                                <option value="" disabled selected>Pilih Tipe</option>
                                                <?php foreach($membership_types as $type): ?>
                                                    <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                                        </form>
                                        <a href="api.php?action=reject_membership&user_id=<?= $app['id'] ?>" class="btn btn-sm btn-danger ms-2" onclick="return confirm('Yakin ingin menolak pendaftaran ini?')">Tolak</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted">Tidak ada pendaftaran yang menunggu validasi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Bagian Riwayat & Kelola Membership -->
        <h2 class="mb-4">Riwayat & Kelola Member</h2>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Pengguna</th>
                                <th>Nama Toko</th>
                                <th>Status</th>
                                <th>Tipe Saat Ini</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($history->num_rows > 0): ?>
                                <?php while($member = $history->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($member['username']) ?> <br><small class="text-muted"><?= htmlspecialchars($member['email']) ?></small></td>
                                    <td><?= htmlspecialchars($member['store_name']) ?></td>
                                    <td>
                                        <?php if ($member['membership_status'] == 'approved'): ?>
                                            <span class="badge bg-success">Disetujui</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($member['type_name'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($member['membership_status'] == 'approved'): ?>
                                            <form action="api.php" method="POST" class="d-inline-flex align-items-center">
                                                <input type="hidden" name="action" value="update_membership_type">
                                                <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                                                <select name="membership_type_id" class="form-select form-select-sm me-2" required>
                                                    <?php foreach($membership_types as $type): ?>
                                                        <option value="<?= $type['id'] ?>" <?= ($member['membership_type_id'] == $type['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($type['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                            <a href="api.php?action=delete_membership&user_id=<?= $member['id'] ?>" class="btn btn-sm btn-danger ms-2" onclick="return confirm('Anda yakin ingin menghapus membership pengguna ini? Pengguna akan kembali menjadi pengguna biasa.')"><i class="bi bi-trash"></i></a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center text-muted">Tidak ada riwayat membership.</td></tr>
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