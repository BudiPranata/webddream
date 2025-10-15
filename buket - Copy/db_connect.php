<?php
// FILE KONFIGURASI KONEKSI DATABASE
// Ganti nilai di bawah ini dengan informasi database Anda.

$db_host = 'localhost';      // Biasanya 'localhost'
$db_user = 'root';           // Username database Anda
$db_pass = '';               // Password database Anda
$db_name = 'amelia_collection'; // Nama database Anda

// Membuat koneksi ke database
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Mengatur charset ke utf8mb4 untuk mendukung berbagai karakter
$conn->set_charset("utf8mb4");
?>