<?php
session_start();
// File ini dipakai admin untuk menghapus kategori.
if (!isset($_SESSION["username"]) || ($_SESSION["level"] ?? "") !== "admin") {
    header("Location: ../../index.php");
    exit();
}

include "../../config/koneksi.php";
include "../../config/notifikasi.php";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    // Tolak proses jika id kategori tidak valid.
    header("Location: kategori.php?pesan=gagal_hapus");
    exit();
}

$kategoriQuery = mysqli_query(
    $koneksi,
    "SELECT nama_kategori FROM kategori WHERE id_kategori = '$id' LIMIT 1",
);
$kategori = $kategoriQuery ? mysqli_fetch_assoc($kategoriQuery) : null;

// Hapus kategori dari database.
$query = "DELETE FROM kategori WHERE id_kategori = '$id'";
if (mysqli_query($koneksi, $query)) {
    // Kirim notifikasi ke admin dan semua anggota jika kategori berhasil dihapus.
    $adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;
    $namaKategori = (string) ($kategori["nama_kategori"] ?? "Kategori");
    $pesanNotif = "Admin menghapus kategori \"$namaKategori\".";

    notif_kirim(
        "admin",
        null,
        "Kategori Dihapus",
        $pesanNotif,
        "admin",
        $adminId,
        "category_deleted",
        $id,
    );

    notif_kirim_ke_semua_anggota(
        "Kategori Dihapus",
        $pesanNotif,
        "admin",
        $adminId,
        "category_deleted",
        $id,
    );

    header("Location: kategori.php?pesan=hapus");
    exit();
}

header("Location: kategori.php?pesan=gagal_hapus");
exit();
?>
