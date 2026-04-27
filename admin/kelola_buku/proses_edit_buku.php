<?php
session_start();
if (!isset($_SESSION["username"]) || $_SESSION["level"] !== "admin") {
    header("Location: ../../index.php");
    exit();
}
include "../../config/koneksi.php";

// Ambil dan sanitasi data dari form
$id = (int) $_POST["id_buku"];
$judul = mysqli_real_escape_string($koneksi, $_POST["judul"]);
$penulis = mysqli_real_escape_string($koneksi, $_POST["penulis"]);
$penerbit = mysqli_real_escape_string($koneksi, $_POST["penerbit"]);
$tahun_terbit = (int) $_POST["tahun_terbit"];
$id_kategori = (int) $_POST["id_kategori"];
$stok = (int) $_POST["stok"];
$deskripsi = mysqli_real_escape_string($koneksi, $_POST["deskripsi"]);
$cover_lama = mysqli_real_escape_string($koneksi, $_POST["cover_lama"]);

// Handle upload cover buku
$cover = $cover_lama;
if (isset($_FILES["cover"]) && $_FILES["cover"]["error"] == 0) {
    $target_dir = "../../assets/buku/";

    // Buat folder jika tidak ada
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = basename($_FILES["cover"]["name"]);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $new_file_name = uniqid() . "." . $file_ext;
    $target_file = $target_dir . $new_file_name;

    // Validasi file gambar
    $check = getimagesize($_FILES["cover"]["tmp_name"]);
    if (
        $check !== false &&
        in_array($file_ext, ["jpg", "jpeg", "png", "gif"])
    ) {
        if (move_uploaded_file($_FILES["cover"]["tmp_name"], $target_file)) {
            $cover = $new_file_name;
            // Hapus cover lama jika bukan default
            if ($cover_lama != "default-book.jpg" && !empty($cover_lama)) {
                $old_file = $target_dir . $cover_lama;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
        }
    }
}

// Query update
$query = "UPDATE buku SET
    judul = '$judul',
    penulis = '$penulis',
    penerbit = '$penerbit',
    tahun_terbit = '$tahun_terbit',
    id_kategori = '$id_kategori',
    stok = '$stok',
    deskripsi = '$deskripsi',
    cover = '$cover',
    updated_at = NOW()
    WHERE id_buku = '$id'";

if (mysqli_query($koneksi, $query)) {
    header("Location: buku.php?pesan=update");
} else {
    echo "Error: " . mysqli_error($koneksi);
}
?>
