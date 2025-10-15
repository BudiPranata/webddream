<?php
require_once 'config.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    redirect('login.php');
}

// Mengambil semua data master
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC");
$types = $conn->query("SELECT * FROM types ORDER BY name ASC");
$membership_types = $conn->query("SELECT * FROM membership_types ORDER BY name ASC");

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Admin Panel</title>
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
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_garansi.php">Garansi</a></li>
                    <li class="nav-item ms-3"><a class="nav-link active" href="admin_datamaster.php">Data Master</a></li>
                </ul>
                <ul class="navbar-nav "><li class="nav-item "><a class="nav-link me-4 fw-bold text-danger" href="logout.php">Logout</a></li></ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4">Manajemen Data Master</h2>
        <?php display_flash_message(); ?>
        <div class="row">
            <div class="col-md-6 col-lg-3 mb-4">
                 <div class="card shadow-sm h-100">
                    <div class="card-header"><h4>Kategori</h4></div>
                    <div class="card-body">
                        <form action="api.php" method="POST" enctype="multipart/form-data" class="mb-3">
                            <input type="hidden" name="action" value="add_category">
                            <div class="mb-2"><input type="text" name="name" class="form-control" placeholder="Nama Kategori" required></div>
                            <div class="mb-2"><input type="file" name="category_image" class="form-control" accept="image/*" required></div>
                            <div class="d-grid"><button type="submit" class="btn btn-primary">Tambah</button></div>
                        </form>
                        <ul class="list-group">
                            <?php mysqli_data_seek($categories, 0); while ($c = $categories->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>
                                    <img src="<?= htmlspecialchars($c['image_url'] ?? 'https://placehold.co/40') ?>" width="40" class="me-2 rounded">
                                    <?= htmlspecialchars($c['name']) ?>
                                </span>
                                <a href="api.php?action=delete_category&id=<?= $c['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin?')"><i class="bi bi-trash"></i></a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                 <div class="card shadow-sm h-100">
                    <div class="card-header"><h4>Merek</h4></div>
                    <div class="card-body">
                        <form action="api.php" method="POST" class="mb-3">
                            <input type="hidden" name="action" value="add_brand">
                            <div class="input-group">
                                <input type="text" name="name" class="form-control" placeholder="Nama Merek" required>
                                <button type="submit" class="btn btn-primary">Tambah</button>
                            </div>
                        </form>
                         <ul class="list-group">
                            <?php mysqli_data_seek($brands, 0); while ($b = $brands->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($b['name']) ?>
                                <a href="api.php?action=delete_brand&id=<?= $b['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin?')"><i class="bi bi-trash"></i></a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                 <div class="card shadow-sm h-100">
                    <div class="card-header"><h4>Tipe Aki</h4></div>
                    <div class="card-body">
                        <form action="api.php" method="POST" class="mb-3">
                            <input type="hidden" name="action" value="add_type">
                            <div class="input-group">
                                <input type="text" name="name" class="form-control" placeholder="Nama Tipe Aki" required>
                                <button type="submit" class="btn btn-primary">Tambah</button>
                            </div>
                        </form>
                        <ul class="list-group">
                            <?php mysqli_data_seek($types, 0); while ($t = $types->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($t['name']) ?>
                                <a href="api.php?action=delete_type&id=<?= $t['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin?')"><i class="bi bi-trash"></i></a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header"><h4>Tipe Membership</h4></div>
                    <div class="card-body">
                        <form action="api.php" method="POST" class="mb-3">
                            <input type="hidden" name="action" value="add_membership_type">
                            <div class="input-group">
                                <input type="text" name="name" class="form-control" placeholder="Nama Tipe (Contoh: Tipe D)" required>
                                <button type="submit" class="btn btn-primary">Tambah</button>
                            </div>
                        </form>
                        <ul class="list-group">
                            <?php mysqli_data_seek($membership_types, 0); while ($mt = $membership_types->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($mt['name']) ?>
                                <a href="api.php?action=delete_membership_type&id=<?= $mt['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin?')"><i class="bi bi-trash"></i></a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>