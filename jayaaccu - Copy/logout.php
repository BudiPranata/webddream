<?php
// Selalu mulai sesi di awal
session_start();

// Hapus hanya variabel sesi yang spesifik untuk pengguna yang sedang login
// Ini seperti mematikan lampu di satu kamar, bukan sakelar utama
unset($_SESSION['loggedin']);
unset($_SESSION['id']);
unset($_SESSION['username']);
unset($_SESSION['role']);

// (Opsional) Jika Anda ingin memberikan pesan setelah logout, pastikan file config dimuat
// require_once 'config.php';
// set_flash_message('success', 'Anda telah berhasil logout.');

// Alihkan pengguna kembali ke halaman login
header("Location: login.php");
exit(); // Pastikan tidak ada kode lain yang dieksekusi setelah redirect
?>