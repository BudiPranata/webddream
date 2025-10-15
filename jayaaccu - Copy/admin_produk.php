<?php
require_once 'config.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    redirect('login.php');
}

// Mengambil data produk
$products_sql = "SELECT p.*, c.name as category_name, b.name as brand_name, t.name as type_name 
                 FROM products p
                 LEFT JOIN categories c ON p.category_id = c.id
                 LEFT JOIN brands b ON p.brand_id = b.id
                 LEFT JOIN types t ON p.type_id = t.id
                 ORDER BY p.id DESC";
$products = $conn->query($products_sql);

// Mengambil data untuk dropdown dan form harga dinamis
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC");
$types = $conn->query("SELECT * FROM types ORDER BY name ASC");
$membership_types_result = $conn->query("SELECT * FROM membership_types ORDER BY id ASC");
$membership_types = [];
while ($row = $membership_types_result->fetch_assoc()) {
    $membership_types[] = $row;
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Admin Panel</title>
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
                    <li class="nav-item"><a class="nav-link active ms-3" href="admin_produk.php">Produk</a></li>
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
        <?php display_flash_message(); ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0">Manajemen Produk</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="bi bi-plus-circle"></i> Tambah Produk</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Gambar</th>
                                <th>Info Produk</th>
                                <th>Harga</th>
                                <th>Stok & Garansi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($products && $products->num_rows > 0): ?>
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <?php $prices = json_decode($product['prices'], true) ?: []; ?>
                                <tr>
                                    <td><img src="<?= htmlspecialchars($product['image_url'] ?? 'https://placehold.co/100x100') ?>" alt="Product Image" width="60" class="rounded"></td>
                                    <td>
                                        <strong><?= htmlspecialchars($product['brand_name'] . ' ' . $product['type_name']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($product['category_name']) ?></small>
                                    </td>
                                    <td>
                                        <small>Biasa: Rp <?= number_format((float)($prices['regular'] ?? 0), 0, ',', '.') ?></small><br>
                                        <?php foreach ($membership_types as $type): ?>
                                            <small><?= htmlspecialchars($type['name']) ?>: Rp <?= number_format((float)($prices[$type['id']] ?? 0), 0, ',', '.') ?></small><br>
                                        <?php endforeach; ?>
                                    </td>
                                    <td>
                                        <?= $product['stock'] ?> unit<br>
                                        <small class="text-muted"><?= $product['warranty_days'] ?> hari garansi</small>
                                    </td>
                                    <td>
                                        <button class="btn btn-warning btn-sm edit-btn w-100 mb-1" data-bs-toggle="modal" data-bs-target="#editProductModal" 
                                            data-id="<?= $product['id'] ?>" 
                                            data-category-id="<?= $product['category_id'] ?>"
                                            data-brand-id="<?= $product['brand_id'] ?>"
                                            data-type-id="<?= $product['type_id'] ?>"
                                            data-stock="<?= $product['stock'] ?>"
                                            data-image-url="<?= htmlspecialchars($product['image_url']) ?>"
                                            data-warranty-days="<?= $product['warranty_days'] ?>"
                                            data-prices='<?= htmlspecialchars($product['prices'], ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </button>
                                        <a href="api.php?action=delete_product&id=<?= $product['id'] ?>" class="btn btn-danger btn-sm w-100" onclick="return confirm('Yakin ingin menghapus produk ini?')"><i class="bi bi-trash"></i> Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada produk.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Produk -->
    <div class="modal fade" id="addProductModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
        <form action="api.php" method="POST" enctype="multipart/form-data">
            <div class="modal-header"><h5 class="modal-title">Tambah Produk Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add_product">
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Kategori</label><select name="category_id" class="form-select" required><?php mysqli_data_seek($categories, 0); while($c = $categories->fetch_assoc()) echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])."</option>"; ?></select></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Merek</label><select name="brand_id" class="form-select" required><?php mysqli_data_seek($brands, 0); while($b = $brands->fetch_assoc()) echo "<option value='{$b['id']}'>".htmlspecialchars($b['name'])."</option>"; ?></select></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Tipe</label><select name="type_id" class="form-select" required><?php mysqli_data_seek($types, 0); while($t = $types->fetch_assoc()) echo "<option value='{$t['id']}'>".htmlspecialchars($t['name'])."</option>"; ?></select></div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Stok</label><input type="number" name="stock" class="form-control" required></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Garansi (hari)</label><input type="number" name="warranty_days" class="form-control" value="0" required></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Upload Gambar</label><input type="file" name="product_image" class="form-control" accept="image/*" required></div>
                </div>
                <hr><h5>Harga Jual</h5>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label fw-bold">Harga Pengguna Biasa</label><input type="number" step="any" name="prices[regular]" class="form-control" required></div>
                    <?php foreach ($membership_types as $type): ?>
                        <div class="col-md-6 mb-3"><label class="form-label">Harga <?= htmlspecialchars($type['name']) ?></label><input type="number" step="any" name="prices[<?= $type['id'] ?>]" class="form-control"></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div></div></div>

    <!-- Modal Edit Produk -->
    <div class="modal fade" id="editProductModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
        <form action="api.php" method="POST" enctype="multipart/form-data">
            <div class="modal-header"><h5 class="modal-title">Edit Produk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="action" value="update_product">
                <input type="hidden" name="edit_product_id" id="edit_product_id">
                <div class="row">
                   <div class="col-md-4 mb-3"><label class="form-label">Kategori</label><select id="edit_category_id" name="category_id" class="form-select" required><?php mysqli_data_seek($categories, 0); while($c = $categories->fetch_assoc()) echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])."</option>"; ?></select></div>
                   <div class="col-md-4 mb-3"><label class="form-label">Merek</label><select id="edit_brand_id" name="brand_id" class="form-select" required><?php mysqli_data_seek($brands, 0); while($b = $brands->fetch_assoc()) echo "<option value='{$b['id']}'>".htmlspecialchars($b['name'])."</option>"; ?></select></div>
                   <div class="col-md-4 mb-3"><label class="form-label">Tipe</label><select id="edit_type_id" name="type_id" class="form-select" required><?php mysqli_data_seek($types, 0); while($t = $types->fetch_assoc()) echo "<option value='{$t['id']}'>".htmlspecialchars($t['name'])."</option>"; ?></select></div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Stok</label><input type="number" id="edit_stock" name="stock" class="form-control" required></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Garansi (hari)</label><input type="number" id="edit_warranty_days" name="warranty_days" class="form-control" required></div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Gambar Saat Ini</label><br>
                        <img id="current_product_image" src="" alt="Gambar Produk" width="100" class="rounded mb-2">
                    </div>
                </div>
                <div class="row">
                    <div class="col-12 mb-3">
                        <label class="form-label">Ubah Gambar (Opsional)</label>
                        <input type="file" name="product_image" class="form-control" accept="image/*">
                    </div>
                </div>
                <hr><h5>Harga Jual</h5>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label fw-bold">Harga Pengguna Biasa</label><input type="number" step="any" id="edit_price_regular" name="prices[regular]" class="form-control" required></div>
                    <?php foreach ($membership_types as $type): ?>
                        <div class="col-md-6 mb-3"><label class="form-label">Harga <?= htmlspecialchars($type['name']) ?></label><input type="number" step="any" id="edit_price_<?= $type['id'] ?>" name="prices[<?= $type['id'] ?>]" class="form-control"></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Update</button></div>
        </form>
    </div></div></div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const editModal = document.getElementById('editProductModal');
        editModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('edit_product_id').value = button.dataset.id;
            document.getElementById('edit_category_id').value = button.dataset.categoryId;
            document.getElementById('edit_brand_id').value = button.dataset.brandId;
            document.getElementById('edit_type_id').value = button.dataset.typeId;
            document.getElementById('edit_stock').value = button.dataset.stock;
            document.getElementById('edit_warranty_days').value = button.dataset.warrantyDays;
            
            const imageUrl = button.dataset.imageUrl;
            document.getElementById('current_product_image').src = imageUrl;

            const prices = JSON.parse(button.dataset.prices || '{}');
            document.getElementById('edit_price_regular').value = prices['regular'] || '';
            <?php foreach ($membership_types as $type): ?>
                document.getElementById('edit_price_<?= $type['id'] ?>').value = prices['<?= $type['id'] ?>'] || '';
            <?php endforeach; ?>
        });
    });
    </script>
</body>
</html>