<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
include "../../config/notifikasi.php";

$id = $_GET["id"];
$status = $_GET["status"];

// Validasi status hanya active atau inactive
if (!in_array($status, ["active", "inactive"])) {
    header("Location: kategori.php?pesan=error");
    exit();
}

// Ambil nama kategori untuk notifikasi
$kategoriRow = mysqli_fetch_assoc(
    mysqli_query(
        $koneksi,
        "SELECT nama_kategori FROM kategori WHERE id_kategori = '$id' LIMIT 1",
    ),
);
$namaKategori = (string) ($kategoriRow["nama_kategori"] ?? "Kategori");
$query = "UPDATE kategori SET status = '$status' WHERE id_kategori = '$id'";
if (mysqli_query($koneksi, $query)) {
    $adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;
    $statusLabel =
        $status === "active" ? "diaktifkan kembali" : "dinonaktifkan";
    $pesan = "Kategori \"$namaKategori\" $statusLabel oleh admin.";

    notif_kirim(
        "admin",
        null,
        "Status Kategori Diubah",
        $pesan,
        "admin",
        $adminId,
        "category_status_changed",
        $id,
    );

    notif_kirim_ke_semua_anggota(
        "Kategori Baru Diperbarui",
        $pesan,
        "admin",
        $adminId,
        "category_status_changed",
        $id,
    );
    header("Location: kategori.php?pesan=update");
} else {
    header("Location: kategori.php?pesan=error");
}
?>
