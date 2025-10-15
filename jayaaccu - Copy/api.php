<?php
// Memulai output buffering untuk mencegah error "headers already sent"
ob_start();

if (!@include_once __DIR__ . '/config.php') {
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => 'File konfigurasi server hilang.']));
}

$action = $_REQUEST['action'] ?? 'default';

function json_response($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

switch ($action) {
    //================== AUTH ==================
    case 'register':
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $password);
        if ($stmt->execute()) {
            set_flash_message('success', 'Registrasi berhasil! Silakan login.');
            redirect('login.php'); // Jika sukses, arahkan ke tab login
        } else {
            set_flash_message('error', 'Registrasi gagal. Email mungkin sudah ada.');
            redirect('login.php#register'); // PERBAIKAN: Jika gagal, arahkan kembali ke tab register
        }
        break;

    case 'login':
        $email = $_POST['email'];
        $password = $_POST['password'];
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['loggedin'] = true;
                $_SESSION['id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                session_regenerate_id(true);
                $redirect_url = ($user['role'] === 'admin') ? 'admin_pesanan.php' : 'index.php';
                session_write_close();
                redirect($redirect_url);
            }
        }
        set_flash_message('error', 'Email atau password salah.');
        redirect('login.php');
        break;

    //================== CART ==================
    case 'add_to_cart':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $user_id = $_SESSION['id'];
        $stmt_check = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt_check->bind_param("ii", $user_id, $product_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        if ($result->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $product_id, $quantity);
        }
        $stmt->execute();
        redirect($_SERVER['HTTP_REFERER'] ?: 'keranjang.php');
        break;

    case 'update_single_cart_item_quantity':
        if (!isset($_SESSION['loggedin'])) {
            json_response(['success' => false, 'error' => 'Not logged in']);
        }
        $user_id = $_SESSION['id'];
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        if (empty($product_id) || empty($quantity)) {
            json_response(['success' => false, 'error' => 'Data tidak valid']);
        }
        $quantity = max(1, intval($quantity));
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        if ($stmt->execute()) {
            json_response(['success' => true]);
        } else {
            json_response(['success' => false, 'error' => 'Gagal mengupdate database']);
        }
        break;

    case 'proceed_to_checkout':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $selected_items = $_POST['selected_items'] ?? [];
        if (empty($selected_items)) {
            set_flash_message('error', 'Anda harus memilih setidaknya satu produk.');
            redirect('keranjang.php');
        }
        $_SESSION['checkout_items'] = $selected_items;
        redirect('checkout.php');
        break;

    case 'remove_from_cart':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $product_id = $_GET['product_id'];
        $user_id = $_SESSION['id'];
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        set_flash_message('success', 'Produk berhasil dihapus.');
        redirect('keranjang.php');
        break;

    //================== ORDER ==================
    case 'place_order':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $user_id = $_SESSION['id'];
        $customer_name = $_POST['customer_name'];
        $address = $_POST['address'];
        $phone = $_POST['phone'];
        $selected_items = $_POST['selected_items'] ?? [];
        if (empty($selected_items)) {
            set_flash_message('error', 'Tidak ada item yang dipilih.');
            redirect('keranjang.php');
        }
        $user_membership_details = get_user_membership_details($user_id, $conn);
        $total_amount = 0;
        $order_products = [];
        $ids_placeholder = implode(',', array_fill(0, count($selected_items), '?'));
        $sql = "SELECT c.product_id, c.quantity, p.stock, p.prices FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ? AND c.product_id IN ($ids_placeholder)";
        $stmt = $conn->prepare($sql);
        $types = 'i' . str_repeat('i', count($selected_items));
        $params = array_merge([$user_id], $selected_items);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($item = $result->fetch_assoc()) {
            if ($item['quantity'] > $item['stock']) {
                set_flash_message('error', 'Stok produk tidak mencukupi.');
                redirect('keranjang.php');
            }
            $price = get_price_for_product($item['prices'], $user_membership_details);
            $total_amount += $price * $item['quantity'];
            $item['price'] = $price; 
            $order_products[] = $item;
        }
        $conn->begin_transaction();
        try {
            $stmt_order = $conn->prepare("INSERT INTO orders (user_id, total_amount, customer_name, address, phone, status, order_date) VALUES (?, ?, ?, ?, ?, 'Pending', NOW())");
            $stmt_order->bind_param("idsss", $user_id, $total_amount, $customer_name, $address, $phone);
            $stmt_order->execute();
            $order_id = $stmt_order->insert_id;
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($order_products as $prod) {
                $stmt_item->bind_param("iiid", $order_id, $prod['product_id'], $prod['quantity'], $prod['price']);
                $stmt_item->execute();
                $stmt_stock->bind_param("ii", $prod['quantity'], $prod['product_id']);
                $stmt_stock->execute();
            }
            $stmt_delete = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id IN ($ids_placeholder)");
            $stmt_delete->bind_param($types, ...$params);
            $stmt_delete->execute();
            $conn->commit();
            set_flash_message('success', 'Pesanan berhasil dibuat! Silakan lakukan pembayaran.');
            redirect('upload_payment.php?order_id=' . $order_id);
        } catch (Exception $e) {
            $conn->rollback();
            set_flash_message('error', 'Gagal membuat pesanan: ' . $e->getMessage());
            redirect('keranjang.php');
        }
        break;
    
    case 'upload_payment_proof':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $order_id = $_POST['order_id'];
        $user_id = $_SESSION['id'];
        $file = $_FILES['payment_proof'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            set_flash_message('error', 'Gagal mengupload bukti pembayaran.');
            redirect('upload_payment.php?order_id=' . $order_id);
        }
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $filename = uniqid() . '-' . basename($file['name']);
        $target_path = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $stmt = $conn->prepare("UPDATE orders SET payment_proof = ?, status = 'Processing', processing_date = NOW() WHERE id = ? AND user_id = ?");
            $stmt->bind_param("sii", $target_path, $order_id, $user_id);
            $stmt->execute();
            set_flash_message('success', 'Bukti pembayaran berhasil diunggah.');
            redirect('pesanan_saya.php');
        } else {
            set_flash_message('error', 'Gagal memindahkan file.');
            redirect('upload_payment.php?order_id=' . $order_id);
        }
        break;

    case 'confirm_delivery':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $order_id = $_GET['order_id'];
        $user_id = $_SESSION['id'];
        $stmt = $conn->prepare("UPDATE orders SET status = 'Completed', completed_date = NOW() WHERE id = ? AND user_id = ? AND status IN ('Shipped', 'Delivered')");
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        set_flash_message('success', 'Terima kasih telah mengkonfirmasi pesanan.');
        redirect('pesanan_saya.php');
        break;

    //================== MEMBERSHIP ==================
    case 'apply_for_membership':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $user_id = $_SESSION['id'];
        $store_name = $_POST['store_name'];
        $owner_name = $_POST['owner_name'];
        $file = $_FILES['ktp_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            set_flash_message('error', 'Gagal mengupload KTP. Kode error: ' . $file['error']);
            redirect('membership_apply.php');
        }
        $upload_dir = 'uploads/ktp/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $filename = uniqid() . '-' . basename($file['name']);
        $target_path = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $stmt = $conn->prepare("UPDATE users SET store_name = ?, owner_name = ?, ktp_image_path = ?, membership_status = 'pending' WHERE id = ?");
            $stmt->bind_param("sssi", $store_name, $owner_name, $target_path, $user_id);
            if ($stmt->execute()) {
                set_flash_message('success', 'Pendaftaran berhasil dikirim! Mohon tunggu validasi admin.');
            } else {
                set_flash_message('error', 'Gagal menyimpan pendaftaran ke database.');
            }
        } else {
            set_flash_message('error', 'Gagal memindahkan file KTP.');
        }
        redirect('membership_apply.php');
        break;
        
    case 'reset_membership_application':
         if (!isset($_SESSION['loggedin'])) redirect('login.php');
         $user_id = $_SESSION['id'];
         $stmt = $conn->prepare("UPDATE users SET store_name = NULL, owner_name = NULL, ktp_image_path = NULL, membership_status = 'none', membership_type_id = NULL WHERE id = ?");
         $stmt->bind_param("i", $user_id);
         $stmt->execute();
         set_flash_message('success', 'Data pendaftaran lama telah dihapus. Silakan mendaftar kembali.');
         redirect('membership_apply.php');
         break;

    //================== ADMIN ==================
    case 'approve_membership':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $user_id = $_POST['user_id'];
        $type_id = $_POST['membership_type_id'];
        $stmt = $conn->prepare("UPDATE users SET membership_status = 'approved', membership_type_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $type_id, $user_id);
        $stmt->execute();
        set_flash_message('success', 'Pendaftaran berhasil disetujui.');
        redirect('admin_membership.php');
        break;

    case 'reject_membership':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $user_id = $_GET['user_id'];
        $stmt = $conn->prepare("UPDATE users SET membership_status = 'rejected', membership_type_id = NULL WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        set_flash_message('success', 'Pendaftaran telah ditolak.');
        redirect('admin_membership.php');
        break;

    case 'update_membership_type':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $user_id = $_POST['user_id'];
        $type_id = $_POST['membership_type_id'];
        $stmt = $conn->prepare("UPDATE users SET membership_type_id = ? WHERE id = ? AND membership_status = 'approved'");
        $stmt->bind_param("ii", $type_id, $user_id);
        $stmt->execute();
        set_flash_message('success', 'Tipe membership pengguna berhasil diperbarui.');
        redirect('admin_membership.php');
        break;

    case 'delete_membership':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $user_id = $_GET['user_id'];
        $stmt = $conn->prepare("UPDATE users SET membership_status = 'none', membership_type_id = NULL WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        set_flash_message('success', 'Membership pengguna telah dihapus.');
        redirect('admin_membership.php');
        break;

    case 'add_membership_type':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $name = $_POST['name'];
        $stmt = $conn->prepare("INSERT INTO membership_types (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        set_flash_message('success', 'Tipe membership baru ditambahkan.');
        redirect('admin_datamaster.php');
        break;
        
    case 'delete_membership_type':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $id = $_GET['id'];
        $stmt = $conn->prepare("DELETE FROM membership_types WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        set_flash_message('success', 'Tipe membership dihapus.');
        redirect('admin_datamaster.php');
        break;

    case 'add_product':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        if (!isset($_FILES['product_image']) || $_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
            set_flash_message('error', 'Gambar produk wajib diupload.');
            redirect('admin_produk.php');
        }
        $file = $_FILES['product_image'];
        $upload_dir = 'uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $filename = uniqid() . '-' . basename($file['name']);
        $target_path = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $image_url = $target_path;
            $prices = $_POST['prices'] ?? [];
            $prices_json = json_encode($prices);
            $warranty_days = $_POST['warranty_days'];
            $stmt = $conn->prepare("INSERT INTO products (category_id, brand_id, type_id, stock, image_url, prices, warranty_days) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiissi", $_POST['category_id'], $_POST['brand_id'], $_POST['type_id'], $_POST['stock'], $image_url, $prices_json, $warranty_days);
            if ($stmt->execute()) {
                set_flash_message('success', 'Produk berhasil ditambahkan.');
            } else {
                set_flash_message('error', 'Gagal menyimpan produk ke database.');
            }
        } else {
            set_flash_message('error', 'Gagal memindahkan file gambar yang diupload.');
        }
        redirect('admin_produk.php');
        break;

    case 'update_product':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $product_id = $_POST['edit_product_id'];
        $stmt_get_img = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
        $stmt_get_img->bind_param("i", $product_id);
        $stmt_get_img->execute();
        $result_img = $stmt_get_img->get_result();
        $image_url = $result_img->fetch_assoc()['image_url'];
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['product_image'];
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = uniqid() . '-' . basename($file['name']);
            $target_path = $upload_dir . $filename;
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                $image_url = $target_path;
            } else {
                set_flash_message('error', 'Gagal mengupload gambar baru.');
                redirect('admin_produk.php');
                exit;
            }
        }
        $prices = $_POST['prices'] ?? [];
        $prices_json = json_encode($prices);
        $warranty_days = $_POST['warranty_days'];
        $stmt = $conn->prepare("UPDATE products SET category_id=?, brand_id=?, type_id=?, stock=?, image_url=?, prices=?, warranty_days=? WHERE id=?");
        $stmt->bind_param("iiiissii", $_POST['category_id'], $_POST['brand_id'], $_POST['type_id'], $_POST['stock'], $image_url, $prices_json, $warranty_days, $product_id);
        if (!$stmt->execute()) {
            set_flash_message('error', 'Gagal memperbarui produk: ' . $stmt->error);
        } else {
            set_flash_message('success', 'Produk berhasil diperbarui.');
        }
        redirect('admin_produk.php');
        break;
    
    case 'delete_product':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $id = $_GET['id'];
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        set_flash_message('success', 'Produk berhasil dihapus.');
        redirect('admin_produk.php');
        break;

    case 'add_category':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $name = $_POST['name'];
        if (!isset($_FILES['category_image']) || $_FILES['category_image']['error'] !== UPLOAD_ERR_OK) {
            set_flash_message('error', 'Gambar kategori wajib diupload.');
            redirect('admin_datamaster.php');
        }
        $file = $_FILES['category_image'];
        $upload_dir = 'uploads/categories/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $filename = uniqid() . '-' . basename($file['name']);
        $target_path = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $image_url = $target_path;
            $stmt = $conn->prepare("INSERT INTO categories (name, image_url) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $image_url);
            if ($stmt->execute()) {
                set_flash_message('success', 'Kategori berhasil ditambahkan.');
            } else {
                set_flash_message('error', 'Gagal menyimpan kategori ke database.');
            }
        } else {
            set_flash_message('error', 'Gagal memindahkan file gambar yang diupload.');
        }
        redirect('admin_datamaster.php');
        break;

    case 'delete_category':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $id = $_GET['id'];
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        set_flash_message('success', 'Kategori berhasil dihapus.');
        redirect('admin_datamaster.php');
        break;

    case 'add_brand':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $name = $_POST['name'];
        $stmt = $conn->prepare("INSERT INTO brands (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        set_flash_message('success', 'Merek berhasil ditambahkan.');
        redirect('admin_datamaster.php');
        break;
        
    case 'delete_brand':
    case 'delete_type':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $id = $_GET['id'];
        $table = str_replace('delete_', '', $action) . 's';
        $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        set_flash_message('success', ucfirst(str_replace('_', ' ', $action)) . ' berhasil dihapus.');
        redirect('admin_datamaster.php');
        break;

    case 'add_type':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $name = $_POST['name'];
        $stmt = $conn->prepare("INSERT INTO types (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        set_flash_message('success', 'Tipe berhasil ditambahkan.');
        redirect('admin_datamaster.php');
        break;
    
    case 'update_order_status':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $order_id = $_POST['order_id'];
        $status = $_POST['status'];
        $date_field_map = ['Processing' => 'processing_date', 'Shipped' => 'shipped_date', 'Delivered' => 'delivered_date', 'Completed' => 'completed_date'];
        $date_field = $date_field_map[$status] ?? null;
        if ($date_field) {
            $stmt = $conn->prepare("UPDATE orders SET status = ?, $date_field = NOW() WHERE id = ?");
            $stmt->bind_param("si", $status, $order_id);
        } else {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $order_id);
        }
        $stmt->execute();
        set_flash_message('success', 'Status pesanan diperbarui.');
        redirect('admin_pesanan.php');
        break;

    case 'get_order_details':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') json_response(['success' => false, 'error' => 'Unauthorized']);
        $order_id = $_GET['id'];
        $stmt_order = $conn->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt_order->bind_param("i", $order_id);
        $stmt_order->execute();
        $order = $stmt_order->get_result()->fetch_assoc();
        $stmt_items = $conn->prepare("SELECT oi.*, p.image_url, b.name as brand_name, t.name as type_name FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN brands b ON p.brand_id = b.id JOIN types t ON p.type_id = t.id WHERE oi.order_id = ?");
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
        json_response(['success' => true, 'order' => $order, 'items' => $items]);
        break;

    //================== WARRANTY ==================
    case 'submit_warranty_claim':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $user_id = $_SESSION['id'];
        $order_item_id = $_POST['order_item_id'];
        $reason = $_POST['reason'];
        $stmt = $conn->prepare("INSERT INTO warranty_claims (order_item_id, user_id, reason) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $order_item_id, $user_id, $reason);
        if($stmt->execute()){
            set_flash_message('success', 'Klaim garansi berhasil diajukan.');
        } else {
            set_flash_message('error', 'Gagal mengajukan klaim.');
        }
        redirect('garansi.php');
        break;

    case 'approve_warranty':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $claim_id = $_GET['id'];
        $stmt = $conn->prepare("UPDATE warranty_claims SET status = 'approved', response_date = NOW() WHERE id = ?");
        $stmt->bind_param("i", $claim_id);
        $stmt->execute();
        set_flash_message('success', 'Klaim garansi telah disetujui.');
        redirect('admin_garansi.php');
        break;
        
    case 'reject_warranty':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $claim_id = $_GET['id'];
        $stmt = $conn->prepare("UPDATE warranty_claims SET status = 'rejected', response_date = NOW() WHERE id = ?");
        $stmt->bind_param("i", $claim_id);
        $stmt->execute();
        set_flash_message('success', 'Klaim garansi telah ditolak.');
        redirect('admin_garansi.php');
        break;
        
    case 'ship_to_seller':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $claim_id = $_GET['id'];
        $user_id = $_SESSION['id'];
        $stmt = $conn->prepare("UPDATE warranty_claims SET status = 'shipped_to_seller' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $claim_id, $user_id);
        $stmt->execute();
        set_flash_message('success', 'Status klaim diperbarui. Silakan kirim barang ke alamat kami.');
        redirect('garansi.php');
        break;

    case 'receive_from_customer':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $claim_id = $_GET['id'];
        $stmt = $conn->prepare("UPDATE warranty_claims SET status = 'received_by_seller' WHERE id = ?");
        $stmt->bind_param("i", $claim_id);
        $stmt->execute();
        set_flash_message('success', 'Konfirmasi barang diterima telah berhasil.');
        redirect('admin_garansi.php');
        break;
        
    case 'ship_repaired_to_customer':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') redirect('login.php');
        $claim_id = $_GET['id'];
        $stmt = $conn->prepare("UPDATE warranty_claims SET status = 'shipped_to_customer' WHERE id = ?");
        $stmt->bind_param("i", $claim_id);
        $stmt->execute();
        set_flash_message('success', 'Status pengiriman barang perbaikan telah diperbarui.');
        redirect('admin_garansi.php');
        break;

    case 'complete_warranty_claim':
        if (!isset($_SESSION['loggedin'])) redirect('login.php');
        $claim_id = $_GET['id'];
        $user_id = $_SESSION['id'];
        $stmt = $conn->prepare("UPDATE warranty_claims SET status = 'completed' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $claim_id, $user_id);
        $stmt->execute();
        set_flash_message('success', 'Proses klaim garansi telah selesai. Terima kasih.');
        redirect('garansi.php');
        break;
        
    //================== CHAT ==================
    case 'get_chat_list':
        if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') json_response([]);
        $admin_id = $_SESSION['id'];
        $sql = "SELECT u.id, u.username, (SELECT message FROM chat_messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message, (SELECT COUNT(*) FROM chat_messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count FROM users u WHERE u.role = 'user' AND EXISTS (SELECT 1 FROM chat_messages WHERE sender_id = u.id OR receiver_id = u.id) ORDER BY (SELECT created_at FROM chat_messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiii", $admin_id, $admin_id, $admin_id, $admin_id, $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        json_response($result->fetch_all(MYSQLI_ASSOC));
        break;

    case 'get_messages':
        if (!isset($_SESSION['loggedin'])) json_response([]);
        $current_user_id = $_SESSION['id'];
        $other_user_id = ($_SESSION['role'] === 'admin') ? $_GET['user_id'] : 1;
        $stmt_read = $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
        $stmt_read->bind_param("ii", $other_user_id, $current_user_id);
        $stmt_read->execute();
        $sql = "SELECT * FROM chat_messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiii", $current_user_id, $other_user_id, $other_user_id, $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        json_response($result->fetch_all(MYSQLI_ASSOC));
        break;

    case 'send_message':
        if (!isset($_SESSION['loggedin'])) json_response(['success' => false, 'error' => 'Not logged in']);
        $sender_id = $_SESSION['id'];
        $receiver_id = ($_SESSION['role'] === 'admin') ? $_POST['receiver_id'] : 1;
        $message = $_POST['message'] ?? '';
        $file = $_FILES['chat_file'] ?? null;
        $message_type = 'text'; $file_path = ''; $original_filename = '';
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/chat/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = uniqid() . '-' . basename($file['name']);
            $target_path = $upload_dir . $filename;
            $original_filename = $file['name'];
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                $file_path = $target_path;
                $mime_type = mime_content_type($target_path);
                if (strpos($mime_type, 'image') === 0) $message_type = 'image'; else $message_type = 'file';
                $message = $file_path;
            } else {
                json_response(['success' => false, 'error' => 'Gagal memindahkan file.']);
            }
        } elseif (empty(trim($message))) {
            json_response(['success' => false, 'error' => 'Pesan tidak boleh kosong.']);
        }
        $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message, message_type, original_filename) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $sender_id, $receiver_id, $message, $message_type, $original_filename);
        if ($stmt->execute()) {
            json_response(['success' => true]);
        } else {
            json_response(['success' => false, 'error' => 'Gagal menyimpan pesan.']);
        }
        break;

    default:
        redirect('index.php');
        break;
}

// Mengakhiri output buffering dan mengirimkan output
ob_end_flush();
?>