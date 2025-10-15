<?php
require_once 'config.php';

// Cek sesi dan role admin
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    redirect('login.php');
}

//--- MENGAMBIL SEMUA DATA YANG DIPERLUKAN UNTUK SEMUA TAB ---

// 1. Data untuk Badge Pesan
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

// 2. Data untuk Tab Pesanan
$orders = $conn->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC");

// 3. Data untuk Tab Produk
$products_sql = "SELECT p.*, c.name as category_name, b.name as brand_name, t.name as type_name 
                 FROM products p
                 LEFT JOIN categories c ON p.category_id = c.id
                 LEFT JOIN brands b ON p.brand_id = b.id
                 LEFT JOIN types t ON p.type_id = t.id
                 ORDER BY p.id DESC";
$products = $conn->query($products_sql);

// 4. Data untuk Tab Data Master (dan dropdown produk)
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC");
$types = $conn->query("SELECT * FROM types ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .chat-container { display: flex; height: calc(100vh - 200px); }
        .user-list { width: 30%; border-right: 1px solid #dee2e6; overflow-y: auto; }
        .chat-window { width: 70%; display: flex; flex-direction: column; }
        .chat-box { flex-grow: 1; padding: 1rem; overflow-y: auto; background-color: #f8f9fa; }
        .chat-form-wrapper { padding: 1rem; border-top: 1px solid #dee2e6; background-color: white;}
        .message { margin-bottom: 1rem; display: flex; align-items: flex-end;}
        .message .content { max-width: 75%; padding: 0.5rem 1rem; border-radius: 1rem; word-wrap: break-word;}
        .message.sent { flex-direction: row-reverse; }
        .message.sent .content { background-color: #0d6efd; color: white; border-top-right-radius: 0; text-align: left; }
        .message.received { flex-direction: row; }
        .message.received .content { background-color: #e9ecef; color: black; border-top-left-radius: 0; }
        .user-list .list-group-item { cursor: pointer; }
        .user-list .list-group-item.active { background-color: #0d6efd; border-color: #0d6efd; color: white; }
        .chat-image { max-width: 200px; border-radius: 10px; cursor: pointer; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Admin Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0"></ul>
                <ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li></ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid my-4">
        <?php display_flash_message(); ?>
        
        <!-- Navigasi Tab -->
        <ul class="nav nav-tabs" id="adminTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pesanan-tab" data-bs-toggle="tab" data-bs-target="#pesanan" type="button" role="tab">Manajemen Pesanan</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="produk-tab" data-bs-toggle="tab" data-bs-target="#produk" type="button" role="tab">Manajemen Produk</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="datamaster-tab" data-bs-toggle="tab" data-bs-target="#datamaster" type="button" role="tab">Data Master</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pesan-tab" data-bs-toggle="tab" data-bs-target="#pesan" type="button" role="tab">
                    Pesan <?php if ($total_unread_messages > 0): ?><span class="badge bg-danger rounded-pill"><?= $total_unread_messages ?></span><?php endif; ?>
                </button>
            </li>
        </ul>

        <!-- Konten Tab -->
        <div class="tab-content" id="adminTabContent">
            <!-- Tab Pesanan -->
            <div class="tab-pane fade show active" id="pesanan" role="tabpanel">
                <div class="card shadow-sm mt-3">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead><tr><th>ID</th><th>Pelanggan</th><th>Total</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    <?php mysqli_data_seek($orders, 0); while ($order = $orders->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $order['id'] ?></td>
                                        <td><?= htmlspecialchars($order['username']) ?></td>
                                        <td>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($order['status']) ?></span></td>
                                        <td><?= date('d M Y H:i', strtotime($order['order_date'])) ?></td>
                                        <td><button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal" data-order-id="<?= $order['id'] ?>">Detail</button></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Produk -->
            <div class="tab-pane fade" id="produk" role="tabpanel">
                <div class="card shadow-sm mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Daftar Produk</h5>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">Tambah Produk</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead><tr><th>Gambar</th><th>Kategori</th><th>Merek & Tipe</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    <?php mysqli_data_seek($products, 0); while ($product = $products->fetch_assoc()): ?>
                                    <tr>
                                        <td><img src="<?= htmlspecialchars($product['image_url']) ?>" alt="Product Image" width="50" class="rounded"></td>
                                        <td><?= htmlspecialchars($product['category_name']) ?></td>
                                        <td><?= htmlspecialchars($product['brand_name'] . ' ' . $product['type_name']) ?></td>
                                        <td>Rp <?= number_format($product['price'], 0, ',', '.') ?></td>
                                        <td><?= $product['stock'] ?></td>
                                        <td>
                                            <button class="btn btn-warning btn-sm edit-btn" data-bs-toggle="modal" data-bs-target="#editProductModal" data-id="<?= $product['id'] ?>" data-category="<?= $product['category_id'] ?>" data-brand="<?= $product['brand_id'] ?>" data-type="<?= $product['type_id'] ?>" data-price="<?= $product['price'] ?>" data-stock="<?= $product['stock'] ?>" data-image_url="<?= htmlspecialchars($product['image_url']) ?>">Edit</button>
                                            <a href="api.php?action=delete_product&id=<?= $product['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')">Hapus</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Data Master -->
            <div class="tab-pane fade" id="datamaster" role="tabpanel">
                <div class="row mt-3">
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm"><div class="card-header"><h4>Kategori</h4></div>
                            <div class="card-body">
                                <form action="api.php" method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="add_category">
                                    <div class="input-group"><input type="text" name="name" class="form-control" placeholder="Nama Kategori" required><button type="submit" class="btn btn-primary">Tambah</button></div>
                                    <input type="text" name="image_url" class="form-control mt-2" placeholder="URL Gambar Kategori" required>
                                </form>
                                <ul class="list-group"><?php mysqli_data_seek($categories, 0); while ($c = $categories->fetch_assoc()): ?><li class="list-group-item d-flex justify-content-between align-items-center"><?= htmlspecialchars($c['name']) ?><a href="api.php?action=delete_category&id=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')">Hapus</a></li><?php endwhile; ?></ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm"><div class="card-header"><h4>Merek</h4></div>
                            <div class="card-body">
                                <form action="api.php" method="POST" class="mb-3"><input type="hidden" name="action" value="add_brand"><div class="input-group"><input type="text" name="name" class="form-control" placeholder="Nama Merek" required><button type="submit" class="btn btn-primary">Tambah</button></div></form>
                                <ul class="list-group"><?php mysqli_data_seek($brands, 0); while ($b = $brands->fetch_assoc()): ?><li class="list-group-item d-flex justify-content-between align-items-center"><?= htmlspecialchars($b['name']) ?><a href="api.php?action=delete_brand&id=<?= $b['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')">Hapus</a></li><?php endwhile; ?></ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm"><div class="card-header"><h4>Tipe</h4></div>
                            <div class="card-body">
                                <form action="api.php" method="POST" class="mb-3"><input type="hidden" name="action" value="add_type"><div class="input-group"><input type="text" name="name" class="form-control" placeholder="Nama Tipe" required><button type="submit" class="btn btn-primary">Tambah</button></div></form>
                                <ul class="list-group"><?php mysqli_data_seek($types, 0); while ($t = $types->fetch_assoc()): ?><li class="list-group-item d-flex justify-content-between align-items-center"><?= htmlspecialchars($t['name']) ?><a href="api.php?action=delete_type&id=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')">Hapus</a></li><?php endwhile; ?></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Pesan -->
            <div class="tab-pane fade" id="pesan" role="tabpanel">
                <div class="card shadow-sm mt-3">
                    <div class="chat-container">
                        <div class="user-list" id="user-list"><div class="list-group list-group-flush"><p class="text-center text-muted p-3">Memuat daftar chat...</p></div></div>
                        <div class="chat-window">
                            <div class="chat-box" id="chat-box"><div class="d-flex h-100 justify-content-center align-items-center"><p class="text-muted">Pilih percakapan.</p></div></div>
                            <div class="chat-form-wrapper" id="chat-form-container" style="display: none;">
                                <div id="file-preview-container" class="mb-2" style="display: none;"><span id="file-preview-name"></span><button id="cancel-file-btn" class="btn btn-sm btn-danger">&times;</button></div>
                                <form id="chat-form">
                                    <div class="input-group">
                                        <input type="hidden" id="receiver-id-input" name="receiver_id">
                                        <input type="file" id="chat-file-input" name="chat_file" style="display: none;">
                                        <button class="btn btn-secondary" type="button" id="attach-file-btn"><i class="bi bi-paperclip"></i></button>
                                        <input type="text" id="message-input" name="message" class="form-control" placeholder="Ketik balasan..." autocomplete="off">
                                        <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i></button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SEMUA MODAL DITEMPATKAN DI LUAR TAB CONTENT -->
    <!-- Modal Detail Pesanan -->
    <div class="modal fade" id="detailModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Detail Pesanan #<span id="detailOrderId"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="detailModalBody"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button></div></div></div></div>
    <!-- Modal Tambah Produk -->
    <div class="modal fade" id="addProductModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form action="api.php" method="POST"><div class="modal-header"><h5 class="modal-title">Tambah Produk Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="add_product"><div class="mb-3"><label class="form-label">Kategori</label><select name="category_id" class="form-select" required><?php mysqli_data_seek($categories, 0); while($c = $categories->fetch_assoc()) echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])."</option>"; ?></select></div><div class="mb-3"><label class="form-label">Merek</label><select name="brand_id" class="form-select" required><?php mysqli_data_seek($brands, 0); while($b = $brands->fetch_assoc()) echo "<option value='{$b['id']}'>".htmlspecialchars($b['name'])."</option>"; ?></select></div><div class="mb-3"><label class="form-label">Tipe</label><select name="type_id" class="form-select" required><?php mysqli_data_seek($types, 0); while($t = $types->fetch_assoc()) echo "<option value='{$t['id']}'>".htmlspecialchars($t['name'])."</option>"; ?></select></div><div class="mb-3"><label class="form-label">Harga</label><input type="number" name="price" class="form-control" required></div><div class="mb-3"><label class="form-label">Stok</label><input type="number" name="stock" class="form-control" required></div><div class="mb-3"><label class="form-label">URL Gambar</label><input type="text" name="image_url" class="form-control" required></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div></div>
    <!-- Modal Edit Produk -->
    <div class="modal fade" id="editProductModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form action="api.php" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Produk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="update_product"><input type="hidden" id="edit_product_id" name="edit_product_id"><div class="mb-3"><label class="form-label">Kategori</label><select id="edit_category_id" name="edit_category_id" class="form-select" required><?php mysqli_data_seek($categories, 0); while($c = $categories->fetch_assoc()) echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])."</option>"; ?></select></div><div class="mb-3"><label class="form-label">Merek</label><select id="edit_brand_id" name="edit_brand_id" class="form-select" required><?php mysqli_data_seek($brands, 0); while($b = $brands->fetch_assoc()) echo "<option value='{$b['id']}'>".htmlspecialchars($b['name'])."</option>"; ?></select></div><div class="mb-3"><label class="form-label">Tipe</label><select id="edit_type_id" name="edit_type_id" class="form-select" required><?php mysqli_data_seek($types, 0); while($t = $types->fetch_assoc()) echo "<option value='{$t['id']}'>".htmlspecialchars($t['name'])."</option>"; ?></select></div><div class="mb-3"><label class="form-label">Harga</label><input type="number" id="edit_price" name="edit_price" class="form-control" required></div><div class="mb-3"><label class="form-label">Stok</label><input type="number" id="edit_stock" name="edit_stock" class="form-control" required></div><div class="mb-3"><label class="form-label">URL Gambar</label><input type="text" id="edit_image_url" name="edit_image_url" class="form-control" required></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Update</button></div></form></div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- SCRIPT UNTUK MODAL PESANAN ---
        const detailModal = document.getElementById('detailModal');
        detailModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            detailModal.querySelector('.modal-title #detailOrderId').textContent = orderId;
            const modalBody = detailModal.querySelector('#detailModalBody');
            modalBody.innerHTML = '<p class="text-center">Memuat detail...</p>';
            fetch(`api.php?action=get_order_details&id=${orderId}`).then(response => response.json()).then(data => {
                if(data.success) {
                    const order = data.order; const items = data.items; let itemsHtml = '';
                    items.forEach(item => { itemsHtml += `<div class="row mb-2 align-items-center"><div class="col-2"><img src="${item.image_url}" class="img-fluid rounded"></div><div class="col-6">${item.brand_name} ${item.type_name}</div><div class="col-2">x ${item.quantity}</div><div class="col-2 text-end">Rp ${parseInt(item.price).toLocaleString('id-ID')}</div></div>`; });
                    const proofHtml = order.payment_proof ? `<p><strong>Bukti Bayar:</strong> <a href="${order.payment_proof}" target="_blank">Lihat Gambar</a></p>` : '<p><strong>Bukti Bayar:</strong> Belum diunggah.</p>';
                    const timelineHtml = `<h6>Linimasa Pesanan:</h6><ul class="list-group list-group-flush">${order.order_date?`<li class="list-group-item"><b>Dipesan:</b> ${new Date(order.order_date).toLocaleString('id-ID')}</li>`:''}${order.processing_date?`<li class="list-group-item"><b>Diproses:</b> ${new Date(order.processing_date).toLocaleString('id-ID')}</li>`:''}${order.shipped_date?`<li class="list-group-item"><b>Dikirim:</b> ${new Date(order.shipped_date).toLocaleString('id-ID')}</li>`:''}${order.delivered_date?`<li class="list-group-item"><b>Tiba:</b> ${new Date(order.delivered_date).toLocaleString('id-ID')}</li>`:''}${order.completed_date?`<li class="list-group-item"><b>Selesai:</b> ${new Date(order.completed_date).toLocaleString('id-ID')}</li>`:''}</ul>`;
                    modalBody.innerHTML = `<h6>Informasi Pelanggan:</h6><p><strong>Nama:</strong> ${order.customer_name}<br><strong>Telepon:</strong> ${order.phone}<br><strong>Alamat:</strong> ${order.address}</p><hr><h6>Item yang Dipesan:</h6>${itemsHtml}<hr>${proofHtml}<hr>${timelineHtml}<hr><h6>Ubah Status Pesanan:</h6><form action="api.php" method="POST"><input type="hidden" name="action" value="update_order_status"><input type="hidden" name="order_id" value="${order.id}"><div class="input-group"><select name="status" class="form-select"><option value="Pending" ${order.status==='Pending'?'selected':''}>Pending</option><option value="Processing" ${order.status==='Processing'?'selected':''}>Processing</option><option value="Shipped" ${order.status==='Shipped'?'selected':''}>Shipped</option><option value="Delivered" ${order.status==='Delivered'?'selected':''}>Delivered</option><option value="Completed" ${order.status==='Completed'?'selected':''}>Completed</option><option value="Cancelled" ${order.status==='Cancelled'?'selected':''}>Cancelled</option></select><button type="submit" class="btn btn-primary">Update</button></div></form>`;
                } else { modalBody.innerHTML = `<p class="text-center text-danger">${data.error}</p>`; }
            }).catch(error => { modalBody.innerHTML = `<p class="text-center text-danger">Gagal memuat data.</p>`; });
        });

        // --- SCRIPT UNTUK MODAL PRODUK ---
        const editProductModal = document.getElementById('editProductModal');
        editProductModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('edit_product_id').value = button.dataset.id;
            document.getElementById('edit_category_id').value = button.dataset.category;
            document.getElementById('edit_brand_id').value = button.dataset.brand;
            document.getElementById('edit_type_id').value = button.dataset.type;
            document.getElementById('edit_price').value = button.dataset.price;
            document.getElementById('edit_stock').value = button.dataset.stock;
            document.getElementById('edit_image_url').value = button.dataset.image_url;
        });

        // --- SCRIPT UNTUK CHAT ---
        const userListContainer = document.getElementById('user-list'), chatBox = document.getElementById('chat-box'), chatFormContainer = document.getElementById('chat-form-container'), chatForm = document.getElementById('chat-form'), messageInput = document.getElementById('message-input'), receiverIdInput = document.getElementById('receiver-id-input'), attachFileBtn = document.getElementById('attach-file-btn'), chatFileInput = document.getElementById('chat-file-input'), filePreviewContainer = document.getElementById('file-preview-container'), filePreviewName = document.getElementById('file-preview-name'), cancelFileBtn = document.getElementById('cancel-file-btn');
        const currentAdminId = <?php echo $_SESSION['id']; ?>;
        let activeChatUserId = null, chatInterval;
        function scrollToBottom() { chatBox.scrollTop = chatBox.scrollHeight; }
        function escapeHTML(str) { return str ? str.replace(/[&<>'"]/g, tag => ({'&': '&amp;','<': '&lt;','>': '&gt;',"'": '&#39;','"': '&quot;'}[tag] || tag)) : ''; }
        function renderMessage(msg) {
            const messageDiv = document.createElement('div'); const isSentByAdmin = parseInt(msg.sender_id) === currentAdminId;
            messageDiv.className = isSentByAdmin ? 'message sent' : 'message received'; let contentHTML = '';
            if (msg.message_type === 'image') { contentHTML = `<a href="${escapeHTML(msg.message)}" target="_blank"><img src="${escapeHTML(msg.message)}" class="chat-image"></a>`; }
            else if (msg.message_type === 'file') { contentHTML = `<a href="${escapeHTML(msg.message)}" target="_blank"><i class="bi bi-file-earmark-text"></i> ${escapeHTML(msg.original_filename || 'File')}</a>`; }
            else { contentHTML = escapeHTML(msg.message); }
            const time = new Date(msg.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            messageDiv.innerHTML = `<div class="content">${contentHTML}</div><span class="message-time">${time}</span>`; return messageDiv;
        }
        async function fetchChatList() {
            try {
                const response = await fetch('api.php?action=get_chat_list'); const users = await response.json();
                const listGroup = userListContainer.querySelector('.list-group'); listGroup.innerHTML = '';
                if (users.length === 0) { listGroup.innerHTML = '<p class="text-center text-muted p-3">Belum ada percakapan.</p>'; return; }
                users.forEach(user => {
                    const item = document.createElement('a'); item.href = '#'; item.className = 'list-group-item list-group-item-action'; item.dataset.userId = user.id;
                    if (parseInt(user.id) === activeChatUserId) item.classList.add('active');
                    item.innerHTML = `<div class="d-flex w-100 justify-content-between"><h6 class="mb-1">${escapeHTML(user.username)}</h6>${user.unread_count > 0 ? `<span class="badge bg-danger rounded-pill">${user.unread_count}</span>` : ''}</div><small class="text-muted text-truncate d-block">${escapeHTML(user.last_message) || '...'}</small>`;
                    item.addEventListener('click', (e) => { e.preventDefault(); if (activeChatUserId === parseInt(user.id)) return; document.querySelectorAll('#user-list .list-group-item').forEach(el => el.classList.remove('active')); item.classList.add('active'); activeChatUserId = parseInt(user.id); loadMessages(user.id, user.username); });
                    listGroup.appendChild(item);
                });
            } catch (error) { console.error('Failed to fetch chat list:', error); }
        }
        async function loadMessages(userId, username) {
            clearInterval(chatInterval);
            chatBox.innerHTML = `<p class="text-center text-muted">Memuat pesan dari ${escapeHTML(username)}...</p>`;
            chatFormContainer.style.display = 'block'; receiverIdInput.value = userId;
            const fetchAndDisplay = async () => {
                try {
                    const response = await fetch(`api.php?action=get_messages&user_id=${userId}`); if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    const messages = await response.json(); if (userId !== activeChatUserId) return;
                    const shouldScroll = (chatBox.scrollTop + chatBox.clientHeight) >= chatBox.scrollHeight - 30;
                    chatBox.innerHTML = ''; if (messages.length === 0) { chatBox.innerHTML = '<p class="text-center text-muted">Belum ada pesan.</p>'; return; }
                    messages.forEach(msg => { chatBox.appendChild(renderMessage(msg)); });
                    if(shouldScroll) scrollToBottom();
                } catch (error) { console.error('Failed to fetch messages:', error); chatBox.innerHTML = '<p class="text-center text-danger">Gagal memuat pesan.</p>'; clearInterval(chatInterval); }
            };
            await fetchAndDisplay(); chatInterval = setInterval(fetchAndDisplay, 3000); await fetchChatList();
        }
        attachFileBtn.addEventListener('click', () => chatFileInput.click());
        chatFileInput.addEventListener('change', function() { if (this.files.length > 0) { filePreviewName.textContent = this.files[0].name; filePreviewContainer.style.display = 'block'; } });
        cancelFileBtn.addEventListener('click', function() { chatFileInput.value = ''; filePreviewContainer.style.display = 'none'; });
        chatForm.addEventListener('submit', async function(e) {
            e.preventDefault(); const message = messageInput.value.trim(); const file = chatFileInput.files[0]; if (!message && !file) return;
            const formData = new FormData(this); formData.append('action', 'send_message'); const tempMessage = messageInput.value;
            messageInput.value = ''; chatFileInput.value = ''; filePreviewContainer.style.display = 'none';
            if(tempMessage) { const pseudoMsg = { sender_id: currentAdminId, message: tempMessage, message_type: 'text', created_at: new Date().toISOString() }; chatBox.appendChild(renderMessage(pseudoMsg)); scrollToBottom(); }
            try {
                const response = await fetch('api.php', { method: 'POST', body: formData }); const result = await response.json();
                if (!result.success) { alert('Gagal mengirim pesan: ' + result.error); messageInput.value = tempMessage; }
                await loadMessages(activeChatUserId, ''); await fetchChatList();
            } catch (error) { console.error('Send message failed:', error); messageInput.value = tempMessage; }
        });
        fetchChatList(); setInterval(fetchChatList, 5000);

        // --- SCRIPT UMUM ---
        const adminNavbar = document.getElementById('adminNavbar');
        const navLinks = adminNavbar.querySelectorAll('.nav-link');
        const bsCollapse = new bootstrap.Collapse(adminNavbar, { toggle: false });
        navLinks.forEach(link => { link.addEventListener('click', () => { if (adminNavbar.classList.contains('show')) { bsCollapse.hide(); } }); });
    });
    </script>
</body>
</html>