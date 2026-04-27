<?php
require_once __DIR__ . "/_peminjaman_utils.php";

admin_bootstrap();
peminjaman_ensure_return_date_column();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    redirect_peminjaman_list("invalid");
}

$result = mysqli_query(
    $koneksi,
    "SELECT id_buku, id_user, tanggal_peminjaman, tanggal_pengembalian, status_peminjaman FROM peminjaman WHERE id_peminjaman = $id LIMIT 1",
);
$row = $result ? mysqli_fetch_assoc($result) : null;
if (!$row) {
    redirect_peminjaman_list("tidak_ditemukan");
}

if (($row["status_peminjaman"] ?? "") === "dikembalikan") {
    redirect_peminjaman_list("sudah_kembali");
}

mysqli_begin_transaction($koneksi);

$ok = mysqli_query(
    $koneksi,
    "UPDATE peminjaman SET status_peminjaman = 'dikembalikan', tanggal_dikembalikan = CURDATE() WHERE id_peminjaman = $id",
);
if (!$ok) {
    mysqli_rollback($koneksi);
    redirect_peminjaman_list("invalid");
}

if (peminjaman_has_stok_column()) {
    $idBuku = (int) ($row["id_buku"] ?? 0);
    mysqli_query(
        $koneksi,
        "UPDATE buku SET stok = stok + 1 WHERE id_buku = $idBuku",
    );
}

mysqli_commit($koneksi);

$idUser = (int) ($row["id_user"] ?? 0);
$tanggalPinjam = (string) ($row["tanggal_peminjaman"] ?? "");
$tanggalKembali = (string) ($row["tanggal_pengembalian"] ?? "");
$judul = "";
$bukuRes = mysqli_query(
    $koneksi,
    "SELECT judul FROM buku WHERE id_buku = " .
        (int) ($row["id_buku"] ?? 0) .
        " LIMIT 1",
);
$bukuData = $bukuRes ? mysqli_fetch_assoc($bukuRes) : null;
$judul = (string) ($bukuData["judul"] ?? "Buku");
$namaUser = "";
$userRes = mysqli_query(
    $koneksi,
    "SELECT nama FROM user WHERE id_user = $idUser LIMIT 1",
);
$userData = $userRes ? mysqli_fetch_assoc($userRes) : null;
$namaUser = (string) ($userData["nama"] ?? "Anggota");
$adminId = isset($_SESSION["id_user"]) ? (int) $_SESSION["id_user"] : null;
$tanggalPinjamFmt = date("d/m/Y", strtotime($tanggalPinjam));
$tanggalKembaliFmt = date("d/m/Y", strtotime($tanggalKembali));

notif_kirim(
    "anggota",
    $idUser,
    "Pengembalian Dicatat Admin",
    "Admin mencatat pengembalian buku \"$judul\" Anda yang dipinjam pada $tanggalPinjamFmt.",
    "admin",
    $adminId,
    "admin_processed_return",
    $id,
);

notif_kirim(
    "admin",
    null,
    "Pengembalian oleh " . $namaUser,
    "Admin mencatat bahwa $namaUser mengembalikan buku \"$judul\" yang dipinjam pada $tanggalPinjamFmt.",
    "admin",
    $adminId,
    "admin_processed_return",
    $id,
);
redirect_peminjaman_list("kembali");
?>
