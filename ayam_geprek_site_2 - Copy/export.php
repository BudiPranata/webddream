<?php // Nama File: export.php
require 'config.php';

// Proteksi: Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Akses ditolak. Anda harus login sebagai admin.");
}

// Menyiapkan nama file untuk diunduh
$filename = "laporan_penjualan_" . date('Y-m-d_H-i-s') . ".csv";

// Mengambil nilai filter dari URL (GET request)
$filter_tgl_mulai = $_GET['tgl_mulai'] ?? '';
$filter_tgl_selesai = $_GET['tgl_selesai'] ?? '';
$filter_cabang = $_GET['id_cabang'] ?? '';
$filter_karyawan = $_GET['id_karyawan'] ?? '';

// Membangun query SQL dasar
$sql_export = "SELECT p.waktu_pesan, u.nama_lengkap, c.nama_cabang, p.total_harga 
               FROM penjualan p 
               JOIN users u ON p.id_user = u.id_user 
               JOIN cabang c ON p.id_cabang = c.id_cabang";
$where_clauses = [];
$params = [];
$types = '';

// Menambahkan kondisi WHERE berdasarkan filter yang ada
if (!empty($filter_tgl_mulai)) {
    $where_clauses[] = "DATE(p.waktu_pesan) >= ?";
    $params[] = $filter_tgl_mulai;
    $types .= 's';
}
if (!empty($filter_tgl_selesai)) {
    $where_clauses[] = "DATE(p.waktu_pesan) <= ?";
    $params[] = $filter_tgl_selesai;
    $types .= 's';
}
if (!empty($filter_cabang)) {
    $where_clauses[] = "p.id_cabang = ?";
    $params[] = $filter_cabang;
    $types .= 'i';
}
if (!empty($filter_karyawan)) {
    $where_clauses[] = "p.id_user = ?";
    $params[] = $filter_karyawan;
    $types .= 'i';
}

if (!empty($where_clauses)) {
    $sql_export .= " WHERE " . implode(' AND ', $where_clauses);
}

$sql_export .= " ORDER BY p.waktu_pesan DESC";

// Menjalankan query dengan aman menggunakan prepared statements
$stmt_export = mysqli_prepare($conn, $sql_export);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt_export, $types, ...$params);
}
mysqli_stmt_execute($stmt_export);
$result_export = mysqli_stmt_get_result($stmt_export);

// Mengatur header HTTP agar browser mengunduh file, bukan menampilkannya
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Membuka output stream PHP untuk menulis data CSV
$output = fopen('php://output', 'w');

// Menulis baris header ke file CSV
fputcsv($output, array('Waktu Pesan', 'Kasir', 'Cabang', 'Total Harga (Rp)'));

// Menulis setiap baris data dari hasil query ke file CSV
while ($row = mysqli_fetch_assoc($result_export)) {
    fputcsv($output, $row);
}

// Menutup output stream
fclose($output);
exit();
?>