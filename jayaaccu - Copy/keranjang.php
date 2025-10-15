<?php
require_once 'config.php';

if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}

$user_id = $_SESSION['id'];

// Ambil detail membership pengguna saat ini
$user_membership_details = get_user_membership_details($user_id, $conn);

// Query utama untuk mengambil item keranjang.
$sql = "SELECT
            p.id as product_id,
            p.stock,
            p.image_url,
            p.prices,
            c.quantity,
            b.name as brand_name,
            t.name as type_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN brands b ON p.brand_id = b.id
        JOIN types t ON p.type_id = t.id
        WHERE c.user_id = ?";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement for cart: " . htmlspecialchars($conn->error));
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_items = $stmt->get_result();

// --- Logika untuk Navbar ---
$total_cart_items_nav = 0;
$is_member_nav = false;
if ($user_membership_details && $user_membership_details['membership_status'] == 'approved') {
    $is_member_nav = true;
}
$cart_stmt_nav = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
if ($cart_stmt_nav) {
    $cart_stmt_nav->bind_param("i", $user_id);
    $cart_stmt_nav->execute();
    $cart_result_nav = $cart_stmt_nav->get_result()->fetch_assoc();
    $total_cart_items_nav = $cart_result_nav['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Jaya Accu</title>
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
                  
                    <li class="nav-item me-2"><a class="nav-link active" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items_nav ?></span></a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="pesanan_saya.php">Pesanan Saya</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                    <li class="nav-item me-4"><a class="nav-link" href="hubungi_kami.php">Hubungi Admin</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4">Keranjang Belanja Anda</h1>
        <?php display_flash_message(); ?>

        <?php if ($cart_items->num_rows > 0): ?>
            <form action="api.php" method="POST" id="cart-form">
                <input type="hidden" name="action" value="proceed_to_checkout">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;"><input class="form-check-input" type="checkbox" id="select-all"></th>
                                        <th style="width: 50%;">Produk</th>
                                        <th style="width: 15%;">Harga Satuan</th>
                                        <th style="width: 15%;">Jumlah</th>
                                        <th style="width: 15%;" class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php mysqli_data_seek($cart_items, 0); while ($item = $cart_items->fetch_assoc()): ?>
                                    <?php
                                        $prices_data = json_decode($item['prices'], true);
                                        $user_price = get_price_for_product($item['prices'], $user_membership_details);
                                        $regular_price = $prices_data['regular'] ?? 0;
                                    ?>
                                    <tr>
                                        <td><input class="form-check-input item-checkbox" type="checkbox" name="selected_items[]" value="<?= $item['product_id'] ?>" data-price="<?= $user_price ?>"></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= htmlspecialchars($item['image_url'] ?? 'https://placehold.co/100') ?>" width="80" class="rounded me-3" alt="Produk">
                                                <div>
                                                    <strong><?= htmlspecialchars($item['brand_name'] . ' ' . $item['type_name']) ?></strong><br>
                                                    <a href="api.php?action=remove_from_cart&product_id=<?= $item['product_id'] ?>" class="text-danger small" onclick="return confirm('Yakin ingin menghapus item ini?')">Hapus</a>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            Rp <?= number_format($user_price, 0, ',', '.') ?>
                                            <?php if ($is_member_nav && $regular_price > $user_price): ?>
                                                <br><small class="text-muted text-decoration-line-through">Rp <?= number_format($regular_price, 0, ',', '.') ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <input type="number" name="quantity" class="form-control form-control-sm item-quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>" data-product-id="<?= $item['product_id'] ?>" data-price="<?= $user_price ?>">
                                        </td>
                                        <td class="text-end item-subtotal">Rp <?= number_format($user_price * $item['quantity'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end align-items-center flex-wrap">
                        <div class="text-end">
                            <h4 class="mb-1">Total: <span id="total-price" class="text-primary">Rp 0</span></h4>
                            <small class="text-muted">Pilih item untuk melihat total</small>
                            <button type="submit" class="btn btn-primary ms-3">Checkout</button>
                        </div>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <p>Keranjang belanja Anda kosong.</p>
                <a href="index.php" class="btn btn-primary">Mulai Belanja</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAllCheckbox = document.getElementById('select-all');
        const itemCheckboxes = document.querySelectorAll('.item-checkbox');
        const quantityInputs = document.querySelectorAll('.item-quantity');
        const totalPriceEl = document.getElementById('total-price');
        let debounceTimer;

        function calculateTotal() {
            let total = 0;
            itemCheckboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    const row = checkbox.closest('tr');
                    const quantityInput = row.querySelector('.item-quantity');
                    const price = parseFloat(checkbox.dataset.price);
                    const quantity = parseInt(quantityInput.value);
                    total += price * quantity;
                }
            });
            totalPriceEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        function updateSubtotal(input) {
            const row = input.closest('tr');
            const subtotalEl = row.querySelector('.item-subtotal');
            const price = parseFloat(input.dataset.price);
            const quantity = parseInt(input.value);
            subtotalEl.textContent = 'Rp ' + (price * quantity).toLocaleString('id-ID');
        }
        
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                itemCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                calculateTotal();
            });
        }

        itemCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', calculateTotal);
        });
        
        quantityInputs.forEach(input => {
            input.addEventListener('input', function() {
                updateSubtotal(this);
                calculateTotal();

                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    updateQuantityOnServer(this.dataset.productId, this.value);
                }, 500); // Jeda 500ms sebelum mengirim ke server
            });
        });

        async function updateQuantityOnServer(productId, quantity) {
            const formData = new FormData();
            formData.append('action', 'update_single_cart_item_quantity');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (!result.success) {
                    console.error('Gagal update kuantitas:', result.error);
                    // Tambahkan notifikasi error untuk user jika perlu
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        calculateTotal(); // Hitung total saat halaman pertama kali dimuat
    });
    </script>
</body>
</html>