<?php
// Nama File: config.php

// Atur zona waktu ke Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

// Detail koneksi database
$DB_HOST = 'localhost';
$DB_USER = 'root'; // Sesuaikan dengan username database Anda
$DB_PASS = ''; // Sesuaikan dengan password database Anda
$DB_NAME = 'ayam_geprek_2';

// Membuat koneksi ke database
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Cek koneksi
if (!$conn) {
    die("Koneksi Gagal: " . mysqli_connect_error());
}

// Memulai sesi untuk manajemen login
session_start();

?>

