<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";

// Ambil data dari form
$id = (int) $_POST["id_kategori"];
$nama_kategori = mysqli_real_escape_string($koneksi, $_POST["nama_kategori"]);
$deskripsi = mysqli_real_escape_string($koneksi, $_POST["deskripsi"]);

// Query update dengan updated_at
$query = "UPDATE kategori SET
nama_kategori = '$nama_kategori',
deskripsi = '$deskripsi',
updated_at = NOW()
WHERE id_kategori = $id";

if (mysqli_query($koneksi, $query)) {
    header("Location: kategori.php?pesan=update");
} else {
    echo "Error: " . mysqli_error($koneksi);
}
?>
