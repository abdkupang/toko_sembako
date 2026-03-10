<?php
/**
 * Konfigurasi Koneksi Database
 * 
 * Salin file ini menjadi "koneksi.php" dan sesuaikan kredensial database Anda.
 * 
 * cp koneksi.example.php koneksi.php
 */

$host = "localhost";
$user = "root";
$pass = "";
$db   = "toko_sembako";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
