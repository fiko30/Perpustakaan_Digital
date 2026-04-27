<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
include "../../config/notifikasi.php";

// Ambil data dari form
$nama_kategori = mysqli_real_escape_string($koneksi, $_POST["nama_kategori"]);
$deskripsi = mysqli_real_escape_string($koneksi, $_POST["deskripsi"]);
$id_kategori_parent = !empty($_POST["id_kategori_parent"])
    ? (int) $_POST["id_kategori_parent"]
    : "NULL";

// Set status default 'active'
$status = "active";

// Query insert dengan created_at dan updated_at
if ($id_kategori_parent == "NULL") {
    $query = "INSERT INTO kategori (nama_kategori, deskripsi, status, id_kategori_parent, created_at, updated_at) 
              VALUES ('$nama_kategori', '$deskripsi', '$status', NULL, NOW(), NOW())";
} else {
    $query = "INSERT INTO kategori (nama_kategori, deskripsi, status, id_kategori_parent, created_at, updated_at) 
              VALUES ('$nama_kategori', '$deskripsi', '$status', $id_kategori_parent, NOW(), NOW())";
}

if (mysqli_query($koneksi, $query)) {
    $idKategoriBaru = (int) mysqli_insert_id($koneksi);
    $adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;

    notif_kirim(
        "admin",
        null,
        "Kategori Baru Dirilis",
        "Admin menambahkan kategori baru bernama $nama_kategori.",
        "admin",
        $adminId,
        "category_released",
        $idKategoriBaru,
    );

    notif_kirim_ke_semua_anggota(
        "Kategori Baru Dirilis",
        "Perpustakaan Digital menambahkan kategori baru bernama $nama_kategori.",
        "admin",
        $adminId,
        "category_released",
        $idKategoriBaru,
    );

    header("Location: kategori.php?pesan=berhasil");
} else {
    echo "Error: " . mysqli_error($koneksi);
}
?>
