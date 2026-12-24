<?php
$host = "sql212.infinityfree.com";
$user = "if0_43754299";
$pass = "fWC4mYSeAgEEbvO";
$db   = "if0_43754299_wisata";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");
?>
