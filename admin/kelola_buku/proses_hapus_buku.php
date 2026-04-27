<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";
include "../../config/notifikasi.php";

// Ambil ID dari URL
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id > 0) {
    // Query untuk mengambil data buku sebelum dihapus
    $query_buku = "SELECT cover, judul, penulis FROM buku WHERE id_buku = '$id'";
    $result = mysqli_query($koneksi, $query_buku);
    $buku = mysqli_fetch_assoc($result);

    // Hapus cover dari folder jika bukan default
    if (
        $buku &&
        $buku["cover"] != "default-book.jpg" &&
        !empty($buku["cover"])
    ) {
        $target_dir = "../../assets/upload/buku/";
        $file_path = $target_dir . $buku["cover"];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    // Query delete
    $query = "DELETE FROM buku WHERE id_buku = '$id'";
    if (mysqli_query($koneksi, $query)) {
        $adminId = isset($_SESSION["id_user"])
            ? (int) $_SESSION["id_user"]
            : null;
        $judul = (string) ($buku["judul"] ?? "Buku");
        $penulis = (string) ($buku["penulis"] ?? "");
        $notifPesan =
            "Admin menghapus buku \"$judul\"" .
            ($penulis ? " karya $penulis" : "") .
            ".";

        notif_kirim(
            "admin",
            null,
            "Buku Dihapus",
            $notifPesan,
            "admin",
            $adminId,
            "book_deleted",
            $id,
        );

        notif_kirim_ke_semua_anggota(
            "Buku Dihapus",
            $notifPesan,
            "admin",
            $adminId,
            "book_deleted",
            $id,
        );

        header("Location: buku.php?pesan=hapus");
    } else {
        echo "Error: " . mysqli_error($koneksi);
    }
} else {
    header("Location: buku.php");
}
?>
