<?php
// koneksi.php
$host = "localhost";      // Server database, default XAMPP adalah localhost
$user = "root";           // Username default XAMPP
$pass = "";               // Password default XAMPP (kosong)
$db   = "biotrop_ai";     // Nama database terpusat untuk semua aplikasi BIOTROP

// Melakukan koneksi ke database
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek apakah koneksi berhasil
if (!$conn) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}
?>
