<?php
// Memulai atau melanjutkan sesi di baris paling atas.
// Ini adalah langkah paling penting untuk memastikan status login terbawa ke semua halaman.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'db_aki_shop');

// Membuat koneksi ke database dengan penanganan error
try {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Koneksi gagal: " . $conn->connect_error);
    }
} catch (Exception $e) {
    // Hentikan eksekusi dan tampilkan pesan error jika koneksi gagal
    die("Error: Tidak dapat terhubung ke database. Silakan periksa konfigurasi Anda.");
}

// Fungsi untuk mengatur pesan notifikasi (flash message)
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

// Fungsi untuk menampilkan pesan notifikasi
function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_message']['type'] === 'error' ? 'danger' : 'success';
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($_SESSION['flash_message']['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['flash_message']);
    }
}

// Fungsi untuk mengalihkan halaman (redirect)
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Fungsi untuk mengambil detail membership pengguna
function get_user_membership_details($user_id, $conn) {
    $stmt = $conn->prepare("
        SELECT u.membership_status, u.membership_type_id, mt.name as type_name
        FROM users u
        LEFT JOIN membership_types mt ON u.membership_type_id = mt.id
        WHERE u.id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Fungsi untuk mendapatkan harga produk yang benar untuk pengguna
function get_price_for_product($prices_json, $user_membership_details) {
    $prices = json_decode($prices_json, true);
    
    // Harga default adalah harga reguler
    $price = $prices['regular'] ?? 0;

    // Jika pengguna adalah member yang disetujui, cari harga yang sesuai
    if ($user_membership_details && $user_membership_details['membership_status'] == 'approved') {
        $member_type_id = $user_membership_details['membership_type_id'];
        // Cek apakah ada harga khusus untuk tipe member ini
        if (isset($prices[$member_type_id]) && !empty($prices[$member_type_id])) {
            $price = $prices[$member_type_id];
        }
    }
    
    return $price;
}

?>